<?php
require "Config/config.php";
require 'operations/verify.php';

// Fetch Facturés (Livrés & Facturés)
$sql = "SELECT id, tracking_code, client_name, client_phone, client_ville, client_adresse, 
               prix, tarif, statut, statut_paiement, creation_date, commentaire 
        FROM active_expeditions
        WHERE vendeur_id = :vendeur_id 
        AND statut = 'Livré' 
        AND statut_paiement = 'Facturé' 
        ORDER BY creation_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':vendeur_id' => $user_id]);
$colisList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Summary
$totalColis = count($colisList);
$totalPrix = array_sum(array_column($colisList, 'prix'));
$totalTarif = array_sum(array_column($colisList, 'tarif'));
$totalNet = $totalPrix - $totalTarif;

$statusColors = [
    'Livré' => 'success',
    'En Attente' => 'warning',
    'Entrepote' => 'info',
    'Refusé' => 'danger',
    'Retourné' => 'danger',
    'Annulé' => 'danger',
];
?>
<!doctype html>
<html lang="fr" class="valimex-seller light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="Liste des colis livrés facturés" />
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
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <style>
        .card { border: none; box-shadow: 0 0.125rem 0.5rem rgba(0,0,0,0.04); border-radius: 0.75rem; }
        .card-header { background: transparent; border-bottom: 1px solid rgba(0,0,0,0.03); padding: 1.5rem 1.5rem 1rem; }
        .summary-card { transition: transform 0.2s; }
        .summary-card:hover { transform: translateY(-3px); }
        .badge-lg { padding: 0.65em 1em; font-size: 0.85em; font-weight: 500; }
        .table td, .table th { vertical-align: middle; }
        @media (max-width: 767.98px) {
            .card-header h5 { font-size: 1.1rem; }
            .card-header .btn { width: 100%; margin-top: 0.5rem; }
            .card-header .d-flex { flex-wrap: wrap; }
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
                        
                        <!-- BREADCRUMB -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h4 class="fw-bold mb-1">Colis Livrés Facturés</h4>
                                <p class="text-muted mb-0">Colis livrés facturés et prêts pour demande de paiement.</p>
                            </div>
                        </div>

                        <!-- SUMMARY CARDS -->
                        <div class="row g-4 mb-4">
                            <div class="col-md-3 col-sm-6">
                                <div class="card summary-card h-100">
                                    <div class="card-body d-flex align-items-center">
                                        <div class="avatar avatar-md bg-primary text-white rounded-circle me-3 d-flex align-items-center justify-content-center">
                                            <i class="ti ti-package ti-sm"></i>
                                        </div>
                                        <div>
                                            <small class="text-muted d-block">Total Colis</small>
                                            <h4 class="mb-0 fw-bold"><?= $totalColis ?></h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="card summary-card h-100">
                                    <div class="card-body d-flex align-items-center">
                                        <div class="avatar avatar-md bg-info text-white rounded-circle me-3 d-flex align-items-center justify-content-center">
                                            <i class="ti ti-currency-dollar ti-sm"></i>
                                        </div>
                                        <div>
                                            <small class="text-muted d-block">Prix Total</small>
                                            <h4 class="mb-0 fw-bold"><?= number_format($totalPrix, 2) ?> Dh</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="card summary-card h-100">
                                    <div class="card-body d-flex align-items-center">
                                        <div class="avatar avatar-md bg-warning text-white rounded-circle me-3 d-flex align-items-center justify-content-center">
                                            <i class="ti ti-truck ti-sm"></i>
                                        </div>
                                        <div>
                                            <small class="text-muted d-block">Frais Total</small>
                                            <h4 class="mb-0 fw-bold"><?= number_format($totalTarif, 2) ?> Dh</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="card summary-card h-100">
                                    <div class="card-body d-flex align-items-center">
                                        <div class="avatar avatar-md bg-success text-white rounded-circle me-3 d-flex align-items-center justify-content-center">
                                            <i class="ti ti-wallet ti-sm"></i>
                                        </div>
                                        <div>
                                            <small class="text-muted d-block">Net à Payer</small>
                                            <h4 class="mb-0 fw-bold"><?= number_format($totalNet, 2) ?> Dh</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TABLE -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                                <div>
                                    <h5 class="card-title mb-0"><i class="ti ti-file-invoice me-2"></i>Liste des Colis Facturés</h5>
                                    <small class="text-muted">Colis livrés avec statut : Facturé</small>
                                </div>
                                <div class="d-flex gap-2">
                                    <?php if ($totalColis > 0): ?>
                                    <form method="POST" action="operations/Add/Demande_Paiement" class="m-0">
                                        <button type="submit" name="demande" class="btn btn-primary btn-sm">
                                            <i class="ti ti-send me-1"></i> Demander le Paiement
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-datatable table-responsive pt-0">
                                <table id="ColisTable" class="table table-striped" style="width:100%">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Tracking</th>
                                            <th>Client</th>
                                            <th>Téléphone</th>
                                            <th>Ville</th>
                                            <th>Prix</th>
                                            <th>Tarif</th>
                                            <th>Net</th>
                                            <th>Statut</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($colisList as $colis): 
                                            $net = ($colis['prix'] ?? 0) - ($colis['tarif'] ?? 0);
                                            $statColor = $statusColors[$colis['statut']] ?? 'secondary';
                                        ?>
                                        <tr>
                                            <td><code class="small"><?= htmlspecialchars($colis['tracking_code']) ?></code></td>
                                            <td><?= htmlspecialchars($colis['client_name']) ?></td>
                                            <td><?= htmlspecialchars($colis['client_phone']) ?></td>
                                            <td><?= htmlspecialchars($colis['client_ville']) ?></td>
                                            <td><strong><?= number_format($colis['prix'], 2) ?> Dh</strong></td>
                                            <td><?= number_format($colis['tarif'], 2) ?> Dh</td>
                                            <td><span class="text-success fw-semibold"><?= number_format($net, 2) ?> Dh</span></td>
                                            <td>
                                                <?= sellerParcelStatusBadge($colis['statut'], '', 'badge-lg') ?>
                                            </td>
                                            <td><small class="text-muted"><?= date('d/m/Y H:i', strtotime($colis['creation_date'])) ?></small></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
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
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>

    <script>
        $(document).ready(function() {
            $('#ColisTable').DataTable({
                responsive: true,
                pageLength: 25,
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
        });
    </script>
</body>
</html>
