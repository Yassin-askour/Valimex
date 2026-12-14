<?php

require "../../Config/config.php";
require "../verify.php";

header('Content-Type: application/json');


// ==========================================
// POST SEULEMENT
// ==========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée.'
    ]);

    exit();
}


// ==========================================
// DONNÉES
// ==========================================

$code_suivi = trim(
    $_POST['code_suivi'] ?? ''
);

$bon_id = (int)(
    $_POST['bon_id'] ?? 0
);

$bon_reference = trim(
    $_POST['bon_reference'] ?? ''
);


if (
    $code_suivi === ''
    ||
    $bon_id <= 0
) {

    echo json_encode([
        'success' => false,
        'message' => 'Données invalides.'
    ]);

    exit();
}


try {


    // ==========================================
    // TRANSACTION
    // ==========================================

    $pdo->beginTransaction();



    // ==========================================
    // RÉCUPÉRATION DU COLIS
    // ==========================================

    $stmt = $pdo->prepare("
        SELECT
            id,
            tracking_code,
            statut, status_code,
            bon_retour_id,
            bon_retour_ref

        FROM expeditions

        WHERE tracking_code = :code

        LIMIT 1

        FOR UPDATE
    ");


    $stmt->execute([
        ':code' => $code_suivi
    ]);


    $colis = $stmt->fetch(
        PDO::FETCH_ASSOC
    );



    // ==========================================
    // COLIS INTROUVABLE
    // ==========================================

    if (!$colis) {


        $pdo->rollBack();


        echo json_encode([

            'success' => false,

            'message' =>
            "Colis $code_suivi introuvable."

        ]);


        exit();
    }



    // ==========================================
    // VÉRIFICATION BON
    // ==========================================

    if (
        (int)$colis['bon_retour_id']
        !==
        $bon_id
    ) {


        $pdo->rollBack();


        echo json_encode([

            'success' => false,

            'message' =>
            "Ce colis n'est pas dans ce bon de retour vendeur."

        ]);


        exit();
    }



    // ==========================================
    // VÉRIFICATION RÉFÉRENCE
    // ==========================================

    if (
        $bon_reference !== ''
        &&
        !empty($colis['bon_retour_ref'])
        &&
        $colis['bon_retour_ref']
        !==
        $bon_reference
    ) {


        $pdo->rollBack();


        echo json_encode([

            'success' => false,

            'message' =>
            "Ce colis n'appartient pas à ce bon."

        ]);


        exit();
    }



    // ==========================================
    // DÉJÀ RETOURNÉ
    // ==========================================

    if (
        $colis['status_code'] === 'returned'
    ) {


        $pdo->rollBack();


        echo json_encode([

            'success' => false,

            'message' =>
            'Ce colis est déjà retourné.'

        ]);


        exit();
    }



    // ==========================================
    // STATUT AUTORISÉ
    // ==========================================

    if (
        $colis['status_code'] !== 'return_prepared'
    ) {


        $pdo->rollBack();


        echo json_encode([

            'success' => false,

            'message' =>
            "Ce colis n'est pas en préparation de retour."

        ]);


        exit();
    }



    // ==========================================
    // PASSER LE COLIS À RETOURNÉ
    // ==========================================

    $stmt = $pdo->prepare("
        UPDATE expeditions

        SET
            statut = 'Retourné',
            last_operation_date = NOW()

        WHERE id = :id

          AND bon_retour_id = :bon_id

          AND status_code = 'return_prepared'
    ");


    $stmt->execute([

        ':id' =>
        $colis['id'],

        ':bon_id' =>
        $bon_id

    ]);



    // ==========================================
    // SÉCURITÉ
    // ==========================================

    if (
        $stmt->rowCount() !== 1
    ) {


        throw new Exception(
            "Le colis n'a pas pu être retourné."
        );
    }



    // ==========================================
    // RESTE-T-IL DES COLIS ?
    // ==========================================

    $stmt = $pdo->prepare("
        SELECT COUNT(*)

        FROM expeditions

        WHERE bon_retour_id = :bon_id

          AND status_code = 'return_prepared'
    ");


    $stmt->execute([
        ':bon_id' => $bon_id
    ]);


    $restants = (int)$stmt->fetchColumn();



    // ==========================================
    // CLÔTURE AUTOMATIQUE
    // ==========================================

    $bon_cloture = false;


    if ($restants === 0) {


        $stmt = $pdo->prepare("
            UPDATE bons_retour_vendeur

            SET
                statu = 'Validé',
                date_validation = NOW()

            WHERE id = :id

              AND statu != 'Validé'
        ");


        $stmt->execute([
            ':id' => $bon_id
        ]);


        $bon_cloture = true;
    }



    // ==========================================
    // COMMIT
    // ==========================================

    $pdo->commit();



    // ==========================================
    // RÉPONSE JSON
    // ==========================================

    echo json_encode([

        'success' =>
        true,

        'colis_id' =>
        (int)$colis['id'],

        'code_suivi' =>
        $colis['tracking_code'],

        'nouveau_statut' => parcelStatusView('returned')['label'],
        'main_status' => parcelStatusView('returned'),

        'restants' =>
        $restants,

        'bon_cloture' =>
        $bon_cloture

    ]);
} catch (PDOException $e) {


    if (
        $pdo->inTransaction()
    ) {

        $pdo->rollBack();
    }


    valimexSafeError($e);


    echo json_encode([

        'success' =>
        false,

        'message' =>
        'Erreur serveur.'

    ]);
} catch (Exception $e) {


    if (
        $pdo->inTransaction()
    ) {

        $pdo->rollBack();
    }


    echo json_encode([

        'success' =>
        false,

        'message' => 'La réception du retour n’a pas pu être enregistrée.'

    ]);
}


exit();
