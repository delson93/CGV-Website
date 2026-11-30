<?php
require_once __DIR__ . '/../includes/leads.php';
require_once __DIR__ . '/../includes/theme.php';
function check($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
check(themeColor([]) === '#0a1511', 'Default theme');
check(themeColor(['theme_background'=>'</style><script>']) === '#0a1511', 'Unsafe colour fallback');
check(themeColor(['theme_background'=>'#ABCDEF']) === '#abcdef', 'Hex normalization');
check(themeVariables(['theme_background'=>'#ffffff'])['--text'] === '#101510', 'Light colour text');
check(themeVariables(['theme_background'=>'#000000'])['--text'] === '#ffffff', 'Dark colour text');
$event = ['event_id'=>'12345678-1234-1234-1234-123456789012','channel'=>'whatsapp','page_path'=>'/room-booking.php','button_label'=>'Check availability','placement'=>'booking page'];
check(leadEvent($event) === $event, 'Valid event');
foreach ([['channel'=>'unknown'], ['page_path'=>'/test?personal=secret'], ['event_id'=>'bad'], ['button_label'=>['invalid']]] as $invalid) {
    try { leadEvent(array_replace($event, $invalid)); throw new RuntimeException('Invalid payload accepted'); }
    catch (InvalidArgumentException $expected) {}
}
// Use an isolated SQLite table to exercise persistence, deduplication and rate limiting.
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE TABLE contact_clicks (event_id TEXT UNIQUE, channel TEXT, page_path TEXT, button_label TEXT, placement TEXT, ip_address TEXT, created_at TEXT)');
check(recordLead($pdo, $event, '2001:db8::1'), 'IPv6 persisted');
check(recordLead($pdo, $event, '2001:db8::1'), 'Retry accepted');
check((int)$pdo->query('SELECT COUNT(*) FROM contact_clicks')->fetchColumn() === 1, 'Retry deduplicated');
check(!recordLead($pdo, $event, 'visitor-provided-invalid'), 'Invalid IP rejected');
for ($i=1; $i<60; $i++) {
    $next = $event; $next['event_id'] = str_pad((string)$i, 32, '0', STR_PAD_LEFT);
    check(recordLead($pdo, $next, '2001:db8::1'), 'Allowed rate');
}
$event['event_id'] = str_repeat('z', 32);
check(!recordLead($pdo, $event, '2001:db8::1'), 'Rate limit');
check(recordLead($pdo, $event, '192.0.2.2'), 'Independent visitor');
echo "Lead persistence, validation, deduplication, rate limit and theme tests passed.\n";
