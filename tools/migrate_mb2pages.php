<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Hagroz tools: migrate MB2 page-builder pages ([mb2page pageid="N"]) to static Bootstrap 5 HTML.
 *
 * Converts the builder's JSON layout (local_mb2builder_pages.content) into clean HTML that works with
 * theme_hagroz (enable its "MB2 compatibility" setting), copies the images the page uses from the
 * local_mb2builder file area into the target content's own file area (so they survive uninstalling MB2),
 * and replaces each shortcode with that HTML.
 *
 * Run it on the site that still has local_mb2builder installed (its tables and files are read).
 *
 *   Preview (no Moodle):  php migrate_mb2pages.php --jsonl=mb2pages.jsonl --preview=/tmp/mb2preview [--imgbase=https://site]
 *   Dry run (default):    php migrate_mb2pages.php --moodle=/var/www/moodle
 *   Apply:                php migrate_mb2pages.php --moodle=/var/www/moodle --execute --backup=/var/backups/mb2_backup.json
 *   Restore:              php migrate_mb2pages.php --moodle=/var/www/moodle --restore=/var/backups/mb2_backup.json
 *   Site-specific HTML:   --overrides=/path/overrides.php  (file returning [pageid => '<html>', ...])
 *
 * Export for --preview (MySQL):
 *   mysql -N DB -e "SELECT JSON_OBJECT('id',id,'title',title,'content',content) FROM mdl_local_mb2builder_pages" > mb2pages.jsonl
 *
 * @copyright  2026 Boson Tech S.A. <https://www.bosontechcr.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// ---------------------------------------------------------------------------
// Converter (pure PHP, no Moodle dependency).
// ---------------------------------------------------------------------------

/** @var array Images referenced while rendering: url => filename. */
$GLOBALS['hagroz_mb2_images'] = [];

function hagroz_mb2_e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function hagroz_mb2_px($v) {
    return is_numeric($v) && (float)$v != 0 ? ((float)$v) . 'px' : '';
}

function hagroz_mb2_style(array $rules) {
    $out = [];
    foreach ($rules as $k => $v) {
        if ($v !== '' && $v !== null) {
            $out[] = "$k:$v";
        }
    }
    return $out ? ' style="' . hagroz_mb2_e(implode(';', $out)) . '"' : '';
}

/** Rewrites an MB2 builder image URL to a placeholder the migration resolves later. */
function hagroz_mb2_imgurl($url) {
    if (preg_match('#/pluginfile\.php/\d+/local_mb2builder/images/(.+)$#', $url, $m)) {
        $filename = rawurldecode($m[1]);
        $GLOBALS['hagroz_mb2_images'][$url] = $filename;
        return '@@MB2IMG@@' . rawurlencode($filename);
    }
    return $url;
}

/** Fixes theme-specific markup inside rich text kept as-is. */
function hagroz_mb2_cleantext($html) {
    $html = str_replace(['theme-list list1 list-left', 'theme-text-text', 'theme-text '], ['hagroz-list', '', 'hagroz-text '], $html);
    // Old absolute links to the builder images inside text.
    return preg_replace_callback('#https?://[^"\']+/pluginfile\.php/\d+/local_mb2builder/images/[^"\']+#',
        function($m) { return hagroz_mb2_imgurl($m[0]); }, $html);
}

function hagroz_mb2_render_nodes(array $nodes, int $pageid) {
    $html = '';
    foreach ($nodes as $n) {
        $html .= hagroz_mb2_render_node($n, $pageid);
    }
    return $html;
}

function hagroz_mb2_render_node(array $n, int $pageid) {
    $s = $n['settings'] ?? [];
    $kids = $n['attr'] ?? [];
    $type = $n['type'] ?? '';
    $id = $s['id'] ?? '';

    switch ($type) {
        case 'mb2pb_page':
            return hagroz_mb2_render_nodes($kids, $pageid);

        case 'mb2pb_section':
            if (!empty($s['sectionhidden'])) {
                return '';
            }
            return '<div class="hagroz-mb2-section"' .
                hagroz_mb2_style(['padding-top' => hagroz_mb2_px($s['pt'] ?? 0), 'padding-bottom' => hagroz_mb2_px($s['pb'] ?? 0)]) .
                ">\n" . hagroz_mb2_render_nodes($kids, $pageid) . "</div>\n";

        case 'mb2pb_row':
            if (!empty($s['rowhidden'])) {
                return '';
            }
            // Skip rows whose columns are all empty.
            $hascontent = false;
            foreach ($kids as $c) {
                if (!empty($c['attr'])) {
                    $hascontent = true;
                }
            }
            if (!$hascontent) {
                return '';
            }
            return '<div class="row g-4 hagroz-mb2-row"' .
                hagroz_mb2_style(['padding-top' => hagroz_mb2_px($s['pt'] ?? 0), 'padding-bottom' => hagroz_mb2_px($s['pb'] ?? 0)]) .
                ">\n" . hagroz_mb2_render_nodes($kids, $pageid) . "</div>\n";

        case 'mb2pb_col':
            $col = max(1, min(12, (int)($s['col'] ?? 12)));
            $cls = 'col-12 col-md-' . $col;
            if (($s['align'] ?? '') === 'center' || ($s['alignc'] ?? '') === 'center') {
                $cls .= ' text-center';
            }
            return '<div class="' . $cls . '"' . hagroz_mb2_style(['padding-bottom' => hagroz_mb2_px($s['pb'] ?? 0)]) . ">\n" .
                hagroz_mb2_render_nodes($kids, $pageid) . "</div>\n";

        case 'mb2pb_el':
            return hagroz_mb2_render_el($id, $s, $kids, $pageid) . "\n";

        default:
            return "<!-- mb2: unsupported node {$type} -->\n";
    }
}

function hagroz_mb2_render_el($id, array $s, array $kids, int $pageid) {
    $mb = hagroz_mb2_px($s['mb'] ?? 0);
    $mt = hagroz_mb2_px($s['mt'] ?? 0);

    switch ($id) {
        case 'image':
            $src = hagroz_mb2_imgurl($s['text'] ?? '');
            $w = (int)($s['width'] ?? 0);
            $img = '<img src="' . hagroz_mb2_e($src) . '" alt="" class="img-fluid"' .
                hagroz_mb2_style(['max-width' => $w ? "min({$w}px,100%)" : '']) . '>';
            $cap = !empty($s['caption']) && trim($s['captiontext'] ?? '') !== '' && $s['captiontext'] !== '...'
                ? '<figcaption class="figure-caption">' . hagroz_mb2_e($s['captiontext']) . '</figcaption>' : '';
            return '<figure class="hagroz-mb2-image' . (!empty($s['center']) ? ' text-center' : '') . '"' .
                hagroz_mb2_style(['margin-top' => $mt, 'margin-bottom' => $mb]) . ">{$img}{$cap}</figure>";

        case 'title':
        case 'heading':
            $tag = preg_match('/^h[1-6]$/', $s['tag'] ?? '') ? $s['tag'] : 'h3';
            $size = $s['sizerem'] ?? ($s['size'] ?? '');
            $size = is_numeric($size) ? $size . 'rem' : '';
            $fw = is_numeric($s['fweight'] ?? '') ? max(300, (int)$s['fweight']) : '';
            $align = in_array($s['align'] ?? '', ['center', 'right', 'left']) ? $s['align'] : '';
            return "<{$tag} class=\"hagroz-mb2-title\"" . hagroz_mb2_style([
                'font-size' => $size, 'font-weight' => $fw, 'text-align' => $align,
                'margin-top' => $mt, 'margin-bottom' => $mb,
            ]) . '>' . hagroz_mb2_e($s['content'] ?? '') . "</{$tag}>";

        case 'text':
            $title = !empty($s['showtitle']) ? '<h5 class="hagroz-mb2-texttitle">' . hagroz_mb2_e($s['title'] ?? '') . '</h5>' : '';
            return '<div class="hagroz-mb2-text"' . hagroz_mb2_style(['margin-top' => $mt, 'margin-bottom' => $mb]) . '>' .
                $title . hagroz_mb2_cleantext($s['content'] ?? '') . '</div>';

        case 'listicon':
            $icon = preg_replace('/[^a-z0-9 \-]/', '', $s['icon'] ?? 'fa fa-check');
            $items = '';
            foreach ($kids as $k) {
                $t = trim($k['settings']['text'] ?? '');
                if ($t !== '') {
                    $items .= '<li><i class="' . $icon . '" aria-hidden="true"></i><span>' . hagroz_mb2_e($t) . '</span></li>';
                }
            }
            return '<ul class="hagroz-iconlist"' . hagroz_mb2_style(['margin-top' => $mt, 'margin-bottom' => $mb]) . ">{$items}</ul>";

        case 'button':
            $cls = 'btn btn-' . (in_array($s['type'] ?? '', ['primary', 'secondary', 'success', 'danger']) ? $s['type'] : 'primary');
            if (!empty($s['custom_class']) && preg_match('/^[a-zA-Z0-9_\- ]+$/', $s['custom_class'])) {
                $cls .= ' ' . $s['custom_class'];
            }
            $target = !empty($s['target']) ? ' target="_blank" rel="noopener"' : '';
            $wrap = !empty($s['center']) ? 'text-center' : '';
            return '<p class="' . $wrap . '"' . hagroz_mb2_style(['margin-bottom' => $mb]) . '><a class="' . $cls . '" href="' .
                hagroz_mb2_e($s['link'] ?? '#') . '"' . $target . '>' . hagroz_mb2_e($s['text'] ?? '') . '</a></p>';

        case 'courses':
            $cat = (int)preg_replace('/\D.*/', '', (string)($s['catids'] ?? ''));
            $url = $cat ? "/course/index.php?categoryid={$cat}" : '/course/index.php';
            return '<p class="text-center my-4"><a class="btn btn-primary btn-lg" href="' . $url .
                '">Ver la oferta de cursos</a></p>';

        case 'html':
            return hagroz_mb2_cleantext($s['text'] ?? '');

        default:
            return "<!-- mb2: unsupported element {$id} -->";
    }
}

/**
 * Site-specific HTML for pages whose builder output depended on MB2 JavaScript (see --overrides).
 *
 * @param int $pageid
 * @return string|null
 */
function hagroz_mb2_override(int $pageid) {
    return $GLOBALS['hagroz_mb2_overrides'][$pageid] ?? null;
}

function hagroz_mb2_render_page(int $pageid, string $json) {
    $GLOBALS['hagroz_mb2_images'] = [];
    $override = hagroz_mb2_override($pageid);
    if ($override !== null) {
        return '<div class="hagroz-mb2page" data-mb2page="' . $pageid . "\">\n{$override}\n</div>";
    }
    $tree = json_decode($json, true);
    if (!is_array($tree)) {
        throw new Exception("Invalid JSON in builder page {$pageid}");
    }
    return '<div class="hagroz-mb2page" data-mb2page="' . $pageid . "\">\n" . hagroz_mb2_render_nodes($tree, $pageid) . '</div>';
}

// ---------------------------------------------------------------------------
// CLI.
// ---------------------------------------------------------------------------

$opts = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z]+)(?:=(.*))?$/', $a, $m)) {
        $opts[$m[1]] = $m[2] ?? true;
    }
}

$GLOBALS['hagroz_mb2_overrides'] = [];
if (!empty($opts['overrides'])) {
    $ov = include($opts['overrides']);
    if (!is_array($ov)) {
        fwrite(STDERR, "--overrides must be a PHP file returning [pageid => html]\n");
        exit(1);
    }
    $GLOBALS['hagroz_mb2_overrides'] = $ov;
}

// ----- Preview mode: no Moodle. -----
if (!empty($opts['preview'])) {
    $dir = rtrim($opts['preview'], '/');
    @mkdir($dir, 0775, true);
    $index = '';
    foreach (file($opts['jsonl'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        // Undo mysql -N batch escaping (\\ -> \).
        $row = json_decode(str_replace('\\\\', '\\', $line), true) ?: json_decode($line, true);
        if (!$row) {
            fwrite(STDERR, "Invalid line\n");
            continue;
        }
        $html = hagroz_mb2_render_page((int)$row['id'], $row['content']);
        $html = preg_replace('#@@MB2IMG@@([^"\']+)#', rtrim($opts['imgbase'] ?? '', '/') . '/pluginfile.php/1/local_mb2builder/images/$1', $html);
        file_put_contents("{$dir}/page_{$row['id']}.html", $html);
        $index .= "<section class=\"preview\"><h1 class=\"preview-h\">#{$row['id']} · " . hagroz_mb2_e($row['title']) .
            "</h1>\n{$html}\n</section>\n";
        echo "page {$row['id']}: " . strlen($html) . " bytes, images: " . count($GLOBALS['hagroz_mb2_images']) . "\n";
    }
    file_put_contents("{$dir}/index.body.html", $index);
    exit(0);
}

// ----- Moodle modes. -----
define('CLI_SCRIPT', true);
if (empty($opts['moodle']) || !file_exists($opts['moodle'] . '/config.php')) {
    fwrite(STDERR, "Missing Moodle path: --moodle=/var/www/moodle\n");
    exit(1);
}
require($opts['moodle'] . '/config.php');
require_once($CFG->libdir . '/filelib.php');
global $DB;
\core\session\manager::set_user(get_admin());
$fs = get_file_storage();
$syscontext = context_system::instance();

// Restore.
if (!empty($opts['restore'])) {
    $data = json_decode(file_get_contents($opts['restore']), true);
    $courses = [];
    foreach ($data as $r) {
        $DB->set_field($r['table'], $r['field'], $r['original'], ['id' => $r['id']]);
        $courses[$r['courseid']] = true;
        echo "restored {$r['table']}#{$r['id']}\n";
    }
    foreach (array_keys($courses) as $cid) {
        rebuild_course_cache($cid, true);
    }
    echo "Done (copied image files are kept; they are harmless).\n";
    exit(0);
}

/** Copies a builder image into the target file area and returns its @@PLUGINFILE@@ URL. */
$copyimage = function (string $filename, array $target) use ($fs, $syscontext, $opts) {
    $src = null;
    foreach ($fs->get_area_files($syscontext->id, 'local_mb2builder', 'images', false, 'id', false) as $f) {
        if ($f->get_filename() === $filename) {
            $src = $f;
            break;
        }
    }
    if (!$src) {
        echo "    ! image not found in local_mb2builder/images: {$filename}\n";
        return null;
    }
    if (!empty($opts['execute']) && !$fs->file_exists($target['contextid'], $target['component'], $target['filearea'],
            $target['itemid'], '/', $filename)) {
        $fs->create_file_from_storedfile($target + ['filepath' => '/', 'filename' => $filename], $src);
    }
    return '@@PLUGINFILE@@/' . rawurlencode($filename);
};

$builderpages = $DB->get_records('local_mb2builder_pages', null, '', 'id, title, content');

// Targets: page.content (mod_page) and course_sections.summary.
$targets = [];
foreach ($DB->get_records_select('page', $DB->sql_like('content', ':p'), ['p' => '%[mb2page%'], '', 'id, course, content') as $p) {
    $cm = get_coursemodule_from_instance('page', $p->id, $p->course, false, MUST_EXIST);
    $targets[] = ['table' => 'page', 'field' => 'content', 'id' => $p->id, 'courseid' => $p->course, 'text' => $p->content,
        'file' => ['contextid' => context_module::instance($cm->id)->id, 'component' => 'mod_page', 'filearea' => 'content', 'itemid' => 0]];
}
foreach ($DB->get_records_select('course_sections', $DB->sql_like('summary', ':p'), ['p' => '%[mb2page%'], '', 'id, course, summary') as $s) {
    $targets[] = ['table' => 'course_sections', 'field' => 'summary', 'id' => $s->id, 'courseid' => $s->course, 'text' => $s->summary,
        'file' => ['contextid' => context_course::instance($s->course)->id, 'component' => 'course', 'filearea' => 'section', 'itemid' => $s->id]];
}

$backup = [];
$pending = [];
// Write the backup BEFORE copying any file or touching the database.
if (!empty($opts['execute'])) {
    $backupfile = !empty($opts['backup']) && $opts['backup'] !== true ? $opts['backup'] : sys_get_temp_dir() . '/mb2_backup_' . date('Ymd_His') . '.json';
    foreach ($targets as $t) {
        $backup[] = ['table' => $t['table'], 'field' => $t['field'], 'id' => $t['id'], 'courseid' => $t['courseid'], 'original' => $t['text']];
    }
    if (file_put_contents($backupfile, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false) {
        echo "Could not write backup to {$backupfile}. Nothing was changed.\n";
        exit(1);
    }
    $backup = [];
}
foreach ($targets as $t) {
    preg_match_all('/\[mb2page\b[^\]]*\]/i', $t['text'], $m);
    $new = $t['text'];
    foreach (array_unique($m[0]) as $sc) {
        if (!preg_match('/pageid\s*=\s*["\']?(\d+)/i', $sc, $pm) || empty($builderpages[(int)$pm[1]])) {
            echo "  ! {$t['table']}#{$t['id']}: {$sc} -> builder page does not exist, skipped\n";
            continue;
        }
        $pid = (int)$pm[1];
        $html = hagroz_mb2_render_page($pid, $builderpages[$pid]->content);
        foreach ($GLOBALS['hagroz_mb2_images'] as $url => $filename) {
            $newurl = $copyimage($filename, $t['file']);
            if ($newurl) {
                $html = str_replace('@@MB2IMG@@' . rawurlencode($filename), $newurl, $html);
            }
        }
        $new = str_replace($sc, $html, $new);
        printf("  %s#%d: %s -> %d bytes, %d image(s)\n", $t['table'], $t['id'], $sc, strlen($html), count($GLOBALS['hagroz_mb2_images']));
    }
    if ($new !== $t['text']) {
        $backup[] = ['table' => $t['table'], 'field' => $t['field'], 'id' => $t['id'], 'courseid' => $t['courseid'], 'original' => $t['text']];
        $pending[] = [$t['table'], $t['field'], $t['id'], $new];
    }
}

if (empty($opts['execute'])) {
    echo "\nDRY RUN: " . count($pending) . " record(s) would change. Add --execute --backup=/path/backup.json\n";
    exit(0);
}

$tx = $DB->start_delegated_transaction();
foreach ($pending as [$table, $field, $id, $text]) {
    $DB->set_field($table, $field, $text, ['id' => $id]);
}
$tx->allow_commit();
foreach (array_unique(array_column($backup, 'courseid')) as $cid) {
    rebuild_course_cache($cid, true);
}
echo "\nApplied: " . count($pending) . " record(s). Backup: {$backupfile}\n";
echo "Purge caches: php admin/cli/purge_caches.php\nRevert: --restore={$backupfile}\n";
