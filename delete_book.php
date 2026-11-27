<?php
/**
 * ====================================================================
 * 315 COMP - Web Programming | Mini Project 2: Online Bookstore
 * College of Engineering & Computer Science - Jazan University
 * ====================================================================
 * File: delete_book.php
 * Description: Manager-Only Delete Book Controller Action.
 * Features:
 *   - Enforces Manager role (require_manager())
 *   - Prepared statement DELETE query (Ch6 & Ch7)
 * ====================================================================
 */

require_once "config/db.php";
require_once "includes/auth.php";

require_manager();

$id = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = (int)$_POST['id'];
} elseif (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
}

if ($id <= 0) {
    header("Location: manage_books.php?msg=not_found");
    exit();
}

if ($conn) {
    $stmt = mysqli_prepare($conn, "DELETE FROM books WHERE id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

if ($conn) {
    close_db_connection($conn);
}

header("Location: manage_books.php?msg=deleted");
exit();
?>
