<?php

require_once __DIR__ . '/Parcel_Pickup.php';
require_once __DIR__ . '/Parcel_Pickup_Bon.php';
require_once __DIR__ . '/Stock_Catalog.php';

function sellerPickupCity(PDO $pdo, string $selection): array
{
    $id = valimexLocationId($selection);
    if (!$id) {
        $matches = valimexCityIndex(valimexCityCatalog($pdo))[valimexCityKey($selection)] ?? [];
        if (count($matches) === 1) $id = (int) array_key_first($matches);
    }
    try {
        return valimexRequireDeliveryCity($pdo, $id);
    } catch (DomainException) {
        throw new DomainException('Sélectionnez une ville ou un quartier de ramassage actif.');
    }
}

function sellerPickupLockAccount(PDO $pdo, int $seller): array
{
    $stmt = $pdo->prepare('SELECT ramasseur_id, ramasseur_name FROM vendeurs WHERE id = ? FOR UPDATE');
    $stmt->execute([$seller]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

function sellerPickupCreateContext(int $seller, string $name, array $account, array $city, string $address, string $comment): array
{
    $address = parcelText($address);
    $comment = parcelText($comment);
    if ($address === '' || mb_strlen($address) > 255 || mb_strlen($comment) > 255) {
        throw new DomainException('Renseignez l’adresse et limitez l’adresse et le commentaire à 255 caractères.');
    }
    $assigned = !empty($account['ramasseur_id']) && !empty($account['ramasseur_name']);
    return [
        'seller' => $seller, 'name' => $name, 'phone' => $_SESSION['telephone'] ?? '', 'photo' => $_SESSION['image_profil'] ?? '',
        'actor' => 'VALIMEX Vendeur #' . $seller . ' · ' . mb_substr($name, 0, 200), 'date' => stockMovementDate(),
        'courier_id' => $assigned ? $account['ramasseur_id'] : null, 'courier_name' => $assigned ? $account['ramasseur_name'] : null,
        'status' => $assigned ? 'Ramassage En Cour' : 'En Attente Ramassage', 'city_id' => (int) $city['id'],
        'city' => parcelText($city['name']), 'address' => $address, 'comment' => $comment,
    ];
}

function sellerPickupWriteBon(PDO $pdo, array $context, string $type, string $reference, array $manifest, int $total, ?array $restore): int
{
    if ($restore !== null) {
        $stmt = $pdo->prepare("UPDATE ramassage SET statu = ?, colis_list = ?, colis_number = ?, quantite = ?, seller_deleted_at = NULL
            WHERE id = ? AND vendeur_id = ? AND seller_deleted_at IS NOT NULL AND statu = 'Annulé'");
        $stmt->execute([$context['status'], implode(', ', $manifest), count($manifest), $total, $restore['id'], $context['seller']]);
        if ($stmt->rowCount() !== 1) throw new DomainException('Cette demande ne peut plus être restaurée.');
        return (int) $restore['id'];
    }
    $stmt = $pdo->prepare('INSERT INTO ramassage (type, ramassage_id, vendeur_id, vendeur_name, vendeur_phone,
        statu, quantite, colis_list, vendeur_ville, vendeur_adresse, commentaire, creation_date_text,
        colis_number, vendeur_profile, livreur_id, livreur_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$type, $reference, $context['seller'], $context['name'], $context['phone'], $context['status'], $total,
        implode(', ', $manifest), $context['city'], $context['address'], $context['comment'], $context['date'], count($manifest),
        $context['photo'], $context['courier_id'], $context['courier_name']]);
    return (int) $pdo->lastInsertId();
}

function sellerPickupCreationHistory(PDO $pdo): PDOStatement
{
    return $pdo->prepare('INSERT INTO historique (code, statu, commentaire, vendeur_id, action_par, date_text)
        VALUES (?, ?, ?, ?, ?, ?)');
}

function sellerPickupCreateParcels(PDO $pdo, array $context, array $codes, string $reference, ?array $restore = null): void
{
    if (strlen(implode(', ', $codes)) > 65535) throw new DomainException('Sélectionnez moins de colis pour cette demande.');
    $slots = sellerPickupSlots($codes);
    $params = [$context['seller'], ...$codes];
    $lock = $pdo->prepare("SELECT id FROM expeditions WHERE vendeur_id = ? AND tracking_code IN ($slots) ORDER BY id FOR UPDATE");
    $lock->execute($params);
    $locked = $lock->fetchAll(PDO::FETCH_COLUMN);
    $stmt = $pdo->prepare('SELECT e.* FROM active_expeditions e WHERE ' . sellerPickupEligibleSql() . " AND e.tracking_code IN ($slots) ORDER BY e.id FOR UPDATE");
    $stmt->execute($params);
    $parcels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($locked) !== count($codes) || count($parcels) !== count($codes)) {
        throw new DomainException('Un ou plusieurs colis ne sont plus admissibles à ce ramassage.');
    }
    $id = sellerPickupWriteBon($pdo, $context, 'Colis', $reference, array_column($parcels, 'tracking_code'), count($codes), $restore);
    $update = $pdo->prepare('UPDATE expeditions SET bon_ramassage_id = ?, bon_ramassage_ref = ?, statut = ?,
        tarif = ?, frais_retour = ?, frais_refus = ?, delai_min_confirme = ?, delai_max_confirme = ?,
        tarif_confirme_at = COALESCE(tarif_confirme_at, NOW()) WHERE id = ? AND vendeur_id = ?');
    $history = sellerPickupCreationHistory($pdo);
    foreach ($parcels as $parcel) {
        $rate = null;
        $code = $parcel['tracking_code'];
        if (!$parcel['tarif_confirme_at']) {
            if (!$context['city_id']) throw new DomainException("La ville d’origine est indéterminée pour recalculer le tarif du colis $code.");
            $rate = valimexDeliveryRate($pdo, $context['seller'], (int) $parcel['ville_livraison_id'],
                true, (int) $parcel['zone_livraison_id'], $context['city_id']);
            if (!$rate) throw new DomainException("Le tarif est indisponible pour le colis $code.");
        }
        $note = $restore ? "Restauration du ramassage $reference · {$parcel['statut']} → {$context['status']}" : '';
        $pdo->prepare('SET @parcel_note = ?')->execute([$note ?: null]);
        $update->execute([$id, $reference, $context['status'], $rate['livraison'] ?? $parcel['tarif'],
            $rate['annulation'] ?? $parcel['frais_retour'], $rate['refus'] ?? $parcel['frais_refus'],
            $rate['delai_min'] ?? $parcel['delai_min_confirme'], $rate['delai_max'] ?? $parcel['delai_max_confirme'],
            $parcel['id'], $context['seller']]);
        $history->execute([$code, $context['status'], $note, $context['seller'], $context['actor'], $context['date']]);
    }
    $history->execute([$reference, $context['status'], $restore ? 'Restauration de la demande · Annulé → En Attente Ramassage.'
        : $context['comment'], $context['seller'], $context['actor'], $context['date']]);
}

function sellerPickupCreateStock(PDO $pdo, array $context, array $quantities, string $reference, ?array $restore = null): void
{
    $total = array_sum($quantities);
    if (!$quantities || count($quantities) > 500 || $total > 2147483647) {
        throw new DomainException('Sélectionnez entre 1 et 500 références de stock avec une quantité totale valide.');
    }
    $seller = $context['seller'];
    $slots = sellerPickupSlots($quantities);
    $params = [$seller, ...array_keys($quantities)];
    $stmt = $pdo->prepare("SELECT id FROM stock WHERE vendeur_id = ? AND id IN ($slots) ORDER BY id FOR UPDATE");
    $stmt->execute($params);
    $locked = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (count($locked) !== count($quantities)) throw new DomainException('Un produit sélectionné ne fait pas partie de votre stock.');
    $stmt = $pdo->prepare('SELECT s.* FROM stock s WHERE ' . sellerStockIncomingSql() . " AND s.id IN ($slots) ORDER BY s.id FOR UPDATE");
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($products) !== count($quantities)) throw new DomainException('Un produit sélectionné n’est plus disponible au ramassage.');

    $depot = $pdo->prepare("INSERT INTO stock (stock_id, stock_plus, parent_stock_id, product_id, vendeur_id, vendeur_name,
        vendeur_phone, title, quantites_disponibles, quantites_totale, quantites_demandees, derniere_quantite_ajoutee,
        commentaire, photo, statu, creation_date_text) VALUES (?, 'oui', ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, 'En Attente', ?)");
    $reserve = $pdo->prepare('UPDATE stock SET quantites_vendeur = quantites_vendeur - ?
        WHERE id = ? AND vendeur_id = ? AND quantites_vendeur >= ?');
    $attach = $pdo->prepare("UPDATE stock SET ramassage_id = ?, statu = 'En Attente Ramassage' WHERE id = ? AND vendeur_id = ?");
    $history = sellerPickupCreationHistory($pdo);
    $manifest = [];
    foreach ($products as $item) {
        $id = (int) $item['id'];
        $quantity = $quantities[$id];
        $line = $id;
        if ($item['product_id'] !== null) {
            $reserve->execute([$quantity, $id, $seller, $quantity]);
            if ($reserve->rowCount() !== 1) {
                throw new DomainException("La quantité encore chez le vendeur est insuffisante pour {$item['stock_id']}.");
            }
            $depot->execute(['VL-ST' . $seller . strtoupper(bin2hex(random_bytes(8))), $id, $item['product_id'], $seller,
                $context['name'], $context['phone'], $item['title'], $quantity, $quantity, $quantity, $context['comment'], $item['photo'], $context['date']]);
            $line = (int) $pdo->lastInsertId();
        } elseif ($quantity !== (int) $item['quantites_totale']) {
            throw new DomainException("Le dépôt historique {$item['stock_id']} doit être demandé en totalité.");
        }
        $attach->execute([$reference, $line, $seller]);
        $manifest[] = $line;
        $before = (int) ($item['product_id'] === null ? $item['quantites_totale'] : $item['quantites_vendeur']);
        stockMovement($pdo, $id, $seller, $restore ? 'restored' : 'requested', $quantity, 'seller', 'requested', $reference, [
            'before' => $before, 'after' => $before - $quantity, 'bucket' => 'seller',
            'old_status' => 'En Attente', 'new_status' => 'En Attente Ramassage',
        ]);
        $note = $restore ? "Restauration du ramassage $reference · En Attente → En Attente Ramassage"
            : "$quantity unité(s) réservée(s) pour $reference.";
        $history->execute([$item['stock_id'], 'En Attente Ramassage', $note, $seller, $context['actor'], $context['date']]);
    }
    sellerPickupWriteBon($pdo, $context, 'Stock', $reference, $manifest, (int) $total, $restore);
    $history->execute([$reference, $context['status'], $restore ? 'Restauration de la demande · Annulé → En Attente Ramassage.'
        : $context['comment'], $seller, $context['actor'], $context['date']]);
}
