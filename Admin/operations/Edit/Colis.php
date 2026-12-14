<?php
require "../../Config/config.php";
require '../verify.php';
require_once __DIR__ . '/../../../Config/Upload_Security.php';
require_once __DIR__ . '/../../../Config/Locations.php';
valimexRequireFormToken('admin-edit-parcel');

if (!isset($_POST['update']) || !isset($_POST['colis_id'])) {
    header("Location: ../../Colis.php");
    exit;
}

$colis_id = intval($_POST['colis_id']);

$photo = null;
$newPhotoPath = null;
try {
    $pdo->beginTransaction();
    // === Récupérer les données actuelles du colis (bache n7afdo 3la l9adima ila ma badalnach) ===
    $stmtCurrent = $pdo->prepare("SELECT * FROM expeditions WHERE id = ? FOR UPDATE");
    $stmtCurrent->execute([$colis_id]);
    $currentColis = $stmtCurrent->fetch(PDO::FETCH_ASSOC);

    if (!$currentColis) {
        message("Colis introuvable", $Prev_Page, "danger");
        exit;
    }

    // Récupération et nettoyage
    $vendeur_parts = explode('|', $_POST['Vendeur'] ?? '');
    $ville_parts = explode('|', valimexPostText('client_ville'));

    $vendeur_id = intval($vendeur_parts[0] ?? 0);
    $vendeur_name = $vendeur_parts[1] ?? '';
    $vendeur_phone = $vendeur_parts[3] ?? '';

    $submittedCityId = valimexLocationId($ville_parts[2] ?? $ville_parts[0]);
    $ville_id = $currentColis['ville_livraison_id'];
    $ville_name = $currentColis['client_ville'];
    $zone_id = $currentColis['zone_livraison_id'] === null ? null : (int) $currentColis['zone_livraison_id'];
    $zone_name = $currentColis['zone_livraison'];
    $deliveryRate = null;
    $requestedZone = valimexLocationId(valimexPostText('delivery_zone_id'));
    if ($submittedCityId !== (int) $ville_id || ($requestedZone && $requestedZone !== $zone_id)) {
        $deliveryRate = valimexDeliveryRate($pdo, $vendeur_id, $submittedCityId, true, $requestedZone);
        if (!$deliveryRate) throw new DomainException('Le tarif de cette ville est indisponible.');
        $submittedZone = $deliveryRate['zones_id'] === null ? null : (int) $deliveryRate['zones_id'];
        if (!empty($currentColis['bon_distribution_id']) && $submittedZone !== $zone_id) {
            throw new DomainException('Retirez le colis de son bon de distribution avant de changer sa zone.');
        }
        $ville_id = $deliveryRate['id'];
        $ville_name = $deliveryRate['name'];
        $zone_id = $submittedZone;
        $zone_name = $deliveryRate['zones_name'];
    }

    // === GESTION LIVREUR & BON DISTRIBUTION ===
    $livreur_id = !empty($_POST['livreur_id']) ? intval($_POST['livreur_id']) : null;
    $livreur_name = $currentColis['livreur_name'] ?? null;
    $bon_distribution_id = $currentColis['bon_distribution_id'] ?? null;
    $statut_colis = $currentColis['statut'];

    if ($livreur_id && $livreur_id !== (int) $currentColis['livreur_id']) {
        // 1. Jib smiya dial livreur
        $stmtLiv = $pdo->prepare("SELECT nom_complet FROM livreurs WHERE id = ? LIMIT 1");
        $stmtLiv->execute([$livreur_id]);
        $livreur = $stmtLiv->fetch(PDO::FETCH_ASSOC);

        if (!$livreur) {
            message("Erreur: Livreur introuvable", $Prev_Page, "danger");
            exit;
        }
        $livreur_name = $livreur['nom_complet'];

        // 2. Jib akhir bon distribution dial hadak livreur
        $stmtBon = $pdo->prepare("SELECT * FROM bon_distribution WHERE livreur_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE");
        $stmtBon->execute([$livreur_id]);
        $bon = $stmtBon->fetch(PDO::FETCH_ASSOC);

        if (!$bon) {
            message("Erreur: Ce livreur n'a aucun bon de distribution", $Prev_Page, "danger");
            exit;
        }

        // 3. Chof statu dyal lbon
        if ($bon['statu'] === 'Validé') {
            message("Erreur: Ce livreur n'a pas de bon ouvert, vous ne pouvez pas lui assigner de colis", $Prev_Page, "danger");
            exit;
        }

        if ($currentColis['bon_distribution_id'] && (int) $currentColis['bon_distribution_id'] !== (int) $bon['id']) {
            throw new DomainException('Utilisez le bon de distribution pour réaffecter ce colis.');
        }
        if ($currentColis['status_code'] !== 'at_hub' || (int) $currentColis['hub_id'] !== (int) $bon['hub_id']
            || !$zone_id || $zone_id !== (int) $bon['zone_id']) {
            throw new DomainException('Ce colis n’est pas disponible pour la distribution de ce dépôt.');
        }

        // 4. Verifier ila kan colis deja f hadak lbon (parse JSON/CSV mixte)
        $ids_existants = [];
        if (!empty($bon['colis_ids'])) {
            $clean = trim($bon['colis_ids']);
            $clean = preg_replace('/^\[/', '', $clean);
            $clean = preg_replace('/\]$/', '', $clean);
            $clean = preg_replace('/\]\s*,/', ',', $clean);
            foreach (explode(',', $clean) as $part) {
                $id_val = intval(trim($part));
                if ($id_val > 0) $ids_existants[] = $id_val;
            }
        }

        $deja_dans_bon = (in_array($colis_id, $ids_existants) || $currentColis['bon_distribution_id'] == $bon['id']);

        if (!$deja_dans_bon) {
            $ids_existants[] = $colis_id;
            $nouveau_colis_ids = '[' . implode(',', $ids_existants) . ']';

            $updBon = $pdo->prepare("UPDATE bon_distribution SET num_colis = num_colis + 1, colis_ids = ? WHERE id = ?");
            $updBon->execute([$nouveau_colis_ids, $bon['id']]);
        }

        // 5. 3adad les valeurs dial colis
        $bon_distribution_id = $bon['id'];

        // Si bon = Enregistrer ou statut colis = Reçu Ville → En Cours Livraison
        if ($bon['statu'] === 'Enregistrer') {
            $statut_colis = 'En Cours de Livraison';
        }
    } else {
        // Ma3amartach livreur → n7afdo 3la l9adima
        $livreur_id = $currentColis['livreur_id'];
    }
    // ===========================================

    // === VÉRIFICATION TRACKING CODE ===
    $tracking_code = trim($_POST['Tracking_Code'] ?? '');

    if (!empty($tracking_code)) {
        $checkStmt = $pdo->prepare("SELECT id FROM expeditions WHERE tracking_code = :tracking_code AND id != :current_id LIMIT 1");
        $checkStmt->execute([
            ':tracking_code' => $tracking_code,
            ':current_id' => $colis_id
        ]);

        if ($checkStmt->fetch()) {
            message("Erreur: Ce Tracking Code existe déjà dans le système !", $Prev_Page, "danger");
            exit;
        }
    }
    // ===================================

    if (isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $extension = valimexUploadExtension($_FILES['photo'], ['jpg','jpeg','png','webp','gif']);
        if ($extension === null) {
            throw new DomainException('La photo doit être une image JPG, PNG, WEBP ou GIF de 10 Mo maximum.');
        }
        $photo = bin2hex(random_bytes(20)) . '.' . $extension;
        $destination = Cdn_Path_ . 'doc/Articles/' . $photo;
        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $destination)) {
            throw new RuntimeException('Parcel image could not be saved');
        }
        $newPhotoPath = $destination;
    }

    // Construction de la requête UPDATE
    $sql = "UPDATE expeditions SET 
        vendeur_id = :vendeur_id,
        vendeur_name = :vendeur_name,
        vendeur_phone = :vendeur_phone,
        client_name = :client_name,
        client_phone = :client_phone,
        client_ville = :client_ville,
        client_quartier = :client_quartier,
        client_adresse = :client_adresse,
        ville_livraison_id = :ville_livraison_id,
        zone_livraison_id = :zone_livraison_id,
        zone_livraison = :zone_livraison,
        title = :title,
        quantites = :quantites,
        prix = :prix,
        tarif = :tarif,
        frais_retour = :frais_retour,
        frais_refus = :frais_refus,
        delai_min_confirme = :delai_min_confirme,
        delai_max_confirme = :delai_max_confirme,
        tarif_confirme_at = IF(:destination_updated, NOW(), tarif_confirme_at),
        frais_livreur = :frais_livreur,
        stock_id = :stock_id,
        nature_colis = :nature_colis,
        is_fragile = :is_fragile,
        is_ouvrable = :is_ouvrable,
        is_echange = :is_echange,
        is_essayage = :is_essayage,
        commentaire = :commentaire,
        statut_paiement = :statut_paiement,
        payment_demanded = :payment_demanded,
        tracking_code = :tracking_code,
        livreur_id = :livreur_id,
        livreur_name = :livreur_name,
        bon_distribution_id = :bon_distribution_id,
        statut = :statut" .
        ($photo ? ", photo = :photo" : "") . "
    WHERE id = :id";

    $stmt = $pdo->prepare($sql);

    $params = [
        ':vendeur_id' => $vendeur_id,
        ':vendeur_name' => $vendeur_name,
        ':vendeur_phone' => $vendeur_phone,
        ':client_name' => $_POST['client_name'] ?? '',
        ':client_phone' => $_POST['client_phone'] ?? '',
        ':client_ville' => $ville_name,
        ':client_quartier' => $_POST['client_quartier'] ?? '',
        ':client_adresse' => $_POST['client_adresse'] ?? '',
        ':ville_livraison_id' => $ville_id,
        ':zone_livraison_id' => $zone_id,
        ':zone_livraison' => $zone_name,
        ':title' => $_POST['title'] ?? '',
        ':quantites' => intval($_POST['quantites'] ?? 1),
        ':prix' => floatval($_POST['prix'] ?? 0),
        ':tarif' => $deliveryRate['livraison'] ?? floatval($_POST['tarif'] ?? 0),
        ':frais_retour' => $deliveryRate['annulation'] ?? floatval($_POST['frais_retour'] ?? 0),
        ':frais_refus' => $deliveryRate['refus'] ?? floatval($_POST['frais_refus'] ?? 0),
        ':delai_min_confirme' => $deliveryRate['delai_min'] ?? $currentColis['delai_min_confirme'],
        ':delai_max_confirme' => $deliveryRate['delai_max'] ?? $currentColis['delai_max_confirme'],
        ':destination_updated' => (int) ($deliveryRate !== null),
        ':frais_livreur' => floatval($_POST['frais_livreur'] ?? 10),
        ':stock_id' => !empty($_POST['stock_id']) ? intval($_POST['stock_id']) : null,
        ':nature_colis' => $_POST['nature_colis'] ?? 'Stock',
        ':is_fragile' => isset($_POST['is_fragile']) ? 1 : 0,
        ':is_ouvrable' => isset($_POST['is_ouvrable']) ? 1 : 0,
        ':is_echange' => isset($_POST['is_echange']) ? 1 : 0,
        ':is_essayage' => isset($_POST['is_essayage']) ? 1 : 0,
        ':commentaire' => $_POST['commentaire'] ?? '',
        ':statut_paiement' => $_POST['statut_paiement'] ?? 'Non Payé',
        ':payment_demanded' => isset($_POST['payment_demanded']) ? 1 : 0,
        ':tracking_code' => $tracking_code,
        ':livreur_id' => $livreur_id,
        ':livreur_name' => $livreur_name,
        ':bon_distribution_id' => $bon_distribution_id,
        ':statut' => $statut_colis,
        ':id' => $colis_id
    ];

    if ($photo) {
        $params[':photo'] = $photo;
    }

    $stmt->execute($params);
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($newPhotoPath !== null && is_file($newPhotoPath)) {
        unlink($newPhotoPath);
    }
    message(valimexSafeError($error), $Prev_Page, 'error');
}

message("Data updated successfully", $Prev_Page, "success");
exit;
