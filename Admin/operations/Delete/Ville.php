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
if (!$id) {
    message('Identifiant invalide.', $location, 'error');
}

try {
    $pdo->beginTransaction();
    $query = $pdo->prepare('SELECT id FROM villes WHERE id = ? FOR UPDATE');
    $query->execute([$id]);
    if (!$query->fetchColumn()) {
        throw new DomainException('Emplacement introuvable.');
    }
    valimexRequireNoActiveHubs($pdo, 'ville_id', $id);
    $query = $pdo->prepare("UPDATE villes SET statu = 'Archive' WHERE id = ?");
    $query->execute([$id]);
    $pdo->commit();
    message('Emplacement conservé dans l’historique et retiré du service.', $location, 'success');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    message(valimexSafeError($error), $location, 'error');
}
