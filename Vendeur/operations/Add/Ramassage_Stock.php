<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../includes/Stock_Catalog.php';

$location = Vendeur_URL_ . 'Nouvelle_Ramassage_Stock';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $location, true, 303);
    exit;
}
valimexRequireFormToken('seller-stock-pickup');
$seller = (int) $user_id;
$address = valimexPostText('Adresse');
$comment = valimexPostText('Commentaire');
try {
    $values = $_POST['quantity'] ?? [];
    if (valimexPostText('complete') !== 'yes' || !is_array($values)
        || $address === '' || mb_strlen($address) > 255 || mb_strlen($comment) > 255) {
        throw new DomainException('Renseignez l’adresse et vérifiez les quantités et le commentaire.');
    }
    $city = valimexRequireDeliveryCity($pdo, valimexLocationId(valimexPostText('ville')))['name'];
    $quantities = [];
    foreach ($values as $id => $quantity) {
        if ($quantity === '' || $quantity === '0') continue;
        $quantities[stockQuantity($id)] = stockQuantity($quantity);
    }
    if (!$quantities || count($quantities) > 500) throw new DomainException('Sélectionnez entre 1 et 500 produits ou variantes.');
    $total = array_sum($quantities);
    if ($total > 2147483647) throw new DomainException('La quantité totale demandée est trop élevée.');

    $pdo->beginTransaction();
    $slots = implode(',', array_fill(0, count($quantities), '?'));
    $stmt = $pdo->prepare("SELECT * FROM stock WHERE vendeur_id = ? AND id IN ($slots) ORDER BY id FOR UPDATE");
    $stmt->execute([$seller, ...array_keys($quantities)]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($products) !== count($quantities)) throw new DomainException('Un produit sélectionné ne fait pas partie de votre stock.');

    $reference = 'VL' . $seller . strtoupper(bin2hex(random_bytes(5))) . 'RM-S';
    $date = stockMovementDate();
    $account = $pdo->prepare('SELECT ramasseur_id, ramasseur_name FROM vendeurs WHERE id = ?');
    $account->execute([$seller]);
    $pickup = $account->fetch(PDO::FETCH_ASSOC);
    $assigned = !empty($pickup['ramasseur_id']) && !empty($pickup['ramasseur_name']);
    $state = $assigned ? 'Ramassage En Cour' : 'En Attente Ramassage';
    $depot = $pdo->prepare("INSERT INTO stock (stock_id, stock_plus, parent_stock_id, product_id, vendeur_id, vendeur_name,
        vendeur_phone, title, quantites_disponibles, quantites_totale, quantites_demandees, derniere_quantite_ajoutee,
        commentaire, photo, statu, creation_date_text) VALUES (?, 'oui', ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, 'En Attente', ?)");
    $reserve = $pdo->prepare('UPDATE stock SET quantites_vendeur = quantites_vendeur - ? WHERE id = ? AND quantites_vendeur >= ?');
    $attach = $pdo->prepare("UPDATE stock SET ramassage_id = ?, statu = 'En Attente Ramassage' WHERE id = ?");
    $history = $pdo->prepare('INSERT INTO historique (code, vendeur_id, statu, commentaire, action_par, date_text) VALUES (?, ?, ?, ?, ?, ?)');
    $actor = 'VALIMEX Vendeur #' . $seller . ' · ' . mb_substr($nom_store, 0, 200);
    $manifest = [];
    foreach ($products as $item) {
        $id = (int) $item['id'];
        $quantity = $quantities[$id];
        $line = $id;
        if ($item['product_id'] !== null) {
            if ($item['parent_stock_id'] !== null || !in_array($item['statu'], ['En Attente', 'Valide'], true)
                || $item['quantites_vendeur'] < $quantity) {
                throw new DomainException("La quantité encore chez le vendeur est insuffisante pour {$item['stock_id']}.");
            }
            $reserve->execute([$quantity, $id, $quantity]);
            if ($reserve->rowCount() !== 1) throw new DomainException("La quantité disponible a changé pour {$item['stock_id']}.");
            $depot->execute(['VL-ST' . $seller . strtoupper(bin2hex(random_bytes(8))), $id, $item['product_id'], $seller,
                $nom_store, $_SESSION['telephone'] ?? '', $item['title'], $quantity, $quantity, $quantity, $comment, $item['photo'], $date]);
            $line = (int) $pdo->lastInsertId();
        } elseif ($item['statu'] !== 'En Attente' || $item['ramassage_id'] || $quantity !== (int) $item['quantites_totale']) {
            throw new DomainException("Le dépôt historique {$item['stock_id']} doit être demandé en totalité et être libre.");
        }
        $attach->execute([$reference, $line]);
        $manifest[] = $line;
        stockMovement($pdo, $id, $seller, 'requested', $quantity, 'seller', 'requested', $reference);
        $history->execute([$item['stock_id'], $seller, 'En Attente Ramassage', "$quantity unité(s) réservée(s) pour $reference.", $actor, $date]);
    }
    $stmt = $pdo->prepare("INSERT INTO ramassage (type, ramassage_id, vendeur_id, vendeur_name, vendeur_phone,
        statu, quantite, colis_list, vendeur_ville, vendeur_adresse, commentaire, creation_date_text,
        colis_number, vendeur_profile, livreur_id, livreur_name)
        VALUES ('Stock', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$reference, $seller, $nom_store, $_SESSION['telephone'] ?? '', $state, $total, implode(', ', $manifest),
        $city, $address, $comment, $date, count($manifest), $_SESSION['image_profil'] ?? '',
        $assigned ? $pickup['ramasseur_id'] : null, $assigned ? $pickup['ramasseur_name'] : null]);
    $history->execute([$reference, $seller, $state, $comment, $actor, $date]);
    $pdo->commit();
    message('Demande de ramassage du stock enregistrée.', valimexCanRoute('seller', 'List_Ramassage') ? Vendeur_URL_ . 'List_Ramassage' : $location, 'success');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    message(valimexSafeError($error), $location, 'error');
}