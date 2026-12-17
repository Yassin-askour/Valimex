<?php
require "../../Config/config.php";
require '../verify.php';
require_once __DIR__ . '/../../../Config/Locations.php';
// ------------------- Nouveau Ramassage -------------------

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $date = new DateTime();
    $formatter = new IntlDateFormatter('fr_FR', IntlDateFormatter::FULL, IntlDateFormatter::SHORT);
    $formatter->setPattern('EEEE d MMMM y, à HH:mm');
    $creation_date_text = ucfirst($formatter->format($date));

    // Sécurisation basique des inputs
    $citySelection = valimexPostText('ville');
    $Adresse = htmlspecialchars(trim($_POST['Adresse'] ?? ''), ENT_QUOTES, 'UTF-8');
    $commentaire = htmlspecialchars(trim($_POST['Commentaire'] ?? ''), ENT_QUOTES, 'UTF-8');

    $Colis_List = $_POST['Colis_List'] ?? '';
    $action_par = "VitLiv Vendeur : " . ($_SESSION['nom_store'] ?? '');

    // =========================================================================
    // 1. VÉRIFICATION DU RAMASSEUR PAR DÉFAUT DU VENDEUR
    // =========================================================================
    $stmt_check_ramasseur = $pdo->prepare("SELECT ramasseur_id, ramasseur_name FROM vendeurs WHERE id = :vendeur_id");
    $stmt_check_ramasseur->execute([':vendeur_id' => $user_id]);
    $vendeur_data = $stmt_check_ramasseur->fetch(PDO::FETCH_ASSOC);

    $livreur_id = null;
    $livreur_name = null;

    if ($vendeur_data && !empty($vendeur_data['ramasseur_id']) && !empty($vendeur_data['ramasseur_name'])) {
        $livreur_id = $vendeur_data['ramasseur_id'];
        $livreur_name = $vendeur_data['ramasseur_name'];
        $statut = "Ramassage En Cour";
    } else {
        $statut = "En Attente Ramassage";
    }

    // =========================================================================
    // 2. RÉCUPÉRATION DE LA ZONE DE RAMASSAGE (ORIGINE)
    // =========================================================================
    $tracking_codes = [];

    // Extraction et validation des colis envoyés par JS
    if (!empty($Colis_List)) {
        $decodedList = json_decode($Colis_List, true);
        if (is_array($decodedList)) {
            $tracking_codes = array_values(array_unique(array_filter(
                array_column($decodedList, 'ColiId'),
                static fn ($code) => is_string($code) && trim($code) !== ''
            )));
            $ColiIdsString = implode(', ', $tracking_codes);
        } else {
            message("Données de colis invalides.", $Prev_Page, "error");
            exit;
        }
    } else {
        message("Aucun colis n'a été sélectionné.", $Prev_Page, "error");
        exit;
    }

    $Colis_Number = count($tracking_codes);

    if ($Colis_Number == 0) {
        message("Aucun colis valide n'a été trouvé.", $Prev_Page, "error");
        exit;
    }

    try {
        $pdo->beginTransaction();

        $cityId = valimexLocationId($citySelection);
        if (!$cityId) {
            $matches = valimexCityIndex(valimexCityCatalog($pdo))[valimexCityKey($citySelection)] ?? [];
            if (count($matches) === 1) $cityId = (int) array_key_first($matches);
        }
        $pickupCity = valimexRequireDeliveryCity($pdo, $cityId);
        $ville = htmlspecialchars($pickupCity['name'], ENT_QUOTES, 'UTF-8');

        // Lock the selected parcels before creating the request or taking a fee snapshot.
        $placeholders = implode(',', array_fill(0, $Colis_Number, '?'));
        $details = $pdo->prepare("SELECT e.tracking_code, e.statut, e.zone_livraison_id, e.ville_livraison_id,
                e.tarif_confirme_at, e.tarif, e.frais_retour, e.frais_refus, e.delai_min_confirme, e.delai_max_confirme
            FROM active_expeditions e
            WHERE e.vendeur_id = ? AND e.tracking_code IN ($placeholders)
            ORDER BY e.id FOR UPDATE");
        $details->execute(array_merge([$user_id], $tracking_codes));
        $parcels = $details->fetchAll(PDO::FETCH_ASSOC);
        if (count($parcels) !== $Colis_Number || array_diff(array_column($parcels, 'statut'), ['En Attente'])) {
            $pdo->rollBack();
            message("Un ou plusieurs colis ne sont plus disponibles pour ce ramassage.", $Prev_Page, "error");
        }

        // Génération de la Référence Unique
        do {
            $ramassage_ref = "VL-RM" . $user_id . substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 6);
            $query = $pdo->prepare("SELECT COUNT(*) FROM ramassage WHERE ramassage_id = :ramassage_id");
            $query->execute([':ramassage_id' => $ramassage_ref]);
            $exists = $query->fetchColumn();
        } while ($exists > 0);

        // CRÉATION DU RAMASSAGE 
        $sql_ramassage = "INSERT INTO ramassage (
            ramassage_id, vendeur_id, livreur_id, livreur_name, vendeur_name, vendeur_phone, statu, quantite, 
            colis_list, vendeur_ville, vendeur_adresse, commentaire, creation_date_text, 
            colis_number, vendeur_profile
        ) VALUES (
            :ramassage_ref, :vendeur_id, :livreur_id, :livreur_name, :vendeur_name, :vendeur_phone, :statut, :quantite, 
            :colis_list, :vendeur_ville, :vendeur_adresse, :commentaire, :creation_date_text, 
            :colis_number, :vendeur_profile
        )";

        $stmt_ram = $pdo->prepare($sql_ramassage);
        $stmt_ram->execute([
            ':ramassage_ref'      => $ramassage_ref,
            ':vendeur_id'         => $user_id,
            ':livreur_id'         => $livreur_id,
            ':livreur_name'       => $livreur_name,
            ':vendeur_name'       => $_SESSION["nom_store"] ?? '',
            ':vendeur_phone'      => $_SESSION['telephone'] ?? '',
            ':statut'             => $statut,
            ':quantite'           => $Colis_Number,
            ':colis_list'         => $ColiIdsString,
            ':vendeur_ville'      => $ville,
            ':vendeur_adresse'    => $Adresse,
            ':commentaire'        => $commentaire,
            ':creation_date_text' => $creation_date_text,
            ':colis_number'       => $Colis_Number,
            ':vendeur_profile'    => $_SESSION['image_profil'] ?? ''
        ]);

        $real_ramassage_id = $pdo->lastInsertId();

        // =========================================================================
        // 3. MISE À JOUR DES COLIS AVEC CALCUL DES TARIFS
        // =========================================================================

        // Requête d'Update (Ajout de tarif, frais_retour, frais_refus)
        $updateQuery = $pdo->prepare("UPDATE expeditions 
            SET bon_ramassage_id = :bon_id, 
                bon_ramassage_ref = :bon_ref, 
                statut = :statut,
                tarif = :tarif,
                frais_retour = :frais_retour,
                frais_refus = :frais_refus,
                delai_min_confirme = :delai_min,
                delai_max_confirme = :delai_max,
                tarif_confirme_at = COALESCE(tarif_confirme_at, NOW())
            WHERE tracking_code = :tracking_code AND vendeur_id = :vendeur_id
        ");

        $stmt_hist_colis = $pdo->prepare("INSERT INTO historique (code, vendeur_id, statu, action_par, date_text) VALUES (:code, :vendeur_id, :statut, :action_par, :date_text)");

        foreach ($parcels as $parcel) {
            $tracking_code = $parcel['tracking_code'];
            $rate = null;
            if (!$parcel['tarif_confirme_at']) {
                $rate = valimexDeliveryRate($pdo, (int) $user_id, (int) $parcel['ville_livraison_id'],
                    true, (int) $parcel['zone_livraison_id'], $cityId);
                if (!$rate) throw new DomainException('Le tarif est indisponible pour le colis ' . $tracking_code . '.');
            }
            $updateQuery->execute([
                ':bon_id'        => $real_ramassage_id,
                ':bon_ref'       => $ramassage_ref,
                ':statut'        => $statut,
                ':tarif'         => $rate['livraison'] ?? $parcel['tarif'],
                ':frais_retour'  => $rate['annulation'] ?? $parcel['frais_retour'],
                ':frais_refus'   => $rate['refus'] ?? $parcel['frais_refus'],
                ':delai_min'     => $rate['delai_min'] ?? $parcel['delai_min_confirme'],
                ':delai_max'     => $rate['delai_max'] ?? $parcel['delai_max_confirme'],
                ':tracking_code' => $tracking_code,
                ':vendeur_id'    => $user_id
            ]);

            // d) Historique de l'expédition
            $stmt_hist_colis->execute([
                ':code'       => $tracking_code,
                ':vendeur_id' => $user_id,
                ':statut'     => $statut,
                ':action_par' => $action_par,
                ':date_text'  => $creation_date_text
            ]);
        }

        // HISTORIQUE DU RAMASSAGE LUI-MÊME
        $stmt_hist_ram = $pdo->prepare("INSERT INTO historique (code, vendeur_id, statu, commentaire, action_par, date_text) 
            VALUES (:code, :vendeur_id, :statut, :commentaire, :action_par, :date_text)
        ");
        $stmt_hist_ram->execute([
            ':code'        => $ramassage_ref,
            ':vendeur_id'  => $user_id,
            ':statut'      => $statut,
            ':commentaire' => $commentaire,
            ':action_par'  => $action_par,
            ':date_text'   => $creation_date_text
        ]);

        $pdo->commit();
        message("Demande de ramassage créée avec succès.", $Prev_Page, "success");
    } catch (PDOException | DomainException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        message(valimexSafeError($e), $Prev_Page, 'error');
    }
} else {
    header("Location: $Prev_Page");
    exit();
}
