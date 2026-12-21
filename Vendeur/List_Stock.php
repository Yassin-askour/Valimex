<?php
require __DIR__ . '/Config/config.php';
require __DIR__ . '/operations/verify.php';
require_once __DIR__ . '/includes/Stock_Catalog.php';
require_once __DIR__ . '/includes/Parcel_Pricing.php';

$get = static fn (string $key): string => is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
$search = mb_substr($get('q'), 0, 100);
$status = $get('statu');
$buckets = [
    'seller' => ['Chez le vendeur', 'clock'],
    'requested' => ['Ramassage demandé', 'clipboard-list'],
    'transfer' => ['En transfert', 'truck-delivery'],
    'hub' => ['Disponibles au hub', 'building-warehouse'],
];
$stateOptions = array_map(static fn (array $bucket): string => $bucket[0], $buckets)
    + ['En Attente' => 'En attente', 'Valide' => 'Validés', 'Mort' => 'Stocks morts'];
if (!isset($stateOptions[$status])) $status = '';
$filters = array_filter(['q' => $search, 'statu' => $status]);
$base = Vendeur_URL_ . 'List_Stock';
$catalog = sellerStockCatalog($pdo, (int) $user_id, $search, $status);
$totals = array_fill_keys(array_keys($buckets), 0);
foreach ($catalog as $group) {
    foreach ($group['items'] as $item) {
        foreach ($item['quantities'] as $key => $quantity) $totals[$key] += $quantity;
    }
}
$pages = max(1, (int) ceil(count($catalog) / 12));
$page = min($pages, max(1, (int) $get('page')));
$catalog = array_slice($catalog, ($page - 1) * 12, 12);
$url = static function (array $params = []) use ($base, $filters, $page): string {
    $query = http_build_query($params + $filters + ($page > 1 ? ['page' => $page] : []));
    return $base . ($query !== '' ? '?' . $query : '');
};
$historyId = max(0, (int) $get('mouvements'));
$historyPage = max(1, (int) $get('page_mouvements'));
[$historyItem, $moves, $legacy, $more] = $historyId ? sellerStockMovements($pdo, (int) $user_id, $historyId, $historyPage) : [null, [], [], false];
$mayPickup = valimexCanRoute('seller', 'operations/Add/Ramassage_Stock', 'POST');
$mayCreate = valimexCanRoute('seller', 'Nouveau_Stock');
$parcelEntryToolbar = static function () use ($mayCreate, $mayPickup): void { ?>
    <div class="d-flex flex-wrap gap-2">
        <?php if ($mayCreate): ?><a class="btn btn-outline-primary" href="<?= Vendeur_URL_ ?>Nouveau_Stock">Ajouter un produit</a><?php endif; ?>
        <?php if ($mayPickup): ?><a class="btn btn-primary" href="<?= Vendeur_URL_ ?>Nouvelle_Ramassage_Colis?type=stock#pickup-stock-section"><i class="ti ti-truck-loading" aria-hidden="true"></i> Demander un ramassage</a><?php endif; ?>
    </div>
<?php };

$stockPageContent = static function () use ($buckets, $totals, $catalog, $historyId, $historyPage, $historyItem, $moves, $legacy,
    $more, $url, $base, $search, $status, $stateOptions, $mayPickup, $page, $pages): void {
    $actions = [
        'created' => 'Stock déclaré', 'replenished' => 'Réapprovisionnement déclaré', 'requested' => 'Réservation pour ramassage',
        'collected' => 'Ramassage confirmé', 'not_collected' => 'Quantité non ramassée', 'cancelled' => 'Ramassage annulé',
        'removed' => 'Retrait du bon', 'restored' => 'Réservation après restauration du bon',
        'received' => 'Réception au hub', 'used' => 'Unités affectées à un colis',
    ];
    $roles = ['seller' => 'Vendeur', 'admin' => 'Administration', 'courier' => 'Livreur', 'system' => 'Système'];
    $locations = ['seller' => 'Chez le vendeur', 'requested' => 'Réservées', 'transfer' => 'En transfert', 'hub' => 'Au hub', 'parcel' => 'Dans un colis'];
?>
    <dl class="stock-overview" aria-label="Quantités affichées">
        <?php foreach ($buckets as $key => [$label, $icon]): ?>
            <div class="card stock-counter" data-tone="<?= $key ?>">
                <i class="ti ti-<?= $icon ?>" aria-hidden="true"></i>
                <div><dt><?= $label ?></dt><dd><?= number_format($totals[$key], 0, ',', ' ') ?></dd></div>
            </div>
        <?php endforeach; ?>
    </dl>
    <?php if ($historyId): ?>
        <section class="card stock-card stock-history" id="stock-history" tabindex="-1" aria-labelledby="stock-history-title">
            <div class="stock-heading-row">
                <h2 id="stock-history-title"><i class="ti ti-history" aria-hidden="true"></i> Historique des mouvements</h2>
                <a class="btn btn-outline-secondary" href="<?= parcelText($url()) ?>">Fermer</a>
            </div>
            <?php if (!$historyItem): ?><p role="alert">Cette référence est introuvable dans votre stock.</p>
            <?php else: ?>
                <p><?= parcelText($historyItem['title'] . ' · ' . $historyItem['stock_id']) ?></p>
                <?php if (!$moves && !$legacy): ?><p class="stock-empty">Aucun mouvement enregistré pour cette référence.</p><?php endif; ?>
                <ol>
                    <?php foreach ($moves as $move): ?>
                        <li>
                            <strong><?= parcelText($actions[$move['action']] ?? $move['action']) ?> · <?= (int) $move['quantity'] ?> unité(s)</strong>
                            <span><?= isset($locations[$move['from_bucket']]) ? $locations[$move['from_bucket']] . ' → ' : '' ?><?= $locations[$move['to_bucket']] ?? '' ?></span>
                            <small><?= parcelText(date('d/m/Y à H:i', strtotime($move['occurred_at']))) ?> ·
                                <?= parcelText($roles[$move['actor_role']] ?? $move['actor_role']) ?>
                                <?= $move['actor_id'] ? '#' . (int) $move['actor_id'] : '' ?>
                                <?= $move['actor_name'] ? ' · ' . parcelText($move['actor_name']) : '' ?>
                                <?= $move['pickup_ref'] ? ' · ' . parcelText($move['pickup_ref']) : '' ?>
                            </small>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <?php if ($legacy): ?>
                    <details><summary>Historique précédent</summary>
                        <ol><?php foreach ($legacy as $event): ?>
                            <li><strong><?= parcelText($event['statu']) ?></strong>
                                <span><?= parcelText($event['commentaire']) ?></span>
                                <small><?= parcelText(date('d/m/Y à H:i', strtotime($event['creation_date'])) . ' · ' . $event['action_par']) ?></small>
                            </li>
                        <?php endforeach; ?></ol>
                    </details>
                <?php endif; ?>
                <?php if ($historyPage > 1 || $more): ?>
                    <nav class="stock-heading-row mt-3" aria-label="Pages de l’historique">
                        <?php if ($historyPage > 1): ?><a class="btn btn-outline-secondary" href="<?= parcelText($url(['mouvements' => $historyId, 'page_mouvements' => $historyPage - 1])) ?>#stock-history">Précédent</a><?php endif; ?>
                        <span>Page <?= $historyPage ?></span>
                        <?php if ($more): ?><a class="btn btn-outline-secondary" href="<?= parcelText($url(['mouvements' => $historyId, 'page_mouvements' => $historyPage + 1])) ?>#stock-history">Suivant</a><?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <section class="card stock-card" aria-labelledby="stock-search-title">
        <h2 id="stock-search-title"><i class="ti ti-filter" aria-hidden="true"></i> Rechercher dans le stock</h2>
        <form class="stock-grid stock-filter" action="<?= parcelText($base) ?>" method="get" role="search">
            <div><label class="form-label" for="stock-search">Produit, catégorie ou référence</label>
                <input class="form-control" type="search" id="stock-search" name="q" value="<?= parcelText($search) ?>" maxlength="100"></div>
            <div><label class="form-label" for="stock-status">État</label>
                <select class="form-select" id="stock-status" name="statu">
                    <option value="">Tous les états</option>
                    <?php foreach ($stateOptions as $key => $label): ?>
                        <option value="<?= parcelText($key) ?>" <?= $key === $status ? 'selected' : '' ?>><?= parcelText($label) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="stock-heading-row"><button class="btn btn-primary">Filtrer</button>
                <?php if ($search !== '' || $status !== ''): ?><a class="btn btn-outline-secondary" href="<?= parcelText($base) ?>">Réinitialiser</a><?php endif; ?></div>
        </form>
    </section>
    <?php if (!$catalog): ?><p class="stock-empty">Aucun produit ne correspond à cette liste.</p><?php endif; ?>
    <?php foreach ($catalog as $group): ?>
        <article class="card stock-card stock-product">
            <header class="stock-heading-row">
                <div class="stock-product-heading">
                    <span class="stock-preview">
                        <?php if ($photo = sellerStockPhoto($group['photo'])): ?><img src="<?= parcelText($photo) ?>" alt="" loading="lazy">
                        <?php else: ?><i class="ti ti-package" aria-hidden="true"></i><?php endif; ?>
                    </span>
                    <div>
                        <h2><?= parcelText($group['name']) ?></h2>
                        <span><?= parcelText($group['reference']) ?><?= $group['category'] ? ' · ' . parcelText($group['category']) : '' ?></span>
                    </div>
                </div>
                <?php if ($group['has_variants']): ?><small><?= count($group['items']) ?> variante(s) affichée(s)</small><?php endif; ?>
            </header>
            <?php if ($group['description']): ?><p class="stock-description"><?= parcelText($group['description']) ?></p><?php endif; ?>
            <ul class="stock-items">
                <?php foreach ($group['items'] as $item): ?>
                    <li class="stock-item<?= $group['has_variants'] ? '' : ' stock-item-basic' ?>">
                        <?php $showState = (!$item['quantities']['hub'] && $item['statu'] === 'Valide')
                            || !in_array($item['statu'], ['En Attente', 'En Attente Ramassage', 'Ramassé', 'Valide'], true); ?>
                        <?php if ($group['has_variants'] || $showState): ?>
                        <div class="stock-product-heading">
                            <?php if ($group['has_variants'] && ($photo = sellerStockPhoto($item['photo']))): ?>
                                <span class="stock-preview stock-preview-small"><img src="<?= parcelText($photo) ?>" alt="" loading="lazy"></span>
                            <?php endif; ?>
                            <div>
                                <?php if ($group['has_variants']): ?><strong><?= parcelText($item['title']) ?></strong><small><?= parcelText($item['stock_id']) ?></small><?php endif; ?>
                                <?php if (!$item['quantities']['hub'] && $item['statu'] === 'Valide'): ?><span class="stock-badge">Reçu · solde hub nul</span>
                                <?php elseif (!in_array($item['statu'], ['En Attente', 'En Attente Ramassage', 'Ramassé', 'Valide'], true)): ?>
                                    <span class="stock-badge"><?= parcelText($item['statu']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <dl class="stock-item-quantities">
                            <?php foreach ($buckets as $key => [$label]): ?>
                                <div><dt><?= $label ?></dt><dd class="stock-badge" data-tone="<?= $item['quantities'][$key] ? $key : 'empty' ?>"><?= (int) $item['quantities'][$key] ?></dd></div>
                            <?php endforeach; ?>
                        </dl>
                        <div class="stock-item-actions">
                            <?php if ($mayPickup && $item['quantities']['seller'] && in_array($item['statu'], ['En Attente', 'Valide'], true)): ?>
                                <a class="btn btn-outline-primary" href="<?= Vendeur_URL_ ?>Nouvelle_Ramassage_Colis?type=stock&amp;stock=<?= (int) $item['id'] ?>#pickup-stock-section">Préparer le ramassage</a>
                            <?php endif; ?>
                            <a class="btn btn-outline-secondary" href="<?= parcelText($url(['mouvements' => $item['id']])) ?>#stock-history"
                                aria-label="<?= parcelText('Historique · ' . $item['stock_id']) ?>"><i class="ti ti-history" aria-hidden="true"></i> Historique</a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </article>
    <?php endforeach; ?>
    <?php if ($pages > 1): ?>
        <nav class="stock-heading-row" aria-label="Pages du stock">
            <?php if ($page > 1): ?><a class="btn btn-outline-secondary" href="<?= parcelText($url(['page' => $page - 1])) ?>">Précédent</a><?php endif; ?>
            <span>Page <?= $page ?> sur <?= $pages ?></span>
            <?php if ($page < $pages): ?><a class="btn btn-outline-secondary" href="<?= parcelText($url(['page' => $page + 1])) ?>">Suivant</a><?php endif; ?>
        </nav>
    <?php endif; ?>
<?php };
require __DIR__ . '/includes/Stock_Page.php';
