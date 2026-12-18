<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require __DIR__ . '/../../includes/Parcel_Entry_Language.php';
require __DIR__ . '/../../includes/Parcel_Series.php';

$formUrl = Vendeur_URL_ . 'Nouvelle_Colis' . (parcelEntryArabic() ? '?lang=ar' : '');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $formUrl);
    exit;
}

$asJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
$text = static fn (string $name, string $default = ''): string =>
    is_string($_POST[$name] ?? null) ? trim($_POST[$name]) : $default;

$mode = $text('product_mode', 'manual');
$old = [
    'product_mode' => $mode,
    'client_name' => $text('client_name'),
    'client_phone' => $text('client_phone'),
    'client_ville' => $text('client_ville'),
    'client_quartier' => $text('client_quartier'),
    'client_adresse' => $text('client_adresse'),
    'title' => $mode === 'manual' ? $text('title') : '',
    'quantites' => $mode === 'manual' ? $text('quantites', '1') : '1',
    'prix' => $text('prix'),
    'commentaire' => $text('commentaire'),
    'ouvrir' => $text('ouvrir') === 'oui',
    'echange' => $text('echange') === 'oui',
    'fragile' => $text('fragile') === 'oui',
    'essayage' => $text('essayage') === 'oui',
];
$key = $text('parcel_request');
$validIntent = preg_match('/^[a-f0-9]{32}$/D', $key)
    && hash_equals(sellerParcelIntent($key, $user_id), $text('parcel_signature'));
$quantities = [];
$photoPath = null;
$errors = [];

$json = static function (array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE));
};
$fail = static function (array $errors, array $extra = []) use ($asJson, $json, $formUrl, &$old, &$quantities, $key, $validIntent): never {
    $errors = array_map('parcelEntryText', $errors);
    if ($asJson) {
        $json(['errors' => $errors] + $extra, 422);
    }
    $_SESSION['parcel_form'] = [
        'old' => array_map(static fn ($value) => is_string($value) ? mb_substr($value, 0, 5000) : $value, $old),
        'items' => $quantities, 'key' => $validIntent ? $key : null, 'errors' => $errors,
    ];
    header('Location: ' . $formUrl, true, 303);
    exit;
};

$action = $text('parcel_action', 'create');
$continue = $text('save') === 'continue';
$success = static function (string $code) use ($pdo, $asJson, $json, $continue, $user_id, $formUrl): never {
    $location = Vendeur_URL_ . 'Detail_Commande?id=' . rawurlencode($code);
    if (!$asJson || !$continue) {
        $_SESSION['success'] = parcelEntryText("L'expédition a été ajoutée avec succès.");
        if ($asJson) $json(['location' => $location]);
        header('Location: ' . ($continue ? $formUrl : $location), true, 303);
        exit;
    }

    // Read only after COMMIT. A failed response can always be rebuilt with the same request key.
    $details = $pdo->prepare("SELECT e.client_ville, i.stock_item_id,
        CASE WHEN st.statu = 'Valide' THEN st.quantites_disponibles ELSE 0 END AS available
        FROM expeditions e LEFT JOIN expedition_stock_items i ON i.expedition_id = e.id
        LEFT JOIN stock st ON st.id = i.stock_item_id AND st.vendeur_id = e.vendeur_id
        WHERE e.vendeur_id = ? AND e.tracking_code = ?");
    $details->execute([$user_id, $code]);
    $rows = $details->fetchAll(PDO::FETCH_ASSOC);
    $remaining = [];
    foreach ($rows as $row) {
        if ($row['stock_item_id'] !== null) $remaining[$row['stock_item_id']] = (int) $row['available'];
    }
    $next = bin2hex(random_bytes(16));
    $json([
        'code' => $code, 'city' => $rows[0]['client_ville'] ?? '',
        'location' => valimexCanRoute('seller', 'Detail_Commande') ? $location : null,
        'remaining' => $remaining, 'next' => $next, 'signature' => sellerParcelIntent($next, $user_id),
        'series' => sellerSeriesPanel(sellerSeriesRead($pdo, $user_id)),
    ]);
};

if (!$validIntent || !isset($_SESSION['parcel_csrf']) || !hash_equals($_SESSION['parcel_csrf'], $text('parcel_csrf'))) {
    $fail(['form' => 'La session du formulaire a expiré. Rechargez la page puis réessayez.']);
}

if ($asJson && $action === 'finish') {
    try {
        $pdo->beginTransaction();
        sellerSeriesLock($pdo, $user_id);
        $series = sellerSeriesRead($pdo, $user_id);
        if (!$series['items']) {
            $pdo->rollBack();
            $json(['series' => sellerSeriesPanel($series)]);
        }
        if (!hash_equals($series['version'], $text('version'))) {
            $pdo->rollBack();
            $fail(['form' => 'La série a changé. Vérifiez son contenu avant de la réinitialiser.'],
                ['series' => sellerSeriesPanel($series)]);
        }
        $pdo->prepare('DELETE FROM seller_parcel_series_items WHERE seller_id = ?')->execute([$user_id]);
        $pdo->prepare('UPDATE seller_parcel_series SET generation = generation + 1 WHERE seller_id = ?')->execute([$user_id]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('VALIMEX seller series close failed (' . $error->getCode() . ').');
        $fail(['form' => 'Impossible de réinitialiser la série. Réessayez.']);
    }
    $json(['series' => sellerSeriesPanel(sellerSeriesRead($pdo, $user_id))]);
}

if ($action !== 'create' && !($asJson && $action === 'check')) {
    $fail(['form' => 'Action inconnue.']);
}
$existing = $pdo->prepare('SELECT tracking_code FROM expeditions WHERE vendeur_id = ? AND seller_request_key = ?');
$existing->execute([$user_id, $key]);
if ($code = $existing->fetchColumn()) $success($code);
if ($action === 'check') $json(['found' => false]);

foreach ([
    'client_name' => [150, 'Saisissez le nom du destinataire.'],
    'client_phone' => [50, 'Saisissez le numéro de téléphone.'],
    'client_adresse' => [1000, 'Saisissez l’adresse de livraison.'],
    'client_quartier' => [150, ''],
    'commentaire' => [5000, ''],
] as $field => [$max, $requiredMessage]) {
    if ($old[$field] === '' && $requiredMessage !== '') {
        $errors[$field] = $requiredMessage;
    } elseif (mb_strlen($old[$field]) > $max) {
        $errors[$field] = "Utilisez au maximum $max caractères.";
    }
}
$cityParts = explode('|', $old['client_ville']);
$cityId = filter_var(end($cityParts), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$cityId) {
    $errors['client_ville'] = 'Sélectionnez une ville desservie.';
}
if ((!$old['ouvrir'] || !$old['essayage']) && $old['commentaire'] === '') {
    $errors['commentaire'] = 'Ajoutez un commentaire si l’ouverture ou l’essayage est désactivé.';
}
$amount = str_replace(',', '.', $old['prix']);
if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $amount)) {
    $errors['prix'] = 'Saisissez un montant en DH avec deux décimales au maximum.';
}

$title = $old['title'] ?: 'Produit';
$quantity = 1;
$photo = 'product.png';
$upload = null;
$draft = isset($_POST['draft']);
if ($mode === 'manual') {
    if (mb_strlen($title) > 255) {
        $errors['title'] = 'Utilisez au maximum 255 caractères.';
    }
    $quantity = filter_var($old['quantites'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    if (!$quantity) {
        $errors['quantites'] = 'Saisissez une quantité entière supérieure à zéro.';
    }
    $file = $_FILES['_file1'] ?? null;
    if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $formats = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif'];
        if ($file['error'] === UPLOAD_ERR_OK && $file['size'] <= 1024 * 1024 && isset($formats[$extension])
            && (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) === $formats[$extension]
            && @getimagesize($file['tmp_name']) !== false) {
            $photo = bin2hex(random_bytes(16)) . '.' . $extension;
            $upload = $file['tmp_name'];
        } else {
            $errors['_file1'] = 'Choisissez une photo JPG, PNG ou GIF de 1 Mo maximum.';
        }
    }
} elseif ($mode === 'stock' && !$draft) {
    $items = $_POST['stock_qty'] ?? [];
    if (!is_array($items) || !$items || count($items) > 50) {
        $errors['stock_qty'] = 'Ajoutez de 1 à 50 produits du stock.';
    } else {
        foreach ($items as $id => $requested) {
            $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $qty = filter_var($requested, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
            if (!$id || !$qty) {
                $errors['stock_qty'] = 'Chaque produit doit avoir une quantité entière supérieure à zéro.';
            }
            if ($id) {
                $quantities[$id] = $qty ?: 1;
            }
        }
    }
} else {
    $errors['form'] = 'Sélectionnez un mode de saisie valide.';
}

if ($errors) {
    $fail($errors);
}

try {
    $pdo->beginTransaction();
    $generation = sellerSeriesLock($pdo, $user_id);
    // Serialize even simultaneous requests from different sessions of this seller.
    $existing->execute([$user_id, $key]);
    if ($code = $existing->fetchColumn()) {
        $pdo->rollBack();
        $success($code);
    }
    if (!$draft && (string) $generation !== $text('parcel_series')) {
        $pdo->rollBack();
        $fail(['form' => 'La série précédente est terminée. Vérifiez les champs et confirmez dans la nouvelle série.'],
            ['series' => sellerSeriesPanel(sellerSeriesRead($pdo, $user_id))]);
    }
    $quote = valimexCityDeliveryQuote($pdo, (int) $user_id, $cityId, true);
    $rate = $quote['rate'];
    if ($rate === null) {
        $pdo->rollBack();
        $fail(['client_ville' => $quote['message']]);
    }

    $stock = [];
    if ($quantities) {
        $ids = array_keys($quantities);
        sort($ids, SORT_NUMERIC);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id, stock_id, title, photo, quantites_disponibles
            FROM stock WHERE vendeur_id = ? AND statu = 'Valide' AND id IN ($placeholders)
            ORDER BY id FOR UPDATE");
        $stmt->execute(array_merge([$user_id], $ids));
        $stock = $stmt->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
        $quantity = 0;
        foreach ($ids as $id) {
            $available = (int) ($stock[$id]['quantites_disponibles'] ?? 0);
            if ($available < $quantities[$id]) {
                $errors['stock_' . $id] = isset($stock[$id])
                    ? "Quantité indisponible. Il reste $available unité(s)." : 'Ce produit n’est plus disponible.';
            }
            $quantity += $quantities[$id];
        }
        if ($quantity > 2147483647) {
            $errors['stock_qty'] = 'La quantité totale dépasse la limite autorisée.';
        }
        if ($errors) {
            $pdo->rollBack();
            $fail($errors);
        }
        $title = mb_substr(implode(' + ', array_column($stock, 'title')), 0, 255);
    }
    $status = $draft ? 'Brouillon' : ($stock ? 'Entrepote' : 'En Attente');
    $code = 'VL-' . substr($rate['reference'], 0, 20) . $user_id . strtoupper(bin2hex(random_bytes(4)));
    $stmt = $pdo->prepare('INSERT INTO expeditions (
        tracking_code, vendeur_id, vendeur_phone, vendeur_name, title, quantites, prix,
        client_name, client_phone, client_ville, zone_livraison_id, ville_livraison_id,
        zone_livraison, zone_ramassage_id, ville_ramassage_id, client_quartier, client_adresse,
        is_fragile, is_ouvrable, is_echange, is_essayage, commentaire, statut, photo, stock_code,
        tarif, frais_retour, frais_refus, tarif_confirme_at, delai_min_confirme, delai_max_confirme, seller_request_key
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),?,?,?)');
    $stmt->execute([
        $code, $user_id, $_SESSION['telephone'] ?? '', $nom_store, $title, $quantity, $amount,
        $old['client_name'], $old['client_phone'], $rate['name'], $rate['zones_id'], $rate['id'],
        $rate['zones_name'], $rate['origin_zone'], $rate['origin_id'], $old['client_quartier'], $old['client_adresse'],
        (int) $old['fragile'], (int) $old['ouvrir'], (int) $old['echange'], (int) $old['essayage'],
        $old['commentaire'], $status, $photo, $rate['reference'], $rate['livraison'], $rate['annulation'],
        $rate['refus'], $rate['delai_min'], $rate['delai_max'], $key,
    ]);
    $parcelId = (int) $pdo->lastInsertId();
    if (!$draft) {
        $pdo->prepare('INSERT INTO seller_parcel_series_items (seller_id, expedition_id) VALUES (?, ?)')
            ->execute([$user_id, $parcelId]);
    }
    $formatter = new IntlDateFormatter('fr_FR', IntlDateFormatter::FULL, IntlDateFormatter::SHORT);
    $formatter->setPattern('EEEE d MMMM y, à HH:mm');
    $dateText = ucfirst($formatter->format(new DateTime()));
    $actor = 'VALIMEX Vendeur : ' . $nom_store;
    $history = $pdo->prepare('INSERT INTO historique (code, vendeur_id, statu, commentaire, action_par, date_text)
        VALUES (?, ?, ?, ?, ?, ?)');

    if ($stock) {
        $line = $pdo->prepare('INSERT INTO expedition_stock_items
            (expedition_id, stock_item_id, stock_reference, title, photo, quantity) VALUES (?, ?, ?, ?, ?, ?)');
        $deduct = $pdo->prepare("UPDATE stock SET quantites_disponibles = quantites_disponibles - ?
            WHERE id = ? AND vendeur_id = ? AND statu = 'Valide' AND quantites_disponibles >= ?");
        foreach ($stock as $id => $product) {
            $qty = $quantities[$id];
            $deduct->execute([$qty, $id, $user_id, $qty]);
            if ($deduct->rowCount() !== 1) {
                throw new RuntimeException('Stock changed during save.');
            }
            $line->execute([$parcelId, $id, $product['stock_id'], $product['title'], $product['photo'], $qty]);
            $history->execute([$product['stock_id'], $user_id, 'Entrepote', "$qty unité(s) affectée(s) au colis $code.", $actor, $dateText]);
        }
    }
    $history->execute([$code, $user_id, $status, $old['commentaire'], $actor, $dateText]);

    if ($upload !== null) {
        $directory = Cdn_Path_ . 'doc/Articles/';
        $path = $directory . $photo;
        if (!is_dir($directory) || !move_uploaded_file($upload, $path)) {
            $pdo->rollBack();
            $fail(['_file1' => 'La photo n’a pas pu être enregistrée. Réessayez.']);
        }
        $photoPath = $path;
    }
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Check the committed outcome before cleaning up an upload, even if COMMIT lost its reply.
    $existing->execute([$user_id, $key]);
    if ($code = $existing->fetchColumn()) $success($code);
    if ($photoPath !== null) unlink($photoPath);
    error_log('VALIMEX seller parcel creation failed (' . $error->getCode() . ').');
    $fail(['form' => 'Le colis n’a pas pu être enregistré. Vos données sont conservées. Réessayez.']);
}
$success($code);
