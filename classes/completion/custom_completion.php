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

namespace mod_certledger\completion;

use tool_certledger\api;

/**
 * Condition for completion: the learner has a credential that counts.
 *
 * @package    mod_certledger
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class custom_completion extends \core_completion\activity_custom_completion {
    /**
     * State of the condition.
     *
     * @param string $rule
     * @return int
     */
    public function get_state(string $rule): int {
        global $DB;
        $this->validate_rule($rule);
        $templateid = (int) $DB->get_field('certledger', 'templateid', ['id' => $this->cm->instance], MUST_EXIST);
        return api::is_certified($templateid, (int) $this->userid) ? COMPLETION_COMPLETE : COMPLETION_INCOMPLETE;
    }

    /**
     * Names of the conditions.
     *
     * @return string[]
     */
    public static function get_defined_custom_rules(): array {
        return ['completioncredential'];
    }

    /**
     * What learners read about the conditions.
     *
     * @return string[]
     */
    public function get_custom_rule_descriptions(): array {
        return ['completioncredential' => get_string('completiondetail:credential', 'mod_certledger')];
    }

    /**
     * Order in which all conditions are shown.
     *
     * @return string[]
     */
    public function get_sort_order(): array {
        return ['completionview', 'completioncredential'];
    }
}
