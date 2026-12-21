<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../includes/Stock_Product_Save.php';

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
    $insert = sellerStockInsert($pdo);
    $original = valimexPostText('replenish');
    if ($original !== '') {
        $quantity = stockQuantity($_POST['quantity'] ?? null);
        $stmt = $pdo->prepare("SELECT * FROM stock WHERE stock_id = ? AND vendeur_id = ? AND parent_stock_id IS NULL
            AND (statu = 'Valide' OR (product_id IS NOT NULL AND statu = 'En Attente')) FOR UPDATE");
        $stmt->execute([$original, $seller]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$item) throw new DomainException('Le stock d’origine est indisponible.');
        $stockId = (int) $item['id'];
        $before = 0;
        $status = null;
        $newStatus = 'En Attente';
        if ($item['product_id'] !== null) {
            $before = (int) $item['quantites_vendeur'];
            $status = $newStatus = $item['statu'];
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
        stockMovement($pdo, $stockId, $seller, 'replenished', $quantity, null, 'seller', null, [
            'before' => $before, 'after' => $before + $quantity, 'bucket' => 'seller',
            'old_status' => $status, 'new_status' => $newStatus,
        ]);
        $confirmation = 'Réapprovisionnement enregistré. Les unités ajoutées sont chez le vendeur.';
    } else {
        $confirmation = sellerStockSaveProduct($pdo, $seller, $nom_store, $phone, $date, $actor, $uploaded);
    }
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    foreach ($uploaded as $file) unlink($file);
    $productId = filter_var(valimexPostText('product_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    message(valimexSafeError($error), $form . ($productId ? '?product=' . $productId : ''), 'error');
}
message($confirmation, valimexCanRoute('seller', 'List_Stock') ? Vendeur_URL_ . 'List_Stock' : $form, 'success');
