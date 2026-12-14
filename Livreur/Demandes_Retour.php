<?php
require "Config/config.php";
require 'operations/verify.php';

$sql = "SELECT * FROM factures WHERE type = 'Bons_Denvoie' ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$Factures = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en" class="light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <title>VitLiv | Demandes Retour</title>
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
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <!-- Vendors CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />


    <!-- Page CSS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>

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
                        <!-- Ajax Sourced Server-side -->
                        <div class="card">
                            <h5 class="card-header">Demandes Retour</h5>
                            <div class="card-datatable text-nowrap">
                                <table class="datatables-ajax table">
                                    <thead>
                                        <tr>
                                            <th>__________</th>
                                            <th>__________</th>
                                            <th>__________</th>
                                            <th>__________</th>
                                            <th>__________</th>
                                            <th>__________</th>
                                            <th>__________</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($Factures as $Facture) : ?>
                                            <tr>
                                                <td><?= $Facture["referance"] ?></td>
                                                <td><?= $Facture["client"] ?></td>
                                                <td><?= $Facture["montant_HT"] ?> Dh</td>
                                                <td><?= $Facture["montant_TVA"] ?>Dh</td>
                                                <td><?= $Facture["total_TTC"] ?> Dh</td>
                                                <td><?= $Facture["date_payment"] ?></td>
                                                <td>
                                                    <a class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill" href="doc/PDF/Facture?id=<?= $Facture["referance"] ?>" data-bs-toggle="tooltip" aria-label="Afficher la Facture" data-bs-original-title="Afficher la Facture" target="_blank">
                                                        <i class="ti ti-file-type-pdf ti-md"></i>
                                                    </a>
                                                    <a class="btn btn-icon btn-text-danger waves-effect waves-light rounded-pill" href="javascript:;" onclick="Facture_Delete('<?= $Facture['referance'] ?>')" data-bs-toggle="tooltip" aria-label="Delete la Facture" data-bs-original-title="Delete la Facture">
                                                        <i class="ti ti-trash ti-md"></i>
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
    <!-- Page JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/modal-edit-user.js"></script>
    <!-- <script src="<?= Cdn_URL_ ?>assets/js/app-user-view.js"></script> -->
    <!-- <script src="<?= Cdn_URL_ ?>assets/js/pages-profile.js"></script> -->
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
        // // ----------------------------------------------------------
        // function Facture_Delete(id) {
        //     Swal.fire({
        //         title: 'Es-tu sûr?',
        //         text: "Êtes-vous sûr de Vouloir Supprimer Cette Facture ?",
        //         icon: 'question',
        //         showCancelButton: true,
        //         confirmButtonColor: '#3085d6',
        //         cancelButtonColor: '#d33',
        //         cancelButtonText: 'Annuler',
        //         confirmButtonText: 'Oui, je suis sûr',
        //         customClass: {
        //             confirmButton: 'btn btn-label-danger waves-effect me-1',
        //             cancelButton: 'btn btn-label-secondary'
        //         },
        //         showClass: {
        //             popup: 'animate__animated animate__bounceIn'
        //         },
        //         buttonsStyling: false
        //     }).then(function(result) {
        //         if (result.isConfirmed) {
        //             document.getElementById('Facture_id').value = id;
        //             document.getElementById('Facture_Delete').click();
        //         }
        //     });
        // }
    </script>
</body>

</html>