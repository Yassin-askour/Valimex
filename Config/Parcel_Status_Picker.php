<?php

require_once __DIR__ . '/Parcel_Actions.php';
require_once __DIR__ . '/Admin_Parcel_Status.php';

function parcelPickerLoad(PDO $pdo, int $id, string $role, bool $lock = false): ?array
{
    $stmt = $pdo->prepare('SELECT e.*,
        (SELECT COALESCE(MAX(p.id), 0) FROM parcel_events p
            WHERE p.parcel_source = \'expeditions\' AND p.parcel_id = e.id) AS status_version
        FROM expeditions e WHERE e.id = ?' . ($role === 'courier' ? ' AND e.is_archive = 0 AND e.livreur_id = ?' : '')
        . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute($role === 'courier' ? [$id, (int) $_SESSION['user_id']] : [$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function parcelPickerAliases(PDO $pdo): array
{
    static $aliases;
    if ($aliases !== null) return $aliases;
    $type = $pdo->query("SHOW COLUMNS FROM expeditions LIKE 'statut'")->fetch(PDO::FETCH_ASSOC)['Type'];
    preg_match_all("/'([^']*)'/u", $type, $values);
    $aliases = array_fill_keys($values[1], true);
    return $aliases;
}

function parcelPickerWriteValue(PDO $pdo, string $code, string $reason = ''): string
{
    $catalog = parcelCatalog();
    $values = parcelPickerAliases($pdo);
    $label = $catalog['statuses'][$code]['label'] ?? '';
    if ($reason !== '') {
        $alias = $catalog['aliases'][parcelStatusKey($reason)] ?? null;
        if ($alias && $alias['status_code'] === $code && isset($values[$alias['legacy_status']])) {
            return $alias['legacy_status'];
        }
        throw new DomainException('Choisissez un motif applicable.');
    }
    if (isset($values[$label]) && parcelStatusCode($label) === $code) return $label;
    foreach (array_keys($values) as $value) {
        if (parcelStatusCode($value) === $code) return $value;
    }
    throw new DomainException('Ce statut ne peut pas être enregistré sur ce colis.');
}

function parcelPickerIncidentReasons(PDO $pdo): array
{
    $values = parcelPickerAliases($pdo);
    $reasons = [];
    foreach (parcelCatalog()['aliases'] as $alias) {
        if ($alias['status_code'] === 'delivery_issue' && isset($values[$alias['legacy_status']])
            && $alias['legacy_status'] !== 'Relancer Vers Un Nouveau Client') {
            $reasons[] = ['value' => $alias['legacy_status'], 'label' => $alias['event_label']];
        }
    }
    return $reasons;
}

function parcelPickerPickup(PDO $pdo, array $parcel): ?array
{
    if (!$parcel['bon_ramassage_id'] && !$parcel['bon_ramassage_ref']) return null;
    $stmt = $pdo->prepare("SELECT ramassage_id, statu, livreur_id FROM ramassage
        WHERE vendeur_id = ? AND type = 'Colis' AND (id = ? OR ramassage_id = ?) LIMIT 1");
    $stmt->execute([$parcel['vendeur_id'], $parcel['bon_ramassage_id'], $parcel['bon_ramassage_ref']]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function parcelPickerSeller(PDO $pdo, array $parcel): ?array
{
    $stmt = $pdo->prepare('SELECT id, nom_store, telephone, image_profil, ville_ramassage, adresse_complete FROM vendeurs WHERE id = ?');
    $stmt->execute([$parcel['vendeur_id']]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function parcelPickerWorkflow(PDO $pdo, array $parcel, string $role, string $code): array
{
    $admin = $role === 'admin';
    $base = $admin ? Admin_URL_ : Livreur_URL_;
    $from = $parcel['status_code'];
    $pickup = in_array($code, ['created', 'pickup_requested', 'pickup_assigned', 'picked_up'], true)
        ? parcelPickerPickup($pdo, $parcel) : null;
    $activePickup = $pickup && in_array($pickup['statu'], ['En Attente Ramassage','Ramassage En Cour','Reporté','Ramassage Reporté'], true)
        && ($admin || (int) $pickup['livreur_id'] === (int) $_SESSION['user_id']);
    $linkedPickup = $activePickup ? ($admin ? 'Liste_Bon_Ramassage?reference=' . rawurlencode($pickup['ramassage_id']) : 'Ramassage_Colis') : null;

    if ($admin && in_array($code, ['pickup_requested','pickup_assigned','picked_up'], true) && $from === 'created' && !$activePickup) {
        if ((!$pickup || in_array($pickup['statu'], ['Annulé','Ramassage Annulé'], true)) && parcelPickerSeller($pdo, $parcel)) {
            if ($code === 'pickup_requested') return ['mode' => 'save', 'fields' => ['pickup']];
            if ($pdo->query("SELECT 1 FROM livreurs WHERE statut = 'Active' LIMIT 1")->fetchColumn()) {
                return $code === 'picked_up' ? ['mode' => 'save', 'fields' => ['pickup', 'courier'],
                    'help' => 'Confirmez la collecte physique. Le bon sera créé et enregistré comme ramassé.']
                    : ['mode' => 'save', 'fields' => ['pickup', 'courier']];
            }
            return ['mode' => 'blocked', 'help' => 'Un livreur actif est nécessaire pour affecter le ramassage.'];
        }
    }
    if ($code === 'delivery_issue' || $code === 'postponed' || $code === 'delivered' || $code === 'refused' || $code === 'cancelled') {
        if ($code === 'delivery_issue' && $from === 'return_received' && $parcel['bon_retour_id']) {
            return ['mode' => 'blocked', 'help' => 'Ce colis est lié à un bon de retour vendeur.'];
        }
        $fields = match ($code) {
            'delivery_issue' => ['reason', 'proof'],
            'postponed' => ['date'],
            'delivered', 'refused' => ['proof'],
            default => [],
        };
        $action = ['mode' => 'save', 'fields' => $fields];
        if (!$admin && $code !== 'delivered') {
            $action['fields'] = array_values(array_unique([...$fields, 'proof']));
            $action['proofRequired'] = true;
        }
        if (!$admin && $code === 'delivered' && $parcel['statut_paiement'] === 'Non Payé') {
            $action['help'] = 'La confirmation de livraison déclenche la mise en facturation habituelle.';
        }
        return $action;
    }
    if ($code === 'return_requested' && $admin) return ['mode' => 'save', 'fields' => []];
    if ($code === 'out_for_delivery' && in_array($from, ['delivery_issue','postponed'], true)) {
        return $parcel['livreur_id'] ? ($admin ? ['mode' => 'save', 'fields' => []]
            : ['mode' => 'save', 'fields' => ['proof'], 'proofRequired' => true])
            : ['mode' => 'blocked', 'help' => 'Affectez d’abord un livreur au colis.'];
    }

    if (in_array($code, ['pickup_requested','pickup_assigned','picked_up'], true)
        || ($code === 'created' && $activePickup)) {
        if ($linkedPickup) {
            return ['mode' => 'workflow', 'url' => $base . $linkedPickup, 'action' => 'Ouvrir le ramassage',
                'help' => 'Gérez le bon de ramassage associé au colis.'];
        }
        return ['mode' => 'blocked', 'help' => 'Un bon de ramassage actif est nécessaire pour cette étape.'];
    }
    if (in_array($code, ['draft','import_edit','created'], true) && in_array($from, ['draft','import_edit'], true)) {
        if ($admin && $parcel['multi_colis_id'] && $code === 'created') {
            return ['mode' => 'workflow', 'url' => $base . 'Modifier_Multi_Colis?id=' . rawurlencode($parcel['multi_colis_id']),
                'action' => 'Ouvrir le lot', 'help' => 'Complétez puis validez le lot de colis.'];
        }
        if ($admin && !$parcel['multi_colis_id'] && in_array($code, ['draft','import_edit'], true)) {
            return ['mode' => 'save', 'fields' => []];
        }
        if ($admin && $code === 'created' && !$parcel['multi_colis_id'] && $parcel['prix'] > 0
            && $parcel['quantites'] > 0 && $parcel['ville_livraison_id'] && trim((string) $parcel['title']) !== ''
            && trim((string) $parcel['client_name']) !== '' && trim((string) $parcel['client_adresse']) !== ''
            && preg_match('/^[0-9+ ()-]{8,20}$/D', (string) $parcel['client_phone'])) {
            return ['mode' => 'save', 'fields' => []];
        }
        return ['mode' => 'blocked', 'help' => 'Cette étape dépend de la validation de la fiche ou du lot d’import.'];
    }
    if ($code === 'at_hub') {
        if (in_array($from, ['out_for_delivery','delivery_issue','postponed'], true)) {
            if ($admin && $from === 'out_for_delivery' && $parcel['bon_distribution_ref']) {
                $manifest = $pdo->prepare("SELECT 1 FROM bon_distribution WHERE id = ? AND reference = ? AND statu IN ('Brouillon','Enregistrer')");
                $manifest->execute([$parcel['bon_distribution_id'], $parcel['bon_distribution_ref']]);
                if ($manifest->fetchColumn()) {
                    return ['mode' => 'workflow', 'url' => $base . 'Bon_Distribution?id=' . rawurlencode($parcel['bon_distribution_ref']),
                        'action' => 'Ouvrir la distribution', 'help' => 'Retirez le colis du bon ouvert pour le remettre en dépôt.'];
                }
            }
            return ['mode' => 'blocked', 'help' => 'La remise en dépôt exige une réception physique dans le circuit prévu.'];
        }
        if (!in_array($from, ['created','pickup_requested','pickup_assigned','picked_up'], true)
            || (!$admin && $from === 'pickup_assigned')) {
            return ['mode' => 'blocked', 'help' => 'Cette étape n’est pas prise en charge par le bon de réception.'];
        }
        if ($parcel['bon_reception_ref']) {
            $receipt = $pdo->prepare("SELECT 1 FROM bons_reception b WHERE b.reference = ? AND b.statut = 'Nouveau'
                AND (? = 'admin' OR b.hub_id = (SELECT hub_id FROM livreurs WHERE id = ?))");
            $receipt->execute([$parcel['bon_reception_ref'], $role, (int) $_SESSION['user_id']]);
            if (!$receipt->fetchColumn()) return ['mode' => 'blocked', 'help' => 'Le bon de réception associé n’est plus disponible.'];
        } elseif ($admin && !$pdo->query("SELECT 1 FROM hubs WHERE statut IN ('Active','Activer') LIMIT 1")->fetchColumn()) {
            return ['mode' => 'blocked', 'help' => 'Activez un dépôt pour ouvrir un bon de réception.'];
        } elseif (!$admin) {
            $depot = $pdo->prepare("SELECT 1 FROM livreurs l JOIN hubs h ON h.id = l.hub_id WHERE l.id = ? AND h.statut IN ('Active','Activer')");
            $depot->execute([(int) $_SESSION['user_id']]);
            if (!$depot->fetchColumn()) return ['mode' => 'blocked', 'help' => 'Un dépôt de réception actif est nécessaire.'];
        }
        return ['mode' => 'workflow', 'url' => $base . ($parcel['bon_reception_ref']
            ? 'Reception?reference=' . rawurlencode($parcel['bon_reception_ref']) : 'Ajouter_Bon_Reception'),
            'action' => 'Ouvrir la réception', 'help' => 'Scannez le colis et confirmez le bon de réception.'];
    }
    if ($code === 'out_for_delivery' && $from === 'at_hub') {
        $eligible = $pdo->prepare('SELECT 1 FROM expeditions e JOIN hubs h ON h.id = e.hub_id
            WHERE e.id = ? AND h.statut IN (\'Active\', \'Activer\') AND ' . adminDispatchReadySql());
        $eligible->execute([$parcel['id']]);
        return $eligible->fetchColumn() ? ['mode' => 'workflow', 'url' => $base . ($parcel['bon_distribution_ref']
            ? 'Bon_Distribution?id=' . rawurlencode($parcel['bon_distribution_ref']) : 'Liste_Bon_Distribution'),
            'action' => 'Ouvrir la distribution', 'help' => 'Affectez le colis à un bon de distribution au dépôt de destination.']
            : ['mode' => 'blocked', 'help' => 'Ce colis doit être rattaché à un dépôt de destination.'];
    }
    if ($code === 'return_received' && in_array($from, ['cancelled','refused'], true)
        && ($parcel['bon_retour_livreur_ref'] || ((int) $parcel['livreur_id'] > 0 && $admin))) {
        return ['mode' => 'workflow', 'url' => $base . ($admin && $parcel['bon_retour_livreur_ref']
            ? 'Bon_Retour_Livreur?id=' . rawurlencode($parcel['bon_retour_livreur_ref']) : ($admin ? 'Ajouter_Bon_Retour' : 'Liste_Bon_Retour_Pour_Livreur')),
            'action' => 'Ouvrir le retour livreur', 'help' => 'Confirmez la remise du colis au dépôt sur le bon de retour.'];
    }
    if ($admin && in_array($code, ['return_prepared','returned'], true)
        && ($from === 'return_received' || $parcel['bon_retour_ref'])) {
        return ['mode' => 'workflow', 'url' => $base . ($parcel['bon_retour_ref']
            ? 'Bon_Retour_Vendeur?id=' . rawurlencode($parcel['bon_retour_ref']) : 'Liste_Bon_Retour_Pour_Vendeur'),
            'action' => 'Ouvrir le retour vendeur', 'help' => 'Préparez le bon de retour et confirmez la remise au vendeur.'];
    }
    return ['mode' => 'blocked', 'help' => 'Le circuit de ce colis ne propose pas cette opération ici.'];
}

function parcelPickerOptions(PDO $pdo, array $parcel, string $role): array
{
    $stmt = $pdo->prepare('SELECT to_code FROM parcel_transitions WHERE actor_role = ? AND from_code = ?');
    $stmt->execute([$role, $parcel['status_code']]);
    $targets = array_fill_keys($stmt->fetchAll(PDO::FETCH_COLUMN), true);
    $options = [];
    foreach (parcelCatalog()['statuses'] as $code => $state) {
        if (!isset($targets[$code]) || ($code === $parcel['status_code'] && !in_array($code, ['delivery_issue','postponed'], true))) continue;
        $option = parcelPickerWorkflow($pdo, $parcel, $role, $code);
        $options[$code] = parcelStatusView($code) + $option;
    }
    return $options;
}

function parcelPickerRequestPickup(PDO $pdo, array $parcel, string $city, string $address, string $note, string $alias,
    string $code, int $courierId): void
{
    $seller = parcelPickerSeller($pdo, $parcel);
    if (!$seller || $city === '' || $address === '' || mb_strlen($city) > 150 || mb_strlen($address) > 500) {
        throw new DomainException('Indiquez la ville et l’adresse du ramassage.');
    }
    $matches = valimexCityIndex(valimexCityCatalog($pdo))[valimexCityKey($city)] ?? [];
    if (count($matches) !== 1) throw new DomainException('Choisissez une ville de ramassage reconnue et sans ambiguïté.');
    $city = valimexRequireDeliveryCity($pdo, (int) array_key_first($matches))['name'];
    $courierName = null;
    $assigned = $code !== 'pickup_requested';
    if ($assigned) {
        $stmt = $pdo->prepare("SELECT nom_complet FROM livreurs WHERE id = ? AND statut = 'Active' FOR UPDATE");
        $stmt->execute([$courierId]);
        $courierName = $stmt->fetchColumn();
        if (!$courierName) throw new DomainException('Sélectionnez un livreur actif.');
    }
    $ref = 'VL-RM' . $seller['id'] . strtoupper(bin2hex(random_bytes(4)));
    $pdo->prepare("INSERT INTO ramassage (ramassage_id, vendeur_id, vendeur_name, vendeur_phone, vendeur_ville,
        vendeur_adresse, vendeur_profile, commentaire, statu, type, quantite, colis_number, colis_list, creation_date_text, livreur_id, livreur_name)
        VALUES (?,?,?,?,?,?,?,?,?,'Colis',1,1,?,?,?,?)")->execute([$ref, $seller['id'], $seller['nom_store'],
            $seller['telephone'], $city, $address, $seller['image_profil'], $note, $alias, $parcel['tracking_code'], date('d/m/Y H:i'),
            $assigned ? $courierId : null, $courierName]);
    $pdo->prepare('UPDATE expeditions SET bon_ramassage_id = ?, bon_ramassage_ref = ?, statut = ?,
        date_ramassage = IF(?, NOW(), date_ramassage) WHERE id = ?')
        ->execute([$pdo->lastInsertId(), $ref, $alias, (int) ($code === 'picked_up'), $parcel['id']]);
}

function parcelPickerApply(PDO $pdo, string $role, int $id, int $version, string $code, string $reason, ?string $date,
    string $note, string $city, string $address, int $courierId): array
{
    $proof = null;
    try {
        $pdo->beginTransaction();
        $parcel = parcelPickerLoad($pdo, $id, $role, true);
        if (!$parcel) throw new DomainException('Ce colis est indisponible.');
        $options = parcelPickerOptions($pdo, $parcel, $role);
        if (!isset(parcelCatalog()['statuses'][$code]) || ($code === 'delivery_issue'
            && !in_array($reason, array_column(parcelPickerIncidentReasons($pdo), 'value'), true))) {
            throw new DomainException('Choisissez un statut et renseignez le motif de l’incident si nécessaire.');
        }
        $specificEvent = match ($code) {
            'delivery_issue' => $reason,
            'pickup_assigned' => 'Ramassage En Cour',
            default => '',
        };
        $alias = parcelPickerWriteValue($pdo, $code, $specificEvent);
        $sameState = $parcel['status_code'] === $code && $parcel['statut'] === $alias;
        $sameDate = $code !== 'postponed' || ($date !== null && substr((string) $parcel['date_livraison'], 0, 10) === $date);
        $option = $options[$code] ?? null;
        $currentVersion = (int) $parcel['status_version'];
        $identical = $sameState && $sameDate && ($option['mode'] ?? null) === 'save' && $currentVersion === $version;
        if ($sameState && $sameDate && $currentVersion > $version) {
            $event = $pdo->prepare("SELECT 1 FROM parcel_events WHERE id = ? AND parcel_source = 'expeditions'
                AND parcel_id = ? AND status_code = ? AND actor_role = ? AND actor_id = ? AND kind IN ('status','rescheduled')");
            $event->execute([$currentVersion, $id, $code, $role, (int) $_SESSION['user_id']]);
            $identical = (bool) $event->fetchColumn();
        }
        if ($identical) {
            $pdo->commit();
            return parcelStatusView($parcel['status_code'], $parcel['statut']);
        }
        if ($currentVersion !== $version) {
            throw new DomainException('Le colis a été modifié. Rouvrez la fenêtre avant de réessayer.');
        }
        if (($option['mode'] ?? null) !== 'save') {
            throw new DomainException('Cette transition exige une opération dédiée ou est indisponible pour ce colis.');
        }
        if (in_array('date', $option['fields'], true) && !$date) throw new DomainException('Choisissez la nouvelle date de livraison.');
        if (!in_array('proof', $option['fields'], true) && ($_FILES['_file1']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            throw new DomainException('Cette étape n’accepte pas de pièce jointe.');
        }
        if (in_array('proof', $option['fields'], true)) $proof = parcelProof();
        if (!empty($option['proofRequired']) && $proof === null) throw new DomainException('Joignez une preuve pour ce statut.');
        parcelOperationNote($pdo, $note);
        if (in_array('pickup', $option['fields'], true)) {
            parcelPickerRequestPickup($pdo, $parcel, $city, $address, $note, $alias, $code, $courierId);
        } else {
            $deliveryDate = match ($code) {
                'delivered' => date('Y-m-d H:i:s'),
                'postponed' => $date,
                default => null,
            };
            $pdo->prepare("UPDATE expeditions SET statut = ?, date_livraison = COALESCE(?, date_livraison),
                statut_paiement = IF(? AND statut_paiement = 'Non Payé', 'En Cours de Facturation', statut_paiement),
                is_encours = IF(?, 0, is_encours), is_new = IF(?, 0, is_new) WHERE id = ?")
                ->execute([$alias, $deliveryDate, (int) ($role === 'courier' && $code === 'delivered'),
                    (int) ($role === 'courier'), (int) ($role === 'courier'), $id]);
        }
        if ($proof !== null) {
            $pdo->prepare('INSERT INTO historique (code, vendeur_id, livreur_id, fille, statu, commentaire, action_par, date_text)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute([$parcel['tracking_code'], $parcel['vendeur_id'], $parcel['livreur_id'],
                    $proof, $alias, $note, 'VALIMEX ' . $role, date('d/m/Y H:i')]);
        }
        $pdo->commit();
        return parcelStatusView($code, $alias);
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($proof !== null) unlink(Cdn_Path_ . 'Storage/historique/' . $proof);
        throw $error;
    }
}

