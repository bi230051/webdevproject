
<?php
 

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/site-layout.php';
require_once __DIR__ . '/../includes/storefront-helpers.php';

$productId = filter_var(
    $_GET['id'] ?? '',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$product = null;

if ($productId !== false) {
    $stmt = db()->prepare(
        'SELECT id, name, description, category, price, sale_price,
                stock, image_path
         FROM products
         WHERE id = ? AND is_active = TRUE
         LIMIT 1'
    );
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
}

if ($product && is_post()) {
    check_csrf();

    $quantity = filter_var(
        $_POST['quantity'] ?? 1,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 99]]
    );

    $quantity = $quantity === false ? 0 : $quantity;
    $availableStock = (int)$product['stock'];

    if ($availableStock <= 0) {
        $_SESSION['product_detail_flash'] = [
            'success' => false,
            'message' => 'Sorry, this product is out of stock.'
        ];
    } elseif ($quantity < 1 || $quantity > min($availableStock, 99)) {
        $_SESSION['product_detail_flash'] = [
            'success' => false,
            'message' => 'Please choose a valid quantity within the available stock.'
        ];
    } else {
        $added = 0;
        $message = '';

        for ($i = 0; $i < $quantity; $i++) {
            [$success, $message] = sf_cart_add((string)$product['id']);

            if (!$success) {
                break;
            }

            $added++;
        }

        if ($added === $quantity) {
            $_SESSION['product_detail_flash'] = [
                'success' => true,
                'message' => $added . ' × ' . $product['name'] . ' added to your cart.'
            ];
        } elseif ($added > 0) {
            $_SESSION['product_detail_flash'] = [
                'success' => false,
                'message' => $added . ' item(s) added. ' . $message
            ];
        } else {
            $_SESSION['product_detail_flash'] = [
                'success' => false,
                'message' => $message
            ];
        }
    }

    header('Location: product.php?id=' . (int)$product['id']);
    exit;
}

page_start('Product Details', '../', false);

$flash = $_SESSION['product_detail_flash'] ?? null;
unset($_SESSION['product_detail_flash']);
?>

<style>
.pd-page {
    max-width: 1160px;
    margin: 0 auto;
    padding: 36px 24px 80px;
    color: #29251f;
}

.pd-breadcrumb {
    margin-bottom: 28px;
    color: #82796e;
    font-size: 14px;
}

.pd-breadcrumb a {
    color: inherit;
    text-decoration: none;
}

.pd-breadcrumb a:hover {
    color: #755238;
}

.pd-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.05fr) minmax(0, .95fr);
    gap: 64px;
    align-items: start;
}

.pd-image-panel {
    min-height: 480px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border-radius: 18px;
    background: #f2eee8;
}

.pd-image {
    display: block;
    width: 100%;
    height: 480px;
    object-fit: cover;
}

.pd-image-placeholder {
    padding: 40px;
    color: #8a7c6d;
    text-align: center;
}

.pd-category {
    display: inline-block;
    margin: 4px 0 14px;
    padding: 7px 13px;
    border-radius: 30px;
    background: #eee7dc;
    color: #70563e;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.pd-title {
    margin: 0 0 18px;
    font-size: clamp(30px, 4vw, 43px);
    line-height: 1.15;
    letter-spacing: -1.3px;
}

.pd-description {
    margin: 0 0 25px;
    color: #756d63;
    font-size: 16px;
    line-height: 1.8;
}

.pd-price {
    display: flex;
    align-items: center;
    gap: 13px;
    margin: 0 0 22px;
}

.pd-current-price {
    color: #65462e;
    font-size: 30px;
    font-weight: 800;
}

.pd-old-price {
    color: #999087;
    font-size: 17px;
    text-decoration: line-through;
}

.pd-stock {
    margin: 0 0 25px;
    font-size: 14px;
    font-weight: 700;
}

.pd-stock.in-stock {
    color: #39764b;
}

.pd-stock.low-stock {
    color: #a66a20;
}

.pd-stock.out-of-stock {
    color: #b33d35;
}

.pd-divider {
    height: 1px;
    margin: 25px 0;
    border: 0;
    background: #e8e1d8;
}

.pd-form label {
    display: block;
    margin-bottom: 10px;
    font-size: 14px;
    font-weight: 700;
}

.pd-quantity {
    width: 100%;
    max-width: 120px;
    min-height: 46px;
    padding: 10px;
    border: 1px solid #d8d0c5;
    border-radius: 8px;
    background: #fff;
    font-size: 16px;
}

.pd-add-button {
    display: block;
    width: 100%;
    min-height: 54px;
    margin-top: 18px;
    border: 0;
    border-radius: 8px;
    background: #493522;
    color: #fff;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: background .2s, transform .2s;
}

.pd-add-button:hover {
    background: #705238;
    transform: translateY(-2px);
}

.pd-add-button:disabled {
    background: #aaa39b;
    cursor: not-allowed;
    transform: none;
}

.pd-message {
    margin-bottom: 25px;
    padding: 14px 17px;
    border-radius: 8px;
    font-size: 14px;
    line-height: 1.5;
}

.pd-message.success {
    background: #eaf4eb;
    color: #28643b;
}

.pd-message.error {
    background: #faecea;
    color: #a33a32;
}

.pd-back-link {
    display: inline-block;
    margin-top: 28px;
    color: #705238;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
}

.pd-back-link:hover {
    text-decoration: underline;
}

.pd-not-found {
    padding: 80px 20px;
    text-align: center;
}

.pd-not-found h2 {
    margin-bottom: 12px;
    font-size: 30px;
}

@media (max-width: 760px) {
    .pd-page {
        padding: 25px 17px 55px;
    }

    .pd-grid {
        grid-template-columns: 1fr;
        gap: 30px;
    }

    .pd-image-panel,
    .pd-image {
        min-height: 300px;
        height: 300px;
    }
}
</style>

<div class="pd-page">

    <div class="pd-breadcrumb">
        <a href="../index.php">Home</a>
        &nbsp; / &nbsp;
        <a href="../deals.php">Shop</a>
        &nbsp; / &nbsp;
        Product Details
    </div>

    <?php if (!$product): ?>

        <section class="pd-not-found">
            <h2>Product Not Found</h2>
            <p>This product may no longer be available.</p>
            <a class="pd-back-link" href="../deals.php">
                ← Return to Shop
            </a>
        </section>

    <?php else: ?>

        <?php
        $price = (float)$product['price'];
        $salePrice = $product['sale_price'] !== null
            ? (float)$product['sale_price']
            : null;

        $hasDiscount = $salePrice !== null && $salePrice < $price;
        $displayPrice = $hasDiscount ? $salePrice : $price;

        $stock = (int)$product['stock'];
        $stockLabel = sf_stock_label($stock);
        $stockClass = $stock <= 0
            ? 'out-of-stock'
            : ($stock <= 5 ? 'low-stock' : 'in-stock');

        $image = sf_image($product['image_path']);
        ?>

        <?php if ($flash): ?>
            <div class="pd-message <?= !empty($flash['success']) ? 'success' : 'error' ?>"
                 role="status">
                <?= h($flash['message']) ?>
            </div>
        <?php endif; ?>

        <section class="pd-grid">

            <div class="pd-image-panel">
                <?php if ($image !== ''): ?>
                    <img
                        class="pd-image"
                        src="../<?= h($image) ?>"
                        alt="<?= h($product['name']) ?>"
                    >
                <?php else: ?>
                    <div class="pd-image-placeholder">
                        <p>Product image unavailable</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="pd-information">

                <span class="pd-category">
                    <?= h($product['category']) ?>
                </span>

                <h1 class="pd-title">
                    <?= h($product['name']) ?>
                </h1>

                <p class="pd-description">
                    <?= nl2br(h($product['description'])) ?>
                </p>

                <div class="pd-price">
                    <span class="pd-current-price">
                        <?= h(sf_money($displayPrice)) ?>
                    </span>

                    <?php if ($hasDiscount): ?>
                        <span class="pd-old-price">
                            <?= h(sf_money($price)) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <p class="pd-stock <?= h($stockClass) ?>">
                    <?= h($stockLabel) ?>
                    <?php if ($stock > 0): ?>
                        · <?= $stock ?> available
                    <?php endif; ?>
                </p>

                <hr class="pd-divider">

                <form class="pd-form" method="post"
                      action="product.php?id=<?= (int)$product['id'] ?>">

                    <?= csrf_field() ?>

                    <label for="quantity">Quantity</label>

                    <input
                        class="pd-quantity"
                        type="number"
                        id="quantity"
                        name="quantity"
                        value="1"
                        min="1"
                        max="<?= min($stock, 99) ?>"
                        <?= $stock <= 0 ? 'disabled' : '' ?>
                        required
                    >

                    <button
                        class="pd-add-button"
                        type="submit"
                        <?= $stock <= 0 ? 'disabled' : '' ?>
                    >
                        <?= $stock <= 0 ? 'Out of Stock' : 'Add to Cart' ?>
                    </button>

                </form>

                <a class="pd-back-link" href="../deals.php">
                    ← Continue Shopping
                </a>

            </div>
        </section>

    <?php endif; ?>

</div>

<?php page_end(true); ?>
