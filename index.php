<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/site-layout.php';
require_once __DIR__ . '/includes/storefront-helpers.php';

$shopUrl = 'deals.php';

// ---- Quick add (PRG pattern) ----
if (is_post() && post('action') === 'add_to_cart') {
    check_csrf();
    [$added, $message] = sf_cart_add((string)post('product_id'));
    $_SESSION[$added ? 'shop_flash_ok' : 'shop_flash_err'] = $message;
    redirect('index.php#featured-roasts');
}

$flashOk = $_SESSION['shop_flash_ok'] ?? '';
$flashErr = $_SESSION['shop_flash_err'] ?? '';
unset($_SESSION['shop_flash_ok'], $_SESSION['shop_flash_err']);

$cartUrl = is_file(__DIR__ . '/shop/cart.php') ? 'shop/cart.php' : 'shop/checkout.php';
$cartCount = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cartCount += max(0, (int)$qty);
    }
}

// ---- Featured products (up to 4 cards) ----
$featured = db()->query(
    'SELECT id, name, description, price, sale_price, stock, image_path
     FROM products
     WHERE is_active = TRUE AND is_featured = TRUE
     ORDER BY id ASC
     LIMIT 4'
)->fetchAll();

// ---- Media files ----
$heroImage = is_file(__DIR__ . '/assets/images/hero-coffee.jpg') ? 'assets/images/hero-coffee.jpg' : '';

$videoDiskPath = '';
$videoWebPath = '';
if (is_file(__DIR__ . '/js/videos/brewing-guide.mp4')) {
    $videoDiskPath = __DIR__ . '/js/videos/brewing-guide.mp4';
    $videoWebPath = 'js/videos/brewing-guide.mp4';
} elseif (is_file(__DIR__ . '/assets/videos/brewing-guide.mp4')) {
    $videoDiskPath = __DIR__ . '/assets/videos/brewing-guide.mp4';
    $videoWebPath = 'assets/videos/brewing-guide.mp4';
}
$videoPath = $videoDiskPath !== ''
    ? $videoWebPath . '?v=' . filemtime($videoDiskPath)
    : '';

// ---- Flavor quiz options ----
$flavors = [
    ['Bright & fruity', 'Light'],
    ['Smooth & balanced', 'Medium'],
    ['Rich & bold', 'Dark'],
];

// ---- Reviews (3 pages of 3 cards) ----
$reviewPages = [
    [
        ['The Morning Ritual blend has earned a permanent spot on my counter.', 'Alex R.'],
        ['Finally, a coffee that tastes as good at home as it does in the café.', 'Jamie L.'],
        ['Fresh beans, thoughtful guides, and my best pour-over yet.', 'Morgan T.'],
    ],
    [
        ['Sumatra Dark Roast has rich body without bitterness. A great morning cup.', 'Aina R.'],
        ['Fast order and a super fresh aroma right out of the bag.', 'Daniel L.'],
        ['Easy browsing and great value when I stock up on my weekly beans.', 'Farah T.'],
    ],
    [
        ['The brew tips made my daily pour-over noticeably cleaner and sweeter.', 'Nadia K.'],
        ['Consistent roast quality every time I reorder.', 'Haziq M.'],
        ['Simple checkout and reliable stock availability.', 'Chloe W.'],
    ],
];

page_start('Home');
?>
<link rel="stylesheet" href="assets/css/storefront.css">

<section class="home-hero"<?= $heroImage !== '' ? ' style="background-image:url(\'' . h($heroImage) . '\')"' : '' ?>>
    <div class="home-hero-inner">
        <div class="home-hero-content">
            <p class="sf-eyebrow home-hero-eyebrow">SPECIALTY COFFEE &middot; FRESHLY ROASTED</p>
            <h1 class="home-hero-title">Better mornings start here.</h1>
            <p class="home-hero-copy">Thoughtfully sourced beans. Freshly roasted coffee. Everything you need for your daily ritual.</p>
            <a href="<?= h($shopUrl) ?>" class="sf-btn sf-btn-dark">Shop Fresh Roasts</a>
        </div>
    </div>
</section>

<section class="home-section" id="featured-roasts">
    <div class="sf-wrap">
        <div class="home-head">
            <div>
                <h2 class="home-h2">Fresh from the roastery</h2>
                <p class="home-sub">Our most-loved beans, ready for your next cup.</p>
            </div>
            <a href="<?= h($shopUrl) ?>" class="home-link">Shop all coffee &rarr;</a>
        </div>

        <?php if ($flashOk !== ''): ?>
            <p class="sf-alert sf-alert-ok" role="status"><?= h($flashOk) ?> <a href="<?= h($cartUrl) ?>">View cart (<?= $cartCount ?>)</a></p>
        <?php endif; ?>
        <?php if ($flashErr !== ''): ?>
            <p class="sf-alert sf-alert-err" role="alert"><?= h($flashErr) ?></p>
        <?php endif; ?>

        <?php if (!$featured): ?>
            <p class="home-sub">No featured coffees yet. Mark up to 4 products as featured in your database.</p>
        <?php else: ?>
            <div class="home-roast-grid">
                <?php foreach ($featured as $item): ?>
                    <?php
                    $image = sf_image($item['image_path']);
                    $roast = sf_roast_label($item['name'] . ' ' . $item['description']);
                    $onSale = $item['sale_price'] !== null;
                    $displayPrice = $onSale ? $item['sale_price'] : $item['price'];
                    ?>
                    <article class="sf-card">
                        <div class="sf-card-media">
                            <?php if ($roast !== ''): ?><span class="sf-badge"><?= h($roast) ?></span><?php endif; ?>
                            <?php if ($image !== ''): ?>
                                <img src="<?= h($image) ?>" alt="<?= h($item['name']) ?>" loading="lazy">
                            <?php else: ?>
                                <span>Coffee bag image</span>
                            <?php endif; ?>
                        </div>
                        <h3 class="sf-card-title"><?= h($item['name']) ?></h3>
                        <p class="sf-card-sub"><?= h(sf_excerpt($item['description'], 36)) ?></p>
                        <div class="sf-card-foot">
                            <span class="sf-price">
                                <?php if ($onSale): ?><s><?= h(sf_money($item['price'])) ?></s><?php endif; ?>
                                <?= h(sf_money($displayPrice)) ?>
                            </span>
                            <?php if ((int)$item['stock'] > 0): ?>
                                <form method="post" action="index.php#featured-roasts" class="sf-inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="add_to_cart">
                                    <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                                    <button type="submit" class="sf-btn-quick">+ Quick add</button>
                                </form>
                            <?php else: ?>
                                <button type="button" class="sf-btn-quick" disabled>Sold out</button>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="home-band">
    <div class="sf-wrap">
        <div class="home-quiz-grid">
            <div>
                <p class="sf-eyebrow">FIND YOUR DAILY CUP</p>
                <h2 class="home-h2">What&rsquo;s your coffee type?</h2>
                <p class="home-sub home-sub-spaced">A few questions. A roast that feels like you.</p>
                <a href="#flavor-options" class="sf-btn sf-btn-dark">Take the roast quiz</a>
            </div>

            <div id="flavor-options">
                <p class="home-quiz-question" id="flavorQuestion">Which flavor profile sounds best?</p>
                <div class="home-flavor-options" role="radiogroup" aria-labelledby="flavorQuestion">
                    <?php foreach ($flavors as [$label, $roastFilter]): ?>
                        <button type="button" class="home-flavor-card" role="radio" aria-checked="false"
                                data-label="<?= h($label) ?>"
                                data-href="<?= h($shopUrl . '?roast%5B%5D=' . urlencode($roastFilter)) ?>">
                            <span class="home-radio-dot"></span>
                            <span><?= h($label) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
                <p class="home-quiz-prompt" id="flavorPrompt"><a href="<?= h($shopUrl) ?>">Choose a flavor profile to begin &rarr;</a></p>
            </div>
        </div>
    </div>
</section>

<section class="home-section" id="brew-guides">
    <div class="sf-wrap">
        <div class="home-video-grid">
            <div class="home-video-box">
                <?php if ($videoPath !== ''): ?>
                    <video controls muted autoplay loop playsinline preload="metadata">
                        <source src="<?= h($videoPath) ?>" type="video/mp4">
                        Your browser does not support HTML5 video.
                    </video>
                <?php else: ?>
                    <span>Brewing video: espresso extraction / pour-over</span>
                <?php endif; ?>
            </div>

            <div>
                <p class="sf-eyebrow">BREW BETTER AT HOME</p>
                <h2 class="home-h2 home-h2-large">Small steps.<br>A better cup.</h2>
                <p class="home-sub home-sub-spaced">Watch our baristas share the techniques behind a delicious everyday brew.</p>
                <p class="home-video-note">Preview auto-plays muted &middot; Play to watch</p>
                <a href="<?= h($shopUrl) ?>" class="sf-btn sf-btn-light">Explore Brew Guides</a>
            </div>
        </div>
    </div>
</section>

<section class="home-section home-section-tight">
    <div class="sf-wrap">
        <div class="home-head">
            <h2 class="home-h2">Good coffee. Happy people.</h2>
            <div class="home-carousel-controls">
                <button type="button" class="home-arrow" id="reviewPrev" aria-label="Previous reviews">&larr;</button>
                <button type="button" class="home-arrow" id="reviewNext" aria-label="Next reviews">&rarr;</button>
            </div>
        </div>

        <?php foreach ($reviewPages as $pageIndex => $reviews): ?>
            <div class="home-reviews" data-review-page="<?= $pageIndex ?>"<?= $pageIndex === 0 ? '' : ' hidden' ?>>
                <?php foreach ($reviews as [$quote, $author]): ?>
                    <article class="home-review-card">
                        <div>
                            <div class="home-stars" aria-label="5 out of 5 stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                            <p class="home-quote">&ldquo;<?= h($quote) ?>&rdquo;</p>
                        </div>
                        <p class="home-reviewer"><strong><?= h($author) ?></strong> <span>&middot; &#10003; Verified buyer</span></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

        <div class="home-dots" id="reviewDots">
            <?php foreach ($reviewPages as $pageIndex => $reviews): ?>
                <button type="button" class="home-dot<?= $pageIndex === 0 ? ' is-active' : '' ?>" aria-label="Show reviews page <?= $pageIndex + 1 ?>"></button>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<footer class="sf-footer">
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
                <p class="sf-footer-hours">Mon&ndash;Fri 7:00 am &ndash; 6:00 pm</p>
                <p class="sf-footer-hours">Sat&ndash;Sun 8:00 am &ndash; 5:00 pm</p>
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

<script src="assets/js/home.js" defer></script>
<?php page_end(); ?>
