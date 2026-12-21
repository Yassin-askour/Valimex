<?php
require __DIR__ . '/Config/config.php';
require __DIR__ . '/operations/verify.php';
require_once __DIR__ . '/includes/Stock_Catalog.php';
require_once __DIR__ . '/includes/Parcel_Pricing.php';

$mayWrite = valimexCanRoute('seller', 'operations/Add/Ramassage_Stock', 'POST');
$items = sellerStockIncoming($pdo, (int) $user_id);
$cities = valimexCityCatalog($pdo);
$preferred = filter_var($_GET['stock'] ?? null, FILTER_VALIDATE_INT);
$profile = $pdo->prepare('SELECT ville_ramassage, adresse_complete FROM vendeurs WHERE id = ?');
$profile->execute([$user_id]);
$profile = $profile->fetch(PDO::FETCH_ASSOC) ?: [];
$cityMatches = valimexCityIndex($cities)[valimexCityKey($profile['ville_ramassage'] ?? '')] ?? [];
$defaultCity = count($cityMatches) === 1 ? (int) array_key_first($cityMatches) : 0;
if (valimexCanRoute('seller', 'List_Stock')) {
    $parcelEntryToolbar = static function (): void { ?>
        <a class="btn btn-outline-primary" href="<?= Vendeur_URL_ ?>List_Stock">Voir mon stock</a>
    <?php };
}
$stockPageContent = static function () use ($mayWrite, $items, $cities, $preferred, $profile, $defaultCity): void {
    if (!$mayWrite || !$items): ?>
        <div class="card stock-card">
            <p class="stock-empty"><?= !$mayWrite ? 'Vous ne disposez pas de l’autorisation de demander un ramassage de stock.'
                : 'Aucun produit ni variante n’a de quantité disponible chez le vendeur.' ?></p>
            <?php if (valimexCanRoute('seller', 'Nouveau_Stock')): ?><a class="btn btn-outline-primary mt-3 align-self-start" href="<?= Vendeur_URL_ ?>Nouveau_Stock">Ajouter du stock</a><?php endif; ?>
        </div>
    <?php return; endif; ?>
    <form class="stock-form" method="post" action="<?= Vendeur_URL_ ?>operations/Add/Ramassage_Stock" data-stock-pickup>
        <?= valimexFormTokenField('seller-stock-pickup') ?>
        <section class="card stock-card" aria-labelledby="stock-select">
            <h2 id="stock-select"><i class="ti ti-package-export" aria-hidden="true"></i> Produits à remettre</h2>
            <p>Indiquez une quantité pour chaque référence à ramasser. Les autres unités restent chez vous.</p>
            <div class="stock-pickup-search" hidden>
                <label class="form-label" for="stock-pickup-search">Rechercher un produit ou une référence</label>
                <input class="form-control" type="search" id="stock-pickup-search" data-stock-filter>
            </div>
            <ul class="stock-items">
                <?php foreach ($items as $item): ?>
                    <?php $legacy = $item['product_id'] === null; $pending = (int) $item['pending']; ?>
                    <li class="stock-item stock-pickup-item" data-stock-choice>
                        <div class="stock-product-heading">
                            <span class="stock-preview stock-preview-small">
                                <?php if ($photo = sellerStockPhoto($item['photo'])): ?><img src="<?= parcelText($photo) ?>" alt="" loading="lazy">
                                <?php else: ?><i class="ti ti-package" aria-hidden="true"></i><?php endif; ?>
                            </span>
                            <div><strong><?= parcelText($item['title']) ?></strong>
                                <small><?= parcelText($item['stock_id']) ?></small>
                                <span class="stock-badge" data-tone="seller"><?= $pending ?> chez le vendeur</span>
                            </div>
                        </div>
                        <div>
                            <label class="form-label" for="stock-qty-<?= (int) $item['id'] ?>">À ramasser <span class="visually-hidden"><?= parcelText($item['stock_id']) ?></span></label>
                            <?php if ($legacy): ?>
                                <select class="form-select" id="stock-qty-<?= (int) $item['id'] ?>" name="quantity[<?= (int) $item['id'] ?>]" data-stock-quantity>
                                    <option value="">Aucune unité</option>
                                    <option value="<?= $pending ?>" <?= (int) $item['id'] === $preferred ? 'selected' : '' ?>>Tout le dépôt (<?= $pending ?>)</option>
                                </select>
                            <?php else: ?>
                                <input class="form-control" id="stock-qty-<?= (int) $item['id'] ?>" name="quantity[<?= (int) $item['id'] ?>]" type="number"
                                    min="0" max="<?= $pending ?>" value="<?= (int) $item['id'] === $preferred ? '1' : '' ?>" data-stock-quantity>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="stock-empty mt-3" data-stock-no-results hidden>Aucun produit ne correspond à la recherche.</p>
        </section>
        <section class="card stock-card">
            <h2><i class="ti ti-map-pin" aria-hidden="true"></i> Adresse du ramassage</h2>
            <div class="stock-grid">
                <div>
                    <label class="form-label" for="stock-pickup-city">Ville ou quartier</label>
                    <select class="form-select" name="ville" id="stock-pickup-city" required>
                        <option value="">Sélectionner une ville</option>
                        <?php foreach ($cities as $city): ?>
                            <option value="<?= (int) $city['id'] ?>" <?= (int) $city['id'] === $defaultCity ? 'selected' : '' ?>><?= parcelText($city['city_label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="stock-pickup-address">Adresse</label>
                    <input class="form-control" name="Adresse" id="stock-pickup-address" value="<?= parcelText($profile['adresse_complete'] ?? '') ?>" maxlength="255" required>
                </div>
                <div class="stock-full">
                    <label class="form-label" for="stock-pickup-note">Commentaire</label>
                    <textarea class="form-control" name="Commentaire" id="stock-pickup-note" rows="2" maxlength="255"></textarea>
                </div>
            </div>
        </section>
        <section class="card stock-card stock-summary" aria-label="Récapitulatif du ramassage">
            <div><h2><i class="ti ti-truck-loading" aria-hidden="true"></i> Quantité à remettre</h2>
                <p><output data-stock-total aria-live="polite">0</output> unité(s)</p></div>
            <input type="hidden" name="complete" value="yes">
            <button class="btn btn-primary" type="submit">Envoyer la demande de ramassage</button>
        </section>
    </form>
<?php };
require __DIR__ . '/includes/Stock_Page.php';