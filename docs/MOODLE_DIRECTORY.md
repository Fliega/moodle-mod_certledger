# Listing for the Moodle Marketplace

## Name

Credential activity for CertLedger

## Short summary

Open a course section only for learners with a valid certificate. A Moodle activity that shows the CertLedger credential in the course, with expiry date, activity completion and a list for teachers. Requires tool_certledger. Moodle 4.5 to 5.3.

## Description

No valid safety certificate, no place in the laboratory. The rule is simple. Keeping it is not, if a teacher has to compare a list of 90 names with certificates that run out on 90 different days.

This activity does the comparing. You add it to a Moodle course and choose which certificate counts. Learners see in the course whether they have it, teachers see who does, and other sections can depend on it.

**The laboratory course, set up once**

1. Add the activity Credential to the course and choose the template "Laboratory safety".
2. In its completion conditions, tick "Learner must hold a valid credential".
3. In the section Laboratory, open Restrict access and require that this activity is complete.

Now take a learner whose certificate runs out on 31 July, with 14 days of grace. The section stays open until 14 August. In the night after that, the activity is no longer complete, and the section closes. Once a new certificate is issued, it opens again at once. If you revoke one, it closes at once too.

**What does a learner see who has no certificate?**

The names of the courses that lead to it. Those who have it find the date, the PDF file, the link for the public check and how to renew it.

**And the teacher?**

A list of the learners in the course, with those who hold a valid one. With separate groups, tutors see only their own groups. The list has no links to the PDF files; these are for the holder.

**It is one half of a pair**

The certificates come from CertLedger, the admin tool tool_certledger. That plugin is required: it issues, stores and checks them, and a manager creates the templates there. This activity only shows the result. So install tool_certledger first, then this one. CertLedger itself also runs without the activity, if you do not need certificates as a key to a course.

After the installation there is nothing to set for the site. An editing teacher can add the activity as soon as there is a template. Make sure that cron runs, because expired certificates are noticed by a task each night.

**Two things that cause questions**

A learner has the certificate, but the section is closed. This happens if you add the activity after people have joined the course. They have to open it once. For everybody who joins later, it works by itself.

The other one is a circle. If completing this course is what earns the certificate, the completion of the course must not wait for this activity. Each would wait for the other.

**Good to know before you rely on it**

The activity has no grade. If you restore the course on another Moodle site, choose a template there again. In the Moodle app it opens in the browser. I have tried it with 300 learners in six separate groups, in Chrome only and not in the app.

**Does it store anything about learners?**

No. Names, files and dates are in CertLedger, which also answers requests to export or delete them. Whether the activity is complete is recorded by Moodle, as for any activity. Nothing is sent to other servers.

## Pictures

The first picture is the header drawing of the README as a still PNG. The others are screenshots of a running Moodle, in this order:

1. Credential activity. A course section named Laboratory is closed while the learner has no credential, open while the credential is valid or in its grace period, and closed again after it has expired.
2. A chemistry course as a learner without a certificate sees it. The activity "Laboratory safety certificate" is still to do, and the section Laboratory is locked until it is complete.
3. The activity opened by a learner who does not have the certificate yet. It lists the two courses that lead to it, one of them is already completed.
4. The same activity for a learner with a valid certificate: date of issue, expiry date, buttons for the PDF file and the public check, and the requirement marked as done.
5. The same course for a learner with a valid certificate. The activity is marked as done, and the section Laboratory shows its three experiments.
6. The teacher's list of learners with the status of their certificates: valid, in grace period, expired, revoked or none, each with the date of issue and the expiry date.
7. The completion conditions in the settings of the activity. The option "Learner must hold a valid credential" is ticked.

## Tags

certificate, credential, restrict access, activity completion, prerequisite, compliance training, certificate expiry

## Links

- Source code: https://github.com/Fliega/moodle-mod_certledger
- Documentation: https://github.com/Fliega/moodle-mod_certledger#readme
- Issue tracker: https://github.com/Fliega/moodle-mod_certledger/issues
