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
 * Creates the data for the test plan on a test site: a course with groups, a template, activities and credentials.
 *
 * @package    mod_certledger
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use tool_certledger\local\issuing;
use tool_certledger\local\ledger;
use tool_certledger\local\template_manager;

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/enrollib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/group/lib.php');
require_once($CFG->dirroot . '/user/lib.php');

[$options, $unknown] = cli_get_params(['learners' => 300, 'password' => '', 'help' => false], ['h' => 'help']);
if ($unknown) {
    cli_error(get_string('cliunknowoption', 'admin', implode(PHP_EOL, $unknown)));
}
if ($options['help'] || $options['password'] === '') {
    cli_writeln('Creates test data for the credential activity. For test sites only.

--password=TEXT   Password of the new accounts. Required
--learners=300    Number of learners, 20 to 5000');
    exit($options['help'] ? 0 : 1);
}
if (!$CFG->debugdeveloper) {
    cli_error('This script needs a test site with the debugging level DEVELOPER.');
}
if ($DB->record_exists('course', ['shortname' => 'CRANE'])) {
    cli_error('The data exists already. Start with a fresh site.');
}
$count = min(5000, max(20, (int) $options['learners']));
\core\session\manager::set_user(get_admin());

$course = create_course((object) [
    'shortname' => 'CRANE',
    'fullname' => 'Crane & hoist: practice',
    'category' => \core_course_category::get_default()->id,
    'enablecompletion' => 1,
    'groupmode' => SEPARATEGROUPS,
]);
$people = [];
$adduser = function (
    string $username,
    string $first,
    string $last,
    string $role,
    int $end = 0
) use (
    $CFG,
    $DB,
    $course,
    $options,
    &$people
): void {
    $user = (object) [
        'username' => $username,
        'password' => $options['password'],
        'firstname' => 'New',
        'lastname' => 'Person',
        'email' => "{$username}@example.com",
        'emailstop' => 1,
        'confirmed' => 1,
        'mnethostid' => $CFG->mnet_localhost_id,
    ];
    $id = method_exists(\core\user::class, 'create_user') ? \core\user::create_user($user) : user_create_user($user);
    // Straight into the table, as names from other systems may hold what the form removes.
    $DB->update_record('user', (object) ['id' => $id, 'firstname' => $first, 'lastname' => $last]);
    $roleid = $DB->get_field('role', 'id', ['shortname' => $role], MUST_EXIST);
    enrol_try_internal_enrol($course->id, $id, $roleid, 0, $end);
    $people[$username] = $id;
};

$adduser('crteacher', 'Tess', 'Teacher', 'editingteacher');
$adduser('crtutor', 'Tom', 'Tutor', 'teacher');
$adduser('crnogroup', 'Nora', 'Nogroup', 'teacher');
$names = [['<b>Ann</b>', 'O\'Brien'], ['Zoë', 'Müller-Łukasiewicz'], ['山田', '太郎'],
    [str_repeat('Maximiliana ', 7), str_repeat('Wolkenstein-', 7) . 'Trostburg']];
for ($i = 1; $i <= $count; $i++) {
    [$first, $last] = $names[$i - 1] ?? ['Learner', sprintf('Number %04d', $i)];
    // The enrolment of learner 13 has ended.
    $adduser(sprintf('cr%04d', $i), $first, $last, 'student', $i === 13 ? time() - DAYSECS : 0);
}
$groups = [];
for ($i = 1; $i <= 6; $i++) {
    $name = $i === 2 ? 'Yard "B" & <i>co</i>' : "Yard {$i}";
    $groups[$i] = groups_create_group((object) ['courseid' => $course->id, 'name' => $name]);
}
// The last five learners and one tutor are in no group.
for ($i = 1; $i <= $count - 5; $i++) {
    groups_add_member($groups[($i - 1) % 6 + 1], $people[sprintf('cr%04d', $i)]);
}
groups_add_member($groups[1], $people['crtutor']);
cli_writeln("People: {$count} learners cr0001 to " . sprintf('cr%04d', $count) . ', crteacher, crtutor, crnogroup');

$templateid = template_manager::save((object) [
    'name' => 'Crane & hoist',
    'description' => 'Lifts loads safely with a radius <12 m.',
    'ceucredits' => 4,
    'validitydays' => 365,
    'renewaldays' => 30,
]);
$addactivity = function (string $module, string $name, array $data) use ($course): \stdClass {
    [, , , , $info] = prepare_new_moduleinfo_data($course, $module, 1);
    foreach ($data + ['name' => $name] as $key => $value) {
        $info->$key = $value;
    }
    return add_moduleinfo($info, $course);
};
$credential = $addactivity('certledger', 'Crane & hoist licence', [
    'templateid' => $templateid,
    'completion' => COMPLETION_TRACKING_AUTOMATIC,
    'completioncredential' => 1,
    'groupmode' => SEPARATEGROUPS,
]);
$condition = \availability_completion\condition::get_json($credential->coursemodule, COMPLETION_COMPLETE);
$addactivity('page', 'Advanced practice', [
    'page' => ['text' => 'For holders of the licence only.', 'format' => FORMAT_HTML, 'itemid' => 0],
    'display' => 5,
    'printintro' => 0,
    'printlastmodified' => 0,
    'availability' => json_encode(\core_availability\tree::get_root_json([$condition])),
]);
rebuild_course_cache($course->id);

// Two learners out of three have the licence.
$start = microtime(true);
$issued = 0;
for ($i = 1; $i <= $count; $i++) {
    if ($i % 3) {
        issuing::start($templateid, $people[sprintf('cr%04d', $i)]);
        $issued++;
    }
}
cli_writeln(sprintf('Issued: %d in %.1f s', $issued, microtime(true) - $start));
$conditions = ['templateid' => $templateid, 'userid' => $people['cr0005']];
ledger::revoke((int) $DB->get_field(ledger::TABLE, 'id', $conditions, MUST_EXIST), 'withdrawn', 'Accident <2 weeks ago');

$conditions = ['coursemoduleid' => $credential->coursemodule, 'completionstate' => COMPLETION_COMPLETE];
cli_writeln("Course: {$course->id}, activity: {$credential->coursemodule}");
cli_writeln('Completed activities: ' . $DB->count_records('course_modules_completion', $conditions));
