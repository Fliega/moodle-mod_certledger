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

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/certledger/backup/moodle2/restore_certledger_stepslib.php');

/**
 * Restore of the credential activity.
 *
 * @package    mod_certledger
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_certledger_activity_task extends restore_activity_task {
    /**
     * There are no own settings.
     */
    protected function define_my_settings(): void {
    }

    /**
     * Steps of the restore.
     */
    protected function define_my_steps(): void {
        $this->add_step(new restore_certledger_activity_structure_step('certledger_structure', 'certledger.xml'));
    }

    /**
     * Texts with links.
     *
     * @return restore_decode_content[]
     */
    public static function define_decode_contents(): array {
        return [new restore_decode_content('certledger', ['intro'], 'certledger')];
    }

    /**
     * How links are changed back.
     *
     * @return restore_decode_rule[]
     */
    public static function define_decode_rules(): array {
        return [
            new restore_decode_rule('CERTLEDGERVIEWBYID', '/mod/certledger/view.php?id=$1', 'course_module'),
            new restore_decode_rule('CERTLEDGERINDEX', '/mod/certledger/index.php?id=$1', 'course'),
        ];
    }

    /**
     * There are no entries in the old kind of log.
     *
     * @return restore_log_rule[]
     */
    public static function define_restore_log_rules(): array {
        return [];
    }
}
