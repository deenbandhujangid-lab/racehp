# Simple Service Center Management System
## SRS + Basic Workflow + Claude Development Instructions

**Version:** 1.0  
**Date:** 25 November 2026  
**Project type:** Customer enquiry website + Super Admin web panel + Engineer mobile app  
**Business model:** One service shop with onsite and offsite engineers

---

# 1. Project Overview

A simple system for a service shop that repairs/services laptops, desktop computers, CCTV cameras, printers and other configurable electronic devices.

The shop receives enquiries through its website. All website enquiries appear in the **Super Admin web panel**. The Super Admin checks each enquiry, creates/updates a service job and assigns it to an available engineer.

Engineers use only the **mobile app** to see their assigned jobs and update work progress. The Super Admin uses the web panel to see all jobs, engineer status and (for active onsite jobs) the engineer's location.

## 1.1 Three parts of the system

### A. Customer website
Customers can:
- View the services offered by the shop.
- Submit a service enquiry.
- Enter their name, mobile number, address, device, problem and preferred service type.
- Upload device/problem photos if needed.
- Receive an acknowledgement/reference number.

The website does not need customer login or a complex customer portal in the first version.

### B. Super Admin web panel
The shop owner/Super Admin can:
- See all new website enquiries.
- Add enquiries received by phone or walk-in.
- View customer and device details.
- Create a service job from an enquiry.
- Add and manage engineers.
- Mark engineers as active/inactive and available/busy.
- Assign or reassign a job to an engineer.
- See all jobs and their current status.
- See the live location of an engineer while an assigned onsite job is active.
- See work updates, photos, notes and completion details.
- Search jobs and view simple reports.

### C. Engineer mobile app
Only employees/engineers use this app. Engineers can:
- Log in securely.
- See only their assigned jobs.
- Accept or reject an assigned job.
- View customer, device, issue and address details relevant to their job.
- Update job status.
- Upload photos and work notes.
- Share location during an active onsite job.
- Mark the work as completed and submit completion details.

The engineer app is not used for customer booking or Super Admin operations.

## 1.2 Simple workflow — for customers, admin and engineers

The first version should feel like three simple steps:

1. **Customer sends a request:** Select a service, enter contact/device/problem details, and submit. The customer sees an enquiry number.
2. **Admin arranges the service:** Open **New Enquiries**, contact the customer, create a job, and assign an engineer.
3. **Engineer completes the job:** Open **My Jobs**, accept the job, update progress, add a note/photo if needed, and mark the work complete. For an onsite job, the engineer can also mark **On The Way**.
4. **Admin reviews the result:** Check the engineer's update and close the job.

Keep the main screens and labels familiar:

| Person | Main screen | Main action |
|---|---|---|
| Customer | Service enquiry form | Submit request |
| Admin | Dashboard, Enquiries, Jobs, Engineers | Contact, create job, assign and review |
| Engineer | My Jobs, Job Details | Accept, update and complete work |

Use plain labels in the UI: **New Enquiry**, **Contacted**, **Assigned**, **Accepted**, **In Progress**, **On The Way** (onsite only), and **Completed**. Show less-used outcomes such as **Cancelled** or **Revisit Required** only when needed. The detailed rules and exceptions are in the later sections of this SRS.

---

# 2. Meaning of Onsite and Offsite Work

For this first version, use these definitions (the Super Admin can configure the labels later):

- **Onsite:** Engineer goes to the customer's address to inspect or repair the device. GPS tracking is required during the active job/travel period.
- **Offsite:** Customer brings the device to the shop/service center, or the engineer works on the device at the shop/workshop. The engineer updates work status in the app. Continuous GPS tracking is not required.

If the business uses “offsite” to mean remote support from another location, that can be added as a separate service mode later.

---

# 3. Simple End-to-End Workflow

```text
Customer visits website
        |
        v
Submits service enquiry
        |
        v
Enquiry appears in Super Admin panel
        |
        v
Super Admin contacts customer / checks details
        |
        v
Super Admin creates or confirms service job
        |
        v
Selects service type: ONSITE or OFFSITE
        |
        v
Assigns an engineer
        |
        v
Engineer receives notification in mobile app
        |
        v
Engineer accepts the job
        |
        +-----------------------------+
        |                             |
        v                             v
     ONSITE                         OFFSITE
        |                             |
   Starts travel                  Device received /
        |                         work accepted
   Shares GPS location                |
        |                         Diagnosis Started
   Reaches customer                   |
        |                         Work In Progress
   Work Started                       |
        |                         Work Completed
   Work In Progress                  |
        |                             |
        +--------------+--------------+
                       |
                       v
              Engineer submits result
                       |
                       v
             Super Admin checks update
                       |
                       v
               Job marked Completed
```

---

# 4. User Roles

Only two login roles are required in the first version.

| Role | What they can do |
|---|---|
| Super Admin / Shop Owner | Full web panel access; manage enquiries, customers, engineers, jobs, assignments, tracking and reports |
| Engineer | Mobile app access; see own assigned jobs, update status, upload evidence and (onsite only) share job location |

Important permission rules:
- Engineers must never see the Super Admin panel.
- An engineer can only open jobs assigned to that engineer.
- Engineer A cannot access Engineer B's job by changing a URL or API ID.
- Inactive engineers cannot log in.
- Only Super Admin can create, edit, disable and assign engineers.
- Only Super Admin can reassign or close a job after review.

---

# 5. Website Enquiry Form

Keep the form short and easy to use.

## Required fields
1. Customer name
2. Mobile number
3. Service category:
   - Laptop
   - Desktop / Computer
   - CCTV Camera
   - Printer
   - Other
4. Device brand/model (optional)
5. Problem/issue description
6. Service required:
   - Onsite
   - Offsite / Shop visit
   - Not sure — shop can call me
7. Address and pincode (required for onsite; optional for offsite)
8. Preferred date/time (optional)
9. Upload photo (optional)
10. Consent checkbox for submitting the enquiry and being contacted

After submit:
- Save the enquiry in the database.
- Generate an enquiry number, for example `ENQ-2026-00001`.
- Show a thank-you message and enquiry number.
- Show the enquiry immediately in the Super Admin panel as **New**.
- Notify Super Admin by an in-panel alert. Email/WhatsApp notification can be added if configured.

The form submission is an enquiry, not a guaranteed appointment. The shop confirms the job after contacting the customer.

---

# 6. Super Admin Web Panel

## 6.1 Dashboard

Show simple summary cards:
- New enquiries
- Jobs waiting for assignment
- Jobs assigned
- Onsite jobs in progress
- Offsite jobs in progress
- Jobs completed today
- Active engineers

Add a small list of the latest enquiries and active jobs.

## 6.2 Enquiry management

Super Admin can:
- View all enquiries.
- Search by enquiry number, customer name or mobile.
- Filter by date, category and enquiry status.
- Open enquiry details.
- Add internal notes.
- Call the customer using the phone link.
- Change enquiry status: New, Contacted, Converted to Job, Not Interested, Cancelled.
- Convert an enquiry into a service job.

Do not delete enquiry history when it is converted to a job.

## 6.3 Engineer management

Super Admin can add/edit engineers with:
- Name
- Mobile number
- Email (optional)
- Login username/mobile
- Password/reset option
- Engineer type: Onsite, Offsite or Both
- Skills/service categories
- Assigned service area (optional)
- Active/Inactive
- Available/Busy/On Leave

The system must show each engineer's current assigned job and last status update.

## 6.4 Job management

A job should contain:
- Unique job number, e.g. `JOB-2026-00001`
- Linked enquiry (if created from website)
- Customer name and mobile
- Service address (for onsite)
- Device category, brand and model
- Problem description
- Service mode: Onsite or Offsite
- Priority: Normal or Urgent
- Preferred/scheduled date and time
- Assigned engineer
- Current job status
- Admin notes
- Engineer work notes
- Attachments/photos
- Created date and completion date

Super Admin can:
- Create a job manually.
- Convert an enquiry to a job.
- Assign an engineer.
- Reassign an engineer with a reason.
- View job timeline and status history.
- View engineer's latest location for active onsite work.
- Review engineer completion notes/photos.
- Mark the job completed or reopen it with a reason.

## 6.5 Assignment

1. Super Admin opens a job.
2. Selects Onsite or Offsite.
3. Selects an engineer whose type/skills match the work.
4. Assigns the job.
5. Engineer receives a push notification.
6. Engineer accepts or rejects the job.
7. If rejected, the job returns to the Super Admin's **Needs Assignment** list.
8. Super Admin can assign another engineer.

Keep the assignment history. Do not overwrite the record of a previous assignment.

## 6.6 Job tracking screen

Show:
- Job number and customer
- Assigned engineer
- Service type
- Current job status
- Last status update time
- Onsite engineer's last known map location (only while the onsite tracking session is active)
- Location last updated time and accuracy/stale indicator
- Engineer's work notes and uploaded photos

The map must not show an engineer's location after the job is completed, cancelled, reassigned or tracking is stopped.

## 6.7 Simple reports

- Enquiries by date
- Jobs by status
- Jobs by service category
- Onsite vs Offsite jobs
- Jobs assigned to each engineer
- Completed jobs by engineer
- Pending jobs

Provide date filters and CSV export if straightforward.

---

# 7. Engineer Mobile App

## 7.1 Main screens
1. Login
2. My Jobs
3. Job Details
4. Accept / Reject Job
5. Update Job Status
6. Add Work Notes
7. Upload Photos
8. Complete Job
9. My Profile / Logout

## 7.2 My Jobs screen

Show tabs or filters:
- New Assignment
- Accepted
- In Progress
- Completed

Each job card shows:
- Job number
- Customer name
- Device/category
- Onsite/Offsite
- Scheduled date/time
- Current status

## 7.3 Job details

Show only job-related information:
- Customer name and contact action
- Customer address and navigation action (onsite)
- Device details
- Problem description
- Customer-provided photos
- Job instructions
- Current status
- Work notes/history

## 7.4 Onsite status flow

Use only these statuses in the first version:

1. Assigned
2. Accepted
3. On The Way
4. Reached Customer
5. Work Started
6. Work On Hold
7. Work Resumed
8. Work Completed
9. Revisit Required

When the engineer selects **On The Way**, start the onsite GPS tracking session if permission is granted.

When the engineer selects **Reached Customer**, stop travel tracking by default. The Super Admin can still see the arrival event and timestamp. Do not continue tracking during repair work unless the business explicitly enables it and informs employees.

If permission is denied or GPS is unavailable, the engineer can still update job status and complete the job. The app must show that location is unavailable.

## 7.5 Offsite status flow

1. Assigned
2. Accepted
3. Device Received / Work Accepted
4. Diagnosis Started
5. Work In Progress
6. Work On Hold
7. Work Resumed
8. Work Completed
9. Revisit Required

Offsite jobs do not start continuous GPS tracking.

## 7.6 Completion form

Before submitting completion, engineer enters:
- Work performed
- Final remarks
- Parts/materials used (simple text in first version)
- Before/after photos (optional/configurable)
- Customer confirmation name or OTP/signature (optional for first version)
- Is the job resolved? Yes / No
- If No, select Revisit Required and enter reason

The Super Admin reviews the completion and closes the job.

---

# 8. Location Tracking Rules

Location tracking is mainly for onsite engineers travelling to a customer's location.

- Ask for location permission with a clear explanation.
- Start tracking only for an accepted, active onsite job when the engineer starts travel.
- Stop tracking when the engineer reaches the customer by default.
- Also stop on job completion, cancellation, reassignment or logout.
- Never continuously track an offsite engineer.
- Never track employees outside an active onsite job.
- Show the engineer that location sharing is active.
- Show Super Admin the last updated time and GPS accuracy.
- If the phone is offline, show the last location as stale; do not show it as live.
- If location permission is denied, allow other job updates.
- Retain detailed GPS points only for a short, configurable period. The business should approve the retention policy.

Mobile operating systems may restrict background location and battery use. Test tracking on real Android devices before production. Do not promise perfectly continuous GPS in every network/device condition.

---

# 9. Notifications

Keep notifications limited to essential events.

| Event | Who receives it | Channel |
|---|---|---|
| New website enquiry | Super Admin | Web panel alert; optional email/WhatsApp |
| Job assigned | Engineer | Mobile push notification |
| Job accepted/rejected | Super Admin | Web panel alert |
| Engineer starts travel | Super Admin | Web panel update |
| Engineer reaches customer | Super Admin | Web panel update |
| Job status changed | Super Admin | Web panel update |
| Job completed/revisit required | Super Admin | Web panel alert |

Push notifications require a configured notification service such as Firebase Cloud Messaging.

---

# 10. Simple Database Tables

Use MySQL. Keep the schema small and normalised.

1. `users` — Super Admin and engineer login accounts; role and active status.
2. `engineer_profiles` — engineer type, skills and availability.
3. `customers` — customer name, mobile and email.
4. `enquiries` — website/manual enquiries and their status.
5. `service_categories` — Laptop, Desktop, CCTV, Printer, Other.
6. `service_jobs` — main service job created from an enquiry or manually.
7. `job_assignments` — engineer assignment and assignment history.
8. `job_status_history` — every job status change with user and timestamp.
9. `job_work_logs` — engineer notes and work performed.
10. `job_attachments` — enquiry/job photos and documents.
11. `engineer_locations` — onsite GPS points with job ID and timestamps.
12. `notifications` — push/web notification delivery records.
13. `audit_logs` — important Super Admin actions.

Important database rules:
- Use foreign keys and indexes.
- Use unique enquiry/job numbers.
- Store timestamps in UTC and display in Asia/Kolkata.
- Store uploaded files privately, not in a publicly guessable folder.
- Never store plain-text passwords.
- Save every assignment and status change in history.
- Use server-side access checks for every API.

---

# 11. Basic API List

Use REST API with versioning such as `/api/v1`.

## Public website
- `POST /api/v1/public/enquiries` — submit enquiry
- `GET /api/v1/public/services` — list service categories

## Super Admin web
- `POST /api/v1/admin/login`
- `GET /api/v1/admin/enquiries`
- `GET /api/v1/admin/enquiries/{id}`
- `POST /api/v1/admin/enquiries/{id}/convert-to-job`
- `GET /api/v1/admin/jobs`
- `POST /api/v1/admin/jobs`
- `GET /api/v1/admin/jobs/{id}`
- `POST /api/v1/admin/jobs/{id}/assign`
- `POST /api/v1/admin/jobs/{id}/reassign`
- `GET /api/v1/admin/engineers`
- `POST /api/v1/admin/engineers`
- `GET /api/v1/admin/tracking/active-onsite-jobs`

## Engineer mobile app
- `POST /api/v1/engineer/login`
- `GET /api/v1/engineer/my-jobs`
- `GET /api/v1/engineer/jobs/{id}`
- `POST /api/v1/engineer/jobs/{id}/accept`
- `POST /api/v1/engineer/jobs/{id}/reject`
- `POST /api/v1/engineer/jobs/{id}/status`
- `POST /api/v1/engineer/jobs/{id}/location`
- `POST /api/v1/engineer/jobs/{id}/work-log`
- `POST /api/v1/engineer/jobs/{id}/attachments`
- `POST /api/v1/engineer/jobs/{id}/complete`

All engineer endpoints must verify that the requested job is assigned to the logged-in engineer.

---

# 12. Suggested Technology

Use the existing project's technology if it is already working.

Suggested new-project stack:
- Backend and admin web: PHP 8.2+ / Laravel
- Database: MySQL 8
- Web UI: Laravel Blade + Bootstrap 5, with a responsive layout for phones and computers
- Engineer mobile app: Flutter
- API: Laravel REST API for the Flutter app
- Map and push notifications: Add a map provider and Firebase Cloud Messaging in Phase 2, if required
- Hosting: PHP/MySQL hosting that supports the chosen Laravel version and its requirements

**Recommendation:** Build the customer website, admin panel and backend first. Once that workflow works, connect the Flutter engineer app to the same backend. This keeps the first release focused and avoids building optional map/notification integrations before they are needed.

---

# 13. What Is NOT Required in the First Version

To keep the project simple and affordable, do not build these unless the shop owner asks later:
- Customer mobile app
- Complex CRM/sales pipeline
- Inventory/warehouse management
- GST accounting and full accounting module
- Payroll and employee attendance
- Advanced route optimisation
- AI diagnosis
- Multi-branch/franchise management
- Complicated customer portal
- Full call recording system
- Recording of ordinary personal WhatsApp calls

**Calling note:** In the first version, the Super Admin and engineer can use the phone's normal call action to contact the customer. If call logs/recording are needed later, integrate a supported cloud telephony provider. Ordinary mobile or personal WhatsApp calls cannot simply be recorded by this website/app. Any recording feature must use a supported provider flow, clear notice/consent and access controls.

WhatsApp enquiry automation can also be added later using the official WhatsApp Business Platform. For the first version, website enquiries must reliably appear in the Super Admin panel.

---

# 14. Development Phases

## Phase 1 — Basic working system
- Website service pages and enquiry form
- Super Admin login and dashboard
- View/manage website enquiries
- Add/manage engineers
- Convert enquiry to job
- Assign/reassign jobs
- Engineer mobile login
- Engineer sees assigned jobs
- Accept/reject and update status
- Super Admin sees job progress
- Basic reports

## Phase 2 — Onsite tracking and evidence
- GPS tracking during onsite travel
- Admin live map and last-updated time
- Work notes and photos
- Revisit workflow
- Push notifications
- Customer confirmation

## Phase 3 — Optional integrations
- WhatsApp Business notifications/enquiries
- Email/SMS notifications
- Cloud telephony call logs/recording (only if required and supported)
- Estimates and online payments

Do not delay Phase 1 because optional Phase 3 integrations are not selected.

---

# 15. Acceptance Checklist

The first version is acceptable when all these work:

- [ ] Customer submits a website enquiry successfully.
- [ ] New enquiry appears in Super Admin panel.
- [ ] Super Admin can open the enquiry and contact the customer.
- [ ] Super Admin can create a job from the enquiry.
- [ ] Super Admin can create and activate/deactivate engineers.
- [ ] Super Admin can assign a job to an onsite/offsite engineer.
- [ ] Engineer receives the assignment in the mobile app.
- [ ] Engineer can accept or reject the job.
- [ ] Engineer can update the correct onsite/offsite statuses.
- [ ] Super Admin can see job status and update time.
- [ ] Super Admin can see onsite engineer location while travel tracking is active.
- [ ] GPS tracking stops at the defined stop condition.
- [ ] Offsite engineer is not continuously GPS tracked.
- [ ] Engineer can add work notes and photos.
- [ ] Engineer can submit job completion.
- [ ] Super Admin can review and close the job.
- [ ] Engineer cannot view another engineer's unassigned job.
- [ ] Disabled engineer cannot log in.
- [ ] Job assignment/status history is preserved.

---

# 16. Business Assumptions to Confirm

Use these defaults for the initial prototype, but keep them configurable:

1. One shop / one Super Admin.
2. Customers submit enquiries through the website.
3. Super Admin confirms the booking and assigns the engineer.
4. Onsite means engineer visits the customer's address.
5. Offsite means device is serviced at the shop/workshop.
6. Engineers use the mobile app; Super Admin uses the web panel.
7. GPS is needed only for active onsite travel.
8. Customer does not need an account in Phase 1.
9. No online payment, inventory or call recording in Phase 1.

---

# 17. Claude Code Master Prompt

Save this document in the project root as `SRS_SIMPLE_SERVICE_CENTER.md`.

Copy this prompt into Claude Code:

---

You are a senior software architect and full-stack developer. Build the simple Service Center Management System specified in `SRS_SIMPLE_SERVICE_CENTER.md`.

## First: inspect, do not code

1. Inspect the complete existing repository and report:
   - Framework and versions
   - Folder structure
   - Existing database/schema
   - Authentication and user roles
   - Existing layouts, components and coding conventions
   - Existing API structure
   - Current working features and integrations
2. Do not modify files during this audit.
3. Compare the existing project with this SRS and list what can be reused.
4. Suggest the simplest architecture that satisfies this SRS.
5. Prepare the database tables/relationships and a screen-by-screen implementation plan.
6. Clearly identify any missing business decisions or provider credentials.

Wait for approval of the audit and plan before making code changes.

## Development rules

- Keep the system simple. Do not add CRM, ERP, inventory, payroll, accounting or customer mobile-app features not requested in this SRS.
- Reuse the existing framework, layout and working code wherever possible.
- Do not delete or rewrite working code without explaining the reason and getting approval.
- Use database migrations for schema changes.
- Keep controllers thin and put business logic in service classes where useful.
- Validate all inputs on the server.
- Use transactions when creating a job from an enquiry or assigning an engineer.
- Enforce permissions on every backend/API endpoint.
- An engineer can access only jobs assigned to that engineer.
- Store assignment and status history; do not overwrite history.
- Store passwords securely; never hard-code secrets or credentials.
- Store uploaded files privately and validate file type and size.
- Use UTC for database timestamps and Asia/Kolkata for display.
- Add pagination, search and filters to admin lists.
- Show loading, empty, validation and error states in the UI.
- Keep the admin web panel responsive.
- Do not start GPS tracking until an active onsite engineer starts travel.
- Stop GPS tracking at the configured stop condition.
- Do not continuously track offsite engineers or employees outside active jobs.
- If GPS permission is unavailable, allow the engineer to continue job updates.
- Do not implement covert recording or claim that normal personal WhatsApp calls can be recorded.
- Do not invent API credentials, provider endpoints or integration behaviour.
- Test important permission boundaries and job status transitions.

## Build in this order

**Step 1:** Project audit and implementation plan only. No code changes.

**Step 2:** After approval, implement database migrations, login and two roles: Super Admin and Engineer.

**Step 3:** Build service categories, public website enquiry form and Super Admin enquiry list.

**Step 4:** Build engineer management, job creation, assignment/reassignment and job history.

**Step 5:** Build engineer mobile app login, assigned jobs, job detail, accept/reject, status updates, notes and photo upload.

**Step 6:** Build Super Admin job monitoring screen and basic reports.

**Step 7:** Add onsite GPS tracking, admin map, last-updated indicator and tracking stop rules. Test on real Android devices.

**Step 8:** Test the complete workflow from website enquiry to job completion. Fix bugs before adding optional integrations.

## At the end of every step, report

1. What is completed
2. Files created/changed
3. Database migrations and commands
4. How to test the feature
5. Test results
6. Known issues
7. Next step

Begin with **Step 1: Project Audit**. Do not modify any code until the audit and implementation plan are approved.

---

# 18. Definition of Done

The simple system is ready when a customer can submit an enquiry on the website, the Super Admin can see it and assign a job to an onsite/offsite engineer, the engineer can update the job from the mobile app, and the Super Admin can monitor the progress and active onsite travel location from the web panel.

**End of document**
