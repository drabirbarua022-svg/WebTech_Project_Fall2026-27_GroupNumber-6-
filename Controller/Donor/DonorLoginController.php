<?php
// DonorLoginController.php
// Controller for View/Donor/DonorLogin.php
// It checks the login form, compares the password with the stored hash,
// starts the session and handles the Remember Username cookie.
// Stage 4: the account is read from the MySQL users and donors tables.

session_start();

require_once __DIR__ . "/../../Model/Donor/DonorModel.php";


// ===== Already logged in as a donor: go straight to the profile =====

if (isset($_SESSION["user_id"]) && $_SESSION["role"] == "Donor") {
    header("Location: DonorProfile.php");
    exit();
}


// ===== Validation functions =====
// Each function returns "" when the value is fine, or an error message.

function validateLoginUsername($Username)
{
    if ($Username == "") {
        return "Username is required.";
    }
    // The same rule as registration: 4 to 20 letters, numbers or underscores
    if (!preg_match("/^[a-zA-Z0-9_]{4,20}$/", $Username)) {
        return "Username must be 4 to 20 characters (letters, numbers, underscore).";
    }
    return "";
}

function validateLoginPassword($Password)
{
    if ($Password == "") {
        return "Password is required.";
    }
    // Registration never accepts a shorter password, so a shorter one cannot be correct
    if (strlen($Password) < 8) {
        return "Password must contain at least 8 characters.";
    }
    return "";
}


// ===== Starting values =====

// The Remember Username cookie fills in the username box on the next visit.
// A cookie can be edited by the user, so it is only used as a suggestion, never as proof of login.
$Username = $_COOKIE["remember_user"] ?? "";
$Remember = isset($_COOKIE["remember_user"]);
$Password = "";

$UsernameError = "";
$PasswordError = "";
$LoginError = "";

// After a successful registration, DonorRegister.php sends the visitor here with ?registered=1
$RegisteredMessage = "";
if (isset($_GET["registered"])) {
    $RegisteredMessage = "Registration successful. Please log in.";
}


// ===== When the form is submitted =====

if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {

    // 1. Read the fields. The password is not trimmed: a space can be part of it.
    $Username = trim($_POST["Username"] ?? "");
    $Password = $_POST["Password"] ?? "";
    $Remember = isset($_POST["Remember"]);

    // 2. Check the format of both fields
    $UsernameError = validateLoginUsername($Username);
    $PasswordError = validateLoginPassword($Password);

    // 3. Only a correctly written username and password are compared with the accounts
    if ($UsernameError == "" && $PasswordError == "") {

        $Model = new DonorModel();
        $Account = $Model->findDonorByUsername($Username);

        // The account must exist, the password must match its hash,
        // the role must be Donor and the account must not be blocked by the Admin
        if ($Account != null && password_verify($Password, $Account["password"])
            && $Account["role"] == "Donor" && $Account["is_active"] == 1) {

            // A fresh session ID after login (protects against session fixation)
            session_regenerate_id(true);

            // What the session remembers about the logged-in donor
            $_SESSION["user_id"] = $Account["user_id"];
            $_SESSION["username"] = $Username;
            $_SESSION["full_name"] = $Account["full_name"];
            $_SESSION["role"] = $Account["role"];
            $_SESSION["donor_id"] = $Account["donor_id"];

            // Remember Username: ticked sets the cookie for 7 days, unticked deletes it.
            // Only the username is stored, never the password and never "logged in".
            if ($Remember) {
                setcookie("remember_user", $Username, [
                    "expires" => time() + 86400 * 7,
                    "path" => "/",
                    "httponly" => true,
                    "samesite" => "Lax"
                ]);
            } else {
                setcookie("remember_user", "", time() - 3600, "/");
            }

            header("Location: DonorProfile.php");
            exit();
        }

        // One message for every failure, so a stranger cannot learn which usernames exist
        $LoginError = "Invalid username or password.";
    }
}
?>