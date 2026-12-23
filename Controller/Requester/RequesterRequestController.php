<?php
session_start();
require_once __DIR__ . "/../../Model/Requester/db.php";

if (!isset($_SESSION["requester_logged_in"]) || $_SESSION["requester_logged_in"] != true) {
    header("Location: RequesterLogin.php");
    exit();
}

$Message = "";
if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {
    $patient = trim($_POST["patientName"] ?? "");
    $blood = $_POST["bloodGroup"] ?? "";
    $units = (int)($_POST["units"] ?? 0);
    $hospital = trim($_POST["hospitalName"] ?? "");
    $city = $_POST["requestCity"] ?? "";
    $date = $_POST["dateNeeded"] ?? "";
    $urgency = $_POST["urgency"] ?? "";
    $phone = trim($_POST["contactPhone"] ?? "");
    $notes = trim($_POST["requestNotes"] ?? "");
    $dateToday = date("Y-m-d");
    $dateMax = date("Y-m-d", strtotime("+30 days"));

    if ($patient == "" || !in_array($blood, array("A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-")) || $units < 1 || $units > 6 || $hospital == "" || $city == "" || $date < $dateToday || $date > $dateMax || !in_array($urgency, array("Normal", "Urgent", "Emergency")) || !preg_match('/^[0-9]{11}$/', $phone) || !isset($_POST["requestConsent"])) {
        $Message = "Please complete all fields correctly and confirm the information.";
    } else {
        $db = new Database();
        $id = $db->addRequest($_SESSION["requester_id"], $patient, $blood, $units, $hospital, $city, $date, $urgency, $phone, $notes);
        if ($id) {
            $Message = "Blood request submitted successfully. Request ID: REQ-" . str_pad($id, 4, "0", STR_PAD_LEFT);
        } else {
            $Message = "Could not submit request. Please try again.";
        }
    }
}
?>
