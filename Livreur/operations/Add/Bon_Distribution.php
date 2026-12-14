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
    // 1. BDA L-TRANSACTION (Rollback ready)
    // ==========================================
    $pdo->beginTransaction();

    $hub = valimexRequireActiveHub($pdo, $hub_id);
    $assignment = $pdo->prepare('SELECT id FROM livreurs WHERE id = ? AND hub_id = ? AND zone_id = ?');
    $assignment->execute([(int) $user_id, $hub_id, $hub['zone_id']]);
    if (!$assignment->fetchColumn()) {
        throw new DomainException('Sélectionnez votre dépôt de rattachement.');
    }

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
    // Insertion Bon Distribution (statu ms7na men hna)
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

    // Récupérer l'ID du BD jdid
    $bon_distribution_id = $pdo->lastInsertId();

    // ==============================
    // Récupération du dernier BV du livreur (Brouillon seulement)
    // ==============================
    $stmt = $pdo->prepare("SELECT id, reference, colis_ids, num_colis FROM bons_verification WHERE livreur_id = :livreur_id AND statu = 'Brouillon' ORDER BY date_creation DESC LIMIT 1");
    $stmt->execute([':livreur_id' => $livreur_id]);
    $dernier_bv = $stmt->fetch(PDO::FETCH_ASSOC);

    // ==============================
    // Si BV Brouillon kayn → Transfer les colis
    // ==============================
    if ($dernier_bv) {

        // --- Parser colis_ids (JSON wlla virgule) ---
        $colis_ids_array = [];
        if (!empty($dernier_bv['colis_ids'])) {
            $decoded = json_decode($dernier_bv['colis_ids'], true);
            if (is_array($decoded)) {
                $colis_ids_array = array_map('intval', $decoded);
            } else {
                $colis_ids_array = array_map('intval', array_filter(explode(',', $dernier_bv['colis_ids'])));
            }
        }

        // --- 1. Mettre à jour chaque colis f table dyalhom ---
        if (!empty($colis_ids_array)) {
            $placeholders = implode(',', array_fill(0, count($colis_ids_array), '?'));

            $stmt = $pdo->prepare("UPDATE expeditions 
                SET bon_distribution_id = ?, 
                    bon_distribution_ref = ?
                WHERE id IN ($placeholders)");

            $params = array_merge([$bon_distribution_id, $reference_bon], $colis_ids_array);
            $stmt->execute($params);
        }

        // --- 2. BD ya5od les compteurs dyal BV (ila les colonnes kaynin) ---
        $check = $pdo->query("SHOW COLUMNS FROM bon_distribution LIKE 'num_colis'");
        if ($check && $check->rowCount() > 0) {
            $stmt = $pdo->prepare("UPDATE bon_distribution 
                SET colis_ids       = :colis_ids,
                    num_colis       = :num_colis
                WHERE id = :id
            ");
            $stmt->execute([
                ':colis_ids'       => $dernier_bv['colis_ids'],
                ':num_colis'       => $dernier_bv['num_colis'],
                ':id'              => $bon_distribution_id
            ]);
        }

        // --- 3. BV yweli Valide + ylinka m3a BD jdid ---
        $stmt = $pdo->prepare("UPDATE bons_verification 
            SET statu = 'Valide',
                bon_distribution_id = :bd_id,
                date_validation = NOW()
            WHERE id = :bv_id
        ");
        $stmt->execute([
            ':bd_id' => $bon_distribution_id,
            ':bv_id' => $dernier_bv['id']
        ]);
    }

    // ==========================================
    // 4. COMMIT (tsajal kolchi)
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