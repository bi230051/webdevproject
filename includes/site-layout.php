<?php
declare(strict_types=1);

function page_start(string $title, string $root = '', bool $showHeading = true): void
{
    global $pageRoot;
    $pageRoot = $root;

    $cartCount = 0;
    if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $qty) {
            $cartCount += max(0, (int)$qty);
        }
    }

    $currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $scriptPath = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $isAdminPage = preg_match('~(?:^|/)admin(?:/|$)~', $scriptPath) === 1;
    $isAdminContext = $isAdminPage || ($_SESSION['role'] ?? '') === 'admin';
    $pageClass = match (true) {
        $currentScript === 'login.php' => 'portal-account-page',
        $isAdminPage && ($currentScript === 'products.php' || $currentScript === 'orders.php') => 'portal-admin-page',
        $currentScript === 'checkout.php' => 'portal-checkout-page',
        $currentScript === 'orders.php' => 'portal-orders-page',
        default => '',
    };
    $cartHref = is_file(__DIR__ . '/../shop/cart.php')
        ? $root . 'shop/cart.php'
        : $root . 'shop/checkout.php';
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> | Coffee / Co.</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= h($root) ?>assets/css/base.css">
    <link rel="stylesheet" href="<?= h($root) ?>assets/css/storefront.css">
    <?php if ($pageClass !== ''): ?><link rel="stylesheet" href="<?= h($root) ?>assets/css/portal.css"><?php endif; ?>
</head>
<body<?= $pageClass !== '' ? ' class="' . h($pageClass) . '"' : '' ?>>
<header class="sf-header">
    <nav class="sf-nav" aria-label="Main navigation">
        <a href="<?= h($root) ?>index.php" class="sf-brand">COFFEE / CO.</a>

        <div class="sf-nav-center">
            <?php if ($isAdminPage): ?>
                <a href="<?= h($root) ?>admin/products.php" class="sf-nav-link<?= $currentScript === 'products.php' ? ' is-active' : '' ?>">Products</a>
                <a href="<?= h($root) ?>admin/orders.php" class="sf-nav-link<?= $currentScript === 'orders.php' ? ' is-active' : '' ?>">Orders</a>
            <?php else: ?>
            <a href="<?= h($root) ?>index.php" class="sf-nav-link<?= $currentScript === 'index.php' ? ' is-active' : '' ?>">Home</a>
            <a href="<?= h($root) ?>deals.php" class="sf-nav-link<?= $currentScript === 'deals.php' ? ' is-active' : '' ?>">Shop</a>
            <a href="<?= h($root) ?>faq.php" class="sf-nav-link">FAQ &amp; Shipping</a>
            <a href="<?= h($root) ?>brew-guides.php" class="sf-nav-link<?= $currentScript === 'brew-guides.php' ? ' is-active' : '' ?>">Brew Guides</a>
            <a href="<?= h($root) ?>about.php" class="sf-nav-link<?= $currentScript === 'about.php' ? ' is-active' : '' ?>">Our Story</a>
            <a href="<?= h($root) ?>contact.php" class="sf-nav-link">Locations &amp; Contact</a>
            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                <a href="<?= h($root) ?>admin/products.php" class="sf-nav-link">Products</a>
                <a href="<?= h($root) ?>admin/orders.php" class="sf-nav-link">Orders</a>
            <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="sf-nav-right">
            <?php if (!$isAdminContext): ?>
                <a href="<?= h($root) ?>deals.php#productSearch" class="sf-nav-link"><svg class="sf-search-icon" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><circle cx="6.75" cy="6.75" r="4.75"></circle><path d="m10.25 10.25 3.5 3.5"></path></svg>Search</a>
            <?php endif; ?>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="<?= h($root) ?>login.php" class="sf-nav-link">Account / Login</a>
            <?php else: ?>
                <?php if (($_SESSION['role'] ?? '') !== 'admin'): ?><a href="<?= h($root) ?>shop/orders.php" class="sf-nav-link<?= $currentScript === 'orders.php' ? ' is-active' : '' ?>">My orders</a><?php endif; ?>
                <form method="post" action="<?= h($root) ?>login.php" class="sf-nav-logout">
                    <?= csrf_field() ?>
                    <button type="submit" name="action" value="logout" class="sf-nav-btn-text">Sign out</button>
                </form>
            <?php endif; ?>
            <?php if (!$isAdminContext): ?>
                <a href="<?= h($cartHref) ?>" class="sf-cart-pill">Cart (<?= $cartCount ?>)</a>
            <?php endif; ?>
        </div>
    </nav>
</header>
<main>
    <?php if ($showHeading): ?><h1><?= h($title) ?></h1><?php endif; ?>
    <?php
}

function page_end(bool $includeFooter = false): void
{
    global $pageRoot;
    $root = $pageRoot ?? '';
    echo '</main>';
    if ($includeFooter) {
        ?>
<footer class="sf-footer" id="locations-contact">
    <div class="sf-wrap">
        <div class="sf-footer-grid">
            <div>
                <p class="sf-footer-brand">COFFEE / CO.</p>
                <p class="sf-footer-copy">Good coffee. Everyday rituals.</p>
            </div>
            <div>
                <h3 class="sf-footer-heading">Quick links</h3>
                <ul class="sf-footer-list">
                    <li><a href="<?= h($root) ?>deals.php">Shop all coffee</a></li>
                    <li><a href="<?= h($root) ?>deals.php?category%5B%5D=Brewing+Gear">Brewing gear</a></li>
                    <li><a href="<?= h($root) ?>faq.php">FAQ &amp; Shipping</a></li>
                    <li><a href="<?= h($root) ?>brew-guides.php">Brew guides</a></li>
                    <li><a href="<?= h($root) ?>about.php">Our story</a></li>
                </ul>
            </div>
            <div>
                <h3 class="sf-footer-heading">Store hours</h3>
                <p class="sf-footer-hours">Opening hours to be confirmed.</p>
                <p class="sf-footer-hours"><a href="<?= h($root) ?>contact.php">Locations &amp; contact</a></p>
            </div>
            <div>
                <h3 class="sf-footer-heading">Questions about your order?</h3>
                <p class="sf-footer-copy">Send our team a message and we’ll get back to you.</p>
                <a class="sf-btn sf-btn-dark" href="<?= h($root) ?>contact.php">Contact us</a>
            </div>
        </div>
        <div class="sf-footer-bottom">
            <span>&copy; 2026 Coffee / Co. All rights reserved.</span>
            <span>Fresh coffee, everyday rituals.</span>
        </div>
    </div>
</footer>
        <?php
    }
    echo '</body></html>';
}
