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
 * Shows the activity.
 *
 * @package    mod_certledger
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/completionlib.php');

$id = required_param('id', PARAM_INT);
$page = optional_param('page', 0, PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'certledger');
require_login($course, true, $cm);
$context = \core\context\module::instance($cm->id);
require_capability('mod/certledger:view', $context);
$activity = $DB->get_record('certledger', ['id' => $cm->instance], '*', MUST_EXIST);

$event = \mod_certledger\event\course_module_viewed::create(['objectid' => $activity->id, 'context' => $context]);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('certledger', $activity);
$event->trigger();
(new completion_info($course))->set_module_viewed($cm);
\mod_certledger\local\completion::update_activity($activity, (int) $USER->id);

$PAGE->set_url('/mod/certledger/view.php', ['id' => $cm->id, 'page' => $page]);
$PAGE->set_title(format_string($course->shortname) . ': ' . format_string($activity->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_activity_record($activity);

$view = new \mod_certledger\output\view_page($activity, $cm, $page);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_certledger/view', $view->export_for_template($OUTPUT));
echo $OUTPUT->footer();
