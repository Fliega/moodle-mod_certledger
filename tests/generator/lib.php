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
 * Creates credential activities for tests.
 *
 * @package    mod_certledger
 * @category   test
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_certledger_generator extends testing_module_generator {
    /**
     * Creates an activity, with a new template if none is given.
     *
     * @param array|\stdClass|null $record
     * @param array|null $options
     * @return \stdClass
     */
    public function create_instance($record = null, ?array $options = null): \stdClass {
        global $DB;
        $record = (array) $record;
        if (isset($record['template'])) {
            $conditions = ['name' => $record['template']];
            $record['templateid'] = $DB->get_field('tool_certledger_templates', 'id', $conditions, MUST_EXIST);
        }
        $record['templateid'] ??= $this->datagenerator->get_plugin_generator('tool_certledger')->create_template();
        return parent::create_instance($record, $options);
    }
}
