<?php
require_once __DIR__ . "/../Model/db.php";
session_start();
if (!isset($_SESSION["requester_logged_in"]) || $_SESSION["requester_logged_in"] !== true) { header("Location: RequesterLogin.php"); exit(); }
$db = new Database();
$Message = "";
if (isset($_GET["cancel"])) {
    if ($db->cancelRequest($_SESSION["requester_id"], (int)$_GET["cancel"])) $Message = "Request cancelled successfully.";
    else $Message = "Only pending requests can be cancelled.";
}
$Requests = $db->getRequesterRequests($_SESSION["requester_id"]);
$StatusFilter = $_GET["status"] ?? "All";
if ($StatusFilter != "All") {
    $Requests = array_filter($Requests, function ($Request) use ($StatusFilter) {
        return $Request["status"] == $StatusFilter;
    });
}
$TrackedRequest = null;
if (isset($_POST["trackingId"])) {
    $TrackedRequest = $db->getRequestByCode($_SESSION["requester_id"], strtoupper(trim($_POST["trackingId"])));
    if (!$TrackedRequest) $Message = "Request ID not found.";
}
?>
