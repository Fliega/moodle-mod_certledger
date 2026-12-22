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

use tool_certledger\api;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Settings of the credential activity.
 *
 * @package    mod_certledger
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_certledger_mod_form extends \moodleform_mod {
    /**
     * Fields of the form.
     */
    protected function definition(): void {
        $mform = $this->_form;
        $mform->addElement('header', 'general', get_string('general', 'form'));

        $mform->addElement('text', 'name', get_string('name'), ['size' => 64]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $this->standard_intro_elements();

        $templates = api::templates();
        $current = (int) ($this->current->templateid ?? 0);
        // An archived template must not be replaced by accident.
        if ($current && !isset($templates[$current]) && ($template = api::template($current))) {
            $templates[$current] = s($template->name);
        }
        $options = ['' => get_string('choosedots')] + $templates;
        $mform->addElement('select', 'templateid', get_string('template', 'mod_certledger'), $options);
        $mform->addRule('templateid', null, 'required', null, 'client');
        $mform->addHelpButton('templateid', 'template', 'mod_certledger');

        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * Adds the condition for completion.
     *
     * @return string[] Names of the fields
     */
    public function add_completion_rules(): array {
        $field = 'completioncredential' . $this->get_suffix();
        $this->_form->addElement('advcheckbox', $field, '', get_string('completioncredential', 'mod_certledger'));
        $this->_form->addHelpButton($field, 'completioncredential', 'mod_certledger');
        return [$field];
    }

    /**
     * Whether the condition is chosen.
     *
     * @param array $data
     * @return bool
     */
    public function completion_rule_enabled($data): bool {
        return !empty($data['completioncredential' . $this->get_suffix()]);
    }
}
