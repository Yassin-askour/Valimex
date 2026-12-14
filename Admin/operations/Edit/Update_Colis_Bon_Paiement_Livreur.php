<?php
include "../../Config/config.php";
include "../verify.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    message("Méthode non autorisée.", "Liste_Bon_Paiement_Pour_Livreur", "error");
}

$bon_id = isset($_POST['bon_id']) ? intval($_POST['bon_id']) : 0;
$colis_id = isset($_POST['colis_id']) ? intval($_POST['colis_id']) : 0;
$prix = isset($_POST['prix']) ? floatval($_POST['prix']) : 0;
$frais_livreur = isset($_POST['frais_livreur']) ? floatval($_POST['frais_livreur']) : 0;

if ($bon_id <= 0 || $colis_id <= 0) {
    message("Paramètres invalides.", $Prev_Page, "error");
}

// Vérifier que le bon est en Brouillon
$stmt = $pdo->prepare("SELECT statut FROM bons_paiement_livreur WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $bon_id]);
$bon = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$bon || $bon['statut'] !== 'Brouillon') {
    message("Ce bon n'est pas modifiable (statut: " . ($bon['statut'] ?? 'Inconnu') . ").", $Prev_Page, "error");
}

try {
    $pdo->beginTransaction();
    
    // 1. Mettre à jour le colis
    $stmt = $pdo->prepare("UPDATE expeditions SET prix = :prix, frais_livreur = :frais WHERE id = :colis_id AND bon_paiement_livreur_id = :bon_id");
    $stmt->execute([
        ':prix' => $prix,
        ':frais' => $frais_livreur,
        ':colis_id' => $colis_id,
        ':bon_id' => $bon_id
    ]);
    
    if ($stmt->rowCount() === 0) {
        $pdo->rollBack();
        message("Colis introuvable dans ce bon.", $Prev_Page, "error");
    }
    
    // 2. Recalculer les totaux depuis les colis restants
    $stmt = $pdo->prepare("SELECT SUM(prix) as total_prix, SUM(frais_livreur) as total_frais, COUNT(*) as nbr_colis FROM expeditions WHERE bon_paiement_livreur_id = :bon_id");
    $stmt->execute([':bon_id' => $bon_id]);
    $totaux = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $montant_total = (float) ($totaux['total_prix'] ?? 0);
    $frais_livraison = (float) ($totaux['total_frais'] ?? 0);
    $net_a_payer = max(0, $montant_total - $frais_livraison);
    $nbr_colis = (int) ($totaux['nbr_colis'] ?? 0);
    
    // 3. Récupérer montant payé pour recalculer le reste
    $stmt = $pdo->prepare("SELECT montant_paye FROM bons_paiement_livreur WHERE id = :bon_id");
    $stmt->execute([':bon_id' => $bon_id]);
    $current = $stmt->fetch(PDO::FETCH_ASSOC);
    $montant_paye = (float) ($current['montant_paye'] ?? 0);
    $reste_a_payer = max(0, $net_a_payer - $montant_paye);
    
    // 4. Mettre à jour colis_ids (liste des IDs restants)
    $stmt = $pdo->prepare("SELECT GROUP_CONCAT(id ORDER BY id ASC) as ids FROM expeditions WHERE bon_paiement_livreur_id = :bon_id");
    $stmt->execute([':bon_id' => $bon_id]);
    $ids_result = $stmt->fetch(PDO::FETCH_ASSOC);
    $colis_ids = $ids_result['ids'] ?? '';
    
    // 5. Mettre à jour le bon
    $stmt = $pdo->prepare("UPDATE bons_paiement_livreur 
        SET montant_total = :montant_total, 
            frais_livraison = :frais_livraison, 
            net_a_payer = :net_a_payer, 
            reste_a_payer = :reste_a_payer, 
            nbr_colis_livre = :nbr_colis,
            colis_ids = :colis_ids
        WHERE id = :bon_id");
    $stmt->execute([
        ':montant_total' => $montant_total,
        ':frais_livraison' => $frais_livraison,
        ':net_a_payer' => $net_a_payer,
        ':reste_a_payer' => $reste_a_payer,
        ':nbr_colis' => $nbr_colis,
        ':colis_ids' => $colis_ids,
        ':bon_id' => $bon_id
    ]);
    
    $pdo->commit();
    message("Colis mis à jour avec succès. Totaux du bon recalculés.", $Prev_Page, "success");
    
} catch (Exception $e) {
    $pdo->rollBack();
    message("Erreur lors de la mise à jour: " . valimexSafeError($e), $Prev_Page, "error");
}