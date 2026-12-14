<?php
require "../../Config/config.php";
require '../verify.php';
require_once __DIR__ . '/../../../Config/Locations.php';

$location = Admin_URL_ . 'Hubs';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $location);
    exit;
}
valimexRequireFormToken('admin-hubs');

$action = valimexPostText('action');
$id = valimexLocationId($_POST['id'] ?? null);
if (!in_array($action, ['add', 'edit', 'toggle_status', 'delete'], true) || ($action !== 'add' && !$id)) {
    message('Action ou hub invalide.', $location, 'error');
}

try {
    $pdo->beginTransaction();
    $hub = null;
    if ($action !== 'add') {
        $query = $pdo->prepare('SELECT * FROM hubs WHERE id = ? FOR UPDATE');
        $query->execute([$id]);
        $hub = $query->fetch(PDO::FETCH_ASSOC);
        if (!$hub) {
            throw new DomainException('Hub introuvable.');
        }
    }

    $status = match ($action) {
        'add' => 'Active',
        'edit' => valimexPostText('statu'),
        'delete' => 'Bloqué',
        'toggle_status' => valimexHubIsActive($hub['statut']) ? 'Bloqué' : 'Active',
    };
    if (!in_array($status, ['Active', 'Bloqué'], true)) {
        throw new DomainException('Statut du hub invalide.');
    }

    if ($action === 'add' || $action === 'edit') {
        $name = preg_replace('/\s+/u', ' ', valimexPostText('nom'));
        $address = valimexPostText('adresse');
        $phone = valimexPostText('telephone');
        $cityId = valimexLocationId($_POST['ville_id'] ?? null);
        $zoneId = valimexLocationId($_POST['zone_id'] ?? null);
        if (!$name || mb_strlen($name) > 255 || mb_strlen($address) > 500 || mb_strlen($phone) > 50) {
            throw new DomainException('Indiquez un nom de hub valide et vérifiez la longueur de l’adresse et du téléphone.');
        }
    } else {
        $cityId = (int) $hub['ville_id'];
        $zoneId = (int) $hub['zone_id'];
    }

    if ($action === 'add' || $action === 'edit' || $status === 'Active') {
        // Lock the city to serialize competing saves for the same city and hub name.
        $query = $pdo->prepare('SELECT v.name AS city, z.name AS zone, v.statu AS city_status, z.statu AS zone_status
            FROM villes v JOIN zones z ON z.id = v.zones_id WHERE v.id = ? AND z.id = ? FOR UPDATE');
        $query->execute([$cityId, $zoneId]);
        $place = $query->fetch(PDO::FETCH_ASSOC);
        if (!$place) {
            throw new DomainException('Sélectionnez une ville appartenant à la zone choisie.');
        }
        $moved = $hub && ($cityId !== (int) $hub['ville_id'] || $zoneId !== (int) $hub['zone_id']);
        if (($action === 'add' || $moved || $status === 'Active')
            && ($place['city_status'] !== 'Active' || $place['zone_status'] !== 'Active')) {
            throw new DomainException('Sélectionnez une ville et une zone actives.');
        }
        if ($moved && valimexHubHasReferences($pdo, $id)) {
            throw new DomainException('Ce hub est déjà utilisé. Créez un autre hub pour cette ville ou zone afin de préserver l’historique.');
        }
    }

    if ($action === 'add' || $action === 'edit') {
        $duplicate = $pdo->prepare('SELECT id FROM hubs WHERE ville_id = ? AND TRIM(nom) = ? AND id <> ? LIMIT 1');
        $duplicate->execute([$cityId, $name, $id]);
        if ($duplicate->fetchColumn()) {
            throw new DomainException('Un hub porte déjà ce nom dans cette ville.');
        }
    }

    if ($action === 'add') {
        $query = $pdo->prepare('INSERT INTO hubs (nom, zone_id, zone, ville_id, ville, adresse, telephone, statut)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $query->execute([$name, $zoneId, $place['zone'], $cityId, $place['city'], $address, $phone, $status]);
    } elseif ($action === 'edit') {
        $stock = valimexPostText('stock');
        $courier = valimexPostText('default_livreur');
        if (mb_strlen($stock) > 50) {
            throw new DomainException('La valeur du stock est trop longue.');
        }
        if ($courier !== '' && $courier !== (string) $hub['default_livreur']) {
            $query = $pdo->prepare("SELECT id FROM livreurs WHERE id = ? AND hub_id = ? AND zone_id = ? AND statut = 'Active'");
            $query->execute([valimexLocationId($courier), $id, $zoneId]);
            $courier = $query->fetchColumn();
            if (!$courier) {
                throw new DomainException('Sélectionnez l’identifiant d’un livreur actif rattaché à ce hub.');
            }
        }
        $query = $pdo->prepare('UPDATE hubs SET nom = ?, zone_id = ?, zone = ?, ville_id = ?, ville = ?, adresse = ?,
            telephone = ?, statut = ?, stock = ?, default_livreur = ? WHERE id = ?');
        $query->execute([$name, $zoneId, $place['zone'], $cityId, $place['city'], $address, $phone,
            $status, $stock, $courier === '' ? null : $courier, $id]);
    } else {
        $query = $pdo->prepare('UPDATE hubs SET statut = ? WHERE id = ?');
        $query->execute([$status, $id]);
    }

    $pdo->commit();
    message(match ($action) {
        'add' => 'Hub ajouté avec succès.',
        'edit' => 'Hub modifié avec succès.',
        'toggle_status' => 'Statut modifié avec succès.',
        'delete' => 'Hub désactivé. Ses références et son historique sont conservés.',
    }, $location, 'success');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    message(valimexSafeError($error), $location, 'error');
}
