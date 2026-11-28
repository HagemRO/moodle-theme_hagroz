<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace theme_hagroz\privacy;

/**
 * Privacy provider: the theme stores no personal data on the server
 * (accessibility preferences live only in the user's browser).
 *
 * @package    theme_hagroz
 * @copyright  2026 Boson Tech S.A. <https://www.bosontechcr.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements \core_privacy\local\metadata\null_provider {
    /**
     * Reason string identifier.
     *
     * @return string
     */
    public static function get_reason(): string {
        return 'privacy:metadata';
    }
}
