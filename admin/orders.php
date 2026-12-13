<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/site-layout.php';
require_admin();

$statusLabels = [
    'pending' => 'Received',
    'processing' => 'Being prepared',
    'shipped' => 'Ready for pickup',
    'delivered' => 'Collected',
    'cancelled' => 'Cancelled',
];

$filterStatus = trim((string)($_GET['status'] ?? ''));
if ($filterStatus !== '' && !isset($statusLabels[$filterStatus])) {
    $filterStatus = '';
}

$error = '';
if (is_post()) {
    check_csrf();
    $action = post('action');
    $orderId = filter_var(post('order_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $newStatus = trim(post('status'));
    $returnFilter = trim(post('filter_status'));
    if ($action !== 'update_status' || $orderId === false || !isset($statusLabels[$newStatus])) {
        http_response_code(400);
        exit('Invalid order status request.');
    }

    $update = db()->prepare('UPDATE orders SET status = ? WHERE id = ?');
    $update->execute([$newStatus, $orderId]);

    $redirectUrl = 'orders.php';
    if ($returnFilter !== '' && isset($statusLabels[$returnFilter])) {
        $redirectUrl .= '?status=' . urlencode($returnFilter);
    }
    redirect($redirectUrl);
}

$connection = db();
$allOrders = $connection->query(
    'SELECT o.id, o.user_id, u.name AS account_name, u.email AS account_email,
            o.recipient, o.pickup_phone, o.shipping_address, o.total, o.status, o.created_at
     FROM orders o
     INNER JOIN users u ON u.id = o.user_id
     ORDER BY o.created_at DESC, o.id DESC'
)->fetchAll();

$totalOrders = count($allOrders);
$openOrders = 0;
$totalRevenueCents = 0;
foreach ($allOrders as $row) {
    if ($row['status'] !== 'delivered' && $row['status'] !== 'cancelled') {
        $openOrders++;
    }
    if ($row['status'] !== 'cancelled') {
        $totalRevenueCents += cents((string)$row['total']);
    }
}

$orders = $filterStatus === ''
    ? $allOrders
    : array_values(array_filter($allOrders, static fn(array $row): bool => $row['status'] === $filterStatus));

$itemsByOrder = [];
if ($orders) {
    $orderIds = array_map(static fn(array $order): int => (int)$order['id'], $orders);
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $itemsQuery = $connection->prepare(
        "SELECT order_id, product_name, unit_price, quantity FROM order_items
         WHERE order_id IN ($placeholders) ORDER BY id"
    );
    $itemsQuery->execute($orderIds);
    foreach ($itemsQuery->fetchAll() as $item) {
        $itemsByOrder[(int)$item['order_id']][] = $item;
    }
}

page_start('Admin orders', '../');
?>
<div class="portal-admin-intro">
    <p class="portal-eyebrow">ORDER MANAGEMENT</p>
    <p class="portal-page-lede">Track customer purchases, pickup details, and update order statuses.</p>
</div>

<section class="portal-admin-stats" aria-label="Orders summary">
    <article><span>Total orders</span><strong><?= $totalOrders ?></strong></article>
    <article><span>Open orders</span><strong><?= $openOrders ?></strong></article>
    <article><span>Total sales</span><strong>RM <?= number_format($totalRevenueCents / 100, 2) ?></strong></article>
</section>

<section class="portal-panel portal-inventory-panel">
    <div class="portal-panel-heading">
        <div>
            <p class="portal-eyebrow">CUSTOMER PURCHASES</p>
            <h2>All orders</h2>
        </div>
        <div class="portal-actions">
            <a class="portal-text-link<?= $filterStatus === '' ? ' is-active' : '' ?>" href="orders.php">All (<?= $totalOrders ?>)</a>
            <?php foreach ($statusLabels as $key => $label): ?>
                <a class="portal-text-link<?= $filterStatus === $key ? ' is-active' : '' ?>" href="orders.php?status=<?= h($key) ?>"><?= h($label) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (!$orders): ?>
        <p class="portal-page-lede">No orders found<?= $filterStatus !== '' ? ' for status "' . h($statusLabels[$filterStatus]) . '"' : '' ?>.</p>
    <?php else: ?>
        <div class="table-wrap portal-inventory-table">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Order</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Items</th>
                        <th scope="col">Total</th>
                        <th scope="col">Status</th>
                        <th scope="col">Update</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $order): ?>
                    <?php $orderItems = $itemsByOrder[(int)$order['id']] ?? []; ?>
                    <tr>
                        <th scope="row">
                            <div><strong>#<?= h($order['id']) ?></strong></div>
                            <div><small><?= h(date('j M Y, g:i A', strtotime((string)$order['created_at']))) ?></small></div>
                        </th>
                        <td>
                            <div><strong><?= h($order['account_name']) ?></strong></div>
                            <div><small><?= h($order['account_email']) ?></small></div>
                            <div><small>Pickup: <?= h($order['recipient']) ?><?= !empty($order['pickup_phone']) ? ' (' . h($order['pickup_phone']) . ')' : '' ?></small></div>
                            <?php if (!empty($order['shipping_address'])): ?>
                                <div><small><?= h($order['shipping_address']) ?></small></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!$orderItems): ?>
                                <small>No items recorded</small>
                            <?php else: ?>
                                <?php foreach ($orderItems as $item): ?>
                                    <div><?= h($item['product_name']) ?> &times; <?= h($item['quantity']) ?> <small>(RM <?= h($item['unit_price']) ?>)</small></div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </td>
                        <td><strong>RM <?= h($order['total']) ?></strong></td>
                        <td>
                            <span class="portal-status <?= $order['status'] === 'cancelled' ? 'is-archived' : 'is-active' ?>">
                                <?= h($statusLabels[$order['status']] ?? ucfirst((string)$order['status'])) ?>
                            </span>
                        </td>
                        <td>
                            <form method="post" action="orders.php" class="portal-actions">
                                <?= csrf_field() ?>
                                <input type="hidden" name="order_id" value="<?= h($order['id']) ?>">
                                <input type="hidden" name="filter_status" value="<?= h($filterStatus) ?>">
                                <select name="status" aria-label="Status for order #<?= h($order['id']) ?>">
                                    <?php foreach ($statusLabels as $key => $label): ?>
                                        <option value="<?= h($key) ?>" <?= $order['status'] === $key ? 'selected' : '' ?>><?= h($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="portal-archive-button" name="action" value="update_status">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php page_end(); ?>
