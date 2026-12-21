# EventRia — Campus Event Management System

A web-based campus event management system for Universiti Malaysia Sabah.
Students and staff can create and join campus events, while admins approve
events, manage users, and generate reports.

Built with **PHP** and **MySQL**, styled with **Bootstrap 5**, and designed
to run locally on **XAMPP**.

---

## Features

- **Role-based access:** public, student, staff and admin, each with its own menu and permissions.
- **Events:** create, edit, delete and browse events with posters, categories, dates and venues.
- **Registration:** students and staff register for events; organisers approve or reject participants.
- **Capacity and deadlines:** registration closes on the event's close date; when an event is full, new registrations join a waiting list and move up automatically when a seat is freed.
- **Feedback:** attendees marked present rate events once and leave comments; only the organiser and admins can read them.
- **Notifications:** in-app alerts for registrations, approvals and reminders.
- **Admin tools:** approve/highlight/archive events, manage users, view statistics and export PDF reports.

---

## Tech stack

| Layer     | Technology                     |
|-----------|--------------------------------|
| Front end | HTML, Bootstrap 5, custom CSS  |
| Back end  | PHP (MySQLi)                   |
| Database  | MySQL / MariaDB                |
| Server    | Apache (via XAMPP)             |

---

## Getting started (local setup)

### 1. Prerequisites
Install [XAMPP](https://www.apachefriends.org/) (which includes Apache, PHP and MySQL).

### 2. Get the code
Clone this repository into your XAMPP `htdocs` folder:

```bash
cd C:\xampp\htdocs
git clone https://github.com/ashaibrahim/EventManagementSystem.git cems_BI23110282
```

### 3. Start the servers
Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.

### 4. Create and import the database
1. Open <http://localhost/phpmyadmin>.
2. Click **New** and create a database named `cems_BI23110282`.
3. Select it, open the **Import** tab, choose `cems_bi23110282.sql` from the project folder, and click **Import**.
4. Run the database migrations, in this order. Open the **SQL** tab, paste the
   contents of each file from `database/migrations/`, and click **Go**:
   1. `CR-01_notifications_v1_to_v2.sql`
   2. `CR-02_registrations_waitlist_v1_to_v2.sql`
   3. `CR-03_events_rejected_status_v1_to_v2.sql`

   Back up the database first (**Export → Go**). The app needs these changes:
   without them, saving notifications, registrations and rejected events will fail.

### 5. Check the database settings
Open `config/db.php` and make sure it matches your MySQL setup. The default
XAMPP settings are:

```php
$host     = "localhost";
$user     = "root";
$password = "";              // blank on a default XAMPP install
$dbname   = "cems_BI23110282";
```

If you set a MySQL password on your own machine, change `$password` locally
(but do not commit your real password to the repository).

### 6. Open the app
Visit <http://localhost/cems_BI23110282/>.

---

## User accounts

The imported database already contains sample accounts (admin, staff, student
and public). Passwords are stored as secure hashes, so if you don't know a
password you can reset one through phpMyAdmin.

To set a new admin password:

1. Generate a hash:
   ```bash
   C:\xampp\php\php.exe -r "echo password_hash('your_new_password', PASSWORD_DEFAULT);"
   ```
2. In phpMyAdmin, run this on the `cems_BI23110282` database (paste your hash):
   ```sql
   UPDATE users SET password = 'PASTE_HASH_HERE' WHERE email = 'admin@cems.com';
   ```
3. Log in with `admin@cems.com` and your new password. Admins are redirected to the Admin Dashboard.

---

## Project structure

```
cems_BI23110282/
├── admin/          Admin dashboard, user & event management, reports, statistics
├── assets/css/     Stylesheet (theme)
├── auth/           Login, register, logout
├── config/         Database connection, session handling & CSRF protection
├── cron/           Scheduled event-reminder script
├── dashboard/      User dashboard & registered events
├── database/
│   └── migrations/ Schema changes v1 → v2 (run after importing the .sql file)
├── event/          Create, edit, view, register, feedback, participants
├── images/         Logo and static images
├── includes/       Shared helpers: notifications, seat counting, uploads, feedback rules
├── notification/   Notification handling
├── partials/       Shared navbar
├── uploads/        Uploaded event posters
├── user/           User profile
├── cems_bi23110282.sql   Database export (import this)
└── index.php       Public landing page
```

> **Note:** the `uploads/` folder must be writable so event posters can be saved.

---

## Versions

| Tag    | Description |
|--------|-------------|
| `v1.0` | Legacy baseline, as originally built |
| `v2.0` | Evolved baseline: reusable notification service (CR-01), registration close date, capacity and waiting list (CR-02), and security hardening (CR-03) |

---

## Course information

Developed for **KK34703 Web Engineering** and evolved for
**KK45103 Software Evolution Management**,
Faculty of Computing and Informatics, Universiti Malaysia Sabah.
