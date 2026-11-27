<?php
/**
 * ====================================================================
 * 315 COMP - Web Programming | Mini Project 2: Online Bookstore
 * College of Engineering & Computer Science - Jazan University
 * ====================================================================
 * File: order_success.php
 * Description: Order Confirmation & Receipt Page.
 * Displays invoice breakdown for the newly placed order.
 * ====================================================================
 */

require_once "config/db.php";
require_once "includes/auth.php";

require_login();

$page_title = "Order Confirmation";
$active_page = "my_orders";
$user = current_user();

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($order_id <= 0) {
    header("Location: index.php");
    exit();
}

$order = null;
$items = [];

if ($conn) {
    // Ensure customer can only view their own order (or manager can view any)
    $sql = "SELECT o.id, o.user_id, o.total_amount, o.status, o.created_at, u.full_name, u.email 
            FROM orders o 
            JOIN users u ON o.user_id = u.id 
            WHERE o.id = ?";
    
    // Add user check unless user is a manager
    if (!is_manager()) {
        $sql .= " AND o.user_id = " . (int)$user['id'];
    }

    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $order_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $order = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
    }

    if ($order) {
        $item_stmt = mysqli_prepare($conn, "SELECT book_title, quantity, unit_price, subtotal FROM order_items WHERE order_id = ?");
        if ($item_stmt) {
            mysqli_stmt_bind_param($item_stmt, "i", $order_id);
            mysqli_stmt_execute($item_stmt);
            $item_res = mysqli_stmt_get_result($item_stmt);
            while ($row = mysqli_fetch_assoc($item_res)) {
                $items[] = $row;
            }
            mysqli_stmt_close($item_stmt);
        }
    }
}

if (!$order) {
    header("Location: index.php");
    exit();
}

include "includes/header.php";
?>

<div style="max-width: 750px; margin: 0 auto;">
    <div class="alert alert-success" style="padding: 1.5rem; text-align: center;">
        <h2 style="color: #065f46; margin-bottom: 0.4rem;">🎉 Order Placed Successfully!</h2>
        <p>Thank you for your purchase. Your order has been recorded in the database and stock has been updated.</p>
    </div>

    <!-- Receipt / Invoice Card -->
    <div class="table-card" style="padding: 2rem;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 1px solid var(--border); padding-bottom: 1.25rem; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h3 style="font-size: 1.4rem;">Invoice #ORD-<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></h3>
                <div style="color: var(--text-muted); font-size: 0.88rem; margin-top: 0.2rem;">
                    Date: <?php echo date("F j, Y, g:i a", strtotime($order['created_at'])); ?>
                </div>
            </div>
            <div>
                <span class="status-badge status-completed">
                    ● <?php echo htmlspecialchars($order['status']); ?>
                </span>
            </div>
        </div>

        <div style="margin-bottom: 1.5rem; font-size: 0.92rem;">
            <strong>Customer:</strong> <?php echo htmlspecialchars($order['full_name']); ?> (<?php echo htmlspecialchars($order['email']); ?>)
        </div>

        <!-- Items Table -->
        <table class="custom-table" style="margin-bottom: 1.5rem;">
            <thead>
                <tr>
                    <th>Item Description</th>
                    <th style="width: 100px; text-align: center;">Qty</th>
                    <th style="width: 120px; text-align: right;">Unit Price</th>
                    <th style="width: 120px; text-align: right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($item['book_title']); ?></strong></td>
                        <td style="text-align: center;"><?php echo (int)$item['quantity']; ?></td>
                        <td style="text-align: right; color: var(--text-muted);">$<?php echo number_format((float)$item['unit_price'], 2); ?></td>
                        <td style="text-align: right; font-weight: 700;">$<?php echo number_format((float)$item['subtotal'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="background: #f8fafc; font-size: 1.15rem;">
                    <td colspan="3" style="text-align: right; font-weight: 700;">Total Paid:</td>
                    <td style="text-align: right; font-weight: 800; color: var(--success);">$<?php echo number_format((float)$order['total_amount'], 2); ?></td>
                </tr>
            </tfoot>
        </table>

        <!-- Navigation Actions -->
        <div style="display: flex; gap: 0.75rem; justify-content: flex-end; flex-wrap: wrap;">
            <a href="index.php" class="btn btn-secondary">
                ← Back to Catalog
            </a>
            <a href="my_orders.php" class="btn btn-primary">
                📦 View All My Orders
            </a>
        </div>
    </div>
</div>

<?php
if ($conn) {
    close_db_connection($conn);
}
include "includes/footer.php";
?>
