<?php
// Logout.php
// One logout for every role, like logout.php in Lab 07.
// A link back to the login page is not a logout: the session itself is destroyed here.

session_start();      // find this visitor's session
session_unset();      // remove all its variables
session_destroy();    // delete the session on the server

// The remember_user cookie is kept on purpose: it only fills in the username next time.

header("Location: ../index.html");
exit();
?>