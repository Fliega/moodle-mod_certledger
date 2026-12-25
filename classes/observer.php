<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

declare(strict_types=1);

namespace mod_certledger;

/**
 * Reacts to changes of credentials and to enrolments.
 *
 * @package    mod_certledger
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * Checks completion again.
     *
     * @param \core\event\base $event Credential issued or revoked
     */
    public static function credential_changed(\core\event\base $event): void {
        if ($event->relateduserid) {
            local\completion::update((int) $event->other['templateid'], (int) $event->relateduserid);
        }
    }

    /**
     * Checks completion for somebody who may hold the credential already.
     *
     * @param \core\event\user_enrolment_created $event
     */
    public static function user_enrolled(\core\event\user_enrolment_created $event): void {
        local\completion::update_course((int) $event->courseid, (int) $event->relateduserid);
    }
}
