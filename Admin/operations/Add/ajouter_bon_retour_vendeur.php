<?php

require "../../Config/config.php";
require "../verify.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../Ajouter_Bon_Retour_Vendeur");
    exit();
}

// ==========================================
// VENDEUR
// ==========================================

$vendeur_id = isset($_POST['vendeur_id'])
    ? (int) $_POST['vendeur_id']
    : 0;

if ($vendeur_id <= 0) {
    message("Veuillez choisir un vendeur valide.", $Prev_Page,"error");
}


try {

    // ==========================================
    // TRANSACTION
    // ==========================================

    $pdo->beginTransaction();


    // ==========================================
    // RÉCUPÉRATION DU VENDEUR
    // ==========================================

    $stmt = $pdo->prepare("SELECT id, code_vendeur, nom_store, nom_complet FROM vendeurs WHERE id = :id LIMIT 1");

    $stmt->execute([':id' => $vendeur_id]);

    $vendeur = $stmt->fetch(PDO::FETCH_ASSOC);


    if (!$vendeur) {
        throw new Exception("Vendeur introuvable.");
    }


    // Nom à enregistrer dans le bon
    // On donne priorité au nom du store
    $vendeur_name = !empty($vendeur['nom_store'])
        ? $vendeur['nom_store']
        : $vendeur['nom_complet'];


    // ============================================================
    // RÉCUPÉRATION DES COLIS DU VENDEUR
    //
    // CONDITIONS :
    // 1. appartiennent au vendeur choisi
    // 2. statut = Retour Entrepot
    // 3. pas déjà dans un bon retour vendeur
    // ============================================================

    $stmt = $pdo->prepare("SELECT id, status_code FROM active_expeditions WHERE vendeur_id = :vendeur_id AND status_code = 'return_received' AND bon_retour_id IS NULL FOR UPDATE");

    $stmt->execute([
        ':vendeur_id' => $vendeur_id
    ]);

    $colis_list = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // ==========================================
    // AUCUN COLIS
    // ==========================================

    if (empty($colis_list)) {

        throw new Exception(
            "Aucun colis reçu en retour pour ce vendeur."
        );
    }


    // ==========================================
    // COMPTEURS
    // ==========================================

    $num_colis = count($colis_list);

    // Pour bon vendeur, on ne travaille pas
    // avec Annulé / Refusé ici.
    $num_annule = 0;
    $num_refuse = 0;

    // Tous les colis du bon sont des retours
    $num_retour = $num_colis;


    // ==========================================
    // IDS DES COLIS
    // ==========================================

    $ids = array_column($colis_list, 'id');

    $colis_ids = json_encode(
        $ids,
        JSON_UNESCAPED_UNICODE
    );


    // ==========================================
    // GÉNÉRATION RÉFÉRENCE
    // BRV = Bon Retour Vendeur
    // ==========================================

    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    $reference_bon = 'BRV-';

    for ($i = 0; $i < 10; $i++) {

        $reference_bon .=
            $characters[
                random_int(
                    0,
                    strlen($characters) - 1
                )
            ];
    }


    // ==========================================
    // INSERTION BON RETOUR VENDEUR
    // ==========================================

    $sql = "INSERT INTO bons_retour_vendeur
        (
            reference,
            vendeur_id,
            vendeur_name,
            colis_ids,
            num_colis,
            num_annule,
            num_refuse,
            num_retour,
            statu
        )
        VALUES
        (
            :reference,
            :vendeur_id,
            :vendeur_name,
            :colis_ids,
            :num_colis,
            :num_annule,
            :num_refuse,
            :num_retour,
            'Brouillon'
        )
    ";


    $stmt = $pdo->prepare($sql);


    $stmt->execute([

        ':reference'    => $reference_bon,

        ':vendeur_id'   => $vendeur['id'],

        ':vendeur_name' => $vendeur_name,

        ':colis_ids'    => $colis_ids,

        ':num_colis'    => $num_colis,

        ':num_annule'   => $num_annule,

        ':num_refuse'   => $num_refuse,

        ':num_retour'   => $num_retour

    ]);


    // ID du nouveau bon
    $bon_retour_id = $pdo->lastInsertId();


    // ============================================================
    // LIAISON DES COLIS AU BON
    //
    // IMPORTANT :
    // Le statut devient :
    // Preparation Retour Pour Client
    // ============================================================

    // Création des placeholders pour mettre à jour
    // EXACTEMENT les colis récupérés plus haut.

    $placeholders = implode(
        ',',
        array_fill(
            0,
            count($ids),
            '?'
        )
    );


    $sqlUpdate = "UPDATE expeditions
        SET bon_retour_id = ?, bon_retour_ref = ?, statut = 'Preparation Retour Pour Client'
        WHERE id IN ($placeholders) AND vendeur_id = ? AND status_code = 'return_received' AND bon_retour_id IS NULL";


    $params = [

        $bon_retour_id,

        $reference_bon

    ];


    // Ajouter IDs des colis
    foreach ($ids as $id) {
        $params[] = $id;
    }


    // Ajouter vendeur_id
    $params[] = $vendeur_id;


    $stmt = $pdo->prepare($sqlUpdate);

    $stmt->execute($params);


    // ==========================================
    // VÉRIFICATION DE SÉCURITÉ
    // ==========================================

    if ($stmt->rowCount() !== $num_colis) {

        throw new Exception(
            "Tous les colis n'ont pas pu être ajoutés au bon. Opération annulée."
        );
    }


    // ==========================================
    // COMMIT
    // ==========================================

    $pdo->commit();


    // ==========================================
    // REDIRECTION VERS LE BON
    // ==========================================

    header(
        "Location: ../../Bon_Retour_Vendeur?id="
        . urlencode($reference_bon)
    );

    exit();


} catch (PDOException $e) {

    // ==========================================
    // ROLLBACK PDO
    // ==========================================

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }


    error_log("Erreur Transaction BRV : " . valimexSafeError($e));
    message("Une erreur est survenue lors de la création du bon de retour vendeur. Aucune modification n'a été enregistrée.", $Prev_Page, "error");
} catch (Exception $e) {

    // ==========================================
    // ROLLBACK GENERAL
    // ==========================================

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    message(valimexSafeError($e), $Prev_Page, "error");
}