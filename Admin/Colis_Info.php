<?php
include "Config/config.php";
require 'operations/verify.php';

if (valimexManagedAccess('admin')) {
    $workspaceRole = 'admin';
    $workspaceTitle = 'Détail du colis';
    $managedSection = 'parcels';
    $workspaceView = __DIR__ . '/../Config/Managed_Portal_View.php';
    require __DIR__ . '/../Config/Portal_Workspace.php';
    exit;
}

// -- DEBUT: AJAX Handler --
if (isset($_POST['action']) && $_POST['action'] == 'scan_colis') {
    header('Content-Type: application/json');
    $code_suivi = valimexPostText('code_suivi');
    $archiveLookup = ($_GET['archive'] ?? '') === '1';
    if ($archiveLookup && !valimexCanRoute('admin', 'Archive_Colis')) valimexDenyAccess();
    $isLegacyArchive = $archiveLookup && ($_GET['source'] ?? '') === 'colis';
    $expeditionSource = $archiveLookup ? 'expeditions' : 'active_expeditions';

    // Jib l'info dyal Colis
    $colis = false;
    if (!$isLegacyArchive) {
        $stmt = $pdo->prepare("SELECT * FROM $expeditionSource WHERE tracking_code = ?"
            . ($archiveLookup ? ' AND is_archive <> 0' : '') . ' LIMIT 1');
        $stmt->execute([$code_suivi]);
        $colis = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$colis && (!$archiveLookup || $isLegacyArchive)) {
        $legacySource = $archiveLookup ? 'colis' : 'active_legacy_parcels';
        $stmt = $pdo->prepare("SELECT c.*, 'colis' AS source, colis_id AS tracking_code, statu AS statut,
            old_statu AS old_statut, payment AS statut_paiement, fragile AS is_fragile,
            ouvrir AS is_ouvrable, echange AS is_echange, essayage AS is_essayage, stock AS stock_id,
            bon_livraison AS bon_distribution_ref, bon_livraison_sous_livreur AS bon_envoi_ref, ramassage_id AS bon_ramassage_ref
            FROM $legacySource c WHERE colis_id = ?" . ($archiveLookup ? ' AND archive <> 0' : '') . ' LIMIT 1');
        $stmt->execute([$code_suivi]);
        $colis = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if ($colis) {
        // Jib l'historique
        $colis['main_status'] = parcelStatusView($colis['status_code'], $colis['statut']);
        $colis['previous_status'] = !empty($colis['old_statut']) ? parcelStatusView($colis['old_statut']) : null;
        $history = parcelTrackingTimeline($pdo, $colis, true);
        foreach ($history as &$event) {
            $event['main_status'] = parcelStatusView($event['status_code'], $event['statu']);
        }
        unset($event);

        echo json_encode(['success' => true, 'data' => $colis, 'history' => $history], JSON_INVALID_UTF8_SUBSTITUTE);
    } else {
        echo json_encode(['success' => false, 'message' => 'Colis introuvable!']);
    }
    exit;
}
// -- FIN: AJAX Handler --
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VALIMEX | Colis Info</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />

    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />

    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />

    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>

    <style>
        .detail-label {
            font-weight: 600;
            color: #566a7f;
            margin-bottom: 2px;
            font-size: 0.8rem;
            text-transform: uppercase;
        }

        .detail-value {
            font-size: 0.95rem;
            color: #32475c;
            margin-bottom: 12px;
            word-wrap: break-word;
        }

        #colisDetailsContainer {
            display: none;
        }

        .timeline-event .badge {
            margin-right: 8px;
            font-size: 0.85rem;
            padding: 0.4em 0.6em;
        }

        .timeline-img {
            max-width: 250px;
            border-radius: 8px;
            margin-top: 10px;
            border: 1px solid #d9dee3;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .product-img {
            width: 100%;
            max-width: 200px;
            height: auto;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid #d9dee3;
        }
    </style>
    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
</head>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php include 'includes/Menu.php'; ?>

            <div class="layout-page">
                <?php include 'includes/Navbar.php'; ?>

                <div class="content-wrapper">
                    <div class="flex-grow-1 container-p-y container-fluid">
                        <div class="row">
                            <!-- Input Scanner -->
                            <div class="col-12 mb-4">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="input-group input-group-lg">
                                            <input type="text" id="scanInput" class="form-control" placeholder="Scanner ou taper le code suivi ici..." autofocus autocomplete="off" />
                                            <button class="btn btn-primary" type="button" id="btnScan">
                                                <i class="ti ti-scan"></i> Scanner
                                            </button>
                                            <button class="btn btn-outline-danger" type="button" id="btnReset">
                                                <i class="ti ti-refresh"></i>
                                            </button>
                                        </div>
                                        <div id="scanMsg" class="mt-2 fw-bold text-danger"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- FICHE COLIS -->
                        <div id="colisDetailsContainer">

                            <!-- Header Status & Alerts -->
                            <div class="card mb-4 bg-label-primary border-primary">
                                <div class="card-body d-flex justify-content-between align-items-center flex-wrap">
                                    <div>
                                        <h4 class="mb-1 text-primary fw-bold" id="v_colis_id">CODE</h4>
                                        <span class="text-muted">Créé le : <span id="v_creation_date">--</span></span>
                                        <div id="v_alerts" class="mt-2"></div> <!-- Les Alertes ibano hna -->
                                    </div>
                                    <div class="text-end">
                                        <div id="v_statu_badge" class="mb-2"></div>
                                        <div id="v_payment_badge"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <!-- Photo & Infos Produit -->
                                <div class="col-md-4 mb-4">
                                    <div class="card h-100">
                                        <div class="card-header border-bottom">
                                            <h5 class="card-title mb-0"><i class="ti ti-box text-primary me-2"></i> Produit</h5>
                                        </div>
                                        <div class="card-body pt-3 text-center">
                                            <!-- TSWIRA HNA -->
                                            <img id="v_photo" src="<?= Cdn_URL_ ?>doc/Articles/product.png" class="product-img mb-3" alt="Photo Colis">

                                            <h5 id="v_title" class="fw-bold mb-1">--</h5>
                                            <div class="mb-3"><span class="badge bg-label-secondary">Qté: <span id="v_quantites">1</span></span></div>

                                            <hr>
                                            <div class="row text-start mt-3">
                                                <div class="col-6">
                                                    <div class="detail-label">Stock ID</div>
                                                    <div class="detail-value" id="v_stock">--</div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="detail-label">Code Stock</div>
                                                    <div class="detail-value" id="v_stock_code">--</div>
                                                </div>
                                                <div class="col-12 mt-2">
                                                    <div class="detail-label">Multi-Colis ID</div>
                                                    <div class="detail-value" id="v_multi_colis_id">--</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Destinataire -->
                                <div class="col-md-4 mb-4">
                                    <div class="card h-100">
                                        <div class="card-header border-bottom">
                                            <h5 class="card-title mb-0"><i class="ti ti-user text-info me-2"></i> Destinataire</h5>
                                        </div>
                                        <div class="card-body pt-3">
                                            <div class="detail-label">Client</div>
                                            <div class="detail-value" id="v_client_name">--</div>

                                            <div class="detail-label">Téléphone</div>
                                            <div class="detail-value fw-bold text-info" id="v_client_phone">--</div>

                                            <div class="detail-label">Ville & Quartier</div>
                                            <div class="detail-value"><span id="v_client_ville">--</span> <br> <small class="text-muted" id="v_client_quartier"></small></div>

                                            <div class="detail-label">Adresse Complète</div>
                                            <div class="detail-value" id="v_client_adresse">--</div>

                                            <div class="detail-label text-warning mt-2">Changement Destinataire</div>
                                            <div class="detail-value" id="v_changement_destinataire">--</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Intervenants -->
                                <div class="col-md-4 mb-4">
                                    <div class="card h-100">
                                        <div class="card-header border-bottom">
                                            <h5 class="card-title mb-0"><i class="ti ti-truck text-success me-2"></i> Intervenants</h5>
                                        </div>
                                        <div class="card-body pt-3">
                                            <div class="detail-label">Vendeur</div>
                                            <div class="detail-value"><span id="v_vendeur_name">--</span> (ID: <span id="v_vendeur_id"></span>)<br><small class="text-muted" id="v_vendeur_phone">--</small></div>

                                            <div class="detail-label">Livreur</div>
                                            <div class="detail-value text-success fw-bold"><span id="v_livreur_name">--</span> (ID: <span id="v_livreur_id"></span>)</div>

                                            <div class="detail-label">Sous-Livreur ID</div>
                                            <div class="detail-value" id="v_sous_livreur_id">--</div>

                                            <div class="detail-label">Distributeur</div>
                                            <div class="detail-value"><span id="v_distributeur">--</span></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Finances -->
                                <div class="col-md-6 mb-4">
                                    <div class="card h-100">
                                        <div class="card-header border-bottom">
                                            <h5 class="card-title mb-0"><i class="ti ti-cash text-warning me-2"></i> Finances</h5>
                                        </div>
                                        <div class="card-body pt-3">
                                            <div class="row">
                                                <div class="col-6 mb-3">
                                                    <div class="detail-label">Prix Total</div>
                                                    <div class="detail-value fw-bold text-danger fs-5"><span id="v_prix">--</span> DH</div>
                                                </div>
                                                <div class="col-6 mb-3">
                                                    <div class="detail-label">Tarif</div>
                                                    <div class="detail-value"><span id="v_tarif">--</span> DH</div>
                                                </div>

                                                <div class="col-6 mb-3">
                                                    <div class="detail-label">Frais Livreur</div>
                                                    <div class="detail-value"><span id="v_frais_livreur">--</span> DH</div>
                                                </div>
                                                <div class="col-6 mb-3">
                                                    <div class="detail-label">Frais Sous-Livreur</div>
                                                    <div class="detail-value"><span id="v_frais_sous_livreur">--</span> DH</div>
                                                </div>

                                                <div class="col-12 mt-2 pt-2 border-top">
                                                    <div class="detail-label">Payment Demanded (Demande Payement)</div>
                                                    <div class="detail-value"><span id="v_payment_demanded" class="badge bg-label-dark">--</span></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Options & Dates -->
                                <div class="col-md-6 mb-4">
                                    <div class="card h-100">
                                        <div class="card-header border-bottom">
                                            <h5 class="card-title mb-0"><i class="ti ti-settings text-secondary me-2"></i> Options & Références</h5>
                                        </div>
                                        <div class="card-body pt-3">
                                            <div class="row">
                                                <!-- Options (Oui/Non) -->
                                                <div class="col-sm-6 mb-3">
                                                    <div class="d-flex mb-2 justify-content-between border-bottom pb-1">
                                                        <span class="detail-label">Fragile:</span> <span id="v_fragile"></span>
                                                    </div>
                                                    <div class="d-flex mb-2 justify-content-between border-bottom pb-1">
                                                        <span class="detail-label">Ouvrir:</span> <span id="v_ouvrir"></span>
                                                    </div>
                                                    <div class="d-flex mb-2 justify-content-between border-bottom pb-1">
                                                        <span class="detail-label">Échange:</span> <span id="v_echange"></span>
                                                    </div>
                                                    <div class="d-flex mb-2 justify-content-between">
                                                        <span class="detail-label">Essayage:</span> <span id="v_essayage"></span>
                                                    </div>
                                                </div>

                                                <!-- Dates & Ref -->
                                                <div class="col-sm-6 mb-3 border-start ps-3">
                                                    <div class="detail-label">Date de Livraison Prévue</div>
                                                    <div class="detail-value text-primary fw-bold" id="v_date_livraison">--</div>

                                                    <div class="detail-label">Dernière Opération</div>
                                                    <div class="detail-value text-muted" id="v_last_op">--</div>

                                                    <div class="detail-label mt-2">Old Statut</div>
                                                    <div class="detail-value"><span id="v_old_statu" class="badge bg-label-secondary">--</span></div>
                                                </div>
                                            </div>

                                            <div class="row mt-2 pt-2 border-top">
                                                <div class="col-4">
                                                    <div class="detail-label">Bon Livraison</div>
                                                    <div class="detail-value small" id="v_bon_liv">--</div>
                                                </div>
                                                <div class="col-4">
                                                    <div class="detail-label">Bon Sous-Liv</div>
                                                    <div class="detail-value small" id="v_bon_sous_liv">--</div>
                                                </div>
                                                <div class="col-4">
                                                    <div class="detail-label">Ref Ramassage</div>
                                                    <div class="detail-value small" id="v_ramassage">--</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Commentaire -->
                                <div class="col-12 mb-4">
                                    <div class="card">
                                        <div class="card-body">
                                            <div class="detail-label text-warning"><i class="ti ti-message me-1"></i> Commentaire :</div>
                                            <div class="detail-value alert alert-secondary mb-0 p-3" id="v_commentaire">Aucun commentaire</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Historique Timeline -->
                                <div class="col-12 mb-4">
                                    <div class="card">
                                        <div class="card-header border-bottom">
                                            <h5 class="card-title mb-0"><i class="ti ti-history text-primary me-2"></i> Activité d'expédition</h5>
                                        </div>
                                        <div class="card-body pt-4">
                                            <ul class="timeline mb-0" id="v_timeline">
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>

                    </div>
                    <?php include 'includes/Footer.php'; ?>
                    <div class="content-backdrop fade"></div>
                </div>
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
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>

    <!-- Classes PHP -> JS -->
    <script>
        const statusClasses = <?= json_encode(isset($classList) ? $classList : []) ?>;

        $(document).ready(function() {

            const autoScanId = <?= json_encode(is_string($_GET['id'] ?? null) ? trim($_GET['id']) : '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
            if (autoScanId !== "") {
                $('#scanInput').val(autoScanId); // kay7et l'id f input
                scanColis(); // kaylancer l'ajax auto
            }

            $('#scanInput').on('keypress', function(e) {
                if (e.which === 13) {
                    e.preventDefault();
                    scanColis();
                }
            });

            $('#btnScan').on('click', function() {
                scanColis();
            });

            $('#btnReset').on('click', function() {
                $('#colisDetailsContainer').slideUp();
                $('#scanInput').val('').focus();
                $('#scanMsg').text('');
            });

            function getYesNoBadge(val) {
                if (val === 'oui' || val === 'Oui' || val == 1 || val === true) return '<span class="badge bg-label-success"><i class="ti ti-check"></i></span>';
                return '<span class="badge bg-label-danger"><i class="ti ti-x"></i></span>';
            }

            function getBadgeClass(statusStr) {
                if (!statusStr) return 'bg-label-secondary';
                let suffix = statusClasses[statusStr];
                if (suffix) {
                    return 'bg-label-' + suffix;
                }
                return 'bg-label-secondary';
            }

            function scanColis() {
                var code = $('#scanInput').val().trim();
                if (code === '') return;

                $('#scanInput').prop('disabled', true);
                $('#scanMsg').text('');
                $('#colisDetailsContainer').hide();

                $.ajax({
                    url: '',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'scan_colis',
                        code_suivi: code
                    },
                    success: function(response) {
                        $('#scanInput').prop('disabled', false).val('').focus();

                        if (response.success) {
                            let c = response.data;
                            let history = response.history;

                            // -- 1. GESTION PHOTO --
                            let photoUrl = "<?= Cdn_URL_ ?>doc/Articles/product.png";
                            if (c.photo && c.photo !== 'product.png' && c.photo !== '') {
                                photoUrl = "<?= Cdn_URL_ ?>doc/Articles/" + c.photo;
                            }
                            $('#v_photo').attr('src', photoUrl);


                            // -- 2. HEADER & ALERTS --
                            $('#v_colis_id').text(c.tracking_code); // Tbdlat mn colis_id l tracking_code
                            $('#v_creation_date').text(c.creation_date_text || c.creation_date);

                            const escapeText = value => $('<div>').text(value || '').html();
                            const statusBadge = state => $('<span>', {class: 'badge', 'data-parcel-status': state.code, style: state.style}).text(state.label).prop('outerHTML');
                            $('#v_statu_badge').html(statusBadge(c.main_status));

                            let payClass = getBadgeClass(c.statut_paiement); // Tbdlat mn payment l statut_paiement
                            $('#v_payment_badge').html(`<span class="badge ${payClass} btn">${escapeText(c.statut_paiement)}</span>`);

                            // Gestion des alerts
                            let alertsHtml = '';
                            if (c.alert_livreur == 1) alertsHtml += '<span class="badge bg-danger me-1"><i class="ti ti-bell-ringing"></i> Alerte Livreur</span>';
                            if (c.alert_vendeur == 1) alertsHtml += '<span class="badge bg-warning me-1"><i class="ti ti-bell-ringing"></i> Alerte Vendeur</span>';
                            if (c.alert_admin == 1) alertsHtml += '<span class="badge bg-dark"><i class="ti ti-bell-ringing"></i> Alerte Admin</span>';
                            $('#v_alerts').html(alertsHtml);


                            // -- 3. PRODUIT & STOCK --
                            $('#v_title').text(c.title || '-');
                            $('#v_quantites').text(c.quantites || '1');
                            $('#v_stock').text(c.stock_id || '-'); // stock wlat stock_id w kayna stock_code
                            $('#v_stock_code').text(c.stock_code || '-');
                            $('#v_multi_colis_id').text(c.multi_colis_id || '-');


                            // -- 4. CLIENT --
                            $('#v_client_name').text(c.client_name || '-');
                            $('#v_client_phone').text(c.client_phone || '-');
                            $('#v_client_ville').text(c.client_ville || '-');
                            $('#v_client_quartier').text(c.client_quartier || '');
                            $('#v_client_adresse').text(c.client_adresse || '-');
                            $('#v_changement_destinataire').text(c.changement_destinataire || '-'); // Ila t7ydat ymkn trj3 "-" autmatiquement


                            // -- 5. INTERVENANTS --
                            $('#v_vendeur_name').text(c.vendeur_name || '-');
                            $('#v_vendeur_id').text(c.vendeur_id || 'N/A');
                            $('#v_vendeur_phone').text(c.vendeur_phone || '-');

                            $('#v_livreur_name').text(c.livreur_name || '-');
                            $('#v_livreur_id').text(c.livreur_id || '0');
                            $('#v_sous_livreur_id').text(c.sous_livreur_id || '0');
                            $('#v_distributeur').text(c.distributeur || '-');


                            // -- 6. FINANCES --
                            $('#v_prix').text(c.prix || '0');
                            $('#v_tarif').text(c.tarif || '0');
                            $('#v_frais_livreur').text(c.frais_livreur || '0');
                            $('#v_frais_sous_livreur').text(c.frais_sous_livreur || '0');
                            $('#v_payment_demanded').text(c.payment_demanded + ' DH' || '0 DH');


                            // -- 7. OPTIONS, DATES & REFS --
                            $('#v_fragile').html(getYesNoBadge(c.is_fragile)); // Tbdlat l is_fragile
                            $('#v_ouvrir').html(getYesNoBadge(c.is_ouvrable)); // Tbdlat l is_ouvrable
                            $('#v_echange').html(getYesNoBadge(c.is_echange)); // Tbdlat l is_echange
                            $('#v_essayage').html(getYesNoBadge(c.is_essayage)); // Tbdlat l is_essayage

                            $('#v_date_livraison').text(c.date_livraison || 'Non définie');
                            $('#v_last_op').text(c.last_operation_date || '-');
                            $('#v_old_statu').html(c.previous_status ? statusBadge(c.previous_status) : '—');

                            // Tbdlo smyat dyal les bons
                            $('#v_bon_liv').text(c.bon_distribution_ref || '-');
                            $('#v_bon_sous_liv').text(c.bon_envoi_ref || '-');
                            $('#v_ramassage').text(c.bon_ramassage_ref || '-');


                            // -- 8. COMMENTAIRE --
                            if (c.commentaire && c.commentaire.trim() !== "") {
                                $('#v_commentaire').text(c.commentaire).removeClass('alert-secondary').addClass('alert-warning text-dark');
                            } else {
                                $('#v_commentaire').text('Aucun commentaire').removeClass('alert-warning text-dark').addClass('alert-secondary');
                            }


                            // -- 9. HISTORIQUE --
                            let timelineHtml = '';
                            if (history && history.length > 0) {
                                history.forEach(function(h) {
                                    let dateAction = h.date_text ? h.date_text : h.creation_date;

                                    let imgHtml = '';
                                    if (h.fille && h.fille.trim() !== '') {
                                        imgHtml = `<div class="mt-2"><img src="<?= Cdn_URL_ ?>Storage/historique/${encodeURIComponent(h.fille)}" class="timeline-img" alt="Preuve" onerror="this.style.display='none'"></div>`;
                                    }

                                    let statuHtml = statusBadge(h.main_status);
                                    let commHtml = h.commentaire ? `<p class="mb-0 text-muted">${escapeText(h.commentaire)}</p>` : '';
                                    const context = [h.location, h.pickup_ref, h.receipt_ref, h.dispatch_ref, h.return_ref].filter(Boolean).join(' · ');

                                    timelineHtml += `
                                <li class="timeline-item timeline-item-transparent border-left-dashed">
                                    <span class="timeline-point" style="background-color:${h.main_status.chart_color}"></span>
                                    <div class="timeline-event">
                                        <div class="timeline-header mb-1">
                                            <h6 class="mb-0">${statuHtml} Par <strong>${escapeText(h.action_par || 'Système')}</strong></h6>
                                            <small class="text-muted"><i class="ti ti-clock me-1"></i>${escapeText(dateAction)}</small>
                                        </div>
                                        <p class="mb-0">${escapeText(h.description)}</p>
                                        <small class="text-muted">${escapeText(context)}</small>
                                        ${commHtml}
                                        ${imgHtml}
                                    </div>
                                </li>`;
                                });
                            } else {
                                timelineHtml = '<li class="timeline-item timeline-item-transparent"><span class="timeline-point timeline-point-secondary"></span><div class="timeline-event"><p class="mb-0 text-muted">Aucun historique disponible pour ce colis.</p></div></li>';
                            }

                            $('#v_timeline').html(timelineHtml);

                            // Afficher tout
                            $('#colisDetailsContainer').slideDown();

                        } else {
                            $('#scanMsg').text(response.message);
                        }
                    },
                    error: function() {
                        $('#scanInput').prop('disabled', false).val('').focus();
                        $('#scanMsg').text("Erreur de connexion m3a server.");
                    }
                });
            }
        });
    </script>
</body>

</html>
