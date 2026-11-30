<?php
function ensureLeadTable(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS contact_clicks (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        event_id VARCHAR(64) NOT NULL UNIQUE,
        channel VARCHAR(20) NOT NULL,
        page_path VARCHAR(255) NOT NULL,
        button_label VARCHAR(160) NOT NULL,
        placement VARCHAR(80) NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        created_at DATETIME NOT NULL,
        INDEX clicks_created (created_at),
        INDEX clicks_ip_time (ip_address, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->prepare("DELETE FROM contact_clicks WHERE created_at < ?")->execute([gmdate('Y-m-d H:i:s', time() - 90 * 86400)]);
}

function leadEvent(array $data): array {
    $channels = ['whatsapp', 'call', 'email', 'directions', 'contact'];
    if (!in_array($data['channel'] ?? null, $channels, true)) throw new InvalidArgumentException('Invalid channel');
    if (!is_string($data['event_id'] ?? null) || !preg_match('/^[a-zA-Z0-9-]{16,64}$/D', $data['event_id'])) throw new InvalidArgumentException('Invalid event');
    $event = ['event_id' => $data['event_id'], 'channel' => $data['channel']];
    foreach (['page_path' => 255, 'button_label' => 160, 'placement' => 80] as $key => $limit) {
        if (!is_string($data[$key] ?? null) || strlen($data[$key]) > $limit || preg_match('/[\x00-\x1f]/', $data[$key])) throw new InvalidArgumentException('Invalid field');
        $event[$key] = $data[$key];
    }
    if (!preg_match('~^/[a-zA-Z0-9/_.%\-]*$~D', $event['page_path'])) throw new InvalidArgumentException('Invalid page');
    return $event;
}

function recordLead(PDO $pdo, array $event, string $ip): bool {
    if (!filter_var($ip, FILTER_VALIDATE_IP)) return false;
    $rate = $pdo->prepare('SELECT COUNT(*) FROM contact_clicks WHERE ip_address = ? AND created_at >= ?');
    $rate->execute([$ip, gmdate('Y-m-d H:i:s', time() - 60)]);
    if ((int)$rate->fetchColumn() >= 60) return false;
    $sql = 'INSERT INTO contact_clicks (event_id, channel, page_path, button_label, placement, ip_address, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)';
    try {
        $pdo->prepare($sql)->execute([$event['event_id'], $event['channel'], $event['page_path'], $event['button_label'], $event['placement'], $ip, gmdate('Y-m-d H:i:s')]);
    } catch (PDOException $e) {
        if ($e->getCode() !== '23000') throw $e;
        // A retried event is already recorded.
    }
    return true;
}
