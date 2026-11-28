<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Theme Hagroz - configuration. Child of Boost.
 *
 * @package    theme_hagroz
 * @copyright  2026 Boson Tech S.A. <https://www.bosontechcr.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/lib.php');

$THEME->name = 'hagroz';
$THEME->parents = ['boost'];
$THEME->sheets = [];
$THEME->editor_sheets = [];
$THEME->usefallback = true;

$THEME->scss = function($theme) {
    return theme_hagroz_get_main_scss_content($theme);
};
$THEME->prescsscallback = 'theme_hagroz_get_pre_scss';
$THEME->extrascsscallback = 'theme_hagroz_get_extra_scss';

// Reuse Boost's layouts exactly, so core changes in Boost keep working.
$THEME->layouts = (function () {
    global $CFG;
    $THEME = new stdClass();
    require(__DIR__ . '/../boost/config.php');
    return $THEME->layouts;
})();

$THEME->rendererfactory = 'theme_overridden_renderer_factory';
$THEME->requiredblocks = '';
$THEME->addblockposition = BLOCK_ADDBLOCK_POSITION_FLATNAV;
$THEME->iconsystem = \core\output\icon_system::FONTAWESOME;
$THEME->haseditswitch = true;
$THEME->usescourseindex = true;
$THEME->activityheaderconfig = ['notitle' => true];
$THEME->enable_dock = false;
$THEME->yuicssmodules = [];
