<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/site-layout.php';

$roasteryImage = is_file(__DIR__ . '/assets/images/roastery.jpg') ? 'assets/images/roastery.jpg' : '';
$defaultTeamImage = is_file(__DIR__ . '/assets/images/team-portrait.jpg') ? 'assets/images/team-portrait.jpg' : '';

$journeySteps = [
    [
        'number' => '01',
        'title' => 'Farm Direct Sourcing',
        'description' => 'We build relationships with growers and choose coffees for their quality, character, and traceability.',
    ],
    [
        'number' => '02',
        'title' => 'Small-Batch Roasting',
        'description' => 'We roast in small batches, refining each profile to bring out the natural sweetness of every coffee.',
    ],
    [
        'number' => '03',
        'title' => 'Fresh Delivery',
        'description' => 'We pack your coffee fresh and send it to your doorstep, ready for your next daily ritual.',
    ],
];

$teamMembers = [
    [
        'name' => 'Pavinness',
        'role' => 'Head roaster',
        'bio' => 'Builds balanced roast profiles and makes sure every batch tastes like it should.',
        'image' => is_file(__DIR__ . '/assets/images/team-pavinness.jpg') ? 'assets/images/team-pavinness.jpg' : $defaultTeamImage,
    ],
    [
        'name' => 'Akmal Syazwan',
        'role' => 'Roaster & coffee buyer',
        'bio' => 'Connects the story at origin with the flavor in your cup.',
        'image' => is_file(__DIR__ . '/assets/images/team-akmal.jpg') ? 'assets/images/team-akmal.jpg' : $defaultTeamImage,
    ],
    [
        'name' => 'Yaliniyan',
        'role' => 'Lead barista',
        'bio' => 'Turns good beans into great drinks, and shares the techniques along the way.',
        'image' => is_file(__DIR__ . '/assets/images/team-yaliniyan.jpg') ? 'assets/images/team-yaliniyan.jpg' : $defaultTeamImage,
    ],
];

page_start('Our Story', '', false);
?>
<style>
.ab-hero {
    background-color: #ece5da;
    border-bottom: 1px solid #e0d8cc;
}

.ab-hero-grid {
    display: grid;
    grid-template-columns: minmax(280px, 1fr) minmax(300px, 1.15fr);
    gap: 40px;
    align-items: center;
    padding: 56px 0;
}

@media (max-width: 860px) {
    .ab-hero-grid {
        grid-template-columns: 1fr;
        gap: 28px;
        padding: 40px 0;
    }
}

.ab-hero-copy {
    max-width: 480px;
}

.ab-hero-title {
    margin: 0 0 16px;
    font-size: 40px;
    font-weight: 700;
    line-height: 1.15;
    color: #141414;
}

@media (max-width: 560px) {
    .ab-hero-title {
        font-size: 32px;
    }
}

.ab-hero-text {
    margin: 0;
    font-size: 14px;
    font-weight: 400;
    line-height: 1.6;
    color: #4f4f4f;
}

.ab-hero-media {
    display: flex;
    align-items: center;
    justify-content: center;
    aspect-ratio: 16 / 10;
    overflow: hidden;
    background-color: #e3dbd0;
    color: #6b6b6b;
    font-size: 11px;
    font-weight: 400;
}

.ab-hero-media img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.ab-section {
    padding: 52px 0;
    background-color: #FAF6F0;
}

.ab-section-alt {
    padding: 52px 0 60px;
    background-color: #f3ede4;
    border-top: 1px solid #e6e0d6;
}

.ab-head {
    margin-bottom: 32px;
}

.ab-h2 {
    margin: 0 0 6px;
    font-size: 24px;
    font-weight: 700;
    line-height: 1.25;
    color: #141414;
}

.ab-sub {
    margin: 0;
    font-size: 13px;
    font-weight: 400;
    line-height: 1.5;
    color: #5c5c5c;
}

.ab-steps {
    position: relative;
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 28px;
}

@media (max-width: 820px) {
    .ab-steps {
        grid-template-columns: 1fr;
        gap: 24px;
    }
}

.ab-step {
    position: relative;
    transition: opacity 0.45s ease, transform 0.45s ease;
}

.ab-steps.is-animated .ab-step {
    opacity: 0;
    transform: translateY(14px);
}

.ab-steps.is-animated .ab-step.is-visible {
    opacity: 1;
    transform: translateY(0);
}

.ab-step-track {
    position: relative;
    display: flex;
    align-items: center;
    margin-bottom: 18px;
}

.ab-step-track::after {
    content: "";
    flex: 1;
    height: 1px;
    margin-left: 12px;
    background-color: #d4ccc0;
}

.ab-step:last-child .ab-step-track::after {
    display: none;
}

@media (max-width: 820px) {
    .ab-step-track::after {
        display: none;
    }
}

.ab-step-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    background-color: #181818;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    line-height: 1;
    letter-spacing: 0.04em;
    flex-shrink: 0;
}

.ab-step-title {
    margin: 0 0 8px;
    font-size: 16px;
    font-weight: 700;
    line-height: 1.3;
    color: #141414;
}

.ab-step-desc {
    margin: 0;
    font-size: 12px;
    font-weight: 400;
    line-height: 1.55;
    color: #555;
}

.ab-team-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
}

@media (max-width: 900px) {
    .ab-team-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 560px) {
    .ab-team-grid {
        grid-template-columns: 1fr;
    }
}

.ab-team-card {
    display: flex;
    flex-direction: column;
    border: 1px solid #e0d8cc;
    background-color: #FAF6F0;
}

.ab-team-media {
    display: flex;
    align-items: center;
    justify-content: center;
    aspect-ratio: 16 / 10;
    overflow: hidden;
    background-color: #e6dfd3;
    color: #777;
    font-size: 11px;
    font-weight: 400;
}

.ab-team-media img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.ab-team-media.is-avatar {
    background-color: #ffffff;
    padding: 12px;
}

.ab-team-media.is-avatar img {
    object-fit: contain;
}

.ab-team-body {
    padding: 18px 20px 22px;
}

.ab-team-name {
    margin: 0 0 4px;
    font-size: 16px;
    font-weight: 700;
    line-height: 1.3;
    color: #141414;
}

.ab-team-role {
    margin: 0 0 10px;
    font-size: 11px;
    font-weight: 600;
    line-height: 1.35;
    color: #4a4a4a;
}

.ab-team-bio {
    margin: 0;
    font-size: 12px;
    font-weight: 400;
    line-height: 1.55;
    color: #5c5c5c;
}

@media (prefers-reduced-motion: reduce) {
    .ab-step,
    .ab-steps.is-animated .ab-step {
        opacity: 1;
        transform: none;
        transition: none;
    }
}
</style>

<section class="ab-hero">
    <div class="sf-wrap">
        <div class="ab-hero-grid">
            <div class="ab-hero-copy">
                <p class="sf-eyebrow">OUR STORY &amp; ROASTERY</p>
                <h1 class="ab-hero-title">Good coffee.<br>Thoughtfully made.</h1>
                <p class="ab-hero-text">Our mission is simple: connect great growers with curious coffee drinkers through honest sourcing and careful roasting.</p>
            </div>
            <div class="ab-hero-media">
                <?php if ($roasteryImage !== ''): ?>
                    <img src="<?= h($roasteryImage) ?>" alt="Coffee / Co. roastery">
                <?php else: ?>
                    <span>Roastery photograph</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="ab-section" id="our-story">
    <div class="sf-wrap">
        <div class="ab-head">
            <h2 class="ab-h2">From farm to your favorite cup</h2>
            <p class="ab-sub">Every bag has a journey. Here&rsquo;s ours.</p>
        </div>

        <div class="ab-steps" id="storySteps">
            <?php foreach ($journeySteps as $index => $step): ?>
                <article class="ab-step" data-step-index="<?= $index ?>">
                    <div class="ab-step-track">
                        <span class="ab-step-badge"><?= h($step['number']) ?></span>
                    </div>
                    <h3 class="ab-step-title"><?= h($step['title']) ?></h3>
                    <p class="ab-step-desc"><?= h($step['description']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="ab-section-alt">
    <div class="sf-wrap">
        <div class="ab-head">
            <h2 class="ab-h2">The people behind your coffee</h2>
            <p class="ab-sub">Meet the roasters and baristas who make every cup count.</p>
        </div>

        <div class="ab-team-grid">
            <?php foreach ($teamMembers as $member): ?>
                <?php $isDefaultAvatar = $member['image'] !== '' && $member['image'] === $defaultTeamImage; ?>
                <article class="ab-team-card">
                    <div class="ab-team-media<?= $isDefaultAvatar ? ' is-avatar' : '' ?>">
                        <?php if ($member['image'] !== ''): ?>
                            <img src="<?= h($member['image']) ?>" alt="<?= h($member['name']) ?>">
                        <?php else: ?>
                            <span>Team portrait placeholder</span>
                        <?php endif; ?>
                    </div>
                    <div class="ab-team-body">
                        <h3 class="ab-team-name"><?= h($member['name']) ?></h3>
                        <p class="ab-team-role"><?= h($member['role']) ?></p>
                        <p class="ab-team-bio"><?= h($member['bio']) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<script>
(function () {
    var stepsWrap = document.getElementById('storySteps');
    if (!stepsWrap) {
        return;
    }

    var steps = Array.prototype.slice.call(stepsWrap.querySelectorAll('.ab-step'));
    if (!steps.length) {
        return;
    }

    var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced || !('IntersectionObserver' in window)) {
        return;
    }

    stepsWrap.classList.add('is-animated');

    function revealSequence() {
        steps.forEach(function (step, idx) {
            window.setTimeout(function () {
                step.classList.add('is-visible');
            }, idx * 140);
        });
    }

    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                revealSequence();
                observer.disconnect();
            }
        });
    }, { threshold: 0.2 });

    observer.observe(stepsWrap);
})();
</script>
<?php page_end(true); ?>
