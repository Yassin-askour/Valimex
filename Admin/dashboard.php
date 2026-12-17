<?php
require __DIR__ . '/Config/config.php';
require __DIR__ . '/operations/verify.php';

if (valimexManagedAccess('admin')) {
    $workspaceRole = 'admin';
    $workspaceTitle = 'Tableau de bord';
    $managedSection = 'home';
    $workspaceView = __DIR__ . '/../Config/Managed_Portal_View.php';
    require __DIR__ . '/../Config/Portal_Workspace.php';
    exit;
}

$totals = $pdo->query("SELECT COUNT(*) AS total,
    COALESCE(SUM(status_code = 'delivered'), 0) AS delivered,
    COALESCE(SUM(status_code IN ('at_hub','out_for_delivery','delivery_issue','postponed')), 0) AS in_progress,
    COALESCE(SUM(status_code IN ('returned','refused','cancelled')), 0) AS ended,
    COALESCE(SUM(CASE WHEN status_code = 'delivered' THEN prix ELSE 0 END), 0) AS delivered_amount
    FROM active_expeditions")->fetch(PDO::FETCH_ASSOC);
$activeCouriers = (int) $pdo->query("SELECT COUNT(*) FROM livreurs WHERE statut = 'Active'")->fetchColumn();
$activeSellers = (int) $pdo->query("SELECT COUNT(*) FROM vendeurs WHERE statut_compte = 'actif'")->fetchColumn();
$openTickets = (int) $pdo->query("SELECT COUNT(*) FROM tickets WHERE statut != 'Réclamation traitée'")->fetchColumn();

$today = new DateTimeImmutable((string) $pdo->query('SELECT CURRENT_DATE()')->fetchColumn());
$monthStart = $today->modify('first day of this month');
$months = filter_input(INPUT_GET, 'mois', FILTER_VALIDATE_INT);
$months = in_array($months, [3, 6, 12], true) ? $months : 6;
$periodStart = $monthStart->modify('-' . ($months - 1) . ' months');
$activityPeriods = ['jour' => 'Aujourd’hui', '7' => '7 derniers jours', '30' => '30 derniers jours'];
$activity = $_GET['activite'] ?? 'jour';
$activity = is_string($activity) && isset($activityPeriods[$activity]) ? $activity : 'jour';
$days = $activity === 'jour' ? 1 : (int) $activity;
$activityStart = $today->modify('-' . ($days - 1) . ' days')->format('Y-m-d');
$activityEnd = $today->modify('+1 day')->format('Y-m-d');

$chartQuery = $pdo->prepare("SELECT DATE_FORMAT(creation_date, '%Y-%m') AS month,
    SUM(status_code = 'delivered') AS delivered, SUM(status_code IN ('returned','refused')) AS returned
    FROM active_expeditions WHERE creation_date >= ? AND creation_date < ?
    GROUP BY DATE_FORMAT(creation_date, '%Y-%m')");
$chartQuery->execute([$periodStart->format('Y-m-d'), $monthStart->modify('+1 month')->format('Y-m-d')]);
$monthlyStats = $chartQuery->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
$monthFormatter = new IntlDateFormatter('fr_MA', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMM yy');
$chartMonths = $chartDelivered = $chartReturned = [];
for ($month = $periodStart; $month <= $monthStart; $month = $month->modify('+1 month')) {
    $result = $monthlyStats[$month->format('Y-m')] ?? [];
    $chartMonths[] = $monthFormatter->format($month) ?: $month->format('m/y');
    $chartDelivered[] = (int) ($result['delivered'] ?? 0);
    $chartReturned[] = (int) ($result['returned'] ?? 0);
}

$statusCounts = $pdo->query('SELECT status_code, COUNT(*) FROM active_expeditions GROUP BY status_code')->fetchAll(PDO::FETCH_KEY_PAIR);
$statusSummary = [];
foreach (parcelCatalog()['statuses'] as $code => $state) {
    if (!isset($statusCounts[$code])) continue;
    $statusSummary[] = ['label' => $state['label'], 'count' => (int) $statusCounts[$code], 'color' => $state['chart_color']];
}

$topZones = $pdo->query("SELECT COALESCE(MAX(z.name), MAX(NULLIF(e.zone_livraison, '')), CONCAT('Zone #', e.zone_livraison_id)) AS label,
    COUNT(*) AS total FROM active_expeditions e LEFT JOIN zones z ON z.id = e.zone_livraison_id
    WHERE e.zone_livraison_id > 0 OR NULLIF(e.zone_livraison, '') IS NOT NULL
    GROUP BY NULLIF(e.zone_livraison_id, 0),
        CASE WHEN COALESCE(e.zone_livraison_id, 0) = 0 THEN e.zone_livraison END
    ORDER BY total DESC, label LIMIT 5")->fetchAll();
$topCouriers = $pdo->query("SELECT COALESCE(MAX(l.nom_complet), NULLIF(MAX(e.livreur_name), ''), 'Livreur') AS label,
    COUNT(*) AS total FROM active_expeditions e LEFT JOIN livreurs l ON l.id = e.livreur_id
    WHERE e.status_code = 'delivered' AND e.livreur_id > 0 GROUP BY e.livreur_id ORDER BY total DESC, label LIMIT 5")->fetchAll();
$recentTickets = $pdo->query("SELECT t.sujet, t.statut, v.nom_store AS store
    FROM tickets t LEFT JOIN vendeurs v ON v.id = t.vendeur_id ORDER BY t.created_at DESC, t.id DESC LIMIT 5")->fetchAll();
$ticketColors = [
    'Nouvelle réclamation' => 'bg-label-warning',
    'Réponse de l’équipe' => 'bg-label-primary',
    "Réponse de l'équipe" => 'bg-label-primary',
    'Réclamation traitée' => 'bg-label-success',
    "En attente de réponse d'équipe" => 'bg-label-warning',
];

$activityQuery = $pdo->prepare('SELECT COUNT(*) FROM active_expeditions WHERE last_operation_date >= ? AND last_operation_date < ?');
$activityQuery->execute([$activityStart, $activityEnd]);
$activityCount = (int) $activityQuery->fetchColumn();
$pageSize = 10;
$pageCount = max(1, (int) ceil($activityCount / $pageSize));
$page = min($pageCount, max(1, (int) filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT)));
$activityQuery = $pdo->prepare("SELECT e.tracking_code, e.client_name, e.client_phone, e.client_ville, e.prix,
    e.status_code, e.statut, e.last_operation_date, COALESCE(v.nom_store, e.vendeur_name) AS store
    FROM active_expeditions e LEFT JOIN vendeurs v ON v.id = e.vendeur_id
    WHERE e.last_operation_date >= :start AND e.last_operation_date < :finish
    ORDER BY e.last_operation_date DESC, e.id DESC LIMIT :limit OFFSET :offset");
$activityQuery->bindValue(':start', $activityStart);
$activityQuery->bindValue(':finish', $activityEnd);
$activityQuery->bindValue(':limit', $pageSize, PDO::PARAM_INT);
$activityQuery->bindValue(':offset', ($page - 1) * $pageSize, PDO::PARAM_INT);
$activityQuery->execute();
$recentParcels = $activityQuery->fetchAll();

$formatCount = static fn (int $count): string => number_format($count, 0, ',', ' ');
$formatMoney = static fn ($amount): string => number_format((float) $amount, 2, ',', ' ');
$dashboardUrl = static fn (int $destination): string => '?' . http_build_query([
    'mois' => $months, 'activite' => $activity, 'page' => $destination,
]) . '#admin-activity';
$kpis = [
    ['Total colis', $formatCount((int) $totals['total']), 'ti-package', 'primary', ''],
    ['Livrés', $formatCount((int) $totals['delivered']), 'ti-circle-check', 'success', ''],
    ['En cours', $formatCount((int) $totals['in_progress']), 'ti-truck-delivery', 'warning', ''],
    ['Retournés, refusés ou annulés', $formatCount((int) $totals['ended']), 'ti-arrow-back-up', 'danger', ''],
    ['Montants des colis livrés', $formatMoney($totals['delivered_amount']), 'ti-cash', 'primary', 'MAD'],
    ['Livreurs actifs', $formatCount($activeCouriers), 'ti-motorbike', 'primary', ''],
    ['Vendeurs actifs', $formatCount($activeSellers), 'ti-building-store', 'primary', ''],
    ['Réclamations ouvertes', $formatCount($openTickets), 'ti-headset', 'warning', ''],
];
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-default" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tableau de bord — VALIMEX</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css">
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
    <script defer src="<?= Cdn_URL_ ?>assets/js/valimex-admin-dashboard.js?v=2"></script>
</head>
<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php include __DIR__ . '/includes/Menu.php'; ?>
            <div class="layout-page">
                <?php include __DIR__ . '/includes/Navbar.php'; ?>
                <div class="content-wrapper">
                    <main class="flex-grow-1 container-p-y container-fluid admin-dashboard" id="admin-content">
                        <div class="admin-dash-heading">
                            <div>
                                <h1>Tableau de bord</h1>
                                <p>Suivez les expéditions, les comptes et les réclamations VALIMEX.</p>
                            </div>
                            <div class="admin-quick-actions">
                                <a class="btn btn-outline-primary" href="Liste_Bon_Ramassage"><i class="ti ti-truck-loading me-1" aria-hidden="true"></i> Ramassages</a>
                                <a class="btn btn-primary" href="Ajouter_Colis"><i class="ti ti-plus me-1" aria-hidden="true"></i> Ajouter un colis</a>
                            </div>
                        </div>

                        <section class="admin-kpis" aria-label="Indicateurs de livraison et de gestion">
                            <?php foreach ($kpis as [$label, $value, $icon, $tone, $unit]): ?>
                                <article class="card admin-kpi">
                                    <i class="admin-kpi-icon bg-label-<?= $tone ?> ti <?= $icon ?>" aria-hidden="true"></i>
                                    <div>
                                        <h2><?= parcelText($label) ?></h2>
                                        <p class="admin-kpi-value"><?= parcelText($value) ?><?php if ($unit !== ''): ?> <small><?= $unit ?></small><?php endif; ?></p>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </section>

                        <div class="admin-dash-charts">
                            <section class="card" aria-labelledby="admin-evolution-title" id="admin-evolution">
                                <header class="card-header d-flex flex-wrap gap-2 align-items-start justify-content-between">
                                    <div class="admin-section-title">
                                        <i class="ti ti-chart-line" aria-hidden="true"></i>
                                        <div>
                                            <h2 class="card-title" id="admin-evolution-title">Évolution mensuelle</h2>
                                            <p class="card-subtitle">Livraisons et retours par mois de création.</p>
                                        </div>
                                    </div>
                                    <form method="get" action="#admin-evolution" class="admin-period">
                                        <input type="hidden" name="activite" value="<?= parcelText($activity) ?>">
                                        <select class="form-select form-select-sm" name="mois" aria-label="Période du graphique">
                                            <?php foreach ([3, 6, 12] as $count): ?>
                                                <option value="<?= $count ?>"<?= $months === $count ? ' selected' : '' ?>><?= $count ?> mois</option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Appliquer</button>
                                    </form>
                                </header>
                                <div class="card-body pt-0">
                                    <div class="admin-chart-frame">
                                        <canvas id="monthlyChart" role="img" aria-label="Évolution des colis livrés et retournés ou refusés"></canvas>
                                    </div>
                                    <details class="admin-chart-detail">
                                        <summary>Données du graphique</summary>
                                        <div class="table-responsive">
                                            <table class="table table-sm">
                                                <thead><tr><th>Mois</th><th>Livrés</th><th>Retournés / refusés</th></tr></thead>
                                                <tbody>
                                                    <?php foreach ($chartMonths as $index => $label): ?>
                                                        <tr><th scope="row"><?= parcelText($label) ?></th><td><?= $chartDelivered[$index] ?></td><td><?= $chartReturned[$index] ?></td></tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </details>
                                </div>
                            </section>

                            <section class="card admin-status-card" aria-labelledby="admin-status-title">
                                <header class="card-header">
                                    <div class="admin-section-title">
                                        <i class="ti ti-chart-donut" aria-hidden="true"></i>
                                        <div>
                                            <h2 class="card-title" id="admin-status-title">Répartition des statuts</h2>
                                            <p class="card-subtitle">État actuel de l’ensemble des expéditions.</p>
                                        </div>
                                    </div>
                                </header>
                                <?php if ($statusSummary): ?>
                                    <div class="card-body pt-1 admin-status-content">
                                        <div class="admin-chart-status">
                                            <canvas id="statusChart" aria-hidden="true"></canvas>
                                            <div class="admin-chart-total" aria-hidden="true"><?= $formatCount((int) $totals['total']) ?><small>colis</small></div>
                                        </div>
                                        <ul class="admin-status-legend" tabindex="0" aria-label="Colis par statut">
                                            <?php foreach ($statusSummary as $entry): ?>
                                                <li>
                                                    <span class="admin-dot" style="--status-color: <?= parcelText($entry['color']) ?>" aria-hidden="true"></span>
                                                    <span><?= parcelText($entry['label']) ?></span><strong><?= $formatCount($entry['count']) ?></strong>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php else: ?>
                                    <p class="admin-empty">Aucun colis enregistré.</p>
                                <?php endif; ?>
                            </section>
                            <section class="card admin-ticket-card" id="admin-reclamations" aria-labelledby="admin-tickets-title">
                                <header class="card-header">
                                    <div class="admin-section-title">
                                        <i class="ti ti-headset" aria-hidden="true"></i>
                                        <div>
                                            <h2 class="card-title" id="admin-tickets-title">Réclamations récentes</h2>
                                            <p class="card-subtitle"><?= $formatCount($openTickets) ?> en cours</p>
                                        </div>
                                    </div>
                                </header>
                                <?php if ($recentTickets): ?>
                                    <ul class="list-group list-group-flush admin-ticket-list" tabindex="0" aria-labelledby="admin-tickets-title">
                                        <?php foreach ($recentTickets as $ticket): ?>
                                            <li class="list-group-item">
                                                <strong><?= parcelText($ticket['sujet']) ?></strong>
                                                <small class="text-muted"><?= parcelText($ticket['store'] ?? '—') ?></small>
                                                <span class="badge <?= $ticketColors[$ticket['statut']] ?? 'bg-label-secondary' ?>"><?= parcelText($ticket['statut']) ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?><p class="admin-empty">Aucune réclamation enregistrée.</p><?php endif; ?>
                                <div class="card-footer"><a class="btn btn-outline-primary btn-sm" href="Support">Voir le support <i class="ti ti-arrow-right" aria-hidden="true"></i></a></div>
                            </section>
                        </div>

                        <section class="card" id="admin-activity" aria-labelledby="admin-activity-title">
                            <header class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
                                <div class="admin-section-title">
                                    <i class="ti ti-package" aria-hidden="true"></i>
                                    <div>
                                        <h2 class="card-title" id="admin-activity-title">Activité des colis</h2>
                                        <p class="card-subtitle"><?= $formatCount($activityCount) ?> colis avec une mise à jour sur la période.</p>
                                    </div>
                                </div>
                                <form method="get" action="#admin-activity" class="admin-period">
                                    <input type="hidden" name="mois" value="<?= $months ?>">
                                    <select class="form-select form-select-sm" name="activite" aria-label="Période d’activité">
                                        <?php foreach ($activityPeriods as $id => $label): ?>
                                            <option value="<?= parcelText((string) $id) ?>"<?= $activity === (string) $id ? ' selected' : '' ?>><?= parcelText($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline-primary">Appliquer</button>
                                    <a class="btn btn-sm btn-outline-primary" href="Liste_Colis">Voir les colis</a>
                                </form>
                            </header>
                            <div class="table-responsive" tabindex="0" role="region" aria-labelledby="admin-activity-title">
                                <table class="table table-hover mb-0">
                                    <thead><tr>
                                        <th scope="col">Code de suivi</th><th scope="col">Client</th><th scope="col">Vendeur</th>
                                        <th scope="col">Ville</th><th scope="col">Montant</th><th scope="col">Statut</th><th scope="col">Dernière mise à jour</th>
                                    </tr></thead>
                                    <tbody>
                                        <?php foreach ($recentParcels as $parcel): ?>
                                            <tr>
                                                <th scope="row"><a href="Colis_Info?id=<?= rawurlencode($parcel['tracking_code']) ?>"><?= parcelText($parcel['tracking_code']) ?></a></th>
                                                <td><?= parcelText($parcel['client_name'] ?? '—') ?><br><small class="text-muted"><?= parcelText($parcel['client_phone'] ?? '') ?></small></td>
                                                <td><?= parcelText($parcel['store'] ?? '—') ?></td>
                                                <td><?= parcelText($parcel['client_ville'] ?? '—') ?></td>
                                                <td class="text-nowrap"><?= $formatMoney($parcel['prix']) ?> <small>MAD</small></td>
                                                <td><?= parcelStatusBadge($parcel['status_code'] ?? '', $parcel['statut'] ?? '') ?></td>
                                                <td><time datetime="<?= parcelText(str_replace(' ', 'T', $parcel['last_operation_date'])) ?>"><?= date('d/m/Y H:i', strtotime($parcel['last_operation_date'])) ?></time></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (!$recentParcels): ?><tr><td colspan="7" class="text-muted py-3">Aucune mise à jour sur cette période.</td></tr><?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if ($pageCount > 1): ?>
                                <nav class="card-footer" aria-label="Pages de l’activité des colis">
                                    <ul class="pagination flex-wrap gap-1 mb-0">
                                        <?php if ($page > 1): ?><li class="page-item"><a class="page-link" href="<?= parcelText($dashboardUrl($page - 1)) ?>">Précédent</a></li><?php endif; ?>
                                        <?php for ($number = max(1, $page - 2); $number <= min($pageCount, $page + 2); $number++): ?>
                                            <li class="page-item<?= $page === $number ? ' active' : '' ?>">
                                                <?php if ($page === $number): ?><span class="page-link" aria-current="page"><?= $number ?></span>
                                                <?php else: ?><a class="page-link" href="<?= parcelText($dashboardUrl($number)) ?>"><?= $number ?></a><?php endif; ?>
                                            </li>
                                        <?php endfor; ?>
                                        <?php if ($page < $pageCount): ?><li class="page-item"><a class="page-link" href="<?= parcelText($dashboardUrl($page + 1)) ?>">Suivant</a></li><?php endif; ?>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        </section>

                        <div class="admin-dash-secondary">
                            <?php foreach ([['Zones les plus actives', 'colis', $topZones, 'ti-map-pin'], ['Livreurs les plus actifs', 'livrés', $topCouriers, 'ti-truck']] as [$title, $unit, $records, $icon]): ?>
                                <section class="card">
                                    <header class="card-header admin-section-title"><i class="ti <?= $icon ?>" aria-hidden="true"></i><h2 class="card-title"><?= parcelText($title) ?></h2></header>
                                    <?php if ($records): ?>
                                        <ul class="list-group list-group-flush">
                                            <?php foreach ($records as $record): ?>
                                                <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                                    <span><?= parcelText($record['label']) ?></span><span class="badge <?= $unit === 'livrés' ? 'bg-label-success' : 'bg-label-primary' ?>"><?= $formatCount((int) $record['total']) ?> <?= $unit ?></span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?><p class="admin-empty">Aucun résultat disponible.</p><?php endif; ?>
                                </section>
                            <?php endforeach; ?>
                        </div>
                    </main>
                    <?php include __DIR__ . '/includes/Footer.php'; ?>
                    <div class="content-backdrop fade"></div>
                </div>
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
        <div class="drag-target"></div>
    </div>
    <script id="admin-dashboard-chart-data" type="application/json"><?= json_encode([
        'months' => $chartMonths,
        'delivered' => $chartDelivered,
        'returned' => $chartReturned,
        'status' => $statusSummary,
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/chartjs/chartjs.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
</body>
</html>
