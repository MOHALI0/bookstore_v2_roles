<?php
/**
 * ====================================================================
 * 315 COMP - Web Programming | Mini Project 2: Online Bookstore
 * College of Engineering & Computer Science - Jazan University
 * ====================================================================
 * File: manage_users.php
 * Description: Manager-Only View Registered Users Page.
 * Features:
 *   - Strictly protected by require_manager()
 *   - Lists all registered system accounts (Managers and Customers)
 *   - Displays User ID, Full Name, Email, Role, and Registration Date
 * ====================================================================
 */

require_once "config/db.php";
require_once "includes/auth.php";

// Strict server-side Manager enforcement
require_manager();

$page_title = "Registered Users";
$active_page = "manage_users";

$users = [];
$manager_count = 0;
$customer_count = 0;

if ($conn) {
    $result = mysqli_query($conn, "SELECT id, full_name, email, role, created_at FROM users ORDER BY id ASC");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $users[] = $row;
            if ($row['role'] === 'manager') {
                $manager_count++;
            } else {
                $customer_count++;
            }
        }
    }
}

include "includes/header.php";
?>

<div class="catalog-header-bar">
    <div>
        <h2>👥 Registered System Users</h2>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 0.2rem;">
            List of all registered customer and staff accounts stored in the database.
        </p>
    </div>
    <div style="font-size: 0.9rem; color: var(--text-muted);">
        Total Accounts: <strong><?php echo count($users); ?></strong> 
        (<?php echo $manager_count; ?> Managers, <?php echo $customer_count; ?> Customers)
    </div>
</div>

<div class="table-card">
    <?php if (empty($users)): ?>
        <div class="empty-state">
            <h3>No users found</h3>
            <p>No user records are present in the database.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th style="width: 70px;">User ID</th>
                        <th>Full Name</th>
                        <th>Email Address</th>
                        <th style="width: 140px; text-align: center;">Role</th>
                        <th style="width: 190px;">Registered Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>#<?php echo (int)$u['id']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($u['full_name']); ?></strong>
                            </td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td style="text-align: center;">
                                <span class="user-badge <?php echo ($u['role'] === 'manager') ? 'role-manager' : 'role-user'; ?>">
                                    <?php echo ucfirst($u['role']); ?>
                                </span>
                            </td>
                            <td style="color: var(--text-muted); font-size: 0.88rem;">
                                <?php echo date("M j, Y, g:i a", strtotime($u['created_at'])); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php
if ($conn) {
    close_db_connection($conn);
}
include "includes/footer.php";
?>
