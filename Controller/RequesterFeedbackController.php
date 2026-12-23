<?php
require_once __DIR__ . "/../Model/db.php";
session_start();
if (!isset($_SESSION["requester_logged_in"]) || $_SESSION["requester_logged_in"] !== true) { header("Location: RequesterLogin.php"); exit(); }
$db = new Database();
$Message = "";
if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {
    $requestIdInput = trim($_POST["completedRequest"] ?? "");
    $requestId = ($requestIdInput === "") ? null : (int)$requestIdInput;
    $rating = (int)($_POST["rating"] ?? 0);
    $topics = $_POST["topic"] ?? [];
    $comment = trim($_POST["feedbackComment"] ?? "");
    $recommend = $_POST["recommend"] ?? "";
    // A request is optional. If selected, it must belong to this logged-in requester.
    $validRequests = $db->getRequesterRequests($_SESSION["requester_id"]);
    $validIds = array_map("intval", array_column($validRequests, "request_id"));
    $requestIsValid = ($requestId === null) || in_array($requestId, $validIds, true);
    $allowedTopics = ["Website Experience", "Communication", "Response Time", "Overall Service"];
    $topicsAreValid = is_array($topics) && count($topics) > 0 && count(array_diff($topics, $allowedTopics)) === 0;
    if (!$requestIsValid || $rating < 1 || $rating > 5 || !$topicsAreValid || $comment == "" || strlen($comment) > 300 || !in_array($recommend,["Yes","No"], true)) {
        $Message = "Please complete all feedback fields correctly.";
    } else if ($db->addFeedback($_SESSION["requester_id"],$requestId,$rating,$topics,$comment,$recommend)) $Message = "Thank you. Your feedback has been submitted.";
    else $Message = "Feedback could not be submitted.";
}
$RequesterRequests = $db->getRequesterRequests($_SESSION["requester_id"]);
$Feedbacks = $db->getFeedback($_SESSION["requester_id"]);
$AverageRating = count($Feedbacks) ? round(array_sum(array_column($Feedbacks,"rating"))/count($Feedbacks),1) : 0;
?>
