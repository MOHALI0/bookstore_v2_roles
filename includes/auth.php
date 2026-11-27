<?php
/**
 * ====================================================================
 * 315 COMP - Web Programming | Mini Project 2: Online Bookstore
 * College of Engineering & Computer Science - Jazan University
 * Academic Year: 2026-2027
 * ====================================================================
 * File: includes/auth.php
 * Description: Session management and Role-Based Access Control (RBAC).
 * Enforces server-side permissions for 'manager' and 'user' roles.
 * ====================================================================
 */

// Start session if not already initialized (Ch6 Slide 24)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if a user is currently authenticated
 * @return bool
 */
function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Retrieve current logged-in user profile information
 * @return array|null
 */
function current_user(): ?array {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'    => (int)$_SESSION['user_id'],
        'name'  => $_SESSION['user_name'] ?? 'User',
        'email' => $_SESSION['user_email'] ?? '',
        'role'  => $_SESSION['user_role'] ?? 'user'
    ];
}

/**
 * Check if the currently authenticated user has the 'manager' role
 * @return bool
 */
function is_manager(): bool {
    return is_logged_in() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'manager';
}

/**
 * Check if the currently authenticated user has the standard customer ('user') role
 * @return bool
 */
function is_customer(): bool {
    return is_logged_in() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'user';
}

/**
 * Protect customer/user pages. Redirects guests to login page.
 */
function require_login(): void {
    if (!is_logged_in()) {
        // Remember target page to return after successful login
        $_SESSION['after_login_redirect'] = $_SERVER['REQUEST_URI'];
        header("Location: login.php?msg=auth_required");
        exit();
    }
}

/**
 * Strictly enforce Manager-only access (Server-side protection).
 * If a regular customer attempts to visit a manager page, deny access immediately.
 */
function require_manager(): void {
    if (!is_logged_in()) {
        $_SESSION['after_login_redirect'] = $_SERVER['REQUEST_URI'];
        header("Location: login.php?msg=auth_required");
        exit();
    }

    if (!is_manager()) {
        // Block customer and redirect to home catalog with access denied alert
        header("Location: index.php?msg=forbidden");
        exit();
    }
}

/**
 * Redirect already authenticated users away from Login/Register pages
 */
function require_guest(): void {
    if (is_logged_in()) {
        if (is_manager()) {
            header("Location: manage_books.php");
        } else {
            header("Location: index.php");
        }
        exit();
    }
}
?>
