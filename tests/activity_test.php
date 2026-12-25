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

use mod_certledger\output\view_page;
use tool_certledger\local\ledger;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_certledger\local\completion::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_certledger\completion\custom_completion::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_certledger\observer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_certledger\task\expire_completion::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_certledger\output\view_page::class)]
/**
 * Tests for the credential activity.
 *
 * @package    mod_certledger
 * @category   test
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_certledger\local\completion
 * @covers     \mod_certledger\completion\custom_completion
 * @covers     \mod_certledger\observer
 * @covers     \mod_certledger\task\expire_completion
 * @covers     \mod_certledger\output\view_page
 */
final class activity_test extends \advanced_testcase {
    /** @var \tool_certledger_generator */
    private \tool_certledger_generator $generator;

    /** @var \stdClass */
    private \stdClass $course;

    /**
     * Every test starts with an empty course.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->generator = $this->getDataGenerator()->get_plugin_generator('tool_certledger');
        $this->course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
    }

    /**
     * Adds an activity.
     *
     * @param array $record
     * @return \stdClass
     */
    private function create_activity(array $record = []): \stdClass {
        return $this->getDataGenerator()->create_module('certledger', $record + ['course' => $this->course->id]);
    }

    /**
     * Copies an activity by backup and restore.
     *
     * @param \stdClass $activity
     * @return int Id of the copy
     */
    private function copy_activity(\stdClass $activity): int {
        global $DB, $USER;
        $backup = new \backup_controller(
            \backup::TYPE_1ACTIVITY,
            $activity->cmid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $backup->get_backupid();
        $backup->execute_plan();
        $backup->destroy();
        $restore = new \restore_controller(
            $backupid,
            $this->course->id,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_CURRENT_ADDING
        );
        $this->assertTrue($restore->execute_precheck());
        $restore->execute_plan();
        $restore->destroy();
        return (int) $DB->get_field_sql('SELECT MAX(id) FROM {certledger}');
    }

    /**
     * What someone sees.
     *
     * @param \stdClass $activity
     * @param \stdClass $user
     * @return array
     */
    private function view(\stdClass $activity, \stdClass $user): array {
        global $DB, $PAGE;
        $this->setUser($user);
        $cm = get_fast_modinfo($this->course)->get_cm($activity->cmid);
        $PAGE->set_url('/mod/certledger/view.php', ['id' => $cm->id]);
        $record = $DB->get_record('certledger', ['id' => $activity->id]);
        return (new view_page($record, $cm))->export_for_template($PAGE->get_renderer('core'));
    }

    /**
     * Completion follows the credential: issued, expired, issued again, revoked.
     */
    public function test_completion(): void {
        $clock = $this->mock_clock_with_frozen();
        $learner = $this->getDataGenerator()->create_and_enrol($this->course);
        $stranger = $this->getDataGenerator()->create_user();
        $templateid = $this->generator->create_template(['validitydays' => 10]);
        $activity = $this->create_activity([
            'templateid' => $templateid,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completioncredential' => 1,
        ]);
        $cm = get_fast_modinfo($this->course)->get_cm($activity->cmid);
        $state = fn(): int => (int) (new \completion_info($this->course))->get_data($cm, false, $learner->id)->completionstate;
        $this->assertSame(COMPLETION_INCOMPLETE, $state());

        $this->generator->create_credential(['templateid' => $templateid, 'userid' => $learner->id]);
        $this->generator->create_credential(['templateid' => $templateid, 'userid' => $stranger->id]);
        $this->assertSame(COMPLETION_COMPLETE, $state());

        $this->expectOutputRegex('/again: 0\s.*again: 1\s/s');
        (new task\expire_completion())->execute();
        $this->assertSame(COMPLETION_COMPLETE, $state());
        $clock->bump(10 * DAYSECS);
        (new task\expire_completion())->execute();
        $this->assertSame(COMPLETION_INCOMPLETE, $state());

        $issue = $this->generator->create_credential(['templateid' => $templateid, 'userid' => $learner->id]);
        $this->assertSame(COMPLETION_COMPLETE, $state());
        ledger::revoke((int) $issue->id, 'error');
        $this->assertSame(COMPLETION_INCOMPLETE, $state());

        $details = new completion\custom_completion($cm, (int) $learner->id);
        $this->assertSame(['completioncredential'], array_keys($details->get_custom_rule_descriptions()));
    }

    /**
     * Whoever holds the credential before joining the course, or before the activity is added, completes the activity too.
     */
    public function test_completion_of_holders(): void {
        global $DB;
        $templateid = $this->generator->create_template();
        $early = $this->getDataGenerator()->create_and_enrol($this->course);
        $late = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_and_enrol($this->course);
        foreach ([$early, $late] as $holder) {
            $this->generator->create_credential(['templateid' => $templateid, 'userid' => $holder->id]);
        }
        $activity = $this->create_activity([
            'templateid' => $templateid,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completioncredential' => 1,
        ]);
        $cm = get_fast_modinfo($this->course)->get_cm($activity->cmid);
        $state = fn(\stdClass $user): int =>
            (int) (new \completion_info($this->course))->get_data($cm, false, $user->id)->completionstate;

        $this->getDataGenerator()->enrol_user($late->id, $this->course->id);
        $this->assertSame(COMPLETION_COMPLETE, $state($late));

        $record = $DB->get_record('certledger', ['id' => $activity->id], '*', MUST_EXIST);
        $this->assertSame(COMPLETION_INCOMPLETE, $state($early));
        local\completion::update_activity($record, (int) $early->id);
        local\completion::update_activity($record, (int) $other->id);
        $this->assertSame([COMPLETION_COMPLETE, COMPLETION_INCOMPLETE], [$state($early), $state($other)]);
    }

    /**
     * Learners see their own credential, teachers those of their learners.
     */
    public function test_view(): void {
        $learner = $this->getDataGenerator()->create_and_enrol($this->course, 'student', ['lastname' => 'A']);
        $this->getDataGenerator()->create_and_enrol($this->course, 'student', ['lastname' => 'B']);
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $templateid = $this->generator->create_template(['courses' => [$this->course->id]]);
        $activity = $this->create_activity(['templateid' => $templateid]);

        $data = $this->view($activity, $learner);
        $this->assertNull($data['own']['credential']);
        $this->assertFalse($data['own']['courses'][0]['completed']);
        $this->assertNull($data['report']);

        $this->generator->create_credential(['templateid' => $templateid, 'userid' => $learner->id]);
        $data = $this->view($activity, $learner);
        $this->assertSame('Never', $data['own']['credential']['expires']);
        $this->assertNotNull($data['own']['credential']['documenturl']);

        $data = $this->view($activity, guest_user());
        $this->assertSame(['Fire safety', null, null], [$data['name'], $data['own'], $data['report']]);

        $data = $this->view($activity, $teacher);
        $this->assertNull($data['own']);
        $credentials = array_column($data['report']['rows'], 'credential');
        $this->assertCount(2, $credentials);
        $this->assertSame(['Valid', null], [$credentials[0]['status']['label'], $credentials[1]]);
        $this->assertNull($credentials[0]['documenturl']);
    }

    /**
     * With separate groups, a teacher sees only the own group.
     */
    public function test_groups(): void {
        $learner = $this->getDataGenerator()->create_and_enrol($this->course);
        $this->getDataGenerator()->create_and_enrol($this->course);
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'teacher');
        $activity = $this->create_activity(['groupmode' => SEPARATEGROUPS]);
        $this->assertFalse($this->view($activity, $teacher)['report']['hasrows']);

        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        groups_add_member($group, $learner);
        groups_add_member($group, $teacher);
        $rows = $this->view($activity, $teacher)['report']['rows'];
        $this->assertSame([fullname($learner)], array_column($rows, 'person'));
    }

    /**
     * A copy keeps its template, unless the template is gone.
     */
    public function test_backup(): void {
        global $DB;
        $this->setAdminUser();
        $activity = $this->create_activity([
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completioncredential' => 1,
        ]);
        $cm = get_fast_modinfo($this->course)->get_cm($activity->cmid);
        $copy = $DB->get_record('certledger', ['id' => $this->copy_activity($activity)], '*', MUST_EXIST);
        $this->assertEquals([$activity->templateid, 1], [$copy->templateid, $copy->completioncredential]);

        $DB->delete_records('tool_certledger_templates', ['id' => $activity->templateid]);
        $copy = $DB->get_record('certledger', ['id' => $this->copy_activity($activity)], '*', MUST_EXIST);
        $this->assertEquals(0, $copy->templateid);
        $this->assertSame(['missing' => true], $this->view((object) ['id' => $copy->id, 'cmid' => $cm->id], get_admin()));

        $this->assertTrue(certledger_delete_instance((int) $activity->id));
        $this->assertFalse($DB->record_exists('certledger', ['id' => $activity->id]));
    }
}
