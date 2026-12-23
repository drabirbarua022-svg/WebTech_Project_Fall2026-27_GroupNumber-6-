<?php

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "secure" => $isHttps,
        "httponly" => true,
        "samesite" => "Lax"
    ]);
    ini_set("session.use_strict_mode", "1");
    session_start();
}

function createCsrfToken()
{
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

function verifyCsrfToken()
{
    return isset($_POST["csrf_token"], $_SESSION["csrf_token"])
        && hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"]);
}

function requireRequesterLogin()
{
    if (empty($_SESSION["requester_logged_in"]) || $_SESSION["requester_logged_in"] !== true
        || empty($_SESSION["requester_id"])) {
        header("Location: RequesterLogin.php");
        exit();
    }
}


?>