<?php
session_start();
require_once __DIR__ . "/../../Model/Requester/db.php";

if (!isset($_SESSION["requester_logged_in"]) || $_SESSION["requester_logged_in"] != true) {
    header("Location: RequesterLogin.php");
    exit();
}

$db = new Database();
$Message = "";

if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {
    $requestIdInput = trim($_POST["completedRequest"] ?? "");
    if ($requestIdInput == "") {
        $requestId = null;
    } else {
        $requestId = (int)$requestIdInput;
    }
    $rating = (int)($_POST["rating"] ?? 0);
    $topics = $_POST["topic"] ?? array();
    $comment = trim($_POST["feedbackComment"] ?? "");
    $recommend = $_POST["recommend"] ?? "";

    $requestIsValid = true;
    if ($requestId != null) {
        $validRequests = $db->getRequesterRequests($_SESSION["requester_id"]);
        $requestIsValid = false;
        foreach ($validRequests as $Request) {
            if ((int)$Request["request_id"] == $requestId) {
                $requestIsValid = true;
            }
        }
    }

    $allowedTopics = array("Website Experience", "Communication", "Response Time", "Overall Service");
    $topicsAreValid = is_array($topics) && count($topics) > 0;
    if ($topicsAreValid) {
        foreach ($topics as $topic) {
            if (!in_array($topic, $allowedTopics)) {
                $topicsAreValid = false;
            }
        }
    }

    if (!$requestIsValid || $rating < 1 || $rating > 5 || !$topicsAreValid || $comment == "" || strlen($comment) > 300 || ($recommend != "Yes" && $recommend != "No")) {
        $Message = "Please complete all feedback fields correctly.";
    } else if ($db->addFeedback($_SESSION["requester_id"], $requestId, $rating, $topics, $comment, $recommend)) {
        $Message = "Thank you. Your feedback has been submitted.";
    } else {
        $Message = "Feedback could not be submitted.";
    }
}

$RequesterRequests = $db->getRequesterRequests($_SESSION["requester_id"]);
$Feedbacks = $db->getFeedback($_SESSION["requester_id"]);
$TotalRating = 0;
foreach ($Feedbacks as $Feedback) {
    $TotalRating = $TotalRating + $Feedback["rating"];
}
if (count($Feedbacks) > 0) {
    $AverageRating = round($TotalRating / count($Feedbacks), 1);
} else {
    $AverageRating = 0;
}
?>
