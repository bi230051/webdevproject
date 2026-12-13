<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/site-layout.php';

$videoPath = is_file(__DIR__ . '/assets/videos/brewing-guide.mp4')
    ? 'assets/videos/brewing-guide.mp4'
    : '';

$guides = [
    [
        'id' => 'pour-over',
        'method' => 'Pour-Over (V60)',
        'tagline' => 'Clean, bright, and floral cup',
        'ratio' => '1:16 (15g coffee / 240ml water)',
        'grind' => 'Medium-fine (table salt)',
        'temp' => '92–94 °C',
        'time' => '2:30 – 3:00',
        'steps' => [
            'Rinse the paper filter with hot water and discard the rinse water.',
            'Add 15g of freshly ground coffee and level the bed gently.',
            'Pour 30–40ml of water to bloom for 30–45 seconds.',
            'Pour the remaining water in slow, steady circles up to 240ml total.',
            'Let the coffee finish drawing down and serve warm.',
        ],
    ],
    [
        'id' => 'french-press',
        'method' => 'French Press',
        'tagline' => 'Rich body and smooth texture',
        'ratio' => '1:15 (20g coffee / 300ml water)',
        'grind' => 'Coarse (sea salt)',
        'temp' => '93–95 °C',
        'time' => '4:00',
        'steps' => [
            'Add 20g of coarse-ground coffee to a pre-warmed French press.',
            'Pour 300ml of hot water evenly over the grounds and stir gently.',
            'Place the lid on top without pressing down and steep for 4 minutes.',
            'Press the plunger down slowly and steadily.',
            'Pour immediately so the coffee does not over-extract.',
        ],
    ],
    [
        'id' => 'espresso',
        'method' => 'Espresso',
        'tagline' => 'Concentrated, syrupy, and bold',
        'ratio' => '1:2 (18g in / 36g out)',
        'grind' => 'Fine',
        'temp' => '92–93 °C',
        'time' => '25 – 30 sec',
        'steps' => [
            'Dose 18g of finely ground coffee into a clean, dry portafilter.',
            'Distribute the grounds evenly and tamp flat with firm pressure.',
            'Lock the portafilter in and start the extraction immediately.',
            'Aim for 36g of liquid espresso in 25 to 30 seconds.',
            'Enjoy straight or pair with steamed milk.',
        ],
    ],
    [
        'id' => 'cold-brew',
        'method' => 'Cold Brew',
        'tagline' => 'Low-acid, sweet, and refreshing',
        'ratio' => '1:8 (80g coffee / 640ml water)',
        'grind' => 'Extra coarse',
        'temp' => 'Room temp or chilled',
        'time' => '12 – 16 hours',
        'steps' => [
            'Combine 80g of extra-coarse coffee with 640ml of filtered cold water.',
            'Stir gently until all grounds are wet, then cover.',
            'Steep in the fridge or at room temperature for 12 to 16 hours.',
            'Strain through a fine mesh or paper filter into a clean bottle.',
            'Serve over ice, diluted 1:1 with water or milk if desired.',
        ],
    ],
];

$tips = [
    ['title' => 'Tastes sour or thin?', 'text' => 'Try grinding slightly finer, using hotter water, or extending the brew time by 15 seconds.'],
    ['title' => 'Tastes bitter or dry?', 'text' => 'Try a slightly coarser grind, slightly cooler water, or a shorter brew time.'],
    ['title' => 'Use fresh water', 'text' => 'Coffee is mostly water—filtered water helps highlight sweetness and clean aromatics.'],
];

page_start('Brew Guides', '', false);
?>
<style>
.bg-hero {
    background: #231914;
    color: #fbf7f2;
    padding: 4rem 0 3.5rem;
}
.bg-hero-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.1fr) minmax(0, 0.9fr);
    gap: 2.5rem;
    align-items: center;
}
.bg-hero h1 {
    font-size: clamp(2.1rem, 4.5vw, 3.2rem);
    line-height: 1.08;
    margin: 0.6rem 0 1rem;
    color: #fbf7f2;
}
.bg-hero-copy {
    color: #e6d8cc;
    max-width: 36rem;
    margin: 0 0 1.5rem;
}
.bg-video-box {
    overflow: hidden;
    background: #17100c;
    border: 1px solid rgba(255, 255, 255, 0.12);
}
.bg-video-box video {
    display: block;
    width: 100%;
    max-height: 360px;
    object-fit: cover;
}
.bg-section {
    padding: 3.5rem 0;
}
.bg-section-alt {
    background: #f6efe7;
}
.bg-section-head {
    max-width: 40rem;
    margin-bottom: 2rem;
}
.bg-section-head h2 {
    margin: 0.4rem 0 0.6rem;
    font-size: clamp(1.6rem, 3vw, 2.2rem);
}
.bg-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1.5rem;
}
.bg-card {
    background: #ffffff;
    border: 1px solid #e7ddd2;
    border-radius: 14px;
    padding: 1.5rem;
}
.bg-card-top h3 {
    margin: 0 0 0.25rem;
    font-size: 1.3rem;
}
.bg-tagline {
    margin: 0 0 1rem;
    color: #7b6352;
    font-size: 0.95rem;
}
.bg-specs {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.65rem;
    margin: 0 0 1.15rem;
    padding: 0.85rem;
    background: #faf6f1;
    border-radius: 10px;
    font-size: 0.9rem;
}
.bg-specs div strong {
    display: block;
    font-size: 0.76rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #7b6352;
}
.bg-steps {
    margin: 0;
    padding-left: 1.2rem;
    display: grid;
    gap: 0.45rem;
    color: #3a2d25;
    font-size: 0.95rem;
}
.bg-tips-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1.25rem;
}
.bg-tip-card {
    background: #ffffff;
    border: 1px solid #e7ddd2;
    border-radius: 12px;
    padding: 1.25rem;
}
.bg-tip-card h3 {
    margin: 0 0 0.45rem;
    font-size: 1.05rem;
}
.bg-tip-card p {
    margin: 0;
    color: #5a493e;
    font-size: 0.94rem;
}
.bg-cta {
    text-align: center;
    padding: 3.5rem 0;
}
.bg-cta h2 {
    margin: 0 0 0.6rem;
}
.bg-cta p {
    margin: 0 auto 1.4rem;
    max-width: 34rem;
    color: #5a493e;
}
@media (max-width: 860px) {
    .bg-hero-grid,
    .bg-grid,
    .bg-tips-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<section class="bg-hero">
    <div class="sf-wrap bg-hero-grid">
        <div>
            <p class="sf-eyebrow">BREW BETTER AT HOME</p>
            <h1>Simple brew guides for every morning ritual.</h1>
            <p class="bg-hero-copy">Follow our tested coffee-to-water ratios, grind sizes, and step-by-step recipes for pour-over, French press, espresso, and cold brew.</p>
            <a href="#methods" class="sf-btn sf-btn-light">Jump to Brew Methods</a>
        </div>
        <?php if ($videoPath !== ''): ?>
            <div class="bg-video-box">
                <video autoplay loop muted playsinline controls preload="metadata">
                    <source src="<?= h($videoPath) ?>" type="video/mp4">
                    Your browser does not support video playback.
                </video>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="bg-section" id="methods">
    <div class="sf-wrap">
        <div class="bg-section-head">
            <p class="sf-eyebrow">STEP-BY-STEP RECIPES</p>
            <h2>Choose your brewing method</h2>
        </div>

        <div class="bg-grid">
            <?php foreach ($guides as $guide): ?>
                <article class="bg-card" id="<?= h($guide['id']) ?>">
                    <div class="bg-card-top">
                        <h3><?= h($guide['method']) ?></h3>
                        <p class="bg-tagline"><?= h($guide['tagline']) ?></p>
                    </div>
                    <div class="bg-specs">
                        <div><strong>Ratio</strong><?= h($guide['ratio']) ?></div>
                        <div><strong>Grind</strong><?= h($guide['grind']) ?></div>
                        <div><strong>Temperature</strong><?= h($guide['temp']) ?></div>
                        <div><strong>Total time</strong><?= h($guide['time']) ?></div>
                    </div>
                    <ol class="bg-steps">
                        <?php foreach ($guide['steps'] as $step): ?>
                            <li><?= h($step) ?></li>
                        <?php endforeach; ?>
                    </ol>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="bg-section bg-section-alt">
    <div class="sf-wrap">
        <div class="bg-section-head">
            <p class="sf-eyebrow">DIAL IT IN</p>
            <h2>Quick troubleshooting tips</h2>
        </div>
        <div class="bg-tips-grid">
            <?php foreach ($tips as $tip): ?>
                <article class="bg-tip-card">
                    <h3><?= h($tip['title']) ?></h3>
                    <p><?= h($tip['text']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="bg-cta">
    <div class="sf-wrap">
        <h2>Ready to brew a fresh cup?</h2>
        <p>Browse our small-batch coffee beans and brewing equipment to get started at home.</p>
        <a href="deals.php" class="sf-btn">Shop Coffee &amp; Gear</a>
    </div>
</section>

<?php page_end(true); ?>
