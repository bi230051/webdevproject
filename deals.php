<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/site-layout.php';
require_once __DIR__ . '/includes/storefront-helpers.php';

/*
 * Toggle $dealsOnly with your team:
 *   false = full catalog ("All Coffee & Gear") matching the catalog wireframe
 *   true  = only items with a sale_price
 */
$dealsOnly = false;

const DEALS_PER_PAGE = 9;
const DEALS_PRICE_CEILING = 150;

function deals_url(array $overrides = []): string
{
    $query = array_merge($_GET, $overrides);
    foreach ($query as $key => $value) {
        if ($value === null || $value === '' || $value === []) {
            unset($query[$key]);
        }
    }
    $queryString = http_build_query($query);
    return 'deals.php' . ($queryString !== '' ? '?' . $queryString : '');
}

function deals_choices(string $key, array $allowed): array
{
    $raw = $_GET[$key] ?? [];
    if (!is_array($raw)) {
        $raw = [$raw];
    }
    return array_values(array_intersect($allowed, array_filter($raw, 'is_string')));
}

$searchQuery = $_GET['q'] ?? '';
$searchQuery = is_string($searchQuery) ? trim(mb_substr($searchQuery, 0, 100)) : '';

// ---- Add to cart (PRG pattern) ----
if (is_post() && post('action') === 'add_to_cart') {
    check_csrf();
    [$added, $message] = sf_cart_add((string)post('product_id'));
    $_SESSION[$added ? 'shop_flash_ok' : 'shop_flash_err'] = $message;
    redirect(deals_url() . '#catalog');
}

$flashOk = $_SESSION['shop_flash_ok'] ?? '';
$flashErr = $_SESSION['shop_flash_err'] ?? '';
unset($_SESSION['shop_flash_ok'], $_SESSION['shop_flash_err']);

$cartUrl = is_file(__DIR__ . '/shop/cart.php') ? 'shop/cart.php' : 'shop/checkout.php';

$categoryKeywords = [
    'Whole Bean' => ['whole bean', 'beans'],
    'Ground' => ['ground'],
    'Brewing Gear' => ['gear', 'kettle', 'dripper', 'ceramic', 'carafe', 'scale', 'filter', 'grinder'],
    'Bundles' => ['bundle', 'trio', 'box'],
];
$roastOptions = ['Light', 'Medium', 'Dark'];

$categories = deals_choices('category', array_keys($categoryKeywords));
$roasts = deals_choices('roast', $roastOptions);

$maxPrice = filter_var($_GET['max_price'] ?? '', FILTER_VALIDATE_INT);
if ($maxPrice === false || $maxPrice < 0 || $maxPrice > DEALS_PRICE_CEILING) {
    $maxPrice = DEALS_PRICE_CEILING;
}

$current = 'COALESCE(sale_price, price)';
$sortOrders = [
    'name_asc' => 'name ASC, id ASC',
    'price_asc' => "$current ASC, id ASC",
    'price_desc' => "$current DESC, id ASC",
    'newest' => 'created_at DESC, id DESC',
];
$sort = $_GET['sort'] ?? '';
if (!is_string($sort) || !isset($sortOrders[$sort])) {
    $sort = 'name_asc';
}

$where = ['is_active = TRUE', "$current <= ?"];
$params = [$maxPrice];
if ($dealsOnly) {
    $where[] = 'sale_price IS NOT NULL';
}

if ($searchQuery !== '') {
    $where[] = "LOWER(CONCAT_WS(' ', category, name, description)) LIKE ?";
    $params[] = '%' . mb_strtolower($searchQuery) . '%';
}

$text = "LOWER(CONCAT_WS(' ', category, name, description))";
if ($categories) {
    $likes = [];
    foreach ($categories as $category) {
        foreach ($categoryKeywords[$category] as $keyword) {
            $likes[] = "$text LIKE ?";
            $params[] = '%' . $keyword . '%';
        }
    }
    $where[] = '(' . implode(' OR ', $likes) . ')';
}
if ($roasts) {
    $likes = [];
    foreach ($roasts as $roast) {
        $likes[] = "$text LIKE ?";
        $params[] = '%' . strtolower($roast) . ' roast%';
    }
    $where[] = '(' . implode(' OR ', $likes) . ')';
}
$whereSql = implode(' AND ', $where);

$countQuery = db()->prepare("SELECT COUNT(*) FROM products WHERE $whereSql");
$countQuery->execute($params);
$totalItems = (int)$countQuery->fetchColumn();

$totalPages = max(1, (int)ceil($totalItems / DEALS_PER_PAGE));
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$page = min($page, $totalPages);
$offset = ($page - 1) * DEALS_PER_PAGE;

$listQuery = db()->prepare(
    "SELECT id, name, description, category, price, sale_price, stock, image_path
     FROM products
     WHERE $whereSql
     ORDER BY {$sortOrders[$sort]}
     LIMIT " . DEALS_PER_PAGE . ' OFFSET ' . (int)$offset
);
$listQuery->execute($params);
$products = $listQuery->fetchAll();

$featuredIds = array_map(
    'intval',
    db()->query('SELECT id FROM products WHERE is_active = TRUE AND is_featured = TRUE ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN)
);
$newestIds = array_map(
    'intval',
    db()->query('SELECT id FROM products WHERE is_active = TRUE ORDER BY created_at DESC, id DESC LIMIT 3')->fetchAll(PDO::FETCH_COLUMN)
);

$pageTitle = $dealsOnly ? 'Deals' : 'All Coffee & Gear';
$crumbLabel = $dealsOnly ? 'Deals' : 'Shop';

page_start($pageTitle);
?>

<div class="shop-wrap">
    <nav class="shop-crumb" aria-label="Breadcrumb"><a href="index.php">Home</a> / <?= h($crumbLabel) ?></nav>

    <div class="shop-top">
        <div>
            <h1 class="shop-title"><?= h($pageTitle) ?></h1>
            <p class="shop-count">
                <?php if ($totalItems === 0): ?>
                    Showing 0 items
                <?php else: ?>
                    Showing <?= $offset + 1 ?>&ndash;<?= min($offset + DEALS_PER_PAGE, $totalItems) ?> of <?= $totalItems ?> items
                <?php endif; ?>
            </p>
        </div>

        <div class="shop-sort-box">
            <form method="get" action="deals.php" class="shop-sort-form">
                <?php foreach ($categories as $category): ?>
                    <input type="hidden" name="category[]" value="<?= h($category) ?>">
                <?php endforeach; ?>
                <?php foreach ($roasts as $roast): ?>
                    <input type="hidden" name="roast[]" value="<?= h($roast) ?>">
                <?php endforeach; ?>
                <input type="hidden" name="max_price" value="<?= (int)$maxPrice ?>">
                <input type="hidden" name="q" value="<?= h($searchQuery) ?>">

                <label for="sortSelect" class="shop-sort-label">Sort by</label>
                <select id="sortSelect" name="sort" class="shop-sort-select" onchange="this.form.submit()">
                    <option value="name_asc"<?= $sort === 'name_asc' ? ' selected' : '' ?>>Name: A to Z</option>
                    <option value="price_asc"<?= $sort === 'price_asc' ? ' selected' : '' ?>>Price: Low to high</option>
                    <option value="price_desc"<?= $sort === 'price_desc' ? ' selected' : '' ?>>Price: High to low</option>
                    <option value="newest"<?= $sort === 'newest' ? ' selected' : '' ?>>Newest</option>
                </select>
                <noscript><button type="submit" class="shop-apply-btn">Sort</button></noscript>
            </form>

            <div class="shop-quick-sort">
                <a href="<?= h(deals_url(['sort' => $sort === 'price_asc' ? 'price_desc' : 'price_asc', 'page' => null])) ?>"
                   class="<?= in_array($sort, ['price_asc', 'price_desc'], true) ? 'is-active' : '' ?>">Price &uarr;&darr;</a>
                &middot;
                <a href="<?= h(deals_url(['sort' => 'name_asc', 'page' => null])) ?>"
                   class="<?= $sort === 'name_asc' ? 'is-active' : '' ?>">Name: A to Z</a>
                &middot;
                <a href="<?= h(deals_url(['sort' => 'newest', 'page' => null])) ?>"
                   class="<?= $sort === 'newest' ? 'is-active' : '' ?>">Newest</a>
            </div>
        </div>
    </div>

    <div class="shop-main">
        <aside>
            <div class="shop-filter-head">
                <h2>Filters</h2>
                <a href="deals.php">Reset</a>
            </div>

            <form method="get" action="deals.php">
                <input type="hidden" name="sort" value="<?= h($sort) ?>">

                <div class="shop-group">
                    <label for="productSearch" class="shop-group-title">Search products</label>
                    <input id="productSearch" type="search" name="q" maxlength="100" value="<?= h($searchQuery) ?>" placeholder="Coffee, roast, or gear">
                </div>

                <div class="shop-group">
                    <p class="shop-group-title">Category</p>
                    <?php foreach (array_keys($categoryKeywords) as $option): ?>
                        <label class="shop-check">
                            <input type="checkbox" name="category[]" value="<?= h($option) ?>"<?= in_array($option, $categories, true) ? ' checked' : '' ?>>
                            <span><?= h($option) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div class="shop-group">
                    <p class="shop-group-title">Roast level</p>
                    <?php foreach ($roastOptions as $option): ?>
                        <label class="shop-check">
                            <input type="checkbox" name="roast[]" value="<?= h($option) ?>"<?= in_array($option, $roasts, true) ? ' checked' : '' ?>>
                            <span><?= h($option) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div class="shop-group shop-group-last">
                    <label for="priceRange" class="shop-group-title">Price range</label>
                    <input type="range" id="priceRange" name="max_price" class="shop-range"
                           min="0" max="<?= DEALS_PRICE_CEILING ?>" step="1" value="<?= (int)$maxPrice ?>"
                           oninput="document.getElementById('maxPriceValue').textContent = 'RM ' + this.value">
                    <div class="shop-range-row">
                        <span>RM 0</span>
                        <span id="maxPriceValue">RM <?= (int)$maxPrice ?></span>
                    </div>
                </div>

                <button type="submit" class="shop-apply-btn">Apply filters</button>

                <p class="shop-filter-note">
                    <strong>Find your next favorite.</strong><br>
                    Use the filters to narrow by roast, format, and price.
                </p>
            </form>
        </aside>

        <div id="catalog">
            <?php if ($flashOk !== ''): ?>
                <p class="sf-alert sf-alert-ok" role="status"><?= h($flashOk) ?> <a href="<?= h($cartUrl) ?>">View cart</a></p>
            <?php endif; ?>
            <?php if ($flashErr !== ''): ?>
                <p class="sf-alert sf-alert-err" role="alert"><?= h($flashErr) ?></p>
            <?php endif; ?>

            <?php if (!$products): ?>
                <p class="shop-count">No products match these filters. <a href="deals.php">Reset filters</a> to see everything.</p>
            <?php else: ?>
                <div class="shop-grid">
                    <?php foreach ($products as $product): ?>
                        <?php
                        $productId = (int)$product['id'];
                        $stock = (int)$product['stock'];
                        $onSale = $product['sale_price'] !== null;
                        $percentOff = $onSale ? (int)round((1 - (float)$product['sale_price'] / (float)$product['price']) * 100) : 0;
                        $image = sf_image($product['image_path']);
                        $isNewest = in_array($productId, $newestIds, true);
                        $isFeatured = in_array($productId, $featuredIds, true);
                        ?>
                        <article class="sf-card">
                            <div class="sf-card-media">
                                <span class="sf-badge"><?= h(sf_stock_label($stock)) ?></span>
                                <?php if ($onSale && $percentOff > 0): ?><span class="sf-tag-sale">-<?= $percentOff ?>%</span><?php endif; ?>
                                <?php if ($image !== ''): ?>
                                    <img src="<?= h($image) ?>" alt="<?= h($product['name']) ?>" loading="lazy">
                                <?php else: ?>
                                    <span>Coffee bag image</span>
                                <?php endif; ?>
                            </div>

                            <div class="sf-card-title-row">
                                <h2 class="sf-card-title"><?= h($product['name']) ?></h2>
                                <?php if ($isNewest): ?>
                                    <span class="sf-tag-green">Newest</span>
                                <?php elseif ($isFeatured): ?>
                                    <span class="sf-tag-green">Featured</span>
                                <?php endif; ?>
                            </div>
                            <p class="sf-card-sub"><?= h(sf_excerpt($product['description'], 45)) ?></p>

                            <div class="sf-card-foot">
                                <span class="sf-price">
                                    <?php if ($onSale): ?><s><?= h(sf_money($product['price'])) ?></s><?php endif; ?>
                                    <?= h(sf_money($product['sale_price'] ?? $product['price'])) ?>
                                </span>
                                <?php if ($stock > 0): ?>
                                    <form method="post" class="sf-inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="add_to_cart">
                                        <input type="hidden" name="product_id" value="<?= $productId ?>">
                                        <button type="submit" class="sf-btn-add">Add to Cart</button>
                                    </form>
                                <?php else: ?>
                                    <button type="button" class="sf-btn-add" disabled>Out of stock</button>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <nav class="shop-pager" aria-label="Pagination">
                <span class="shop-page-info">Page <?= $page ?> of <?= $totalPages ?></span>
                <div class="shop-page-links">
                    <?php if ($page > 1): ?>
                        <a class="shop-page-link" href="<?= h(deals_url(['page' => $page - 1]) . '#catalog') ?>" aria-label="Previous page">&lsaquo;</a>
                    <?php else: ?>
                        <span class="shop-page-link is-disabled" aria-hidden="true">&lsaquo;</span>
                    <?php endif; ?>

                    <?php for ($number = 1; $number <= $totalPages; $number++): ?>
                        <a class="shop-page-link<?= $number === $page ? ' is-current' : '' ?>"
                           href="<?= h(deals_url(['page' => $number]) . '#catalog') ?>"
                           <?= $number === $page ? 'aria-current="page"' : '' ?>><?= $number ?></a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a class="shop-page-link" href="<?= h(deals_url(['page' => $page + 1]) . '#catalog') ?>" aria-label="Next page">&rsaquo;</a>
                    <?php else: ?>
                        <span class="shop-page-link is-disabled" aria-hidden="true">&rsaquo;</span>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </div>
</div>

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
                    <li><a href="deals.php">Shop all coffee</a></li>
                    <li><a href="deals.php?category%5B%5D=Brewing+Gear">Brewing gear</a></li>
                    <li><a href="faq.php">FAQ &amp; Shipping</a></li>
                    <li><a href="index.php#brew-guides">Brew guides</a></li>
                    <li><a href="about.php">Our story</a></li>
                </ul>
            </div>

            <div>
                <h3 class="sf-footer-heading">Store hours</h3>
                <p class="sf-footer-hours">Opening hours to be confirmed.</p>
                <p class="sf-footer-hours"><a href="contact.php">Locations &amp; contact</a></p>
            </div>

            <div>
                <h3 class="sf-footer-heading">Questions about your order?</h3>
                <p class="sf-footer-copy">Send our team a message and we’ll get back to you.</p>
                <a class="sf-btn sf-btn-dark" href="contact.php">Contact us</a>
            </div>
        </div>

        <div class="sf-footer-bottom">
            <span>&copy; 2026 Coffee / Co. All rights reserved.</span>
            <span>Fresh coffee, everyday rituals.</span>
        </div>
    </div>
</footer>
<?php page_end(); ?>
