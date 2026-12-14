<?php
require "../../Config/config.php";
require '../verify.php';
require_once __DIR__ . '/../../../Config/Locations.php';

$location = Admin_URL_ . 'Liste_Villes';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $location);
    exit;
}
valimexRequireFormToken('admin-ville-catalog');
$id = valimexLocationId($_POST['ville_id'] ?? null);
$status = valimexPostText('new_status');
if (!$id || !in_array($status, ['Active', 'Inactive', 'Archive'], true)) {
    message('Identifiant ou statut invalide.', $location, 'error');
}

try {
    $pdo->beginTransaction();
    $query = $pdo->prepare('SELECT id FROM villes WHERE id = ? FOR UPDATE');
    $query->execute([$id]);
    if (!$query->fetchColumn()) {
        throw new DomainException('Emplacement introuvable.');
    }
    if ($status !== 'Active') {
        valimexRequireNoActiveHubs($pdo, 'ville_id', $id);
    }
    $query = $pdo->prepare('UPDATE villes SET statu = ? WHERE id = ?');
    $query->execute([$status, $id]);
    $pdo->commit();
    message('Statut modifié avec succès.', $location, 'success');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    message(valimexSafeError($error), $location, 'error');
}
