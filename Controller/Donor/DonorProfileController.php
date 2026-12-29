<?php
require_once __DIR__ . "/../AuthCheck.php";
requireRole("Donor", "DonorLogin.php");

require_once __DIR__ . "/../../Model/Donor/DonorModel.php";


$Cities = ["Dhaka", "Chattogram", "Sylhet", "Rajshahi", "Khulna", "Barishal", "Rangpur", "Mymensingh"];


function validateEditEmail($Email)
{
    if ($Email == "") {
        return "Email is required.";
    }
    if (!filter_var($Email, FILTER_VALIDATE_EMAIL)) {
        return "Please enter a valid email, such as name@example.com.";
    }
    if (strlen($Email) > 100) {
        return "Email must not be longer than 100 characters.";
    }
    return "";
}

function validateEditPhone($Phone)
{
    if ($Phone == "") {
        return "Phone number is required.";
    }
    if (!preg_match("/^01[3-9][0-9]{8}$/", $Phone)) {
        return "Phone number must be 11 digits and start with 013 to 019.";
    }
    return "";
}

function validateEditCity($City, $Cities)
{
    if ($City == "") {
        return "Please select a city.";
    }
    if (!in_array($City, $Cities)) {
        return "Please select a valid city.";
    }
    return "";
}


$UserId = $_SESSION["user_id"];
$DonorId = $_SESSION["donor_id"];

$Model = new DonorModel();
$Profile = $Model->getDonorProfile($DonorId);

if ($Profile == null) {
    header("Location: ../../Controller/Logout.php");
    exit();
}

$History = $Model->getDonationHistory($DonorId);
$TotalDonations = count($History);

$DonorCode = "DN-" . (1000 + $Profile["donor_id"]);


$EditEmail = $Profile["email"];
$EditPhone = $Profile["phone"];
$EditCity = $Profile["city"];

$EditEmailError = "";
$EditPhoneError = "";
$EditCityError = "";
$EditChangeError = "";

$ShowEditForm = false;

$ProfileMessage = "";
if (isset($_GET["updated"])) {
    $ProfileMessage = "Your profile has been updated.";
}


if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {

    $EditEmail = trim($_POST["EditEmail"] ?? "");
    $EditPhone = trim($_POST["EditPhone"] ?? "");
    $EditCity = trim($_POST["EditCity"] ?? "");

    $EditEmailError = validateEditEmail($EditEmail);
    $EditPhoneError = validateEditPhone($EditPhone);
    $EditCityError = validateEditCity($EditCity, $Cities);

    if ($EditEmailError == "" && $EditPhoneError == "" && $EditCityError == "") {

        if ($EditEmail == $Profile["email"] && $EditPhone == $Profile["phone"] && $EditCity == $Profile["city"]) {
            $EditChangeError = "Please change at least one field before saving.";
        } else if ($Model->emailUsedByOther($EditEmail, $UserId)) {
            $EditEmailError = "An account with this email already exists.";
        } else if ($Model->updateDonorProfile($UserId, $EditEmail, $EditPhone, $EditCity)) {
            header("Location: DonorProfile.php?updated=1");
            exit();
        } else {
            $EditChangeError = "The profile could not be saved. Please try again.";
        }
    }

    if ($EditEmailError != "" || $EditPhoneError != "" || $EditCityError != "" || $EditChangeError != "") {
        $ShowEditForm = true;
    }
}
?>