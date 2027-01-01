# Test plan

Tester: ______  Date: ______  Version: ______  Browser: ______  Site: ______

Tick the boxes in your own copy. "Auto" names the automatic test that covers the case as well.

## Setup

- Moodle 4.5 to 5.3 with PostgreSQL or MariaDB, completion switched on, working cron
- [CertLedger](https://github.com/Fliega/moodle-tool_certledger) (`tool_certledger`)
- Debugging level DEVELOPER, as the script needs it

From the Moodle root (in Moodle 5.1 and later, the path starts with `public/mod`):

```bash
php mod/certledger/tests/real/seed.php --password=CHOOSE
```

The script needs a site without the course CRANE and prints the numbers of the course and the activity. Messages to the
people it creates are switched off.

## Test data

| What | Name | For |
|---|---|---|
| Course | CRANE "Crane & hoist: practice", separate groups | everything |
| Template | "Crane & hoist", 365 days, renewal 30 days before expiry | escaping, expiry |
| Activity | "Crane & hoist licence", complete with a valid credential | completion |
| Page | "Advanced practice", open only after the activity is complete | restriction |
| Learners | `cr0001` to `cr0300`, two out of three with the credential | report |
| Special learners | `cr0001` `<b>Ann</b> O'Brien` and `cr0004` with 170 letters; `cr0005` revoked; `cr0013` enrolment ended; `cr0296` to `cr0300` in no group | edges |
| Groups | Yard 1 to Yard 6, the second one is called `Yard "B" & <i>co</i>` | separate groups |
| Staff | `crteacher` (editing teacher), `crtutor` (teacher, only in Yard 1), `crnogroup` (teacher in no group) | roles |

The script reports 200 credentials and 199 completed activities.

## Automatic tests

| What | Command | Passed when |
|---|---|---|
| Unit tests | `vendor/bin/phpunit --testsuite mod_certledger_testsuite` | no failures |
| One test | `vendor/bin/phpunit --filter test_groups mod/certledger/tests/activity_test.php` | OK |
| Browser | `php admin/tool/behat/cli/run.php --tags=@mod_certledger` | all scenarios pass |
| Code | `moodle-plugin-ci phpcs --max-warnings 0`, also `phplint`, `phpmd`, `phpdoc`, `validate`, `savepoints`, `mustache`, `grunt` | no error, no warning |

## Short round

- [ ] TP-01 As `crteacher`, add the activity *Credential* with the template "Crane & hoist". It opens with the name and
  description of the template. (Auto: `activity.feature`)
- [ ] TP-02 As `cr0002`, open "Crane & hoist licence". *Valid*, both dates, *Download PDF*, *Check*, *My credentials*. The
  activity is marked as done.
- [ ] TP-03 All three links of TP-02 work, and the PDF file has the name of `cr0002`.
- [ ] TP-04 As `cr0003`, open it. "You do not have this credential yet."
- [ ] TP-05 As `cr0003`, the page "Advanced practice" is closed and names the activity as the condition. For `cr0002` it is open.
- [ ] TP-06 As `crteacher`, the report shows 50 learners per page and no links to files.
- [ ] TP-07 As `crtutor`, only learners of Yard 1.
- [ ] TP-08 As `crnogroup`, "There are no learners to show."
- [ ] TP-09 As a person who is not in the course, open the address of the activity. The enrolment page, no names.
- [ ] TP-10 Issue the credential to `cr0003`. At once, the activity is done and "Advanced practice" is open.

## Teacher

- [ ] TP-20 Save the form without a template. "You must supply a value here."
- [ ] TP-21 Name `Lift & "carry"`. It is the same in the course, in the course index, and in the browser tab.
- [ ] TP-22 Report, last page: 49 rows. `cr0013`, whose enrolment has ended, is on no page. Page number 999 or -3 in the
  address gives no error.
- [ ] TP-23 Choose "Yard "B" & <i>co</i>" in the menu of the groups. Its name shows as text, and only its 50 learners appear.
- [ ] TP-24 As `crtutor`, add `&group=` with the number of another group to the address. Still only Yard 1. (Auto:
  `activity_test::test_groups`)
- [ ] TP-25 Archive the template in CertLedger, then edit the activity. The template is still chosen.
- [ ] TP-26 As `cr0002`, open the address of the form for editing. Refused.
- [ ] TP-27 Put `crnogroup` and `cr0002` into a new group with *Group membership can be used in activities* (participation) switched
  off. `crnogroup` still sees nobody. (Auto: `people.feature`, `access_test::test_messaging_group`)
- [ ] TP-28 Use a template that needs two courses, one of them hidden. A learner without the credential sees the name and link of the
  open course, and for the other one only that there is a course they cannot see. (Auto: `access_test::test_hidden_course`)
- [ ] TP-29 Limit the activity to a grouping. `crtutor` sees only learners in groups of this grouping, even as a member of others.
  (Auto: `access_test::test_grouping`)

## Completion

- [ ] TP-30 Revoke the credential of `cr0002`. The activity is incomplete at once, and "Advanced practice" is closed. (Auto:
  `activity_test::test_completion`)
- [ ] TP-31 The page of the activity then says *Revoked* and has no link to the PDF file.
- [ ] TP-32 Enrol a person who got the credential earlier. The activity is done without opening it. (Auto:
  `activity_test::test_completion_of_holders`)
- [ ] TP-33 Add a second activity with the same template. Holders complete it when they open it.
- [ ] TP-34 On a test system, move the clock forward by 366 days and run the task *Take back completion when credentials have
  expired*. The activity is incomplete for all who did not renew. Run it again: nothing changes.
- [ ] TP-35 The same with a template with 30 days of grace. The activity stays done until the grace period is over.
- [ ] TP-36 Revoke the credential of `cr0002` and issue a new one. The activity is done again at once. (Auto:
  `lifecycle_test::test_reissue`)
- [ ] TP-37 A learner renews before the expiry. On the day the old credential expires, the activity stays done. (Auto:
  `lifecycle_test::test_reissue`)
- [ ] TP-38 Erase the data of a holder in CertLedger and run the task of TP-34. The activity is incomplete. (Auto:
  `lifecycle_test::test_erased`)

## Backup, copy, reset

- [ ] TP-40 Back up the course with users and restore it as a new course. Same template, 199 completed activities, and the
  condition of "Advanced practice" points to the new activity.
- [ ] TP-41 Back up the restored course and restore it once more. The same result.
- [ ] TP-42 Without users: no completed activities.
- [ ] TP-43 Duplicate the activity. The copy has the same template.
- [ ] TP-44 Restore on another site. The page says that the template does not exist, without an error. A teacher chooses one.
  (Auto: `activity_test::test_backup`)
- [ ] TP-45 Reset the course with *Completion data*. The activity is incomplete, the credentials remain valid. Holders complete
  it again when they open it.
- [ ] TP-46 Delete the activity and the course. The credentials are still in CertLedger.

## Failures

- [ ] TP-50 The session ends while the page is open. The next click leads to the login page and back to the activity.
- [ ] TP-51 Hide the activity. Learners do not see it, and the report still works for teachers.
- [ ] TP-52 Turn the public check off in CertLedger. The button *Check* is gone, the PDF file can still be downloaded.
- [ ] TP-53 Change the expiry of a credential directly in the database. The page of the learner says *Record changed* and
  shows no dates, and no links to the file or the public check.

## Real test

A course for 300 people of which 200 have the credential, with separate groups and a restriction, on a site with the other
plugins that will be there in production.

1. Run the script.
2. Go through the short round with 390, 768, 1366 and 1920 pixels, light and dark, with the console open.
3. TP-30, TP-34, TP-40, TP-41 and TP-45 with all 300 learners.
4. Look at the PHP log. It has to be free of messages of the plugin.

| Measured, version 1.0.2, 26 December 2026 | Figure | Limit |
|---|---|---|
| 200 credentials issued, with completion | 2.2 s | 20 s |
| Report, 50 rows of 299 | 217 reads, 0.3 s | 300 reads, 2 s |
| Page of a learner | 78 reads, 0.3 s | 1 s |
| Backup and restore of the course with 300 users | 5 to 6 s | 2 min |
| Reset of the course | 0.1 s | 10 s |

Moodle 5.3.2, PHP 8.3, PostgreSQL 18, everything on one computer.

## Tracing a bug

- Completion that is wrong: compare *Valid* on the page of the learner with *Reports > Activity completion*. If they differ,
  opening the activity as the learner corrects it. Then look for the event *Credential issued* or *Credential revoked* in the
  logs of the site.
- An activity that nobody can complete: its template may be archived, or the credential depends on the completion of the
  same course.
- Table `certledger` holds the activity with `templateid`. All credentials are in the tables of `tool_certledger`.
- A report needs: versions of Moodle and both plugins, group mode, the completion settings of the activity, and the steps.
