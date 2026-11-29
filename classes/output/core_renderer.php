<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace theme_hagroz\output;

use moodle_url;

/**
 * Core renderer for theme_hagroz.
 *
 * Adds the banner + gradient page header, the dark footer, the help button
 * and the accessibility widget on top of Boost without copying Boost's layout templates.
 *
 * @package    theme_hagroz
 * @copyright  2026 Boson Tech S.A. <https://www.bosontechcr.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_renderer extends \theme_boost\output\core_renderer {

    /** @var bool Banner already printed on this page. */
    protected $hagroz_bannerdone = false;

    /**
     * Theme setting helper.
     *
     * @param string $name
     * @param mixed $default
     * @return mixed
     */
    protected function hagroz_setting(string $name, $default = '') {
        $value = $this->page->theme->settings->{$name} ?? null;
        return ($value === null || $value === '') ? $default : $value;
    }

    /**
     * Banner + page header with gradient (and course image when inside a course).
     *
     * @return string
     */
    public function full_header() {
        $header = parent::full_header();

        $style = '';
        $course = $this->page->course;
        if ($this->hagroz_setting('headercourseimage', 1) && $course && $course->id != SITEID) {
            $img = \core_course\external\course_summary_exporter::get_course_image($course);
            if ($img) {
                $style = '--hagroz-header-img: url("' . s($img) . '");';
            }
        }

        return $this->hagroz_banner() .
            \html_writer::div($header, 'hagroz-pageheader' . ($style ? ' has-image' : ''), ['style' => $style]);
    }

    /**
     * Top banner (uploaded image + social icons).
     *
     * @return string
     */
    protected function hagroz_banner(): string {
        if ($this->hagroz_bannerdone) {
            return '';
        }
        $this->hagroz_bannerdone = true;

        $theme = $this->page->theme;
        // An uploaded image wins; otherwise a client layer may ship client/banner.jpg (and banner-mobile.jpg).
        $desktop = $theme->setting_file_url('bannerimage', 'bannerimage') ?: $this->hagroz_client_image('banner');
        if (empty($desktop)) {
            return '';
        }
        $mobile = $theme->setting_file_url('bannerimagemobile', 'bannerimagemobile')
            ?: $this->hagroz_client_image('banner-mobile');

        $context = [
            'desktop' => $desktop,
            'mobile' => $mobile ?: null,
            'link' => (new moodle_url($this->hagroz_setting('bannerlink', '/')))->out(false),
            'sitename' => format_string(get_site()->fullname),
            'social' => $this->hagroz_social(),
        ];
        return $this->render_from_template('theme_hagroz/banner', $context);
    }

    /**
     * URL of an image shipped by the client layer (theme/hagroz/client/<name>.jpg|png|webp), if any.
     *
     * @param string $name file name without extension
     * @return string|null
     */
    protected function hagroz_client_image(string $name): ?string {
        foreach (['jpg', 'png', 'webp'] as $ext) {
            $file = dirname(__DIR__, 2) . "/client/{$name}.{$ext}";
            if (is_readable($file)) {
                return (new moodle_url("/theme/hagroz/client/{$name}.{$ext}", ['v' => filemtime($file)]))->out(false);
            }
        }
        return null;
    }

    /**
     * Social links context.
     *
     * @return array
     */
    protected function hagroz_social(): array {
        $links = [];
        $defs = [
            'facebook'  => ['Facebook', 'fa-brands fa-facebook-f'],
            'instagram' => ['Instagram', 'fa-brands fa-instagram'],
            'youtube'   => ['YouTube', 'fa-brands fa-youtube'],
            'linkedin'  => ['LinkedIn', 'fa-brands fa-linkedin-in'],
            'x'         => ['X', 'fa-brands fa-x-twitter'],
            'tiktok'    => ['TikTok', 'fa-brands fa-tiktok'],
            'whatsapp'  => ['WhatsApp', 'fa-brands fa-whatsapp'],
            'website'   => [get_string('website', 'theme_hagroz'), 'fa-solid fa-globe'],
        ];
        foreach ($defs as $key => [$label, $icon]) {
            $url = $this->hagroz_setting($key);
            if ($url) {
                $links[] = ['url' => $url, 'label' => $label, 'icon' => $icon, 'key' => $key];
            }
        }
        return $links;
    }

    /**
     * Dark footer, help button and accessibility widget.
     *
     * Called from the theme_boost/footer partial override (templates/theme_boost/footer.mustache),
     * so it renders inside #page, below the main content.
     *
     * @return string
     */
    public function hagroz_footer(): string {
        $columns = [];
        for ($i = 1; $i <= 3; $i++) {
            $title = $this->hagroz_setting('footertitle' . $i);
            $content = $this->hagroz_setting('footercontent' . $i);
            if ($title || $content) {
                $columns[] = [
                    'title' => format_string($title),
                    'content' => format_text($content, FORMAT_HTML, ['context' => \context_system::instance()]),
                ];
            }
        }
        $copyright = str_replace(['{year}', '{sitename}'], [date('Y'), format_string(get_site()->fullname)],
            $this->hagroz_setting('copyright', 'Copyright © {sitename} {year}'));
        $helpurl = $this->hagroz_setting('helpurl');

        $html = $this->render_from_template('theme_hagroz/footer', [
            'columns' => $columns,
            'hascolumns' => !empty($columns),
            'copyright' => format_string($copyright),
            'social' => $this->hagroz_social(),
            'langmenu' => $this->lang_menu(),
            'helpurl' => $helpurl ? (new moodle_url($helpurl))->out(false) : null,
        ]);

        if ($this->hagroz_setting('a11ywidget', 1)) {
            $html .= $this->render_from_template('theme_hagroz/a11y', []);
            $this->page->requires->js_call_amd('theme_hagroz/a11y', 'init');
        }
        return $html;
    }
}
