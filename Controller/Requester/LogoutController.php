<?php
session_start();
$_SESSION = array();
session_destroy();
setcookie("requester_remember", "", time() - 86400, "/");
setcookie("requester_remember_method", "", time() - 86400, "/");
header("Location: RequesterLogin.php");
exit();
?>
