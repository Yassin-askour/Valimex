<?php
require __DIR__ . '/Config/config.php';
require __DIR__ . '/operations/verify.php';
require_once __DIR__ . '/includes/Stock_Catalog.php';
require_once __DIR__ . '/includes/Parcel_Pricing.php';

$seller = (int) $user_id;
$productId = filter_input(INPUT_GET, 'product', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$product = $productId ? sellerStockProduct($pdo, $seller, $productId) : null;
if (isset($_GET['product']) && !$product) {
    http_response_code(404);
    exit('Produit introuvable.');
}
$editing = $product !== null;
$variantsMode = $editing && (bool) $product['has_variants'];
$items = $editing ? sellerStockProductItems($pdo, $seller, $productId) : [];
$categories = sellerStockCategories($pdo);
$useStockCategories = true;
$draft = '';
if ($editing) {
    $reference = $product['reference'];
} else {
    do {
        $draft = bin2hex(random_bytes(8));
        $reference = sellerStockDraftReference($draft);
    } while (sellerStockReferenceExists($pdo, $reference));
}
$preview = [];
if (!$editing || $variantsMode) {
    $next = (int) ($product['next_variant_number'] ?? 1);
    while (count($preview) < max(0, SELLER_STOCK_VARIANTS_MAX - count($items))) {
        $candidate = sellerStockVariantReference($reference, $next++);
        if (!sellerStockReferenceExists($pdo, $candidate)) $preview[] = $candidate;
    }
}
$stmt = $pdo->prepare("SELECT stock_id, title FROM stock WHERE vendeur_id = ? AND parent_stock_id IS NULL
    AND (statu = 'Valide' OR (product_id IS NOT NULL AND statu = 'En Attente')) ORDER BY title, id");
$stmt->execute([$seller]);
$existing = $editing ? [] : $stmt->fetchAll(PDO::FETCH_ASSOC);
if (valimexCanRoute('seller', 'List_Stock')) {
    $parcelEntryToolbar = static function (): void { ?>
        <a class="btn btn-outline-primary d-inline-flex gap-2 align-items-center" href="<?= Vendeur_URL_ ?>List_Stock">
            <i class="ti ti-package" aria-hidden="true"></i> Voir mon stock
        </a>
    <?php };
}
$stockPageContent = static function () use ($existing, $categories, $editing, $product, $variantsMode, $items, $reference, $draft, $preview): void {
    $productPhoto = sellerStockPhoto($product['photo'] ?? 'Stock.png');
?>
    <form action="<?= Vendeur_URL_ ?>operations/Add/Stock" method="post" enctype="multipart/form-data"
        data-stock-create data-stock-edit="<?= $editing ? '1' : '0' ?>"
        data-stock-preview-refs="<?= parcelText(json_encode($preview, JSON_THROW_ON_ERROR)) ?>" class="stock-form">
        <?= valimexFormTokenField('seller-stock-create') ?>
        <?php if ($editing): ?>
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <input type="hidden" name="catalogue_version" value="<?= (int) $product['catalogue_version'] ?>">
            <input type="hidden" name="mode" value="<?= $variantsMode ? 'variants' : 'simple' ?>">
        <?php else: ?>
            <input type="hidden" name="reference_draft" value="<?= parcelText($draft) ?>">
            <input type="hidden" name="reference_signature" value="<?= parcelText(sellerStockDraftSignature($draft)) ?>">
        <?php endif; ?>
        <section class="card stock-card" aria-labelledby="stock-info">
            <h2 id="stock-info"><i class="ti ti-package" aria-hidden="true"></i> Informations du produit</h2>
            <div class="stock-grid stock-product-fields">
                <div>
                    <label class="form-label" for="stock-name">Nom du produit</label>
                    <input class="form-control" name="title" id="stock-name" maxlength="120" value="<?= parcelText($product['name'] ?? '') ?>" required>
                </div>
                <div>
                    <label class="form-label" for="stock-category" id="stock-category-label">Catégorie</label>
                    <select class="form-select" name="category_id" id="stock-category" data-stock-category required>
                        <option value="">Choisir une catégorie</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>" data-fr="<?= parcelText($category['label_fr']) ?>"
                                data-ar="<?= parcelText($category['label_ar']) ?>"
                                <?= (int) ($product['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>>
                                <?= parcelText($category['label_fr'] . ' | ' . $category['label_ar']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($editing && !$product['category_id'] && $product['category'] !== ''): ?>
                        <small>Ancien libellé · <?= parcelText($product['category']) ?>. Sélectionnez une catégorie du catalogue.</small>
                    <?php endif; ?>
                </div>
                <div>
                    <label class="form-label" for="stock-reference">Référence principale</label>
                    <input class="form-control stock-reference-field" id="stock-reference" value="<?= parcelText($reference) ?>" readonly>
                    <?php if (!$editing): ?><small>Générée automatiquement à la création.</small><?php endif; ?>
                </div>
                <div class="stock-image-field" data-stock-image>
                    <div class="stock-preview"><i class="ti ti-photo" aria-hidden="true"></i>
                        <img <?= $productPhoto ? 'src="' . parcelText($productPhoto) . '"' : 'hidden' ?> alt="Aperçu de la photo du produit"></div>
                    <div>
                        <label class="form-label" for="stock-photo">Photo du produit</label>
                        <input class="form-control" name="photo" id="stock-photo" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
                        <small>Facultative · JPG, PNG, WebP ou GIF · 800 Kio maximum</small>
                    </div>
                </div>
                <div class="stock-full">
                    <label class="form-label" for="stock-description">Note ou description</label>
                    <textarea class="form-control" id="stock-description" name="description" rows="2" maxlength="255"><?= parcelText($product['description'] ?? '') ?></textarea>
                </div>
            </div>
        </section>
        <?php if (!$editing || $variantsMode): ?>
        <section class="card stock-card" aria-labelledby="stock-type-title">
            <h2 id="stock-type-title"><i class="ti ti-list-details" aria-hidden="true"></i> <?= $editing ? 'Variantes' : 'Type de produit et quantités' ?></h2>
            <?php if (!$editing): ?>
                <fieldset class="stock-type"><legend class="visually-hidden">Type de produit</legend>
                    <label><input class="form-check-input" type="radio" name="mode" value="simple" checked> Produit simple</label>
                    <label><input class="form-check-input" type="radio" name="mode" value="variants"> Produit avec variantes</label>
                </fieldset>
                <div data-stock-simple class="stock-simple">
                    <label class="form-label" for="stock-quantity">Quantité chez le vendeur</label>
                    <input class="form-control" id="stock-quantity" name="quantity" type="number" min="1" max="2147483647" required data-stock-quantity>
                </div>
            <?php endif; ?>
            <div data-stock-variants <?= $variantsMode ? '' : 'hidden' ?>>
                <div class="stock-variant-label">
                    <?php if (!$editing): ?><p>Sans photo spécifique, la variante utilise celle du produit.</p><?php endif; ?>
                    <button class="btn btn-outline-primary" type="button" data-stock-add hidden><i class="ti ti-plus" aria-hidden="true"></i> Ajouter une variante</button>
                </div>
                <div class="stock-variant-list" data-stock-variant-list>
                    <?php $index = 0; foreach ($variantsMode ? $items : [] as $id => $item): ?>
                        <?php $photo = sellerStockPhoto($item['photo']); ?>
                        <fieldset class="stock-variant" data-stock-existing>
                            <legend data-stock-variant-title>Variante <?= $index + 1 ?></legend>
                            <input type="hidden" name="variant[<?= $index ?>][id]" value="<?= (int) $id ?>">
                            <div class="stock-grid">
                                <label>Nom ou caractéristiques<input class="form-control" name="variant[<?= $index ?>][name]" required maxlength="120"
                                        value="<?= parcelText(sellerStockVariantTitle($product['name'], $item['title'])) ?>"></label>
                                <label>Référence<input class="form-control stock-reference-field" value="<?= parcelText($item['stock_id']) ?>" readonly></label>
                                <div class="stock-image-field stock-full" data-stock-image>
                                    <div class="stock-preview"><i class="ti ti-photo" aria-hidden="true"></i>
                                        <img <?= $photo ? 'src="' . parcelText($photo) . '"' : 'hidden' ?> alt="Aperçu de la photo de la variante"></div>
                                    <label>Photo facultative<input class="form-control" name="variant_photo[<?= $index ?>]" type="file" accept="image/jpeg,image/png,image/webp,image/gif"></label>
                                </div>
                            </div>
                        </fieldset>
                    <?php $index++; endforeach; ?>
                </div>
                <template data-stock-variant-template>
                    <fieldset class="stock-variant">
                        <legend data-stock-variant-title></legend>
                        <div class="stock-grid">
                            <label>Nom ou caractéristiques<input class="form-control" data-field="name" maxlength="120" required></label>
                            <label>Référence<input class="form-control stock-reference-field" data-stock-variant-ref readonly></label>
                            <label>Quantité<input class="form-control" data-field="quantity" type="number" min="1" max="2147483647" required data-stock-quantity></label>
                            <div class="stock-image-field" data-stock-image>
                                <div class="stock-preview"><i class="ti ti-photo" aria-hidden="true"></i><img hidden alt="Aperçu de la photo de la variante"></div>
                                <label>Photo facultative<input class="form-control" data-field="photo" type="file" accept="image/jpeg,image/png,image/webp,image/gif"></label>
                            </div>
                        </div>
                        <button class="btn btn-outline-danger" type="button" data-stock-remove><i class="ti ti-trash" aria-hidden="true"></i> Retirer la variante</button>
                    </fieldset>
                </template>
            </div>
            <?php if (!$editing): ?><noscript><p class="text-danger">Activez JavaScript pour ajouter des variantes.</p></noscript><?php endif; ?>
        </section>
        <?php endif; ?>
        <section class="card stock-card stock-summary" aria-label="Enregistrement">
            <?php if (!$editing || $variantsMode): ?>
                <div>
                    <h2><i class="ti ti-calculator" aria-hidden="true"></i> <?= $editing ? 'Unités des nouvelles variantes' : 'Quantité totale' ?></h2>
                    <p><output data-stock-total aria-live="polite">0</output> unité(s) à déclarer chez le vendeur</p>
                </div>
            <?php endif; ?>
            <input type="hidden" name="complete" value="yes">
            <button class="btn btn-primary d-inline-flex align-items-center justify-content-center gap-2" type="submit"><i class="ti ti-device-floppy" aria-hidden="true"></i>
                <?= $editing ? 'Enregistrer les modifications' : 'Enregistrer le produit' ?></button>
        </section>
    </form>
    <?php if ($existing): ?>
        <details class="card stock-card stock-replenish">
            <summary>Réapprovisionner une référence existante</summary>
            <form class="stock-grid mt-3" action="<?= Vendeur_URL_ ?>operations/Add/Stock" method="post">
                <?= valimexFormTokenField('seller-stock-create') ?>
                <div>
                    <label class="form-label" for="stock-existing">Produit ou variante</label>
                    <select class="form-select" name="replenish" id="stock-existing" required>
                        <option value="">Sélectionner une référence</option>
                        <?php foreach ($existing as $item): ?>
                            <option value="<?= parcelText($item['stock_id']) ?>"><?= parcelText($item['title'] . ' · ' . $item['stock_id']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="stock-existing-qty">Quantité à ajouter</label>
                    <input class="form-control" name="quantity" id="stock-existing-qty" type="number" min="1" max="2147483647" required>
                </div>
                <input type="hidden" name="complete" value="yes">
                <div class="stock-full"><button class="btn btn-outline-primary" type="submit">Enregistrer le réapprovisionnement</button></div>
            </form>
        </details>
    <?php endif; ?>
<?php };
require __DIR__ . '/includes/Stock_Page.php';
