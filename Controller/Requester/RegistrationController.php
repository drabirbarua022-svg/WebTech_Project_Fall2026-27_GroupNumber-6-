<?php
require_once __DIR__ . "/../../Model/Requester/db.php";

function validateName($Name)
{
    if ($Name == "") {
        return "Name is required.";
    }
    if (!preg_match("/^[a-zA-Z. ]{3,50}$/", $Name)) {
        return "Name must be 3-50 letters (space and dot are allowed).";
    }
    return "";
}

function validatePhone($Phone)
{
    $pattern = '/^(?:\+?88)?01[3-9]\d{8}$/';
    if ($Phone == "") {
        return "Phone is required.";
    }
    if (!preg_match($pattern, $Phone)) {
        return "Enter a valid phone number.";
    }
    return "";
}

function validateEmail($Email)
{
    if ($Email == "") {
        return "Email is required.";
    }
    if (!filter_var($Email, FILTER_VALIDATE_EMAIL)) {
        return "Enter a valid email address.";
    }
    return "";
}

function validateUserName($UserName)
{
    if ($UserName == "") {
        return "Username is required.";
    }
    if (!preg_match("/^[a-zA-Z0-9_]{4,20}$/", $UserName)) {
        return "Username must be 4-20 characters (letters, numbers, underscore).";
    }
    return "";
}

function validatePassword($Password)
{
    if ($Password == "") {
        return "Password is required.";
    }
    if (strlen($Password) < 8) {
        return "Password must be at least 8 characters.";
    }
    if (!preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/", $Password)) {
        return "Password must contain uppercase, lowercase, number and special character.";
    }
    return "";
}

// AJAX username check (same XMLHttpRequest response approach as the faculty example).
if (isset($_POST["checkUser"])) {
    $UserName = trim($_POST["username"] ?? "");
    $UserNameError = validateUserName($UserName);

    if ($UserNameError == "") {
        $db = new Database();
        if ($db->usernameExists($UserName)) {
            $UserNameError = "Username already exists.";
        }
    }

    echo $UserNameError == "" ? "<span class='success'>Username available.</span>" : $UserNameError;
    exit();
}

$Name = "";
$Email = "";
$Phone = "";
$Type = "";
$City = "";
$Address = "";
$UserName = "";
$Password = "";
$ConfirmPassword = "";

$NameError = "";
$EmailError = "";
$PhoneError = "";
$TypeError = "";
$CityError = "";
$AddressError = "";
$UserNameError = "";
$PasswordError = "";
$ConfirmPasswordError = "";
$TermsError = "";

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

    $NameError = validateName($Name);
    $EmailError = validateEmail($Email);
    $PhoneError = validatePhone($Phone);
    $UserNameError = validateUserName($UserName);
    $PasswordError = validatePassword($Password);

    if ($Type != "Individual" && $Type != "Hospital staff") {
        $TypeError = "Select requester type.";
    }

    if (!in_array($City, array("Dhaka", "Chattogram", "Sylhet", "Rajshahi", "Khulna", "Barishal", "Rangpur", "Mymensingh"))) {
        $CityError = "Select a valid city.";
    }

    if ($Address == "") {
        $AddressError = "Address is required.";
    }

    if ($Password != $ConfirmPassword) {
        $ConfirmPasswordError = "Passwords do not match.";
    }

    if (!isset($_POST["termsCheckbox"])) {
        $TermsError = "You must agree to the terms and conditions.";
    }

    if ($NameError == "" && $EmailError == "" && $PhoneError == "" && $TypeError == "" && $CityError == "" && $AddressError == "" && $UserNameError == "" && $PasswordError == "" && $ConfirmPasswordError == "" && $TermsError == "") {
        $db = new Database();

        if ($db->requesterExist($UserName, "", "")) {
            $UserNameError = "Username already exists.";
        } else if ($db->requesterExist("", $Email, "")) {
            $EmailError = "Email already exists.";
        } else if ($db->requesterExist("", "", $Phone)) {
            $PhoneError = "Phone number already exists.";
        } else if ($db->createRequester($Name, $Email, $Phone, $Type, $City, $Address, $UserName, $Password)) {
            header("Location: RequesterLogin.php?registered=1");
            exit();
        } else {
            $Message = "Registration failed. Please try again.";
        }
    }
}
?>
