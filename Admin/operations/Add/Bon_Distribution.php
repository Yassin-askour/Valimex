<?php
require "../../Config/config.php";
require "../verify.php";
require_once __DIR__ . '/../../../Config/Locations.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../Ajouter_Bon_Distribution");
    exit();
}

$hub_id = valimexLocationId($_POST['hub_id'] ?? null);
$livreur_id = valimexLocationId($_POST['livreur_id'] ?? null);

if ($hub_id <= 0 || $livreur_id <= 0) {
    message("Veuillez choisir un Hub et un Livreur valides.", "../../Ajouter_Bon_Distribution", "error");
    exit();
}

try {
    // ==========================================
    // TRANSACTION (Rollback ready)
    // ==========================================
    $pdo->beginTransaction();

    $hub = valimexRequireActiveHub($pdo, $hub_id);

    $stmt = $pdo->prepare("SELECT id, nom_complet FROM livreurs
        WHERE id = ? AND hub_id = ? AND zone_id = ? AND statut = 'Active' FOR UPDATE");
    $stmt->execute([$livreur_id, $hub_id, $hub['zone_id']]);
    $livreur = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$livreur) {
        throw new DomainException('Sélectionnez un livreur actif rattaché à ce hub.');
    }

    // ==============================
    // Génération référence Bon Distribution
    // ==============================
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $reference_bon = 'BD-';
    for ($i = 0; $i < 10; $i++) {
        $reference_bon .= $characters[random_int(0, strlen($characters) - 1)];
    }

    // ==============================
    // Insertion Bon Distribution
    // ==============================
    $sql = "INSERT INTO bon_distribution 
            (reference, hub_id, hub_name, zone_id, zone_name, livreur_id, livreur_name, statu)
            VALUES 
            (:reference, :hub_id, :hub_name, :zone_id, :zone_name, :livreur_id, :livreur_name, 'Brouillon')";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':reference'     => $reference_bon,
        ':hub_id'        => $hub['id'],
        ':hub_name'      => $hub['nom'],
        ':zone_id'       => $hub['zone_id'],
        ':zone_name'     => $hub['zone'],
        ':livreur_id'    => $livreur['id'],
        ':livreur_name'  => $livreur['nom_complet']
    ]);

    // ==========================================
    // COMMIT
    // ==========================================
    $pdo->commit();

    header("Location: ../../Bon_Distribution?id=" . urlencode($reference_bon));
    exit();

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erreur Transaction BD : " . valimexSafeError($e));
    message(
        "Une erreur est survenue lors de la création du bon. Aucune modification n'a été enregistrée.",
        "../../Ajouter_Bon_Distribution",
        "error"
    );
    exit();

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    message(valimexSafeError($e), "../../Ajouter_Bon_Distribution", "error");
    exit();
}