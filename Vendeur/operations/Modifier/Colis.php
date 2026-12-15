<?php
require "../../Config/config.php";
require '../verify.php';
require __DIR__ . '/../../includes/Parcel_Record.php';
require __DIR__ . '/../../includes/Parcel_Pricing.php';
// ------------------- Nouveau Articles -------------------
$date = new DateTime(); // Current date and time
$formatter = new IntlDateFormatter('fr_FR', IntlDateFormatter::FULL, IntlDateFormatter::SHORT);
$formatter->setPattern('EEEE d MMMM y, à HH:mm');
$creation_date_text = ucfirst($formatter->format($date));
function getFirstCharacters($Ville) {
    $Ville = strtoupper(preg_replace("/[^a-zA-Z\s]/", "", trim($Ville)));
    return ctype_alpha(substr($Ville, 0, 3)) ? substr($Ville, 0, 3) : strtoupper(substr($Ville, 0, 1) . substr(strstr($Ville, " "), 1, 1));
}
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $code = $_POST['code'] ?? '';
    $title = $_POST['title'] ?? '';
    $client_name = $_POST['client_name'] ?? '';
    $client_adresse = $_POST['client_adresse'] ?? '';
    $client_quartier = $_POST['client_quartier'] ?? '';
    $quantites = $_POST['quantites'] ?? 0;
    $prix = $_POST['prix'] ?? 0;
    $client_phone = $_POST['client_phone'] ?? '';
    [$stock_code, $client_ville, $frais_livraison] = array_pad(explode('|', $_POST['client_ville'] ?? '', 3), 3, '');
    $requestedZone = valimexLocationId(valimexPostText('delivery_zone_id'));

    $essayage = $_POST['essayage'] ?? 'no';
    $ouvrir = $_POST['ouvrir'] ?? 'no';
    $commentaire = $_POST['commentaire'] ?? '';
    $fragile = $_POST['fragile'] ?? 'no';
    $echange = $_POST['echange'] ?? 'no';

    if (!empty($code)) {
        $product = is_string($code) ? findSellerParcel($pdo, $user_id, $code) : null;
        if (!$product) {
            message('Colis introuvable.', $Prev_Page, 'error');
        }
        $isExpedition = $product['source'] === 'expeditions';
        if ($isExpedition && !in_array($product['statu'], ['Brouillon', 'En Attente Ramassage', 'En Attente'], true)) {
            message('Ce colis ne peut plus être modifié à ce statut.', $Prev_Page, 'error');
        }
        $city = null;
        if ($isExpedition && $client_ville !== '' && ($client_ville !== $product['client_ville']
            || ($requestedZone && $requestedZone !== (int) $product['zone_livraison_id']))) {
            $index = valimexCityIndex(valimexCityCatalog($pdo));
            $matches = array_filter($index[valimexCityKey($client_ville)] ?? [], static fn ($candidate) => $candidate['reference'] === $stock_code);
            $city = count($matches) === 1 ? reset($matches) : null;
            if (!$city) {
                message('Sélectionnez une ville de livraison valide.', $Prev_Page, 'error');
            }
        }
        $changes = [];
        function trackChange($field, $newValue, $oldValue, &$changes) {
            if ($newValue !== "" && $newValue != $oldValue) {
                $changes[] = "$field : $oldValue => $newValue";
            }
        }
        trackChange("Title", $title, $product['title'], $changes);
        trackChange("Prix", $prix . " Dh", $product['prix'] . " Dh", $changes);
        trackChange("Client Name", $client_name, $product['client_name'], $changes);
        trackChange("Client Adresse", $client_adresse, $product['client_adresse'], $changes);
        trackChange("Client Quartier", $client_quartier, $product['client_quartier'], $changes);
        trackChange("Quantites", $quantites, $product['quantites'], $changes);
        trackChange("Client Phone", $client_phone, $product['client_phone'], $changes);
        trackChange("Client Ville", $client_ville, $product['client_ville'], $changes);
        trackChange("Essayage", $essayage, $product['essayage'], $changes);
        trackChange("Ouvrir", $ouvrir, $product['ouvrir'], $changes);
        trackChange("Commentaire", $commentaire, $product['commentaire'], $changes);
        trackChange("Fragile", $fragile, $product['fragile'], $changes);
        trackChange("Echange", $echange, $product['echange'], $changes);

        $oldFileName = $product['photo'];
        if (isset($_FILES['_file1']) && $_FILES['_file1']['error'] == UPLOAD_ERR_OK) {
            $file = $_FILES['_file1'];
            $fileName = basename($file['name']);
            $fileTmp = $file['tmp_name'];
            $fileSize = $file['size'];
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
            $maxSize = 800 * 1024;
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if (!in_array($fileExt, $allowedExtensions)) {
                message("Invalid file type. Only JPG, PNG, and GIF are allowed.", $Prev_Page, "error");
                exit;
            }

            $uploadDir = $isExpedition ? Cdn_Path_ . 'doc/Articles/' : '../../doc/Articles/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $newFileName = uniqid() . '.' . $fileExt;
            $uploadPath = $uploadDir . $newFileName;

            if (!move_uploaded_file($fileTmp, $uploadPath)) {
                message("There was an error uploading the file.", $Prev_Page, "error");
                exit;
            }

            trackChange("Photo", $newFileName, $oldFileName, $changes);
        } else {
            $newFileName = $oldFileName;
        }
        $changeSummary = !empty($changes) ? implode(" <br> ", $changes) : "No changes";
        if ($isExpedition) {
            try {
                $pdo->beginTransaction();
                $rate = null;
                $destination = $city ? valimexDeliveryCityZone($pdo, (int) $city['id'], $requestedZone) : null;
                if ($city && (int) $city['id'] !== (int) $product['ville_livraison_id'] && !empty($product['tarif_confirme_at'])) {
                    $rate = valimexDeliveryRate($pdo, (int) $user_id, (int) $city['id'], true, $requestedZone,
                        (int) ($product['ville_ramassage_id'] ?? 0));
                    if (!$rate) {
                        throw new DomainException('Tarif de la nouvelle ville indisponible.');
                    }
                }
                $stmt = $pdo->prepare("UPDATE expeditions SET title = ?, client_name = ?, client_adresse = ?, client_quartier = ?,
                        quantites = ?, client_phone = ?, client_ville = ?, ville_livraison_id = ?, zone_livraison_id = ?,
                        zone_livraison = ?, stock_code = ?, prix = ?, is_essayage = ?, is_ouvrable = ?, commentaire = ?,
                        is_fragile = ?, is_echange = ?, photo = ?, tarif = COALESCE(?, tarif),
                        frais_retour = COALESCE(?, frais_retour), frais_refus = COALESCE(?, frais_refus),
                        delai_min_confirme = COALESCE(?, delai_min_confirme), delai_max_confirme = COALESCE(?, delai_max_confirme)
                    WHERE tracking_code = ? AND vendeur_id = ? AND statut = ?");
                $stmt->execute([
                    $title ?: $product['title'], $client_name ?: $product['client_name'],
                    $client_adresse ?: $product['client_adresse'], $client_quartier ?: $product['client_quartier'],
                    $quantites ?: $product['quantites'], $client_phone ?: $product['client_phone'],
                    $city ? $city['name'] : $product['client_ville'], $city['id'] ?? $product['ville_livraison_id'],
                    $destination ? $destination['id'] : $product['zone_livraison_id'], $destination ? $destination['name'] : $product['zone_livraison'],
                    $city ? $stock_code : $product['stock_code'], $prix ?: $product['prix'],
                    (int) ($essayage === 'oui'), (int) ($ouvrir === 'oui'), $commentaire ?: $product['commentaire'],
                    (int) ($fragile === 'oui'), (int) ($echange === 'oui'), $newFileName,
                    $rate['livraison'] ?? null, $rate['annulation'] ?? null, $rate['refus'] ?? null,
                    $rate['delai_min'] ?? null, $rate['delai_max'] ?? null, $code, $user_id, $product['statu'],
                ]);
                if ($stmt->rowCount() === 0) {
                    $current = findSellerParcel($pdo, $user_id, $code);
                    if (!$current || $current['source'] !== 'expeditions' || $current['statu'] !== $product['statu']) {
                        throw new RuntimeException('Le statut du colis a changé.');
                    }
                }
                $stmt = $pdo->prepare('INSERT INTO historique (code, vendeur_id, statu, payment, commentaire, action_par, date_text)
                    VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$code, $user_id, $product['statu'], $product['payment'] ?? 'Non Payé',
                    $changeSummary, 'VALIMEX Vendeur : ' . $nom_store, $creation_date_text]);
                $pdo->commit();
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if (isset($uploadPath) && is_file($uploadPath)) {
                    unlink($uploadPath);
                }
                error_log($error->getMessage());
                message('Erreur lors de la mise à jour du produit!', $Prev_Page, 'error');
            }
            message('Produit mis à jour avec succès!', $Prev_Page, 'success');
        }
        $sql = "UPDATE colis SET title = ?, client_name = ?, client_adresse = ?, client_quartier = ?, quantites = ?, client_phone = ?, client_ville = ?, stock_code = ?, prix = ?,
        essayage = ?, ouvrir = ?, commentaire = ?, fragile = ?, echange = ?, photo = ?, tarif = ? WHERE colis_id = ? AND vendeur_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            !empty($title) ? $title : $product['title'],
            !empty($client_name) ? $client_name : $product['client_name'],
            !empty($client_adresse) ? $client_adresse : $product['client_adresse'],
            !empty($client_quartier) ? $client_quartier : $product['client_quartier'],
            !empty($quantites) ? $quantites : $product['quantites'],
            !empty($client_phone) ? $client_phone : $product['client_phone'],
            !empty($client_ville) ? $client_ville : $product['client_ville'],
            !empty($stock_code) ? $stock_code : $product['stock_code'],
            !empty($prix) ? $prix : $product['prix'],
            !empty($essayage) ? $essayage : $product['essayage'],
            !empty($ouvrir) ? $ouvrir : $product['ouvrir'],
            !empty($commentaire) ? $commentaire : $product['commentaire'],
            !empty($fragile) ? $fragile : $product['fragile'],
            !empty($echange) ? $echange : $product['echange'],
            $newFileName,
            !empty($frais_livraison) ? $frais_livraison : $product['tarif'],
            $code,
            $user_id
        ]);

        $sql = "INSERT INTO historique (code, vendeur_id, statu, payment, commentaire, action_par, date_text) 
                VALUES (:code, :vendeur_id, :statu, :payment, :commentaire, :action_par, :date_text)";

        $stmt = $pdo->prepare($sql);
        $action_par = "VitLiv Vendeur :" . $_SESSION["nom_store"];
        $statu = $product['statu'];
        $payment = "Non Payé";

        $stmt->bindParam(':code', $code);
        $stmt->bindParam(':vendeur_id', $user_id);
        $stmt->bindParam(':statu', $statu);
        $stmt->bindParam(':payment', $payment);
        $stmt->bindParam(':commentaire', $changeSummary);
        $stmt->bindParam(':action_par', $action_par);
        $stmt->bindParam(':date_text', $creation_date_text);

        if ($stmt->execute()) {
            message("Produit mis à jour avec succès!", $Prev_Page, "success");
        } else {
            message("Erreur lors de la mise à jour du produit!", $Prev_Page, "error");
        }
    }
}
