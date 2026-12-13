<?php
/** Routes and sections in the visual editor. Never accept iframe destinations from user input. */
function builderPages(): array {
    return [
        'home'=>['label'=>'Homepage', 'path'=>'../', 'parts'=>[
            ['Navigation & logo','body > header','copy','Navigation & accessibility','contact','branding'],
            ['Hero & slider','#home','homepage','hero','copy','Hero'],
            ['Moving text band','.band','copy','Band'],
            ['Spaces & hall cards','#spaces','offerings','','copy','Spaces'],
            ['Pool feature','#pool','homepage','pool','offerings','pool','copy','Pool & about'],
            ['About the venue','#about','about','','copy','Pool & about'],
            ['Gallery photos & videos','#gallery','gallery','','copy','Gallery'],
            ['Common questions','#faq','seo','','copy','Questions'],
            ['Contact & map','#location','contact','','copy','Contact'],
            ['Quick enquiry','form.booking','copy','Enquiry','contact'],
            ['Footer & social links','footer','copy','Footer & quick contact','contact'],
            ['Floating contact buttons','.dock','copy','Footer & quick contact','contact'],
        ]],
        'open-ground-hall'=>['label'=>'Open Ground Hall','path'=>'../open-ground-booking.php'],
        'mini-hall'=>['label'=>'Mini Hall','path'=>'../mini-hall-booking.php'],
        'luxury-rooms'=>['label'=>'Rooms','path'=>'../room-booking.php'],
        'compare'=>['label'=>'Compare Halls','path'=>'../compare-halls-mangalore.php','parts'=>[
            ['Comparison introduction','.intro','comparison'],
            ['Packages on this page','.packages','bookings'],
            ['Budget advice','#budget','comparison'],
            ['Photos, directions & reviews','#photos','comparison','contact'],
        ]],
    ];
}
function builderView(): array {
    return array_intersect_key([
        'Navigation & accessibility'=>'Navigation & accessibility',
        'Hero'=>'Homepage & spaces','Band'=>'Homepage & spaces','Spaces'=>'Homepage & spaces',
        'Pool & about'=>'Pool & about','Gallery'=>'Gallery & questions','Questions'=>'Gallery & questions',
        'Contact'=>'Contact & enquiry','Enquiry'=>'Contact & enquiry','Footer & quick contact'=>'Footer & quick contact','Booking pages'=>'Booking pages',
    ], publicCopyGroups() + array_fill_keys(['Hero','Band','Spaces','Gallery','Questions','Contact','Enquiry'], true));
}
function builderCopyFields(string $filter): array {
    $groups = publicCopyGroups();
    if (!isset(builderView()[$filter])) return $groups;
    $group = builderView()[$filter];
    $fields = $groups[$group];
    $match = match ($filter) {
        'Hero'=>'/^copy_(hero|slide|stats|spaces_count|pool_stat|scroll|motion)/',
        'Band'=>'/^copy_marquee/',
        'Spaces'=>'/^copy_(space|compare_link|booking_details|booking_notes)/',
        'Gallery'=>'/^copy_(?!faq)/',
        'Questions'=>'/^copy_faq/',
        'Contact'=>'/^copy_(visit|address|email|directions|map)/',
        'Enquiry'=>'/^copy_(booking|occasion|guest|date)/',
        default=>'/^copy_/',
    };
    return [$filter=>array_filter($fields, static fn($key)=>preg_match($match,$key), ARRAY_FILTER_USE_KEY)];
}
function builderComparisonDefaults(): array {
    return [
        'title'=>'How to Choose a Hall in Mangalore | Charles Gala',
        'description'=>'Looking for the best hall for your event in Mangalore? Compare mini hall and open ground packages in Kulur, see actual venue photos, and check your date.',
        'heading'=>'How to choose the best hall for your event in Mangalore',
        'intro'=>'Compare the mini hall and open ground at {venue} by guest count, package price and what’s included. Both spaces are at the same location',
        'mini_fit'=>'Start here if you want an indoor space for a smaller function or want to compare hall hire alone with a package.',
        'open_fit'=>'Start here for an outdoor wedding or reception. Ask about your layout and what happens if it rains.',
        'budget_heading'=>'How do I compare budget halls in Mangalore?',
        'budget_copy'=>'Compare the total for your date, not just hall rent. Ask which charges cover cleaning, decoration, sound and lighting, and which items cost extra. If you’re bringing your own vendors, confirm whether they’re allowed and whether setup time costs extra.',
        'photos_heading'=>'Where can I see photos and read reviews?',
        'photos_copy'=>'For an outdoor booking, ask to visit and see where the stage, guest seating and covered areas would be.',
        'gallery_label'=>'See photos of Charles Gala Venue',
        'directions_label'=>'Open the Google Maps listing for directions and public reviews',
        'enquiry_label'=>'Enquire about this space',
    ];
}
function builderComparison(array $settings): array {
    $saved = json_decode($settings['builder_comparison'] ?? '',true);
    return (is_array($saved) ? array_filter($saved,'is_string') : []) + builderComparisonDefaults();
}
function builderSlides(array $settings): array {
    $slides = json_decode($settings['builder_slides'] ?? '', true);
    $out = [];
    for ($n=0;$n<4;$n++) {
        $row = $slides[$n] ?? [];
        $path = is_array($row) && is_string($row['image'] ?? null) ? $row['image'] : '';
        $out[] = [
            'image'=>preg_match('~^uploads/about/[a-zA-Z0-9_.-]+\.(?:jpg|jpeg|png|webp)$~iD',$path) ? $path : '',
            'alt'=>is_array($row) && is_string($row['alt'] ?? null) ? $row['alt'] : '',
        ];
    }
    return $out;
}


/** These are transparent 0–100 editorial checks, never observed ranking or citation scores. */
function builderReadiness(array $settings, array $about, array $offerings, array $gallery): array {
    $audit = seoAudit($settings,$about,$offerings,builderPublicGallery($settings,$gallery));
    $labels = array_column($audit['checks'], null, 'id');
    $booking = array_map(static fn($key)=>bookingContent($key,$settings),array_keys(bookingRoutes()));
    $publishedFaqs = seoFaqs($settings);
    $faqComplete = count(array_filter($publishedFaqs,static fn($f)=>seoLength($f['answer']) >= 25)) >= 3;
    $allPackages = !in_array(false,array_map(static fn($b)=>trim($b['intro'] ?? '') !== '' && !empty($b['packages']),$booking),true);
    $contact = filter_var($settings['email'] ?? '',FILTER_VALIDATE_EMAIL) || preg_match('/\d{10}/',preg_replace('/\D/','',$settings['phone_primary'] ?? ''));
    $hasGeo = is_numeric($settings['latitude'] ?? null) && is_numeric($settings['longitude'] ?? null)
        && abs((float)$settings['latitude']) <= 90 && abs((float)$settings['longitude']) <= 180
        && ((float)$settings['latitude'] !== 0.0 || (float)$settings['longitude'] !== 0.0);
    $checks = [
        'seo'=>['label'=>'SEO · Search readiness','score'=>$audit['scores']['seo'],'checks'=>array_values(array_map(
            static fn($c)=>['label'=>$c['label'],'pass'=>(bool)$c['pass']], array_filter($audit['checks'],static fn($c)=>$c['group']==='seo')
        ))],
    ];
    foreach ([
        'aeo'=>['AEO · Answer readiness',[
            ['Publish at least three direct FAQ answers (SEO & FAQs)', $faqComplete,35],
            ['List packages and describe each booking page', $allPackages,30],
            ['Provide a working-format call or email contact', (bool)$contact,20],
            ['Describe enquiry steps with date and guest details', trim($settings['copy_booking_note'] ?? '') !== '',15],
        ]],
        'geo'=>['GEO · AI discovery readiness',[
            ['Provide the official venue name and full address', trim($settings['site_name'] ?? '')!=='' && trim($settings['address'] ?? '')!=='',30],
            ['Link the venue on Google Maps', seoMapUrl($settings)!=='',20],
            ['Set valid venue coordinates', $hasGeo,15],
            ['Use descriptive captions on venue media', (bool)($labels['images']['pass'] ?? false),20],
            ['Link an official social profile', (bool)($labels['profiles']['pass'] ?? false),15],
        ]],
    ] as $key=>[$label,$rows]) {
        $checks[$key]=['label'=>$label,'score'=>0,'checks'=>[]];
        foreach($rows as [$name,$pass,$weight]){
            $checks[$key]['checks'][]=['label'=>$name,'pass'=>(bool)$pass];
            if($pass) $checks[$key]['score'] += $weight;
        }
    }
    return $checks;
}

function builderLogo(array $settings): string {
    $path = $settings['builder_logo'] ?? '';
    return preg_match('~^uploads/about/[a-zA-Z0-9_.-]+\.(?:jpg|jpeg|png|webp)$~iD',$path) ? $path : 'assets/images/logo.png';
}
function builderLink(string $value): string {
    if (preg_match('/^#[a-zA-Z0-9_-]+$/D',$value)) return $value;
    if (!filter_var($value,FILTER_VALIDATE_URL) || parse_url($value,PHP_URL_SCHEME)!=='https'
        || parse_url($value,PHP_URL_USER)!==null || parse_url($value,PHP_URL_PASS)!==null) return '';
    return $value;
}

function builderPublicGallery(array $settings, array $gallery): array {
    return array_values(array_filter($gallery,static fn($item)=>($settings['builder_gallery_hidden_'.(int)($item['id'] ?? 0)] ?? '')!=='1'));
}
