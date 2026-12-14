<?php
include "../../Config/config.php";
include "../verify.php";
header('Content-Type: application/json');

$colis_ids = $_POST['colis_ids'] ?? [];

if (empty($colis_ids) || !is_array($colis_ids)) {
    echo json_encode(['success' => false]);
    exit;
}

$distribution_count = 0;
$encours_count = 0;
$desaffected = 0;

foreach ($colis_ids as $id) {
    $stmt = $pdo->prepare("SELECT bon_distribution_id, is_encours FROM expeditions WHERE id = ? AND livreur_id = ?");
    $stmt->execute([$id, $user_id]);
    $colis = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($colis) {
        if (!empty($colis['bon_distribution_id'])) $distribution_count++;
        if ($colis['is_encours'] == 1) $encours_count++;

        $pdo->prepare("UPDATE expeditions SET 
            bon_distribution_ref = NULL,
            bon_distribution_id = NULL,
            livreur_name = NULL,
            livreur_id = 0,
            is_encours = 0
            WHERE id = ? AND livreur_id = ?
        ")->execute([$id, $user_id]);
        $desaffected++;
    }
}

echo json_encode([
    'success' => true,
    'desaffected' => $desaffected,
    'distribution_count' => $distribution_count,
    'encours_count' => $encours_count
]);
