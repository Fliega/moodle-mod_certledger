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

namespace mod_certledger\local;

use tool_certledger\api;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/completionlib.php');

/**
 * Keeps the completion of activities in line with the credentials.
 *
 * @package    mod_certledger
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class completion {
    /**
     * Checks all activities for a template again after a credential of a person has changed.
     *
     * @param int $templateid
     * @param int $userid
     */
    public static function update(int $templateid, int $userid): void {
        global $DB;
        $activities = $DB->get_records('certledger', ['templateid' => $templateid, 'completioncredential' => 1], 'id');
        foreach ($activities as $activity) {
            self::check((int) $activity->id, (int) $activity->course, $userid);
        }
    }

    /**
     * Checks the activities of a course for a person who may have got the credential before joining it.
     *
     * @param int $courseid
     * @param int $userid
     */
    public static function update_course(int $courseid, int $userid): void {
        global $DB;
        foreach ($DB->get_records('certledger', ['course' => $courseid, 'completioncredential' => 1], 'id') as $activity) {
            self::update_activity($activity, $userid);
        }
    }

    /**
     * Checks one activity for a person who may have got the credential before the activity was added.
     *
     * @param \stdClass $activity Record of the activity
     * @param int $userid
     */
    public static function update_activity(\stdClass $activity, int $userid): void {
        if ($activity->completioncredential && api::is_certified((int) $activity->templateid, $userid)) {
            self::check((int) $activity->id, (int) $activity->course, $userid);
        }
    }

    /**
     * Takes back completions of people whose credential has expired. Nothing else tells when that happens.
     *
     * @return int Number of completions that were checked again
     */
    public static function expire(): int {
        global $DB;
        $sql = "SELECT cmc.id, cmc.userid, a.id AS activityid, a.course, a.templateid
                  FROM {course_modules_completion} cmc
                  JOIN {course_modules} cm ON cm.id = cmc.coursemoduleid
                  JOIN {modules} m ON m.id = cm.module AND m.name = 'certledger'
                  JOIN {certledger} a ON a.id = cm.instance
                 WHERE a.completioncredential = 1 AND cmc.completionstate <> :incomplete
              ORDER BY cmc.id";
        $count = 0;
        $completions = $DB->get_recordset_sql($sql, ['incomplete' => COMPLETION_INCOMPLETE]);
        foreach ($completions as $completion) {
            if (!api::is_certified((int) $completion->templateid, (int) $completion->userid)) {
                self::check((int) $completion->activityid, (int) $completion->course, (int) $completion->userid);
                $count++;
            }
        }
        $completions->close();
        return $count;
    }

    /**
     * Lets Moodle find out again whether an activity is complete.
     *
     * @param int $activityid
     * @param int $courseid
     * @param int $userid
     */
    private static function check(int $activityid, int $courseid, int $userid): void {
        $cm = get_fast_modinfo($courseid)->get_instances_of('certledger')[$activityid] ?? null;
        if (!$cm || !is_enrolled(\core\context\course::instance($courseid), $userid)) {
            return;
        }
        $completion = new \completion_info(get_course($courseid));
        if ($completion->is_enabled($cm) == COMPLETION_TRACKING_AUTOMATIC) {
            $completion->update_state($cm, COMPLETION_UNKNOWN, $userid);
        }
    }
}
