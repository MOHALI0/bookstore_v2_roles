<?php
/**
 * ====================================================================
 * 315 COMP - Web Programming | Mini Project 2: Online Bookstore
 * College of Engineering & Computer Science - Jazan University
 * ====================================================================
 * File: includes/header.php
 * Description: Shared header template with role-aware navigation bar.
 * ====================================================================
 */

require_once __DIR__ . '/auth.php';

if (!isset($page_title)) {
    $page_title = "Online Bookstore";
}
if (!isset($active_page)) {
    $active_page = "home";
}

$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Online Bookstore</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <!-- ================================================================
         Role-Aware Navigation Bar
         ================================================================ -->
    <header class="site-header">
        <div class="nav-container">
            <!-- Brand -->
            <a href="index.php" class="site-brand">
                <span>📚 Online Bookstore</span>
            </a>

            <!-- Navigation Links -->
            <nav>
                <ul class="nav-menu">
                    <!-- Home Catalog (Accessible to Everyone) -->
                    <li>
                        <a href="index.php" class="nav-link <?php echo ($active_page === 'home') ? 'active' : ''; ?>">
                            🏠 Catalog
                        </a>
                    </li>

                    <!-- Customer Specific Link: My Orders -->
                    <?php if (is_customer()): ?>
                        <li>
                            <a href="my_orders.php" class="nav-link <?php echo ($active_page === 'my_orders') ? 'active' : ''; ?>">
                                📦 My Orders
                            </a>
                        </li>
                    <?php endif; ?>

                    <!-- Manager Specific Links (Protected Roles) -->
                    <?php if (is_manager()): ?>
                        <li>
                            <a href="manage_books.php" class="nav-link <?php echo ($active_page === 'manage_books' || $active_page === 'add_book' || $active_page === 'edit_book') ? 'active' : ''; ?>">
                                📚 Manage Books
                            </a>
                        </li>
                        <li>
                            <a href="manage_users.php" class="nav-link <?php echo ($active_page === 'manage_users') ? 'active' : ''; ?>">
                                👥 View Users
                            </a>
                        </li>
                        <li>
                            <a href="manage_orders.php" class="nav-link <?php echo ($active_page === 'manage_orders') ? 'active' : ''; ?>">
                                📋 Customer Orders
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>

            <!-- User Auth Session Area -->
            <div class="nav-auth-box">
                <?php if (is_logged_in()): ?>
                    <span class="user-badge <?php echo is_manager() ? 'role-manager' : 'role-user'; ?>">
                        👤 <?php echo htmlspecialchars($user['name']); ?> 
                        <strong>(<?php echo ucfirst($user['role']); ?>)</strong>
                    </span>
                    <a href="logout.php" class="btn btn-secondary btn-sm" title="Log out of your account">
                        Logout
                    </a>
                <?php else: ?>
                    <a href="login.php" class="nav-link <?php echo ($active_page === 'login') ? 'active' : ''; ?>">
                        🔑 Login
                    </a>
                    <a href="register.php" class="btn btn-primary btn-sm">
                        Register
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Main Content Container Starts -->
    <main class="main-content">
