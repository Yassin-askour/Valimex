<?php
require "Config/config.php";
require 'operations/verify.php';

$sql = "SELECT id, name, email, cin, phone, ville, adresse, profile_image FROM users  WHERE type = 'Sous_Livreur' AND principal_compte_id = :principal_compte_id ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([':principal_compte_id' => $user_id]);
$Sous_Livreurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Membres de l’équipe — VALIMEX</title>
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
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />
    <!-- Helpers -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js?v=2"></script>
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
                                            <h5 class="card-tile mb-0">Liste des Colis</h5>
                                        </div>
                                        <div class="card-body">
                                            <table id="ListArticles" class="table table-striped" style="width:100%">
                                                <thead>
                                                    <tr>
                                                        <th>Nom Complet</th>
                                                        <th>C.I.N</th>
                                                        <th>Numéro de Téléphone</th>
                                                        <th>Adresse Email</th>
                                                        <th>Ville</th>
                                                        <th>Adresse</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($Sous_Livreurs as $Sous_Livreur): ?>
                                                        <tr>
                                                            <td class="sorting_1">
                                                                <div class="d-flex justify-content-start align-items-center text-nowrap">
                                                                    <div class="avatar-wrapper">
                                                                        <div class="avatar avatar-sm me-3"><img src="<?= Cdn_URL_ ?>doc/avatars/<?= $Sous_Livreur["profile_image"] ?>" alt="<?= $Sous_Livreur["name"] ?>" class="rounded-2"></div>
                                                                    </div>
                                                                    <div class="d-flex flex-column">
                                                                        <h6 class="text-heading mb-0"><?= $Sous_Livreur["name"] ?></h6><small><?= $Sous_Livreur["email"] ?></small>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td><?= $Sous_Livreur['cin']; ?></td>
                                                            <td><?= $Sous_Livreur['phone']; ?></td>
                                                            <td><?= $Sous_Livreur['email']; ?></td>
                                                            <td><?= $Sous_Livreur['ville']; ?></td>
                                                            <td><?= $Sous_Livreur['adresse']; ?></td>
                                                            <td>
                                                                <div class="row">
                                                                    <a class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill"
                                                                        href="Detail_Sous_Livreur?id=<?= $Sous_Livreur['id'] ?>"
                                                                        data-bs-toggle="tooltip"
                                                                        title="Détails">
                                                                        <i class="ti ti-info-circle ti-md"></i>
                                                                    </a>
                                                                    <a class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill text-danger"
                                                                        data-id="<?= $Sous_Livreur['id'] ?>"
                                                                        href="javascript:void(0)"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#ValidModal"
                                                                        title="Supprimer">
                                                                        <i class="ti ti-trash ti-md"></i>
                                                                    </a>
                                                                </div>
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
                    <div class="modal fade" id="ValidModal" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog" role="Bon">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="ValidModalLabel">Confirmer le Bon de Livraison</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                </div>
                                <div class="modal-body">
                                    <p>
                                        <strong>En supprimant ce livreur, son compte sera définitivement supprimé et ne pourra pas être récupéré. Les opérations (transactions) effectuées par ce livreur ne seront pas supprimées ; seules les informations du compte seront supprimées.</strong>
                                    </p>
                                    <p style="direction: rtl; text-align: right; margin-top: 10px;">
                                        <strong>عند حذف هذا الموزّع، سيتم حذف حسابه نهائياً ولن يكون بالإمكان استعادته. أمّا المعاملات التي قام بها فلن تُحذف، بل سيُحذف فقط حسابه.</strong>
                                    </p>
                                    <form action="operations/Delete/Livreur" method="POST" id="ValidBonForm">
                                        <input type="hidden" name="Livreur_Id" id="Valid_Livreur_Id">
                                        <div class="modal-footer px-0 py-4">
                                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Annuler</button>
                                            <button type="submit" class="btn btn-danger" id="confirmValid">Valide</button>
                                        </div>
                                    </form>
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
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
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
        // ------------------------------------------------------------------
        var dt_ajax_table = $('#ListArticles');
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
        $(document).ready(function() {
            $(document).on("click", "[data-bs-target='#ValidModal']", function() {
                let BonId = $(this).data("id");
                $("#Valid_Livreur_Id").val(BonId);
            });
        });
    </script>
</body>

</html>