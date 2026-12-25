# Listing for the Moodle plugins directory

## Name

Credential activity for CertLedger

## Short summary

Certificate activity for Moodle 4.5 to 5.3: learners see their CertLedger credential in the course, teachers see who holds a valid one, and activity completion can restrict access to other content. Requires tool_certledger.

## Description

### The certificate belongs in the course

A laboratory course may only be opened to students with a valid safety certificate. The certificate exists, but it is stored elsewhere on the site. Teachers compare lists by hand, and students write to ask where to find their PDF file.

This activity brings the credential into the course. You add it like any other activity and choose a credential template. It then shows each person their own status, and Moodle can use this status as a condition for other activities.

### What learners find there

A learner who holds the credential sees until when it is valid, the PDF file, the link to the public check and how to renew it. A learner without it sees the courses that lead to it.

### What teachers find there

Teachers see which learners in the course have a valid credential. If the course uses separate groups, teachers without access to all groups see only the learners of their own groups. The links to the PDF file and the public check are shown to the holder only and are missing from the teacher's list.

### A valid credential as an entry condition

Activity completion has the condition Learner must hold a valid credential. It is met as soon as the credential is issued, and it stays met while the credential is valid or in its grace period. After a revocation, the activity is incomplete at once. After the expiry, this takes up to a day.

With Restrict access, a section or another activity can depend on this completion. Some uses:

- A practical course that needs a current safety instruction
- An advanced module for people who have passed the basic one elsewhere on the site
- A yearly refresher that has to be renewed before work continues

### Suite

- `tool_certledger`: the admin tool CertLedger, which issues, stores and verifies the credentials. Mandatory, install it first.
- `mod_certledger`: this activity. Optional, CertLedger also works without it.

### Adding it to a course

1. Install CertLedger, then this plugin, and complete the upgrade. There are no site settings for the activity.
2. As a manager, create a template under Site administration > Plugins > Admin tools > Credential ledger > Credential templates.
3. In the course, turn editing on, add the activity Credential and choose the template.
4. Under Completion conditions, select Learner must hold a valid credential.
5. Open the settings of the content you want to protect and add a condition for this activity under Restrict access.

### Permissions

By default, editing teachers and managers can add the activity. Non-editing teachers, editing teachers and managers see the list of learners. Students can open the activity and see their own credential. Templates are created by managers, so a teacher needs an existing template to choose from.

### Privacy

The activity stores no personal data and says so through the Moodle Privacy API. Names, PDF files and dates belong to CertLedger, which handles export and deletion for GDPR requests. The completion state is kept by Moodle. This plugin sends nothing to other servers and has no web services.

### Limits

- The activity shows credentials. It does not issue them and has no grade.
- If a credential is issued for completing a course, do not make the completion of that same course depend on this activity. Each would wait for the other.
- Cron has to run, because a daily task takes back the completion after a credential has expired.
- After a restore on another Moodle site, a teacher has to choose a template again.
- The Moodle App opens the activity in the browser.

## Tags

certificate, credential, restrict access, activity completion, prerequisite, compliance training, certificate expiry

## Links

- Source code: https://github.com/Fliega/moodle-mod_certledger
- Documentation: https://github.com/Fliega/moodle-mod_certledger#readme
- Issue tracker: https://github.com/Fliega/moodle-mod_certledger/issues
