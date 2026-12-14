<?php
require "Config/config.php";
require 'operations/verify.php';

$sql = "SELECT produit_prix, tarifs_prix, n_colis, statu, date_creation, date_modification, uniq_id FROM multi_colis WHERE vendeur_id = :vendeur_id ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':vendeur_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$multi_colis = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="fr" class="valimex-seller light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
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
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />
    <!-- Helpers -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
</head>

<body>
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <!-- Menu -->
            <?php include 'includes/Menu.php'; ?>
            <!-- Layout container -->
            <div class="layout-page">
                <!-- Navbar -->
                <?php include 'includes/Navbar.php'; ?>
                <!-- Content wrapper -->
                <div class="content-wrapper">
                    <!-- Content -->
                    <div class="flex-grow-1 container-p-y container-fluid">
                        <div class="app-ecommerce">
                            <div class="row">
                                <!-- First column-->
                                <div class="col-12 col-lg-12">
                                    <div class="card mb-6">
                                        <div class="card-header">
                                            <h5 class="card-tile mb-0">Liste des Excel</h5>
                                        </div>
                                        <div class="card-body">
                                            <table id="Table" class="table table-striped" style="width:100%">
                                                <thead>
                                                    <tr>
                                                        <th>Référence</th>
                                                        <th>Quantite</th>
                                                        <th class="text-center">Prix Total</th>
                                                        <th>statu</th>
                                                        <th>date Creation</th>
                                                        <th>dernière modification</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($multi_colis as $multi_coli): ?>
                                                        <tr>
                                                            <td class="fw-bold text-primary"><?= htmlspecialchars($multi_coli['uniq_id']) ?></td>
                                                            <td><?= $multi_coli['n_colis']; ?> Colis</td>
                                                            <td class="text-center">
                                                                <span class="badge bg-label-dark rounded-pill fs-6"><?= $multi_coli['produit_prix'] ?> Dh</span>
                                                            </td>
                                                            <td>
                                                                <span class="badge bg-label-<?= $classList[$multi_coli["statu"]] ?>"><?= $multi_coli["statu"] ?></span>
                                                            </td>
                                                            <td><?= $formatted = date("d/m/Y | H:i", strtotime($multi_coli['date_creation'])); ?></td>
                                                            <td><?= $formatted = date("d/m/Y | H:i", strtotime($multi_coli['date_modification'])); ?></td>
                                                            <td>
                                                                <?php if ($multi_coli['statu'] == 'Validé'): ?>
                                                                    <a class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill" href="Detail_Multi_Colis?id=<?= $multi_coli['uniq_id'] ?>" data-bs-toggle="tooltip" title="Modifier">
                                                                        <i class="ti ti-eye ti-md"></i>
                                                                    </a>
                                                                <?php else: ?>
                                                                    <a class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill" href="Modifier_Multi_Colis?id=<?= $multi_coli['uniq_id'] ?>" data-bs-toggle="tooltip" title="Modifier">
                                                                        <i class="ti ti-edit ti-md"></i>
                                                                    </a>
                                                                <?php endif; ?>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Footer -->
                    <?php include 'includes/Footer.php'; ?>
                    <div class="content-backdrop fade"></div>
                </div>
                <!-- Content wrapper -->
            </div>
        </div>
        <!-- Overlay -->
        <div class="layout-overlay layout-menu-toggle"></div>
        <div class="drag-target"></div>
    </div>
    <!-- Core JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>
    <!-- Main JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <!-- Page JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script>
        var dt_ajax_table = $('#Table');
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