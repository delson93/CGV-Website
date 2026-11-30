<?php
if (!isset($settings, $csrfToken)) { http_response_code(404); exit; }
require_once __DIR__ . '/../includes/leads.php';
$channels = ['whatsapp'=>'WhatsApp', 'call'=>'Call', 'email'=>'Email', 'directions'=>'Directions', 'contact'=>'Contact section'];
$channel = is_string($_GET['channel'] ?? null) && isset($channels[$_GET['channel']]) ? $_GET['channel'] : '';
$days = (int)($_GET['days'] ?? 30);
if (!in_array($days, [7, 30, 90], true)) $days = 30;
$current = max(1, min(100000, (int)($_GET['p'] ?? 1)));
$records = [];
$totals = [];
$total = 0;
$loadError = false;
try {
    ensureLeadTable($pdo);
    $cutoff = gmdate('Y-m-d H:i:s', time() - $days * 86400);
    $params = [$cutoff];
    $where = 'created_at >= ?';
    if ($channel !== '') { $where .= ' AND channel = ?'; $params[] = $channel; }
    $summary = $pdo->prepare('SELECT channel, COUNT(*) AS clicks FROM contact_clicks WHERE ' . $where . ' GROUP BY channel');
    $summary->execute($params);
    foreach ($summary->fetchAll() as $row) { $totals[$row['channel']] = (int)$row['clicks']; $total += (int)$row['clicks']; }
    $pages = max(1, (int)ceil($total / 50));
    $current = min($current, $pages);
    $offset = ($current - 1) * 50;
    $query = $pdo->prepare('SELECT channel, page_path, button_label, placement, ip_address, created_at FROM contact_clicks WHERE ' . $where . ' ORDER BY id DESC LIMIT 50 OFFSET ' . $offset);
    $query->execute($params);
    $records = $query->fetchAll();
} catch (Throwable $e) {
    $loadError = true;
}
?>
<p class="page-intro">Review contact activity from your website. A click indicates interest, but does not confirm a message, connected call or booking. Repeat clicks and shared IP addresses may belong to the same visitor.</p>
<section class="card">
    <h2>Contact tracking</h2>
    <?php adminFormStart('save_tracking', $csrfToken); ?>
    <label class="check"><input type="checkbox" name="tracking_enabled" value="1" <?= ($settings['lead_tracking_enabled'] ?? '1') !== '0' ? 'checked' : '' ?>> Record contact clicks and IP addresses</label>
    <p class="hint">Records are visible only to administrators and retained for 90 days. IP addresses are supplied by the web server. A proxy or VPN may affect the address shown.</p>
    <?php adminSave('Save tracking setting'); ?>
</section>
<section class="card">
    <h2>Contact activity</h2>
    <form method="get" class="form-grid">
        <input type="hidden" name="page" value="leads">
        <label class="field"><span>Period</span><select name="days"><?php foreach ([7,30,90] as $period): ?><option value="<?= $period ?>" <?= $days === $period ? 'selected' : '' ?>>Last <?= $period ?> days</option><?php endforeach; ?></select></label>
        <label class="field"><span>Contact method</span><select name="channel"><option value="">All methods</option><?php foreach ($channels as $key=>$label): ?><option value="<?= $key ?>" <?= $channel === $key ? 'selected' : '' ?>><?= adminEscape($label) ?></option><?php endforeach; ?></select></label>
        <div class="form-actions"><button type="submit">Apply filters</button></div>
    </form>
    <?php if ($loadError): ?>
        <p class="error" role="alert">Contact records could not be loaded. Check the database connection and permission to create the contact_clicks table.</p>
    <?php else: ?>
        <p><strong><?= $total ?></strong> clicks in this period</p>
        <div class="metric-grid"><?php foreach ($channels as $key=>$label): ?><div class="metric"><span><?= adminEscape($label) ?></span><strong><?= $totals[$key] ?? 0 ?></strong></div><?php endforeach; ?></div>
        <?php if (!$records): ?><p>No contact clicks recorded for these filters yet. Tracking begins after this update is deployed.</p>
        <?php else: ?>
        <div style="overflow-x:auto" tabindex="0" role="region" aria-label="Contact click records">
        <table style="width:100%;text-align:left;border-collapse:collapse" cellpadding="12">
            <thead><tr><th scope="col">Time (India)</th><th scope="col">Method</th><th scope="col">Button / location</th><th scope="col">Page</th><th scope="col">IP address</th></tr></thead>
            <tbody><?php foreach ($records as $row): ?>
            <tr>
                <td><?= adminEscape((new DateTimeImmutable($row['created_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('d M Y, H:i:s')) ?></td>
                <td><?= adminEscape($channels[$row['channel']] ?? $row['channel']) ?></td>
                <td><?= adminEscape($row['button_label']) ?><br><small><?= adminEscape($row['placement']) ?></small></td>
                <td><?= adminEscape($row['page_path']) ?></td>
                <td><?= adminEscape($row['ip_address']) ?></td>
            </tr>
            <?php endforeach; ?></tbody>
        </table></div>
        <nav class="form-actions" aria-label="Contact record pages">
            <?php if ($current > 1): ?><a href="?<?= adminEscape(http_build_query(['page'=>'leads','days'=>$days,'channel'=>$channel,'p'=>$current-1])) ?>">Previous</a><?php endif; ?>
            <span>Page <?= $current ?> of <?= $pages ?></span>
            <?php if ($current < $pages): ?><a href="?<?= adminEscape(http_build_query(['page'=>'leads','days'=>$days,'channel'=>$channel,'p'=>$current+1])) ?>">Next</a><?php endif; ?>
        </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
