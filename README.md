# NSBM StudyCircle
* Student Community for Notes and Study Sharing
* Module: Web and Mobile Application Development
* Batch 26.1 IFSL

## Tech Stack
* HTML
* CSS
* JavaScript
* Bootstrap
* PHP
* MySQL

## How to Run NSBM StudyCircle Locally

1. Install XAMPP.
2. Start Apache and MySQL.
3. Download the project from GitHub (Code → Download ZIP).
4. Extract the ZIP file.
5. Copy the `studycircle` folder into `C:\xampp\htdocs\`.
6. Open `http://localhost/phpmyadmin`.
7. Import `database/01_users.sql`.
8. Open http://localhost/studycircle

Now you can register and log in to the NSBM StudyCircle website locally.

## Team
   |Student ID|      Member       |    Role     |       Module         |
   |----------|-------------------|-------------|----------------------|
 1.|  42163   | D.T.N Mathasinghe | Developer   | Auth and Users       |
 2.|  42092   | W.H.M.D.Silva     | Developer   | Notes                |
 3.|  42102   | E.H.H.D.Silva     | Developer   | Notes                |
 4.|  42110   |  K.P.S.Sulochana  | Developer   | Forum                |
 5.|  41504   | W.G.S.G.Sandesh   | Developer   | Ratings and Comments |
 6.|          |      (Name)       | Developer   | Admin and Reports    |
 7.|          |      (Name)       | Developer   | UI/UX and Hosting    |


## Folder structure

```
studycircle/
├── index.php                 Home page (public)
├── auth/                     login.php, register.php, logout.php        (Team Leader)
├── student/                  Student pages (need login)
│   ├── dashboard.php         Student dashboard
│   ├── profile.php           Edit profile / change password            (Team Leader)
│   ├── materials.php         Browse + download notes                   (Member 3)
│   ├── uploads.php           My uploads + upload form                  (Member 2)
│   ├── forum.php             Questions and answers                     (Member 4)
│   ├── groups.php            Study groups                              (Team Leader)
│   └── sessions.php          Study sessions                            (Team Leader)
├── admin/                    Admin pages (need admin role)
│   ├── index.php             Dashboard with real numbers               (Member 6)
│   ├── users.php             Manage users                              (Team Leader)
│   ├── subjects.php          Manage subjects                           (Member 2)
│   ├── materials.php         Approve / reject notes                    (Member 3)
│   ├── comments.php          Moderate comments + ratings               (Member 5)
│   ├── forum.php             Moderate forum                            (Member 4)
│   ├── groups.php            Manage groups                             (Team Leader)
│   ├── sessions.php          Manage sessions                           (Team Leader)
│   ├── reports.php           Reports + CSV / print                     (Member 6)
│   └── settings.php          Optional settings                         (Member 7)
├── includes/                 Shared code. Do not edit without telling the Team Leader
│   ├── auth.php              require_login(), require_admin(), h(), csrf_field(), csrf_check()
│   ├── layout.php            page_start() / page_end() + sidebar menus
│   └── icons.php             icon('name') SVG icons for public pages
├── config/
│   ├── db.sample.php         Copy to db.php and set your DB details (db.php is NOT committed)
│   └── db.php                Local only
├── database/
│   ├── 01_users.sql          Creates database + users table
│   └── 02_core_tables.sql    All other tables (subjects, materials, ratings, forum, groups, sessions)
├── uploads/                  Uploaded notes (not committed). Open files only through a download.php
└── assets/
    ├── css/  site.css (public pages)   app.css (logged-in pages)
    ├── js/   app.js
    └── img/  logo and photos
```

Files marked with a member name already exist as **placeholders**, so the menu links never give a 404.
Open your placeholder, read the `TODO` comment at the top, and replace the page with your module.
If you need extra pages (for example `student/material_view.php`), create them next to your main page.

## Setup (XAMPP)

1. Copy the `studycircle` folder to `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in XAMPP.
3. phpMyAdmin: import `database/01_users.sql`, then select the `studycircle` database and import `database/02_core_tables.sql`.
4. Copy `config/db.sample.php` to `config/db.php` (if it is missing) and check the values.
5. Open [`http://localhost/studycircle/`.](http://nsbm-studycircle.infinityfreeapp.com/)

To make yourself an admin after registering:

```sql
UPDATE users SET role = 'admin' WHERE student_id = 'YOUR_STUDENT_ID';
```

## Git workflow

- `main` is always working. Nobody pushes directly to `main`.
- Create your own branch for your module: `git checkout -b notes-upload`.
- Commit small and often with clear messages (the lecturer reads the commit history).
- When a feature works, push your branch and ask the Team Leader to merge.
- Pull `main` regularly: `git pull origin main`.

## Coding rules

- PDO prepared statements for every query (never put user input into SQL text).
- Escape output with `h()`; put `csrf_field()` in every form and call `csrf_check()` on every POST.
- Validate on the server. Show errors with the existing `.err` / `.ok` classes.
- Use `page_start()` / `page_end()` from `includes/layout.php` so every page looks the same.
- Database changes: add a new numbered SQL file in `database/` and tell the table owner.
- Uploads: allow only safe file types, rename files to a unique name, store them in `uploads/`.
