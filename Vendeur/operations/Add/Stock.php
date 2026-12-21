<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../includes/Stock_Catalog.php';

$form = Vendeur_URL_ . 'Nouveau_Stock';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $form, true, 303);
    exit;
}
valimexRequireFormToken('seller-stock-create');

$seller = (int) $user_id;
$phone = $_SESSION['telephone'] ?? '';
$date = stockMovementDate();
$uploaded = [];
$actor = 'VALIMEX Vendeur #' . $seller . ' · ' . mb_substr($nom_store, 0, 200);
$confirmation = 'Produit enregistré. Les quantités sont chez le vendeur.';

try {
    if (valimexPostText('complete') !== 'yes') throw new DomainException('Le formulaire est incomplet ou les photos sont trop volumineuses.');
    $pdo->beginTransaction();
    $insert = $pdo->prepare("INSERT INTO stock (stock_id, stock_plus, parent_stock_id, product_id, vendeur_id, vendeur_name,
        vendeur_phone, title, quantites_disponibles, quantites_totale, quantites_vendeur, derniere_quantite_ajoutee,
        commentaire, photo, statu, creation_date_text) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, 'En Attente', ?)");
    $original = valimexPostText('replenish');
    if ($original !== '') {
        $quantity = stockQuantity($_POST['quantity'] ?? null);
        $stmt = $pdo->prepare("SELECT * FROM stock WHERE stock_id = ? AND vendeur_id = ? AND parent_stock_id IS NULL
            AND (statu = 'Valide' OR (product_id IS NOT NULL AND statu = 'En Attente')) FOR UPDATE");
        $stmt->execute([$original, $seller]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$item) throw new DomainException('Le stock d’origine est indisponible.');
        $stockId = (int) $item['id'];
        if ($item['product_id'] !== null) {
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantites_totale), 0) FROM stock
                WHERE vendeur_id = ? AND parent_stock_id = ? AND statu IN ('En Attente Ramassage', 'Ramassé')");
            $stmt->execute([$seller, $stockId]);
            if ($quantity + $item['quantites_vendeur'] + $item['quantites_totale'] + (int) $stmt->fetchColumn() > 2147483647) {
                throw new DomainException('La quantité cumulée de cette variante est trop élevée.');
            }
            $pdo->prepare('UPDATE stock SET quantites_vendeur = quantites_vendeur + ?, derniere_quantite_ajoutee = ? WHERE id = ?')
                ->execute([$quantity, $quantity, $stockId]);
        } else {
            $ref = 'VL-ST' . $seller . strtoupper(bin2hex(random_bytes(8)));
            $insert->execute([$ref, 'oui', $stockId, null, $seller, $nom_store, $phone, $item['title'],
                $quantity, 0, $quantity, '', $item['photo'], $date]);
            $stockId = (int) $pdo->lastInsertId();
        }
        stockMovement($pdo, $stockId, $seller, 'replenished', $quantity, null, 'seller');
        $confirmation = 'Réapprovisionnement enregistré. Les unités ajoutées sont chez le vendeur.';
    } else {
        $mode = valimexPostText('mode');
        if (!in_array($mode, ['simple', 'variants'], true)) throw new DomainException('Choisissez le type de produit.');
        $name = sellerStockTitle($_POST['title'] ?? null, 120);
        $category = valimexPostText('category');
        $description = valimexPostText('description');
        if ($category === '' || mb_strlen($category) > 120 || mb_strlen($description) > 255) {
            throw new DomainException('Indiquez une catégorie valide et limitez la description à 255 caractères.');
        }
        $variants = $_POST['variant'] ?? [];
        if ($mode === 'variants' && (!is_array($variants) || !$variants || count($variants) > SELLER_STOCK_VARIANTS_MAX)) {
            throw new DomainException('Enregistrez entre 1 et ' . SELLER_STOCK_VARIANTS_MAX . ' variantes.');
        }
        $reference = sellerStockReference($pdo, $_POST['reference'] ?? '');
        $photo = sellerStockUpload($_FILES['photo'] ?? null, $uploaded) ?? 'Stock.png';
        $pdo->prepare('INSERT INTO stock_products (vendeur_id, reference, name, category, description, photo, has_variants)
            VALUES (?, ?, ?, ?, ?, ?, ?)')->execute([$seller, $reference, $name, $category, $description, $photo, $mode === 'variants' ? 1 : 0]);
        $product = (int) $pdo->lastInsertId();
        $lines = [[$name, $reference, $mode === 'simple' ? stockQuantity($_POST['quantity'] ?? null) : 0, $photo]];
        if ($mode === 'variants') {
            $lines = [];
            foreach ($variants as $index => $line) {
                if (!is_int($index) || $index < 0 || !is_array($line)) throw new DomainException('Une variante est invalide.');
                $title = sellerStockTitle($line['name'] ?? null, 120);
                $variantReference = sellerStockReference($pdo, $line['reference'] ?? '', $reference);
                $variantPhoto = sellerStockUpload(sellerStockVariantUpload($index), $uploaded) ?? $photo;
                $lines[] = [$name . ' · ' . $title, $variantReference, stockQuantity($line['quantity'] ?? null), $variantPhoto];
            }
        }
        if (array_sum(array_column($lines, 2)) > 2147483647) throw new DomainException('La quantité totale du produit est trop élevée.');
        $history = $pdo->prepare("INSERT INTO historique (code, vendeur_id, statu, commentaire, action_par, date_text)
            VALUES (?, ?, 'En Attente', ?, ?, ?)");
        foreach ($lines as [$title, $sku, $quantity, $image]) {
            $insert->execute([$sku, 'no', null, $product, $seller, $nom_store, $phone, $title,
                0, $quantity, $quantity, $description, $image, $date]);
            stockMovement($pdo, (int) $pdo->lastInsertId(), $seller, 'created', $quantity, null, 'seller');
            $history->execute([$sku, $seller, "$quantity unité(s) déclarée(s) chez le vendeur.", $actor, $date]);
        }
    }
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    foreach ($uploaded as $file) unlink($file);
    message(valimexSafeError($error), $form, 'error');
}
message($confirmation, valimexCanRoute('seller', 'List_Stock') ? Vendeur_URL_ . 'List_Stock' : $form, 'success');