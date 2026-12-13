<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/builder.php';

if (!isset($bookingKey, bookingRoutes()[$bookingKey])) {
    http_response_code(404);
    exit;
}
$settings = getSiteSettings() + publicCopyDefaults();
$page = bookingContent($bookingKey, $settings);
$home = seoCanonical($settings);
$url = $home . bookingRoutes()[$bookingKey];
$site = $settings['site_name'];
$search = bookingSearchCopy($bookingKey);
$heading = $page['title'] === bookingDefaults()[$bookingKey]['title']
    ? $search['heading'] : $page['title'];
$title = trim($page['seo_title'] ?? '') ?: $search['heading'] . ' | Charles Gala';
$offers = [];
foreach ($page['packages'] as $package) {
    $offers[] = [
        '@type' => 'Offer',
        'name' => $package['name'],
        'price' => $package['price'],
        'priceCurrency' => 'INR',
        'url' => $url,
        'description' => implode(' ', $package['facilities']),
    ];
}
$description = trim($page['seo_description'] ?? '') ?: $search['description'];
$image = '';
$capacity = '';
$message = '';
foreach (getOfferings(true) as $item) {
    if ($item['slug'] === $bookingKey) {
        $image = publicImage($item['image_path']);
        $capacity = trim($item['capacity_label'] ?? '');
        $message = trim($item['whatsapp_custom_msg'] ?? '');
        break;
    }
}
$message = ($message ?: 'Hello, I would like to enquire about ' . $page['title'] . ' at ' . $site . '.')
    . "\nPreferred date: \nGuest count: \nOccasion: ";
$address = trim($settings['address'] ?? '');
$map = seoMapUrl($settings);
$hasWhatsApp = strlen(preg_replace('/\D/', '', $settings['whatsapp_number'] ?? '')) >= 10;
$hasCall = strlen(preg_replace('/\D/', '', $settings['phone_primary'] ?? '')) >= 10;
$showImage = $image !== '' && $image !== 'assets/images/placeholder.svg';
$socialImage = $showImage ? $image : builderLogo($settings);
if (!str_starts_with($socialImage, 'https://')) $socialImage = $home . $socialImage;
$schema = [
    '@context' => 'https://schema.org',
    '@graph' => [
        ['@type'=>'WebPage', '@id'=>$url, 'url'=>$url, 'name'=>$title, 'description'=>$description, 'inLanguage'=>'en-IN',
         'isPartOf'=>['@id'=>$home.'#website'], 'mainEntity'=>['@id'=>$url.'#service'], 'breadcrumb'=>['@id'=>$url.'#breadcrumbs']],
        ['@type'=>'Service', '@id'=>$url.'#service', 'name'=>$page['title'], 'description'=>$page['intro'],
         'provider'=>['@id'=>$home.'#venue'], 'offers'=>$offers],
        ['@type'=>'BreadcrumbList', '@id'=>$url.'#breadcrumbs', 'itemListElement'=>[
            ['@type'=>'ListItem', 'position'=>1, 'name'=>$site, 'item'=>$home],
            ['@type'=>'ListItem', 'position'=>2, 'name'=>$page['title'], 'item'=>$url],
        ]],
    ],
];
function bookingEscape($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= bookingEscape($title) ?></title>
    <meta name="description" content="<?= bookingEscape($description) ?>">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <link rel="canonical" href="<?= bookingEscape($url) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= bookingEscape($site) ?>">
    <meta property="og:title" content="<?= bookingEscape($title) ?>">
    <meta property="og:description" content="<?= bookingEscape($description) ?>">
    <meta property="og:url" content="<?= bookingEscape($url) ?>">
    <meta property="og:image" content="<?= bookingEscape($socialImage) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" href="<?= bookingEscape(builderLogo($settings)) ?>">
    <link rel="stylesheet" href="assets/css/booking.css">
    <script type="application/ld+json"><?= json_encode($schema, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?></script>
<?php renderTheme($settings); ?>
<?php if (($settings['lead_tracking_enabled'] ?? '1') !== '0'): ?>
<script src="assets/js/contact-tracking.js?v=1" defer></script>
<?php endif; ?>
</head>
<body>
<header class="mast"><a href="./"><img src="<?= bookingEscape(builderLogo($settings)) ?>" width="44" height="44" alt=""><?= bookingEscape($site) ?></a></header>
<main>
    <nav class="crumb" aria-label="Breadcrumb"><a href="./#spaces"><?= bookingEscape($settings['copy_nav_spaces']) ?></a> / <?= bookingEscape($page['title']) ?></nav>
    <section class="intro">
        <div><p class="label"><?= bookingEscape($settings['copy_booking_details_label']) ?></p>
        <h1><?= bookingEscape($heading) ?></h1><p><?= bookingEscape($page['intro']) ?></p>
        <?php if ($address !== ''): ?><p><?= bookingEscape($address) ?></p><?php endif; ?>
        <?php if ($capacity !== ''): ?><p><strong><?= bookingEscape($settings['copy_booking_capacity_label']) ?>:</strong> <?= bookingEscape($capacity) ?></p><?php endif; ?>
        <p><a href="#availability"><?= bookingEscape($settings['copy_booking_jump']) ?></a> · <a href="#packages"><?= bookingEscape($settings['copy_booking_packages_link']) ?></a></p></div>
        <?php if ($showImage): ?><img src="<?= bookingEscape($image) ?>" alt="<?= bookingEscape($page['title']) ?>" width="680" height="410"><?php endif; ?>
    </section>
    <div class="packages" id="packages">
        <?php foreach ($page['packages'] as $package): ?>
        <article>
            <h2><?= bookingEscape($package['name']) ?></h2>
            <p class="price">₹<?= number_format($package['price']) ?></p>
            <ul><?php foreach ($package['facilities'] as $facility): ?><li><?= bookingEscape($facility) ?></li><?php endforeach; ?></ul>
        </article>
        <?php endforeach; ?>
    </div>
    <section class="notes"><h2><?= bookingEscape($settings['copy_booking_notes_label']) ?></h2><p><?= nl2br(bookingEscape($page['notes'])) ?></p></section>
    <section class="notes" id="availability">
        <h2><?= bookingEscape($settings['copy_booking_availability_heading']) ?></h2>
        <p><?= bookingEscape($settings['copy_booking_availability_intro']) ?></p>
        <div class="actions">
            <?php if ($hasWhatsApp): ?><a class="cta" href="<?= bookingEscape(buildWhatsAppUrl($settings['whatsapp_number'], $message)) ?>"><?= bookingEscape($settings['copy_booking_whatsapp']) ?></a><?php endif; ?>
            <?php if ($hasCall): ?><a href="<?= bookingEscape(buildCallUrl($settings['phone_primary'])) ?>"><?= bookingEscape($settings['copy_booking_call']) ?></a><?php endif; ?>
            <?php if (filter_var($settings['email'] ?? '', FILTER_VALIDATE_EMAIL)): ?><a href="mailto:<?= bookingEscape($settings['email']) ?>"><?= bookingEscape($settings['copy_booking_email']) ?></a><?php endif; ?>
        </div>
    </section>
    <section aria-label="Compare and explore">
        <h2><?= bookingEscape($settings['copy_booking_explore_heading']) ?></h2>
        <ul>
            <li><a href="./#gallery"><?= bookingEscape($settings['copy_booking_gallery_link']) ?></a></li>
            <?php if ($map !== ''): ?><li><a href="<?= bookingEscape($map) ?>" data-contact="directions"><?= bookingEscape($settings['copy_booking_map_link']) ?></a></li><?php endif; ?>
            <li><a href="compare-halls-mangalore.php"><?= bookingEscape($settings['copy_booking_compare_link']) ?></a></li>
        </ul>
    </section>
</main>
<footer><?= bookingEscape($site) ?> · <?= bookingEscape($settings['address']) ?><?php if (($settings['lead_tracking_enabled'] ?? '1') !== '0'): ?><p><?= bookingEscape($settings['copy_contact_tracking_notice']) ?></p><?php endif; ?></footer>
</body></html>

