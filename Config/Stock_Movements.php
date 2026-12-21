<?php

function stockQuantity(mixed $value, int $minimum = 1): int
{
    $number = is_int($value) || is_string($value)
        ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimum, 'max_range' => 2147483647]]) : false;
    if ($number === false) throw new DomainException('Indiquez une quantité entière valide.');
    return $number;
}

function stockMovement(PDO $pdo, ?int $stock, int $seller, string $action, int $quantity, ?string $from, ?string $to,
    ?string $ref = null, array $audit = []): void
{
    $pdo->prepare("INSERT INTO stock_movements (stock_id, vendeur_id, action, quantity, from_bucket, to_bucket, pickup_ref, actor_role, actor_id,
        product_id, quantity_before, quantity_after, quantity_bucket, status_before, status_after, details)
        VALUES (?, ?, ?, ?, ?, ?, ?, IF(@vendor_view_admin_id IS NULL, COALESCE(@parcel_role, 'system'), 'admin'),
            COALESCE(@vendor_view_admin_id, @parcel_actor_id), ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$stock, $seller, $action, $quantity, $from, $to, $ref, $audit['product'] ?? null, $audit['before'] ?? null,
            $audit['after'] ?? null, $audit['bucket'] ?? null, $audit['old_status'] ?? null, $audit['new_status'] ?? null, $audit['details'] ?? null]);
}

function stockMovementDate(): string
{
    $formatter = new IntlDateFormatter('fr_FR', IntlDateFormatter::FULL, IntlDateFormatter::SHORT);
    $formatter->setPattern('EEEE d MMMM y, à HH:mm');
    return ucfirst($formatter->format(new DateTime()));
}

function stockPickupLines(PDO $pdo, array $pickup): array
{
    $manifest = array_values(array_filter(array_map('trim', explode(',', $pickup['colis_list'])), 'ctype_digit'));
    $slots = $manifest ? implode(',', array_fill(0, count($manifest), '?')) : 'NULL';
    $stmt = $pdo->prepare("SELECT s.*, COALESCE(p.stock_id, s.stock_id) AS item_reference,
        COALESCE(s.quantites_demandees, s.quantites_totale) AS requested
        FROM stock s LEFT JOIN stock p ON p.id = s.parent_stock_id AND p.vendeur_id = s.vendeur_id AND s.product_id IS NOT NULL
        WHERE s.vendeur_id = ? AND (s.ramassage_id = ? OR s.id IN ($slots)) ORDER BY s.id");
    $stmt->execute([$pickup['vendeur_id'], $pickup['ramassage_id'], ...$manifest]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function stockReturnToSeller(PDO $pdo, array $deposit, int $quantity, string $reference, string $action): void
{
    if ($quantity === 0) return;
    $seller = (int) $deposit['vendeur_id'];
    $stock = (int) $deposit['id'];
    $before = 0;
    if ($deposit['product_id'] !== null) {
        $stock = (int) $deposit['parent_stock_id'];
        $balance = $pdo->prepare('SELECT quantites_vendeur FROM stock
            WHERE id = ? AND vendeur_id = ? AND product_id = ? AND parent_stock_id IS NULL FOR UPDATE');
        $balance->execute([$stock, $seller, $deposit['product_id']]);
        $before = $balance->fetchColumn();
        if ($before === false) throw new DomainException('Le stock d’origine de la variante est indisponible.');
        $stmt = $pdo->prepare('UPDATE stock SET quantites_vendeur = quantites_vendeur + ?
            WHERE id = ? AND vendeur_id = ? AND product_id = ? AND parent_stock_id IS NULL');
        $stmt->execute([$quantity, $stock, $seller, $deposit['product_id']]);
        if ($stmt->rowCount() !== 1) throw new DomainException('Le stock d’origine de la variante est indisponible.');
    }
    stockMovement($pdo, $stock, $seller, $action, $quantity, 'requested', 'seller', $reference, [
        'before' => (int) $before, 'after' => (int) $before + $quantity, 'bucket' => 'seller',
        'old_status' => $deposit['statu'], 'new_status' => $action === 'not_collected' ? null : 'En Attente',
    ]);
}

function stockChangePickup(PDO $pdo, array $pickup, string $status, ?array $quantities = null): void
{
    if (!in_array($status, ['Annulé', 'Ramassé'], true)) return;
    $stmt = $pdo->prepare("SELECT * FROM stock WHERE ramassage_id = ? AND vendeur_id = ?
        AND statu = 'En Attente Ramassage' ORDER BY id FOR UPDATE");
    $stmt->execute([$pickup['ramassage_id'], $pickup['vendeur_id']]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $manifest = array_values(array_filter(array_map('trim', explode(',', $pickup['colis_list'])), 'strlen'));
    if (!$items || array_diff($manifest, array_column($items, 'id')) || (count($manifest) !== count($items) && $manifest)) {
        throw new DomainException('Les lignes de stock rattachées au bon ont changé.');
    }
    if ($quantities !== null) {
        $catalogIds = array_column(array_filter($items, static fn (array $item): bool => $item['product_id'] !== null), 'id');
        if ($status !== 'Ramassé' || array_diff(array_keys($quantities), $catalogIds)) {
            throw new DomainException('Une quantité saisie ne correspond pas à une variante de ce bon.');
        }
    }
    $collected = 0;
    $update = $pdo->prepare('UPDATE stock SET statu = ?, ramassage_id = ?, quantites_totale = ? WHERE id = ?');
    foreach ($items as $item) {
        $reserved = (int) $item['quantites_totale'];
        if ($reserved < 1) throw new DomainException('Une quantité réservée dans le bon est invalide.');
        $actual = $status === 'Annulé' ? 0 : $reserved;
        if ($status === 'Ramassé' && $quantities !== null && $item['product_id'] !== null) {
            $actual = stockQuantity($quantities[$item['id']] ?? null, 0);
            if ($actual > $reserved) throw new DomainException('Une quantité ramassée dépasse la quantité réservée.');
        }
        $collected += $actual;
        stockReturnToSeller($pdo, $item, $reserved - $actual, $pickup['ramassage_id'], $status === 'Annulé' ? 'cancelled' : 'not_collected');
        if ($actual) {
            stockMovement($pdo, (int) ($item['product_id'] !== null ? $item['parent_stock_id'] : $item['id']),
                (int) $item['vendeur_id'], $actual < $reserved ? 'partially_collected' : 'collected',
                $actual, 'requested', 'transfer', $pickup['ramassage_id'], [
                    'before' => $reserved, 'after' => $actual, 'bucket' => 'pickup',
                    'old_status' => $item['statu'], 'new_status' => 'Ramassé',
                ]);
        }
        $update->execute([$actual ? 'Ramassé' : 'En Attente', $status === 'Annulé' ? null : $pickup['ramassage_id'],
            $status === 'Annulé' ? $reserved : $actual, $item['id']]);
    }
    if ($status === 'Ramassé' && $collected === 0) {
        throw new DomainException('Aucune unité ramassée. Reportez ou annulez la demande.');
    }
}
