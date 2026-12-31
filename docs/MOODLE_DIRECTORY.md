# Listing for the Moodle Marketplace

## Name

Credential activity for CertLedger

## Short summary

Open a course section only for learners with a valid certificate. A Moodle activity that shows the CertLedger credential in the course, with expiry date, activity completion and a list for teachers. Requires tool_certledger. Moodle 4.5 to 5.3.

## Description

`Activity` `mod/certledger`

No valid safety certificate, no place in the laboratory. This activity shows learners their certificate in the course and can open or close parts of it. **tool_certledger** (CertLedger) is required and has to be installed first, because it issues the certificates.

**Highlights**

- **Key to a section**: the laboratory opens while the certificate is valid and closes when it runs out
- **For learners**: date, expiry, the PDF file, the public check and how to renew
- **Nothing yet?**: the courses that lead to the certificate, with those already done
- **For teachers**: a list of the learners with valid, expired or missing certificates
- **Completion**: the activity counts as done as long as the certificate is valid
- **Up to date**: a new or revoked certificate changes the course at once
- **Separate groups**: tutors see only their own learners
- **Works with**: tool_certledger creates the templates, issues the certificates and sends the reminders. It also runs without this activity

*Limits: Has no grade. In the Moodle app it opens in the browser. So far tried in Chrome only.*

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
