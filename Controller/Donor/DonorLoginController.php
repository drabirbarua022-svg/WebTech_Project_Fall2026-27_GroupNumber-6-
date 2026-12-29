<?php
session_start();

require_once __DIR__ . "/../../Model/Donor/DonorModel.php";


if (isset($_SESSION["user_id"]) && $_SESSION["role"] == "Donor") {
    header("Location: DonorProfile.php");
    exit();
}


function validateLoginUsername($Username)
{
    if ($Username == "") {
        return "Username is required.";
    }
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
    if (strlen($Password) < 8) {
        return "Password must contain at least 8 characters.";
    }
    return "";
}


$Username = $_COOKIE["remember_user"] ?? "";
$Remember = isset($_COOKIE["remember_user"]);
$Password = "";

$UsernameError = "";
$PasswordError = "";
$LoginError = "";

$RegisteredMessage = "";
if (isset($_GET["registered"])) {
    $RegisteredMessage = "Registration successful. Please log in.";
}


if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {

    $Username = trim($_POST["Username"] ?? "");
    $Password = $_POST["Password"] ?? "";
    $Remember = isset($_POST["Remember"]);

    $UsernameError = validateLoginUsername($Username);
    $PasswordError = validateLoginPassword($Password);

    if ($UsernameError == "" && $PasswordError == "") {

        $Model = new DonorModel();
        $Account = $Model->findDonorByUsername($Username);

        if ($Account != null && password_verify($Password, $Account["password"])
            && $Account["role"] == "Donor" && $Account["is_active"] == 1) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = $Account["user_id"];
            $_SESSION["username"] = $Username;
            $_SESSION["full_name"] = $Account["full_name"];
            $_SESSION["role"] = $Account["role"];
            $_SESSION["donor_id"] = $Account["donor_id"];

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

        $LoginError = "Invalid username or password.";
    }
}
?>