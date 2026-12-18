<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../includes/Parcel_Pickup.php';
require_once __DIR__ . '/../../includes/Parcel_Pickup_View.php';

$formUrl = Vendeur_URL_ . 'Nouvelle_Ramassage_Colis';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $formUrl, true, 303);
    exit;
}
valimexRequireFormToken('seller-pickup');

$asJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
$citySelection = valimexPostText('ville');
$addressInput = valimexPostText('Adresse');
$commentInput = valimexPostText('Commentaire');
$selection = $_POST['Colis_List'] ?? [];
if (is_string($selection)) {
    $decoded = json_decode($selection, true);
    $selection = is_array($decoded) ? array_column($decoded, 'ColiId') : [];
}
$tracking_codes = is_array($selection)
    ? array_values(array_unique(array_filter($selection, static fn ($code) => is_string($code) && $code !== '' && mb_strlen($code) <= 255)))
    : [];
$Colis_Number = count($tracking_codes);
$ColiIdsString = implode(', ', $tracking_codes);
$seller = (int) $user_id;

$respond = static function (bool $success, string $message, ?string $reference = null) use (
    $pdo, $seller, $asJson, $citySelection, $addressInput, $commentInput, $tracking_codes, $formUrl
): never {
    if ($asJson) {
        sellerPickupJson([
            'success' => $success, 'message' => $message, 'reference' => $reference,
        ] + sellerPickupMarkup(sellerPickupView($pdo, $seller), $success ? [] : $tracking_codes), $success ? 200 : 422);
    }
    if (!$success) {
        $_SESSION['pickup_input'] = [
            'city' => $citySelection, 'address' => mb_substr($addressInput, 0, 255),
            'comment' => mb_substr($commentInput, 0, 255), 'codes' => $tracking_codes,
        ];
    }
    message($message, $formUrl, $success ? 'success' : 'error');
    exit;
};

if (!$Colis_Number) $respond(false, 'Sélectionnez au moins un colis éligible.');
// TEXT stores the existing comma-separated tracking codes.
if (strlen($ColiIdsString) > 65535) $respond(false, 'Sélectionnez moins de colis pour cette demande.');

$Adresse = htmlspecialchars($addressInput, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$commentaire = htmlspecialchars($commentInput, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
if ($addressInput === '' || mb_strlen($Adresse) > 255) $respond(false, 'Saisissez une adresse de ramassage valide de 255 caractères maximum.');
if (mb_strlen($commentaire) > 255) $respond(false, 'Le commentaire est trop long.');

$formatter = new IntlDateFormatter('fr_FR', IntlDateFormatter::FULL, IntlDateFormatter::SHORT);
$formatter->setPattern('EEEE d MMMM y, à HH:mm');
$creation_date_text = ucfirst($formatter->format(new DateTime()));
$action_par = 'VALIMEX Vendeur : ' . $nom_store;

try {
    $pdo->beginTransaction();

    // A competing creation must wait for these same parcel rows before checking their eligibility.
    $placeholders = implode(',', array_fill(0, $Colis_Number, '?'));
    $params = array_merge([$seller], $tracking_codes);
    $lock = $pdo->prepare("SELECT id FROM expeditions WHERE vendeur_id = ?
        AND tracking_code IN ($placeholders) ORDER BY id FOR UPDATE");
    $lock->execute($params);
    $locked = $lock->fetchAll(PDO::FETCH_COLUMN);
    $eligibility = sellerPickupEligibleSql();
    $details = $pdo->prepare("SELECT e.tracking_code, e.zone_livraison_id, e.ville_livraison_id,
            e.tarif_confirme_at, e.tarif, e.frais_retour, e.frais_refus, e.delai_min_confirme, e.delai_max_confirme
        FROM active_expeditions e WHERE $eligibility AND e.tracking_code IN ($placeholders) ORDER BY e.id");
    $details->execute($params);
    $parcels = $details->fetchAll(PDO::FETCH_ASSOC);
    if (count($locked) !== $Colis_Number || count($parcels) !== $Colis_Number) {
        throw new DomainException('Un ou plusieurs colis ne sont plus disponibles pour ce ramassage.');
    }

    $cityId = valimexLocationId($citySelection);
    if (!$cityId) {
        $matches = valimexCityIndex(valimexCityCatalog($pdo))[valimexCityKey($citySelection)] ?? [];
        if (count($matches) === 1) $cityId = (int) array_key_first($matches);
    }
    try {
        $pickupCity = valimexRequireDeliveryCity($pdo, $cityId);
    } catch (DomainException) {
        throw new DomainException('Sélectionnez une ville ou un quartier de ramassage actif.');
    }
    $ville = htmlspecialchars($pickupCity['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $courier = $pdo->prepare('SELECT ramasseur_id, ramasseur_name FROM vendeurs WHERE id = ?');
    $courier->execute([$seller]);
    $courier = $courier->fetch(PDO::FETCH_ASSOC);
    $assigned = !empty($courier['ramasseur_id']) && !empty($courier['ramasseur_name']);
    $livreur_id = $assigned ? $courier['ramasseur_id'] : null;
    $livreur_name = $assigned ? $courier['ramasseur_name'] : null;
    $statut = $assigned ? 'Ramassage En Cour' : 'En Attente Ramassage';

    // Génération de la Référence Unique
    do {
        $ramassage_ref = "VL-RM" . $user_id . strtoupper(bin2hex(random_bytes(4)));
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

    $stmt_hist_colis = $pdo->prepare("INSERT INTO historique (code, vendeur_id, statu, commentaire, action_par, date_text) VALUES (:code, :vendeur_id, :statut, '', :action_par, :date_text)");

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
} catch (PDOException | DomainException $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $respond(false, valimexSafeError($error));
}
$respond(true, 'Demande de ramassage créée avec succès.', $ramassage_ref);
