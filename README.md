# Racehp Service Center

Simple service center system built from `SRS_SIMPLE_SERVICE_CENTER.md` (Phase 1).

- **Customer website** – services and a short enquiry form (no login).
- **Super Admin web panel** – enquiries, jobs, engineers, assignment, review, reports.
- **Engineer screens** – mobile-friendly pages to accept jobs and update work.
- **REST API** `/api/v1` – ready for the Flutter engineer app (Phase 2).

Built with PHP 8.2, Yii2, MySQL/MariaDB and Bootstrap 5.

## Open the system (XAMPP)

Start Apache and MySQL in XAMPP, then open:

| Who | Link | Login |
|---|---|---|
| Customer | http://localhost/Racehp/ | no login |
| Super Admin | http://localhost/Racehp/login | `admin` / `admin123` |
| Engineer | http://localhost/Racehp/login | created by the Super Admin (username or mobile) |

Change the admin password before real use.

## Workflow

```text
Customer: fills enquiry form -> gets enquiry number
Admin:    sees New enquiry -> calls customer -> Create Job -> Assign Engineer
Engineer: Accept -> (Onsite)  On The Way -> Reached Customer -> Work Started
                    (Offsite) Device Received -> Diagnosis Started -> Work In Progress
          -> Complete Job (work done, parts, photos)
Admin:    reviews -> Close Job   (or Reopen for a revisit)
```

## First-time setup on another computer

```bash
composer install
# create a database named racehp_service, then set the login in config/db.php
php yii migrate
```

Apache must have `mod_rewrite` on and `AllowOverride All` (XAMPP default).

## Where things are

| Folder | What |
|---|---|
| `migrations/` | database tables and starting data |
| `models/` | tables, forms and the status flow (`Status.php`) |
| `services/JobService.php` | all workflow rules (assign, accept, status, complete, close) |
| `controllers/` | website and login; `admin/`, `engineer/`, `api/v1/` |
| `views/` | screens |
| `uploads/` | photos (private, served only through a permission check) |
| `config/params.php` | shop name, phone, upload limits |

## Engineer API (for the mobile app)

Send `Authorization: Bearer <token>` (token comes from login).

```text
POST /api/v1/engineer/login                {username, password}
GET  /api/v1/engineer/my-jobs
GET  /api/v1/engineer/jobs/{id}
POST /api/v1/engineer/jobs/{id}/accept
POST /api/v1/engineer/jobs/{id}/reject     {reason}
POST /api/v1/engineer/jobs/{id}/status     {status, note}
POST /api/v1/engineer/jobs/{id}/work-log   {note}
POST /api/v1/engineer/jobs/{id}/attachments  (photos[])
POST /api/v1/engineer/jobs/{id}/complete   {work_performed, resolved, ...}
GET  /api/v1/public/services
POST /api/v1/public/enquiries
```

## Engineer Android app (`engineer_app/`)

Flutter app for engineers: login, My Jobs, accept / reject, status buttons, notes,
photos, completion form, Call / WhatsApp / Map, and new-job alerts.

The build tools are in `C:\mobile-sdk` (Flutter, JDK 21, Android SDK). To build the APK:

```bash
export JAVA_HOME="C:/mobile-sdk/jdk21" ANDROID_HOME="C:/mobile-sdk/android"
export PATH="/c/mobile-sdk/jdk21/bin:/c/mobile-sdk/flutter/bin:$PATH"
cd engineer_app
flutter build apk --release --dart-define=SERVER_URL=http://YOUR-SERVER/Racehp
# result: engineer_app/build/app/outputs/flutter-apk/app-release.apk
```

`SERVER_URL` is the address filled in on the login screen the first time. The engineer
can change it there ("Change server address").

- The phone must be able to open the server address. With XAMPP on a PC this means the
  same Wi-Fi and the PC's IP (for example `http://192.168.1.29/Racehp`); for use outside
  the shop the system must be on a hosting server.
- New-job alerts are checked every 20 seconds while the app is open or in the background.
  They do not come after the app is closed; that needs Firebase push.

## Not built yet

- Live GPS tracking and the admin map
- Push notifications when the app is closed (Firebase)
- Admin REST API (the admin uses the web panel)
