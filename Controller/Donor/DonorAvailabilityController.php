<?php
// DonorAvailabilityController.php
// Controller for View/Donor/DonorAvailability.php
// It reads the Update Availability form, checks the fields on the server,
// saves a new entry to MySQL, removes the last entry, and loads the
// entries that the view prints.

// Only a logged-in donor may open this page.
// AuthCheck.php also sets the Bangladesh time zone for the date checks below.
require_once __DIR__ . "/../AuthCheck.php";
requireRole("Donor", "DonorLogin.php");

require_once __DIR__ . "/../../Model/Donor/DonorModel.php";

$DonorModel = new DonorModel();
$DonorId = $_SESSION["donor_id"];


// ===== Allowed values =====

$Statuses = ["Available", "Not Available"];
$DayNames = ["Saturday", "Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday"];
$TimeSlots = ["Morning", "Afternoon", "Evening"];
$Centres = ["Dhaka Central Blood Centre", "Mirpur Community Blood Centre", "Uttara Donation Centre"];
$Reasons = ["Personal Schedule", "Travel", "Other"];


// ===== Helper function =====

// True when the text is a real date written as YYYY-MM-DD
function isValidDate($Date)
{
    if (!preg_match("/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/", $Date)) {
        return false;
    }
    return date("Y-m-d", strtotime($Date)) == $Date;
}


// Describes one saved entry (one row from the availability table) as a sentence
function entryText($Entry)
{
    if ($Entry["status"] == "Available") {
        return "Available: " . $Entry["available_days"] . ". " . $Entry["time_slot"] . " at " . $Entry["centre"]
            . ", from " . date("d M Y", strtotime($Entry["available_from"])) . ".";
    }
    return "Not Available: " . $Entry["reason"] . ", until " . date("d M Y", strtotime($Entry["unavailable_until"])) . ".";
}

// True when the new entry has exactly the same values as the donor's newest entry
function sameAsLastEntry($LastEntry, $Status, $DaysText, $TimeSlot, $Centre, $AvailableFrom, $Reason, $UnavailableUntil)
{
    if ($LastEntry == null || $LastEntry["status"] != $Status) {
        return false;
    }
    if ($Status == "Available") {
        return $LastEntry["available_days"] == $DaysText && $LastEntry["time_slot"] == $TimeSlot
            && $LastEntry["centre"] == $Centre && $LastEntry["available_from"] == $AvailableFrom;
    }
    return $LastEntry["reason"] == $Reason && $LastEntry["unavailable_until"] == $UnavailableUntil;
}


// ===== Validation functions =====
// Each function returns "" when the value is fine, or an error message.

function validateStatus($Status, $Statuses)
{
    if ($Status == "") {
        return "Please select Available or Not Available.";
    }
    if (!in_array($Status, $Statuses)) {
        return "Please select a valid status.";
    }
    return "";
}

function validateDays($Days, $DayNames)
{
    if (count($Days) == 0) {
        return "Please select at least one day.";
    }
    foreach ($Days as $Day) {
        if (!in_array($Day, $DayNames)) {
            return "Please select valid days.";
        }
    }
    return "";
}

function validateFromList($Value, $List, $EmptyMessage, $WrongMessage)
{
    // Used for the time slot, centre and reason dropdowns
    if ($Value == "") {
        return $EmptyMessage;
    }
    if (!in_array($Value, $List)) {
        return $WrongMessage;
    }
    return "";
}

function validateAvailableFrom($AvailableFrom)
{
    if ($AvailableFrom == "") {
        return "Available-from date is required.";
    }
    if (!isValidDate($AvailableFrom)) {
        return "Please enter a valid date.";
    }
    $Today = date("Y-m-d");
    $LastAllowedDay = date("Y-m-d", strtotime("+60 days"));
    if ($AvailableFrom < $Today || $AvailableFrom > $LastAllowedDay) {
        return "The date must be between today and 60 days from now.";
    }
    return "";
}

function validateUnavailableUntil($UnavailableUntil)
{
    if ($UnavailableUntil == "") {
        return "Unavailable-until date is required.";
    }
    if (!isValidDate($UnavailableUntil)) {
        return "Please enter a valid date.";
    }
    if ($UnavailableUntil <= date("Y-m-d")) {
        return "The date must be in the future.";
    }
    return "";
}


// ===== Starting values =====

$Status = "";
$Days = [];
$TimeSlot = "";
$Centre = "";
$AvailableFrom = "";
$Reason = "";
$UnavailableUntil = "";

$StatusError = "";
$DaysError = "";
$TimeSlotError = "";
$CentreError = "";
$AvailableFromError = "";
$ReasonError = "";
$UnavailableUntilError = "";

$DuplicateError = "";
$AvailabilityMessage = "";


// ===== The entries already saved for this donor =====

$Entries = $DonorModel->getAvailabilityEntries($DonorId);

$LastEntry = null;
if (count($Entries) > 0) {
    $LastEntry = $Entries[count($Entries) - 1];
}


// ===== When the Remove Last Entry button is clicked =====

if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST" && isset($_POST["RemoveLast"])) {
    $DonorModel->removeLastAvailability($DonorId);

    // Post/Redirect/Get: reload the page so a refresh does not remove again
    header("Location: DonorAvailability.php?removed=1");
    exit();
}


// ===== When the Save Availability form is submitted =====

if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST" && isset($_POST["SaveAvailability"])) {

    // 1. Read the fields
    $Status = trim($_POST["Status"] ?? "");
    $TimeSlot = trim($_POST["TimeSlot"] ?? "");
    $Centre = trim($_POST["Centre"] ?? "");
    $AvailableFrom = trim($_POST["AvailableFrom"] ?? "");
    $Reason = trim($_POST["Reason"] ?? "");
    $UnavailableUntil = trim($_POST["UnavailableUntil"] ?? "");

    // The day checkboxes are named Days[], so PHP receives an array
    $Days = $_POST["Days"] ?? [];
    if (!is_array($Days)) {
        $Days = [];
    }

    // 2. Check the status first: it decides which other fields are needed
    $StatusError = validateStatus($Status, $Statuses);

    if ($Status == "Available") {
        $DaysError = validateDays($Days, $DayNames);
        $TimeSlotError = validateFromList($TimeSlot, $TimeSlots, "Please select a time slot.", "Please select a valid time slot.");
        $CentreError = validateFromList($Centre, $Centres, "Please select a donation centre.", "Please select a valid donation centre.");
        $AvailableFromError = validateAvailableFrom($AvailableFrom);
    }

    if ($Status == "Not Available") {
        $ReasonError = validateFromList($Reason, $Reasons, "Please select a reason.", "Please select a valid reason.");
        $UnavailableUntilError = validateUnavailableUntil($UnavailableUntil);
    }

    // 3. Every error is empty: check for a duplicate, then save
    if ($StatusError == "" && $DaysError == "" && $TimeSlotError == "" && $CentreError == ""
        && $AvailableFromError == "" && $ReasonError == "" && $UnavailableUntilError == "") {

        // The days are saved as one text, for example "Saturday, Monday"
        $DaysText = implode(", ", $Days);

        if (sameAsLastEntry($LastEntry, $Status, $DaysText, $TimeSlot, $Centre, $AvailableFrom, $Reason, $UnavailableUntil)) {
            $DuplicateError = "This entry is the same as your latest entry.";
        } else if ($DonorModel->addAvailability($DonorId, $Status, $DaysText, $TimeSlot, $Centre, $AvailableFrom, $Reason, $UnavailableUntil)) {
            // Post/Redirect/Get: reload the page so a refresh does not save twice
            header("Location: DonorAvailability.php?saved=1");
            exit();
        } else {
            $DuplicateError = "Your availability could not be saved. Please try again.";
        }
    }
}


// ===== Values the view prints =====

// The status badge follows the newest entry
$CurrentStatus = "Not Set";
if ($LastEntry != null) {
    $CurrentStatus = $LastEntry["status"];
}

if (isset($_GET["saved"])) {
    $AvailabilityMessage = "Your availability has been saved.";
}
if (isset($_GET["removed"])) {
    $AvailabilityMessage = "The last entry has been removed.";
}
?>