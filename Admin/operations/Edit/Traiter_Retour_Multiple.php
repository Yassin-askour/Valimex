<?php
require "../../Config/config.php";
require '../verify.php';

header('Content-Type: application/json');

$colis_ids = $_POST['colis_ids'] ?? null;

if (empty($colis_ids) || !is_array($colis_ids)) {
    echo json_encode(['success' => false, 'message' => 'Aucun colis sélectionné']);
    exit;
}

$resultats = [];
$erreurs = [];
$bons_valides = [];
$total_annule = 0;
$total_refuse = 0;
$total_traite = 0;

// --- Kol colis khdam bohdha b transaction bohdha ---
foreach ($colis_ids as $colis_id) {
    $colis_id = (int)$colis_id;
    if ($colis_id <= 0) continue;

    try {
        $pdo->beginTransaction();

        // 1. Récupérer la colis
        $stmt = $pdo->prepare("SELECT id, bon_retour_livreur_id, statut, status_code, livreur_id, tracking_code as code 
            FROM expeditions 
            WHERE id = :id
            LIMIT 1 FOR UPDATE
        ");
        $stmt->execute([':id' => $colis_id]);
        $colis = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$colis) {
            $erreurs[] = ['id' => $colis_id, 'erreur' => 'Colis non trouvé'];
            $pdo->rollBack();
            continue;
        }

        // 2. Vérifier que la colis est bien dans un bon de retour
        if (empty($colis['bon_retour_livreur_id'])) {
            $erreurs[] = [
                'id' => $colis_id,
                'code' => $colis['code'],
                'erreur' => 'Cette colis n\'est pas dans un bon de retour livreur'
            ];
            $pdo->rollBack();
            continue;
        }

        // 3. Vérifier que la colis a bien un livreur
        if (empty($colis['livreur_id'])) {
            $erreurs[] = [
                'id' => $colis_id,
                'code' => $colis['code'],
                'erreur' => 'Cette colis n\'a pas de livreur assigné'
            ];
            $pdo->rollBack();
            continue;
        }

        // 4. Récupérer le bon de retour (FOR UPDATE bach ma ykonch conflict)
        $stmt = $pdo->prepare("SELECT id, num_retour, statu 
            FROM bons_retour_livreur 
            WHERE id = :id
            FOR UPDATE
        ");
        $stmt->execute([':id' => $colis['bon_retour_livreur_id']]);
        $bon = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$bon) {
            $erreurs[] = ['id' => $colis_id, 'erreur' => 'Bon de retour non trouvé'];
            $pdo->rollBack();
            continue;
        }

        // 5. Décrémenter num_retour (minimum 0)
        $nouveau_num_retour = max(0, (int)$bon['num_retour'] - 1);

        // 6. Déterminer le nouveau statut du bon
        $nouveau_statut_bon = ($nouveau_num_retour === 0) ? 'Validé' : $bon['statu'];

        // 7. Mettre à jour le bon de retour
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

        // 8. Mettre à jour la colis dans expeditions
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

        // 9. Stats pour le JS
        if ($colis['status_code'] === 'cancelled') $total_annule++;
        if ($colis['status_code'] === 'refused') $total_refuse++;
        $total_traite++;

        $resultats[] = [
            'id' => $colis['id'],
            'code' => $colis['code'],
            'bon_id' => $bon['id'],
            'num_retour_restant' => $nouveau_num_retour,
            'bon_statut' => $nouveau_statut_bon
        ];

        // Ila bon wsel l 0 ou ma kanch Validé men 9bel
        if ($nouveau_num_retour === 0 && $bon['statu'] !== 'Validé') {
            $bons_valides[] = $bon['id'];
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        $erreurs[] = [
            'id' => $colis_id,
            'erreur' => 'Erreur serveur : ' . valimexSafeError($e)
        ];
    }
}

// --- Réponse JSON kamla ---
$message = $total_traite . ' colis traitée(s)';
if (count($bons_valides) > 0) {
    $message .= '. Bon(s) validé(s) : ' . implode(', ', $bons_valides);
}
if (count($erreurs) > 0) {
    $message .= '. ' . count($erreurs) . ' erreur(s).';
}

echo json_encode([
    'success' => $total_traite > 0,
    'message' => $message,
    'total' => $total_traite,
    'annule_count' => $total_annule,
    'refuse_count' => $total_refuse,
    'traitees' => $resultats,
    'erreurs' => $erreurs,
    'bons_valides' => $bons_valides
]);
?>