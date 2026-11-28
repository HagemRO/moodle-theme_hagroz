<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Theme Hagroz - library functions (SCSS callbacks, file serving).
 *
 * @package    theme_hagroz
 * @copyright  2026 Boson Tech S.A. <https://www.bosontechcr.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Default value for a theme setting, overridable by a client customisation layer.
 *
 * A fork for a specific client can add client/defaults.php returning ['setting' => 'value', ...]
 * without touching the common code (so upstream updates merge cleanly).
 *
 * @param string $name
 * @param mixed $fallback
 * @return mixed
 */
function theme_hagroz_default(string $name, $fallback) {
    static $client = null;
    if ($client === null) {
        $file = __DIR__ . '/client/defaults.php';
        $client = file_exists($file) ? (array)(include($file)) : [];
    }
    return array_key_exists($name, $client) ? $client[$name] : $fallback;
}

/**
 * Main SCSS: Boost default preset (Bootstrap 5 + Moodle core styles).
 *
 * @param theme_config $theme
 * @return string
 */
function theme_hagroz_get_main_scss_content($theme) {
    $boostdir = \core_component::get_component_directory('theme_boost');
    return file_get_contents($boostdir . '/scss/preset/default.scss');
}

/**
 * Pre SCSS: variables from settings + scss/pre.scss + raw pre SCSS.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_hagroz_get_pre_scss($theme) {
    $map = [
        'brandcolor'   => 'hagroz-cyan',
        'darkblue'     => 'hagroz-blue',
        'headingcolor' => 'hagroz-heading',
        'buttoncolor'  => 'hagroz-green',
        'accentcolor'  => 'hagroz-orange',
        'footercolor'  => 'hagroz-footer',
    ];
    $scss = '';
    foreach ($map as $setting => $var) {
        $value = $theme->settings->{$setting} ?? '';
        if (!empty($value) && preg_match('/^(#[0-9a-fA-F]{3,8}|rgba?\([0-9.,\s%\/]+\))$/', trim($value))) {
            $scss .= '$' . $var . ': ' . trim($value) . ";\n";
        }
    }
    $scss .= file_get_contents(__DIR__ . '/scss/pre.scss');
    if (!empty($theme->settings->scsspre)) {
        $scss .= "\n" . $theme->settings->scsspre;
    }
    return $scss;
}

/**
 * Extra SCSS: scss/post.scss + MB2 compatibility layer + raw SCSS.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_hagroz_get_extra_scss($theme) {
    $scss = file_get_contents(__DIR__ . '/scss/post.scss');
    if (!empty($theme->settings->mb2compat)) {
        $scss .= "\n" . file_get_contents(__DIR__ . '/scss/mb2compat.scss');
    }
    if (file_exists(__DIR__ . '/client/client.scss')) {
        $scss .= "\n" . file_get_contents(__DIR__ . '/client/client.scss');
    }
    $height = (int)($theme->settings->bannermaxheight ?? 0);
    if ($height > 0) {
        $scss .= "\n.hagroz-banner img { max-height: {$height}px; }";
    }
    if (!empty($theme->settings->scss)) {
        $scss .= "\n" . $theme->settings->scss;
    }
    return $scss;
}

/**
 * Serve theme setting files (banner, logos).
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function theme_hagroz_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel == CONTEXT_SYSTEM && in_array($filearea, ['bannerimage', 'bannerimagemobile'])) {
        $theme = theme_config::load('hagroz');
        if (!array_key_exists('cacheability', $options)) {
            $options['cacheability'] = 'public';
        }
        return $theme->setting_file_serve($filearea, $args, $forcedownload, $options);
    }
    send_file_not_found();
}
