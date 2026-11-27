<?php
/**
 * ====================================================================
 * 315 COMP - Web Programming | Mini Project 2: Online Bookstore
 * College of Engineering & Computer Science - Jazan University
 * ====================================================================
 * File: register.php
 * Description: Customer Registration Page.
 * Features:
 *   - Input validation (valid email, password length >= 6, matching confirmation)
 *   - Duplicate email prevention via prepared statement
 *   - Secure password hashing with password_hash() (Ch7 Slide 13)
 *   - Auto-login upon successful registration
 * ====================================================================
 */

require_once "config/db.php";
require_once "includes/auth.php";

require_guest();

$page_title = "Register";
$active_page = "register";

$full_name = "";
$email = "";
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : "";
    $email = isset($_POST['email']) ? trim($_POST['email']) : "";
    $password = isset($_POST['password']) ? $_POST['password'] : "";
    $password_confirm = isset($_POST['password_confirm']) ? $_POST['password_confirm'] : "";

    // Validation checks
    if ($full_name === "") {
        $errors[] = "Full Name is required.";
    }

    if ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "A valid email address is required.";
    }

    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    }

    if ($password !== $password_confirm) {
        $errors[] = "Password and confirmation do not match.";
    }

    if (!$conn) {
        $errors[] = "Database connection is not available.";
    }

    // Check for duplicate email
    if (empty($errors)) {
        $check_stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
        if ($check_stmt) {
            mysqli_stmt_bind_param($check_stmt, "s", $email);
            mysqli_stmt_execute($check_stmt);
            $check_res = mysqli_stmt_get_result($check_stmt);
            if (mysqli_fetch_assoc($check_res)) {
                $errors[] = "An account with this email address already exists. Please log in.";
            }
            mysqli_stmt_close($check_stmt);
        }
    }

    // Insert new customer if no errors
    if (empty($errors)) {
        // Hash password with bcrypt (Ch7 Slide 13)
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $role = "user"; // Standard customer role

        $insert_stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)");
        if ($insert_stmt) {
            mysqli_stmt_bind_param($insert_stmt, "ssss", $full_name, $email, $hashed_password, $role);
            if (mysqli_stmt_execute($insert_stmt)) {
                $new_user_id = mysqli_insert_id($conn);
                mysqli_stmt_close($insert_stmt);

                // Auto-login newly registered customer
                session_regenerate_id(true);
                $_SESSION['user_id'] = $new_user_id;
                $_SESSION['user_name'] = $full_name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role'] = $role;

                header("Location: index.php?msg=welcome");
                exit();
            } else {
                $errors[] = "Registration failed: " . mysqli_stmt_error($insert_stmt);
                mysqli_stmt_close($insert_stmt);
            }
        } else {
            $errors[] = "Database query preparation failed: " . mysqli_error($conn);
        }
    }
}

include "includes/header.php";
?>

<div class="form-container-card" style="max-width: 540px;">
    <div class="form-header">
        <h2>📝 Create Customer Account</h2>
        <p>Register as a student or customer to purchase books and track your orders.</p>
    </div>

    <!-- Error Messages -->
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <div>
                <div class="alert-title">⚠️ Please fix the following errors:</div>
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?php echo htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <!-- Registration Form -->
    <form method="POST" action="register.php">
        <div class="form-group">
            <label for="full_name">Full Name <span style="color: var(--danger);">*</span></label>
            <input 
                type="text" 
                id="full_name" 
                name="full_name" 
                class="form-control" 
                placeholder="e.g., Ali Ahmed" 
                value="<?php echo htmlspecialchars($full_name); ?>" 
                required
            >
        </div>

        <div class="form-group">
            <label for="email">Email Address <span style="color: var(--danger);">*</span></label>
            <input 
                type="email" 
                id="email" 
                name="email" 
                class="form-control" 
                placeholder="e.g., student@jazanu.edu.sa" 
                value="<?php echo htmlspecialchars($email); ?>" 
                required
            >
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="password">Password <span style="color: var(--danger);">*</span></label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    class="form-control" 
                    placeholder="Min 6 characters" 
                    required
                >
            </div>

            <div class="form-group">
                <label for="password_confirm">Confirm Password <span style="color: var(--danger);">*</span></label>
                <input 
                    type="password" 
                    id="password_confirm" 
                    name="password_confirm" 
                    class="form-control" 
                    placeholder="Re-enter password" 
                    required
                >
            </div>
        </div>

        <div class="form-buttons">
            <button type="submit" class="btn btn-primary" style="flex: 1;">
                Complete Registration
            </button>
        </div>

        <div style="margin-top: 1rem; text-align: center; font-size: 0.88rem;">
            Already have an account? <a href="login.php">Log in here</a>
        </div>
    </form>
</div>

<?php
if ($conn) {
    close_db_connection($conn);
}
include "includes/footer.php";
?>
