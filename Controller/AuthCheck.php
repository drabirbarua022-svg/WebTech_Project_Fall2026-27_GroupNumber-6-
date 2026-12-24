<?php

session_start();

date_default_timezone_set("Asia/Dhaka");

function requireRole($Role, $LoginPage)
{
    if (!isset($_SESSION["user_id"])) {
        header("Location: " . $LoginPage);
        exit();
    }

    if ($_SESSION["role"] != $Role) {
        header("Location: " . $LoginPage);
        exit();
    }
}
?>