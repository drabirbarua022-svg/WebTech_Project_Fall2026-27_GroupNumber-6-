<?php
// DonorProfileController.php
// Controller for View/Donor/DonorProfile.php
// It reads the logged-in donor's profile and donation history from MySQL,
// and checks and saves the Edit Profile form (email, phone, city).

// Only a logged-in donor may open this page
require_once __DIR__ . "/../AuthCheck.php";
requireRole("Donor", "DonorLogin.php");

require_once __DIR__ . "/../../Model/Donor/DonorModel.php";


// ===== Allowed values =====

$Cities = ["Dhaka", "Chattogram", "Sylhet", "Rajshahi", "Khulna", "Barishal", "Rangpur", "Mymensingh"];


// ===== Validation functions =====
// Each function returns "" when the value is fine, or an error message.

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


// ===== Read the logged-in donor from MySQL =====
// The IDs come from the session, never from the form,
// so a donor can only ever see and change their own profile.

$UserId = $_SESSION["user_id"];
$DonorId = $_SESSION["donor_id"];

$Model = new DonorModel();
$Profile = $Model->getDonorProfile($DonorId);

// The account no longer exists (for example, deleted by the Admin): log out
if ($Profile == null) {
    header("Location: ../../Controller/Logout.php");
    exit();
}

$History = $Model->getDonationHistory($DonorId);
$TotalDonations = count($History);

// The Donor ID shown on the page, for example DN-1001
$DonorCode = "DN-" . (1000 + $Profile["donor_id"]);


// ===== Starting values =====
// The edit form starts with the current values from the database.

$EditEmail = $Profile["email"];
$EditPhone = $Profile["phone"];
$EditCity = $Profile["city"];

$EditEmailError = "";
$EditPhoneError = "";
$EditCityError = "";
$EditChangeError = "";

$ShowEditForm = false;   // true: keep the form open so the errors can be seen

// After a successful save, the page reloads with ?updated=1
$ProfileMessage = "";
if (isset($_GET["updated"])) {
    $ProfileMessage = "Your profile has been updated.";
}


// ===== When the Edit Profile form is submitted =====

if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {

    // 1. Read the three fields
    $EditEmail = trim($_POST["EditEmail"] ?? "");
    $EditPhone = trim($_POST["EditPhone"] ?? "");
    $EditCity = trim($_POST["EditCity"] ?? "");

    // 2. Check them
    $EditEmailError = validateEditEmail($EditEmail);
    $EditPhoneError = validateEditPhone($EditPhone);
    $EditCityError = validateEditCity($EditCity, $Cities);

    // 3. All three are written correctly: compare with the database, then save
    if ($EditEmailError == "" && $EditPhoneError == "" && $EditCityError == "") {

        if ($EditEmail == $Profile["email"] && $EditPhone == $Profile["phone"] && $EditCity == $Profile["city"]) {
            $EditChangeError = "Please change at least one field before saving.";
        } else if ($Model->emailUsedByOther($EditEmail, $UserId)) {
            $EditEmailError = "An account with this email already exists.";
        } else if ($Model->updateDonorProfile($UserId, $EditEmail, $EditPhone, $EditCity)) {
            // Post/Redirect/Get: reload the page, so a refresh does not send the form again
            header("Location: DonorProfile.php?updated=1");
            exit();
        } else {
            $EditChangeError = "The profile could not be saved. Please try again.";
        }
    }

    // Something is wrong: keep the form open with the messages
    if ($EditEmailError != "" || $EditPhoneError != "" || $EditCityError != "" || $EditChangeError != "") {
        $ShowEditForm = true;
    }
}
?>