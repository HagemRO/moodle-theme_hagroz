<?php
/**
 * Hagroz tools: download the newest release of each additional plugin that supports a target Moodle branch
 * (falling back to older 5.x branches) from moodle.org, and unpack it into the right folder of public/.
 *
 * Standalone: does not need Moodle. Requires php-cli with allow_url_fopen and the `unzip` command.
 *
 *   php fetch_plugins.php --list=plugins.txt --check
 *   php fetch_plugins.php --list=plugins.txt --dest=/var/www/moodle-new/public
 *   php fetch_plugins.php --only=mod_customcert,block_xp --dest=/var/www/moodle-new/public
 *   php fetch_plugins.php --only=... --branches=5.3,5.2 --check
 *
 * plugins.txt: one frankenstyle component per line (# comments allowed).
 * Tip: list the non-standard plugins of an existing site with
 *   php admin/cli/uninstall_plugins.php --show-contrib
 *
 * Plugins that are not in the moodle.org directory (or have no 5.x release) are reported for manual install.
 *
 * @copyright 2026 Boson Tech S.A. <https://www.bosontechcr.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$opts = getopt('', ['check', 'dest:', 'branches:', 'only:', 'list:']);
$branches = array_map('trim', explode(',', $opts['branches'] ?? '5.3,5.2,5.1,5.0'));

$wanted = [];
if (!empty($opts['only'])) {
    $wanted = array_map('trim', explode(',', $opts['only']));
} else if (!empty($opts['list'])) {
    foreach (file($opts['list'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim(preg_replace('/#.*$/', '', $line));
        if ($line !== '') {
            $wanted[] = preg_split('/\s+/', $line)[0];
        }
    }
}
if (!$wanted) {
    fwrite(STDERR, "Usage: php fetch_plugins.php (--list=plugins.txt | --only=a,b) (--check | --dest=/path/public) [--branches=5.3,5.2]\n");
    exit(1);
}

// Folder (relative to public/) per plugin type.
$typedirs = [
    'mod' => 'mod', 'block' => 'blocks', 'auth' => 'auth', 'enrol' => 'enrol', 'filter' => 'filter',
    'qtype' => 'question/type', 'qbehaviour' => 'question/behaviour', 'qformat' => 'question/format',
    'format' => 'course/format', 'tool' => 'admin/tool', 'report' => 'report', 'local' => 'local',
    'theme' => 'theme', 'tiny' => 'lib/editor/tiny/plugins', 'availability' => 'availability/condition',
    'gradeexport' => 'grade/export', 'gradereport' => 'grade/report', 'repository' => 'repository',
    'customfield' => 'customfield/field', 'profilefield' => 'user/profile/field', 'atto' => 'lib/editor/atto/plugins',
];

$cache = sys_get_temp_dir() . '/moodle_pluglist.json';
if (!file_exists($cache) || filemtime($cache) < time() - 3600) {
    fwrite(STDERR, "Downloading plugin list from moodle.org...\n");
    $json = @file_get_contents('https://download.moodle.org/api/1.3/pluglist.php');
    if (!$json) {
        fwrite(STDERR, "ERROR: could not download pluglist.php. Try:\n" .
            "  curl -sSL -o {$cache} https://download.moodle.org/api/1.3/pluglist.php\n");
        exit(1);
    }
    file_put_contents($cache, $json);
}
$data = json_decode(file_get_contents($cache), true);
$bycomp = [];
foreach ($data['plugins'] ?? [] as $p) {
    if (!empty($p['component'])) {
        $bycomp[$p['component']] = $p;
    }
}

$dest = $opts['dest'] ?? null;
if (!isset($opts['check']) && (!$dest || !is_dir($dest))) {
    fwrite(STDERR, "Give --check or --dest=/existing/path/to/public\n");
    exit(1);
}

printf("%-34s %-7s %-12s %-24s %s\n", 'PLUGIN', 'BRANCH', 'VERSION', 'RELEASE', 'STATUS');
$manual = [];
foreach ($wanted as $comp) {
    if (empty($bycomp[$comp])) {
        printf("%-34s %-7s %-12s %-24s %s\n", $comp, '-', '-', '-', 'NOT IN moodle.org (install manually)');
        $manual[] = $comp;
        continue;
    }
    $chosen = null;
    $branchfound = null;
    foreach ($branches as $b) {
        $candidates = [];
        foreach ($bycomp[$comp]['versions'] ?? [] as $v) {
            foreach ($v['supportedmoodles'] ?? [] as $sm) {
                if (($sm['release'] ?? '') === $b) {
                    $candidates[] = $v;
                }
            }
        }
        if ($candidates) {
            usort($candidates, function($x, $y) { return (int)$y['version'] <=> (int)$x['version']; });
            $chosen = $candidates[0];
            $branchfound = $b;
            break;
        }
    }
    if (!$chosen) {
        $newest = null;
        foreach ($bycomp[$comp]['versions'] ?? [] as $v) {
            if (!$newest || (int)$v['version'] > (int)$newest['version']) {
                $newest = $v;
            }
        }
        $supports = $newest ? implode('/', array_column($newest['supportedmoodles'] ?? [], 'release')) : '?';
        printf("%-34s %-7s %-12s %-24s %s\n", $comp, '-', '-', '-', "NO RELEASE FOR " . implode('/', $branches) .
            " (newest supports {$supports})");
        $manual[] = $comp;
        continue;
    }
    $status = $branchfound === $branches[0] ? 'OK' : "OK (branch {$branchfound}, test it)";
    printf("%-34s %-7s %-12s %-24s %s\n", $comp, $branchfound, $chosen['version'], substr($chosen['release'] ?? '', 0, 24), $status);
    if (isset($opts['check'])) {
        continue;
    }

    [$type, $name] = explode('_', $comp, 2);
    if (empty($typedirs[$type])) {
        echo "   ! unknown folder for plugin type '{$type}', skipped\n";
        continue;
    }
    $target = rtrim($dest, '/') . '/' . $typedirs[$type];
    @mkdir($target, 0755, true);
    $zipfile = sys_get_temp_dir() . "/{$comp}.zip";
    if (!@copy($chosen['downloadurl'], $zipfile)) {
        echo "   ! could not download {$chosen['downloadurl']}\n";
        continue;
    }
    if (!empty($chosen['downloadmd5']) && md5_file($zipfile) !== $chosen['downloadmd5']) {
        echo "   ! MD5 mismatch, skipped\n";
        continue;
    }
    // Unzip to a temp folder, then move the zip root to the correct name
    // (some zips contain 'moodle-block_xp-21.0/' instead of 'xp/').
    $tmp = sys_get_temp_dir() . "/unz_{$comp}";
    exec('rm -rf ' . escapeshellarg($tmp) . ' && mkdir -p ' . escapeshellarg($tmp));
    exec('unzip -q -o ' . escapeshellarg($zipfile) . ' -d ' . escapeshellarg($tmp), $out, $rc);
    $roots = array_values(array_filter(glob("{$tmp}/*"), 'is_dir'));
    if ($rc !== 0 || count($roots) !== 1 || !file_exists($roots[0] . '/version.php')) {
        echo "   ! unexpected zip layout, check {$tmp}\n";
        continue;
    }
    if (is_dir("{$target}/{$name}")) {
        exec('rm -rf ' . escapeshellarg("{$target}/{$name}"));
    }
    exec('mv ' . escapeshellarg($roots[0]) . ' ' . escapeshellarg("{$target}/{$name}"), $out2, $rc2);
    echo $rc2 === 0
        ? "   -> {$target}/{$name}" . (basename($roots[0]) !== $name ? ' (renamed from ' . basename($roots[0]) . ')' : '') . "\n"
        : "   ! could not move to {$target}/{$name}\n";
}

if ($manual) {
    echo "\nInstall manually: " . implode(', ', $manual) . "\n";
}
if (!isset($opts['check'])) {
    echo "Remember: chown -R www-data:www-data the code folder, then run admin/cli/upgrade.php\n";
}
