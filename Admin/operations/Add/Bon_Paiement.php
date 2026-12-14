<?php
require "../../Config/config.php";
require "../verify.php";
require_once __DIR__ . '/../../../Config/Locations.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../Ajouter_Bon_Paiement");
    exit();
}

$hub_id     = isset($_POST['hub_id']) ? (int)$_POST['hub_id'] : 0;
$livreur_id = isset($_POST['livreur_id']) ? (int)$_POST['livreur_id'] : 0;

if ($hub_id <= 0 || $livreur_id <= 0) {
    message("Veuillez choisir un Hub et un Livreur valides.", "../../Ajouter_Bon_Paiement", "error");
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
    // Les colis li khasshom ydakhlo f bon paiement:
    //   - livreur_id = nafs livreur
    //   - statut = 'Livré'
    //   - statut_paiement = 'Non Payé'
    //   - mazal ma dakhal chi bon paiement (bach ma ytkrarouch)
    // ======================================================================
    $stmt = $pdo->prepare("SELECT id, prix, frais_livreur FROM expeditions WHERE livreur_id = :livreur_id AND status_code = 'delivered' AND statut_paiement = 'Non Payé' AND bon_paiement_id IS NULL");
    $stmt->execute([':livreur_id' => $livreur_id]);
    $colis_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($colis_list)) {
        throw new Exception("Aucun colis livré non payé trouvé pour ce livreur.");
    }

    // ==============================
    // Calcul des montants
    // ==============================
    $nbr_colis_livre = count($colis_list);

    $montant_total  = 0;
    $frais_livraison = 0;
    foreach ($colis_list as $c) {
        $montant_total   += (float)$c['prix'];
        $frais_livraison += (float)$c['frais_livreur'];
    }

    // Net à payer = chno khass livreur y3ti (prix li jma3 - frais dyalo)
    $net_a_payer   = $montant_total - $frais_livraison;
    $montant_paye  = 0;
    $reste_a_payer = $net_a_payer;

    $colis_ids = json_encode(array_column($colis_list, 'id'));

    // ==============================
    // Génération référence Bon Paiement
    // ==============================
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $reference_bon = 'BP-';
    for ($i = 0; $i < 10; $i++) {
        $reference_bon .= $characters[random_int(0, strlen($characters) - 1)];
    }

    // ==============================
    // Insertion Bon Paiement
    // ==============================
    $sql = "INSERT INTO bons_paiement_livreur
            (reference, hub_id, zone_id, livreur_id, hub_name, zone_name, livreur_name,
             colis_ids, nbr_colis_livre, montant_total, frais_livraison,
             net_a_payer, montant_paye, reste_a_payer, statut)
            VALUES
            (:reference, :hub_id, :zone_id, :livreur_id, :hub_name, :zone_name, :livreur_name,
             :colis_ids, :nbr_colis_livre, :montant_total, :frais_livraison,
             :net_a_payer, :montant_paye, :reste_a_payer, 'Brouillon')";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':reference'        => $reference_bon,
        ':hub_id'           => $hub['id'],
        ':zone_id'          => $hub['zone_id'],
        ':livreur_id'       => $livreur['id'],
        ':hub_name'         => $hub['nom'],
        ':zone_name'        => $hub['zone'],
        ':livreur_name'     => $livreur['nom_complet'],
        ':colis_ids'        => $colis_ids,
        ':nbr_colis_livre'  => $nbr_colis_livre,
        ':montant_total'    => $montant_total,
        ':frais_livraison'  => $frais_livraison,
        ':net_a_payer'      => $net_a_payer,
        ':montant_paye'     => $montant_paye,
        ':reste_a_payer'    => $reste_a_payer
    ]);

    $bon_paiement_id = $pdo->lastInsertId();

    // ======================================================================
    // Liaison : les colis yrbto b hadak lbon paiement
    // ======================================================================
    $stmt = $pdo->prepare("UPDATE expeditions SET bon_paiement_livreur_id  = :bon_id, bon_paiement_livreur_ref = :bon_ref WHERE livreur_id = :livreur_id AND status_code = 'delivered' AND statut_paiement = 'Non Payé' AND bon_paiement_id IS NULL");
    $stmt->execute([
        ':bon_id'     => $bon_paiement_id,
        ':bon_ref'    => $reference_bon,
        ':livreur_id' => $livreur_id
    ]);

    // ==========================================
    // COMMIT
    // ==========================================
    $pdo->commit();

    header("Location: ../../Details_Bon_Livreur?id=" . urlencode($bon_paiement_id));
    exit();

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erreur Transaction BP : " . valimexSafeError($e));
    message(
        "Une erreur est survenue lors de la création du bon de paiement. Aucune modification n'a été enregistrée.",
        "../../Ajouter_Bon_Paiement",
        "error"
    );
    exit();

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    message(valimexSafeError($e), "../../Ajouter_Bon_Paiement", "error");
    exit();
}
