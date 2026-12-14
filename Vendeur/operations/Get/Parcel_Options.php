<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require __DIR__ . '/../../includes/Parcel_Pricing.php';
session_write_close();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');

if (isset($_GET['city'])) {
    $city = filter_var($_GET['city'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    try {
        $rate = $city ? valimexDeliveryRate($pdo, (int) $user_id, $city, false, valimexLocationId($_GET['zone'] ?? null)) : null;
        if (!$rate) http_response_code(404);
        echo json_encode(['rate' => $rate, 'message' => $rate ? null : 'Le tarif de cette ville est indisponible.'], JSON_INVALID_UTF8_SUBSTITUTE);
    } catch (DomainException $error) {
        http_response_code(422);
        echo json_encode(['rate' => null, 'message' => $error->getMessage()], JSON_INVALID_UTF8_SUBSTITUTE);
    }
    exit;
}

$term = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
$cursor = filter_var($_GET['cursor'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$params = [(int) $user_id];
$conditions = "vendeur_id = ? AND statu = 'Valide' AND quantites_disponibles > 0";
if ($term !== '') {
    $pattern = '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    $conditions .= " AND (title LIKE ? ESCAPE '!' OR stock_id LIKE ? ESCAPE '!')";
    array_push($params, $pattern, $pattern);
}
if ($cursor !== false) {
    $conditions .= ' AND id < ?';
    $params[] = $cursor;
}
$stmt = $pdo->prepare("SELECT id, stock_id AS reference, title, photo, quantites_disponibles AS available
    FROM stock WHERE $conditions ORDER BY id DESC LIMIT 13");
$stmt->execute($params);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
$more = count($items) > 12;
if ($more) {
    array_pop($items);
}
foreach ($items as &$item) {
    $item['photo'] = sellerStockPhoto($item['photo']);
}
unset($item);
echo json_encode(['items' => $items, 'next' => $more ? end($items)['id'] : null],
    JSON_INVALID_UTF8_SUBSTITUTE);

