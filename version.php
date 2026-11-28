<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Hagroz theme by Boson Tech S.A. (Costa Rica) - version.
 *
 * @package    theme_hagroz
 * @copyright  2026 Boson Tech S.A. <https://www.bosontechcr.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'theme_hagroz';
$plugin->version   = 2026112801;
$plugin->release   = '0.2.0';
$plugin->maturity  = MATURITY_BETA;
$plugin->requires  = 2025100600; // Moodle 5.1+ (/public layout). Target: 5.3 LTS.
$plugin->supported = [501, 503];
$plugin->dependencies = [
    'theme_boost' => ANY_VERSION,
];
