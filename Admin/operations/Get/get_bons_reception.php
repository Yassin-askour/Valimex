<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../../Config/Locations.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$status = valimexPostText('statut');
$archive = $status === 'deleted';
$conditions = [$archive ? 'b.deleted_at IS NOT NULL' : 'b.deleted_at IS NULL'];
$params = [];
$searchData = is_array($_POST['search'] ?? null) ? $_POST['search'] : [];
$search = is_string($searchData['value'] ?? null) ? mb_substr(trim($searchData['value']), 0, 100) : '';
if ($search !== '') {
    $conditions[] = '(b.reference LIKE ? OR h.nom LIKE ? OR z.name LIKE ? OR COALESCE(u.name, l.nom_complet) LIKE ?)';
    array_push($params, ...array_fill(0, 4, '%' . $search . '%'));
}
if (in_array($status, ['Nouveau', 'Enregistré'], true)) {
    $conditions[] = 'b.statut = ?';
    $params[] = $status;
}
foreach (['zone_id' => 'z.id', 'hub_id' => 'b.hub_id'] as $filter => $column) {
    if ($id = valimexLocationId($_POST[$filter] ?? null)) {
        $conditions[] = "$column = ?";
        $params[] = $id;
    }
}
foreach (['createur' => 'created_by', 'enregistreur' => 'registered_by'] as $filter => $column) {
    $value = valimexPostText($filter);
    if (preg_match('/^(admin|courier):([0-9]+)$/D', $value, $actor) && ($id = valimexLocationId($actor[2]))) {
        $conditions[] = 'b.' . $column . ($actor[1] === 'courier' ? '_courier' : '') . ' = ?';
        $params[] = $id;
    } elseif ($id = valimexLocationId($value)) {
        $conditions[] = "b.$column = ?";
        $params[] = $id;
    }
}
$date = valimexPostText('date');
if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) && date('Y-m-d', strtotime($date)) === $date) {
    $field = valimexPostText('date_type') === 'date_enregistrement' ? 'b.date_enregistrement' : 'b.date_creation';
    $conditions[] = "$field >= ? AND $field < DATE_ADD(?, INTERVAL 1 DAY)";
    array_push($params, $date, $date);
}
$join = ' FROM bons_reception b LEFT JOIN hubs h ON h.id=b.hub_id
    LEFT JOIN zones z ON z.id=COALESCE(b.reception_zone_id,h.zone_id)
    LEFT JOIN users u ON u.id=b.created_by LEFT JOIN livreurs l ON l.id=b.created_by_courier ';
$where = ' WHERE ' . implode(' AND ', $conditions);
$order = ['b.reference', 'h.nom', 'z.name', 'b.statut', 'b.total_colis', 'COALESCE(u.name, l.nom_complet)', 'b.date_creation', 'b.date_enregistrement'];
$requested = $_POST['order'][0] ?? null;
$index = is_array($requested) ? (int) ($requested['column'] ?? 6) : 6;
$direction = is_array($requested) && ($requested['dir'] ?? '') === 'asc' ? 'ASC' : 'DESC';
$sort = $order[$index] ?? 'b.date_creation';
$start = max(0, (int) valimexPostText('start'));
$limit = max(1, min(100, (int) (valimexPostText('length') ?: 10)));

try {
    $total = $pdo->query('SELECT COUNT(*) FROM bons_reception b WHERE ' . $conditions[0])->fetchColumn();
    $count = $pdo->prepare('SELECT COUNT(*)' . $join . $where);
    $count->execute($params);
    $filtered = $count->fetchColumn();
    $query = $pdo->prepare('SELECT b.reference, b.statut, b.deleted_at, b.total_colis, h.nom AS hub, z.name AS zone,
        COALESCE(u.name, l.nom_complet) AS creator, b.date_creation, b.date_enregistrement' . $join . $where
        . " ORDER BY $sort $direction, b.id DESC LIMIT $limit OFFSET $start");
    $query->execute($params);
    $data = [];
    foreach ($query->fetchAll() as $row) {
        $url = Admin_URL_ . 'Reception?reference=' . rawurlencode($row['reference']);
        $open = !$row['deleted_at'] && $row['statut'] === 'Nouveau';
        $label = $row['deleted_at'] ? 'Supprimé' : ($open ? 'Ouvert' : 'Clôturé');
        $tone = $row['deleted_at'] ? 'secondary' : ($open ? 'info' : 'success');
        $data[] = [
            '<a class="fw-semibold" href="' . parcelText($url) . '">' . parcelText($row['reference']) . '</a>',
            parcelText($row['hub'] ?? '—'),
            parcelText($row['zone'] ?? '—'),
            '<span class="badge bg-label-' . $tone . '">' . $label . '</span>',
            (int) $row['total_colis'],
            parcelText($row['creator'] ?? '—'),
            parcelText($row['date_creation'] ? date('d/m/Y H:i', strtotime($row['date_creation'])) : '—'),
            parcelText($row['date_enregistrement'] ? date('d/m/Y H:i', strtotime($row['date_enregistrement'])) : '—'),
            '<div class="d-flex flex-wrap gap-1"><a class="btn btn-sm btn-outline-primary" href="' . parcelText($url) . '">'
                . ($open ? 'Scanner' : 'Consulter') . '</a>'
                . ($open && (int) $row['total_colis'] === 0
                    ? '<a class="btn btn-sm btn-outline-danger" href="' . parcelText($url . '&supprimer=1') . '">Supprimer</a>' : '')
                . '</div>',
        ];
    }
    echo json_encode(['draw' => (int) valimexPostText('draw'), 'recordsTotal' => (int) $total,
        'recordsFiltered' => (int) $filtered, 'data' => $data], JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['error' => valimexSafeError($error)]);
}
