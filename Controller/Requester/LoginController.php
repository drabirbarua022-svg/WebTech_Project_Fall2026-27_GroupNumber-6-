<?php
session_start();
require_once __DIR__ . "/../../Model/Requester/db.php";

$LoginInput = "";
$LoginMethod = "email";
$Password = "";
$Message = "";
$Remember = false;

if (isset($_COOKIE["requester_remember"])) {
    $LoginInput = $_COOKIE["requester_remember"];
    $LoginMethod = isset($_COOKIE["requester_remember_method"]) ? $_COOKIE["requester_remember_method"] : "email";
    $Remember = true;
}

if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {
    $LoginInput = trim($_POST["loginInput"] ?? "");
    $LoginMethod = $_POST["loginMethod"] ?? "email";
    $Password = $_POST["loginPassword"] ?? "";
    $Remember = isset($_POST["remember"]);

    if ($LoginMethod == "phone") {
        $validInput = preg_match('/^(?:\+?88)?01[3-9]\d{8}$/', $LoginInput);
    } else {
        $validInput = filter_var($LoginInput, FILTER_VALIDATE_EMAIL);
    }

    if (!$validInput) {
        $Message = $LoginMethod == "phone" ? "Enter a valid phone number." : "Enter a valid email address.";
    } else if ($Password == "") {
        $Message = "Password is required.";
    } else {
        $db = new Database();
        $Requester = $db->loginRequester($LoginInput, $LoginMethod, $Password);

        if ($Requester) {
            session_regenerate_id(true);
            $_SESSION["requester_logged_in"] = true;
            $_SESSION["requester_id"] = $Requester["requester_id"];
            $_SESSION["requester_name"] = $Requester["name"];
            $_SESSION["requester_username"] = $Requester["username"];

            if ($Remember) {
                setcookie("requester_remember", $LoginInput, time() + 86400 * 3, "/");
                setcookie("requester_remember_method", $LoginMethod, time() + 86400 * 3, "/");
            } else {
                setcookie("requester_remember", "", time() - 86400 * 3, "/");
                setcookie("requester_remember_method", "", time() - 86400 * 3, "/");
            }

            header("Location: RequesterRequest.php");
            exit();
        } else {
            $Message = "Login failed. Check your email/phone and password.";
        }
    }
}
?>
