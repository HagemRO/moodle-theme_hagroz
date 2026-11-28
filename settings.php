<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Hagroz theme - settings.
 *
 * @package    theme_hagroz
 * @copyright  2026 Boson Tech S.A. <https://www.bosontechcr.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/lib.php');

if ($ADMIN->fulltree) {
    $settings = new theme_boost_admin_settingspage_tabs('themesettinghagroz', get_string('configtitle', 'theme_hagroz'));
    $reset = 'theme_reset_all_caches';

    // ---- General / colores ----
    $page = new admin_settingpage('theme_hagroz_general', get_string('generalsettings', 'theme_hagroz'));

    $colors = [
        'brandcolor'   => '#1E88E5',
        'darkblue'     => '#0D3B66',
        'headingcolor' => '#0D3B66',
        'buttoncolor'  => '#1E88E5',
        'accentcolor'  => '#F28C28',
        'footercolor'  => '#1F2933',
    ];
    foreach ($colors as $name => $default) {
        $s = new admin_setting_configcolourpicker('theme_hagroz/' . $name,
            get_string($name, 'theme_hagroz'), get_string($name . '_desc', 'theme_hagroz'), theme_hagroz_default($name, $default));
        $s->set_updatedcallback($reset);
        $page->add($s);
    }

    $s = new admin_setting_configcheckbox('theme_hagroz/mb2compat',
        get_string('mb2compat', 'theme_hagroz'), get_string('mb2compat_desc', 'theme_hagroz'), theme_hagroz_default('mb2compat', 0));
    $s->set_updatedcallback($reset);
    $page->add($s);

    $s = new admin_setting_configcheckbox('theme_hagroz/a11ywidget',
        get_string('a11ywidget', 'theme_hagroz'), get_string('a11ywidget_desc', 'theme_hagroz'), 1);
    $page->add($s);

    $settings->add($page);

    // ---- Banner y encabezado ----
    $page = new admin_settingpage('theme_hagroz_header', get_string('headersettings', 'theme_hagroz'));

    $s = new admin_setting_configstoredfile('theme_hagroz/bannerimage',
        get_string('bannerimage', 'theme_hagroz'), get_string('bannerimage_desc', 'theme_hagroz'), 'bannerimage', 0,
        ['maxfiles' => 1, 'accepted_types' => ['web_image']]);
    $s->set_updatedcallback($reset);
    $page->add($s);

    $s = new admin_setting_configstoredfile('theme_hagroz/bannerimagemobile',
        get_string('bannerimagemobile', 'theme_hagroz'), get_string('bannerimagemobile_desc', 'theme_hagroz'),
        'bannerimagemobile', 0, ['maxfiles' => 1, 'accepted_types' => ['web_image']]);
    $page->add($s);

    $s = new admin_setting_configtext('theme_hagroz/bannermaxheight',
        get_string('bannermaxheight', 'theme_hagroz'), get_string('bannermaxheight_desc', 'theme_hagroz'),
        theme_hagroz_default('bannermaxheight', 240), PARAM_INT);
    $s->set_updatedcallback($reset);
    $page->add($s);

    $page->add(new admin_setting_configtext('theme_hagroz/bannerlink',
        get_string('bannerlink', 'theme_hagroz'), '', '/', PARAM_RAW_TRIMMED));

    $page->add(new admin_setting_configcheckbox('theme_hagroz/headercourseimage',
        get_string('headercourseimage', 'theme_hagroz'), get_string('headercourseimage_desc', 'theme_hagroz'), 1));

    $page->add(new admin_setting_configtext('theme_hagroz/helpurl',
        get_string('helpurl', 'theme_hagroz'), get_string('helpurl_desc', 'theme_hagroz'),
        theme_hagroz_default('helpurl', ''), PARAM_RAW_TRIMMED));

    $settings->add($page);

    // ---- Redes y footer ----
    $page = new admin_settingpage('theme_hagroz_footer', get_string('footersettings', 'theme_hagroz'));

    $page->add(new admin_setting_heading('theme_hagroz/socialheading', get_string('socialheading', 'theme_hagroz'),
        get_string('socialheading_desc', 'theme_hagroz')));
    foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn',
            'x' => 'X (Twitter)', 'tiktok' => 'TikTok', 'whatsapp' => 'WhatsApp'] as $key => $label) {
        $page->add(new admin_setting_configtext('theme_hagroz/' . $key, $label, '', theme_hagroz_default($key, ''), PARAM_URL));
    }
    $page->add(new admin_setting_configtext('theme_hagroz/website', get_string('website', 'theme_hagroz'), '',
        theme_hagroz_default('website', ''), PARAM_URL));

    for ($i = 1; $i <= 3; $i++) {
        $page->add(new admin_setting_configtext('theme_hagroz/footertitle' . $i,
            get_string('footertitle', 'theme_hagroz', $i), '',
            theme_hagroz_default('footertitle' . $i, ''), PARAM_TEXT));
        $page->add(new admin_setting_confightmleditor('theme_hagroz/footercontent' . $i,
            get_string('footercontent', 'theme_hagroz', $i), get_string('footercontent_desc', 'theme_hagroz'),
            theme_hagroz_default('footercontent' . $i, '')));
    }

    $page->add(new admin_setting_configtext('theme_hagroz/copyright',
        get_string('copyright', 'theme_hagroz'), get_string('copyright_desc', 'theme_hagroz'),
        theme_hagroz_default('copyright', 'Copyright © {sitename} {year}'), PARAM_TEXT));

    $settings->add($page);

    // ---- Avanzado ----
    $page = new admin_settingpage('theme_hagroz_advanced', get_string('advancedsettings', 'theme_hagroz'));

    $s = new admin_setting_scsscode('theme_hagroz/scsspre',
        get_string('rawscsspre', 'theme_hagroz'), get_string('rawscsspre_desc', 'theme_hagroz'), '', PARAM_RAW);
    $s->set_updatedcallback($reset);
    $page->add($s);

    $s = new admin_setting_scsscode('theme_hagroz/scss',
        get_string('rawscss', 'theme_hagroz'), get_string('rawscss_desc', 'theme_hagroz'), '', PARAM_RAW);
    $s->set_updatedcallback($reset);
    $page->add($s);

    $settings->add($page);
}
