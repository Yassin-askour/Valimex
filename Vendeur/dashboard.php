<?php
require 'Config/config.php';
require 'operations/verify.php';
if (valimexManagedAccess('seller')) {
    $workspaceRole = 'seller';
    $workspaceTitle = 'Tableau de bord';
    $managedSection = 'home';
    $workspaceView = __DIR__ . '/../Config/Managed_Portal_View.php';
    require __DIR__ . '/../Config/Portal_Workspace.php';
    exit;
}

require __DIR__ . '/includes/Dashboard_Data.php';

$periods = [7 => '7 derniers jours', 30 => '30 derniers jours', 90 => '90 derniers jours', 365 => '12 derniers mois'];
$requestedDays = filter_input(INPUT_GET, 'jours', FILTER_VALIDATE_INT);
$days = isset($periods[$requestedDays]) ? $requestedDays : 30;

try {
    $today = new DateTimeImmutable($pdo->query('SELECT CURRENT_DATE')->fetchColumn());
    $dashboard = sellerDashboardData($pdo, (int) $user_id, $today, $days);
    $catalog = parcelCatalog()['statuses'];
} catch (PDOException $error) {
    error_log('VALIMEX seller dashboard query failed: ' . $error->getMessage());
    http_response_code(503);
    $dashboard = null;
}

if ($dashboard !== null) {
    $counts = $dashboard['current'];
    $metrics = sellerDashboardMetrics($counts);
    $previousMetrics = sellerDashboardMetrics($dashboard['prior']);
    $metricCards = [
        ['total', 'Colis total', 'ti-package', 'brand'],
        ['delivered', 'Livrés', 'ti-truck', 'success'],
        ['waiting', 'En attente', 'ti-clock', 'warning'],
        ['cancelled', 'Annulés', 'ti-circle-x', 'danger'],
    ];
    $distribution = [];
    $stops = [];
    $cursor = 0;
    foreach ($catalog as $code => $state) {
        if (empty($counts[$code])) {
            continue;
        }
        $count = (int) $counts[$code];
        $state['code'] = $code;
        $state['series_color'] = match ($code) {
            'created' => 'var(--seller-chart-created)',
            'out_for_delivery' => 'var(--seller-chart-transit)',
            'pickup_requested' => 'var(--seller-chart-waiting)',
            'delivered' => 'var(--seller-chart-delivered)',
            default => $state['chart_color'],
        };
        $ratio = $count * 100 / $metrics['total'];
        $end = $cursor + $ratio;
        $stops[] = sprintf('%s %.6F%% %.6F%%', $state['series_color'], $cursor, $end);
        $cursor = $end;
        $distribution[] = [$state, $count, $ratio];
    }
    usort($distribution, static fn (array $a, array $b): int => $b[1] <=> $a[1]);
    $renderLegend = static function (array $items): void {
        foreach ($items as [$state, $count, $ratio]): ?>
            <li data-status="<?= parcelText($state['code']) ?>" data-count="<?= $count ?>">
                <span class="seller-chart-dot" style="--seller-series: <?= parcelText($state['series_color']) ?>"></span>
                <a href="List_Colis?statu=<?= rawurlencode($state['code']) ?>"><?= parcelText($state['label']) ?></a>
                <strong><?= $count ?></strong><small><?= number_format($ratio, 0, ',', ' ') ?> %</small>
            </li>
        <?php endforeach;
    };
    $attention = (int) ($counts['delivery_issue'] ?? 0);
    $rescheduled = (int) ($counts['postponed'] ?? 0);
    $waitingReturns = (int) ($counts['return_received'] ?? 0);
    $pickup = $dashboard['pickup'];
}

$dashboardToolbar = static function () use ($dashboard, $periods, $days): void {
    ?>
    <div class="seller-dashboard-actions">
        <?php if (valimexCanRoute('seller', 'Nouvelle_Colis')): ?>
            <a class="btn btn-primary seller-page-action" href="Nouvelle_Colis"><i class="ti ti-plus" aria-hidden="true"></i> Ajouter un colis</a>
        <?php endif; ?>
        <div class="dropdown">
            <button class="btn seller-period-button dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Période : <?= parcelText($periods[$days]) ?>">
                <i class="ti ti-calendar" aria-hidden="true"></i>
                <?php if ($dashboard !== null): ?>
                    <?= parcelText(sellerDashboardDate($dashboard['start']->format('Y-m-d')) . ' – ' . sellerDashboardDate($dashboard['end']->modify('-1 day')->format('Y-m-d'))) ?>
                <?php else: ?>
                    <?= parcelText($periods[$days]) ?>
                <?php endif; ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <?php foreach ($periods as $value => $label): ?>
                    <li><a href="?jours=<?= $value ?>" class="dropdown-item<?= $days === $value ? ' active' : '' ?>"<?= $days === $value ? ' aria-current="true"' : '' ?>><?= parcelText($label) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php
};
?>
<!doctype html>
<html lang="fr" class="valimex-seller light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-default" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/apex-charts/apex-charts.css">
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/valimex-dashboard.css?v=3">
    <script defer src="<?= Cdn_URL_ ?>assets/vendor/libs/apex-charts/apexcharts.js"></script>
    <script defer src="<?= Cdn_URL_ ?>assets/js/valimex-dashboard.js?v=2"></script>
</head>
<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php include 'includes/Menu.php'; ?>
            <div class="layout-page">
                <?php include 'includes/Navbar.php'; ?>
                <main class="content-wrapper" id="seller-main">
                    <div class="flex-grow-1 container-p-y container-fluid seller-dashboard">
                        <?php if ($dashboard === null): ?>
                            <div class="card seller-dashboard-empty" role="alert">
                                <p>Les données du tableau de bord sont momentanément indisponibles.</p>
                                <a class="btn btn-outline-primary" href="?jours=<?= $days ?>">Réessayer</a>
                            </div>
                        <?php else: ?>
                            <div class="seller-metric-grid">
                                <?php foreach ($metricCards as [$key, $label, $icon, $tone]):
                                    $value = $metrics[$key];
                                    $previous = $previousMetrics[$key];
                                    $change = $previous > 0 ? (int) round(($value - $previous) * 100 / $previous) : null;
                                    ?>
                                    <section class="card seller-metric-card" data-metric="<?= $key ?>">
                                        <span class="seller-metric-icon seller-metric-<?= $tone ?>"><i class="ti <?= $icon ?>" aria-hidden="true"></i></span>
                                        <div class="seller-metric-content">
                                            <h2><?= $label ?></h2>
                                            <div class="seller-metric-value">
                                                <strong><?= number_format($value, 0, ',', ' ') ?></strong>
                                                <?php if ($change !== null): ?>
                                                    <span class="seller-metric-change seller-metric-<?= $tone ?>"><?= ($change > 0 ? '+' : '') . $change ?> %</span>
                                                <?php endif; ?>
                                            </div>
                                            <p><?= $change !== null ? 'vs. période précédente' : ($previous === 0 && $value > 0 ? '0 en période précédente' : 'Sur la période sélectionnée') ?></p>
                                        </div>
                                    </section>
                                <?php endforeach; ?>
                            </div>
                            <div class="seller-insights">
                                <section class="card seller-dashboard-panel" aria-labelledby="seller-activity-title">
                                    <div class="seller-panel-heading">
                                        <i class="ti ti-trending-up" aria-hidden="true"></i>
                                        <div><h2 id="seller-activity-title">Activité des colis</h2><p>Créations et livraisons sur la période.</p></div>
                                    </div>
                                    <?php if ($metrics['total'] > 0): ?>
                                        <div class="seller-chart-key"><span>Colis créés</span><span>Colis livrés</span></div>
                                        <div id="seller-activity-chart" aria-hidden="true"><p class="seller-chart-loading" hidden>Chargement du graphique…</p></div>
                                        <script type="application/json" id="seller-activity-data"><?= json_encode($dashboard['activity'], JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
                                        <details class="seller-chart-data">
                                            <summary>Données du graphique</summary>
                                            <table class="table table-sm">
                                                <thead><tr><th scope="col">Dates</th><th scope="col">Créés</th><th scope="col">Livrés</th></tr></thead>
                                                <tbody><?php foreach ($dashboard['activity'] as [$label, $creates, $deliveries]): ?>
                                                    <tr><th scope="row"><?= parcelText($label) ?></th><td><?= $creates ?></td><td><?= $deliveries ?></td></tr>
                                                <?php endforeach; ?></tbody>
                                            </table>
                                        </details>
                                    <?php else: ?>
                                        <p class="seller-dashboard-empty">Aucun colis créé sur cette période.</p>
                                    <?php endif; ?>
                                </section>
                                <section class="card seller-dashboard-panel" aria-labelledby="seller-distribution-title">
                                    <div class="seller-panel-heading">
                                        <i class="ti ti-chart-donut" aria-hidden="true"></i>
                                        <div><h2 id="seller-distribution-title">Répartition des statuts</h2><p>État actuel des colis créés sur la période.</p></div>
                                    </div>
                                    <?php if ($distribution): ?>
                                        <div class="seller-distribution">
                                            <div class="seller-donut" aria-hidden="true" style="--seller-donut-stops: <?= parcelText(implode(', ', $stops)) ?>">
                                                <span><strong><?= $metrics['total'] ?></strong> colis</span>
                                            </div>
                                            <div class="seller-distribution-labels">
                                                <ul class="seller-distribution-key" aria-label="Statuts et nombre de colis">
                                                    <?php $renderLegend(array_slice($distribution, 0, 5)); ?>
                                                </ul>
                                                <?php if (count($distribution) > 5): ?>
                                                    <details class="seller-distribution-more">
                                                        <summary><?= count($distribution) - 5 ?> autres statuts</summary>
                                                        <ul class="seller-distribution-key"><?php $renderLegend(array_slice($distribution, 5)); ?></ul>
                                                    </details>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <p class="seller-dashboard-empty">Aucun statut à afficher.</p>
                                    <?php endif; ?>
                                </section>
                                <section class="card seller-dashboard-panel seller-focus-panel" aria-labelledby="seller-focus-title">
                                    <div class="seller-panel-heading">
                                        <i class="ti <?= $pickup ? 'ti-truck' : 'ti-clipboard-list' ?>" aria-hidden="true"></i>
                                        <div><h2 id="seller-focus-title"><?= $pickup ? 'Prochain ramassage' : 'À suivre' ?></h2><p><?= $pickup ? 'Ramassage prévu chez vous.' : 'Colis à suivre sur la période.' ?></p></div>
                                    </div>
                                    <?php if ($pickup): ?>
                                        <ul class="seller-focus-list">
                                            <li><i class="ti ti-calendar" aria-hidden="true"></i><?= parcelText(sellerDashboardDate($pickup['date_ramassage'])) ?></li>
                                            <li><i class="ti ti-map-pin" aria-hidden="true"></i><?= parcelText($pickup['vendeur_ville']) ?></li>
                                        </ul>
                                        <a class="btn btn-label-primary" href="Detail_Ramassage?id=<?= rawurlencode($pickup['ramassage_id']) ?>">Voir le ramassage <i class="ti ti-arrow-right" aria-hidden="true"></i></a>
                                    <?php elseif ($metrics['total'] > 0): ?>
                                        <ul class="seller-focus-list">
                                            <?php foreach ([['ti-alert-circle', 'Incidents livraison', 'delivery_issue', $attention], ['ti-calendar-clock', 'Livraisons reportées', 'postponed', $rescheduled], ['ti-arrow-back-up', 'Retours reçus', 'return_received', $waitingReturns]] as [$icon, $label, $code, $count]): ?>
                                                <li><i class="ti <?= $icon ?>" aria-hidden="true"></i><a href="List_Colis?statu=<?= $code ?>"><?= $label ?></a><strong><?= $count ?></strong></li>
                                            <?php endforeach; ?>
                                        </ul>
                                        <a class="btn btn-label-primary" href="List_Ramassage">Voir les ramassages <i class="ti ti-arrow-right" aria-hidden="true"></i></a>
                                    <?php else: ?>
                                        <p class="seller-dashboard-empty">Aucun colis à suivre.</p>
                                        <a class="btn btn-label-primary" href="List_Ramassage">Voir les ramassages <i class="ti ti-arrow-right" aria-hidden="true"></i></a>
                                    <?php endif; ?>
                                </section>
                            </div>
                            <section class="card seller-dashboard-panel seller-recent" aria-labelledby="seller-recent-title">
                                <div class="seller-panel-heading">
                                    <i class="ti ti-box-seam" aria-hidden="true"></i>
                                    <div><h2 id="seller-recent-title">Derniers colis</h2><p>Les expéditions créées le plus récemment sur la période.</p></div>
                                    <a class="btn btn-outline-primary" href="List_Colis">Voir tous les colis <i class="ti ti-arrow-right" aria-hidden="true"></i></a>
                                </div>
                                <?php if ($dashboard['recent']): ?>
                                    <div class="table-responsive" tabindex="0" role="region" aria-labelledby="seller-recent-title">
                                        <table class="table seller-recent-table">
                                            <thead><tr><th scope="col">Référence</th><th scope="col">Destinataire</th><th scope="col">Ville</th><th scope="col">Statut</th><th scope="col">Dernière mise à jour</th></tr></thead>
                                            <tbody>
                                            <?php foreach ($dashboard['recent'] as $parcel): ?>
                                                <tr>
                                                    <th scope="row"><a href="Detail_Commande?id=<?= rawurlencode($parcel['tracking_code']) ?>"><?= parcelText($parcel['tracking_code']) ?></a></th>
                                                    <td><?= parcelText($parcel['client_name'] ?? '—') ?></td>
                                                    <td><i class="ti ti-map-pin" aria-hidden="true"></i> <?= parcelText($parcel['client_ville'] ?? '—') ?></td>
                                                    <td><?= sellerParcelStatusBadge($parcel['status_code'], $parcel['statut']) ?></td>
                                                    <td><?php $updated = new DateTimeImmutable($parcel['last_operation_date']); ?><time datetime="<?= $updated->format('Y-m-d\TH:i:s') ?>"><?= parcelText(sellerDashboardDate($updated->format('Y-m-d')) . ' à ' . $updated->format('H:i')) ?></time></td>
                                                </tr>
                                            <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="seller-dashboard-empty">Aucun colis sur cette période.
                                        <?php if (valimexCanRoute('seller', 'Nouvelle_Colis')): ?><a href="Nouvelle_Colis">Ajouter un colis</a><?php endif; ?>
                                    </p>
                                <?php endif; ?>
                            </section>
                        <?php endif; ?>
                    </div>
                    <?php include 'includes/Footer.php'; ?>
                    <div class="content-backdrop fade"></div>
                </main>
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
        <div class="drag-target"></div>
    </div>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
</body>
</html>
