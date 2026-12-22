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
 * Texts of the credential activity.
 *
 * @package    mod_certledger
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['certledger:addinstance'] = 'Add a credential activity';
$string['certledger:view'] = 'View credential activities';
$string['certledger:viewreport'] = 'See the credentials of all learners in the activity';
$string['check'] = 'Check';
$string['completioncredential'] = 'Learner must hold a valid credential';
$string['completioncredential_help'] = 'The activity is complete while the learner has a credential from the template that is valid or in its grace period. After a revocation it is incomplete at once, after the expiry within a day.

If the credential is issued for completing this same course, do not make the completion of the course depend on this activity: neither could ever happen.';
$string['completiondetail:credential'] = 'Hold a valid credential';
$string['courses'] = 'Courses to complete';
$string['downloadpdf'] = 'Download PDF';
$string['expires'] = 'Expires on';
$string['issued'] = 'Issued on';
$string['modulename'] = 'Credential';
$string['modulename_help'] = 'Shows learners their credential from the credential ledger, or what they have to do to get it. Teachers see which learners have the credential. Other activities can depend on it.';
$string['modulenameplural'] = 'Credentials';
$string['mycredentials'] = 'My credentials';
$string['noactivities'] = 'There are no credential activities in this course.';
$string['nocredential'] = 'You do not have this credential yet.';
$string['nolearners'] = 'There are no learners to show.';
$string['pluginadministration'] = 'Credential administration';
$string['pluginname'] = 'Credential';
$string['privacy:metadata'] = 'The activity only shows credentials. They are stored by the credential ledger (tool_certledger).';
$string['report'] = 'Learners';
$string['task:expire_completion'] = 'Take back completion when credentials have expired';
$string['template'] = 'Credential template';
$string['template_help'] = 'Templates are created in the site administration under "Credential ledger". The activity does not issue credentials itself.';
$string['templatemissing'] = 'The credential template of this activity does not exist. Choose another one in the settings.';
