<?php
require "../../Config/config.php";
require '../verify.php';

header('Content-Type: application/json');

// --- DEBUG: Ila bghiti tchof chno jay f POST, khelli had line mftou7 ---
// file_put_contents('debug.log', date('Y-m-d H:i:s') . " POST: " . print_r($_POST, true) . "\n", FILE_APPEND);

$code_colis = $_POST['code_suivi'] ?? null;

if (empty($code_colis)) {
    echo json_encode(['success' => false, 'message' => 'Code colis manquant']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Récupérer la colis (KHELLI BALAK: tracking_code wla code ?)
    // Ila kant lcolumn f DB ssmitha tracking_code, bedel ta7t
    $stmt = $pdo->prepare("SELECT id, bon_retour_livreur_id, statut, status_code, livreur_id, tracking_code as code 
        FROM expeditions 
        WHERE tracking_code = :code
        LIMIT 1 FOR UPDATE
    ");
    $stmt->execute([':code' => $code_colis]);
    $colis = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$colis) {
        echo json_encode(['success' => false, 'message' => 'Colis non trouvé (code: ' . $code_colis . ')']);
        $pdo->rollBack();
        exit;
    }

    // 2. Vérifier que la colis est bien dans un bon de retour
    if (empty($colis['bon_retour_livreur_id'])) {
        echo json_encode([
            'success' => false, 
            'message' => 'Erreur : Cette colis n\'est pas dans un bon de retour livreur'
        ]);
        $pdo->rollBack();
        exit;
    }

    // 3. Vérifier que la colis a bien un livreur
    if (empty($colis['livreur_id'])) {
        echo json_encode([
            'success' => false, 
            'message' => 'Erreur : Cette colis n\'a pas de livreur assigné'
        ]);
        $pdo->rollBack();
        exit;
    }

    // 4. Sauvegarder le statut original bach n3tih l JS
    $statut_original = $colis['statut'];

    // 5. Récupérer le bon de retour
    $stmt = $pdo->prepare("SELECT id, num_retour, statu 
        FROM bons_retour_livreur 
        WHERE id = :id
        FOR UPDATE
    ");
    $stmt->execute([':id' => $colis['bon_retour_livreur_id']]);
    $bon = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$bon) {
        echo json_encode(['success' => false, 'message' => 'Bon de retour non trouvé']);
        $pdo->rollBack();
        exit;
    }

    // 6. Décrémenter num_retour (minimum 0)
    $nouveau_num_retour = max(0, (int)$bon['num_retour'] - 1);

    // 7. Déterminer le nouveau statut du bon
    $nouveau_statut_bon = ($nouveau_num_retour === 0) ? 'Validé' : $bon['statu'];

    // 8. Mettre à jour le bon de retour
    $stmt = $pdo->prepare("UPDATE bons_retour_livreur 
        SET num_retour = :num_retour, 
            statu = :statu
        WHERE id = :id
    ");
    $stmt->execute([
        ':num_retour' => $nouveau_num_retour,
        ':statu' => $nouveau_statut_bon,
        ':id' => $bon['id']
    ]);

    // 9. Mettre à jour la colis dans expeditions
    $stmt = $pdo->prepare("UPDATE expeditions 
        SET statut = 'Retour Entrepot',
            livreur_id = NULL,
            livreur_name = NULL,
            livreur_phone = NULL,
            bon_retour_livreur_id = NULL
        WHERE id = :id AND status_code IN ('cancelled', 'refused')
    ");
    $stmt->execute([':id' => $colis['id']]);
    if ($stmt->rowCount() !== 1) throw new DomainException('Ce colis ne peut pas être reçu en retour.');

    $pdo->commit();

    // Message selon le cas
    if ($nouveau_num_retour === 0) {
        $message = 'Colis traitée avec succès. Bon de retour N°' . $bon['id'] . ' est maintenant Validé.';
    } else {
        $message = 'Colis traitée avec succès. Reste ' . $nouveau_num_retour . ' colis dans le bon.';
    }

    echo json_encode([
        'success' => true,
        'message' => $message,
        'colis_id' => $colis['id'],           // ← HADI JDDIDA (khassa l JS)
        'statut' => parcelStatusView($colis['status_code'], $statut_original)['label'],
        'previous_status_code' => $colis['status_code'],
        'main_status' => parcelStatusView('return_received'),          // ← HADI JDDIDA (khassa l stats)
        'data' => [
            'colis_code' => $colis['code'],
            'bon_id' => $bon['id'],
            'num_retour_restant' => $nouveau_num_retour,
            'bon_statut' => $nouveau_statut_bon
        ]
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode([
        'success' => false, 
        'message' => 'Erreur serveur : ' . valimexSafeError($e)
    ]);
}
?>