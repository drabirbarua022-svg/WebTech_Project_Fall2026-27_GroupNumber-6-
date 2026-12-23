<?php
session_start();
require_once __DIR__ . "/../../Model/Requester/db.php";

if (!isset($_SESSION["requester_logged_in"]) || $_SESSION["requester_logged_in"] != true) {
    header("Location: RequesterLogin.php");
    exit();
}

$db = new Database();
$Message = isset($_SESSION["requester_status_message"]) ? $_SESSION["requester_status_message"] : "";
unset($_SESSION["requester_status_message"]);

if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST" && isset($_POST["cancelRequest"])) {
    if ($db->cancelRequest($_SESSION["requester_id"], (int)$_POST["cancelRequest"])) {
        $_SESSION["requester_status_message"] = "Request cancelled successfully.";
    } else {
        $_SESSION["requester_status_message"] = "Only pending requests can be cancelled.";
    }
    header("Location: RequesterStatus.php");
    exit();
}

$Requests = $db->getRequesterRequests($_SESSION["requester_id"]);
$StatusFilter = isset($_GET["status"]) ? $_GET["status"] : "All";

if ($StatusFilter != "All") {
    $FilteredRequests = array();
    foreach ($Requests as $Request) {
        if ($Request["status"] == $StatusFilter) {
            $FilteredRequests[] = $Request;
        }
    }
    $Requests = $FilteredRequests;
}

$TrackedRequest = null;
if (isset($_POST["trackingId"])) {
    $TrackedRequest = $db->getRequestByCode($_SESSION["requester_id"], strtoupper(trim($_POST["trackingId"])));
    if (!$TrackedRequest) {
        $Message = "Request ID not found.";
    }
}
?>
