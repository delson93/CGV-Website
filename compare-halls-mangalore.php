<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo.php';

$settings = getSiteSettings() + publicCopyDefaults();
$home = seoCanonical($settings);
$url = $home . 'compare-halls-mangalore.php';
$site = $settings['site_name'];
$address = trim($settings['address'] ?? '');
$map = seoMapUrl($settings);
$title = 'How to Choose a Hall in Mangalore | Charles Gala';
$description = 'Looking for the best hall for your event in Mangalore? Compare mini hall and open ground packages in Kulur, see actual venue photos, and check your date.';
$spaces = [
    'mini-hall' => 'Start here if you want an indoor space for a smaller function or want to compare hall hire alone with a package.',
    'open-ground-hall' => 'Start here for an outdoor wedding or reception. Ask about your layout and what happens if it rains.',
];
$capacity = array_column(getOfferings(true), 'capacity_label', 'slug');
$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$schema = [
    '@context'=>'https://schema.org','@type'=>'WebPage','@id'=>$url,
    'url'=>$url,'name'=>$title,'description'=>$description,'inLanguage'=>'en-IN',
    'isPartOf'=>['@id'=>$home.'#website'],'about'=>['@id'=>$home.'#venue'],
];
?>
<!doctype html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($title) ?></title>
    <meta name="description" content="<?= $e($description) ?>">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <link rel="canonical" href="<?= $e($url) ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= $e($title) ?>">
    <meta property="og:description" content="<?= $e($description) ?>">
    <meta property="og:url" content="<?= $e($url) ?>">
    <link rel="icon" href="assets/images/logo.png">
    <link rel="stylesheet" href="assets/css/booking.css">
    <script type="application/ld+json"><?= json_encode($schema, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_SLASHES) ?></script>
    <?php renderTheme($settings); ?>
    <?php if (($settings['lead_tracking_enabled'] ?? '1') !== '0'): ?>
    <script src="assets/js/contact-tracking.js?v=1" defer></script>
    <?php endif; ?>
</head>
<body>
<header class="mast"><a href="./"><img src="assets/images/logo.png" width="44" height="44" alt=""><?= $e($site) ?></a></header>
<main>
    <nav class="crumb" aria-label="Breadcrumb"><a href="./">Home</a> / Compare halls in Mangalore</nav>
    <section class="intro">
        <div>
            <h1>How to choose the best hall for your event in Mangalore</h1>
            <p>Compare the mini hall and open ground at <?= $e($site) ?> by guest count, package price and what’s included. Both spaces are at the same location<?php if ($address !== ''): ?>: <?= $e($address) ?><?php endif; ?>.</p>
        </div>
    </section>
    <div class="packages">
        <?php foreach ($spaces as $key=>$fit): $page = bookingContent($key, $settings); ?>
        <article>
            <h2><?= $e($page['title']) ?></h2>
            <p><?= $e($fit) ?></p>
            <?php if (!empty($capacity[$key])): ?><p><strong>Capacity:</strong> <?= $e($capacity[$key]) ?></p><?php endif; ?>
            <ul>
                <?php foreach ($page['packages'] as $package): ?>
                <li><?= $e($package['name']) ?>: ₹<?= number_format($package['price']) ?></li>
                <?php endforeach; ?>
            </ul>
            <p><?= nl2br($e($page['notes'])) ?></p>
            <div class="actions"><a href="<?= $e(bookingRoutes()[$key]) ?>"><?= $e(bookingSearchCopy($key)['link']) ?></a>
            <a href="<?= $e(bookingRoutes()[$key]) ?>#availability">Enquire about this space</a></div>
        </article>
        <?php endforeach; ?>
    </div>
    <section class="notes" aria-labelledby="budget">
        <h2 id="budget">How do I compare budget halls in Mangalore?</h2>
        <p>Compare the total for your date, not just hall rent. Ask which charges cover cleaning, decoration, sound and lighting, and which items cost extra. If you’re bringing your own vendors, confirm whether they’re allowed and whether setup time costs extra.</p>
    </section>
    <section class="notes" aria-labelledby="photos">
        <h2 id="photos">Where can I see photos and read reviews?</h2>
        <p><a href="./#gallery">See photos of Charles Gala Venue</a><?php if ($map !== ''): ?> or <a href="<?= $e($map) ?>" data-contact="directions">open its Google Maps listing</a> for directions and public reviews<?php endif; ?>. For an outdoor booking, ask to visit and see where the stage, guest seating and covered areas would be.</p>
    </section>
</main>
<footer><?= $e($site) ?><?php if ($address !== ''): ?> · <?= $e($address) ?><?php endif; ?><?php if (($settings['lead_tracking_enabled'] ?? '1') !== '0'): ?><p><?= $e($settings['copy_contact_tracking_notice']) ?></p><?php endif; ?></footer>
</body>
</html>
