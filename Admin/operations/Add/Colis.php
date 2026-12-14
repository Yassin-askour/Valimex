<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
require "../../Config/config.php";
require '../verify.php';
require_once __DIR__ . '/../../../Config/Locations.php';
if (valimexManagedAccess('admin')) {
    valimexRequireFormToken('admin-create-parcel');
}

// ------------------- Nouveau Articles -------------------
// كنحتفظو بـ date_text غير باش نزيدوه فـ الطابل ديال l'historique يلا كنتي مزال خدام بيها
$date = new DateTime();
$formatter = new IntlDateFormatter('fr_FR', IntlDateFormatter::FULL, IntlDateFormatter::SHORT);
$formatter->setPattern('EEEE d MMMM y, à HH:mm');
$creation_date_text = ucfirst($formatter->format($date));

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 1. Récupération des données
    $title           = !empty(trim($_POST['title'] ?? '')) ? trim($_POST['title']) : 'Produit';
    $client_name     = $_POST['client_name'] ?? '';
    $client_adresse  = $_POST['client_adresse'] ?? '';
    $quantites       = $_POST['quantites'] ?? 1;
    $prix            = $_POST['prix'] ?? 0;
    $client_phone    = $_POST['client_phone'] ?? '';
    $client_quartier = $_POST['client_quartier'] ?? '';
    
    $ville_parts = explode('|', valimexPostText('client_ville'));
    $ville_livraison_id = valimexLocationId($ville_parts[2] ?? $ville_parts[0]);

    $Vendeur_data = $_POST['Vendeur'] ?? '||';
    list($Vendeur_id, $nom_store, $code_vendeur, $Vendeur_telephone) = explode("|", $Vendeur_data);

    // تحويل الاختيارات من (oui/no) لـ (1/0)
    $is_essayage = (isset($_POST['essayage']) && $_POST['essayage'] === 'oui') ? 1 : 0;
    $is_ouvrable = (isset($_POST['ouvrir']) && $_POST['ouvrir'] === 'oui') ? 1 : 0;
    $is_fragile  = (isset($_POST['fragile']) && $_POST['fragile'] === 'oui') ? 1 : 0;
    $is_echange  = (isset($_POST['echange']) && $_POST['echange'] === 'oui') ? 1 : 0;
    
    $commentaire = $_POST['commentaire'] ?? '';

    // 2. Validation des champs obligatoires
    $missing_fields = [];
    if (empty($client_name))    $missing_fields[] = "Nom du client";
    if (empty($client_adresse)) $missing_fields[] = "Adresse du client";
    if (empty($client_phone))   $missing_fields[] = "Téléphone du client";
    if (!$ville_livraison_id)   $missing_fields[] = "Ville du client";
    if (($is_essayage === 0 || $is_ouvrable === 0) && empty($commentaire)) {
        $missing_fields[] = "Commentaire (obligatoire si Essayage ou Ouvrir est 'non')";
    }

    if (!empty($missing_fields)) {
        message("Veuillez remplir : " . implode(", ", $missing_fields) . ".", $Prev_Page, "error");
        exit;
    }

    // 3. Gestion du statut et du Stock
    $statut = isset($_POST["draft"]) ? "Brouillon" : "En Attente";
    $valid_data = [];

    if (!empty($_POST['group-a'])) {
        foreach ($_POST['group-a'] as $group) {
            if (empty($group['stock_id']) || empty($group['stock_qty'])) continue;
            
            if ($statut !== "Brouillon") $statut = "Entrepote"; // Entrepote sauf si c'est un draft

            $stock_id = $group['stock_id'];
            $qty_requested = (int) $group['stock_qty'];

            if ($qty_requested <= 0) {
                message("Veuillez saisir une quantité correcte.", $Prev_Page, "error"); exit;
            }

            $stmt = $pdo->prepare("SELECT id, title, photo, quantites_disponibles FROM stock
                WHERE stock_id = ? AND vendeur_id = ? AND statu = 'Valide'");
            $stmt->execute([$stock_id, $Vendeur_id]);
            $stock = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$stock) {
                message("Le stock N° $stock_id n'existe pas.", $Prev_Page, "error"); exit;
            }
            if ($qty_requested > (int) $stock["quantites_disponibles"]) {
                message("Quantité ($qty_requested) pour N° $stock_id indisponible. Disponible: {$stock['quantites_disponibles']}.", $Prev_Page, "error"); exit;
            }
            $valid_data[] = $stock + ["stock_id" => $stock_id, "quantity" => $qty_requested];
        }
    }

    // 6. Insertion dans la table EXPEDITIONS
    $sql_expedition = "INSERT INTO expeditions (
        tracking_code, vendeur_id, vendeur_phone, vendeur_name, title, quantites, prix, 
        client_name, client_phone, client_ville, zone_livraison_id, ville_livraison_id, zone_livraison, client_quartier, client_adresse, 
        is_fragile, is_ouvrable, is_echange, is_essayage, commentaire, statut, stock_code,
        tarif, frais_retour, frais_refus, tarif_confirme_at, delai_min_confirme, delai_max_confirme
    ) VALUES (
        :tracking_code, :vendeur_id, :vendeur_phone, :vendeur_name, :title, :quantites, :prix, 
        :client_name, :client_phone, :client_ville, :zone_livraison_id, :ville_livraison_id, :zone_livraison, :client_quartier, :client_adresse, 
        :is_fragile, :is_ouvrable, :is_echange, :is_essayage, :commentaire, :statut, :stock_code,
        :tarif, :frais_retour, :frais_refus, NOW(), :delai_min, :delai_max
    )";

    try {
        $pdo->beginTransaction();
        $rawZone = valimexPostText('delivery_zone_id');
        $zoneId = valimexLocationId($rawZone);
        if (!$zoneId && $rawZone !== '') throw new DomainException('Sélectionnez une zone de livraison valide.');
        $rate = valimexDeliveryRate($pdo, (int) $Vendeur_id, $ville_livraison_id, true, $zoneId);
        if (!$rate) throw new DomainException('Sélectionnez un vendeur et une ville avec un tarif disponible.');
        $stock_code = $rate['reference'];
        $query = $pdo->prepare('SELECT COUNT(*) FROM expeditions WHERE tracking_code = ?');
        do {
            $tracking_code = "VL-{$stock_code}{$user_id}" . substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWYZ0123456789'), 0, 6);
            $query->execute([$tracking_code]);
        } while ($query->fetchColumn() > 0);
        $stmt_expedition = $pdo->prepare($sql_expedition);
        $stmt_expedition->execute([
        ':tracking_code'     => $tracking_code,
        ':vendeur_id'        => $Vendeur_id,
        ':vendeur_phone'     => $Vendeur_telephone,
        ':vendeur_name'      => $nom_store,
        ':title'             => $title,
        ':quantites'         => (int)$quantites,
        ':prix'              => (float)$prix,
        ':client_name'       => $client_name,
        ':client_phone'      => $client_phone,
        ':client_ville'      => $rate['name'],
        ':zone_livraison_id' => $rate['zones_id'],
        ':ville_livraison_id' => $ville_livraison_id,
        ':zone_livraison'    => $rate['zones_name'],
        ':client_quartier'   => $client_quartier,
        ':client_adresse'    => $client_adresse,
        ':is_fragile'        => $is_fragile,
        ':is_ouvrable'       => $is_ouvrable,
        ':is_echange'        => $is_echange,
        ':is_essayage'       => $is_essayage,
        ':commentaire'       => $commentaire,
        ':statut'            => $statut,
        ':stock_code'        => $stock_code,
        ':tarif'             => $rate['livraison'],
        ':frais_retour'      => $rate['annulation'],
        ':frais_refus'       => $rate['refus'],
        ':delai_min'         => $rate['delai_min'],
        ':delai_max'         => $rate['delai_max']
        ]);
        $shipmentId = (int) $pdo->lastInsertId();
        $actor = 'VALIMEX Admin : ' . ($_SESSION['name'] ?? '');
        $history = $pdo->prepare('INSERT INTO historique (code, vendeur_id, statu, commentaire, action_par, date_text)
            VALUES (?, ?, ?, ?, ?, ?)');
        if ($valid_data) {
            $deduct = $pdo->prepare("UPDATE stock SET quantites_disponibles = quantites_disponibles - ?
                WHERE id = ? AND vendeur_id = ? AND statu = 'Valide' AND quantites_disponibles >= ?");
            $line = $pdo->prepare('INSERT INTO expedition_stock_items
                (expedition_id, stock_item_id, stock_reference, title, photo, quantity) VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)');
            usort($valid_data, static fn ($a, $b) => $a['id'] <=> $b['id']);
            foreach ($valid_data as $stock) {
                $quantity = $stock['quantity'];
                $deduct->execute([$quantity, $stock['id'], $Vendeur_id, $quantity]);
                if ($deduct->rowCount() !== 1) {
                    $pdo->rollBack();
                    message('La quantité disponible en stock a changé.', $Prev_Page, 'error');
                }
                $line->execute([$shipmentId, $stock['id'], $stock['stock_id'], $stock['title'], $stock['photo'], $quantity]);
                $history->execute([$stock['stock_id'], $Vendeur_id, 'Entrepote', "Expédition : $tracking_code", $actor, $creation_date_text]);
            }
        }
        $history->execute([$tracking_code, $Vendeur_id, $statut, $commentaire, $actor, $creation_date_text]);
        $pdo->commit();
        message("L'expédition a été ajoutée avec succès.", $Prev_Page, 'success');
    } catch (PDOException | DomainException $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        message(valimexSafeError($error), $Prev_Page, 'error');
    }
}
?>
