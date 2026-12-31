# CampusGig

A skill-barter enabled micro-task board for campus students. Built with PHP, MySQL and Bootstrap for MIT4301 Independent Study (UCSC).

A student posts a task with a short completion checklist and pays with cash or a skill. Other students apply, the poster picks one person, the person submits the work, and the poster checks it against the checklist before marking it completed. Both people can then rate each other. If they disagree, either one can report a problem and the admin decides.

## What you need
- XAMPP (Apache, PHP 8 and MySQL/MariaDB)
- Internet access, because Bootstrap is loaded from a CDN

## How to set it up
1. Copy the `campusgig` folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL in the XAMPP control panel.
3. Open phpMyAdmin (http://localhost/phpmyadmin) and import `sql/schema.sql`. This creates the `campusgig` database and its 7 tables.
4. Optional: import `sql/sample_data.sql` to get some test users and tasks.
5. Open http://localhost/campusgig/ in the browser and register a user.
6. To make an admin, run this in phpMyAdmin: `UPDATE users SET role = 'Admin' WHERE email = 'your@email';`

The database connection is in `includes/init.php` (user `root`, no password, which is the XAMPP default).

## Folders
- root: one PHP file for each screen (browse.php, verify.php, reports.php and so on)
- `includes/`: init.php (session, database, helper functions), header, footer and the task form
- `css/`, `js/`: styles and the browser-side validation
- `sql/`: schema.sql and sample data

## Roles
- Student: post, browse, apply, submit work, check work, rate
- Admin: everything a Student can do, plus manage categories, decide disputes and see the reports for the whole system

## Known limits
No automatic tests, no file upload, no email sending and no CSRF tokens.
