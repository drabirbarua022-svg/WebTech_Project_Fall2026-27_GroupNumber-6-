<?php
// AuthCheck.php
// The guard for every protected page, like auth.php in Lab 07.
// Shared by all four roles: each protected controller requires this file
// and then calls requireRole() with its own role and login page.

session_start();

// "Today" must be the Bangladesh date on every page that includes this file
date_default_timezone_set("Asia/Dhaka");

// Sends the visitor to the login page unless they are logged in with the right role
function requireRole($Role, $LoginPage)
{
    // Not logged in at all
    if (!isset($_SESSION["user_id"])) {
        header("Location: " . $LoginPage);
        exit();
    }

    // Logged in, but as another role (for example a Coordinator opening a Donor page)
    if ($_SESSION["role"] != $Role) {
        header("Location: " . $LoginPage);
        exit();
    }
}
?>