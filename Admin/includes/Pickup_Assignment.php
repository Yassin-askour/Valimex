<?php
require_once __DIR__ . '/../../Config/Admin_Parcel_Status.php';

const ADMIN_PICKUP_OPEN = ['En Attente Ramassage', 'Ramassage En Cour', 'Reporté', 'Ramassage Reporté'];
const ADMIN_PICKUP_LIMIT = 100;

function adminPickupJson(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function adminPickupIds(): array
{
    $input = $_POST['ids'] ?? [];
    if (!is_array($input) || !$input || count($input) > ADMIN_PICKUP_LIMIT) {
        throw new DomainException('Sélectionnez de 1 à ' . ADMIN_PICKUP_LIMIT . ' ramassages.');
    }
    $ids = array_map('valimexLocationId', $input);
    if (in_array(0, $ids, true) || count(array_unique($ids)) !== count($ids)) {
        throw new DomainException('La sélection contient un ramassage invalide ou répété.');
    }
    sort($ids, SORT_NUMERIC);
    return $ids;
}

function adminPickupExpectedCourier(array $ids): int
{
    $expected = valimexPostText('expected_courier_id');
    if ($expected === '') return 0;
    if (count($ids) !== 1 || !($id = valimexLocationId($expected))) {
        throw new DomainException('Sélectionnez un seul bon pour changer le livreur affecté.');
    }
    return $id;
}

function adminPickupLocation(PDO $pdo, string $label, bool $lock = false): array
{
    $name = trim(html_entity_decode($label, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $city = valimexPickupCity($pdo, $name, $lock);
    $zone = null;
    if (!empty($city['zones_id'])) {
        $stmt = $pdo->prepare('SELECT id, name, statu FROM zones WHERE id = ?' . ($lock ? ' LOCK IN SHARE MODE' : ''));
        $stmt->execute([$city['zones_id']]);
        $zone = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    if ($name === '') {
        $issue = 'La ville de ramassage est manquante.';
    } elseif (!$city) {
        $issue = 'La ville de ramassage est inconnue, inactive ou ambiguë dans le catalogue.';
    } elseif (!$zone) {
        $issue = 'La ville de ramassage n’a pas de zone opérationnelle.';
    } elseif ($zone['statu'] !== 'Active') {
        $issue = 'La zone de ramassage est inactive.';
    } else {
        $issue = null;
    }
    return ['city' => $name, 'zone' => $zone['name'] ?? '', 'zone_id' => (int) ($zone['id'] ?? 0), 'issue' => $issue];
}

function adminPickupOpen(array $pickup): bool
{
    return in_array($pickup['statu'], ADMIN_PICKUP_OPEN, true);
}

function adminPickupSelection(PDO $pdo, array $ids, int $expected, bool $lock = false): array
{
    $keys = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM ramassage WHERE id IN ($keys) ORDER BY id" . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute($ids);
    $rows = $stmt->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
    $locations = [];
    $selection = [];
    foreach ($ids as $id) {
        $pickup = $rows[$id] ?? null;
        if (!$pickup) {
            $selection[$id] = ['id' => $id, 'reference' => '#' . $id, 'city' => '', 'zone' => '', 'zone_id' => 0,
                'issue' => 'Ce bon est introuvable.'];
            continue;
        }
        $location = $locations[$pickup['vendeur_ville']] ??= adminPickupLocation($pdo, $pickup['vendeur_ville'], $lock);
        $pickup['id'] = $id;
        $courier = (int) $pickup['livreur_id'];
        if (!adminPickupOpen($pickup)) {
            $location['issue'] = 'Statut incompatible (' . $pickup['statu'] . ').';
        } elseif ($courier !== $expected) {
            $location['issue'] = 'L’affectation a changé depuis la sélection. Actualisez la liste.';
        }
        $selection[$id] = ['id' => $id, 'reference' => $pickup['ramassage_id'], 'pickup' => $pickup] + $location;
    }
    return $selection;
}

function adminPickupCouriers(PDO $pdo, int $id = 0, bool $lock = false): array
{
    if ($lock) {
        $courierRow = $pdo->prepare('SELECT id FROM livreurs WHERE id = ? FOR UPDATE');
        $courierRow->execute([$id]);
        $courierRow->closeCursor();
    }
    $stmt = $pdo->prepare("SELECT l.id, l.nom_complet, l.type, l.zone_id, l.setup_pending, l.managed_access,
        h.id AS depot_id, h.statut AS depot_status, h.zone_id AS depot_zone, h.ville AS city, z.name AS zone, z.statu AS zone_status,
        EXISTS (SELECT 1 FROM account_permission_grants g WHERE g.courier_id = l.id AND g.permission_code = 'pickups.read') AS pickup_access
        FROM livreurs l LEFT JOIN hubs h ON h.id = l.hub_id LEFT JOIN zones z ON z.id = h.zone_id
        WHERE l.statut = 'Active'" . ($id ? ' AND l.id = ?' : '') . ' ORDER BY l.nom_complet, l.id' . ($lock ? ' LOCK IN SHARE MODE' : ''));
    $stmt->execute($id ? [$id] : []);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function adminPickupCourierIssue(array $courier): ?string
{
    if ((int) $courier['setup_pending'] || ((int) $courier['managed_access'] && !(int) $courier['pickup_access'])) {
        return 'Le livreur n’a pas d’accès actif aux ramassages.';
    }
    if (!$courier['depot_id'] || !$courier['depot_zone'] || trim((string) $courier['city']) === ''
        || ((int) $courier['zone_id'] && (int) $courier['zone_id'] !== (int) $courier['depot_zone'])) {
        return 'Le hub, sa ville ou la zone du livreur est manquant ou incohérent.';
    }
    if (!valimexHubIsActive($courier['depot_status']) || $courier['zone_status'] !== 'Active') {
        return 'Le hub ou la zone du livreur est inactif.';
    }
    return null;
}

function adminPickupConflicts(array $selection, array $courier, int $expected): array
{
    $issues = [];
    $courierIssue = adminPickupCourierIssue($courier);
    foreach ($selection as $item) {
        $issue = $item['issue'] ?? $courierIssue;
        if ($issue === null && (int) $courier['depot_zone'] !== $item['zone_id']) {
            $issue = 'La zone du bon (' . $item['zone'] . ') est différente de celle du livreur (' . $courier['zone'] . ').';
        }
        if ($issue === null && (int) $courier['id'] === $expected) {
            $issue = 'Ce bon est déjà affecté à ce livreur.';
        }
        if ($issue !== null) $issues[] = ['id' => $item['id'], 'reference' => $item['reference'], 'reason' => $issue];
    }
    return $issues;
}
