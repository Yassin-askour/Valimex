<?php

require_once __DIR__ . '/../../Config/Stock_Movements.php';
require_once __DIR__ . '/../../Config/Upload_Security.php';

const SELLER_STOCK_VARIANTS_MAX = 16;
const SELLER_STOCK_PHOTO_MAX = 819200;
const SELLER_STOCK_PHOTO_PATTERN = '/^catalog-[0-9a-f]{32}\.(?:jpe?g|png|webp|gif)$/D';

function sellerStockTitle(mixed $value, int $limit): string
{
    $title = is_string($value) ? trim($value) : '';
    if ($title === '' || mb_strlen($title) > $limit || preg_match('/[\x{0600}-\x{06ff}]/u', $title)) {
        throw new DomainException("Saisissez un nom valide de $limit caractères maximum, sans caractères arabes.");
    }
    return $title;
}

function sellerStockReference(PDO $pdo, mixed $value, ?string $prefix = null): string
{
    if (!is_string($value)) throw new DomainException('La référence du produit est invalide.');
    $reference = strtoupper(trim($value));
    $manual = $reference !== '';
    $maxLength = $prefix === null ? 36 : 50;
    if (str_starts_with($reference, 'VL-ST')) throw new DomainException('Le préfixe VL-ST est réservé aux dépôts.');
    if ($manual && (strlen($reference) > $maxLength || !preg_match('/^[A-Z0-9][A-Z0-9_-]{2,49}$/D', $reference))) {
        throw new DomainException("La référence doit contenir 3 à $maxLength lettres, chiffres, tirets ou tirets bas.");
    }
    $existing = $pdo->prepare('SELECT 1 FROM stock WHERE stock_id = ?');
    $claim = $pdo->prepare('INSERT IGNORE INTO stock_catalog_references (reference) VALUES (?)');
    do {
        if (!$manual) $reference = ($prefix === null ? 'ST-' : $prefix . '-') . strtoupper(bin2hex(random_bytes(5)));
        $existing->execute([$reference]);
        if (!$existing->fetchColumn()) {
            $claim->execute([$reference]);
            if ($claim->rowCount() === 1) return $reference;
        }
        if ($manual) throw new DomainException("La référence $reference est déjà utilisée.");
    } while (true);
}

function sellerStockUpload(?array $file, array &$uploaded): ?string
{
    if ($file === null || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) return null;
    $extension = valimexUploadExtension($file, ['jpg', 'jpeg', 'png', 'webp', 'gif'], SELLER_STOCK_PHOTO_MAX);
    $size = $extension === null ? false : @getimagesize($file['tmp_name']);
    if (!$size || $size[0] > 6000 || $size[1] > 6000) {
        throw new DomainException('Choisissez une image JPG, PNG, WebP ou GIF de 800 Kio maximum et de 6 000 pixels par côté maximum.');
    }
    $directory = dirname(__DIR__, 2) . '/CdnStorage/stock/';
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Stock photo storage is unavailable.');
    }
    $name = 'catalog-' . bin2hex(random_bytes(16)) . '.' . $extension;
    $path = $directory . $name;
    if (!move_uploaded_file($file['tmp_name'], $path)) throw new RuntimeException('Stock photo could not be saved.');
    $uploaded[] = $path;
    return $name;
}

function sellerStockVariantUpload(int $index): ?array
{
    $files = $_FILES['variant_photo'] ?? null;
    if (!is_array($files) || !isset($files['error'][$index])) return null;
    return [
        'error' => $files['error'][$index], 'tmp_name' => $files['tmp_name'][$index] ?? null,
        'name' => $files['name'][$index] ?? null, 'size' => $files['size'][$index] ?? null,
    ];
}

function sellerStockIncomingSql(): string
{
    return "s.vendeur_id = ? AND (
        (s.product_id IS NULL AND s.statu = 'En Attente' AND NULLIF(s.ramassage_id, '') IS NULL AND s.quantites_totale > 0
            AND NOT EXISTS (SELECT 1 FROM ramassage r WHERE r.vendeur_id = s.vendeur_id AND r.type = 'Stock'
                AND r.statu NOT IN ('Annulé', 'Ramassage Annulé')
                AND FIND_IN_SET(s.id, REPLACE(r.colis_list, ' ', '')) > 0))
        OR (s.product_id IS NOT NULL AND s.parent_stock_id IS NULL AND s.statu IN ('En Attente', 'Valide') AND s.quantites_vendeur > 0))";
}

function sellerStockIncoming(PDO $pdo, int $seller): array
{
    $stmt = $pdo->prepare('SELECT s.id, s.stock_id, s.title, s.photo, s.product_id,
        IF(s.product_id IS NULL, s.quantites_totale, s.quantites_vendeur) AS pending FROM stock s WHERE '
        . sellerStockIncomingSql() . ' ORDER BY s.title, s.id');
    $stmt->execute([$seller]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function sellerStockIncomingCount(PDO $pdo, int $seller): int
{
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(IF(s.product_id IS NULL, s.quantites_totale, s.quantites_vendeur)), 0)
        FROM stock s WHERE ' . sellerStockIncomingSql());
    $stmt->execute([$seller]);
    return (int) $stmt->fetchColumn();
}

function sellerStockCatalog(PDO $pdo, int $seller, string $term, string $status): array
{
    $stmt = $pdo->prepare("SELECT s.*, p.name AS product_name, p.reference AS product_reference, p.category,
        p.description, p.photo AS product_photo, p.has_variants, COALESCE(d.requested, 0) AS requested, COALESCE(d.transfer, 0) AS transfer
        FROM stock s LEFT JOIN stock_products p ON p.id = s.product_id AND p.vendeur_id = s.vendeur_id
        LEFT JOIN (
            SELECT parent_stock_id,
                SUM(IF(statu = 'En Attente Ramassage', quantites_totale, 0)) AS requested,
                SUM(IF(statu = 'Ramassé', quantites_totale, 0)) AS transfer
            FROM stock WHERE vendeur_id = ? AND product_id IS NOT NULL AND parent_stock_id IS NOT NULL GROUP BY parent_stock_id
        ) d ON d.parent_stock_id = s.id
        WHERE s.vendeur_id = ? AND (s.product_id IS NULL OR s.parent_stock_id IS NULL)
        ORDER BY COALESCE(p.name, s.title), COALESCE(p.id, s.id), s.id");
    $stmt->execute([$seller, $seller]);
    $groups = [];
    foreach ($stmt as $item) {
        $legacy = $item['product_id'] === null;
        $quantities = [
            'seller' => (int) ($legacy && $item['statu'] === 'En Attente' ? $item['quantites_totale'] : $item['quantites_vendeur']),
            'requested' => (int) ($legacy && $item['statu'] === 'En Attente Ramassage' ? $item['quantites_totale'] : $item['requested']),
            'transfer' => (int) ($legacy && $item['statu'] === 'Ramassé' ? $item['quantites_totale'] : $item['transfer']),
            'hub' => (int) $item['quantites_disponibles'],
        ];
        $stateMatches = $status === '' || $item['statu'] === $status || ($status === 'En Attente' && $quantities['seller'] > 0)
            || (isset($quantities[$status]) && $quantities[$status] > 0);
        $matches = $term === '' || mb_stripos(implode(' ', [$item['product_name'], $item['product_reference'],
            $item['category'], $item['title'], $item['stock_id']]), $term) !== false;
        if (!$matches || !$stateMatches) continue;
        $key = $legacy ? 'stock-' . $item['id'] : 'product-' . $item['product_id'];
        $groups[$key] ??= [
            'name' => $item['product_name'] ?? $item['title'], 'reference' => $item['product_reference'] ?? $item['stock_id'],
            'category' => $item['category'], 'description' => $item['description'] ?? $item['commentaire'],
            'photo' => $item['product_photo'] ?? $item['photo'], 'has_variants' => (bool) $item['has_variants'],
            'items' => [],
        ];
        $groups[$key]['items'][] = $item + ['quantities' => $quantities];
    }
    return $groups;
}

function sellerStockMovements(PDO $pdo, int $seller, int $id, int $page): array
{
    $stmt = $pdo->prepare('SELECT id, stock_id, title, product_id FROM stock WHERE id = ? AND vendeur_id = ?');
    $stmt->execute([$id, $seller]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$item) return [null, [], [], false];
    $offset = (max(1, min($page, 100000)) - 1) * 40;
    $stmt = $pdo->prepare("SELECT m.*, CASE m.actor_role WHEN 'seller' THEN v.nom_store
        WHEN 'admin' THEN a.name WHEN 'courier' THEN l.nom_complet END AS actor_name
        FROM stock_movements m LEFT JOIN vendeurs v ON m.actor_role = 'seller' AND v.id = m.actor_id
        LEFT JOIN users a ON m.actor_role = 'admin' AND a.id = m.actor_id
        LEFT JOIN livreurs l ON m.actor_role = 'courier' AND l.id = m.actor_id
        WHERE m.vendeur_id = ? AND m.stock_id = ? ORDER BY m.id DESC LIMIT 41 OFFSET $offset");
    $stmt->execute([$seller, $id]);
    $moves = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $more = count($moves) > 40;
    if ($more) array_pop($moves);
    $legacy = [];
    if ($item['product_id'] === null && $page === 1) {
        $stmt = $pdo->prepare('SELECT statu, commentaire, action_par, creation_date FROM historique
            WHERE code = ? AND vendeur_id = ? ORDER BY id DESC LIMIT 40');
        $stmt->execute([$item['stock_id'], $seller]);
        $legacy = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    return [$item, $moves, $legacy, $more];
}
