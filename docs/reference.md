# Credential activity: reference

## Compatibility

| | |
| --- | --- |
| Component | `mod_certledger` |
| Install path | `mod/certledger` |
| Moodle | 4.5 LTS to 5.3 LTS |
| PHP | 8.1 or later, as required by the Moodle release |
| Databases | PostgreSQL and MariaDB (tested) |
| Release | 1.0.4 (stable) |
| Dependencies | [CertLedger](https://github.com/Fliega/moodle-tool_certledger) (`tool_certledger`) 1.0.5 or later |

## Installation

1. Install [CertLedger](https://github.com/Fliega/moodle-tool_certledger) first.
2. Download the ZIP file from the [releases page](https://github.com/Fliega/moodle-mod_certledger/releases) and upload
   it under *Site administration > Plugins > Install plugins*. Alternatively, copy the plugin to `mod/certledger`
   (`public/mod/certledger` in Moodle 5.1 and later).
3. Open *Site administration > Notifications* and complete the installation.

The plugin has no site settings.

## Usage

Add the activity *Credential* to a course and choose a credential template. Site administrators and managers create
templates under *Credential ledger* in the site administration.

Under *Completion conditions*, *Learner must hold a valid credential* makes the activity complete

- at once when the credential is issued,
- as long as it is valid or in its grace period.

Learners who hold the credential already complete the activity when they are enrolled. If the activity is added after
that, they complete it when they open it.

It is incomplete again at once after a revocation, and within a day after the expiry (task *Take back completion when
credentials have expired*).

> **Note:** If a credential is issued for completing a course, the completion of that course must not depend on this
> activity: each would wait for the other.

## Capabilities

| Capability | Default roles | Purpose |
| --- | --- | --- |
| `mod/certledger:addinstance` | Editing teacher, manager | Add the activity |
| `mod/certledger:view` | Guest, student, teachers, manager | Open the activity |
| `mod/certledger:viewreport` | Teacher, editing teacher, manager | See the credentials of learners in the course |

## Security and privacy

- The activity stores no personal data. Credentials are stored, exported and erased by CertLedger.
- With separate groups, teachers without access to all groups see only learners of their own groups.
- The links to the PDF file and the public check are shown only to the holder, not in the list for teachers.
- The plugin has no web services.

## Backup and restore

A copy on the same site keeps its template. After a restore on another site, a teacher has to choose a template there.

## Known limitations

- The Moodle App opens the activity in the browser.
- The activity is not graded.
