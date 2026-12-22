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
 * Structure of the restore of a credential activity.
 *
 * @package    mod_certledger
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_certledger_activity_structure_step extends restore_activity_structure_step {
    /**
     * What is read.
     *
     * @return restore_path_element[]
     */
    protected function define_structure(): array {
        return $this->prepare_activity_structure([new restore_path_element('certledger', '/activity/certledger')]);
    }

    /**
     * Adds the activity. On another site the same id is another template, so a teacher has to choose one there.
     *
     * @param array $data
     */
    protected function process_certledger($data): void {
        global $DB;
        $data = (object) $data;
        $data->course = $this->get_courseid();
        if (!$this->task->is_samesite() || !\tool_certledger\api::template((int) $data->templateid)) {
            $data->templateid = 0;
        }
        $this->apply_activity_instance($DB->insert_record('certledger', $data));
    }

    /**
     * Restores the files of the description.
     */
    protected function after_execute(): void {
        $this->add_related_files('mod_certledger', 'intro', null);
    }
}
