<?php
/**
 * ====================================================================
 * 315 COMP - Web Programming | Mini Project 2: Online Bookstore
 * College of Engineering & Computer Science - Jazan University
 * Academic Year: 2026-2027
 * ====================================================================
 * File: config/db.php
 * Description: Database connection setup using MySQLi (Ch6 & Ch7).
 * Pre-configured for local environments (XAMPP / WampServer) and
 * easily configured for live hosting platforms (InfinityFree).
 * ====================================================================
 */

// --------------------------------------------------------------------
// 1. Connection Credentials
// --------------------------------------------------------------------
// Local default settings (XAMPP / local MySQL)
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "bookstore_roles_db";
$db_port = 3306;

/*
// --------------------------------------------------------------------
// INFINITYFREE HOSTING CREDENTIALS (Uncomment & fill when deploying):
// --------------------------------------------------------------------
$db_host = "sqlxxx.epizy.com";           // From InfinityFree vPanel -> MySQL Details
$db_user = "epiz_xxxxxxxx";              // Your vPanel username
$db_pass = "YourAccountPassword";        // Your vPanel password
$db_name = "epiz_xxxxxxxx_bookstore2";   // Your created database name
$db_port = 3306;
*/

// Disable default fatal error reporting so we can catch and display styled notices
mysqli_report(MYSQLI_REPORT_OFF);

// --------------------------------------------------------------------
// 2. Connect to MySQL Server
// --------------------------------------------------------------------
$conn = @mysqli_connect($db_host, $db_user, $db_pass, $db_name, $db_port);
$db_error = null;

if (!$conn) {
    // Record error message for graceful UI feedback
    $db_error = mysqli_connect_error();
} else {
    // Set UTF-8 character encoding (Ch6)
    mysqli_set_charset($conn, "utf8mb4");
}

/**
 * Safely close the database connection
 */
function close_db_connection($connection) {
    if ($connection) {
        mysqli_close($connection);
    }
}
?>
