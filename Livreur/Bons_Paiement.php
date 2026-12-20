<?php
require "Config/config.php";
require 'operations/verify.php';

if (valimexManagedAccess('courier')) {
    $workspaceRole = 'courier';
    $workspaceTitle = 'Paiements';
    $managedSection = 'courier-payments';
    $workspaceView = __DIR__ . '/../Config/Managed_Portal_View.php';
    require __DIR__ . '/../Config/Portal_Workspace.php';
    exit;
}

$sql = "SELECT * FROM bons_paiement_livreur
        WHERE livreur_id = :livreur_id
        ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    'livreur_id' => $user_id
]);

$Bons = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Bons de paiement — VALIMEX</title>
    <meta name="description" content="" />
    <?php require_once __DIR__ . '/../Config/Favicon_Head.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&ampdisplay=swap" rel="stylesheet" />
    <!-- Icons -->
    <!-- Fonts -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/flag-icons.css" />
    <!-- Core CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <!-- Vendors CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />


    <!-- Page CSS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js?v=2"></script>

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
                        <div class="card">
                            <h5 class="card-header">Bons de Paiement</h5>
                            <div class="card-datatable text-nowrap">
                                <table class="datatables-ajax table">
                                    <thead>
                                        <tr>
                                            <th>Référence</th>
                                            <th>Livreur</th>
                                            <th>Zone</th>
                                            <th>Statut</th>
                                            <th>Colis</th>
                                            <th>Net à payer</th>
                                            <th>Payé</th>
                                            <th>Reste</th>
                                            <th>Date</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($Bons as $Bon): ?>
                                            <tr id="row-<?= $Bon['id']; ?>">
                                                <td><?= htmlspecialchars($Bon['reference']); ?></td>
                                                <td><?= htmlspecialchars($Bon['livreur_name']); ?></td>
                                                <td><?= htmlspecialchars($Bon['zone_name']); ?></td>
                                                <td>
                                                    <?php
                                                    switch ($Bon['statut']) {
                                                        case 'Valide':
                                                            $badge = 'success';
                                                            break;
                                                        case 'Partiellement Paye':
                                                            $badge = 'warning';
                                                            break;
                                                        case 'Paye':
                                                            $badge = 'primary';
                                                            break;
                                                        case 'Annule':
                                                            $badge = 'danger';
                                                            break;
                                                        default:
                                                            $badge = 'secondary';
                                                    }
                                                    ?>
                                                    <span class="badge bg-label-<?= $badge ?>">
                                                        <?= htmlspecialchars($Bon['statut']); ?>
                                                    </span>
                                                </td>
                                                <td><?= $Bon['nbr_colis_livre']; ?></td>
                                                <td><?= number_format($Bon['net_a_payer'], 2); ?> DH</td>
                                                <td><?= number_format($Bon['montant_paye'], 2); ?> DH</td>
                                                <td><?= number_format($Bon['reste_a_payer'], 2); ?> DH</td>
                                                <td><?= $Bon['date_creation']; ?></td>
                                                <td>
                                                    <a class="btn btn-icon btn-text-secondary waves-effect rounded-pill"
                                                        href="<?= parcelText(Livreur_URL_) ?>operations/Get/Document?document=Bon_Paiement&amp;id=<?= $Bon['id']; ?>"
                                                        target="_blank">
                                                        <i class="ti ti-printer"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <!-- Footer -->
                    <?php include 'includes/Footer.php'; ?>
                    <div class="content-backdrop fade"></div>
                </div>
            </div>
        </div>
        <!-- Overlay -->
        <div class="layout-overlay layout-menu-toggle"></div>
        <div class="drag-target"></div>
    </div>
    <form id="Facture-delete-form" action="operations/Delete/Facture2" method="POST" hidden>
        <input type="hidden" name="Facture_id" id="Facture_id" hidden>
        <button type="hidden" name="Facture_Delete" id="Facture_Delete" hidden>
    </form>
    <!-- Core JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <!-- Main JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <!-- Page JS -->
    <script>
        var dt_ajax_table = $('.datatables-ajax');
        if (dt_ajax_table.length) {
            var dt_ajax = dt_ajax_table.dataTable({
                processing: true,
                order: [],
                dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end mt-n6 mt-md-0"f>><"table-responsive"t><"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
                language: {
                    paginate: {
                        next: '<i class="ti ti-chevron-right ti-sm"></i>',
                        previous: '<i class="ti ti-chevron-left ti-sm"></i>'
                    }
                }
            });
        }
    </script>
</body>

</html>