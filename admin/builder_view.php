<?php
if (!isset($settings, $csrfToken)) { http_response_code(404); exit; }
require_once __DIR__ . '/../includes/builder.php';
$pages = builderPages();
foreach ($pages as $key=>&$entry) {
    if (!isset($entry['parts'])) $entry['parts'] = [
        ['Heading, packages & booking notes','main','bookings',$key],
        ['Booking photo & enquiry message','.intro img','offerings',$key],
        ['Venue contact links','#availability','copy','Booking pages','contact'],
    ];
}
unset($entry);
$score = builderReadiness($settings, $about, getOfferings(true), $gallery);
?>
<link rel="stylesheet" href="../assets/css/builder.css?v=1">
<script id="builder-data" type="application/json"><?= json_encode($pages, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script>
<script src="../assets/js/builder.js?v=1" defer></script>
<section class="builder card">
  <div class="builder-toolbar">
    <label><strong>Page</strong> <select id="builder-page"><?php foreach($pages as $key=>$page): ?><option value="<?= adminEscape($key) ?>"><?= adminEscape($page['label']) ?></option><?php endforeach; ?></select></label>
    <div class="builder-devices" role="group" aria-label="Preview size">
      <button type="button" data-size="desktop" aria-pressed="true">Desktop</button>
      <button type="button" data-size="mobile" aria-pressed="false">Mobile</button>
    </div>
    <button type="button" id="builder-refresh" class="secondary">Refresh preview</button>
    <a id="builder-live" href="../" target="_blank" rel="noopener">Open live page ↗</a>
  </div>
  <p class="hint">Click a section or choose it from the list. The preview refreshes after you publish. Links, video and animations don’t run inside the editing preview.</p>
  <div class="builder-grid">
    <div class="builder-preview-shell" data-size="desktop">
      <iframe id="builder-preview" src="../" title="Website editing preview" sandbox="allow-same-origin"></iframe>
    </div>
    <div class="builder-inspector">
      <div class="builder-choices">
        <label><strong>Section</strong> <select id="builder-part" aria-label="Website section"></select></label>
        <div id="builder-actions" aria-label="Section editing tools"></div>
        <button type="button" data-global-panel="appearance" class="secondary">Theme</button>
        <button type="button" data-global-panel="seo" class="secondary">SEO settings</button>
      </div>
      <p id="builder-message" role="status">Select a section to edit.</p>
      <iframe id="builder-panel" title="Selected section settings"></iframe>
      <noscript>Enable JavaScript for the visual workspace, or use the individual editor pages in the sidebar.</noscript>
    </div>
  </div>
</section>
<section class="card" id="builder-readiness" aria-labelledby="readiness-title">
  <div class="card-title"><h2 id="readiness-title">Search & answer readiness</h2><a href="seo.php">Full reports & settings ↗</a></div>
  <p class="hint">Editorial checks for saved website content, not rankings, traffic, Google Maps positions or AI citations.</p>
  <div class="builder-score-grid">
  <?php foreach ($score as $key=>$result): ?>
    <article><h3><?= adminEscape($result['label']) ?></h3><p class="builder-score"><strong data-score="<?= adminEscape($key) ?>"><?= (int)$result['score'] ?></strong>/100</p>
      <ul data-checks="<?= adminEscape($key) ?>"><?php foreach ($result['checks'] as $check): ?><li><?= adminEscape(($check['pass']?'Pass: ':'Improve: ') . $check['label']) ?></li><?php endforeach; ?></ul>
    </article>
  <?php endforeach; ?>
  </div>
</section>
