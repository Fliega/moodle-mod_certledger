@mod @mod_certledger @javascript @accessibility
Feature: Credential in a course
  In order to know who is certified
  As a teacher
  I need to show credentials in my course

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email           |
      | ada      | Ada       | Lovelace | ada@example.com |
      | tom      | Tom       | Teacher  | tom@example.com |
    And the following "courses" exist:
      | fullname | shortname | enablecompletion |
      | Safety   | C1        | 1                |
    And the following "course enrolments" exist:
      | user | course | role           |
      | ada  | C1     | student        |
      | tom  | C1     | editingteacher |
    And the following "tool_certledger > templates" exist:
      | name        |
      | Fire safety |

  Scenario: A teacher adds the activity and learners see their credential
    Given I log in as "tom"
    And I add a certledger activity to course "C1" section "1"
    And I set the following fields to these values:
      | Name                | My certificate |
      | Credential template | Fire safety    |
    And I expand all fieldsets
    And I set the field "Add requirements" to "1"
    And I set the field "Learner must hold a valid credential" to "1"
    When I press "Save and display"
    Then I should see "None" in the "Ada Lovelace" "table_row"
    And the page should meet accessibility standards
    And I log out
    And I am on the "My certificate" "certledger activity" page logged in as "ada"
    And I should see "You do not have this credential yet."
    And I should see "Hold a valid credential"
    And the page should meet accessibility standards
    And the following "tool_certledger > credentials" exist:
      | user | template    |
      | ada  | Fire safety |
    And I reload the page
    And I should see "Valid" in the "#certledgeractivity-own" "css_element"
    And I should see "Download PDF" in the "#certledgeractivity-own" "css_element"
    And the "Hold a valid credential" completion condition of "My certificate" is displayed as "done"
    And the page should meet accessibility standards
