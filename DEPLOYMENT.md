# Deploying StudyCircle to free hosting (InfinityFree example)

Owner: Member 7 (UI/UX and Hosting). The same steps work on most PHP + MySQL hosts.

## 1. Before you upload
- All branches are merged into `main` and the site works on XAMPP.
- Open **Admin > Settings** locally and fix every red "Problem" row.

## 2. Create the hosting account and database
1. Create a free account and a hosting account (you get a domain such as `yourname.infinityfreeapp.com`).
2. In the control panel open **MySQL Databases** and create a database. Write down:
   - MySQL host name (for example `sql123.infinityfree.com`)
   - database name (for example `if0_12345678_studycircle`)
   - database user and password
3. You cannot run `CREATE DATABASE` on free hosting, so use the files marked "hosting" below.

## 3. Upload the files
1. Open **File Manager** (or use FTP with FileZilla) and go to the `htdocs` folder.
2. Upload everything inside the `studycircle` project folder (the files `index.php`, `auth`, `admin`, `student`, ... must be directly inside `htdocs`).
3. Make sure the `uploads` folder exists. Set its permission to 755 (try 775 or 777 only if uploads fail).
4. Do not upload the `.git` folder.

## 4. Configure the database connection
Edit `config/db.php` on the server:

```php
define('BASE_URL', '');                         // site root on hosting -> empty
$DB_HOST = 'sql123.infinityfree.com';           // from step 2
$DB_NAME = 'if0_12345678_studycircle';
$DB_USER = 'if0_12345678';
$DB_PASS = 'your-database-password';
```

## 5. Import the database
1. Open **phpMyAdmin** from the control panel and select your database in the left list.
2. Import `database/hosting_01_users.sql`, then `database/02_core_tables.sql`.

## 6. Create the first admin
1. Open your live site, go to **Register** and create your account.
2. In phpMyAdmin run (use your own student ID):

```sql
UPDATE users SET role = 'admin' WHERE student_id = 'YOUR_STUDENT_ID';
```

## 7. Test the live site
- Log in as admin: open **Settings** and check every row is green (HTTPS "Check" is acceptable on free hosting without SSL).
- Upload a note as a student, approve it as admin, download it, rate it, comment on it.
- Walk through `TESTING.md`.

## Common problems
| Problem | Fix |
|---|---|
| Blank page or "Database connection failed" | Wrong host / name / user / password in `config/db.php`. |
| 500 Internal Server Error | Delete the `Options -Indexes` line in the root `.htaccess`. |
| Pages load but CSS and images are missing | `BASE_URL` is wrong. On hosting root it must be `''` (empty). |
| Upload fails | `uploads` folder permission, or `upload_max_filesize` is smaller than your file. |
| "Table doesn't exist" | `02_core_tables.sql` was not imported into the same database. |
| Free host shows an ad / security check page | Normal for free hosting. Open the site once in the browser before testing. |

## Put the links in the report
GitHub repository link, live site link, demo video link (YouTube unlisted).
