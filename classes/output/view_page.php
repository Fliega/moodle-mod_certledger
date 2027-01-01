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

namespace mod_certledger\output;

use core\output\renderer_base;
use tool_certledger\api;

/**
 * The page of the activity: the own credential for learners, the credentials of all learners for staff.
 *
 * @package    mod_certledger
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class view_page implements \core\output\renderable, \core\output\templatable {
    /** @var int */
    private const PER_PAGE = 50;

    /** @var string Who counts as a learner, as in the completion report */
    private const LEARNER = 'moodle/course:isincompletionreports';

    /**
     * Constructor.
     *
     * @param \stdClass $activity
     * @param \cm_info $cm
     * @param int $page Page of the list, from 0
     */
    public function __construct(
        /** @var \stdClass */
        private readonly \stdClass $activity,
        /** @var \cm_info */
        private readonly \cm_info $cm,
        /** @var int */
        private readonly int $page = 0,
    ) {
    }

    /**
     * Data for the template.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $template = api::template((int) $this->activity->templateid);
        if (!$template) {
            return ['missing' => true];
        }
        $context = $this->cm->context;
        return [
            'missing' => false,
            'name' => $template->name,
            'description' => $template->description,
            'own' => is_enrolled($context, null, self::LEARNER) ? $this->own() : null,
            'report' => has_capability('mod/certledger:viewreport', $context) ? $this->report($output) : null,
        ];
    }

    /**
     * The credential of the person who is logged in, and the way to it.
     *
     * @return array
     */
    private function own(): array {
        global $USER;
        $templateid = (int) $this->activity->templateid;
        $userid = (int) $USER->id;
        $credential = self::credential($templateid, $userid);
        $courses = array_map(fn(array $course): array => $course + [
            // Older versions of the ledger do not say whether the person may see the course.
            'url' => ($course['available'] ?? true)
                ? (new \moodle_url('/course/view.php', ['id' => $course['id']]))->out(false) : null,
        ], api::courses($templateid, $userid));
        return [
            'credential' => $credential,
            'renewal' => api::renewal_text($templateid, $userid),
            'courses' => $courses,
            'hascourses' => (bool) $courses,
            'myurl' => api::my_url()->out(false),
        ];
    }

    /**
     * The learners with their credentials, as far as the groups allow it.
     *
     * @param renderer_base $output
     * @return array
     */
    private function report(renderer_base $output): array {
        $context = $this->cm->context;
        $url = new \moodle_url('/mod/certledger/view.php', ['id' => $this->cm->id]);
        $group = (int) groups_get_activity_group($this->cm, true);
        $hidden = !$group && groups_get_activity_groupmode($this->cm) == SEPARATEGROUPS
            && !has_capability('moodle/site:accessallgroups', $context);
        $page = max(0, $this->page);
        $rows = [];
        $total = 0;
        if (!$hidden) {
            $total = count_enrolled_users($context, self::LEARNER, $group, true);
            [$sort] = users_order_by_sql('u');
            $from = $page * self::PER_PAGE;
            $users = get_enrolled_users($context, self::LEARNER, $group, 'u.*', $sort, $from, self::PER_PAGE, true);
            foreach ($users as $user) {
                $rows[] = [
                    'person' => fullname($user, has_capability('moodle/site:viewfullnames', $context)),
                    'credential' => self::credential((int) $this->activity->templateid, (int) $user->id, false),
                ];
            }
        }
        return [
            'groups' => groups_print_activity_menu($this->cm, $url, true),
            'rows' => $rows,
            'hasrows' => (bool) $rows,
            'paging' => $output->render(new \core\output\paging_bar($total, $page, self::PER_PAGE, $url)),
        ];
    }

    /**
     * A credential.
     *
     * @param int $templateid
     * @param int $userid
     * @param bool $links With links to the file and the public check, which are for the holder
     * @return array|null Null if there is none
     */
    private static function credential(int $templateid, int $userid, bool $links = true): ?array {
        $credential = api::credential($templateid, $userid);
        if (!$credential || !isset($credential['timeissued'])) {
            return $credential;
        }
        $format = get_string('strftimedate', 'langconfig');
        $expires = $credential['timeexpires'];
        return [
            'status' => $credential['status'],
            'issued' => userdate($credential['timeissued'], $format),
            'expires' => $expires ? userdate($expires, $format) : get_string('never'),
            'documenturl' => $links ? $credential['documenturl'] : null,
            'verifyurl' => $links ? $credential['verifyurl'] : null,
        ];
    }
}
