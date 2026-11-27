<?php
/**
 * ====================================================================
 * 315 COMP - Web Programming | Mini Project 2: Online Bookstore
 * College of Engineering & Computer Science - Jazan University
 * ====================================================================
 * File: logout.php
 * Description: Logs out user and destroys session data (Ch6 Slide 27).
 * ====================================================================
 */

require_once "includes/auth.php";

// Unset all session variables and destroy session (Ch6 Slide 27)
$_SESSION = [];
session_unset();
session_destroy();

// Redirect to login page with status notification
header("Location: login.php?msg=logged_out");
exit();
?>
