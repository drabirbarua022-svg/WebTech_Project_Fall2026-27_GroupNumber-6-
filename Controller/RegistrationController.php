<?php
require_once __DIR__ . "/../Model/db.php";

// AJAX: check whether the entered username is already registered.
if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST" && isset($_POST["checkUser"])) {
    $username = trim($_POST["username"] ?? "");

    if ($username === "") {
        echo "Enter a username.";
    } elseif (!preg_match("/^[a-zA-Z0-9_]{4,20}$/", $username)) {
        echo "Username must be 4-20 characters (letters, numbers, underscore).";
    } else {
        $db = new Database();
        echo $db->usernameExists($username)
            ? "Username already exists."
            : "Username available.";
    }
    exit();
}

$Name = $Email = $Phone = $Type = $City = $Address = $UserName = "";
$Message = "";
$Errors = [];
if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {
    $Name = trim($_POST["requesterName"] ?? "");
    $Email = trim($_POST["requesterEmail"] ?? "");
    $Phone = trim($_POST["requesterPhone"] ?? "");
    $Type = trim($_POST["requesterType"] ?? "");
    $City = trim($_POST["requesterCity"] ?? "");
    $Address = trim($_POST["requesterAddress"] ?? "");
    $UserName = trim($_POST["requesterUsername"] ?? "");
    $Password = $_POST["requesterPassword"] ?? "";
    $ConfirmPassword = $_POST["confirmPassword"] ?? "";

    if (!preg_match("/^[a-zA-Z. ]{3,50}$/", $Name)) $Errors[] = "Enter a valid name (3-50 letters).";
    if (!filter_var($Email, FILTER_VALIDATE_EMAIL)) $Errors[] = "Enter a valid email address.";
    if (!preg_match('/^(?:\+?88)?01[3-9]\d{8}$/', $Phone)) $Errors[] = "Enter a valid Bangladesh phone number.";
    if (!in_array($Type, ["Individual", "Hospital staff", "Organisation"], true)) $Errors[] = "Select requester type.";
    if (in_array($Type, ["Organisation", "Hospital staff"], true) && $Organisation == "") $Errors[] = "Enter organisation name.";
    if ($City == "" || $Address == "") $Errors[] = "Enter your city and address.";
    if (!preg_match("/^[a-zA-Z0-9_]{4,20}$/", $UserName)) $Errors[] = "Username must be 4-20 characters (letters, numbers, underscore).";
    if (!preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/", $Password)) $Errors[] = "Password must contain 8 characters, uppercase, lowercase, number and special character.";
    if ($Password !== $ConfirmPassword) $Errors[] = "Passwords do not match.";
    if (!isset($_POST["termsCheckbox"])) $Errors[] = "You must agree to the terms and conditions.";

    if (count($Errors) == 0) {
        $db = new Database();
        if ($db->requesterExist($UserName, $Email, $Phone)) {
            $Errors[] = "Username, email or phone number already exists.";
        } else if ($db->createRequester($Name, $Email, $Phone, $Type, $City, $Address, $UserName, $Password)) {
            header("Location: RequesterLogin.php?registered=1");
            exit();
        } else {
            $Errors[] = "Registration failed. Please try again.";
        }
    }
}
?>
