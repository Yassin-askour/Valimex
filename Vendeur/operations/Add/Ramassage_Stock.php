<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';

$location = Vendeur_URL_ . 'Nouvelle_Ramassage_Stock';
$items = is_string($_POST['Stock_List'] ?? null) ? json_decode($_POST['Stock_List'], true) : null;
$address = is_string($_POST['Adresse'] ?? null) ? trim($_POST['Adresse']) : '';
$city = is_string($_POST['ville'] ?? null) ? trim($_POST['ville']) : '';
$comment = is_string($_POST['Commentaire'] ?? null) ? trim($_POST['Commentaire']) : '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $location);
    exit;
}
if (!is_array($items) || !$items || $city === '' || $address === '') {
    message('Sélectionnez un stock et renseignez la ville et l’adresse.', $location, 'error');
}
$ids = array_unique(array_map('intval', array_column($items, 'ColiId')));
if (!$ids || min($ids) < 1 || count($ids) > 500) {
    message('Sélection de stock invalide.', $location, 'error');
}

try {
    $pdo->beginTransaction();
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $params = array_merge([$user_id], $ids);
    $stmt = $pdo->prepare("SELECT id, stock_id, quantites_totale FROM stock
        WHERE vendeur_id = ? AND id IN ($placeholders) AND statu = 'En Attente' ORDER BY id FOR UPDATE");
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($products) !== count($ids)) {
        $pdo->rollBack();
        message('Un produit sélectionné a déjà été confié au ramassage ou est indisponible.', $location, 'error');
    }

    $reference = 'VL' . $user_id . strtoupper(bin2hex(random_bytes(5))) . 'RM-S';
    $date = new IntlDateFormatter('fr_FR', IntlDateFormatter::FULL, IntlDateFormatter::SHORT);
    $date->setPattern('EEEE d MMMM y, à HH:mm');
    $dateText = ucfirst($date->format(new DateTime()));
    $seller = $pdo->prepare('SELECT ramasseur_id, ramasseur_name FROM vendeurs WHERE id = ?');
    $seller->execute([$user_id]);
    $pickup = $seller->fetch(PDO::FETCH_ASSOC);
    $pickupState = empty($pickup['ramasseur_id']) ? 'En Attente Ramassage' : 'Ramassage En Cour';
    $stmt = $pdo->prepare("INSERT INTO ramassage (type, ramassage_id, vendeur_id, vendeur_name, vendeur_phone,
        statu, quantite, colis_list, vendeur_ville, vendeur_adresse, commentaire, creation_date_text,
        colis_number, vendeur_profile, livreur_id, livreur_name)
        VALUES ('Stock', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$reference, $user_id, $nom_store, $_SESSION['telephone'] ?? '', $pickupState,
        array_sum(array_column($products, 'quantites_totale')), implode(', ', $ids), $city, $address,
        $comment, $dateText, count($ids), $_SESSION['image_profil'] ?? '', $pickup['ramasseur_id'], $pickup['ramasseur_name']]);
    $stmt = $pdo->prepare("UPDATE stock SET ramassage_id = ?, statu = 'En Attente Ramassage'
        WHERE vendeur_id = ? AND id IN ($placeholders)");
    $stmt->execute(array_merge([$reference], $params));
    $history = $pdo->prepare("INSERT INTO historique (code, vendeur_id, statu, commentaire, action_par, date_text)
        VALUES (?, ?, 'En Attente Ramassage', ?, ?, ?)");
    $actor = 'VALIMEX Vendeur : ' . $nom_store;
    $history->execute([$reference, $user_id, $comment, $actor, $dateText]);
    foreach ($products as $product) {
        $history->execute([$product['stock_id'], $user_id, $comment, $actor, $dateText]);
    }
    $pdo->commit();
    message('Demande de ramassage du stock enregistrée.', Vendeur_URL_ . 'List_Ramassage', 'success');
} catch (PDOException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('VALIMEX stock pickup failed (' . $error->getCode() . ').');
    message('La demande de ramassage n’a pas pu être créée.', $location, 'error');
}

