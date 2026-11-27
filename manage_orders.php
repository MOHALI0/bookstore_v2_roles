<?php
/**
 * ====================================================================
 * 315 COMP - Web Programming | Mini Project 2: Online Bookstore
 * College of Engineering & Computer Science - Jazan University
 * ====================================================================
 * File: manage_orders.php
 * Description: Manager-Only View Customer Orders Page.
 * Features:
 *   - Strictly protected by require_manager()
 *   - Displays all orders placed by customers
 *   - Shows customer identity, line item breakdown, and revenue totals
 * ====================================================================
 */

require_once "config/db.php";
require_once "includes/auth.php";

require_manager();

$page_title = "Customer Orders";
$active_page = "manage_orders";

$orders = [];
$total_revenue = 0.0;

if ($conn) {
    $sql = "SELECT o.id, o.user_id, o.total_amount, o.status, o.created_at, u.full_name, u.email 
            FROM orders o 
            JOIN users u ON o.user_id = u.id 
            ORDER BY o.id DESC";
    $result = mysqli_query($conn, $sql);

    if ($result) {
        while ($order_row = mysqli_fetch_assoc($result)) {
            $order_id = $order_row['id'];
            $total_revenue += (float)$order_row['total_amount'];
            $items = [];

            // Query items for this order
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
    }
}

include "includes/header.php";
?>

<div class="catalog-header-bar">
    <div>
        <h2>📋 Customer Orders & Sales</h2>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 0.2rem;">
            Full history of all customer purchases, order items, and revenue.
        </p>
    </div>
    <div style="font-size: 0.95rem;">
        Total Orders: <strong><?php echo count($orders); ?></strong> | 
        Total Sales: <strong style="color: var(--success); font-size: 1.15rem;">$<?php echo number_format($total_revenue, 2); ?></strong>
    </div>
</div>

<?php if (empty($orders)): ?>
    <div class="empty-state">
        <h3>No customer orders placed yet</h3>
        <p>When customers purchase books through the checkout page, orders will be recorded here.</p>
    </div>
<?php else: ?>
    <?php foreach ($orders as $order): ?>
        <div class="table-card" style="margin-bottom: 2rem;">
            <!-- Order Header -->
            <div style="padding: 1.1rem 1.5rem; background: #f8fafc; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                <div>
                    <span style="font-size: 1.1rem; font-weight: 700;">
                        Order #ORD-<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?>
                    </span>
                    <span style="color: var(--text-muted); font-size: 0.88rem; margin-left: 0.75rem;">
                        Placed on <?php echo date("F j, Y, g:i a", strtotime($order['created_at'])); ?>
                    </span>
                    <div style="font-size: 0.88rem; color: var(--text-main); margin-top: 0.25rem;">
                        <strong>Customer:</strong> <?php echo htmlspecialchars($order['full_name']); ?> 
                        (<code><?php echo htmlspecialchars($order['email']); ?></code>)
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 1rem;">
                    <span class="status-badge status-completed">
                        ● <?php echo htmlspecialchars($order['status']); ?>
                    </span>
                    <strong style="font-size: 1.25rem; color: var(--success);">
                        $<?php echo number_format((float)$order['total_amount'], 2); ?>
                    </strong>
                </div>
            </div>

            <!-- Line Items Table -->
            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Book Title</th>
                            <th style="width: 100px; text-align: center;">Quantity</th>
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
