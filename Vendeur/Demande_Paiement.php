<?php
require "Config/config.php";
require 'operations/verify.php';

if (valimexManagedAccess('seller')) {
    $workspaceRole = 'seller';
    $workspaceTitle = 'Paiements';
    $managedSection = 'seller-payments';
    $workspaceView = __DIR__ . '/../Config/Managed_Portal_View.php';
    require __DIR__ . '/../Config/Portal_Workspace.php';
    exit;
}

// --- 1. COLIS NON FACTURÉS (Livrés & En Cours de Facturation) ---
$sqlNonFacture = "SELECT SUM(prix) as total_prix, SUM(tarif) as total_tarif FROM active_expeditions WHERE statut = 'Livré' AND statut_paiement = 'En Cours de Facturation' AND vendeur_id = :vendeur_id";
$stmtNonFacture = $pdo->prepare($sqlNonFacture);
$stmtNonFacture->execute([':vendeur_id' => $user_id]);
$rsf = $stmtNonFacture->fetch(PDO::FETCH_ASSOC);
$totalNonFacture = ($rsf['total_prix'] ?? 0) - ($rsf['total_tarif'] ?? 0);

// --- 2. COLIS LIVRÉS FACTURÉS (Livrés & Facturés) ---
$sqlFacture = "SELECT SUM(prix) as total_prix, SUM(tarif) as total_tarif FROM active_expeditions expeditions
    WHERE statut = 'Livré' AND statut_paiement = 'Facturé' AND vendeur_id = :vendeur_id AND payment_demanded = 0
    AND NOT EXISTS (SELECT 1 FROM seller_demo_parcels d
        WHERE d.tracking_code = expeditions.tracking_code AND d.vendeur_id = expeditions.vendeur_id)";
$stmtFacture = $pdo->prepare($sqlFacture);
$stmtFacture->execute([':vendeur_id' => $user_id]);
$resultFacture = $stmtFacture->fetch(PDO::FETCH_ASSOC);
$totalFacture = ($resultFacture['total_prix'] ?? 0) - ($resultFacture['total_tarif'] ?? 0);

// --- 3. VENTES TOTALES (Livrés & Payés) ---
$sqlVentes = "SELECT SUM(prix) as total_prix, SUM(tarif) as total_tarif FROM active_expeditions WHERE statut = 'Livré' AND statut_paiement = 'Payé' AND vendeur_id = :vendeur_id";
$stmtVentes = $pdo->prepare($sqlVentes);
$stmtVentes->execute([':vendeur_id' => $user_id]);
$resultVentes = $stmtVentes->fetch(PDO::FETCH_ASSOC);
$totalPrix    = $resultVentes['total_prix']   ?? 0;
$totalFrait   = $resultVentes['total_tarif']  ?? 0;
$totalRevenu  = $totalPrix - $totalFrait;

// --- 4. STATS GLOBALES (tous colis) ---
$sql = "SELECT COUNT(*) AS total_colis, 
            SUM(CASE WHEN statut = 'Livré' THEN 1 ELSE 0 END) AS total_livres,
            SUM(CASE WHEN statut IN ('Retour Entrepot', 'Refusé', 'Demande Retour', 'Retourné', 'Retourné En Stock', 'Annulé') THEN 1 ELSE 0 END) AS total_retours 
        FROM active_expeditions
        WHERE vendeur_id = :vendeur_id 
        AND statut != 'En Modification'";
$stmt = $pdo->prepare($sql);
$stmt->execute([':vendeur_id' => $user_id]);
$result = $stmt->fetch(PDO::FETCH_ASSOC);

$totalColis   = $result['total_colis']   ?? 0;
$totalLivres  = $result['total_livres']  ?? 0;
$totalRetours = $result['total_retours'] ?? 0;
$totalFinal = $totalLivres + $totalRetours;
$tauxLivraison = $totalFinal > 0 ? round(($totalLivres / $totalFinal) * 100, 2) : 0;

// --- 5. LISTE DEMANDES DE PAIEMENT ---
$sql = "SELECT revenu_total, frait_total, prix_total, statu, quantity, reference 
        FROM payment 
        WHERE vendeur_id = :vendeur_id 
        ORDER BY date_creation DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':vendeur_id' => $user_id]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$paymentStatusColors = [
    'Demande' => 'warning',
    'En Cour' => 'info',
    'Payé' => 'success',
];
?>
<!doctype html>
<html lang="fr" class="valimex-seller light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="Tableau de bord vendeur - VitLiv" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/flag-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/animate-css/animate.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/flatpickr/flatpickr.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <style>
        .card { border: none; box-shadow: 0 0.125rem 0.5rem rgba(0,0,0,0.04); border-radius: 0.75rem; }
        .card-header { background: transparent; border-bottom: 1px solid rgba(0,0,0,0.03); padding: 1.5rem 1.5rem 1rem; }
        .wallet-box { background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-radius: 0.75rem; padding: 1.25rem; height: 100%; }
        .badge-lg { padding: 0.65em 1em; font-size: 0.85em; font-weight: 500; }
        .table td, .table th { vertical-align: middle; white-space: nowrap; }
        @media (max-width: 767.98px) {
            .wallet-box { margin-bottom: 1rem; }
            .card-header h5 { font-size: 1.1rem; }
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
                    <div class="container-xxl flex-grow-1 container-p-y">
                        
                        <!-- HEADER -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h4 class="fw-bold mb-1">Tableau de Bord</h4>
                                <p class="text-muted mb-0">Aperçu de vos revenus, colis et demandes de paiement.</p>
                            </div>
                        </div>

                        <!-- WALLET & STATS ROW -->
                        <div class="row g-4 mb-4">
                            <!-- WALLET -->
                            <div class="col-lg-8">
                                <div class="card h-100">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0"><i class="ti ti-wallet me-2"></i>Portefeuille</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row g-3">
                                            <!-- Colis Livrés Facturés -->
                                            <div class="col-md-6">
                                                <div class="wallet-box border border-primary border-opacity-25">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <div>
                                                            <span class="text-muted small text-uppercase fw-semibold">Colis Livrés Facturés</span>
                                                            <h3 class="text-primary mb-0 mt-1"><?= number_format($totalFacture, 2) ?> Dh</h3>
                                                        </div>
                                                        <div class="badge bg-label-primary rounded p-2">
                                                            <i class="ti ti-file-invoice ti-md"></i>
                                                        </div>
                                                    </div>
                                                    <p class="small text-muted mb-3">Colis livrés facturés, prêts pour demande de virement.</p>
                                                    <div class="d-flex gap-2">
                                                        <a href="Colis_Livres_Facture" class="btn btn-sm btn-outline-primary w-100" target="_blank">
                                                            <i class="ti ti-eye me-1"></i> Afficher
                                                        </a>
                                                        <form method="POST" action="operations/Add/Demande_Paiement" class="w-100">
                                                            <button type="submit" name="demande" class="btn btn-sm btn-primary w-100">
                                                                <i class="ti ti-send me-1"></i> Demander
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                            <!-- Colis Non Facturés -->
                                            <div class="col-md-6">
                                                <div class="wallet-box border border-warning border-opacity-25">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <div>
                                                            <span class="text-muted small text-uppercase fw-semibold">Colis Non Facturés</span>
                                                            <h3 class="text-warning mb-0 mt-1"><?= number_format($totalNonFacture, 2) ?> Dh</h3>
                                                        </div>
                                                        <div class="badge bg-label-warning rounded p-2">
                                                            <i class="ti ti-clock ti-md"></i>
                                                        </div>
                                                    </div>
                                                    <p class="small text-muted mb-3">Colis livrés non payés, en attente de facturation.</p>
                                                    <a href="Colis_Livres_Non_Facture" class="btn btn-sm btn-outline-warning w-100">
                                                        <i class="ti ti-eye me-1"></i> Afficher les Colis
                                                    </a>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Stats Row -->
                                        <div class="row g-3 mt-1">
                                            <div class="col-md-4 col-sm-6">
                                                <div class="d-flex align-items-center p-3 rounded bg-label-primary bg-opacity-10">
                                                    <div class="flex-shrink-0 me-3">
                                                        <div class="avatar avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center">
                                                            <i class="ti ti-currency-dollar ti-sm"></i>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <small class="text-muted d-block">Ventes Totales</small>
                                                        <strong class="fs-5"><?= number_format($totalPrix, 2) ?> Dh</strong>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-4 col-sm-6">
                                                <div class="d-flex align-items-center p-3 rounded bg-label-info bg-opacity-10">
                                                    <div class="flex-shrink-0 me-3">
                                                        <div class="avatar avatar-sm bg-info text-white rounded-circle d-flex align-items-center justify-content-center">
                                                            <i class="ti ti-truck ti-sm"></i>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <small class="text-muted d-block">Frais Livraison</small>
                                                        <strong class="fs-5"><?= number_format($totalFrait, 2) ?> Dh</strong>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-4 col-sm-12">
                                                <div class="d-flex align-items-center p-3 rounded bg-label-success bg-opacity-10">
                                                    <div class="flex-shrink-0 me-3">
                                                        <div class="avatar avatar-sm bg-success text-white rounded-circle d-flex align-items-center justify-content-center">
                                                            <i class="ti ti-wallet ti-sm"></i>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <small class="text-muted d-block">Revenu Net</small>
                                                        <strong class="fs-5"><?= number_format($totalRevenu, 2) ?> Dh</strong>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- STATS CHART -->
                            <div class="col-lg-4">
                                <div class="card h-100">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0"><i class="ti ti-chart-pie me-2"></i>Statistiques</h5>
                                    </div>
                                    <div class="card-body d-flex flex-column justify-content-center">
                                        <div class="row align-items-center">
                                            <div class="col-5">
                                                <div class="text-center mb-3">
                                                    <h2 class="mb-0" id="totalColis"><?= $totalColis ?></h2>
                                                    <small class="text-muted">Total Colis</small>
                                                </div>
                                                <ul class="list-unstyled mb-0">
                                                    <li class="d-flex align-items-center mb-2">
                                                        <span class="badge bg-success rounded-circle p-1 me-2"><i class="ti ti-check ti-xs"></i></span>
                                                        <small><strong><?= $totalLivres ?></strong> Livrés</small>
                                                    </li>
                                                    <li class="d-flex align-items-center">
                                                        <span class="badge bg-danger rounded-circle p-1 me-2"><i class="ti ti-x ti-xs"></i></span>
                                                        <small><strong><?= $totalRetours ?></strong> Retournés</small>
                                                    </li>
                                                </ul>
                                            </div>
                                            <div class="col-7">
                                                <div id="supportTracker"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- PAYMENT REQUESTS TABLE ONLY -->
                        <div class="row">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <div>
                                            <h5 class="card-title mb-0"><i class="ti ti-list-check me-2"></i>Demandes de Paiement</h5>
                                            <small class="text-muted">Historique de vos demandes de virement</small>
                                        </div>
                                    </div>
                                    <div class="card-datatable table-responsive pt-0">
                                        <table id="PaymentsTable" class="table table-striped" style="width:100%">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Référence</th>
                                                    <th>Quantité</th>
                                                    <th>Statut</th>
                                                    <th>Prix Total</th>
                                                    <th>Frais Total</th>
                                                    <th>Revenu Net</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($payments as $payment): 
                                                    $payStatColor = $paymentStatusColors[$payment['statu']] ?? 'secondary';
                                                ?>
                                                <tr>
                                                    <td><span class="fw-semibold text-primary"><?= htmlspecialchars($payment['reference']) ?></span></td>
                                                    <td><?= $payment['quantity'] ?> Colis</td>
                                                    <td>
                                                        <span class="badge bg-label-<?= $payStatColor ?> badge-lg">
                                                            <?= $payment['statu'] ?>
                                                        </span>
                                                    </td>
                                                    <td><?= number_format($payment['prix_total'], 2) ?> Dh</td>
                                                    <td><?= number_format($payment['frait_total'], 2) ?> Dh</td>
                                                    <td><strong class="text-success"><?= number_format($payment['revenu_total'], 2) ?> Dh</strong></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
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
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/apex-charts/apexcharts.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>

    <script>
        $(document).ready(function() {
            // Payments DataTable
            $('#PaymentsTable').DataTable({
                responsive: true,
                pageLength: 10,
                order: [[0, 'desc']],
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/fr-FR.json',
                    paginate: {
                        next: '<i class="ti ti-chevron-right ti-sm"></i>',
                        previous: '<i class="ti ti-chevron-left ti-sm"></i>'
                    }
                },
                dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>><"table-responsive"t><"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>'
            });

            // Radial Chart
            const cardColor = isDarkStyle ? config.colors_dark.cardColor : config.colors.cardColor;
            const labelColor = isDarkStyle ? config.colors_dark.textMuted : config.colors.textMuted;
            const headingColor = isDarkStyle ? config.colors_dark.headingColor : config.colors.headingColor;

            const supportTrackerEl = document.querySelector('#supportTracker');
            if (supportTrackerEl) {
                new ApexCharts(supportTrackerEl, {
                    series: [<?= $tauxLivraison ?>],
                    labels: ['Taux de Livraison'],
                    chart: { height: 260, type: 'radialBar' },
                    plotOptions: {
                        radialBar: {
                            offsetY: 0,
                            startAngle: -140,
                            endAngle: 140,
                            hollow: { size: '60%' },
                            track: { background: cardColor, strokeWidth: '100%' },
                            dataLabels: {
                                name: { offsetY: 20, color: labelColor, fontSize: '13px', fontFamily: 'Public Sans' },
                                value: { offsetY: -10, color: headingColor, fontSize: '32px', fontWeight: '500', fontFamily: 'Public Sans' }
                            }
                        }
                    },
                    colors: [({ value }) => {
                        if (value < 50) return '#ff3e1d';
                        if (value < 75) return '#ffab00';
                        return '#71dd37';
                    }],
                    stroke: { dashArray: 8 },
                    grid: { padding: { top: -10, bottom: -10 } }
                }).render();
            }
        });
    </script>
</body>
</html>
