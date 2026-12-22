# Credential activity for Moodle

Shows learners their credential from [CertLedger](https://github.com/Fliega/moodle-tool_certledger) inside a course, and lets other
activities depend on it.

- Learners see whether they have the credential, until when it is valid, the PDF file, the public check and how to renew it. If they
  do not have it yet, they see the courses that lead to it.
- Teachers see which of their learners have a valid credential. The list respects groups.
- Completion: the activity can be complete while the learner holds a valid credential. With *Restrict access*, a section or another
  activity can then require the credential.

The activity does not issue credentials and stores nothing about people. CertLedger does both.

## Requirements

- Moodle 4.5 LTS to 5.3
- CertLedger (`tool_certledger`) 0.11.0 or later

## Installation

1. Install CertLedger first.
2. Copy this plugin to `mod/certledger` (Moodle 5.1 and later: `public/mod/certledger`), or upload the zip file under
   *Site administration > Plugins > Install plugins*.
3. Open *Site administration > Notifications*.

## Use

Add the activity *Credential* to a course and choose a credential template. Site administrators create templates under
*Credential ledger*.

Under *Completion conditions*, *Learner must hold a valid credential* makes the activity complete

- at once when the credential is issued,
- as long as it is valid or in its grace period.

It is incomplete again at once after a revocation, and within a day after the expiry (task *Take back completion when credentials
have expired*).

If a credential is issued for completing a course, the completion of that course must not depend on this activity: each would wait
for the other.

## Backup

A copy on the same site keeps its template. After a restore on another site, a teacher has to choose a template there.

## Capabilities

| Capability | Default | Purpose |
| --- | --- | --- |
| `mod/certledger:addinstance` | Editing teacher, manager | Add the activity |
| `mod/certledger:view` | Everyone in the course | Open the activity |
| `mod/certledger:viewreport` | Teacher, editing teacher, manager | See the credentials of learners in the course |

## Limitations

- The Moodle App opens the activity in the browser.
- There are no grades.

## License

GNU GPL v3 or later. Copyright 2026 [Fliega](https://github.com/Fliega). Use at your own risk.
