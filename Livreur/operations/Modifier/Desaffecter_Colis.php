<?php
include "../../Config/config.php";
include "../verify.php";
header('Content-Type: application/json');

$code_suivi = $_POST['code_suivi'] ?? '';

if (empty($code_suivi)) {
    echo json_encode(['success' => false, 'message' => 'Code suivi vide.']);
    exit;
}

// Njibo l'colis bach nchoufo wach kayn w 3endho livreur
$stmt = $pdo->prepare("SELECT id, livreur_id, bon_distribution_id, is_encours FROM expeditions WHERE tracking_code = ? AND livreur_id = ?");
$stmt->execute([$code_suivi, $user_id]);
$colis = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$colis) {
    echo json_encode(['success' => false, 'message' => 'Colis introuvable.']);
    exit;
}

if ($colis['livreur_id'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Ce colis est déjà désaffecté (livreur_id = 0).']);
    exit;
}

// Update: nrad ga3 les champs NULL/0
$update = $pdo->prepare("UPDATE expeditions SET 
    bon_distribution_ref = NULL,
    bon_distribution_id = NULL,
    livreur_name = NULL,
    livreur_id = 0,
    is_encours = 0
    WHERE id = ? AND livreur_id = ?
");
$update->execute([$colis['id'], $user_id]);

echo json_encode([
    'success' => $update->rowCount() === 1,
    'colis_id' => $colis['id'],
    'was_distribution' => !empty($colis['bon_distribution_id']),
    'was_encours' => $colis['is_encours'] == 1
]);
