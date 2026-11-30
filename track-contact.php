<?php
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Content-Type: application/json');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
// JSON-only requests cannot be posted by cross-origin forms. No CORS access is granted.
if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json'
    || (isset($_SERVER['HTTP_SEC_FETCH_SITE']) && !in_array($_SERVER['HTTP_SEC_FETCH_SITE'], ['same-origin', 'none'], true))) {
    http_response_code(403);
    exit;
}
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '') {
    $parts = parse_url($origin);
    $authority = ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');
    if (strcasecmp($authority, $_SERVER['HTTP_HOST'] ?? '') !== 0) { http_response_code(403); exit; }
}
$body = file_get_contents('php://input', false, null, 0, 4097);
if (strlen($body) > 4096) { http_response_code(413); exit; }
try {
    require_once __DIR__ . '/includes/functions.php';
    require_once __DIR__ . '/includes/leads.php';
    session_write_close();
    $data = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
    if (!is_array($data)) throw new InvalidArgumentException('Invalid event');
    $event = leadEvent($data);
    $settings = getSiteSettings();
    if (($settings['lead_tracking_enabled'] ?? '1') === '0') { http_response_code(204); exit; }
    $pdo = getDB();
    ensureLeadTable($pdo);
    // Trust only the web server's resolved peer IP, never visitor-supplied forwarding headers.
    $saved = recordLead($pdo, $event, $_SERVER['REMOTE_ADDR'] ?? '');
    http_response_code($saved ? 204 : 429);
} catch (InvalidArgumentException | JsonException $e) {
    http_response_code(400);
} catch (Throwable $e) {
    error_log('Contact click could not be recorded.');
    http_response_code(503);
}
