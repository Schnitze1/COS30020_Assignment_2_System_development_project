<?php
session_start(); // Start the session=
// Unset all session variables previously assigned
$_SESSION = array();
// Destroy the session
session_destroy();
// Redirect to the Home page (index.php)
header('Location: index.php');
exit();
?>