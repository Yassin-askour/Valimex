<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';

header('Content-Type: application/json; charset=utf-8');
$days = filter_input(INPUT_GET, 'days', FILTER_VALIDATE_INT);
$days = min(365, max(1, $days ?: 30));
try {
    $stmt = $pdo->prepare("WITH RECURSIVE days AS (
        SELECT CURDATE() - INTERVAL ? DAY AS day
        UNION ALL SELECT day + INTERVAL 1 DAY FROM days WHERE day < CURDATE()
    ), shipment_counts AS (
        SELECT DATE(creation_date) AS day, SUM(status_code = 'delivered') AS delivered,
            SUM(status_code = 'cancelled') AS cancelled, SUM(status_code = 'refused') AS refused,
            SUM(s.phase = 'return') AS returned
        FROM active_expeditions e JOIN parcel_statuses s ON s.code = e.status_code
        WHERE creation_date >= CURDATE() - INTERVAL ? DAY GROUP BY DATE(creation_date)
    ), verification_counts AS (
        SELECT DATE(date_creation) AS day, SUM(num_colis_bon_verification) AS verified
        FROM bon WHERE date_creation >= CURDATE() - INTERVAL ? DAY GROUP BY DATE(date_creation)
    )
        SELECT days.day, COALESCE(delivered, 0) AS delivered, COALESCE(cancelled, 0) AS cancelled,
            COALESCE(refused, 0) AS refused, COALESCE(returned, 0) AS returned, COALESCE(verified, 0) AS verified
        FROM days LEFT JOIN shipment_counts USING (day) LEFT JOIN verification_counts USING (day) ORDER BY days.day");
    $stmt->execute([$days, $days, $days]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode([
        'error' => false,
        'dates' => array_column($rows, 'day'),
        'Livre_data' => array_map('intval', array_column($rows, 'delivered')),
        'Annule_data' => array_map('intval', array_column($rows, 'cancelled')),
        'Refuse_data' => array_map('intval', array_column($rows, 'refused')),
        'Retour_data' => array_map('intval', array_column($rows, 'returned')),
        'verification_data' => array_map('intval', array_column($rows, 'verified')),
    ]);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['error' => valimexSafeError($error)]);
}
