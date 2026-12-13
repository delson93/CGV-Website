<?php
/** Search and social metadata generated from the same content as the page. */
$settings = ($settings ?? getSiteSettings()) + homepageDefaults();
$offerings = $offerings ?? getOfferings(true);
require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/builder.php';
$canonical = seoCanonical($settings);
$title = trim($settings['seo_meta_title'] ?? '');
if (in_array($title, ['', 'Charles Gala Venue | Events & Pool in Mangalore',
    'Charles Gala Venue Mangalore | Best Stay, 1500 Open Ground Hall & Pool Booking'], true)) {
    $title = 'Wedding Venue & Mini Hall in Mangalore | Charles Gala';
}
$description = trim($settings['seo_meta_description'] ?? '');
if (in_array($description, ['', 'Book Charles Gala Venue in Kulur, Melkoppala, Mangalore 575013. Best stay rooms, 1500-capacity Open Ground Hall, 250-guest Mini Hall & Pool Booking for anyone.'], true)) {
    $description = 'Compare the open-ground wedding venue and mini hall at Charles Gala Venue in Kulur, Mangalore. See packages, photos and how to check your date.';
}
$imagePath = publicImage($settings['hero_image_path']);
// A brand logo gives social previews a useful image while the background is a placeholder.
if ($imagePath === 'assets/images/placeholder.svg') $imagePath = builderLogo($settings);
$imageUrl = str_starts_with($imagePath, 'https://') ? $imagePath : $canonical . $imagePath;
$socialTitle = trim($settings['seo_social_title'] ?? '') ?: $title;
$socialDescription = trim($settings['seo_social_description'] ?? '') ?: $description;
$socialImage = trim($settings['seo_social_image'] ?? '');
if (!filter_var($socialImage, FILTER_VALIDATE_URL) || parse_url($socialImage, PHP_URL_SCHEME) !== 'https' || parse_url($socialImage, PHP_URL_USER) !== null || parse_url($socialImage, PHP_URL_PASS) !== null) $socialImage = $imageUrl;
$socialAlt = trim($settings['seo_social_image_alt'] ?? '') ?: $settings['site_name'];
$venue = [
    '@type' => 'EventVenue', '@id' => $canonical . '#venue',
    'name' => $settings['site_name'], 'description' => $description,
    'url' => $canonical, 'image' => $imageUrl,
];
if (trim($settings['address'] ?? '') !== '') $venue['address'] = seoPostalAddress($settings['address']);
if (!empty($settings['email'])) $venue['email'] = $settings['email'];
if (seoMapUrl($settings) !== '') $venue['hasMap'] = seoMapUrl($settings);
if (is_numeric($settings['latitude'] ?? '') && is_numeric($settings['longitude'] ?? '') && abs((float)$settings['latitude']) <= 90 && abs((float)$settings['longitude']) <= 180) {
    $venue['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float)$settings['latitude'], 'longitude' => (float)$settings['longitude']];
}
$venue['sameAs'] = array_values(array_filter([
    $settings['instagram_url'] ?? '', $settings['youtube_url'] ?? '', $settings['facebook_url'] ?? ''
], static fn($url) => filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_SCHEME) === 'https'));
$jsonLd = ['@context' => 'https://schema.org', '@graph' => [
    $venue,
    ['@type' => 'WebSite', '@id' => $canonical . '#website', 'url' => $canonical, 'name' => $settings['site_name'], 'inLanguage' => 'en-IN'],
    ['@type' => 'WebPage', '@id' => $canonical . '#webpage', 'url' => $canonical, 'name' => $title, 'description' => $description,
        'isPartOf' => ['@id' => $canonical . '#website'], 'about' => ['@id' => $canonical . '#venue'], 'inLanguage' => 'en-IN'],
]];
$services = [];
foreach ($offerings as $item) {
    $services[] = ['@type'=>'Offer', 'itemOffered'=>['@type'=>'Service','name'=>$item['title'],'description'=>$item['short_desc'],'provider'=>['@id'=>$canonical.'#venue']]];
}
if ($services) $jsonLd['@graph'][0]['hasOfferCatalog'] = ['@type'=>'OfferCatalog','name'=>'Venue spaces and experiences','itemListElement'=>$services];
$faqEntries = [];
foreach (seoFaqs($settings) as $faq) $faqEntries[] = ['@type'=>'Question','name'=>$faq['question'],'acceptedAnswer'=>['@type'=>'Answer','text'=>$faq['answer']]];
if ($faqEntries) $jsonLd['@graph'][] = ['@type'=>'FAQPage','@id'=>$canonical.'#faq','mainEntity'=>$faqEntries];
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($title) ?></title>
<meta name="description" content="<?= htmlspecialchars($description) ?>">
<meta name="robots" content="index, follow, max-image-preview:large">
<meta name="theme-color" content="#0c1713">
<link rel="canonical" href="<?= htmlspecialchars($canonical) ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="en_IN">
<meta property="og:site_name" content="<?= htmlspecialchars($settings['site_name']) ?>">
<meta property="og:title" content="<?= htmlspecialchars($socialTitle) ?>">
<meta property="og:description" content="<?= htmlspecialchars($socialDescription) ?>">
<meta property="og:url" content="<?= htmlspecialchars($canonical) ?>">
<meta property="og:image" content="<?= htmlspecialchars($socialImage) ?>">
<meta property="og:image:alt" content="<?= htmlspecialchars($socialAlt) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= htmlspecialchars($socialTitle) ?>">
<meta name="twitter:description" content="<?= htmlspecialchars($socialDescription) ?>">
<meta name="twitter:image" content="<?= htmlspecialchars($socialImage) ?>">
<link rel="icon" href="<?= htmlspecialchars(builderLogo($settings)) ?>">
<script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>


<meta name="twitter:image:alt" content="<?= htmlspecialchars($socialAlt) ?>">
<?php foreach(['seo_google_verification'=>'google-site-verification','seo_bing_verification'=>'msvalidate.01'] as $key=>$name): if(trim($settings[$key]??'')!==''): ?><meta name="<?= $name ?>" content="<?= htmlspecialchars($settings[$key],ENT_QUOTES,'UTF-8') ?>"><?php endif; endforeach; ?>
