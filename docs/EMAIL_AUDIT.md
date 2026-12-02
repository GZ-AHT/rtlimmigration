# RTL Immigration: Email System Audit

**Date:** 1 December 2026 · **Code reviewed:** commit `e7ff008` (`staging`; same application code as the release on `main`)

**Method:** reading the source code, read-only queries on the **local** database, `route:list` / `event:list` / `schedule:list`, and public DNS lookups. No code, settings or database records were changed, no email was sent, and no secret values appear here. The production server, production `.env`, production database, mail server logs and real mailboxes were **not** accessed.

**Labels:** ✅ implemented · 🟡 partial · ❌ missing · ❓ cannot be verified from here

---

## A. Executive Summary

1. **Most business notifications do not email anyone by default.** 23 notification types are in-app only unless email is switched on for the role or by the person (`NotificationPreferences::DEFAULTS`, `app/Support/Notifications/NotificationPreferences.php:23`, logic at `:102`). No seeder turns it on. The local database has no override. **Production settings are unknown**: check Admin → Notifications → Settings.
2. **These emails do not depend on that setting:** sign-in codes, booking codes, password reset links, account invitations, ticket replies, consultation emails to customers, staff compose, bulk email and the mailbox test.
3. **Delivery in production is not verified.** Codes for email verification and password reset, consultation emails, compose and bulk email are **queued**. The repository has no queue worker or cron set-up, the scheduler does not run the queue, and the deploy script does not restart workers.
4. **Mail DNS needs attention.** The domain's incoming mail (MX) goes to **Google**, while the app sends through, and syncs inboxes from, the cPanel server at `mail.rtlimmigration.com`. There are also **two DMARC records**.
5. **Most serious code issues:** a password reset link with a live token is written to the log when sending fails; invitation and ticket reply emails can crash the request after the data is saved; changing your own email address sends no code although the screen says one was sent; queued code emails store the code readably in the job table.
6. **No automated email is logged.** Only compose and bulk email have a delivery log and retry. A "Sent" status means the mail server accepted the message, not that it arrived.

---

## B. Total Email Sending Locations

**37 statements in application code can cause an email.** 11 always send email; 26 send a notification that emails only if enabled.

### B1. Direct email statements (11)

| #   | File:line                                                | Sends                                    | Delivery                                      |
| --- | -------------------------------------------------------- | ---------------------------------------- | --------------------------------------------- |
| 1   | `app/Support/Auth/Otp.php:93`                            | `OtpMail` (verify, reset, booking)       | Queued; booking code is immediate (`sendNow`) |
| 2   | `app/Actions/Consultations/ConsultationBookings.php:343` | `ConsultationMail` (7 kinds)             | Queued                                        |
| 3   | `app/Support/Email/EmailSender.php:52`                   | `OutgoingEmail` (compose, bulk, retry)   | Inside queued job `SendEmailMessage`          |
| 4   | `app/Support/Email/EmailSender.php:81`                   | `OutgoingEmail` (mailbox test)           | Immediate                                     |
| 5   | `app/Models/User.php:282`                                | Laravel `ResetPassword` link             | Immediate                                     |
| 6   | `app/Actions/Tickets/ManageTicket.php:107`               | `TicketReplied` (requester with account) | Immediate                                     |
| 7   | `app/Actions/Tickets/ManageTicket.php:108`               | `TicketReplied` (address only)           | Immediate                                     |
| 8   | `app/Actions/Users/SaveUser.php:42`                      | `AccountInvitation`                      | Immediate                                     |
| 9   | `app/Actions/Counselors/SaveCounselor.php:28`            | `AccountInvitation`                      | Immediate                                     |
| 10  | `app/Actions/Students/CreateStudent.php:60`              | `AccountInvitation`                      | Immediate                                     |
| 11  | `app/Http/Controllers/Admin/UserController.php:197`      | `AccountInvitation` (resend)             | Immediate                                     |

Indirect callers (not counted twice): `sendEmailVerificationNotification()` (`User.php:300`, uses #1) is called by Laravel's `Registered` listener, `SaveUser.php:82`, `SaveCounselor.php:52` and `UserController::sendVerification`. `VerificationResendController` and `PasswordOtpController` call `Otp::send` directly. `UserController::sendPasswordReset` reaches #5. `EmailSender::queue` is used by `ComposeController::store` and `BulkEmailController::store`; `EmailLogController::retry` re-dispatches the job.

### B2. Notification dispatches, email optional (26)

| File:line                                                          | Notification                                                               |
| ------------------------------------------------------------------ | -------------------------------------------------------------------------- |
| `app/Actions/Fortify/CreateNewUser.php:47`                         | StudentRegistered                                                          |
| `app/Http/Controllers/Website/EnquiryController.php:55`            | NewLeadReceived                                                            |
| `app/Http/Controllers/Website/SkillMigrationController.php:185`    | NewLeadReceived                                                            |
| `app/Http/Controllers/Website/PartnerApplicationController.php:99` | PartnerApplicationReceived                                                 |
| `app/Actions/Leads/AssignLead.php:64`                              | LeadAssigned                                                               |
| `app/Console/Commands/RemindFollowUps.php:32`                      | FollowUpDue                                                                |
| `app/Actions/Students/AssignStudentCounselor.php:58`               | StudentAssigned                                                            |
| `app/Actions/Files/ManageStudentFile.php:39`                       | StudentFileOpenedNotification                                              |
| `app/Listeners/RaiseFileOpeningFee.php:39`                         | FileOpeningFeeNeeded                                                       |
| `app/Actions/Documents/ManageDocuments.php:78`                     | DocumentUploaded                                                           |
| `app/Actions/Documents/ManageDocuments.php:105`                    | DocumentReviewed                                                           |
| `app/Actions/Applications/ApplicationWorkflow.php:357`             | ApplicationUpdated                                                         |
| `app/Actions/Payments/PaymentLedger.php:79`                        | PaymentRequested                                                           |
| `app/Actions/Payments/PaymentLedger.php:148`                       | PaymentSubmitted                                                           |
| `app/Actions/Payments/GatewayPayments.php:195`                     | PaymentSubmitted (held gateway payment)                                    |
| `app/Actions/Payments/PaymentLedger.php:434`                       | PaymentDecided                                                             |
| `app/Actions/Payments/RefundManager.php:65`                        | RefundUpdated (requested)                                                  |
| `app/Actions/Payments/RefundManager.php:201`                       | RefundUpdated (approved, rejected, processed)                              |
| `app/Actions/Consultations/ConsultationBookings.php:384`           | ConsultationBooked, ConsultationCancelled, ConsultationRescheduleRequested |
| `app/Actions/Chat/PortalMessaging.php:391`                         | ChatMessageReceived                                                        |
| `app/Actions/Chat/RecordChatEvent.php:79`                          | ChatActivity (started)                                                     |
| `app/Actions/Chat/RecordChatEvent.php:163`                         | ChatActivity (offline message)                                             |
| `app/Http/Controllers/Chat/ConversationController.php:215`         | ChatActivity (assigned)                                                    |
| `app/Actions/Tickets/ManageTicket.php:128`                         | TicketAssigned                                                             |
| `app/Support/System/SecurityAlerts.php:28`                         | SecurityAlert                                                              |
| `app/Support/Chat/Security/ChatGuard.php:277`                      | ChatSecurityAlert                                                          |

Not found anywhere in the application code: `Mail::raw`, PHP `mail()`, Slack or SMS notification channels, or a custom email event listener. `ConnectionTester` connects to mail servers but sends nothing. Webhooks are not email.

---

## C. Complete Email Recipient List

**System roles (5, `app/Enums/Role.php`):** Super Admin, Lead Manager, Counselor, Accounts, Student. There is no separate "Admin" or "Website Owner" role or recipient setting.

| Recipient                         | Address source                                                                        | One or many                                   | Address configurable in Admin?  |
| --------------------------------- | ------------------------------------------------------------------------------------- | --------------------------------------------- | ------------------------------- |
| Super Admin                       | `users.email` of active Super Admins                                                  | All active, one email each                    | Only by editing users and roles |
| Lead Manager                      | `users.email` via permissions `leads.assign`, `consultations.manage`, `chat.view-all` | All holders                                   | Through role permissions        |
| Accounts                          | `users.email` via `payments.verify`, `refunds.process`                                | All holders                                   | Through role permissions        |
| Counselor / assigned counselor    | `users.email` of the linked counselor                                                 | One                                           | By assignment                   |
| Student                           | `users.email`                                                                         | One                                           | User record                     |
| Consultation customer (guest)     | Email verified by booking code, stored in `consultation_bookings.email`               | One                                           | No                              |
| Ticket requester without account  | Email stored on the ticket (`requesterEmail()`)                                       | One                                           | Ticket data                     |
| Student or lead (bulk)            | `users.email` / `leads.email`, de-duplicated, unsubscribes removed                    | Up to 2,000                                   | Audience filters                |
| Anyone typed into Compose or Test | Typed address                                                                         | One To; Compose allows up to 10 Cc and 10 Bcc | Typed each time                 |

**CC and BCC:** only Compose uses them. No automated email uses either. Groups receive **separate** messages.

**Never emailed:** partner or agent, partner applicant, the two partner references, university, employer, newsletter subscriber, website enquirer (no acknowledgement), anonymous chat visitor, "contact person".

**Who is emailed by permission (local role data and `config/rbac.php`; ❓ production may differ):** Lead Manager holds `leads.assign`, `consultations.manage`, `chat.view-all`. Accounts holds `payments.verify`, `refunds.process`. By default no other role is granted `refunds.approve`, `partners.approve` or `security.manage`, so those alerts reach Super Admins only. The Super Admin role has **no stored permissions** (it passes checks through a gate), which matters for finding recipients: see M2.

---

## D. Complete Email Trigger List

**Email column:** **Always** = sent regardless of notification settings · **Optional** = email only if enabled.

### D1. Account and authentication

| Action                                           | Email                                             | Receiver                         | Status                                                      |
| ------------------------------------------------ | ------------------------------------------------- | -------------------------------- | ----------------------------------------------------------- |
| Student self-registers                           | Verification code (Always)                        | Student                          | ✅                                                          |
| Same                                             | StudentRegistered (Optional)                      | Super Admins                     | ✅                                                          |
| Resend verification code                         | Code (Always)                                     | User                             | ✅                                                          |
| Admin changes a user's or counselor's email      | Code to **new** address (Always)                  | User                             | ✅                                                          |
| User changes own email                           | None sent automatically                           | none                             | 🟡 bug M1                                                   |
| Admin "resend verification"                      | Code (Always)                                     | User                             | ✅                                                          |
| Forgot password / resend                         | Reset code (Always, active accounts only)         | User                             | ✅                                                          |
| Admin "send password reset"                      | Reset **link** (Always)                           | User                             | ✅                                                          |
| Admin creates user, counselor or student         | Invitation (Always, unless the invite box is off) | New user                         | ✅                                                          |
| Admin resends invitation                         | Invitation (Always)                               | User                             | ✅                                                          |
| Login                                            | none                                              |                                  | ❌ no login OTP                                             |
| Staff sign-in from new IP; lockout               | SecurityAlert (Optional)                          | Super Admins + `security.manage` | ✅ the account owner is told only if they are in that group |
| Password changed, account deactivated or deleted | none                                              |                                  | ❌                                                          |

### D2. Leads, students, documents, applications

| Action                                                  | Email (all Optional)          | Receiver                                                                                                                        |
| ------------------------------------------------------- | ----------------------------- | ------------------------------------------------------------------------------------------------------------------------------- |
| Website enquiry or skill assessment creates a lead      | NewLeadReceived               | `leads.assign` + Super Admins                                                                                                   |
| Lead assigned / transferred                             | LeadAssigned                  | New counselor (not if assigning to self)                                                                                        |
| Follow-up due (every 15 min)                            | FollowUpDue                   | The follow-up's user                                                                                                            |
| Counselor assigned to student                           | StudentAssigned               | Counselor only; **student not told**                                                                                            |
| Student file opened                                     | StudentFileOpenedNotification | Student                                                                                                                         |
| File fee has no default amount                          | FileOpeningFeeNeeded          | Student's counselor, else the opener                                                                                            |
| Student uploads document                                | DocumentUploaded              | Counselor only; nobody if unassigned                                                                                            |
| Document verified / rejected                            | DocumentReviewed              | Student                                                                                                                         |
| Application created, stage change, decision, withdrawal | ApplicationUpdated            | Student (if the stage says to notify, or forced for create, decision and similar) and counselor if someone else made the change |

### D3. Payments and refunds (all Optional)

| Action                                                               | Notification     | Receiver                                               |
| -------------------------------------------------------------------- | ---------------- | ------------------------------------------------------ |
| Payment request created (including automatic file fee)               | PaymentRequested | Student                                                |
| Payment submitted, or gateway payment held for review                | PaymentSubmitted | Users with `payments.verify`                           |
| Payment confirmed or rejected (including staff-recorded and gateway) | PaymentDecided   | Student + counselor                                    |
| Refund requested                                                     | RefundUpdated    | `refunds.approve` + Super Admins, except the requester |
| Refund approved                                                      | RefundUpdated    | Student, counselor, requester, `refunds.process`       |
| Refund rejected or paid                                              | RefundUpdated    | Student, counselor, requester                          |
| Request cancelled; request overdue                                   | none             | ❌ (`payments:mark-overdue` only changes status)       |
| Receipt or invoice                                                   | none             | ❌ download only, never attached or emailed            |

### D4. Video consultation

| Action                         | To customer (Always)           | To team (Optional)              |
| ------------------------------ | ------------------------------ | ------------------------------- |
| Booking code requested         | Booking OTP                    | none                            |
| Booked, needs approval         | `received`                     | ConsultationBooked              |
| Booked, auto-confirm on        | `confirmed`                    | ConsultationBooked              |
| Approved                       | `confirmed` (with link if set) | none                            |
| Meeting link sent / resent     | `meeting`                      | none                            |
| Staff reschedules              | `rescheduled`                  | none                            |
| Staff cancels                  | `cancelled`                    | none                            |
| Staff rejects                  | `declined`                     | none                            |
| About 24 h before (hourly job) | `reminder`                     | none                            |
| Customer cancels               | ❌ no confirmation to customer | ConsultationCancelled           |
| Customer asks to reschedule    | ❌ no acknowledgement          | ConsultationRescheduleRequested |
| Counselor assigned to booking  | none                           | ❌ counselor not emailed        |
| Completed                      | ❌                             | none                            |

### D5. Tickets, chat, partners, newsletter, staff email

| Action                                                | Email                                 | Receiver                                                                                   |
| ----------------------------------------------------- | ------------------------------------- | ------------------------------------------------------------------------------------------ |
| Public (non-internal) ticket reply                    | TicketReplied (Always)                | Requester                                                                                  |
| Ticket assigned                                       | TicketAssigned (Optional)             | Assignee                                                                                   |
| Ticket created                                        | none to requester                     | ❌                                                                                         |
| Portal chat message (first unread only)               | ChatMessageReceived (Optional)        | From student or visitor: assigned active user, else chat managers. From staff: the student |
| External chat webhook: chat started / offline message | ChatActivity (Optional)               | Assignee; offline without assignee: `chat.view-all` + Super Admins                         |
| Chat reassigned                                       | ChatActivity (Optional)               | New assignee                                                                               |
| Suspicious chat activity (rate limited)               | ChatSecurityAlert (Optional)          | Super Admins + `security.manage`                                                           |
| Partner application                                   | PartnerApplicationReceived (Optional) | `partners.approve` + Super Admins. ❌ applicant gets nothing                               |
| Partner approved or rejected                          | none                                  | ❌                                                                                         |
| Newsletter sign-up                                    | none                                  | ❌ no confirmation and no newsletter sending                                               |
| Compose; bulk campaign; mailbox test                  | Staff-written or test text (Always)   | As chosen                                                                                  |

---

## E. Authentication Email Workflow

| Topic                   | How it works                                                                                                                                                                                                                                                   |
| ----------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Registration            | Fortify → `CreateNewUser` → Laravel `Registered` event → verification code. The student must verify before using protected areas                                                                                                                               |
| Code rules (`Otp.php`)  | 6 digits from `random_int`; valid **5 min**; single use; new code replaces old; **60 s** resend wait; **5** wrong tries then locked until a new code is requested; stored as HMAC in `otp_codes`; rows older than a day pruned hourly                          |
| Rate limits             | Code screens: 10/min per IP and per person. A resend resets the failure counter (`Otp::send`)                                                                                                                                                                  |
| Login OTP               | ❌ Not implemented. Optional authenticator-app 2FA and passkeys exist and send no email                                                                                                                                                                        |
| Forgot password         | Email → code → new password, with a one-time 10-minute grant. Same response for unknown, inactive and deleted accounts                                                                                                                                         |
| Admin reset link        | Signed token link, 60 min expiry, 60 s throttle (`config/auth.php`)                                                                                                                                                                                            |
| Invitation              | Signed link, **72 h**; creates a fresh reset token. Treated as used only after the first sign-in, so until then the same link works again                                                                                                                      |
| Email change (own)      | `ProfileController::update` clears `email_verified_at` and sends **nothing**. The verify screen says "We sent a 6-digit code to…". The user must press resend. The Profile page also still mentions a verification **link**. No notice goes to the old address |
| Email change (by admin) | Code sent to the new address. No notice to the old one                                                                                                                                                                                                         |
| Account lock            | Staff alert only (Optional); account owner gets no dedicated email                                                                                                                                                                                             |
| Delete and re-register  | Users are soft-deleted. `Rule::unique(User::class)` still counts deleted rows, so the same email **cannot register or be re-created**; an admin must restore the user. Deleting and restoring send nothing                                                     |

---

## F. Student Email Workflow

- **Always:** verification code, reset code or link, invitation, ticket replies, consultation emails (if they booked), compose and bulk email sent to them.
- **Optional (7 types):** ApplicationUpdated, StudentFileOpenedNotification, DocumentReviewed, PaymentRequested, PaymentDecided, RefundUpdated, ChatMessageReceived.
- **Not told by email:** counselor assigned or changed, receipt, overdue payment, cancelled payment request.

## G. Admin Email Workflow (Super Admin and Lead Manager)

- **8 admin-directed types (all Optional):** StudentRegistered, NewLeadReceived, PartnerApplicationReceived, SecurityAlert, ChatSecurityAlert, ConsultationBooked, ConsultationCancelled, ConsultationRescheduleRequested.
- Admins can also receive chat, refund, ticket and assignment notifications when they are the assignee, requester or permission holder.
- Super Admins do **not** receive PaymentSubmitted, or the "approved, ready to pay" refund notice unless they are the requester (M2).
- "Mandatory" security alerts are mandatory **in-app only**; their email can still be off.

## H. Counselor Email Workflow

All Optional: StudentAssigned, LeadAssigned, FollowUpDue, DocumentUploaded, FileOpeningFeeNeeded, ApplicationUpdated, PaymentDecided, RefundUpdated, ChatMessageReceived, ChatActivity, TicketAssigned (if assigned).
No email for consultation assignment, new payment requests for their students, or losing a student to another counselor.
`TicketAssigned` and `FileOpeningFeeNeeded` have fixed area links (`admin.` and `counselor.`), so a recipient from the other area may not be able to open them.

## I. Accounts and Payment Email Workflow

`Request created → student` · `Submitted → payments.verify holders` · `Confirmed/rejected → student + counselor` · `Refund requested → approvers` · `Approved → student, counselor, requester, processors` · `Paid/rejected → student, counselor, requester`.
All Optional. **If email is off for the Accounts role, Accounts learns of submitted payments only in the dashboard.** There are **5 payment-related notification types**: PaymentRequested, PaymentSubmitted, PaymentDecided (2 wordings), RefundUpdated (4 wordings), FileOpeningFeeNeeded.

## J. Video Consultation Email Workflow

`Enter email → booking code (immediate) → verify (30-minute session) → book → "received" or "confirmed" → approve → link → reminder`.

- Customer emails show time in the customer's time zone, reference, subject, duration, meeting link (when applicable), assigned counselor's name and email (not on `received`, cancelled or declined) and a signed **Manage appointment** link.
- That manage link **does not expire**; anyone holding the email can cancel the appointment while it is still open.
- A Meet or Zoom link is typed or saved as a default. The app does not create meetings.
- `reminder_sent_at` is saved **before** the email is queued (`ConsultationBookings.php:305`).
- "Sent" in the booking history and on screen means **queued**. The "email could not be sent" warning appears only if queueing itself fails, not for a later SMTP failure.
- Team alerts go to `consultations.manage` + Super Admins, not to the assigned counselor.

---

## K. Email Templates and Subjects

**Code templates:** 2 custom Blade views (`resources/views/mail/otp.blade.php`, `consultation.blade.php`). Four sources use Laravel's default mail layout (not published or customised): generic notifications, invitation, ticket reply, reset link. Compose and bulk build HTML from typed text; the mailbox test has an inline one-line body. **Database templates:** managed in Admin → Email → Templates; none are seeded, local count 0, ❓ production count.

| Source                  | Subjects                                                                                                                                                                                                                                                                                                                                                            | Body and button                                                                                                 |
| ----------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------- |
| `OtpMail` (3)           | "Your {site} verification code" · "…password reset code" · "…booking verification code"                                                                                                                                                                                                                                                                             | Name, code, 5-minute note, safety warning                                                                       |
| `ConsultationMail` (7)  | received: "We received your consultation request (ref)" · confirmed: "Your video consultation is confirmed (ref)" · meeting: "Your video consultation link (ref)" · rescheduled: "…was rescheduled (ref)" · cancelled: "…was cancelled (ref)" · declined: "About your consultation request (ref)" · reminder: "Reminder: your video consultation with {site} (ref)" | Appointment table; Join button; Manage link                                                                     |
| `AccountInvitation`     | "Your {app} account is ready"                                                                                                                                                                                                                                                                                                                                       | "Set your password" button, 72-hour note                                                                        |
| Laravel `ResetPassword` | Laravel default "Reset Password Notification"                                                                                                                                                                                                                                                                                                                       | Reset button, expiry note                                                                                       |
| `TicketReplied`         | "[ticket no.] {subject}"                                                                                                                                                                                                                                                                                                                                            | Agent name, reply text, status; asks the reader to quote the ticket number                                      |
| SMTP test               | "Test email from {app}"                                                                                                                                                                                                                                                                                                                                             | One line                                                                                                        |
| Compose / bulk          | Typed or from a database template                                                                                                                                                                                                                                                                                                                                   | Escaped text, clickable links, signature, up to 5 attachments (Compose); bulk adds unsubscribe link and headers |

**23 optional notification types** share one layout: "Hello {name}", body, "Open" button. Default subject is the title:

| Type                            | Subject(s)                                                                                             | Detail in body                            |
| ------------------------------- | ------------------------------------------------------------------------------------------------------ | ----------------------------------------- |
| NewLeadReceived                 | New website enquiry / New enquiry (possible duplicate)                                                 | Lead no., name, service                   |
| ConsultationBooked              | New consultation booking                                                                               | Ref, name, UTC time                       |
| ConsultationCancelled           | Consultation cancelled by the customer                                                                 | Same                                      |
| ConsultationRescheduleRequested | Consultation reschedule requested                                                                      | Ref, name, request text                   |
| PartnerApplicationReceived      | New partner application                                                                                | Organisation, contact                     |
| SecurityAlert                   | Dynamic (new address, lockout)                                                                         | May include name, email, IP               |
| ChatSecurityAlert               | Dynamic                                                                                                | Description, may include IP               |
| TicketAssigned                  | Ticket assigned to you                                                                                 | Ticket no., subject                       |
| StudentRegistered               | New student registration                                                                               | Name, email                               |
| StudentAssigned                 | Student assigned to you                                                                                | Name, student no.                         |
| DocumentUploaded                | New document to review                                                                                 | Student, document                         |
| DocumentReviewed                | Document verified / Document needs attention                                                           | Document, rejection reason                |
| ChatMessageReceived             | New message from {name}                                                                                | First 80 characters or attachment count   |
| ChatActivity                    | Your student started a live chat / New offline chat message / Chat assigned to you                     | Visitor, snippet                          |
| LeadAssigned                    | New lead assigned / Lead transferred to you                                                            | Lead no., name                            |
| FollowUpDue                     | Follow-up due                                                                                          | Lead, note                                |
| PaymentRequested                | New payment request                                                                                    | Type, amount, due date                    |
| PaymentSubmitted                | Payment to verify                                                                                      | Student, amount, method                   |
| PaymentDecided                  | Payment confirmed / Payment not accepted                                                               | Amount, invoice, receipt no. or reason    |
| RefundUpdated                   | Refund awaiting approval / approved / not approved / paid                                              | Amount, refund and invoice no., reason    |
| FileOpeningFeeNeeded            | Raise the file-opening fee                                                                             | File no.                                  |
| ApplicationUpdated              | Application started / withdrawn / Visa approved / Visa decision received / Application update: {stage} | Visa type, application no., stage or note |
| StudentFileOpenedNotification   | Your file has been opened                                                                              | File no., service, country                |

Admins can replace the subject and body per type using `{name} {title} {body} {url} {app}`.

**Design checks (from source; not rendered or tested in mail clients):**

- **Logo:** none in either custom view, and the default layout is not branded for RTL. Custom views show the site name on the brand colour.
- **Naming:** custom views use the dashboard's site name; notifications, invitations and compose `{{ company_name }}` use `APP_NAME`. The two can differ.
- **Mobile:** custom views use a viewport tag and fluid tables. ❓ visual rendering.
- **Variables:** no missing variables found in the code templates. In Compose and bulk, an **unknown placeholder is sent as typed** to the recipient, and a known one with no value (for example `{{ student_number }}` for a lead) is sent blank.
- **Links** are built from `APP_URL` for queued email, so a wrong production value breaks them (❓).
- **Missing templates:** enquiry acknowledgement, welcome after verification, partner acknowledgement and decision, receipt/invoice delivery, overdue reminder, counselor-assigned (to student and for consultations), customer-cancel confirmation, ticket received, password-changed and email-changed notices, newsletter.

---

## L. SMTP and Production Delivery Status

### Configuration

| Item              | Found                                                                                                                                                                       |
| ----------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Local `.env`      | `APP_ENV=local`; mailer `smtp`; host `mail.rtlimmigration.com`; port 465; from `contact@rtlimmigration.com` / "RTL Immigration"; credentials set (hidden); queue `database` |
| Defaults in code  | `MAIL_MAILER=log` if unset (nothing is delivered); queue `database`                                                                                                         |
| Encryption        | Config reads `MAIL_SCHEME`; the local `MAIL_ENCRYPTION` line is **not read**. With port 465 Laravel selects implicit TLS                                                    |
| Timeout           | System mailer `timeout` is `null` (`config/mail.php:48`); mailbox mailers use 30 s                                                                                          |
| Two sending paths | (1) system mailer from `.env`; (2) per-mailbox SMTP from Admin → Email → Settings (default host `mail.rtlimmigration.com`, 465 SSL) with the mailbox's encrypted password   |
| Retries           | `OtpMail`, `ConsultationMail`: 3 tries, 10 s then 60 s. `SendEmailMessage`: 3 tries, 60 s then 300 s. Immediate emails: none                                                |
| Failed jobs       | `failed_jobs` table; no Admin screen found for it                                                                                                                           |
| Logs              | `email_messages` for compose and bulk only. Test sends add an activity entry. No log for any other email                                                                    |

### Queue on production: ❓ NOT VERIFIED

- No `queue:work` cron or Supervisor file in the repository; `routes/console.php` does not run the queue.
- `.github/workflows/deploy.yml` (cPanel) runs migrations and `optimize`, but **not** `queue:restart`. A long-running worker would keep old code after a deploy.
- `docs/ROADMAP.md` says a worker is required and assumes a VPS with Supervisor; the deploy target is cPanel.
- The scheduler cron is also required (reminders, follow-ups, inbox sync).
- Local only: 10 jobs wait with 0 attempts (4 consultation, 5 code, 1 compose). This shows no local worker ran them; it says **nothing about production**.

**Read-only checks to run on the server** (they send nothing):

```bash
crontab -l                                  # look for schedule:run and queue:work
ps aux | grep "[q]ueue:work"                # a long-running worker, if used
php artisan schedule:list
php artisan queue:failed                    # may print error details: do not share unredacted
php artisan tinker --execute 'echo DB::table("jobs")->count(), " waiting; oldest: ", ($t = DB::table("jobs")->min("created_at")) ? date("c", $t) : "none";'
```

Also check Admin → Email → Logs for rows stuck in **Queued**. Useful clue: if **booking codes arrive but consultation emails do not**, SMTP probably works and the queue is the suspect (the booking code bypasses the queue).

### Public DNS (checked repeatedly through three resolvers)

| Record  | Value                                                          | Meaning                                                                               |
| ------- | -------------------------------------------------------------- | ------------------------------------------------------------------------------------- |
| MX      | `smtp.google.com`                                              | Incoming mail for the domain goes to Google                                           |
| `mail.` | CNAME to the root, `151.158.158.38`                            | App's SMTP and IMAP default host                                                      |
| SPF     | includes that IP and Google; `~all`                            | Both are listed. ❓ whether the server's real outbound IP is that one                 |
| DKIM    | keys published at `default._domainkey` and `google._domainkey` | ❓ whether outgoing mail is actually signed                                           |
| DMARC   | **two** records, both `p=none`                                 | Invalid: with more than one record, receivers apply no DMARC policy (RFC 7489 §6.6.3) |

**To confirm in cPanel and Google (important):**

1. If real staff mailboxes are on Google, mail from outside arrives at Google, so the app's cPanel **Inbox sync would not show it** (unless forwarding is set up).
2. cPanel → **Email Routing** for the domain: if set to _Local_, mail the app sends to `…@rtlimmigration.com` addresses (including staff alerts) can stay on the cPanel server and never reach Google. If Google is the real mail service, it should normally be _Remote_. Do not change it before confirming which mailboxes are in use.

**Overall delivery verdict:** configuration exists; **successful production delivery is unconfirmed** for every email type.

---

## M. Missing Features and Bugs

| #   | Severity | Finding                                                                                                                                                                                                                                         | Evidence                                                 |
| --- | -------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------- |
| M1  | High     | Changing your own email sends no code, but the screen says one was sent                                                                                                                                                                         | `ProfileController.php:36`; `OtpChallenge.vue`           |
| M2  | High     | PaymentSubmitted (and "processors" for approved refunds) is found by stored permission only, so Super Admins are skipped; if nobody holds it, nobody is told                                                                                    | `PaymentLedger.php:366-368`; `RefundManager::processors` |
| M3  | High     | Invitation and ticket reply send inside the request with no error handling. If SMTP fails after the account or reply is saved, the request errors; retrying can hit "email already taken" or create a duplicate reply; `emailed_at` stays empty | B1 #6–11                                                 |
| M4  | Medium   | Consultation screens and history report "sent" when only queued                                                                                                                                                                                 | §J                                                       |
| M5  | Medium   | No confirmation to a customer who cancels or asks to reschedule                                                                                                                                                                                 | `ConsultationBookings.php:182-196, 290-296`              |
| M6  | Medium   | Deleted users' email addresses cannot be registered again                                                                                                                                                                                       | §E                                                       |
| M7  | Medium   | Notification emails are sent one by one during the web request; a slow mail server slows payments, uploads and chat                                                                                                                             | `AppNotification` is not queued                          |
| M8  | Low      | The "Email" notification category has settings but no notification uses it                                                                                                                                                                      | `NotificationCatalog`                                    |
| M9  | Low      | Newsletter collects subscribers but nothing is ever sent to them; bulk audiences are only students and leads                                                                                                                                    | `NewsletterController`, `BulkEmailController`            |
| M10 | Low      | Profile page still says "verification link" and waits for a status the controller no longer returns                                                                                                                                             | `Profile.vue`                                            |

### Admin email management

| Feature                                                                                | Status                                        |
| -------------------------------------------------------------------------------------- | --------------------------------------------- |
| Inbox, Drafts, Spam, Trash (IMAP), Sent list                                           | ✅ (live mailbox not verified; see DNS)       |
| Templates for compose and bulk, signatures                                             | ✅                                            |
| Bulk email, unsubscribe list                                                           | ✅                                            |
| Mailbox accounts, cPanel sync, mailbox SMTP/IMAP settings, connection test, test email | ✅                                            |
| System mailer (`.env`) settings or test in Admin                                       | ❌                                            |
| Delivery log and resend                                                                | 🟡 compose and bulk only                      |
| Failed automated emails: list and resend                                               | ❌                                            |
| Notification defaults per role and category; per-type on/off, subject and body         | ✅ for the 23 optional types                  |
| Edit or disable codes, invitations, reset link, ticket reply, consultation emails      | ❌                                            |
| Choose a specific admin or shared address for alerts                                   | ❌                                            |
| Bounce, complaint or delivery confirmation                                             | ❌                                            |
| Open and click tracking                                                                | 🟡 compose and bulk only; can be switched off |

---

## N. Duplicate or Unnecessary Emails

**No clear case of one action sending the same email twice was found.** Merged recipient lists use `unique('id')`, staff-recorded payments suppress the "submitted" notice, creating a student with a counselor suppresses the assignment notice, and chat notifies only for the first unread message.

Possible repeats (when optional email is enabled):

- Opening a file can send the student **two** emails together: "file opened" and "new payment request".
- Refund requesters, counselors and processors get one message per stage (de-duplicated per stage).
- "Resend invitation / meeting link / code / reset" repeats by design.
- **Risk, not observed:** the system mailer has no timeout while database `retry_after` is 90 s; a send that hangs longer could be picked up again by another worker and delivered twice.
- A retried ticket reply after M3 sends or stores a second reply.

---

## O. Security and Reliability Issues

| #   | Severity | Issue                                                                                                                                                                                                                            |
| --- | -------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| O1  | **High** | If a reset link email fails, `User.php:285-287` writes the user's email and the **full reset URL with a live token** to the log, in production too. Anyone who can read the log could set that password while the token is valid |
| O2  | Medium   | Queued `OtpMail` serialises the **plain code** into `jobs` (and `failed_jobs` on failure), despite `otp_codes` storing only a hash. The job is not encrypted. Codes expire in 5 minutes; backups skip job data                   |
| O3  | Medium   | `POST consultation/code` can email any address; protected by 6 requests/min per IP and 60 s per address, with no reCAPTCHA or daily cap                                                                                          |
| O4  | Medium   | `POST register` shows only `guest` middleware: no rate limit or reCAPTCHA found on the route, so it can be scripted to create accounts and send codes to other people                                                            |
| O5  | Medium   | A queue delay over 5 minutes delivers already-expired verification and reset codes, while the screen says a code was sent                                                                                                        |
| O6  | Medium   | Notification email errors are only written to the app log (`SafeMailChannel`); no record, retry or admin warning                                                                                                                 |
| O7  | Low      | Invitation link can be reused for 72 h until the first sign-in                                                                                                                                                                   |
| O8  | Low      | Consultation manage link never expires                                                                                                                                                                                           |
| O9  | Low      | No notice to the old address on email change, and none on password change                                                                                                                                                        |
| O10 | Low      | Bulk email queues up to 2,000 messages with no send-rate limit; the mail host may throttle or block                                                                                                                              |
| O11 | Info     | Open tracking pixel and click redirects also apply to one-to-one compose email when tracking is on; check the privacy policy covers it                                                                                           |

**Good practices found:** uniform forgot-password response, hashed single-use codes with attempt limits, one-time reset grant, signed invitation, tracking and unsubscribe links, escaped compose bodies, encrypted mailbox passwords, one-click unsubscribe headers.

---

## P. Recommended Improvements (in order)

1. **Confirm production delivery** with the checks in §L; add a cron or Supervisor queue worker and `php artisan queue:restart` to the deploy.
2. **Fix DNS:** keep one DMARC record (keep the one with `rua`); confirm Google vs cPanel mailboxes and Email Routing; check SPF, DKIM and DMARC results in the headers of a real received message.
3. **Remove the reset URL from production logs** (O1), then review who can read existing logs.
4. **Decide which notifications must be emailed** and set role defaults; at minimum review Accounts (payments), Lead Manager (leads, bookings) and Students (payments, documents, applications).
5. Fix M1 (send the code on email change) and M2 (include Super Admins or an explicit finance list).
6. Queue invitations, ticket replies and notification emails, with failure handling; encrypt `OtpMail` jobs.
7. Add one email log for all outgoing mail, a failed-email screen with resend, and an alert when jobs wait too long.
8. Protect registration and booking-code endpoints with reCAPTCHA and daily limits.
9. Add the missing emails you actually want: receipt, overdue reminder, partner acknowledgement and decision, enquiry acknowledgement, customer-cancel confirmation, counselor assignment notices.
10. Brand all emails consistently (logo, one site name) and test them in Gmail and Outlook on phone and desktop.

---

## Appendix 1. Who sends to whom (summary)

"System" = the `.env` from-address. Compose and bulk can instead send as a chosen mailbox.

| Trigger                  | Sender            | Receiver                   | Purpose           | Email by default |
| ------------------------ | ----------------- | -------------------------- | ----------------- | ---------------- |
| Registration             | System            | Student                    | Verify email      | Yes              |
| Registration             | System            | Super Admin                | New student alert | No               |
| Forgot password          | System            | User                       | Reset code        | Yes              |
| Account created by staff | System            | New user                   | Set password      | Yes              |
| Enquiry / assessment     | System            | Lead managers, Super Admin | New lead          | No               |
| Counselor assignment     | System            | Counselor                  | Assignment        | No               |
| Application update       | System            | Student, counselor         | Progress          | No               |
| Document upload / review | System            | Counselor / Student        | Review / result   | No               |
| Payment request          | System            | Student                    | Ask for payment   | No               |
| Payment submitted        | System            | Verifiers                  | Verify            | No               |
| Payment decision         | System            | Student, counselor         | Result            | No               |
| Booking code and booking | System            | Customer                   | Verify, status    | Yes              |
| New booking              | System            | Consultation team          | Alert             | No               |
| Ticket reply             | System            | Requester                  | Reply             | Yes              |
| Partner application      | System            | Reviewers                  | Alert             | No               |
| Compose / bulk           | System or mailbox | Chosen people              | Staff message     | Yes              |

## Appendix 2. Counts and how they were counted

| #   | Measure                    | Count                                                                                                                                                                                      | Definition                                                                                                                                                    |
| --- | -------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | Sending locations          | **37**                                                                                                                                                                                     | 11 direct statements + 26 notification dispatch statements (§B). Wrappers and callers not double counted                                                      |
| 2   | Unique templates           | **2 custom Blade views**; plus Laravel's default layout (used by 4 sources), 1 free-text HTML builder, 1 inline test body                                                                  | Seeded database templates: 0. Production database templates: unknown                                                                                          |
| 3   | Notification types         | **26 notification classes that can email**: 23 optional + 2 email-only app classes + Laravel `ResetPassword`. Separately, **3 Mailables** (`OtpMail`, `ConsultationMail`, `OutgoingEmail`) | Classes, not wordings                                                                                                                                         |
| 4   | Recipient roles            | **5 system roles**, plus 4 kinds of non-role recipient: booking customer, ticket requester without account, lead, typed address (compose or test)                                          | A person may fit more than one                                                                                                                                |
| 5   | Authentication-related     | **5**: verification code, reset code, reset link, invitation, booking verification code                                                                                                    | The last verifies guests, not accounts. SecurityAlert counted under admin                                                                                     |
| 6   | Admin notification types   | **8**                                                                                                                                                                                      | §G list                                                                                                                                                       |
| 7   | Student notification types | **7**                                                                                                                                                                                      | §F list; some also reach staff                                                                                                                                |
| 8   | Payment-related types      | **5**                                                                                                                                                                                      | §I                                                                                                                                                            |
| 9   | Consultation-related       | **11**: 7 customer kinds + 1 booking code + 3 team alerts                                                                                                                                  | Kinds                                                                                                                                                         |
| 10  | Time-triggered emails      | **2**: consultation reminder, lead follow-up                                                                                                                                               | Sent by the scheduler with no user action. Most others are automatic reactions to an action; only compose, bulk and test are written or run by hand as emails |

The 23 optional types = 7 student-facing + 8 admin-directed + 8 staff-work types (StudentAssigned, DocumentUploaded, FileOpeningFeeNeeded, FollowUpDue, LeadAssigned, ChatActivity, PaymentSubmitted, TicketAssigned).

## Appendix 3. Limits of this audit

- Production configuration, role permissions, notification settings, templates, queue, logs and delivery were not inspected.
- Emails were not sent, rendered in mail clients or visually checked.
- Findings come from reading the code; the failure scenarios (M1, M3, O1 and others) were not reproduced by running them.
- Third-party services (payment gateway, chat provider, cPanel, Google) may send their own emails; those are outside this code.
