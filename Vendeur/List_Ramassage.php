<?php
require __DIR__ . '/Config/config.php';
require __DIR__ . '/operations/verify.php';
require __DIR__ . '/includes/Parcel_Pickup_Tracking.php';
require_once __DIR__ . '/includes/Parcel_Pickup_Management.php';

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
$sortOptions = ['recent' => 'Date récente', 'ancien' => 'Date ancienne', 'maj' => 'Dernière mise à jour', 'reference' => 'Référence'];
$sort = isset($sortOptions[$get('tri')]) ? $get('tri') : 'recent';
$filters = array_filter(['q' => $search, 'statu' => $status, 'du' => $from, 'au' => $until, 'tri' => $sort === 'recent' ? '' : $sort]);
$options = array_map(static fn (array $state): string => $state[0], SELLER_PICKUP_TRACKING_STATES);
if (in_array('other', array_column($tracking['requests'], 'state'), true)) $options['other'] = 'Autres états';
if ($status !== '' && !isset($options[$status]) && in_array($status, array_column($tracking['requests'], 'statu'), true)) {
    $options[$status] = $status;
}

$needle = valimexCityKey($search);
$filtered = array_values(array_filter($tracking['requests'], static function (array $request) use ($status, $needle, $from, $until): bool {
    $day = substr($request['creation_date'], 0, 10);
    return ($status === 'deleted' ? $request['state'] === 'deleted' : $request['state'] !== 'deleted')
        && ($status === '' || $request['state'] === $status || $request['statu'] === $status)
        && ($from === '' || $day >= $from) && ($until === '' || $day <= $until)
        && ($needle === '' || str_contains(valimexCityKey(htmlspecialchars_decode(
            $request['ramassage_id'] . ' ' . $request['vendeur_ville'] . ' ' . $request['vendeur_adresse'],
            ENT_QUOTES
        )), $needle));
}));
if ($sort !== 'recent') {
    usort($filtered, static fn (array $a, array $b): int => match ($sort) {
        'ancien' => [$a['creation_date'], $a['id']] <=> [$b['creation_date'], $b['id']],
        'maj' => [$b['last_uptade'], $b['id']] <=> [$a['last_uptade'], $a['id']],
        'reference' => strnatcasecmp($a['ramassage_id'], $b['ramassage_id']) ?: ($a['id'] <=> $b['id']),
    });
}
$limit = 12;
$pages = max(1, (int) ceil(count($filtered) / $limit));
$page = min($pages, max(1, (int) $get('page')));
$rows = array_slice($filtered, ($page - 1) * $limit, $limit);
$pageUrl = static fn (int $number): string => $listUrl . '?' . http_build_query($filters + ['page' => $number]);
$returnFilters = $filters + ($page > 1 ? ['page' => $page] : []);
$actionUrl = static fn (string $action, string $reference): string =>
    $listUrl . '?' . http_build_query($returnFilters + [$action => $reference]) . '#demande-ramassage';
$mayManage = !valimexVendorViewing() && valimexCanRoute('seller', SELLER_PICKUP_MANAGE_ROUTE, 'POST');
$mayReadDetails = valimexCanRoute('seller', 'Detail_Ramassage');
$mayReadPdf = valimexCanRoute('seller', 'operations/Get/Bon_Ramassage');
if (valimexCanRoute('seller', 'Nouvelle_Ramassage_Colis')) {
    $parcelEntryToolbar = static function (): void { ?>
        <a class="btn btn-primary d-inline-flex align-items-center gap-2" href="<?= parcelText(Vendeur_URL_ . 'Nouvelle_Ramassage_Colis') ?>"><i class="ti ti-truck-loading" aria-hidden="true"></i> Nouvelle demande</a>
    <?php };
}
$flash = $_SESSION['seller_pickup_list_flash'] ?? null;
unset($_SESSION['seller_pickup_list_flash']);
$panel = $bon = null;
foreach (['suivi', 'modifier', 'supprimer', 'restaurer'] as $key) {
    if ($get($key) !== '') {
        $panel = $key;
        $bon = sellerPickupBon($pdo, (int) $user_id, $get($key));
        break;
    }
}
if ($panel && (!$bon || ($panel !== 'suivi' && (!$mayManage ||
    !($panel === 'restaurer' ? sellerPickupMayRestore($bon) : sellerPickupMayManage($bon)))))) {
    $flash ??= ['error', 'La demande est introuvable ou ne permet plus cette action.'];
    $panel = null;
}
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
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/seller-pickup.css?v=3">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/seller-pickup-list.css?v=1">
</head>

<body class="seller-pickup-list-page">
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php include 'includes/Menu.php'; ?>
            <div class="layout-page">
                <?php include 'includes/Navbar.php'; ?>
                <div class="content-wrapper">
                    <main class="flex-grow-1 container-fluid container-p-y seller-pickup-tracking seller-pickup-list">
                        <dl class="pickup-overview" aria-label="Indicateurs de tous les ramassages">
                            <?php foreach ($indicators as $index => [$label, $icon, $tone]): ?>
                                <div class="card pickup-indicator">
                                    <span class="pickup-tone" data-tone="<?= $tone ?>"><i class="ti ti-<?= $icon ?>" aria-hidden="true"></i></span>
                                    <div><dt><?= $label ?></dt><dd><?= number_format($tracking['totals'][$index], 0, ',', ' ') ?></dd></div>
                                </div>
                            <?php endforeach; ?>
                        </dl>
                        <p class="pickup-overview-note">Indicateurs hors demandes supprimées. Les compteurs de colis excluent les demandes de stock.</p>
                        <?php if ($flash && !$panel): ?>
                            <div class="pickup-list-feedback" data-state="<?= $flash[0] ?>" role="<?= $flash[0] === 'error' ? 'alert' : 'status' ?>"><?= parcelText($flash[1]) ?></div>
                        <?php endif; ?>
                        <?php if ($panel): require __DIR__ . '/includes/Parcel_Pickup_List_Panel.php'; endif; ?>
                        <section class="card pickup-filter-card" aria-labelledby="pickup-filters-title">
                            <h2 id="pickup-filters-title"><i class="ti ti-adjustments" aria-hidden="true"></i> Rechercher une demande</h2>
                            <form class="pickup-filter-fields" action="<?= parcelText($listUrl) ?>" method="get">
                                <div><label class="form-label" for="pickup-q">Référence, ville ou adresse</label>
                                    <input class="form-control" type="search" id="pickup-q" name="q" maxlength="120" value="<?= parcelText($search) ?>"></div>
                                <div class="pickup-filter-status"><label class="form-label" for="pickup-status">Statut</label>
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
                                <div class="pickup-filter-sort"><label class="form-label" for="pickup-sort">Tri</label>
                                    <select class="form-select" name="tri" id="pickup-sort">
                                        <?php foreach ($sortOptions as $key => $label): ?>
                                            <option value="<?= $key ?>" <?= $key === $sort ? 'selected' : '' ?>><?= $label ?></option>
                                        <?php endforeach; ?>
                                    </select></div>
                                <div class="pickup-filter-actions">
                                    <button class="btn btn-primary" type="submit"><i class="ti ti-filter" aria-hidden="true"></i> Filtrer</button>
                                    <?php if ($filters): ?><a class="btn" href="<?= parcelText($listUrl) ?>">Réinitialiser</a><?php endif; ?>
                                </div>
                            </form>
                        </section>
                        <section class="card pickup-results" aria-labelledby="pickup-results-title">
                            <div class="pickup-results-heading">
                                <h2 id="pickup-results-title"><?= $status === 'deleted' ? 'Demandes supprimées' : 'Demandes de ramassage' ?></h2>
                                <span><?= count($filtered) ?> résultat<?= count($filtered) > 1 ? 's' : '' ?></span>
                            </div>
                            <?php if (!$rows): ?>
                                <p class="pickup-tracking-empty"><i class="ti ti-truck-loading" aria-hidden="true"></i>
                                    <?= $filters ? 'Aucune demande ne correspond aux filtres.' : 'Vos demandes apparaîtront ici après leur enregistrement.' ?></p>
                            <?php else: ?>
                                <div class="seller-table-scroll pickup-table-region" aria-labelledby="pickup-results-title">
                                <table class="pickup-list-table" role="table" aria-labelledby="pickup-results-title">
                                    <thead role="rowgroup"><tr role="row">
                                        <th scope="col" role="columnheader">Référence</th>
                                        <th scope="col" role="columnheader">Date</th>
                                        <th scope="col" role="columnheader">Lieu de ramassage</th>
                                        <th scope="col" role="columnheader">Colis / stock</th>
                                        <th scope="col" role="columnheader">Statut</th>
                                        <th scope="col" role="columnheader">Dernière mise à jour</th>
                                        <th scope="col" role="columnheader">Actions</th>
                                    </tr></thead>
                                    <tbody role="rowgroup">
                                    <?php foreach ($rows as $request): ?>
                                        <?php
                                        $reference = $request['ramassage_id'];
                                        $stock = $request['type'] === 'Stock';
                                        $actions = [];
                                        if ($mayReadDetails) $actions[] = ['Détails', 'eye', Vendeur_URL_ . 'Detail_Ramassage?id=' . rawurlencode($reference)];
                                        $actions[] = ['Suivi', 'history', $actionUrl('suivi', $reference)];
                                        if ($mayReadPdf) $actions[] = ['PDF', 'file-type-pdf', Vendeur_URL_ . 'operations/Get/Bon_Ramassage?id=' . rawurlencode($reference)];
                                        if ($mayManage && $request['state'] === 'waiting' && sellerPickupMayManage($request)) {
                                            $actions[] = ['Modifier', 'pencil', $actionUrl('modifier', $reference)];
                                            $actions[] = ['Supprimer', 'trash', $actionUrl('supprimer', $reference)];
                                        }
                                        if ($mayManage && sellerPickupMayRestore($request)) {
                                            $actions[] = ['Restaurer', 'rotate', $actionUrl('restaurer', $reference)];
                                        }
                                        ?>
                                        <tr role="row">
                                            <th scope="row" role="rowheader" class="pickup-list-reference">
                                                <span class="pickup-mobile-label" aria-hidden="true">Référence</span>
                                                <?= parcelText($reference) ?>
                                                <div><span class="pickup-type" data-type="<?= $stock ? 'stock' : 'parcel' ?>">
                                                    <i class="ti ti-<?= $stock ? 'building-warehouse' : 'package' ?>" aria-hidden="true"></i>
                                                    <?= $stock ? 'Stock' : 'Colis' ?>
                                                </span></div>
                                            </th>
                                            <td role="cell"><span class="pickup-mobile-label" aria-hidden="true">Date</span>
                                                <time datetime="<?= parcelText(str_replace(' ', 'T', $request['creation_date'])) ?>"><?= sellerPickupBonDate($request['creation_date']) ?></time></td>
                                            <td role="cell"><span class="pickup-mobile-label" aria-hidden="true">Lieu</span>
                                                <strong><?= parcelText(sellerPickupBonText($request['vendeur_ville'])) ?></strong>
                                                <small><?= parcelText(sellerPickupBonText($request['vendeur_adresse'])) ?></small></td>
                                            <td role="cell"><span class="pickup-mobile-label" aria-hidden="true"><?= $stock ? 'Stock' : 'Colis' ?></span>
                                                <strong><?= (int) $request['colis_number'] ?></strong>
                                                <?php if ($stock): ?><small><?= (int) $request['quantite'] ?> unité(s)</small>
                                                <?php elseif ($request['state'] !== 'deleted'): ?><small><?= $request['picked'] ?> ramassé(s) · <?= $request['waiting'] ?> en attente</small><?php endif; ?>
                                            </td>
                                            <td role="cell"><span class="pickup-mobile-label" aria-hidden="true">Statut</span>
                                                <span class="pickup-tone" data-tone="<?= $request['tone'] ?>"><i class="ti ti-<?= $request['icon'] ?>" aria-hidden="true"></i><?= parcelText($request['label']) ?></span>
                                                <?php if ($request['date_ramassage'] && in_array($request['statu'], ['Reporté', 'Ramassage Reporté'], true)): ?>
                                                    <small>Prévu le <?= sellerPickupBonDate($request['date_ramassage'], false) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td role="cell"><span class="pickup-mobile-label" aria-hidden="true">Dernière mise à jour</span>
                                                <time datetime="<?= parcelText(str_replace(' ', 'T', $request['last_uptade'])) ?>"><?= sellerPickupBonDate($request['last_uptade']) ?></time></td>
                                            <td role="cell" class="pickup-list-actions-cell"><span class="pickup-mobile-label" aria-hidden="true">Actions</span>
                                                <div class="pickup-list-actions">
                                                    <?php foreach ($actions as [$label, $icon, $href]): ?>
                                                        <a class="pickup-icon-action<?= $label === 'Supprimer' ? ' pickup-icon-danger' : '' ?>" href="<?= parcelText($href) ?>"
                                                            data-tooltip="<?= $label ?>" aria-label="<?= parcelText($label . ' · ' . $reference) ?>">
                                                            <i class="ti ti-<?= $icon ?>" aria-hidden="true"></i>
                                                        </a>
                                                    <?php endforeach; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                                </div>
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
