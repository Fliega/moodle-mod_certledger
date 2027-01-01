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
use tool_certledger\local\template_manager;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_certledger\output\view_page::class)]
/**
 * Tests for who sees what on the page of the activity.
 *
 * @package    mod_certledger
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_certledger\output\view_page
 */
final class access_test extends \advanced_testcase {
    /** @var \tool_certledger_generator */
    private \tool_certledger_generator $generator;

    /** @var \stdClass */
    private \stdClass $course;

    /**
     * A course without activities.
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
     * What a person gets on the page.
     *
     * @param \stdClass $activity
     * @param \stdClass $user
     * @param int $page
     * @return array Data and HTML
     */
    private function view(\stdClass $activity, \stdClass $user, int $page = 0): array {
        global $DB, $PAGE;
        $this->setUser($user);
        $PAGE = new \moodle_page();
        $cm = get_fast_modinfo($this->course)->get_cm($activity->cmid);
        $PAGE->set_url('/mod/certledger/view.php', ['id' => $cm->id]);
        $PAGE->set_context($cm->context);
        $renderer = $PAGE->get_renderer('core');
        $record = $DB->get_record('certledger', ['id' => $activity->id], '*', MUST_EXIST);
        $data = (new view_page($record, $cm, $page))->export_for_template($renderer);
        return [$data, $renderer->render_from_template('mod_certledger/view', $data)];
    }

    /**
     * Names in the report.
     *
     * @param array $data
     * @return string[]
     */
    private function people(array $data): array {
        return array_column($data['report']['rows'], 'person');
    }

    /**
     * Sharing a group that exists only for messages shows nobody, neither does being in no group.
     */
    public function test_messaging_group(): void {
        $dg = $this->getDataGenerator();
        $learner = $dg->create_and_enrol($this->course);
        $teacher = $dg->create_and_enrol($this->course, 'teacher');
        $activity = $this->create_activity(['groupmode' => SEPARATEGROUPS]);
        foreach ([GROUPS_VISIBILITY_ALL, GROUPS_VISIBILITY_NONE] as $visibility) {
            $group = $dg->create_group([
                'courseid' => $this->course->id,
                'participation' => 0,
                'visibility' => $visibility,
                'enablemessaging' => (int) ($visibility === GROUPS_VISIBILITY_ALL),
            ]);
            groups_add_member($group, $learner);
            groups_add_member($group, $teacher);
        }
        [$data, $html] = $this->view($activity, $teacher);
        $this->assertSame([], $this->people($data));
        $this->assertStringNotContainsString(s(fullname($learner)), $html);
    }

    /**
     * With separate groups and a grouping, only the groups of the grouping count.
     */
    public function test_grouping(): void {
        $dg = $this->getDataGenerator();
        $grouping = $dg->create_grouping(['courseid' => $this->course->id]);
        $groups = [$dg->create_group(['courseid' => $this->course->id]), $dg->create_group(['courseid' => $this->course->id])];
        $dg->create_grouping_group(['groupingid' => $grouping->id, 'groupid' => $groups[0]->id]);
        $teacher = $dg->create_and_enrol($this->course, 'teacher');
        $learners = [];
        foreach ($groups as $group) {
            $learners[] = $learner = $dg->create_and_enrol($this->course);
            groups_add_member($group, $learner);
            groups_add_member($group, $teacher);
        }
        $activity = $this->create_activity(['groupmode' => SEPARATEGROUPS, 'groupingid' => $grouping->id]);
        $this->assertSame([fullname($learners[0])], $this->people($this->view($activity, $teacher)[0]));

        // An editing teacher sees everybody, with or without a group.
        $editor = $dg->create_and_enrol($this->course, 'editingteacher');
        $this->assertCount(2, $this->people($this->view($activity, $editor)[0]));
    }

    /**
     * The report has no links to the PDF files of others, and leaves out suspended learners and teachers.
     */
    public function test_report(): void {
        $dg = $this->getDataGenerator();
        $templateid = $this->generator->create_template();
        $activity = $this->create_activity(['templateid' => $templateid]);
        $ann = $dg->create_and_enrol($this->course, 'student', ['firstname' => 'Ann', 'lastname' => "O'Neill & Co"]);
        $gone = $dg->create_user(['firstname' => 'Gustav', 'lastname' => 'Gone']);
        $dg->enrol_user($gone->id, $this->course->id, 'student', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $teacher = $dg->create_and_enrol($this->course, 'teacher');
        $issue = $this->generator->create_credential(['templateid' => $templateid, 'userid' => $ann->id]);

        [$data, $html] = $this->view($activity, $teacher);
        $this->assertSame([fullname($ann)], $this->people($data));
        $this->assertStringContainsString('O&#039;Neill &amp; Co', $html);
        $this->assertStringNotContainsString($issue->code, $html);
        $this->assertStringNotContainsString('document.php', $html);

        // The learner has both links, and no list of the others.
        [$data, $html] = $this->view($activity, $ann);
        $this->assertNull($data['report']);
        $this->assertStringContainsString($issue->code, $html);
        $this->assertStringContainsString('document.php', $html);

        // Someone from outside with the address of the activity sees no credential of others.
        [$data] = $this->view($activity, $dg->create_user());
        $this->assertSame([null, null], [$data['own'], $data['report']]);
    }

    /**
     * More learners than fit on a page, and page numbers that do not exist.
     */
    public function test_pages(): void {
        $dg = $this->getDataGenerator();
        for ($i = 1; $i <= 51; $i++) {
            $dg->create_and_enrol($this->course, 'student', ['firstname' => 'L', 'lastname' => sprintf('N%02d', $i)]);
        }
        $teacher = $dg->create_and_enrol($this->course, 'editingteacher');
        $activity = $this->create_activity();
        $first = $this->people($this->view($activity, $teacher)[0]);
        $second = $this->people($this->view($activity, $teacher, 1)[0]);
        $this->assertCount(50, $first);
        $this->assertSame(['L N51'], $second);
        $this->assertSame($first, $this->people($this->view($activity, $teacher, -3)[0]));
        $this->assertFalse($this->view($activity, $teacher, 99)[0]['report']['hasrows']);
    }

    /**
     * The name of a hidden course is not told to a learner, and there is no link to it.
     */
    public function test_hidden_course(): void {
        $dg = $this->getDataGenerator();
        $hidden = $dg->create_course(['fullname' => 'Closure of plant 7', 'visible' => 0]);
        $open = $dg->create_course(['fullname' => 'Hoses & valves']);
        $templateid = $this->generator->create_template(['courses' => [$hidden->id, $open->id]]);
        $activity = $this->create_activity(['templateid' => $templateid]);
        [$data, $html] = $this->view($activity, $dg->create_and_enrol($this->course));
        $this->assertCount(2, $data['own']['courses']);
        $this->assertStringNotContainsString('Closure of plant 7', $html);
        $this->assertStringNotContainsString("course/view.php?id={$hidden->id}\"", $html);
        $this->assertStringContainsString('Hoses &amp; valves</a>', $html);
        $this->assertStringContainsString("course/view.php?id={$open->id}\"", $html);
        $this->assertStringContainsString(get_string('coursehidden', 'tool_certledger'), $html);
    }

    /**
     * What learners read when a credential has ended, was changed or its template is archived.
     */
    public function test_states(): void {
        global $DB;
        $clock = $this->mock_clock_with_frozen();
        $learner = $this->getDataGenerator()->create_and_enrol($this->course);
        $templateid = $this->generator->create_template([
            'name' => 'Gas & "steam"',
            'description' => 'Leaks <5 %',
            'validitydays' => 10,
            'gracedays' => 5,
        ]);
        $activity = $this->create_activity(['templateid' => $templateid]);
        $issue = $this->generator->create_credential(['templateid' => $templateid, 'userid' => $learner->id]);
        $label = fn(): string => $this->view($activity, $learner)[0]['own']['credential']['status']['label'];
        $this->assertSame('Valid', $label());
        $this->assertStringContainsString('Gas &amp; &quot;steam&quot;', $this->view($activity, $learner)[1]);
        $this->assertStringContainsString('Leaks &lt;5 %', $this->view($activity, $learner)[1]);
        $clock->bump(12 * DAYSECS);
        $this->assertSame(get_string('status:grace', 'tool_certledger'), $label());
        $clock->bump(5 * DAYSECS);
        $this->assertSame(get_string('status:expired', 'tool_certledger'), $label());

        template_manager::set_archived($templateid, true);
        $this->assertSame(get_string('status:expired', 'tool_certledger'), $label());
        ledger::revoke((int) $issue->id, 'fraud', 'Secret note');
        [, $html] = $this->view($activity, $learner);
        $this->assertStringContainsString(get_string('status:revoked', 'tool_certledger'), $html);
        $this->assertStringNotContainsString('Secret note', $html);

        // A record that someone changed in the database shows no dates and no links.
        $DB->set_field(ledger::TABLE, 'timeexpires', 4000000000, ['id' => $issue->id]);
        [$data, $html] = $this->view($activity, $learner);
        $this->assertSame(['status', 'granted'], array_keys($data['own']['credential']));
        $this->assertStringNotContainsString($issue->code, $html);
    }

    /**
     * If anybody may check credentials only after a login, there is no public link.
     */
    public function test_no_public_link(): void {
        set_config('publicverify', 0, 'tool_certledger');
        $templateid = $this->generator->create_template();
        $learner = $this->getDataGenerator()->create_and_enrol($this->course);
        $this->generator->create_credential(['templateid' => $templateid, 'userid' => $learner->id]);
        [$data, $html] = $this->view($this->create_activity(['templateid' => $templateid]), $learner);
        $this->assertNull($data['own']['credential']['verifyurl']);
        $this->assertStringNotContainsString(get_string('check', 'mod_certledger') . '</a>', $html);
    }
}
