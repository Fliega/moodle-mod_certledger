<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/hero-dark.svg"><img src="docs/images/hero-light.svg" width="100%" alt="Credential activity. A course section named Laboratory is closed while the learner has no credential, open while the credential is valid or in its grace period, and closed again after it has expired."></picture>

<p align="center">
<a href="https://github.com/Fliega/moodle-mod_certledger/releases"><img src="docs/images/button-download.svg" width="124" alt="Download"></a>
<a href="https://github.com/Fliega/moodle-tool_certledger"><img src="docs/images/button-ledger.svg" width="128" alt="CertLedger"></a>
</p>

Nobody should book a laboratory bench with a safety certificate that ran out in July. Add the activity *Credential* to the
course, and the section behind it follows the certificate of each learner.

> [!NOTE]
> This is the small half of a pair. [CertLedger](https://github.com/Fliega/moodle-tool_certledger) issues, stores and checks the credentials; this activity shows them in a
> course. It does nothing without CertLedger.

**Setting up the course in the picture**

1. Add the activity *Credential* and choose the template, for example "Laboratory safety".
2. Under *Completion conditions*, tick *Learner must hold a valid credential*.
3. In the section *Laboratory*, add a restriction: the activity *Credential* must be complete.

| Who opens it | Sees |
|---|---|
| Learner with the credential | until when it is valid, the PDF file, the public check, and how to renew it |
| Learner without it | which courses lead to it |
| Teacher | who of their learners has it, only their own groups if groups are separate |

<details>
<summary><b>Why does it not open for somebody who already has the credential?</b></summary>

<br>

If you add the activity after the learner has joined the course, it becomes complete when the learner opens it. In all other cases
this happens by itself, at the enrolment or when the credential is issued.

</details>

<details>
<summary><b>One combination that cannot work</b>: a credential for the course that needs the credential</summary>

<br>

If CertLedger issues the credential for completing this course, the completion of the course must not depend on this activity.
Each would wait for the other.

</details>

<details>
<summary><b>Moving the course</b>: another site needs another template</summary>

<br>

A copy on the same site keeps its template. After a restore on another site, a teacher chooses one there. The activity stores
nothing about people. It is not graded, and the Moodle App opens it in the browser.

</details>

**Install** [CertLedger](https://github.com/Fliega/moodle-tool_certledger/releases) first, then the [ZIP](https://github.com/Fliega/moodle-mod_certledger/releases) of this activity, on Moodle 4.5 to 5.3. There are no
site settings.

## Quality

<details>
<summary>Tried in a course with 300 learners in six separate groups. Not tried in the Moodle App or outside of Chrome.</summary>

<br>

| What | How much (version 1.0.3; the rows marked * were measured with 1.0.2) |
|---|---|
| Unit tests | 20 tests with 92 checks, Moodle 4.5 and 5.3, each on PostgreSQL and MariaDB |
| Browser tests | 4 scenarios with 65 steps in Chrome, Moodle 4.5 and 5.3 |
| Load * | 300 learners in six separate groups, 200 with the credential |
| Backup * | the same course twice in a row, with and without users |
| Appearance * | both pages from 390 to 1920 pixels wide, light and dark |

It is a small plugin; most of the logic is tested in CertLedger. The [test plan](docs/TEST_PLAN.md) has
all cases for a trial on your own site.

</details>

---

[Reference](docs/reference.md) | [Changes](CHANGELOG.md) | [Help](SUPPORT.md) | [Security](SECURITY.md) | GPL v3 or later, by [Fliega](http://fliega.com), no warranty
