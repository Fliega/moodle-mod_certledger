@mod @mod_certledger @javascript
Feature: What each person sees in the credential activity
  In order to keep credentials between the learner and the teacher
  As a learner
  I need others to see only what their role and group allow

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email            |
      | ada      | Ada       | Lovelace | ada@example.com  |
      | bob      | Bob & Co  | Babbage  | bob@example.com  |
      | tina     | Tina      | Tutor    | tina@example.com |
      | nora     | Nora      | Nogroup  | nora@example.com |
      | olga     | Olga      | Outside  | olga@example.com |
    And the following "courses" exist:
      | fullname      | shortname | enablecompletion | groupmode | groupmodeforce |
      | Crane & hoist | C1        | 1                | 1         | 1              |
    And the following "course enrolments" exist:
      | user | course | role    |
      | ada  | C1     | student |
      | bob  | C1     | student |
      | tina | C1     | teacher |
      | nora | C1     | teacher |
    And the following "groups" exist:
      | name       | course | idnumber | participation |
      | Yard "A"   | C1     | GA       | 1             |
      | Newsletter | C1     | GN       | 0             |
    And the following "group members" exist:
      | user | group |
      | ada  | GA    |
      | tina | GA    |
      | bob  | GN    |
      | tina | GN    |
      | nora | GN    |
    And the following "tool_certledger > templates" exist:
      | name        |
      | Hoist & "A" |
    And the following "tool_certledger > credentials" exist:
      | user | template    |
      | ada  | Hoist & "A" |
      | bob  | Hoist & "A" |
    And the following "activities" exist:
      | activity   | course | name       | template    |
      | certledger | C1     | My licence | Hoist & "A" |

  Scenario: A tutor sees the own group, without links to the files of the learners
    When I am on the "My licence" "certledger activity" page logged in as "tina"
    Then I should see "Valid" in the "Ada Lovelace" "table_row"
    And I should not see "Bob & Co"
    And I should not see "Download PDF"

  Scenario: A teacher without a group sees nobody, also when both read the same newsletter
    When I am on the "My licence" "certledger activity" page logged in as "nora"
    Then I should see "There are no learners to show."
    And I should not see "Ada Lovelace"
    And I should not see "Bob & Co"

  Scenario: A learner sees the own credential, and someone from outside only the enrolment page
    Given I am on the "My licence" "certledger activity" page logged in as "bob"
    And I should see "Hoist & \"A\""
    And I should see "Download PDF"
    And I should not see "Ada Lovelace"
    And I log out
    When I am on the "My licence" "certledger activity" page logged in as "olga"
    Then I should not see "Hoist"
    And I should not see "Ada Lovelace"
    And I should not see "Valid"
