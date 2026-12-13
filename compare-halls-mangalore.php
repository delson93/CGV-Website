<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo.php';
require_once __DIR__ . '/includes/builder.php';

$settings = getSiteSettings() + publicCopyDefaults();
$home = seoCanonical($settings);
$url = $home . 'compare-halls-mangalore.php';
$site = $settings['site_name'];
$address = trim($settings['address'] ?? '');
$map = seoMapUrl($settings);
$comparison=builderComparison($settings);
$title=$comparison['title'];
$description=$comparison['description'];
$spaces = [
    'mini-hall' => $comparison['mini_fit'],
    'open-ground-hall' => $comparison['open_fit'],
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
    <link rel="icon" href="<?= $e(builderLogo($settings)) ?>">
    <link rel="stylesheet" href="assets/css/booking.css">
    <script type="application/ld+json"><?= json_encode($schema, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_SLASHES) ?></script>
    <?php renderTheme($settings); ?>
    <?php if (($settings['lead_tracking_enabled'] ?? '1') !== '0'): ?>
    <script src="assets/js/contact-tracking.js?v=1" defer></script>
    <?php endif; ?>
</head>
<body>
<header class="mast"><a href="./"><img src="<?= $e(builderLogo($settings)) ?>" width="44" height="44" alt=""><?= $e($site) ?></a></header>
<main>
    <nav class="crumb" aria-label="Breadcrumb"><a href="./">Home</a> / Compare halls in Mangalore</nav>
    <section class="intro">
        <div>
            <h1><?= $e($comparison['heading']) ?></h1>
            <p><?= $e(str_replace('{venue}',$site,$comparison['intro'])) ?><?php if ($address !== ''): ?>: <?= $e($address) ?><?php endif; ?>.</p>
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
            <a href="<?= $e(bookingRoutes()[$key]) ?>#availability"><?= $e($comparison['enquiry_label']) ?></a></div>
        </article>
        <?php endforeach; ?>
    </div>
    <section class="notes" aria-labelledby="budget">
        <h2 id="budget"><?= $e($comparison['budget_heading']) ?></h2>
        <p><?= $e($comparison['budget_copy']) ?></p>
    </section>
    <section class="notes" aria-labelledby="photos">
        <h2 id="photos"><?= $e($comparison['photos_heading']) ?></h2>
        <p><a href="./#gallery"><?= $e($comparison['gallery_label']) ?></a><?php if ($map !== ''): ?> or <a href="<?= $e($map) ?>" data-contact="directions"><?= $e($comparison['directions_label']) ?></a><?php endif; ?>. <?= $e($comparison['photos_copy']) ?></p>
    </section>
</main>
<footer><?= $e($site) ?><?php if ($address !== ''): ?> · <?= $e($address) ?><?php endif; ?><?php if (($settings['lead_tracking_enabled'] ?? '1') !== '0'): ?><p><?= $e($settings['copy_contact_tracking_notice']) ?></p><?php endif; ?></footer>
</body>
</html>
