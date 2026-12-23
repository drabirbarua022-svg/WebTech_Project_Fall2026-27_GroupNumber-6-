<?php
// DonorRegisterController.php
// Controller for View/Donor/DonorRegister.php
// It reads the registration form, checks every field on the server
// and prepares the values and error messages that the view prints.
// Stage 4: a valid registration is saved to MySQL through DonorModel.

require_once __DIR__ . "/../../Model/Donor/DonorModel.php";


// ===== Allowed values =====
// The same arrays are used for checking (in_array) and for building the dropdowns in the view.

$BloodGroups = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"];
$Genders = ["Male", "Female", "Other"];
$Cities = ["Dhaka", "Chattogram", "Sylhet", "Rajshahi", "Khulna", "Barishal", "Rangpur", "Mymensingh"];
$ContactOptions = ["Email", "Phone Call", "SMS"];


// ===== Helper functions =====

// True when the text is a real date written as YYYY-MM-DD (the format of a date input)
function isValidDate($Date)
{
    if (!preg_match("/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/", $Date)) {
        return false;
    }
    // strtotime() turns 2026-02-30 into 2026-03-02, so a wrong day no longer matches
    return date("Y-m-d", strtotime($Date)) == $Date;
}

// Age in whole years from a date of birth such as 2004-05-20
function calculateAge($DOB)
{
    $Age = date("Y") - date("Y", strtotime($DOB));

    // The birthday has not come yet this year
    if (date("md") < date("md", strtotime($DOB))) {
        $Age = $Age - 1;
    }
    return $Age;
}


// ===== Validation functions =====
// Each function returns "" when the value is fine, or an error message.

function validateFullName($FullName)
{
    if ($FullName == "") {
        return "Full name is required.";
    }
    if (!preg_match("/^[a-zA-Z. ]{3,50}$/", $FullName)) {
        return "Full name must be 3 to 50 letters (spaces and dots allowed).";
    }
    return "";
}

function validateDOB($DOB)
{
    if ($DOB == "") {
        return "Date of birth is required.";
    }
    if (!isValidDate($DOB)) {
        return "Please enter a valid date of birth.";
    }
    if ($DOB > date("Y-m-d")) {
        return "Date of birth cannot be in the future.";
    }
    $Age = calculateAge($DOB);
    if ($Age < 18) {
        return "You must be at least 18 years old to register.";
    }
    if ($Age > 100) {
        return "Please check the date of birth.";
    }
    return "";
}

function validateBloodGroup($BloodGroup, $BloodGroups)
{
    if ($BloodGroup == "") {
        return "Please select a blood group.";
    }
    if (!in_array($BloodGroup, $BloodGroups)) {
        return "Please select a valid blood group.";
    }
    return "";
}

function validateGender($Gender, $Genders)
{
    if ($Gender == "") {
        return "Please select a gender.";
    }
    if (!in_array($Gender, $Genders)) {
        return "Please select a valid gender.";
    }
    return "";
}

function validateEmail($Email)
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

function validatePhone($Phone)
{
    if ($Phone == "") {
        return "Phone number is required.";
    }
    // 01, then 3 to 9, then 8 more digits: 11 digits in total
    if (!preg_match("/^01[3-9][0-9]{8}$/", $Phone)) {
        return "Phone number must be 11 digits and start with 013 to 019.";
    }
    return "";
}

function validateCity($City, $Cities)
{
    if ($City == "") {
        return "Please select a city.";
    }
    if (!in_array($City, $Cities)) {
        return "Please select a valid city.";
    }
    return "";
}

function validateLastDonation($LastDonation, $DOB)
{
    // This field is optional
    if ($LastDonation == "") {
        return "";
    }
    if (!isValidDate($LastDonation)) {
        return "Please enter a valid date.";
    }
    if ($LastDonation > date("Y-m-d")) {
        return "Last donation date cannot be in the future.";
    }
    if (isValidDate($DOB) && $LastDonation < $DOB) {
        return "Last donation date cannot be before your date of birth.";
    }
    return "";
}

function validateAddress($Address)
{
    if ($Address == "") {
        return "Address is required.";
    }
    if (strlen($Address) < 5) {
        return "Address must contain at least 5 characters.";
    }
    if (strlen($Address) > 255) {
        return "Address must not be longer than 255 characters.";
    }
    return "";
}

function validateContactMethods($ContactMethods, $ContactOptions)
{
    if (count($ContactMethods) == 0) {
        return "Please select at least one contact method.";
    }
    // Every ticked value must be one of the three real options
    foreach ($ContactMethods as $Method) {
        if (!in_array($Method, $ContactOptions)) {
            return "Please select valid contact methods.";
        }
    }
    return "";
}

function validateUsername($Username)
{
    if ($Username == "") {
        return "Username is required.";
    }
    if (!preg_match("/^[a-zA-Z0-9_]{4,20}$/", $Username)) {
        return "Username must be 4 to 20 characters (letters, numbers, underscore).";
    }
    return "";
}

function validatePassword($Password)
{
    if ($Password == "") {
        return "Password is required.";
    }
    if (strlen($Password) < 8) {
        return "Password must contain at least 8 characters.";
    }
    if (!preg_match("/[a-zA-Z]/", $Password) || !preg_match("/[0-9]/", $Password)) {
        return "Password must contain both letters and numbers.";
    }
    return "";
}

function validateConfirmPassword($Password, $ConfirmPassword)
{
    if ($ConfirmPassword == "") {
        return "Please confirm your password.";
    }
    if ($ConfirmPassword != $Password) {
        return "Passwords do not match.";
    }
    return "";
}

function validateEligibility($Eligibility)
{
    // The checkbox sends "Yes" only when it is ticked
    if ($Eligibility != "Yes") {
        return "Please tick this box to continue.";
    }
    return "";
}


// ===== Starting values =====
// The view prints these, so they must exist even before the form is sent.

$FullName = "";
$DOB = "";
$BloodGroup = "";
$Gender = "";
$Email = "";
$Phone = "";
$City = "";
$LastDonation = "";
$Address = "";
$ContactMethods = [];
$Username = "";
$Password = "";
$ConfirmPassword = "";
$Eligibility = "";

$FullNameError = "";
$DOBError = "";
$BloodGroupError = "";
$GenderError = "";
$EmailError = "";
$PhoneError = "";
$CityError = "";
$LastDonationError = "";
$AddressError = "";
$ContactMethodError = "";
$UsernameError = "";
$PasswordError = "";
$ConfirmPasswordError = "";
$EligibilityError = "";

$RegisterError = "";   // shown when the database could not save the donor


// ===== AJAX: live username check =====
// CheckUser() in JS/Donor/DonorRegister.js sends checkUser=1&username=... here with XMLHttpRequest.
// PHP echoes one short message, and the JavaScript shows it with innerHTML. exit() stops the rest of the page.

if (isset($_POST["checkUser"])) {
    $Username = trim($_POST["username"] ?? "");
    $Message = validateUsername($Username);

    if ($Message == "") {
        $Model = new DonorModel();
        if ($Model->usernameExists($Username)) {
            $Message = "This username is already taken.";
        }
    }

    // Green text when the username is free, red text with the reason when it is not
    echo $Message == "" ? "<span style='color:#237A4B'>Username is available.</span>" : "<span style='color:#B4233B'>" . $Message . "</span>";
    exit();
}


// ===== AJAX: email check =====
// CheckEmail() in JS/Donor/DonorRegister.js sends checkEmail=1&email=... here, the same way.

if (isset($_POST["checkEmail"])) {
    $Email = trim($_POST["email"] ?? "");
    $Message = validateEmail($Email);

    if ($Message == "") {
        $Model = new DonorModel();
        if ($Model->emailExists($Email)) {
            $Message = "An account with this email already exists.";
        }
    }

    // Green text when the email is free, red text with the reason when it is not
    echo $Message == "" ? "<span style='color:#237A4B'>Email is available.</span>" : "<span style='color:#B4233B'>" . $Message . "</span>";
    exit();
}


// ===== When the form is submitted =====

if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {

    // 1. Read every field. ?? "" gives an empty value when a field is missing.
    $FullName = trim($_POST["FullName"] ?? "");
    $DOB = trim($_POST["DOB"] ?? "");
    $BloodGroup = trim($_POST["BloodGroup"] ?? "");
    $Gender = trim($_POST["Gender"] ?? "");
    $Email = trim($_POST["Email"] ?? "");
    $Phone = trim($_POST["Phone"] ?? "");
    $City = trim($_POST["City"] ?? "");
    $LastDonation = trim($_POST["LastDonation"] ?? "");
    $Address = trim($_POST["Address"] ?? "");
    $Username = trim($_POST["Username"] ?? "");
    $Password = $_POST["Password"] ?? "";
    $ConfirmPassword = $_POST["ConfirmPassword"] ?? "";
    $Eligibility = $_POST["Eligibility"] ?? "";

    // The checkboxes are named ContactMethod[], so PHP receives an array
    $ContactMethods = $_POST["ContactMethod"] ?? [];
    if (!is_array($ContactMethods)) {
        $ContactMethods = [];
    }

    // 2. Check every field
    $FullNameError = validateFullName($FullName);
    $DOBError = validateDOB($DOB);
    $BloodGroupError = validateBloodGroup($BloodGroup, $BloodGroups);
    $GenderError = validateGender($Gender, $Genders);
    $EmailError = validateEmail($Email);
    $PhoneError = validatePhone($Phone);
    $CityError = validateCity($City, $Cities);
    $LastDonationError = validateLastDonation($LastDonation, $DOB);
    $AddressError = validateAddress($Address);
    $ContactMethodError = validateContactMethods($ContactMethods, $ContactOptions);
    $UsernameError = validateUsername($Username);
    $PasswordError = validatePassword($Password);
    $ConfirmPasswordError = validateConfirmPassword($Password, $ConfirmPassword);
    $EligibilityError = validateEligibility($Eligibility);

    // 3. Duplicate check: only when the username and email are written correctly
    if ($UsernameError == "" || $EmailError == "") {
        $Model = new DonorModel();

        if ($UsernameError == "" && $Model->usernameExists($Username)) {
            $UsernameError = "This username is already taken.";
        }
        if ($EmailError == "" && $Model->emailExists($Email)) {
            $EmailError = "An account with this email already exists.";
        }
    }

    // 4. Only when every error is empty, the donor is saved
    if ($FullNameError == "" && $DOBError == "" && $BloodGroupError == "" && $GenderError == ""
        && $EmailError == "" && $PhoneError == "" && $CityError == "" && $LastDonationError == ""
        && $AddressError == "" && $ContactMethodError == "" && $UsernameError == ""
        && $PasswordError == "" && $ConfirmPasswordError == "" && $EligibilityError == "") {

        // The ticked contact methods are saved as one text, for example "Email,SMS"
        $ContactText = implode(",", $ContactMethods);

        $Saved = $Model->registerDonor($FullName, $Email, $Phone, $Username, $Password, $City, $Address,
                                       $DOB, $BloodGroup, $Gender, $LastDonation, $ContactText);

        if ($Saved) {
            // Post/Redirect/Get: go to the login page, so a refresh cannot register twice
            header("Location: DonorLogin.php?registered=1");
            exit();
        } else {
            $RegisterError = "Registration could not be completed. Please try again.";
        }
    }
}
?>