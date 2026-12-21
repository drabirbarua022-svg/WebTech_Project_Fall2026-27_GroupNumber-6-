# DonorConnect: Administrator module (backend + frontend)

These files follow the group folder structure. Copy them into the group project
(same folder names), so they sit next to the Donor, Requester and Coordinator files.

```
Controller/AdminController.php    all admin AJAX actions (validation + calls AdminModel)
Controller/AuthController.php     login, logout, session, cookie, CSRF token
Models/database.php               PDO connection
Models/AdminModel.php             all admin SQL (prepared statements)
View/Admin/*.php                  5 admin pages
View/Design/AdminStyle.css, Style.css
JS/Admin/*.js                     AJAX + browser validation
JS/Common.js
Database/donorconnect.sql         tables + sample data (extra folder)
```

## How to run
1. Put the project folder in `C:/xampp/htdocs/`, start Apache and MySQL.
2. phpMyAdmin > Import > `Database/donorconnect.sql` (delete an older `donorconnect` database first).
3. Open `http://localhost/DonorConnect/View/Admin/AdminLogin.php`
4. Login: `ADM-1001` / `Admin123`  (other sample users: password `Demo1234`)

Database user and password: `Models/database.php`.

## Notes for the group
- `AuthController` is shared. Add donorLogin / requesterLogin / coordinatorLogin methods in it.
- All roles use one `users` table (column `role`). Requests go in `blood_requests`, feedback in `feedback`.
- The home page link to admin: `View/Admin/AdminLogin.php`.
