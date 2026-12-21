<?php
require __DIR__ . '/Config/config.php';
require __DIR__ . '/operations/verify.php';
require_once __DIR__ . '/includes/Stock_Catalog.php';

$stmt = $pdo->prepare("SELECT stock_id, title FROM stock WHERE vendeur_id = ? AND parent_stock_id IS NULL
    AND (statu = 'Valide' OR (product_id IS NOT NULL AND statu = 'En Attente')) ORDER BY title, id");
$stmt->execute([$user_id]);
$existing = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stmt = $pdo->prepare('SELECT DISTINCT category FROM stock_products WHERE vendeur_id = ? ORDER BY category');
$stmt->execute([$user_id]);
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
if (valimexCanRoute('seller', 'List_Stock')) {
    $parcelEntryToolbar = static function (): void { ?>
        <a class="btn btn-outline-primary d-inline-flex gap-2 align-items-center" href="<?= Vendeur_URL_ ?>List_Stock">
            <i class="ti ti-package" aria-hidden="true"></i> Voir mon stock
        </a>
    <?php };
}
$stockPageContent = static function () use ($existing, $categories): void { ?>
    <form action="<?= Vendeur_URL_ ?>operations/Add/Stock" method="post" enctype="multipart/form-data"
        data-stock-create data-variant-limit="<?= SELLER_STOCK_VARIANTS_MAX ?>" class="stock-form">
        <?= valimexFormTokenField('seller-stock-create') ?>
        <section class="card stock-card" aria-labelledby="stock-info">
            <h2 id="stock-info"><i class="ti ti-package" aria-hidden="true"></i> Informations du produit</h2>
            <div class="stock-grid stock-product-fields">
                <div>
                    <label class="form-label" for="stock-name">Nom du produit</label>
                    <input class="form-control" name="title" id="stock-name" maxlength="120" required>
                </div>
                <div>
                    <label class="form-label" for="stock-category">Catégorie</label>
                    <input class="form-control" name="category" id="stock-category" list="stock-categories" maxlength="120" required>
                    <datalist id="stock-categories"><?php foreach ($categories as $category): ?>
                        <option value="<?= parcelText($category) ?>"></option>
                    <?php endforeach; ?></datalist>
                </div>
                <div>
                    <label class="form-label" for="stock-reference">Référence principale</label>
                    <input class="form-control" name="reference" id="stock-reference" maxlength="36" autocomplete="off" aria-describedby="stock-reference-help">
                    <small id="stock-reference-help">Laissez vide pour générer une référence interne unique.</small>
                </div>
                <div class="stock-image-field" data-stock-image>
                    <div class="stock-preview"><i class="ti ti-photo" aria-hidden="true"></i><img hidden alt="Aperçu de la photo du produit"></div>
                    <div>
                        <label class="form-label" for="stock-photo">Photo du produit</label>
                        <input class="form-control" name="photo" id="stock-photo" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
                        <small>Facultative · JPG, PNG, WebP ou GIF · 800 Kio maximum</small>
                    </div>
                </div>
                <div class="stock-full">
                    <label class="form-label" for="stock-description">Note ou description</label>
                    <textarea class="form-control" id="stock-description" name="description" rows="2" maxlength="255"></textarea>
                </div>
            </div>
        </section>
        <section class="card stock-card" aria-labelledby="stock-type-title">
            <h2 id="stock-type-title"><i class="ti ti-list-details" aria-hidden="true"></i> Type de produit et quantités</h2>
            <fieldset class="stock-type"><legend class="visually-hidden">Type de produit</legend>
                <label><input class="form-check-input" type="radio" name="mode" value="simple" checked> Produit simple</label>
                <label><input class="form-check-input" type="radio" name="mode" value="variants"> Produit avec variantes</label>
            </fieldset>
            <div data-stock-simple class="stock-simple">
                <label class="form-label" for="stock-quantity">Quantité chez le vendeur</label>
                <input class="form-control" id="stock-quantity" name="quantity" type="number" min="1" max="2147483647" required data-stock-quantity>
            </div>
            <div data-stock-variants hidden>
                <div class="stock-variant-label">
                    <p>Chaque variante a sa propre référence et sa quantité. Sans photo spécifique, elle utilise celle du produit.</p>
                    <button class="btn btn-outline-primary" type="button" data-stock-add><i class="ti ti-plus" aria-hidden="true"></i> Ajouter une variante</button>
                </div>
                <div class="stock-variant-list" data-stock-variant-list></div>
                <template data-stock-variant-template>
                    <fieldset class="stock-variant">
                        <legend data-stock-variant-title></legend>
                        <div class="stock-grid">
                            <label>Nom ou caractéristiques<input class="form-control" data-field="name" maxlength="120" required></label>
                            <label>Référence<input class="form-control" data-field="reference" maxlength="50" placeholder="Générée si vide"></label>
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
            <noscript><p class="text-danger">Activez JavaScript pour ajouter des variantes. Le formulaire de produit simple reste disponible.</p></noscript>
        </section>
        <section class="card stock-card stock-summary" aria-labelledby="stock-summary-title">
            <div>
                <h2 id="stock-summary-title"><i class="ti ti-calculator" aria-hidden="true"></i> Quantité totale</h2>
                <p><output data-stock-total aria-live="polite">0</output> unité(s) chez le vendeur après l’enregistrement</p>
            </div>
            <input type="hidden" name="complete" value="yes">
            <button class="btn btn-primary" type="submit"><i class="ti ti-device-floppy" aria-hidden="true"></i> Enregistrer le produit</button>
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