# CampusPulse (PHP + MySQL)

CampusPulse is a database-driven campus event website for the CSE 3120 Web Programming open-ended lab. This is the **XAMPP version** of the project, rewritten in PHP and MySQL.

It keeps the functionality from the brief and sketch:

- Browse, search, and filter upcoming events
- Event detail pages
- Register with name, email, phone, and event reference
- Unique ticket codes
- Ticket lookup by email
- Cancel registrations
- Admin login
- Event CRUD with cover-image upload
- Attendee lists and CSV export
- Admin account management
- Responsive design using the supplied palette

## Location

It is installed in the running XAMPP document root:

```text
C:\Users\user\Documents\new xamp\htdocs\campus-events
```

Open:

```text
http://localhost/campus-events/
```

If you move the folder, keep it inside the `htdocs` folder of the XAMPP installation Apache is using.

## First-time setup

1. Open the XAMPP Control Panel.
2. Start **Apache** and **MySQL**.
3. Open `http://localhost/campus-events/setup.php` once.

`setup.php` creates the `campus_events` database, the tables, five demo events, sample attendees, and the demo admin account.

You can also run it from a terminal:

```powershell
cd "C:\Users\user\Documents\new xamp\htdocs\campus-events"
php setup.php
```

### Demo admin login

- Name: `admin`
- Password: `Campus@123`
- Role: super admin

### Admin access approval

New organizers can request access at:

```text
http://localhost/campus-events/admin/signup.php
```

A request is stored as **pending** and cannot sign in yet. A signed-in **super admin** reviews it under **Admin users** and can approve or reject it. Approved accounts receive normal admin access; only super admins can manage admin accounts. The seeded `admin` account is the initial super admin.

Change the demo account before using the project outside the lab.

## Database configuration

Defaults for XAMPP are in `includes/config.php`:

```php
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=campus_events
DB_USER=root
DB_PASS=
```

If your MySQL root account has a password, edit `DB_PASS` there or set environment variables.

## Project structure

```text
campus-events/
├── index.php
├── event.php
├── register.php
├── ticket.php
├── cancel.php
├── my-registrations.php
├── setup.php
├── database.sql
├── robots.txt
├── includes/
│   ├── config.php
│   ├── functions.php
│   ├── header.php
│   ├── footer.php
│   ├── admin_header.php
│   └── admin_footer.php
├── admin/
│   ├── login.php
│   ├── signup.php
│   ├── logout.php
│   ├── index.php
│   ├── event-form.php
│   ├── event-delete.php
│   ├── event-registrations.php
│   ├── export.php
│   ├── registrations.php
│   ├── users.php
│   ├── user-create.php
│   ├── user-review.php
│   └── user-delete.php
├── assets/
│   ├── css/styles.css
│   ├── js/main.js
│   ├── images/
│   └── uploads/
├── README.md
└── REPORT.md
```

## Database design

Three InnoDB tables:

- `admins` — organizer accounts with password hashes
- `events` — event details, date/time, capacity, cover image
- `registrations` — attendee contact details, ticket code, status, timestamps

The registration table has a foreign key with `ON DELETE CASCADE` and a generated `active_email` column with a unique index. That prevents one email from holding two active seats at the same event while still allowing re-registration after cancellation.

## Security notes

- PDO prepared statements everywhere
- `password_hash()` / `password_verify()`
- Session-based admin authentication
- Per-session CSRF tokens on all POST forms
- Output escaped with `htmlspecialchars()`
- Uploads restricted by MIME type, extension mapping, and 4 MB size limit
- Server-side validation for event fields, capacity, name, email, phone, and consent
- Admin routes protected by `require_admin()`
- Admin-account management protected by `require_super_admin()`
- New admin requests remain pending until approved

## Checks

PHP syntax check:

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
```

The XAMPP version was exercised through Apache in a Chromium browser: public browsing, registration, ticket cancellation, admin login, event creation with image upload, attendee pages, admin users, CSV export, and mobile-width layout. Lighthouse reported 100 for accessibility, best practices, and SEO on the home page.
