<?php
require_once __DIR__ . "/../../Model/Donor/DonorModel.php";


$BloodGroups = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"];
$Genders = ["Male", "Female", "Other"];
$Cities = ["Dhaka", "Chattogram", "Sylhet", "Rajshahi", "Khulna", "Barishal", "Rangpur", "Mymensingh"];
$ContactOptions = ["Email", "Phone Call", "SMS"];


function isValidDate($Date)
{
    if (!preg_match("/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/", $Date)) {
        return false;
    }
    return date("Y-m-d", strtotime($Date)) == $Date;
}

function calculateAge($DOB)
{
    $Age = date("Y") - date("Y", strtotime($DOB));

    if (date("md") < date("md", strtotime($DOB))) {
        $Age = $Age - 1;
    }
    return $Age;
}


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
    if ($Eligibility != "Yes") {
        return "Please tick this box to continue.";
    }
    return "";
}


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

$RegisterError = "";


if (isset($_POST["checkUser"])) {
    $Username = trim($_POST["username"] ?? "");
    $Message = validateUsername($Username);

    if ($Message == "") {
        $Model = new DonorModel();
        if ($Model->usernameExists($Username)) {
            $Message = "This username is already taken.";
        }
    }

    echo $Message == "" ? "<span style='color:#237A4B'>Username is available.</span>" : "<span style='color:#B4233B'>" . $Message . "</span>";
    exit();
}


if (isset($_POST["checkEmail"])) {
    $Email = trim($_POST["email"] ?? "");
    $Message = validateEmail($Email);

    if ($Message == "") {
        $Model = new DonorModel();
        if ($Model->emailExists($Email)) {
            $Message = "An account with this email already exists.";
        }
    }

    echo $Message == "" ? "<span style='color:#237A4B'>Email is available.</span>" : "<span style='color:#B4233B'>" . $Message . "</span>";
    exit();
}


if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {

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

    $ContactMethods = $_POST["ContactMethod"] ?? [];
    if (!is_array($ContactMethods)) {
        $ContactMethods = [];
    }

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

    if ($UsernameError == "" || $EmailError == "") {
        $Model = new DonorModel();

        if ($UsernameError == "" && $Model->usernameExists($Username)) {
            $UsernameError = "This username is already taken.";
        }
        if ($EmailError == "" && $Model->emailExists($Email)) {
            $EmailError = "An account with this email already exists.";
        }
    }

    if ($FullNameError == "" && $DOBError == "" && $BloodGroupError == "" && $GenderError == ""
        && $EmailError == "" && $PhoneError == "" && $CityError == "" && $LastDonationError == ""
        && $AddressError == "" && $ContactMethodError == "" && $UsernameError == ""
        && $PasswordError == "" && $ConfirmPasswordError == "" && $EligibilityError == "") {

        $ContactText = implode(",", $ContactMethods);

        $Saved = $Model->registerDonor($FullName, $Email, $Phone, $Username, $Password, $City, $Address,
                                       $DOB, $BloodGroup, $Gender, $LastDonation, $ContactText);

        if ($Saved) {
            header("Location: DonorLogin.php?registered=1");
            exit();
        } else {
            $RegisterError = "Registration could not be completed. Please try again.";
        }
    }
}
?>