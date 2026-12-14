<?php
require "../../Config/config.php";
require '../verify.php';

$date = new DateTime();
$formatter = new IntlDateFormatter('fr_FR', IntlDateFormatter::FULL, IntlDateFormatter::SHORT);
$formatter->setPattern('EEEE d MMMM y, à HH:mm');
$date_text = ucfirst($formatter->format($date));

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../dashboard");
    exit();
}

$reference = trim($_POST['reference'] ?? '');

if (empty($reference)) {
    message("Référence du bon invalide.", $Prev_Page, "error");
    exit;
}

/**
 * Vérifier le bon
 */
$sql = "SELECT * FROM bon_distribution WHERE reference = :reference AND livreur_id = :livreur_id AND statu = 'Brouillon' LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':reference' => $reference,
    ':livreur_id' => $user_id
]);

$bon_distribution = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$bon_distribution) {
    message("Aucun bon brouillon trouvé pour ce livreur.", $Prev_Page, "error");
    exit;
}

/**
 * Récupérer les colis avec leur statut
 */
$sqlColis = "SELECT tracking_code, statut FROM expeditions WHERE bon_distribution_id = :bon_distribution_id";

$stmtColis = $pdo->prepare($sqlColis);
$stmtColis->execute([
    ':bon_distribution_id' => $bon_distribution['id']
]);

$colisList = $stmtColis->fetchAll(PDO::FETCH_ASSOC);

if (!$colisList) {
    message("Aucun colis trouvé pour ce bon.", $Prev_Page, "error");
    exit;
}

try {

    $pdo->beginTransaction();
    /**
     * Mise à jour des colis
     */
    $sqlUpdateExp = "UPDATE expeditions SET bon_distribution_ref = :bon_distribution_ref, livreur_id = :livreur_id, livreur_name = :livreur_name, livreur_phone = :livreur_phone, is_encours = 1, statut = CASE
        WHEN statut = 'Reçu Ville' THEN 'En Cours de Livraison' ELSE statut END WHERE bon_distribution_id = :bon_distribution_id";

    $stmtUpdateExp = $pdo->prepare($sqlUpdateExp);

    $stmtUpdateExp->execute([
        ':bon_distribution_ref' => $reference,
        ':livreur_id' => $user_id,
        ':livreur_name' => $_SESSION['name'],
        ':livreur_phone' => $_SESSION['phone'],
        ':bon_distribution_id' => $bon_distribution['id']
    ]);

    /**
     * Mise à jour du bon
     */
    $sqlUpdateBon = "UPDATE bon_distribution SET
        statu = 'Enregistrer',
        date_validation = NOW()
    WHERE id = :id
    ";

    $stmtUpdateBon = $pdo->prepare($sqlUpdateBon);

    $stmtUpdateBon->execute([
        ':id' => $bon_distribution['id']
    ]);

    /**
     * Historique
     */
    $commentaire = "Colis envoyé à VitLiv - Livreur : " . $_SESSION['name'] . " - " . $_SESSION['phone'];

    $values = [];
    $params = [];

    foreach ($colisList as $colis) {

        $newStatut = in_array($colis['statut'], [
            'En Attente',
            'Entrepote',
            'Ramassé',
            'Reçu Ville'
        ])
            ? 'En Cours de Livraison'
            : $colis['statut'];

        $values[] = "(?, ?, ?, ?, ?, ?)";

        $params[] = $colis['tracking_code'];
        $params[] = $newStatut;
        $params[] = "Non Payé";
        $params[] = "VitLiv";
        $params[] = $date_text;
        $params[] = $commentaire;
    }

    $sqlHistorique = "INSERT INTO historique
    (
        code,
        statu,
        payment,
        action_par,
        date_text,
        commentaire
    )
    VALUES
    " . implode(',', $values);

    $stmtHistorique = $pdo->prepare($sqlHistorique);
    $stmtHistorique->execute($params);

    $pdo->commit();

    message("Bon et colis enregistrés avec succès.", $Prev_Page, "success");
} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    message(
        "Erreur lors de la mise à jour : " . valimexSafeError($e),
        $Prev_Page,
        "error"
    );
}
