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

use tool_certledger\local\ledger;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_certledger\local\completion::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_certledger\completion\custom_completion::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_certledger\observer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_certledger\task\expire_completion::class)]
/**
 * Tests for completion over the life of a credential, and for backup and restore.
 *
 * @package    mod_certledger
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_certledger\local\completion
 * @covers     \mod_certledger\completion\custom_completion
 * @covers     \mod_certledger\observer
 * @covers     \mod_certledger\task\expire_completion
 */
final class lifecycle_test extends \advanced_testcase {
    /** @var \tool_certledger_generator */
    private \tool_certledger_generator $generator;

    /** @var \stdClass */
    private \stdClass $course;

    /** @var int */
    private int $templateid;

    /** @var \stdClass */
    private \stdClass $activity;

    /** @var \frozen_clock */
    private \frozen_clock $clock;

    /**
     * An activity that is complete while the learner has a credential for ten days.
     */
    protected function setUp(): void {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        parent::setUp();
        $this->resetAfterTest();
        $this->clock = $this->mock_clock_with_frozen();
        $this->generator = $this->getDataGenerator()->get_plugin_generator('tool_certledger');
        $this->course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $this->templateid = $this->generator->create_template(['validitydays' => 10, 'renewaldays' => 5]);
        $this->activity = $this->create_activity();
    }

    /**
     * Adds an activity with the rule.
     *
     * @param array $record
     * @return \stdClass
     */
    private function create_activity(array $record = []): \stdClass {
        return $this->getDataGenerator()->create_module('certledger', $record + [
            'course' => $this->course->id,
            'templateid' => $this->templateid,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completioncredential' => 1,
        ]);
    }

    /**
     * Issues a credential.
     *
     * @param \stdClass $user
     * @return int Id
     */
    private function issue(\stdClass $user): int {
        return (int) $this->generator->create_credential(['templateid' => $this->templateid, 'userid' => $user->id])->id;
    }

    /**
     * State as it is stored, not calculated when somebody looks at it.
     *
     * @param \stdClass $user
     * @param \stdClass|null $activity
     * @return int
     */
    private function state(\stdClass $user, ?\stdClass $activity = null): int {
        global $DB;
        return (int) $DB->get_field('course_modules_completion', 'completionstate', [
            'coursemoduleid' => ($activity ?? $this->activity)->cmid,
            'userid' => $user->id,
        ]);
    }

    /**
     * After a revocation a second credential counts, and the expiry of the old one takes nothing away.
     */
    public function test_reissue(): void {
        $learner = $this->getDataGenerator()->create_and_enrol($this->course);
        $first = $this->issue($learner);
        ledger::revoke($first, 'error');
        $this->assertSame(COMPLETION_INCOMPLETE, $this->state($learner));
        $this->issue($learner);
        $this->assertSame(COMPLETION_COMPLETE, $this->state($learner));

        // Renewed before the end: the day on which the old one expires changes nothing.
        $this->clock->bump(6 * DAYSECS);
        $renewed = $this->issue($learner);
        $this->clock->bump(5 * DAYSECS);
        $this->assertSame(0, local\completion::expire());
        $this->assertSame(COMPLETION_COMPLETE, $this->state($learner));
        ledger::revoke($renewed, 'withdrawn');
        $this->assertSame(COMPLETION_INCOMPLETE, $this->state($learner));
    }

    /**
     * The daily task counts each learner once, also when it runs again, and leaves other courses and activities alone.
     */
    public function test_expiry_of_many(): void {
        $dg = $this->getDataGenerator();
        $learners = [];
        for ($i = 0; $i < 4; $i++) {
            $learners[] = $learner = $dg->create_and_enrol($this->course);
            $this->issue($learner);
        }
        $without = $this->create_activity(['completioncredential' => 0, 'completionview' => 1]);
        $cm = get_coursemodule_from_id('certledger', $without->cmid);
        (new \completion_info($this->course))->set_module_viewed($cm, $learners[0]->id);
        $this->assertSame(COMPLETION_COMPLETE, $this->state($learners[0], $without));

        $this->clock->bump(6 * DAYSECS);
        $this->issue($learners[3]);
        $this->clock->bump(4 * DAYSECS);
        $this->assertSame(3, local\completion::expire());
        $this->assertSame(0, local\completion::expire());
        $states = array_map(fn(\stdClass $learner): int => $this->state($learner), $learners);
        $incomplete = COMPLETION_INCOMPLETE;
        $this->assertSame([$incomplete, $incomplete, $incomplete, COMPLETION_COMPLETE], $states);
        $this->assertSame(COMPLETION_COMPLETE, $this->state($learners[0], $without));
    }

    /**
     * One credential completes the activity in every course, also in a hidden one, but only for people who are enrolled.
     */
    public function test_several_courses(): void {
        $dg = $this->getDataGenerator();
        $learner = $dg->create_and_enrol($this->course);
        $hidden = $dg->create_course(['enablecompletion' => 1, 'visible' => 0]);
        $foreign = $dg->create_course(['enablecompletion' => 1]);
        $dg->enrol_user($learner->id, $hidden->id);
        $activities = [
            $this->create_activity(['course' => $hidden->id]),
            $this->create_activity(['course' => $foreign->id]),
            $this->create_activity(['visible' => 0]),
        ];
        $this->issue($learner);
        $states = array_map(fn(\stdClass $activity): int => $this->state($learner, $activity), $activities);
        $this->assertSame([COMPLETION_COMPLETE, COMPLETION_INCOMPLETE, COMPLETION_COMPLETE], $states);
    }

    /**
     * After an erasure nobody is known to hold the credential, so the activity is open again within a day.
     */
    public function test_erased(): void {
        $learner = $this->getDataGenerator()->create_and_enrol($this->course);
        ledger::erase($this->issue($learner));
        $this->assertSame(1, local\completion::expire());
        $this->assertSame(COMPLETION_INCOMPLETE, $this->state($learner));
    }

    /**
     * Backs up the course and restores it as a new one.
     *
     * @param bool $users
     * @param bool $othersite Whether the file claims to come from another site
     * @return \stdClass The new activity, with cmid
     */
    private function copy_course(bool $users, bool $othersite = false): \stdClass {
        global $CFG, $DB;
        $this->setAdminUser();
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $backup = new \backup_controller(
            \backup::TYPE_1COURSE,
            $this->course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            get_admin()->id
        );
        $backup->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $backup->get_plan()->get_setting('users')->set_value($users);
        if ($users) {
            $backup->get_plan()->get_setting('userscompletion')->set_status(\backup_setting::NOT_LOCKED);
            $backup->get_plan()->get_setting('userscompletion')->set_value(true);
        }
        $backupid = $backup->get_backupid();
        $backup->execute_plan();
        $backup->destroy();
        if ($othersite) {
            $path = make_backup_temp_directory($backupid) . '/moodle_backup.xml';
            $xml = file_get_contents($path);
            $hash = '<original_site_identifier_hash>';
            $changed = preg_replace("~{$hash}\w+~", $hash . str_repeat('0', 32), $xml, 1, $count);
            $this->assertSame(1, $count);
            file_put_contents($path, $changed);
        }
        $courseid = \restore_dbops::create_new_course('Copy', 'copy' . random_int(1, 99999), $this->course->category);
        $restore = new \restore_controller(
            $backupid,
            $courseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            get_admin()->id,
            \backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($restore->execute_precheck());
        $restore->execute_plan();
        $restore->destroy();
        $copy = $DB->get_record('certledger', ['course' => $courseid], '*', MUST_EXIST);
        $copy->cmid = get_coursemodule_from_instance('certledger', $copy->id, $courseid, false, MUST_EXIST)->id;
        return $copy;
    }

    /**
     * A copy with users keeps their completion. The credentials themselves are no part of a backup.
     */
    public function test_restore_with_users(): void {
        global $DB;
        $holder = $this->getDataGenerator()->create_and_enrol($this->course);
        $other = $this->getDataGenerator()->create_and_enrol($this->course);
        $this->issue($holder);
        $copy = $this->copy_course(true);
        $this->assertEquals([$this->templateid, 1], [$copy->templateid, $copy->completioncredential]);
        $this->assertSame(COMPLETION_COMPLETE, $this->state($holder, $copy));
        $this->assertSame(COMPLETION_INCOMPLETE, $this->state($other, $copy));
        $this->assertSame(1, $DB->count_records(ledger::TABLE));
    }

    /**
     * A copy without users is empty, and works for the next people who are enrolled.
     */
    public function test_restore_without_users(): void {
        global $DB;
        $holder = $this->getDataGenerator()->create_and_enrol($this->course);
        $this->issue($holder);
        $copy = $this->copy_course(false);
        $this->assertFalse($DB->record_exists('course_modules_completion', ['coursemoduleid' => $copy->cmid]));
        $this->getDataGenerator()->enrol_user($holder->id, $copy->course);
        $this->assertSame(COMPLETION_COMPLETE, $this->state($holder, $copy));
    }

    /**
     * On another site the number of the template means something else, so the teacher has to choose one.
     */
    public function test_restore_on_another_site(): void {
        $holder = $this->getDataGenerator()->create_and_enrol($this->course);
        $this->issue($holder);
        $copy = $this->copy_course(false, true);
        $this->assertEquals(0, $copy->templateid);
        $this->getDataGenerator()->enrol_user($holder->id, $copy->course);
        $this->assertSame(COMPLETION_INCOMPLETE, $this->state($holder, $copy));
    }

    /**
     * Deleting a course does not touch credentials.
     */
    public function test_deleted_course(): void {
        global $DB;
        $learner = $this->getDataGenerator()->create_and_enrol($this->course);
        $id = $this->issue($learner);
        delete_course($this->course, false);
        $this->assertSame(0, $DB->count_records('certledger'));
        $this->assertSame('active', $DB->get_field(ledger::TABLE, 'status', ['id' => $id]));
        ledger::revoke($id, 'error');
        $this->assertSame(0, local\completion::expire());
    }
}
