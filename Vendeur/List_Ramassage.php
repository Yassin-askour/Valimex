<?php
require __DIR__ . '/Config/config.php';
require __DIR__ . '/operations/verify.php';
require __DIR__ . '/includes/Parcel_Pickup_Tracking.php';

$tracking = sellerPickupTracking($pdo, (int) $user_id);
$listUrl = Vendeur_URL_ . 'List_Ramassage';
$get = static fn (string $key): string => is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
$search = mb_substr($get('q'), 0, 120);
$status = mb_substr($get('statu'), 0, 255);
$dateFilter = static function (string $value): string {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) return '';
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $value : '';
};
$from = $dateFilter($get('du'));
$until = $dateFilter($get('au'));
$filters = array_filter(['q' => $search, 'statu' => $status, 'du' => $from, 'au' => $until]);
$options = array_map(static fn (array $state): string => $state[0], SELLER_PICKUP_TRACKING_STATES);
if (in_array('other', array_column($tracking['requests'], 'state'), true)) $options['other'] = 'Autres états';
if ($status !== '' && !isset($options[$status]) && in_array($status, array_column($tracking['requests'], 'statu'), true)) {
    $options[$status] = $status;
}

$needle = valimexCityKey($search);
$filtered = array_values(array_filter($tracking['requests'], static function (array $request) use ($status, $needle, $from, $until): bool {
    $day = substr($request['creation_date'], 0, 10);
    return ($status === '' || $request['state'] === $status || $request['statu'] === $status)
        && ($from === '' || $day >= $from) && ($until === '' || $day <= $until)
        && ($needle === '' || str_contains(valimexCityKey(htmlspecialchars_decode(
            $request['ramassage_id'] . ' ' . $request['vendeur_ville'] . ' ' . $request['vendeur_adresse'],
            ENT_QUOTES
        )), $needle));
}));
$limit = 12;
$pages = max(1, (int) ceil(count($filtered) / $limit));
$page = min($pages, max(1, (int) $get('page')));
$rows = array_slice($filtered, ($page - 1) * $limit, $limit);
$pageUrl = static fn (int $number): string => $listUrl . '?' . http_build_query($filters + ['page' => $number]);
$indicators = [
    ['Demandes totales', 'list-details', 'info'],
    ['Colis concernés', 'package', 'info'],
    ['Colis ramassés', 'circle-check', 'success'],
    ['Colis en attente', 'clock', 'pending'],
];
?>
<!doctype html>
<html lang="fr" class="valimex-seller light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/seller-pickup.css?v=2">
</head>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php include 'includes/Menu.php'; ?>
            <div class="layout-page">
                <?php include 'includes/Navbar.php'; ?>
                <div class="content-wrapper">
                    <main class="flex-grow-1 container-fluid container-p-y seller-pickup-tracking">
                        <nav class="pickup-page-nav" aria-label="Pages de ramassage">
                            <a href="<?= parcelText(Vendeur_URL_ . 'Nouvelle_Ramassage_Colis') ?>"><i class="ti ti-truck-loading" aria-hidden="true"></i>Nouvelle demande</a>
                            <span class="pickup-page-current" aria-current="page"><i class="ti ti-list-details" aria-hidden="true"></i>Liste des demandes</span>
                        </nav>
                        <dl class="pickup-overview" aria-label="Indicateurs de tous les ramassages">
                            <?php foreach ($indicators as $index => [$label, $icon, $tone]): ?>
                                <div class="card pickup-indicator">
                                    <span class="pickup-tone" data-tone="<?= $tone ?>"><i class="ti ti-<?= $icon ?>" aria-hidden="true"></i></span>
                                    <div><dt><?= $label ?></dt><dd><?= number_format($tracking['totals'][$index], 0, ',', ' ') ?></dd></div>
                                </div>
                            <?php endforeach; ?>
                        </dl>
                        <p class="pickup-overview-note">Indicateurs sur toutes les demandes. Les compteurs de colis excluent les demandes de ramassage de stock.</p>
                        <section class="card pickup-filter-card" aria-labelledby="pickup-filters-title">
                            <h2 id="pickup-filters-title"><i class="ti ti-adjustments" aria-hidden="true"></i> Rechercher une demande</h2>
                            <form class="pickup-filter-fields" action="<?= parcelText($listUrl) ?>" method="get">
                                <div><label class="form-label" for="pickup-q">Référence, ville ou adresse</label>
                                    <input class="form-control" type="search" id="pickup-q" name="q" maxlength="120" value="<?= parcelText($search) ?>"></div>
                                <div><label class="form-label" for="pickup-status">Statut</label>
                                    <select class="form-select" name="statu" id="pickup-status">
                                        <option value="">Tous les statuts</option>
                                        <?php foreach ($options as $key => $label): ?>
                                            <option value="<?= parcelText($key) ?>" <?= $key === $status ? 'selected' : '' ?>><?= parcelText($label) ?></option>
                                        <?php endforeach; ?>
                                    </select></div>
                                <div><label class="form-label" for="pickup-from">Du</label>
                                    <input class="form-control" type="date" name="du" id="pickup-from" value="<?= $from ?>"></div>
                                <div><label class="form-label" for="pickup-until">Au</label>
                                    <input class="form-control" type="date" name="au" id="pickup-until" value="<?= $until ?>"></div>
                                <div class="pickup-filter-actions">
                                    <button class="btn btn-primary" type="submit"><i class="ti ti-filter" aria-hidden="true"></i> Filtrer</button>
                                    <?php if ($filters): ?><a class="btn" href="<?= parcelText($listUrl) ?>">Réinitialiser</a><?php endif; ?>
                                </div>
                            </form>
                        </section>
                        <section class="card pickup-results" aria-labelledby="pickup-results-title">
                            <div class="pickup-results-heading">
                                <h2 id="pickup-results-title">Demandes de ramassage</h2>
                                <span><?= count($filtered) ?> résultat<?= count($filtered) > 1 ? 's' : '' ?></span>
                            </div>
                            <?php if (!$rows): ?>
                                <p class="pickup-tracking-empty"><i class="ti ti-truck-loading" aria-hidden="true"></i>
                                    <?= $filters ? 'Aucune demande ne correspond aux filtres.' : 'Vos demandes apparaîtront ici après leur enregistrement.' ?></p>
                            <?php else: ?>
                                <div class="pickup-results-columns" aria-hidden="true">
                                    <span>Référence et date</span><span>Ville et adresse</span><span>Colis</span><span>Ramassés</span><span>En attente</span><span>Statut</span><span></span>
                                </div>
                                <ul class="pickup-result-list">
                                    <?php foreach ($rows as $request): ?>
                                        <li class="pickup-result">
                                            <div class="pickup-result-ref"><strong><?= parcelText($request['ramassage_id']) ?></strong>
                                                <time datetime="<?= parcelText($request['creation_date']) ?>"><?= (new DateTimeImmutable($request['creation_date']))->format('d/m/Y à H:i') ?></time>
                                                <?php if ($request['type'] === 'Stock'): ?><small>Ramassage de stock</small><?php endif; ?>
                                            </div>
                                            <div class="pickup-result-address"><strong><?= parcelText(htmlspecialchars_decode($request['vendeur_ville'], ENT_QUOTES)) ?></strong>
                                                <span><?= parcelText(htmlspecialchars_decode($request['vendeur_adresse'], ENT_QUOTES)) ?></span></div>
                                            <?php foreach (['total' => 'Colis', 'picked' => 'Ramassés', 'waiting' => 'En attente'] as $key => $label): ?>
                                                <div class="pickup-result-metric">
                                                    <span class="pickup-result-metric-label"><?= $label ?></span>
                                                    <strong><?= $request['type'] === 'Stock' ? '—' : $request[$key] ?></strong>
                                                </div>
                                            <?php endforeach; ?>
                                            <div class="pickup-result-status">
                                                <span class="pickup-tone" data-tone="<?= $request['tone'] ?>"><i class="ti ti-<?= $request['icon'] ?>" aria-hidden="true"></i><?= parcelText($request['label']) ?></span>
                                                <?php if ($request['date_ramassage'] && in_array($request['statu'], ['Reporté', 'Ramassage Reporté'], true)): ?>
                                                    <small>Prévu le <?= (new DateTimeImmutable($request['date_ramassage']))->format('d/m/Y') ?></small>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (valimexCanRoute('seller', 'Detail_Ramassage')): ?>
                                                <a class="btn pickup-result-link" href="<?= parcelText(Vendeur_URL_ . 'Detail_Ramassage?id=' . rawurlencode($request['ramassage_id'])) ?>"
                                                    aria-label="<?= parcelText('Détails de ' . $request['ramassage_id']) ?>">Détails <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php if ($pages > 1): ?>
                                    <nav class="pickup-pagination" aria-label="Pages de résultats">
                                        <?php if ($page > 1): ?><a class="btn" href="<?= parcelText($pageUrl($page - 1)) ?>">Précédent</a><?php endif; ?>
                                        <span>Page <?= $page ?> sur <?= $pages ?></span>
                                        <?php if ($page < $pages): ?><a class="btn" href="<?= parcelText($pageUrl($page + 1)) ?>">Suivant</a><?php endif; ?>
                                    </nav>
                                <?php endif; ?>
                            <?php endif; ?>
                        </section>
                    </main>
                    <?php include 'includes/Footer.php'; ?>
                    <div class="content-backdrop fade"></div>
                </div>
                <!-- Content wrapper -->
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
        <div class="drag-target"></div>
    </div>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
</body>

</html>
