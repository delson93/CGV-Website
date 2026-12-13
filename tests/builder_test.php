<?php
require_once __DIR__.'/../includes/content.php';
require_once __DIR__.'/../includes/seo.php';
require_once __DIR__.'/../includes/builder.php';

function bcheck(bool $pass, string $message): void {
    if (!$pass) throw new RuntimeException($message);
}
bcheck(count(builderPages())===5,'Builder page registry');
bcheck(isset(builderCopyFields('Hero')['Hero']['copy_hero_cta_url']),'Hero links are editable');
bcheck(!isset(builderCopyFields('Hero')['Hero']['copy_nav_cta']),'Hero editor excludes navigation');
bcheck(isset(builderCopyFields('Booking pages')['Booking pages']['copy_booking_whatsapp']),'Booking action labels');
bcheck(builderLink('javascript:alert(1)')==='','Reject unsafe link');
bcheck(builderLink('https://user@example.com/')==='','Reject URL credentials');
bcheck(builderLink('#spaces')==='#spaces','Allow section links');
bcheck(builderLogo(['builder_logo'=>'../../private.png'])==='assets/images/logo.png','Reject unexpected logo file');
bcheck(count(builderSlides([]))===4,'Four optional photo slots');
$settings=['builder_slides'=>json_encode([['image'=>'uploads/about/hero.jpg','alt'=>'Open lawn'],['image'=>'https://example.org/test.webp','alt'=>'Rejected']])];
bcheck(builderSlides($settings)[0]['alt']==='Open lawn' && builderSlides($settings)[1]['image']==='','Slide path and alt validation');
$cmp=builderComparison(['builder_comparison'=>'{"heading":"New heading"}']);
bcheck($cmp['heading']==='New heading' && $cmp['title']!=='','Preserve defaults for unsaved comparison fields');
bcheck(count(builderPublicGallery(['builder_gallery_hidden_2'=>'1'],[['id'=>1],['id'=>2]]))===1,'Hide media without removing it');
$low=builderReadiness([],[],[],[]);
$high=builderReadiness([
    'site_name'=>'Charles Gala Venue','address'=>'Kulur, Mangalore','email'=>'venue@example.com',
    'copy_booking_note'=>'Send your date and number of guests.',
    'google_maps_url'=>'https://www.google.com/maps/place/Test',
    'instagram_url'=>'https://instagram.com/example',
    'latitude'=>'12.9','longitude'=>'74.8',
    'seo_faq_json'=>json_encode(array_map(static fn($n)=>['question'=>"Fixture question $n?",'answer'=>"Fixture answer for question number $n."],[1,2,3])),
],[],[],[['id'=>1,'title'=>'The open ground']]);
bcheck(array_keys($low)===['seo','aeo','geo'],'Three distinct indicators');
bcheck($high['aeo']['score']===100 && $high['geo']['score']===100,'Readiness responds to relevant content');
bcheck($low['aeo']['score']<$high['aeo']['score'] && $low['geo']['score']<$high['geo']['score'],'Missing evidence is scored lower');
echo "Builder checks passed.\n";
