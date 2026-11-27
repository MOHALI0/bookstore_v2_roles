<?php
/**
 * ====================================================================
 * 315 COMP - Web Programming | Mini Project 2: Online Bookstore
 * College of Engineering & Computer Science - Jazan University
 * ====================================================================
 * File: my_orders.php
 * Description: Customer Personal Orders History Page.
 * Displays all past purchases made by the currently logged-in customer.
 * ====================================================================
 */

require_once "config/db.php";
require_once "includes/auth.php";

require_login();

$page_title = "My Orders";
$active_page = "my_orders";
$user = current_user();

$orders = [];

if ($conn) {
    $user_id = $user['id'];
    $sql = "SELECT id, total_amount, status, created_at FROM orders WHERE user_id = ? ORDER BY id DESC";
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        while ($order_row = mysqli_fetch_assoc($result)) {
            $order_id = $order_row['id'];
            $items = [];

            // Retrieve line items for each order
            $item_stmt = mysqli_prepare($conn, "SELECT book_title, quantity, unit_price, subtotal FROM order_items WHERE order_id = ?");
            if ($item_stmt) {
                mysqli_stmt_bind_param($item_stmt, "i", $order_id);
                mysqli_stmt_execute($item_stmt);
                $item_res = mysqli_stmt_get_result($item_stmt);
                while ($i_row = mysqli_fetch_assoc($item_res)) {
                    $items[] = $i_row;
                }
                mysqli_stmt_close($item_stmt);
            }

            $order_row['items'] = $items;
            $orders[] = $order_row;
        }
        mysqli_stmt_close($stmt);
    }
}

include "includes/header.php";
?>

<div class="catalog-header-bar">
    <div>
        <h2>📦 My Order History</h2>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 0.2rem;">
            Here are all textbook orders placed from your customer account.
        </p>
    </div>
    <a href="index.php" class="btn btn-primary btn-sm">
        🛒 Browse More Books
    </a>
</div>

<?php if (empty($orders)): ?>
    <div class="empty-state">
        <h3>No past orders found</h3>
        <p>You haven't purchased any books yet. Check out our catalog to make your first order!</p>
        <div style="margin-top: 1rem;">
            <a href="index.php" class="btn btn-primary btn-sm">Browse Catalog</a>
        </div>
    </div>
<?php else: ?>
    <?php foreach ($orders as $order): ?>
        <div class="table-card" style="margin-bottom: 2rem;">
            <!-- Order Header -->
            <div style="padding: 1rem 1.5rem; background: #f8fafc; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                <div>
                    <span style="font-weight: 700; font-size: 1.05rem;">
                        Order #ORD-<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?>
                    </span>
                    <span style="color: var(--text-muted); font-size: 0.85rem; margin-left: 0.75rem;">
                        Placed on <?php echo date("M j, Y, g:i a", strtotime($order['created_at'])); ?>
                    </span>
                </div>
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <span class="status-badge status-completed">
                        ● <?php echo htmlspecialchars($order['status']); ?>
                    </span>
                    <strong style="color: var(--success); font-size: 1.1rem;">
                        $<?php echo number_format((float)$order['total_amount'], 2); ?>
                    </strong>
                </div>
            </div>

            <!-- Items Table -->
            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Book Title</th>
                            <th style="width: 100px; text-align: center;">Qty</th>
                            <th style="width: 130px; text-align: right;">Unit Price</th>
                            <th style="width: 130px; text-align: right;">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order['items'] as $item): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($item['book_title']); ?></strong></td>
                                <td style="text-align: center;"><?php echo (int)$item['quantity']; ?></td>
                                <td style="text-align: right; color: var(--text-muted);">
                                    $<?php echo number_format((float)$item['unit_price'], 2); ?>
                                </td>
                                <td style="text-align: right; font-weight: 700;">
                                    $<?php echo number_format((float)$item['subtotal'], 2); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php
if ($conn) {
    close_db_connection($conn);
}
include "includes/footer.php";
?>
