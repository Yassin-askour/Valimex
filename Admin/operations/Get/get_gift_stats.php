<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';

header('Content-Type: application/json; charset=utf-8');
try {
    $counts = $pdo->query("SELECT COALESCE(SUM(e.status_code = 'delivered'), 0) AS delivered,
        COALESCE(SUM(s.phase = 'return'), 0) AS returns
        FROM active_expeditions e JOIN parcel_statuses s ON s.code = e.status_code")->fetch(PDO::FETCH_ASSOC);
    echo json_encode(['error' => false, 'colis_livres' => (int) $counts['delivered'], 'colis_retours' => (int) $counts['returns']]);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['error' => valimexSafeError($error)]);
}
