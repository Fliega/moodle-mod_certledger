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

/**
 * Callbacks of the credential activity.
 *
 * @package    mod_certledger
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * What the activity supports.
 *
 * @param string $feature
 * @return bool|string|null Null if it is unknown
 */
function certledger_supports(string $feature): bool|string|null {
    return match ($feature) {
        FEATURE_GROUPS, FEATURE_GROUPINGS, FEATURE_MOD_INTRO, FEATURE_SHOW_DESCRIPTION, FEATURE_BACKUP_MOODLE2,
        FEATURE_COMPLETION_TRACKS_VIEWS, FEATURE_COMPLETION_HAS_RULES => true,
        FEATURE_GRADE_HAS_GRADE, FEATURE_GRADE_OUTCOMES => false,
        FEATURE_MOD_PURPOSE => MOD_PURPOSE_CONTENT,
        default => null,
    };
}

/**
 * Adds an activity.
 *
 * @param \stdClass $data
 * @param \mod_certledger_mod_form|null $mform
 * @return int Id
 */
function certledger_add_instance(\stdClass $data, $mform = null): int {
    global $DB;
    $data->timemodified = \core\di::get(\core\clock::class)->time();
    return $DB->insert_record('certledger', $data);
}

/**
 * Changes an activity.
 *
 * @param \stdClass $data
 * @param \mod_certledger_mod_form|null $mform
 * @return bool
 */
function certledger_update_instance(\stdClass $data, $mform = null): bool {
    global $DB;
    $data->id = $data->instance;
    $data->timemodified = \core\di::get(\core\clock::class)->time();
    return $DB->update_record('certledger', $data);
}

/**
 * Deletes an activity. Credentials are not affected.
 *
 * @param int $id
 * @return bool
 */
function certledger_delete_instance(int $id): bool {
    global $DB;
    return $DB->delete_records('certledger', ['id' => $id]);
}

/**
 * Data for the course page and for completion.
 *
 * @param \stdClass $coursemodule
 * @return \cached_cm_info|false
 */
function certledger_get_coursemodule_info(\stdClass $coursemodule): \cached_cm_info|false {
    global $DB;
    $fields = 'id, name, intro, introformat, completioncredential';
    $activity = $DB->get_record('certledger', ['id' => $coursemodule->instance], $fields);
    if (!$activity) {
        return false;
    }
    $info = new \cached_cm_info();
    $info->name = $activity->name;
    if ($coursemodule->showdescription) {
        $info->content = format_module_intro('certledger', $activity, $coursemodule->id, false);
    }
    if ((int) $coursemodule->completion === COMPLETION_TRACKING_AUTOMATIC) {
        $info->customdata['customcompletionrules']['completioncredential'] = $activity->completioncredential;
    }
    return $info;
}
