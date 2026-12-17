<?php
require "../../Config/config.php";
require "../verify.php";
require_once __DIR__ . '/../../../Config/Locations.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../Ajouter_Bon_Retour");
    exit();
}

$hub_id     = isset($_POST['hub_id']) ? (int)$_POST['hub_id'] : 0;
$livreur_id = isset($_POST['livreur_id']) ? (int)$_POST['livreur_id'] : 0;

if ($hub_id <= 0 || $livreur_id <= 0) {
    message("Veuillez choisir un Hub et un Livreur valides.", "../../Ajouter_Bon_Retour", "error");
    exit();
}

try {
    // ==========================================
    // TRANSACTION (Rollback ready)
    // ==========================================
    $pdo->beginTransaction();

    $hub = valimexHubLocation($pdo, $hub_id, false);
    if (!$hub) {
        throw new DomainException('Hub introuvable.');
    }

    // Previously assigned work can still be reconciled after a hub is blocked.
    $stmt = $pdo->prepare("SELECT id, nom_complet FROM livreurs
        WHERE id = ? AND hub_id = ? AND zone_id = ? AND statut = 'Active' FOR UPDATE");
    $stmt->execute([$livreur_id, $hub_id, $hub['zone_id']]);
    $livreur = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$livreur) {
        throw new DomainException('Sélectionnez un livreur actif rattaché à ce hub.');
    }

    // ======================================================================
    // Récupération des colis : livreur_id choisi + statut Annulé / Refusé
    // (bla ma ykouno deja dakhelin f un bon retour, bach ma ytkrarouch)
    // ======================================================================
    $stmt = $pdo->prepare("SELECT id, status_code FROM active_expeditions WHERE livreur_id = :livreur_id AND status_code IN ('cancelled', 'refused') AND bon_retour_livreur_id IS NULL ORDER BY id FOR UPDATE");
    $stmt->execute([':livreur_id' => $livreur_id]);
    $colis_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($colis_list)) {
        throw new Exception("Aucun colis Annulé ou Refusé trouvé pour ce livreur.");
    }

    // Calcul des compteurs
    $num_colis  = count($colis_list);
    $num_annule = count(array_filter($colis_list, fn($c) => $c['status_code'] === 'cancelled'));
    $num_refuse = count(array_filter($colis_list, fn($c) => $c['status_code'] === 'refused'));
    $num_retour = $num_colis; // ga3 les colis li f had lbon homa retours

    // IDs des colis (JSON f colis_ids)
    $colis_ids = json_encode(array_column($colis_list, 'id'));

    // ==============================
    // Génération référence Bon Retour Livreur
    // ==============================
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $reference_bon = 'BRL-';
    for ($i = 0; $i < 10; $i++) {
        $reference_bon .= $characters[random_int(0, strlen($characters) - 1)];
    }

    // ==============================
    // Insertion Bon Retour Livreur
    // ==============================
    $sql = "INSERT INTO bons_retour_livreur
            (reference, hub_id, hub_name, zone_id, zone_name, livreur_id, livreur_name,
             colis_ids, num_colis, num_annule, num_refuse, num_retour, statu)
            VALUES
            (:reference, :hub_id, :hub_name, :zone_id, :zone_name, :livreur_id, :livreur_name,
             :colis_ids, :num_colis, :num_annule, :num_refuse, :num_retour, 'Brouillon')";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':reference'    => $reference_bon,
        ':hub_id'       => $hub['id'],
        ':hub_name'     => $hub['nom'],
        ':zone_id'      => $hub['zone_id'],
        ':zone_name'    => $hub['zone'],
        ':livreur_id'   => $livreur['id'],
        ':livreur_name' => $livreur['nom_complet'],
        ':colis_ids'    => $colis_ids,
        ':num_colis'    => $num_colis,
        ':num_annule'   => $num_annule,
        ':num_refuse'   => $num_refuse,
        ':num_retour'   => $num_retour
    ]);

    $bon_retour_livreur_id = $pdo->lastInsertId();

    // ======================================================================
    // Liaison : nupdatiw les colis bach irbouto b hadak lbon retour
    // ======================================================================
    $stmt = $pdo->prepare("
        UPDATE expeditions
        SET bon_retour_livreur_id = :bon_id,
            bon_retour_livreur_ref = :bon_ref
        WHERE livreur_id = :livreur_id
          AND status_code IN ('cancelled', 'refused')
          AND bon_retour_livreur_id IS NULL
    ");
    $stmt->execute([
        ':bon_id'     => $bon_retour_livreur_id,
        ':bon_ref'    => $reference_bon,
        ':livreur_id' => $livreur_id
    ]);

    // ==========================================
    // COMMIT
    // ==========================================
    $pdo->commit();

    header("Location: ../../Bon_Retour_Livreur?id=" . urlencode($reference_bon));
    exit();

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erreur Transaction BRL : " . valimexSafeError($e));
    message(
        "Une erreur est survenue lors de la création du bon de retour. Aucune modification n'a été enregistrée.",
        "../../Ajouter_Bon_Retour",
        "error"
    );
    exit();

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    message(valimexSafeError($e), "../../Ajouter_Bon_Retour", "error");
    exit();
}
