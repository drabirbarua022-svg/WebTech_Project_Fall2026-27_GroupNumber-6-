# DonorConnect 🩸

**Blood Donation Coordination and Donor Management System**

DonorConnect is a web-based project developed for the Web Technologies course at American International University-Bangladesh (AIUB), Fall 2026–2027.

The project provides a user-friendly interface for connecting blood donors, blood requesters, donation coordinators, and administrators.

## Features

### Blood Donor
- Donor registration and login
- View donor profile
- Manage donation availability
- View donation appointments

### Blood Requester
- Requester registration and login
- Submit blood requests
- Track request status
- Provide feedback

### Donation Coordinator
- Coordinator login and dashboard
- Search for available donors
- Review blood requests
- Schedule donation appointments

### Administrator
- Administrator login and dashboard
- Manage users
- Manage coordinators
- View reports

## Technologies Used

- HTML5
- CSS3
- JavaScript
- PHP (Requester backend)
- MySQL (Requester database)
- Git and GitHub
- Visual Studio Code

## Project Structure

```text
DonorConnect/
├── index.html
├── Controller/
│   └── Requester/
│       ├── RegistrationController.php
│       ├── LoginController.php
│       ├── LogoutController.php
│       ├── RequesterRequestController.php
│       ├── RequesterStatusController.php
│       └── RequesterFeedbackController.php
├── Model/
│   └── Requester/
│       └── db.php
├── View/
│   └── Requester/
│       ├── Pages/Requester/
│       ├── Design/
│       ├── JS/Requester/
│       └── Images/
├── Database/
│   └── donorconnect.sql
└── README.md
```

The main application follows the faculty's MVC folder pattern: `Controller`, `Model`, and `View`. The `View` folder contains the pages and their presentation assets. `Database` contains the SQL setup file.

## How to Run

1. Clone the repository.
2. Open the project folder in Visual Studio Code.
3. Install the Live Server extension if necessary.
4. Start Apache and MySQL from XAMPP.
5. Import `Database/donorconnect.sql` using phpMyAdmin.
6. Place the project folder inside the XAMPP `htdocs` directory.
7. Open `http://localhost/DonorConnect/index.html`.
8. Select the Requester role. Requester pages use PHP, MySQL, sessions and cookies.

The Requester section requires PHP and MySQL. Other group sections remain in their existing frontend implementation. The database connection settings are in `Model/Requester/db.php` (default XAMPP settings: user `root`, blank password).

## Project Status

The Requester section includes PHP registration/login, MySQL persistence, password hashing, PHP sessions, a remember-me cookie, blood request submission/status tracking/cancellation, and feedback storage. The other group sections retain their existing frontend/demo workflows.

## Academic Information

**Course:** Web Technologies  
**Institution:** American International University-Bangladesh (AIUB)  
**Semester:** Fall 2026–2027  
**Group:** 6

## Contributors

Developed collaboratively by Group 6.

## Purpose

DonorConnect aims to demonstrate how web technologies can support blood donation coordination through organized, accessible, and role-based interfaces.
