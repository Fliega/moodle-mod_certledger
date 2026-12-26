# Credential activity for Moodle

An activity module that shows learners their credential from
[CertLedger](https://github.com/Fliega/moodle-tool_certledger) inside a course and lets other activities depend on it.

[![CI](https://github.com/Fliega/moodle-mod_certledger/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/Fliega/moodle-mod_certledger/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/Fliega/moodle-mod_certledger?include_prereleases&label=release)](https://github.com/Fliega/moodle-mod_certledger/releases)
![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
[![License: GPL v3 or later](https://img.shields.io/badge/license-GPL--3.0--or--later-blue)](LICENSE)

[Features](#features) · [Compatibility](#compatibility) · [Installation](#installation) · [Changelog](CHANGELOG.md) ·
[Support](SUPPORT.md)

## Overview

CertLedger issues and verifies credentials for the whole site. This companion activity brings a credential into the
course to which it belongs: learners see its status, and teachers see which of their learners hold it.

The activity uses the completion and access conditions of Moodle, so a section or another activity can require a valid
credential. It does not issue credentials and stores nothing about people. CertLedger does both.

## Features

- Learners see whether they have the credential, until when it is valid, the PDF file, the public check and how to renew
  it
- Learners without the credential see the courses that lead to it
- Teachers see which of their learners have a valid credential; the list respects groups
- Completion condition that is met while the learner holds a valid credential
- With *Restrict access*, a section or another activity can require the credential

## Compatibility

| | |
| --- | --- |
| Component | `mod_certledger` |
| Install path | `mod/certledger` |
| Moodle | 4.5 LTS to 5.3 LTS |
| PHP | 8.1 or later, as required by the Moodle release |
| Databases | PostgreSQL and MariaDB (tested) |
| Release | 1.0.2 (stable) |
| Dependencies | [CertLedger](https://github.com/Fliega/moodle-tool_certledger) (`tool_certledger`) 1.0.0 or later |

## Quality

Version 1.0.2, 26 December 2026:

| What | How much |
| --- | --- |
| Unit tests | 5 tests with 30 checks on Moodle 5.3 (PostgreSQL and MariaDB) and Moodle 4.5 (PostgreSQL and MariaDB) |
| Browser tests | 1 scenario with 24 steps in Chrome, Moodle 5.3 |
| Load | Course with 300 learners in six separate groups, 200 with the credential |
| Backup | Backup and restore of this course twice in a row, with and without users |
| Pages | Page of the learner and report at 390, 768, 1366 and 1920 pixels, light and dark |

Not tested: the Moodle App and other browsers than Chrome. These figures do not replace a trial on your own site. The
[test plan](docs/TEST_PLAN.md) has all cases, the test data and the measured times.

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

## Support and contributing

- Questions, bug reports and feature requests: [SUPPORT.md](SUPPORT.md)
- Security problems: [SECURITY.md](SECURITY.md)
- Development and pull requests: [CONTRIBUTING.md](CONTRIBUTING.md)
- Version history: [CHANGELOG.md](CHANGELOG.md)
- Notes on upgrades for administrators and developers: [UPGRADING.md](UPGRADING.md)

## License

Copyright 2026 [Fliega](https://github.com/Fliega). Licensed under the [GNU General Public License v3 or
later](LICENSE). Provided without warranty; use at your own risk.
