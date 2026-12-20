<?php
require __DIR__ . '/Config/config.php';
require __DIR__ . '/operations/verify.php';
if (valimexManagedAccess('admin')) {
    $workspaceRole = 'admin';
    $workspaceTitle = 'Ramassages';
    $managedSection = 'pickups';
    $workspaceView = __DIR__ . '/../Config/Managed_Portal_View.php';
    require __DIR__ . '/../Config/Portal_Workspace.php';
    exit;
}

header('Content-Type: text/html; charset=UTF-8');
$reference = is_string($_GET['reference'] ?? null) ? trim($_GET['reference']) : '';
$pickupZones = $pdo->query('SELECT id, name FROM zones ORDER BY name, id')->fetchAll(PDO::FETCH_ASSOC);
$pickupStatuses = array_unique(array_merge(
    ['En Attente Ramassage', 'Ramassage En Cour', 'Ramassé', 'Reporté', 'Ramassage Reporté', 'Annulé', 'Ramassage Annulé'],
    $pdo->query('SELECT DISTINCT statu FROM ramassage ORDER BY statu')->fetchAll(PDO::FETCH_COLUMN)
));
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ramassages | VALIMEX</title>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/valimex-admin-pickups.css?v=1">
</head>
<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php require __DIR__ . '/includes/Menu.php'; ?>
            <div class="layout-page">
                <?php require __DIR__ . '/includes/Navbar.php'; ?>
                <div class="content-wrapper">
                    <main class="admin-pickups flex-grow-1" id="pickup-workspace"
                          data-api="<?= parcelText(Admin_URL_) ?>operations/" data-details="<?= parcelText(Admin_URL_) ?>Voir_Ramassage">
                        <header class="pickup-heading">
                            <span class="pickup-icon" aria-hidden="true"><i class="ti ti-package"></i></span>
                            <div><h1>Bons de ramassage</h1><p>Consultez les bons et affectez les demandes aux livreurs de leur zone.</p></div>
                        </header>
                        <div class="pickup-metrics" aria-label="Indicateurs de tous les bons">
                            <?php foreach ([
                                ['pending', 'À affecter', 'ti-clock', 'amber'], ['assigned', 'Affectés', 'ti-truck', 'indigo'],
                                ['complete', 'Terminés', 'ti-circle-check', 'green'], ['parcels', 'Colis concernés', 'ti-box', 'purple'],
                            ] as [$pickupMetric, $pickupLabel, $pickupIcon, $pickupTone]): ?>
                                <div class="pickup-metric pickup-paper">
                                    <span class="pickup-icon pickup-<?= $pickupTone ?>" aria-hidden="true"><i class="ti <?= $pickupIcon ?>"></i></span>
                                    <div><strong data-pickup-metric="<?= $pickupMetric ?>">—</strong><span><?= $pickupLabel ?></span></div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <form class="pickup-filters pickup-paper" id="pickup-filters" aria-label="Filtrer les ramassages">
                            <?= valimexFormTokenField('admin-pickup-list') ?>
                            <div class="pickup-search"><label class="form-label" for="pickup-query">Recherche</label>
                                <input id="pickup-query" name="query" class="form-control" type="search" maxlength="255" placeholder="Référence, vendeur ou ville" value="<?= parcelText($reference) ?>">
                            </div>
                            <div><label class="form-label" for="pickup-view">Bons à afficher</label>
                                <select id="pickup-view" name="view" class="form-select">
                                    <option value="pending"<?= $reference === '' ? ' selected' : '' ?>>À affecter</option>
                                    <option value="">Tous les bons</option><option value="assigned">Affectés</option><option value="complete">Terminés</option>
                                </select>
                            </div>
                            <div><label class="form-label" for="pickup-status">Statut</label>
                                <select id="pickup-status" name="status" class="form-select"><option value="">Tous les statuts</option>
                                    <?php foreach ($pickupStatuses as $pickupStatus): ?>
                                        <option value="<?= parcelText($pickupStatus) ?>"><?= parcelText($pickupStatus) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <details class="pickup-more-filters">
                                <summary>Ville, zone, livreur et période</summary>
                                <div class="pickup-extra-fields">
                                    <div><label class="form-label" for="pickup-city">Ville</label><input id="pickup-city" name="city" class="form-control" type="search" maxlength="150"></div>
                                    <div><label class="form-label" for="pickup-zone">Zone</label>
                                        <select id="pickup-zone" name="zone" class="form-select"><option value="">Toutes les zones</option>
                                            <?php foreach ($pickupZones as $pickupZone): ?>
                                                <option value="<?= (int) $pickupZone['id'] ?>"><?= parcelText($pickupZone['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div><label class="form-label" for="pickup-courier-filter">Livreur affecté</label><input id="pickup-courier-filter" name="courier" class="form-control" type="search" maxlength="255"></div>
                                    <div><label class="form-label" for="pickup-from">Date de création du</label><input id="pickup-from" name="from" class="form-control" type="date"></div>
                                    <div><label class="form-label" for="pickup-to">Au</label><input id="pickup-to" name="to" class="form-control" type="date"></div>
                                </div>
                            </details>
                            <div class="pickup-filter-actions"><button type="reset" class="btn pickup-secondary">Réinitialiser</button>
                                <button type="submit" class="btn btn-primary"><i class="ti ti-filter" aria-hidden="true"></i> Filtrer</button></div>
                        </form>

                        <div id="pickup-feedback" class="pickup-notice" role="status" aria-live="polite" hidden></div>
                        <section class="pickup-paper pickup-assignment" id="pickup-assignment" aria-labelledby="pickup-assignment-title" hidden>
                            <div class="pickup-assignment-heading">
                                <h2 id="pickup-assignment-title" tabindex="-1"></h2>
                                <button type="button" class="btn pickup-secondary" id="pickup-clear">Effacer la sélection</button>
                            </div>
                            <form id="pickup-assignment-form">
                                <div class="pickup-assignment-fields">
                                    <div><label class="form-label" for="pickup-courier-search">Rechercher un livreur</label>
                                        <input type="search" id="pickup-courier-search" class="form-control" placeholder="Nom, ville ou zone" aria-controls="pickup-courier"></div>
                                    <div><label class="form-label" for="pickup-courier">Livreur</label>
                                        <select id="pickup-courier" class="form-select" aria-describedby="pickup-availability" required disabled><option value="">Choisir un livreur</option></select></div>
                                    <button type="submit" id="pickup-assign" class="btn btn-primary" disabled><i class="ti ti-user-plus" aria-hidden="true"></i> <span>Affecter les ramassages</span></button>
                                </div>
                                <p id="pickup-availability" class="pickup-availability" role="status" aria-live="polite"></p>
                                <ul id="pickup-conflicts" class="pickup-conflicts" aria-label="Compatibilité des ramassages" hidden></ul>
                            </form>
                        </section>
                        <button class="pickup-jump btn btn-primary" id="pickup-jump" type="button" aria-controls="pickup-assignment" hidden>
                            <i class="ti ti-user-plus" aria-hidden="true"></i><span>Voir la sélection</span>
                        </button>

                        <section class="pickup-paper pickup-results" aria-label="Liste des bons de ramassage">
                            <div class="pickup-mobile-sort"><label for="pickup-sort" class="form-label">Trier par</label>
                                <select id="pickup-sort" class="form-select"><option value="5:desc">Date récente</option><option value="5:asc">Date ancienne</option>
                                    <option value="1:asc">Référence</option><option value="2:asc">Vendeur</option><option value="3:asc">Ville</option>
                                    <option value="4:desc">Quantité</option><option value="6:asc">Statut</option><option value="7:asc">Livreur</option></select></div>
                            <table id="table-ramassage" class="table" aria-label="Bons de ramassage">
                                <thead><tr>
                                    <th scope="col" class="pickup-check"><input type="checkbox" class="form-check-input" id="pickup-all" aria-label="Sélectionner tous les bons disponibles de cette page"></th>
                                    <th scope="col">Référence</th><th scope="col">Vendeur</th><th scope="col">Ville / zone</th><th scope="col">Quantité</th>
                                    <th scope="col">Date de création</th><th scope="col">Statut</th><th scope="col">Livreur</th><th scope="col">Actions</th>
                                </tr></thead>
                                <tbody></tbody>
                            </table>
                            <noscript><p class="pickup-availability">Activez JavaScript pour consulter et affecter les ramassages.</p></noscript>
                        </section>

                        <div class="modal fade" id="pickup-status-modal" tabindex="-1" aria-labelledby="pickup-status-title" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                                <header class="modal-header"><h2 class="modal-title h5" id="pickup-status-title">Changer le statut du ramassage</h2>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></header>
                                <form id="pickup-status-form" enctype="multipart/form-data">
                                    <div class="modal-body">
                                        <input type="hidden" name="id">
                                        <label class="form-label" for="pickup-new-status">Nouveau statut</label>
                                        <select name="statut" id="pickup-new-status" class="form-select" required>
                                            <option value="">Choisir un statut</option>
                                            <?php foreach (['Ramassé','Ramassage Annulé','Reporté','En Attente Ramassage','Ramassage En Cour'] as $editorStatus): ?>
                                                <option value="<?= parcelText($editorStatus) ?>"><?= parcelText($editorStatus) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="mt-3" id="pickup-report-date" hidden><label for="pickup-report-input" class="form-label">Nouvelle date de ramassage</label>
                                            <input type="date" name="Reporte_Date" id="pickup-report-input" class="form-control"></div>
                                        <div class="mt-3"><label for="pickup-proof" class="form-label">Capture d’écran</label>
                                            <input type="file" name="_file1" id="pickup-proof" accept="image/jpeg,image/png" class="form-control"></div>
                                        <div class="mt-3"><label for="pickup-note" class="form-label">Commentaire</label>
                                            <textarea name="Commentaire" id="pickup-note" rows="3" class="form-control"></textarea></div>
                                        <p class="pickup-notice pickup-error mt-3" id="pickup-status-error" role="alert" hidden></p>
                                    </div>
                                    <footer class="modal-footer"><button type="button" class="btn pickup-secondary" data-bs-dismiss="modal">Fermer</button>
                                        <button type="submit" class="btn btn-primary">Enregistrer</button></footer>
                                </form>
                            </div></div>
                        </div>
                    </main>
                    <?php require __DIR__ . '/includes/Footer.php'; ?>
                    <div class="content-backdrop fade"></div>
                </div>
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
    </div>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/valimex-admin-pickups.js?v=1"></script>
</body>
</html>
