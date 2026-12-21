<?php

require_once __DIR__ . '/Parcel_Pickup.php';
require_once __DIR__ . '/Parcel_Pickup_Bon.php';
require_once __DIR__ . '/Parcel_Pickup_Create.php';
require_once __DIR__ . '/../../Config/Parcel_Actions.php';

const SELLER_PICKUP_MANAGE_ROUTE = 'operations/Modifier/Ramassage';
const SELLER_PICKUP_MANAGE_TOKEN = 'seller-pickup-management';

function sellerPickupBonVersion(array $bon): string
{
    return hash('sha256', serialize(array_intersect_key($bon, array_flip([
        'last_uptade', 'statu', 'colis_list', 'vendeur_ville', 'vendeur_adresse', 'commentaire', 'seller_deleted_at',
    ]))));
}

function sellerPickupMayRestore(array $bon): bool
{
    $route = $bon['type'] === 'Stock' ? 'operations/Add/Ramassage_Stock' : 'operations/Add/Ramassage_Colis';
    return !empty($bon['seller_deleted_at']) && $bon['statu'] === 'Annulé' && empty($bon['livreur_id'])
        && valimexCanRoute('seller', $route, 'POST');
}

function sellerPickupRestore(PDO $pdo, int $seller, string $name, string $reference): void
{
    $pdo->beginTransaction();
    try {
        sellerPickupLockAccount($pdo, $seller);
        $bon = sellerPickupBon($pdo, $seller, $reference, true);
        if (!$bon || !sellerPickupMayRestore($bon) || !hash_equals(sellerPickupBonVersion($bon), valimexPostText('version'))) {
            throw new DomainException('Cette demande a changé ou ne peut plus être restaurée.');
        }
        $manifest = sellerPickupManifest($bon);
        if (!$manifest || count($manifest) !== count(array_unique($manifest))) {
            throw new DomainException('La liste des éléments de ce bon ne permet pas sa restauration.');
        }
        $savedCity = sellerPickupBonText($bon['vendeur_ville']);
        try {
            $city = sellerPickupCity($pdo, $savedCity);
        } catch (DomainException) {
            $city = ['name' => $savedCity, 'id' => 0];
        }
        $context = sellerPickupCreateContext($seller, $name, [], $city,
            sellerPickupBonText($bon['vendeur_adresse']), sellerPickupBonText($bon['commentaire']));
        if ($bon['type'] === 'Stock') {
            $items = array_column(sellerPickupBonItems($pdo, $bon), null, 'entry');
            $quantities = [];
            foreach ($manifest as $entry) {
                $item = $items[$entry] ?? null;
                if (!$item) throw new DomainException('Une référence de stock de ce bon est introuvable.');
                $id = (int) ($item['product_id'] !== null ? $item['parent_stock_id'] : $item['id']);
                if ($id < 1) throw new DomainException('Le stock d’origine d’une variante est introuvable.');
                $quantity = stockQuantity($item['quantites_demandees'] ?? $item['quantites_totale']);
                $quantities[$id] = ($quantities[$id] ?? 0) + $quantity;
            }
            sellerPickupCreateStock($pdo, $context, $quantities, $bon['ramassage_id'], $bon);
        } else {
            sellerPickupCreateParcels($pdo, $context, $manifest, $bon['ramassage_id'], $bon);
        }
        $pdo->commit();
    } finally {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $pdo->exec('SET @parcel_note = NULL');
    }
}

function sellerPickupEditOptions(PDO $pdo, array $bon): array
{
    if ($bon['type'] === 'Stock') {
        $stmt = $pdo->prepare("SELECT id AS entry, stock_id AS code, title FROM stock
            WHERE vendeur_id = ? AND product_id IS NULL AND statu = 'En Attente' AND NULLIF(ramassage_id, '') IS NULL ORDER BY id DESC");
    } else {
        $stmt = $pdo->prepare('SELECT e.tracking_code AS entry, e.tracking_code AS code, e.title
            FROM active_expeditions e WHERE ' . sellerPickupEligibleSql() . ' ORDER BY e.id DESC');
    }
    $stmt->execute([$bon['vendeur_id']]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function sellerPickupPostedEntries(string $key): array
{
    $values = $_POST[$key] ?? [];
    if (!is_array($values)) throw new DomainException('La sélection envoyée est invalide.');
    foreach ($values as $entry) {
        if (!is_string($entry) || $entry === '' || mb_strlen($entry) > 255 || str_contains($entry, ',')) {
            throw new DomainException('La sélection envoyée est invalide.');
        }
    }
    return array_values(array_unique($values));
}

function sellerPickupProvenPrior(PDO $pdo, array $bon, array $item): string
{
    $code = $item['code'];
    if ($item['raw_status'] !== 'En Attente Ramassage' || !empty($item['date_ramassage'])
        || !empty($item['is_archive']) || !empty($item['archive'])) {
        throw new DomainException("Le statut du colis ou du stock $code a changé depuis son ajout à la demande.");
    }
    if ($item['source'] === 'stock') {
        $stmt = $pdo->prepare('SELECT previous_status, stock_status, previous_ref, pickup_ref
            FROM seller_pickup_stock_events WHERE stock_id = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$item['id']]);
        $event = $stmt->fetch(PDO::FETCH_ASSOC);
        $prior = $event && $event['pickup_ref'] === $bon['ramassage_id']
            && $event['stock_status'] === $item['raw_status'] && $event['previous_status'] === 'En Attente'
            && ($event['previous_ref'] === null || $event['previous_ref'] === '') ? $event['previous_status'] : null;
    } else {
        if ($item['source'] === 'expeditions' && ($item['bon_ramassage_ref'] !== $bon['ramassage_id']
            || ($item['bon_ramassage_id'] !== null && (int) $item['bon_ramassage_id'] !== (int) $bon['id']))) {
            throw new DomainException("Le lien entre le colis $code et cette demande est incohérent.");
        }
        $stmt = $pdo->prepare('SELECT seller_pickup_prior_status(?, ?, ?, ?)');
        $stmt->execute([$item['source'], $item['id'], $bon['ramassage_id'], $bon['creation_date']]);
        $prior = $stmt->fetchColumn();
    }
    if (!$prior) {
        throw new DomainException("L’historique de $code ne permet pas de prouver son statut exact avant la demande ou montre une transition ultérieure.");
    }
    return $prior;
}

function sellerPickupWriteHistory(PDOStatement $history, string $code, int $seller, string $status, string $note, string $actor, string $date): void
{
    $history->execute([$code, $seller, $status, $note, $actor, $date]);
}

function sellerPickupManage(PDO $pdo, int $seller, string $actorName, string $reference, string $action): void
{
    $delete = $action === 'delete';
    $pdo->beginTransaction();
    try {
        $bon = sellerPickupBon($pdo, $seller, $reference, true);
        if (!$bon || !sellerPickupMayManage($bon)) {
            throw new DomainException('Seule une demande qui est encore en attente peut être modifiée ou supprimée.');
        }
        $version = valimexPostText('version');
        if (!hash_equals(sellerPickupBonVersion($bon), $version)) {
            throw new DomainException('La demande a changé depuis son ouverture. Vérifiez les informations actualisées et réessayez.');
        }
        $stock = $bon['type'] === 'Stock';
        $manifest = sellerPickupManifest($bon);
        $remove = $delete ? $manifest : sellerPickupPostedEntries('remove');
        $add = $delete ? [] : sellerPickupPostedEntries('add');
        if (array_diff($remove, $manifest) || array_intersect($add, $manifest)) {
            throw new DomainException('La composition de la demande a changé. Rechargez la liste des colis et réessayez.');
        }
        $newManifest = [...array_values(array_diff($manifest, $remove)), ...$add];
        $manifestText = implode(', ', $newManifest);
        if (!$manifest || (!$delete && (!$newManifest || strlen($manifestText) > 65535 || ($stock && count($newManifest) > 500)))) {
            throw new DomainException('Sélectionnez au moins un élément et vérifiez la taille de la demande.');
        }

        $linked = $candidates = [];
        foreach (sellerPickupBonItems($pdo, $bon, true, $add) as $item) {
            $key = mb_strtoupper((string) $item['entry']);
            if ($item['linked']) $linked[$key][] = $item;
            if ($item['source'] !== 'colis') $candidates[$key] = $item;
        }
        $prior = $current = [];
        if (count($linked) !== count($manifest)) {
            throw new DomainException('Les éléments rattachés au bon ne correspondent plus à sa liste enregistrée.');
        }
        foreach ($manifest as $entry) {
            $matches = $linked[mb_strtoupper($entry)] ?? [];
            if (count($matches) !== 1) throw new DomainException("Le rattachement de $entry n’est plus vérifiable.");
            $item = $matches[0];
            $prior[$entry] = sellerPickupProvenPrior($pdo, $bon, $item);
            $current[$entry] = $item;
        }

        $address = $bon['vendeur_adresse'];
        $city = $bon['vendeur_ville'];
        $comment = $bon['commentaire'];
        $cityId = 0;
        if (!$delete) {
            $addressInput = valimexPostText('Adresse');
            $commentInput = valimexPostText('Commentaire');
            $address = parcelText($addressInput);
            $comment = parcelText($commentInput);
            if ($addressInput === '' || mb_strlen($address) > 255 || mb_strlen($comment) > 255) {
                throw new DomainException('Renseignez une adresse et limitez l’adresse et le commentaire à 255 caractères.');
            }
            $cityChoice = valimexPostText('ville');
            if ($cityChoice !== '') {
                $cityId = valimexLocationId($cityChoice);
                $city = parcelText(valimexRequireDeliveryCity($pdo, $cityId)['name']);
            } elseif (!$stock && $add) {
                $matches = valimexCityIndex(valimexCityCatalog($pdo))[valimexCityKey(sellerPickupBonText($city))] ?? [];
                if (count($matches) !== 1) throw new DomainException('Sélectionnez une ville active pour ajouter des colis.');
                $cityId = (int) array_key_first($matches);
                valimexRequireDeliveryCity($pdo, $cityId);
            }
            if (!$add && !$remove && sellerPickupBonText($address) === sellerPickupBonText($bon['vendeur_adresse'])
                && sellerPickupBonText($city) === sellerPickupBonText($bon['vendeur_ville'])
                && sellerPickupBonText($comment) === sellerPickupBonText($bon['commentaire'])) {
                throw new DomainException('Aucune modification n’a été saisie.');
            }
        }

        $additions = [];
        if ($add) {
            $slots = sellerPickupSlots($add);
            if ($stock) {
                $query = $pdo->prepare("SELECT CAST(s.id AS CHAR) FROM stock s WHERE s.vendeur_id = ?
                    AND s.product_id IS NULL AND s.statu = 'En Attente' AND NULLIF(s.ramassage_id, '') IS NULL AND CAST(s.id AS CHAR) IN ($slots)
                    AND NOT EXISTS (SELECT 1 FROM ramassage r WHERE r.vendeur_id = s.vendeur_id AND r.type = 'Stock'
                        AND r.statu NOT IN ('Annulé', 'Ramassage Annulé')
                        AND FIND_IN_SET(s.id, REPLACE(r.colis_list, ' ', '')) > 0)");
            } else {
                $query = $pdo->prepare('SELECT e.tracking_code FROM active_expeditions e WHERE '
                    . sellerPickupEligibleSql() . " AND e.tracking_code IN ($slots)");
            }
            $query->execute([$seller, ...$add]);
            $eligible = $query->fetchAll(PDO::FETCH_COLUMN);
            foreach ($add as $entry) {
                $item = $candidates[mb_strtoupper($entry)] ?? null;
                if (!$item || !in_array($entry, $eligible, true)) {
                    throw new DomainException("L’élément $entry n’est plus admissible à ce ramassage.");
                }
                $rate = null;
                if (!$stock && !$item['tarif_confirme_at']) {
                    $rate = valimexDeliveryRate($pdo, $seller, (int) $item['ville_livraison_id'],
                        true, (int) $item['zone_livraison_id'], $cityId);
                    if (!$rate) throw new DomainException("Le tarif du colis $entry est indisponible.");
                }
                $additions[$entry] = [$item, $rate];
            }
        }

        $date = new IntlDateFormatter('fr_FR', IntlDateFormatter::FULL, IntlDateFormatter::SHORT);
        $date->setPattern('EEEE d MMMM y, à HH:mm');
        $dateText = ucfirst($date->format(new DateTime()));
        $actor = 'VALIMEX Vendeur #' . $seller . ' · ' . mb_substr($actorName, 0, 200);
        $history = $pdo->prepare('INSERT INTO historique (code, vendeur_id, statu, commentaire, action_par, date_text)
            VALUES (?, ?, ?, ?, ?, ?)');
        $pdo->prepare('SET @seller_pickup_undo_id = ?')->execute([$bon['id']]);
        foreach ($remove as $entry) {
            $item = $current[$entry];
            $note = ($delete ? 'Suppression' : 'Retrait') . " du ramassage {$bon['ramassage_id']} · {$item['raw_status']} → {$prior[$entry]}";
            $sql = match ($item['source']) {
                'expeditions' => 'UPDATE expeditions SET statut = ?, bon_ramassage_id = NULL, bon_ramassage_ref = NULL',
                'colis' => 'UPDATE colis SET statu = ?, ramassage_id = NULL',
                'stock' => 'UPDATE stock SET statu = ?, ramassage_id = NULL',
            };
            if ($stock) stockReturnToSeller($pdo, $item, (int) $item['quantites_totale'], $bon['ramassage_id'], $delete ? 'cancelled' : 'removed');
            parcelOperationNote($pdo, $note);
            $pdo->prepare($sql . ' WHERE id = ? AND vendeur_id = ?')->execute([$prior[$entry], $item['id'], $seller]);
            // These raw states are already carried by the append-only parcel log and are absent from the legacy enum.
            if (!in_array($prior[$entry], ['En Cours Livraison', 'Reimburse', 'Intéressé', 'Preparation Retour Pour Client'], true)) {
                sellerPickupWriteHistory($history, $item['code'], $seller, $prior[$entry], $note, $actor, $dateText);
            }
        }
        foreach ($additions as [$item, $rate]) {
            $note = "Ajout au ramassage {$bon['ramassage_id']} · {$item['raw_status']} → En Attente Ramassage";
            parcelOperationNote($pdo, $note);
            if ($stock) {
                $pdo->prepare("UPDATE stock SET statu = 'En Attente Ramassage', ramassage_id = ? WHERE id = ? AND vendeur_id = ?")
                    ->execute([$bon['ramassage_id'], $item['id'], $seller]);
                stockMovement($pdo, (int) $item['id'], $seller, 'requested', (int) $item['quantites_totale'],
                    'seller', 'requested', $bon['ramassage_id'], [
                        'before' => (int) $item['quantites_totale'], 'after' => 0, 'bucket' => 'seller',
                        'old_status' => $item['raw_status'], 'new_status' => 'En Attente Ramassage',
                    ]);
            } else {
                $pdo->prepare("UPDATE expeditions SET statut = 'En Attente Ramassage', bon_ramassage_id = ?, bon_ramassage_ref = ?,
                    tarif = ?, frais_retour = ?, frais_refus = ?, delai_min_confirme = ?, delai_max_confirme = ?,
                    tarif_confirme_at = COALESCE(tarif_confirme_at, NOW()) WHERE id = ? AND vendeur_id = ?")
                    ->execute([$bon['id'], $bon['ramassage_id'], $rate['livraison'] ?? $item['tarif'],
                        $rate['annulation'] ?? $item['frais_retour'], $rate['refus'] ?? $item['frais_refus'],
                        $rate['delai_min'] ?? $item['delai_min_confirme'], $rate['delai_max'] ?? $item['delai_max_confirme'],
                        $item['id'], $seller]);
            }
            sellerPickupWriteHistory($history, $item['code'], $seller, 'En Attente Ramassage', $note, $actor, $dateText);
        }
        if ($delete) {
            $pdo->prepare("UPDATE ramassage SET statu = 'Annulé', seller_deleted_at = CURRENT_TIMESTAMP(6)
                WHERE id = ? AND vendeur_id = ?")->execute([$bon['id'], $seller]);
            $note = 'Suppression de la demande · En Attente Ramassage → Annulé · ' . count($remove) . ' élément(s) restauré(s).';
            sellerPickupWriteHistory($history, $bon['ramassage_id'], $seller, 'Annulé', $note, $actor, $dateText);
        } else {
            $quantity = count($newManifest);
            if ($stock) {
                $quantity = 0;
                foreach ($newManifest as $entry) {
                    $quantity += (int) ($current[$entry] ?? $additions[$entry][0])['quantites_totale'];
                }
            }
            $pdo->prepare('UPDATE ramassage SET vendeur_ville = ?, vendeur_adresse = ?, commentaire = ?,
                colis_list = ?, colis_number = ?, quantite = ? WHERE id = ? AND vendeur_id = ?')
                ->execute([$city, $address, $comment, $manifestText, count($newManifest), $quantity, $bon['id'], $seller]);
            $changes = [];
            foreach (['ville' => [$city, $bon['vendeur_ville']], 'adresse' => [$address, $bon['vendeur_adresse']],
                'commentaire' => [$comment, $bon['commentaire']]] as $label => [$new, $old]) {
                if (sellerPickupBonText($new) !== sellerPickupBonText($old)) $changes[] = $label;
            }
            foreach (['Ajouts' => $additions, 'Retraits' => array_intersect_key($current, array_flip($remove))] as $label => $items) {
                if ($items) $changes[] = $label . ' (' . count($items) . ')';
            }
            $note = 'Modification de la demande · ' . implode(' · ', $changes) . '.';
            sellerPickupWriteHistory($history, $bon['ramassage_id'], $seller, 'En Attente Ramassage', $note, $actor, $dateText);
        }
        $pdo->commit();
    } finally {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $pdo->exec('SET @seller_pickup_undo_id = NULL, @parcel_note = NULL');
    }
}
