<?php

require_once __DIR__ . '/Stock_Catalog.php';

function sellerStockInsert(PDO $pdo): PDOStatement
{
    return $pdo->prepare("INSERT INTO stock (stock_id, stock_plus, parent_stock_id, product_id, vendeur_id, vendeur_name,
        vendeur_phone, title, quantites_disponibles, quantites_totale, quantites_vendeur, derniere_quantite_ajoutee,
        commentaire, photo, statu, creation_date_text) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, 'En Attente', ?)");
}

function sellerStockSaveProduct(PDO $pdo, int $seller, string $store, string $phone, string $date, string $actor, array &$uploaded): string
{
    $productId = valimexPostText('product_id');
    $product = null;
    if ($productId !== '') {
        $product = sellerStockProduct($pdo, $seller, stockQuantity($productId), true);
        if (!$product) throw new DomainException('Ce produit est introuvable dans votre stock.');
        if (valimexPostText('catalogue_version') !== (string) $product['catalogue_version']) {
            throw new DomainException('Ce produit a changé. Actualisez les informations avant de le modifier.');
        }
    }

    $reference = $product['reference'] ?? '';
    if ($product === null) {
        $draft = valimexPostText('reference_draft');
        if (!preg_match('/^[0-9a-f]{16}$/D', $draft)
            || !hash_equals(sellerStockDraftSignature($draft), valimexPostText('reference_signature'))) {
            throw new DomainException('Rechargez le formulaire pour obtenir une référence.');
        }
        $reference = sellerStockDraftReference($draft);
        if (!sellerStockClaimReference($pdo, $reference)) {
            $saved = $pdo->prepare('SELECT id FROM stock_products WHERE vendeur_id = ? AND reference = ?');
            $saved->execute([$seller, $reference]);
            if ($saved->fetchColumn()) return "Produit $reference déjà enregistré.";
            throw new DomainException('Cette référence vient d’être attribuée. Rouvrez le formulaire pour en obtenir une nouvelle.');
        }
    }

    $mode = $product === null ? valimexPostText('mode') : ($product['has_variants'] ? 'variants' : 'simple');
    if (!in_array($mode, ['simple', 'variants'], true)) throw new DomainException('Choisissez le type de produit.');
    $name = sellerStockTitle($_POST['title'] ?? null, 120);
    $category = sellerStockRequireCategory($pdo, $_POST['category_id'] ?? null);
    $description = valimexPostText('description');
    if (mb_strlen($description) > 255) throw new DomainException('La description est limitée à 255 caractères.');
    $photo = sellerStockUpload($_FILES['photo'] ?? null, $uploaded) ?? ($product['photo'] ?? 'Stock.png');
    $items = $product ? sellerStockProductItems($pdo, $seller, (int) $product['id'], true) : [];

    $edits = $new = [];
    if ($mode === 'variants') {
        $lines = $_POST['variant'] ?? [];
        if (!is_array($lines) || count($lines) > SELLER_STOCK_VARIANTS_MAX || (!$items && !$lines)) {
            throw new DomainException('Enregistrez entre 1 et ' . SELLER_STOCK_VARIANTS_MAX . ' variantes.');
        }
        foreach ($lines as $index => $line) {
            if (!is_int($index) || $index < 0 || !is_array($line)) throw new DomainException('Une variante est invalide.');
            $title = sellerStockTitle($line['name'] ?? null, 120);
            $image = sellerStockUpload(sellerStockVariantUpload($index), $uploaded);
            if (isset($line['id'])) {
                $id = stockQuantity($line['id']);
                if (!isset($items[$id]) || isset($edits[$id])) {
                    throw new DomainException('Une variante sélectionnée ne fait pas partie de ce produit.');
                }
                $edits[$id] = [$title, $image];
            } else {
                $new[] = [$title, stockQuantity($line['quantity'] ?? null), $image ?? $photo];
            }
        }
        if (count($items) + count($new) > SELLER_STOCK_VARIANTS_MAX) {
            throw new DomainException('Ce produit a atteint le nombre maximal de variantes.');
        }
    } elseif ($product === null) {
        $new[] = [$name, stockQuantity($_POST['quantity'] ?? null), $photo];
    }
    if (array_sum(array_column($new, 1)) > 2147483647) throw new DomainException('La quantité totale du produit est trop élevée.');

    $creating = $product === null;
    $productChanges = [];
    if ($creating) {
        $pdo->prepare('INSERT INTO stock_products (vendeur_id, reference, name, category, category_id, description, photo, has_variants)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute([$seller, $reference, $name, $category['label_fr'], $category['id'],
                $description, $photo, $mode === 'variants' ? 1 : 0]);
        $productId = (int) $pdo->lastInsertId();
        stockMovement($pdo, null, $seller, 'product_created', 0, null, null, null, ['product' => $productId]);
    } else {
        $productId = (int) $product['id'];
        if ($name !== $product['name']) $productChanges[] = "Nom : {$product['name']} → $name";
        if ((int) $category['id'] !== (int) $product['category_id']) {
            $productChanges[] = "Catégorie : {$product['category']} → {$category['label_fr']}";
        }
        if ($description !== $product['description']) $productChanges[] = 'Description modifiée';
        if ($photo !== $product['photo']) $productChanges[] = 'Photo du produit modifiée';
        if ($productChanges) {
            stockMovement($pdo, null, $seller, 'product_updated', 0, null, null, null, [
                'product' => $productId, 'details' => implode(' · ', $productChanges),
            ]);
        }
    }

    $update = $pdo->prepare('UPDATE stock SET title = ?, photo = ?, commentaire = ? WHERE id = ? AND vendeur_id = ?');
    $variantChanged = false;
    foreach ($items as $id => $item) {
        $previous = sellerStockVariantTitle($product['name'], $item['title']);
        [$label, $image] = $edits[$id] ?? [$previous, null];
        $inherited = $item['photo'] === $product['photo'];
        $nextPhoto = $image ?? ($inherited ? $photo : $item['photo']);
        $nextTitle = $mode === 'variants' ? "$name · $label" : $name;
        if ($item['title'] === $nextTitle && $item['photo'] === $nextPhoto && $item['commentaire'] === $description) continue;
        $update->execute([$nextTitle, $nextPhoto, $description, $id, $seller]);
        $changes = [];
        if ($mode === 'variants' && $label !== $previous) $changes[] = "Nom : $previous → $label";
        if ($image !== null && $nextPhoto !== $item['photo']) $changes[] = 'Photo de la variante modifiée';
        if ($changes) {
            $variantChanged = true;
            stockMovement($pdo, (int) $id, $seller, 'variant_updated', 0, null, null, null, [
                'details' => implode(' · ', $changes), 'old_status' => $item['statu'], 'new_status' => $item['statu'],
            ]);
        }
    }

    $next = (int) ($product['next_variant_number'] ?? 1);
    $insert = sellerStockInsert($pdo);
    $history = $pdo->prepare("INSERT INTO historique (code, vendeur_id, statu, commentaire, action_par, date_text)
        VALUES (?, ?, 'En Attente', ?, ?, ?)");
    foreach ($new as [$label, $quantity, $image]) {
        $sku = $reference;
        $title = $label;
        if ($mode === 'variants') {
            do {
                $sku = sellerStockVariantReference($reference, $next++);
            } while (!sellerStockClaimReference($pdo, $sku));
            $title = "$name · $label";
        }
        $insert->execute([$sku, 'no', null, $productId, $seller, $store, $phone, $title,
            0, $quantity, $quantity, $description, $image, $date]);
        $stockId = (int) $pdo->lastInsertId();
        stockMovement($pdo, $stockId, $seller, $mode === 'variants' ? 'variant_added' : 'created', $quantity, null, 'seller', null, [
            'before' => 0, 'after' => $quantity, 'bucket' => 'seller', 'new_status' => 'En Attente',
        ]);
        $history->execute([$sku, $seller, "$quantity unité(s) déclarée(s) chez le vendeur.", $actor, $date]);
    }

    if ($creating || $productChanges || $variantChanged || $new) {
        $pdo->prepare('UPDATE stock_products SET name = ?, category = ?, category_id = ?, description = ?, photo = ?,
            next_variant_number = ?, catalogue_version = catalogue_version + 1 WHERE id = ? AND vendeur_id = ?')
            ->execute([$name, $category['label_fr'], $category['id'], $description, $photo, $next, $productId, $seller]);
    }
    return $creating ? "Produit $reference enregistré. Les quantités sont chez le vendeur." : "Produit $reference mis à jour.";
}
