<?php
require "../../Config/config.php";
require '../verify.php';
require_once __DIR__ . '/../../../Config/Locations.php';

$location = Admin_URL_ . 'Liste_Zones';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $location);
    exit;
}
valimexRequireFormToken('admin-zone-catalog');
$id = valimexLocationId($_POST['zone_id'] ?? null);
$status = valimexPostText('new_status');
if (!$id || !in_array($status, ['Active', 'Inactive'], true)) {
    message('Identifiant ou statut invalide.', $location, 'error');
}

try {
    $pdo->beginTransaction();
    $query = $pdo->prepare('SELECT id FROM zones WHERE id = ? FOR UPDATE');
    $query->execute([$id]);
    if (!$query->fetchColumn()) {
        throw new DomainException('Emplacement introuvable.');
    }
    if ($status !== 'Active') {
        valimexRequireNoActiveHubs($pdo, 'zone_id', $id);
    }
    $query = $pdo->prepare('UPDATE zones SET statu = ? WHERE id = ?');
    $query->execute([$status, $id]);
    $pdo->commit();
    message('Statut modifié avec succès.', $location, 'success');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    message(valimexSafeError($error), $location, 'error');
}
