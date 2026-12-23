# DonorConnect

Blood donation coordination and donor management system, made by Group 6 for the Web Technologies course (CSC3215) at American International University-Bangladesh (AIUB), Fall 2026-27.

DonorConnect has four roles. Donors register and share when they can donate, requesters ask for blood, coordinators match requests with donors and set up appointments, and the administrator manages the accounts and checks the reports. All four roles use one MySQL database, so a request made by a requester shows up for the coordinator, and an appointment the coordinator schedules shows up on the donor's page.

## Features

### Blood donor
- Register with PHP validation, and the username and email are checked with AJAX while typing
- Log in with a session and an optional "remember me" cookie
- View and edit the profile, including the donation history
- Set availability (date, time and place)
- See appointments from coordinators and accept or decline them with AJAX

### Blood requester
- Register and log in with email or phone number
- Submit a blood request
- Track the status of each request and cancel a pending one
- Give feedback after a request is done

### Donation coordinator
- Register and log in (centre and a simple maths check on the login page)
- Dashboard with donor and request counts
- Search donors by name, blood group, city and availability
- Review blood requests and add remarks
- Schedule a donation appointment for a matching donor, or cancel it

### Administrator
- Log in and see the dashboard numbers
- Search all users and suspend or activate any account
- Manage coordinator accounts
- Reports on request status and requester feedback

A suspended account can't log in on any role's login page.

## Technologies used

- HTML, CSS and JavaScript
- PHP (MVC structure, sessions, cookies)
- MySQL (MariaDB in XAMPP)
- AJAX with XMLHttpRequest
- Git and GitHub, Visual Studio Code

## Project structure

```text
WebTech_Project_Fall2026-27_GroupNumber-6-/
├── index.html                 Homepage, choose a role
├── Controller/
│   ├── Admin/                 Admin controllers
│   ├── Coordinator/           Coordinator controllers
│   ├── Donor/                 Donor controllers
│   ├── Requester/             Requester controllers
│   ├── AuthCheck.php          Session and role check
│   └── Logout.php
├── Model/
│   ├── Admin/AdminModel.php
│   ├── Coordinator/database.php
│   ├── Donor/DonorModel.php
│   ├── Requester/db.php
│   ├── db.php                 Donor database connection
│   └── DbConfig.sample.php    Copy this to DbConfig.php
├── View/
│   ├── Admin/
│   ├── Coordinator/
│   ├── Donor/
│   └── Requester/
├── Design/                    CSS files
├── JS/                        JavaScript and AJAX files
├── Images/
└── Database/donorconnect.sql  Tables and demo data
```

The project follows the MVC pattern from the course. A page in `View` first loads its controller. The controller checks the session and the form data, the model runs the SQL with prepared statements, and the view prints the result as HTML.

## Database design

The ER diagram shows all 9 tables, their keys and how they are linked.

![DonorConnect ER diagram](Database/DonorConnect_ER_Diagram.png)

## How to run

1. Install XAMPP and start Apache and MySQL.
2. Put the project folder inside `C:\xampp\htdocs`.
3. Open phpMyAdmin, create a database named `donorconnect` (collation `utf8mb4_general_ci`), then import `Database/donorconnect.sql` into it.
4. Copy `Model/DbConfig.sample.php` and rename the copy to `Model/DbConfig.php`. The default values work with a normal XAMPP install (user `root`, empty password, port 3306). If your MySQL uses another port, change `$DB_PORT`.
5. Open `http://localhost/WebTech_Project_Fall2026-27_GroupNumber-6-/` in the browser. If Apache runs on another port (for example 8081), use `http://localhost:8081/WebTech_Project_Fall2026-27_GroupNumber-6-/`.

`DbConfig.php` is in `.gitignore`, so each computer keeps its own database settings and they are not uploaded to GitHub.

## Demo accounts

All accounts in the demo data are made up.

| Role | Login | Password |
|---|---|---|
| Administrator | ADM-1001 | Admin123 |
| Coordinator | CO-2001 or CO-2002 | Demo@1234 |
| Donor | tasnim_01 | donor1234 |
| Donor | amina_d, rafi_d, sami_d, mira_d | Demo1234 |
| Requester | karim@example.com | request1234 |
| Requester | sadia_req (phone 01700000006) | Demo1234 |

CO-2003, nadia_d and family_req are suspended on purpose, to show that a suspended account can't log in.

## Security

- Passwords are stored with `password_hash()` and checked with `password_verify()`
- All SQL uses prepared statements
- Output is printed with `htmlspecialchars()`
- Every protected page checks the session and the role
- The admin forms use a CSRF token
- The remember cookie stores only the username, never the password

## Group 6

| Module | Member |
|---|---|
| Blood donor | Tasnim Mahmud Jeba (TasnimJeba04) |
| Blood requester | Drabir Barua (drabirbarua022-svg) |
| Donation coordinator | Mohammad Ziad (Ziad-specs) |
| Administrator | Ismam Nawar Orpa (ismam766) |

Course: Web Technologies (CSC3215), AIUB, Fall 2026-27
