<?php
require "../../Config/config.php";
require '../verify.php';

function recalculateBonLivreur(PDO $pdo, int $bon_id, string $current_statut): void
{
    $stmt = $pdo->prepare("SELECT id, prix, frais_livreur FROM expeditions WHERE bon_paiement_id = :bon_id");
    $stmt->execute([':bon_id' => $bon_id]);
    $colis = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $colis_ids = [];
    $montant_total = 0;
    $frais_total = 0;

    foreach ($colis as $row) {
        $colis_ids[] = (int) $row['id'];
        $montant_total += (float) $row['prix'];
        $frais_total += (float) $row['frais_livreur'];
    }

    $net_a_payer = max(0, $montant_total - $frais_total);

    $stmt = $pdo->prepare("SELECT montant_paye FROM bons_paiement_livreur WHERE id = :bon_id");
    $stmt->execute([':bon_id' => $bon_id]);
    $montant_paye = (float) $stmt->fetchColumn();

    $reste_a_payer = max(0, $net_a_payer - $montant_paye);
    $statut = $current_statut;

    if ($montant_paye > 0) {
        $statut = ($reste_a_payer <= 0) ? 'Paye' : 'Partiellement Paye';
    }

    $stmt = $pdo->prepare("
        UPDATE bons_paiement_livreur
        SET colis_ids = :colis_ids,
            nbr_colis_livre = :nbr_colis,
            montant_total = :montant_total,
            frais_livraison = :frais_total,
            net_a_payer = :net_a_payer,
            reste_a_payer = :reste_a_payer,
            statut = :statut
        WHERE id = :bon_id
    ");
    $stmt->execute([
        ':colis_ids' => implode(',', $colis_ids),
        ':nbr_colis' => count($colis),
        ':montant_total' => $montant_total,
        ':frais_total' => $frais_total,
        ':net_a_payer' => $net_a_payer,
        ':reste_a_payer' => $reste_a_payer,
        ':statut' => $statut,
        ':bon_id' => $bon_id
    ]);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../Liste_Bon_Paiement_Pour_Livreur");
    exit;
}

$bon_id = isset($_POST['bon_id']) ? intval($_POST['bon_id']) : 0;
$colis_id = isset($_POST['colis_id']) ? intval($_POST['colis_id']) : 0;
$redirect = "../../Details_Bon_Livreur.php?id=" . $bon_id;

if ($bon_id <= 0 || $colis_id <= 0) {
    message("Donnees invalides.", $redirect, "error");
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT id, reference, statut FROM bons_paiement_livreur WHERE id = :bon_id FOR UPDATE");
    $stmt->execute([':bon_id' => $bon_id]);
    $bon = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$bon) {
        throw new Exception("Bon de paiement introuvable.");
    }

    if ($bon['statut'] !== 'Brouillon') {
        throw new Exception("Ce bon est verrouille. Vous pouvez retirer un colis seulement en Brouillon.");
    }

    $stmt = $pdo->prepare("SELECT id FROM expeditions WHERE id = :colis_id AND bon_paiement_id = :bon_id FOR UPDATE");
    $stmt->execute([
        ':colis_id' => $colis_id,
        ':bon_id' => $bon_id
    ]);

    if (!$stmt->fetchColumn()) {
        throw new Exception("Colis introuvable dans ce bon.");
    }

    $stmt = $pdo->prepare("
        UPDATE expeditions
        SET bon_paiement_id = NULL,
            bon_paiement_ref = NULL,
            statut_paiement = 'Non Payé'
        WHERE id = :colis_id AND bon_paiement_id = :bon_id
    ");
    $stmt->execute([
        ':colis_id' => $colis_id,
        ':bon_id' => $bon_id
    ]);

    recalculateBonLivreur($pdo, $bon_id, $bon['statut']);

    $pdo->commit();
    message("Colis retire du bon avec succes.", $redirect, "success");
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    message(valimexSafeError($e), $redirect, "error");
}
?>
