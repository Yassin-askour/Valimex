<?php

declare(strict_types=1);
include "../../Config/config.php";
include "../verify.php";
require_once __DIR__ . '/../../../Config/Upload_Security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    message("Méthode non autorisée.", $Prev_Page, "error");
}

$bon_id = isset($_POST['bon_id']) ? intval($_POST['bon_id']) : 0;
$montant_paye_input = isset($_POST['montant_paye']) ? floatval($_POST['montant_paye']) : 0;
$methode_paiement = isset($_POST['methode_paiement']) ? trim($_POST['methode_paiement']) : '';

if ($bon_id <= 0 || $montant_paye_input < 0 || empty($methode_paiement)) {
    message("Paramètres invalides. Veuillez vérifier les informations saisies.", $Prev_Page, "error");
}

try {
    $pdo->beginTransaction();

    /* --------------------------------------------------------
       1. Récupérer le bon avec verrouillage (FOR UPDATE)
       -------------------------------------------------------- */
    $stmt = $pdo->prepare("SELECT * FROM bons_paiement_livreur WHERE id = :id LIMIT 1 FOR UPDATE");
    $stmt->execute([':id' => $bon_id]);
    $bon = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$bon) {
        $pdo->rollBack();
        message("Bon de paiement introuvable.", $Prev_Page, "error");
    }

    // Vérifier que le bon n'est pas déjà entièrement payé
    if ($bon['statut'] === 'Paye') {
        $pdo->rollBack();
        message("Ce bon est déjà entièrement payé.", $Prev_Page, "warning");
    }

    // Vérifier que le montant payé ne dépasse pas le reste
    $reste_actuel = (float) $bon['reste_a_payer'];
    if ($montant_paye_input > $reste_actuel + 0.01) {
        $pdo->rollBack();
        message(
            "Le montant payé (" . number_format($montant_paye_input, 2) . " DH) dépasse le reste à payer (" . number_format($reste_actuel, 2) . " DH).",
            "Liste_Bon_Paiement_Pour_Livreur",
            "error"
        );
    }

    /* --------------------------------------------------------
       2. Calculer les nouveaux totaux
       -------------------------------------------------------- */
    $nouveau_montant_paye = (float) $bon['montant_paye'] + $montant_paye_input;
    $nouveau_reste = max(0, (float) $bon['net_a_payer'] - $nouveau_montant_paye);
    
    if ($nouveau_reste <= 0.01) {
        $nouveau_statut = 'Paye';
        $nouveau_reste = 0;
        $date_paiement = date('Y-m-d H:i:s');
    } else {
        $nouveau_statut = 'Partiellement Paye';
        $date_paiement = $bon['date_paiement'];
    }

    /* --------------------------------------------------------
       3. Gérer l'upload du reçu (optionnel)
       -------------------------------------------------------- */
    $recu_file = $bon['recu_file'];

    if (!empty($_FILES['recu_file']['name'])) {
        $upload_dir = __DIR__ . '/../../Storage/paiements/';
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $file_tmp = $_FILES['recu_file']['tmp_name'];
        $file_name = $_FILES['recu_file']['name'];
        $file_size = $_FILES['recu_file']['size'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'webp'];
        if (valimexUploadExtension($_FILES['recu_file'], $allowed_ext, 5 * 1024 * 1024) === null) {
            $pdo->rollBack();
            message("Type de fichier non autorisé. Formats acceptés : JPG, PNG, GIF, PDF, WEBP.", "Liste_Bon_Paiement_Pour_Livreur", "error");
        }

        if ($file_size > 5 * 1024 * 1024) {
            $pdo->rollBack();
            message("Le fichier est trop volumineux. Taille maximale : 5 Mo.", $Prev_Page, "error");
        }

        $new_file_name = 'recu_bon_' . $bon_id . '_' . time() . '_' . uniqid() . '.' . $file_ext;
        $upload_path = $upload_dir . $new_file_name;

        if (move_uploaded_file($file_tmp, $upload_path)) {
            if (!empty($bon['recu_file']) && file_exists($upload_dir . $bon['recu_file'])) {
                @unlink($upload_dir . $bon['recu_file']);
            }
            $recu_file = $new_file_name;
        } else {
            $pdo->rollBack();
            message("Erreur lors de l'upload du reçu. Veuillez réessayer.", $Prev_Page, "error");
        }
    }

    /* --------------------------------------------------------
       4. Mettre à jour le bon de paiement
       -------------------------------------------------------- */
    $stmt = $pdo->prepare("UPDATE bons_paiement_livreur 
        SET montant_paye = :montant_paye,
            reste_a_payer = :reste_a_payer,
            statut = :statut,
            methode_paiement = :methode_paiement,
            recu_file = :recu_file,
            date_paiement = :date_paiement
        WHERE id = :bon_id");
    
    $stmt->execute([
        ':montant_paye' => $nouveau_montant_paye,
        ':reste_a_payer' => $nouveau_reste,
        ':statut' => $nouveau_statut,
        ':methode_paiement' => $methode_paiement,
        ':recu_file' => $recu_file,
        ':date_paiement' => $date_paiement,
        ':bon_id' => $bon_id
    ]);

    /* --------------------------------------------------------
       5. Si le bon est entièrement payé → Retirer les colis du livreur
       -------------------------------------------------------- */
    if ($nouveau_statut === 'Paye') {
        // Récupérer les IDs des colis depuis le bon (JSON)
        $colisIds = json_decode($bon['colis_ids'] ?? '[]', true);
        
        if (!empty($colisIds) && is_array($colisIds)) {
            $colisIds = array_map('intval', $colisIds);
            $colisIds = array_values(array_filter($colisIds, fn($id) => $id > 0));
            
            if (!empty($colisIds)) {
                $placeholders = implode(',', array_fill(0, count($colisIds), '?'));
                
                // 5.1 — Verrouiller les expéditions liées
                $stmtLock = $pdo->prepare("SELECT id FROM expeditions WHERE id IN ({$placeholders}) FOR UPDATE");
                $stmtLock->execute($colisIds);
                
                // 5.2 — Retirer du livreur + marquer comme payé
                $stmt = $pdo->prepare("UPDATE expeditions 
                    SET statut_paiement = 'Facturé',
                        livreur_id = NULL,
                        livreur_name = NULL
                    WHERE id IN ({$placeholders})");
                $stmt->execute($colisIds);
            }
        }
    }

    $pdo->commit();

    $msg = "Paiement de " . number_format($montant_paye_input, 2) . " DH enregistré avec succès.";
    if ($nouveau_statut === 'Paye') {
        $msg .= " Le bon est désormais entièrement payé et les colis ont été retirés du livreur.";
    } else {
        $msg .= " Reste à payer : " . number_format($nouveau_reste, 2) . " DH.";
    }

    message($msg, $Prev_Page, "success");

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    message("Erreur lors du paiement : " . valimexSafeError($e), $Prev_Page, "error");
}
