<?php
/**
 * ====================================================================
 * 315 COMP - Web Programming | Mini Project 2: Online Bookstore
 * College of Engineering & Computer Science - Jazan University
 * ====================================================================
 * File: login.php
 * Description: User Authentication Page. Supports Manager & Customer logins.
 * Features:
 *   - Prepared statement authentication (Ch6 & Ch7)
 *   - Secure password verification via password_verify() (Ch7 Slide 13)
 *   - Session regeneration on login to prevent session fixation attacks
 *   - Clean, standard credential login flow (Manager and Customer)
 * ====================================================================
 */

require_once "config/db.php";
require_once "includes/auth.php";

// If already authenticated, redirect to appropriate landing page
require_guest();

$page_title = "Login";
$active_page = "login";

$email = "";
$error = "";
$info_message = "";

// Check query string messages
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'auth_required') {
        $info_message = "Please log in to access that page or complete checkout.";
    } elseif ($_GET['msg'] === 'logged_out') {
        $info_message = "You have been logged out successfully.";
    } elseif ($_GET['msg'] === 'registered') {
        $info_message = "Registration successful! You may now log in.";
    }
}

// --------------------------------------------------------------------
// Process Login Form Submission (POST method)
// --------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : "";
    $password = isset($_POST['password']) ? $_POST['password'] : "";

    if ($email === "" || $password === "") {
        $error = "Please enter both your email address and password.";
    } elseif (!$conn) {
        $error = "Database connection is unavailable. Please verify MySQL configuration.";
    } else {
        // Query user using Prepared Statement (Ch7 Slide 5)
        $stmt = mysqli_prepare($conn, "SELECT id, full_name, email, password, role FROM users WHERE email = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user_row = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            // Verify password hash using password_verify() (Ch7 Slide 13)
            if ($user_row && password_verify($password, $user_row['password'])) {
                // Regenerate session ID for security against session fixation
                session_regenerate_id(true);

                // Set session variables (Ch6 Slide 25)
                $_SESSION['user_id'] = $user_row['id'];
                $_SESSION['user_name'] = $user_row['full_name'];
                $_SESSION['user_email'] = $user_row['email'];
                $_SESSION['user_role'] = $user_row['role'];

                // Check for saved target URL from checkout/manager protection
                if (!empty($_SESSION['after_login_redirect'])) {
                    $target = $_SESSION['after_login_redirect'];
                    unset($_SESSION['after_login_redirect']);
                    header("Location: " . $target);
                    exit();
                }

                // Redirect based on role
                if ($user_row['role'] === 'manager') {
                    header("Location: manage_books.php");
                } else {
                    header("Location: index.php");
                }
                exit();
            } else {
                $error = "Invalid email address or password. Please try again.";
            }
        } else {
            $error = "Database query failed: " . mysqli_error($conn);
        }
    }
}

include "includes/header.php";
?>

<div class="form-container-card" style="max-width: 500px;">
    <div class="form-header">
        <h2>🔑 Account Login</h2>
        <p>Sign in to your account as a Customer or Bookstore Manager.</p>
    </div>

    <!-- Status Messages -->
    <?php if ($info_message): ?>
        <div class="alert alert-warning">
            <div><?php echo htmlspecialchars($info_message); ?></div>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <div><?php echo htmlspecialchars($error); ?></div>
        </div>
    <?php endif; ?>

    <!-- Login Form -->
    <form method="POST" action="login.php">
        <div class="form-group">
            <label for="email">Email Address <span style="color: var(--danger);">*</span></label>
            <input 
                type="email" 
                id="email" 
                name="email" 
                class="form-control" 
                placeholder="e.g., manager@bookstore.com" 
                value="<?php echo htmlspecialchars($email); ?>" 
                required
            >
        </div>

        <div class="form-group">
            <label for="password">Password <span style="color: var(--danger);">*</span></label>
            <input 
                type="password" 
                id="password" 
                name="password" 
                class="form-control" 
                placeholder="Enter your password" 
                required
            >
        </div>

        <div class="form-buttons" style="justify-content: space-between; align-items: center;">
            <button type="submit" class="btn btn-primary" style="flex: 1;">
                Log In
            </button>
        </div>
        
        <div style="margin-top: 1rem; text-align: center; font-size: 0.88rem;">
            New customer? <a href="register.php">Create an account here</a>
        </div>
    </form>
</div>

<?php
if ($conn) {
    close_db_connection($conn);
}
include "includes/footer.php";
?>
