<?php
require __DIR__ . '/../../Config/config.php';
$adminUsesPageFlash = true;
require __DIR__ . '/../verify.php';
require __DIR__ . '/../../includes/Pickup_Assignment.php';
require_once __DIR__ . '/../../../Config/Parcel_Actions.php';

valimexRequireFormToken('admin-pickup-list');
$draw = (int) ($_POST['draw'] ?? 0);
try {
    $order = ['reference' => 'r.ramassage_id', 'seller' => 'r.vendeur_name', 'location' => 'r.vendeur_ville',
        'quantity' => 'r.quantite', 'date' => 'r.creation_date', 'status' => 'r.statu', 'courier' => 'r.livreur_name'];
    $column = $order[$_POST['order'][0]['name'] ?? ''] ?? 'r.creation_date';
    $direction = ($_POST['order'][0]['dir'] ?? '') === 'asc' ? 'ASC' : 'DESC';
    $limit = max(1, min(100, (int) ($_POST['length'] ?? 20)));
    $offset = max(0, (int) ($_POST['start'] ?? 0));
    $open = "r.statu IN ('" . implode("','", ADMIN_PICKUP_OPEN) . "')";
    $pending = "$open AND COALESCE(r.livreur_id, 0) = 0";
    $assigned = "$open AND r.livreur_id > 0";
    $complete = "r.statu = 'Ramassé'";
    $filter = match (valimexPostText('view')) {
        'pending' => [$pending], 'assigned' => [$assigned], 'complete' => [$complete], default => [],
    };
    $params = [];
    $locationCache = [];
    if (($search = valimexPostText('query')) !== '') {
        $filter[] = '(r.ramassage_id LIKE ? OR r.vendeur_name LIKE ? OR r.vendeur_ville LIKE ?)';
        array_push($params, ...array_fill(0, 3, '%' . $search . '%'));
    }
    foreach (['status' => 'r.statu = ?', 'city' => 'r.vendeur_ville LIKE ?', 'courier' => 'COALESCE(l.nom_complet, r.livreur_name) LIKE ?'] as $field => $condition) {
        if (($value = valimexPostText($field)) === '') continue;
        $filter[] = $condition;
        $params[] = $field === 'status' ? $value : '%' . $value . '%';
    }
    if ($zone = valimexLocationId(valimexPostText('zone'))) {
        $cities = [];
        foreach ($pdo->query('SELECT DISTINCT vendeur_ville FROM ramassage')->fetchAll(PDO::FETCH_COLUMN) as $label) {
            $locationCache[$label] = adminPickupLocation($pdo, $label);
            if ($locationCache[$label]['zone_id'] === $zone) $cities[] = $label;
        }
        $filter[] = $cities ? 'r.vendeur_ville IN (' . implode(',', array_fill(0, count($cities), '?')) . ')' : '1 = 0';
        array_push($params, ...$cities);
    }
    $from = parcelActionDate(valimexPostText('from'));
    $to = parcelActionDate(valimexPostText('to'));
    if ($from && $to && $from > $to) throw new DomainException('La date de début doit précéder la date de fin.');
    if ($from) {
        $filter[] = 'r.creation_date >= ?';
        $params[] = $from;
    }
    if ($to) {
        $filter[] = 'r.creation_date < DATE_ADD(?, INTERVAL 1 DAY)';
        $params[] = $to;
    }

    $metrics = $pdo->query("SELECT COUNT(*) AS total, SUM($pending) AS pending, SUM($assigned) AS assigned,
        SUM($complete) AS complete, SUM(CASE WHEN r.type = 'Colis' THEN r.quantite ELSE 0 END) AS parcels
        FROM ramassage r")->fetch(PDO::FETCH_ASSOC);
    $source = ' FROM ramassage r LEFT JOIN livreurs l ON l.id = r.livreur_id';
    $where = $filter ? ' WHERE ' . implode(' AND ', $filter) : '';
    $count = $pdo->prepare('SELECT COUNT(*)' . $source . $where);
    $count->execute($params);
    $totalFiltered = (int) $count->fetchColumn();
    $stmt = $pdo->prepare("SELECT r.id, r.ramassage_id, r.vendeur_name, r.vendeur_ville, r.livreur_id,
        COALESCE(NULLIF(l.nom_complet, ''), NULLIF(r.livreur_name, '')) AS courier_name, r.quantite, r.type, r.statu,
        DATE_FORMAT(r.creation_date, '%d/%m/%Y %H:%i') AS created" . $source . $where
        . " ORDER BY $column $direction, r.id $direction LIMIT $limit OFFSET $offset");
    $stmt->execute($params);
    $rows = [];
    foreach ($stmt as $row) {
        $location = $locationCache[$row['vendeur_ville']] ??= adminPickupLocation($pdo, $row['vendeur_ville']);
        $rows[] = ['id' => (int) $row['id'], 'reference' => $row['ramassage_id'], 'seller' => $row['vendeur_name'] ?? '',
            'city' => $location['city'], 'zone' => $location['zone'], 'quantity' => (int) $row['quantite'],
            'type' => $row['type'], 'date' => $row['created'], 'status' => $row['statu'], 'courier' => $row['courier_name'],
            'courier_id' => (int) $row['livreur_id'], 'open' => adminPickupOpen($row)];
    }
    adminPickupJson(['draw' => $draw, 'recordsTotal' => (int) $metrics['total'], 'recordsFiltered' => $totalFiltered,
        'data' => $rows, 'metrics' => array_map('intval', $metrics)]);
} catch (Throwable $error) {
    adminPickupJson(['draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => [],
        'message' => valimexSafeError($error)], $error instanceof DomainException ? 400 : 500);
}
