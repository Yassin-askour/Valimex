<?php
require "Config/config.php";
require 'operations/verify.php';

$sql = "SELECT id, name FROM users WHERE type = 'Sous_Livreur' AND principal_compte_id = :principal_compte_id ORDER BY id ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':principal_compte_id' => $user_id]);
$Livreurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$query = "SELECT id, bon_livraison, livreur, ville, bon_livraison_statu, num_colis, date_creation, date_validation
            FROM bon_sous_livreur 
            WHERE bon_livraison_statu = 'Brouillon' 
            ORDER BY id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute();
$Bons = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ajouter un bon de livraison — VALIMEX</title>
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
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css " />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />
    <!-- Page CSS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js?v=2"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <style>
        .flash-error {
            background-color: red !important;
            transition: background-color 0.5s ease;
        }

        .flash-warning {
            background-color: var(--admin-accent) !important;
            transition: background-color 0.5s ease;
        }

        .flash-success {
            background-color: var(--admin-green) !important;
            transition: background-color 0.5s ease;
        }

        span.select2-container.select2-container--default.select2-container--open {
            z-index: 99999;
        }
    </style>
    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
</head>

<body style="overflow-x: hidden;">
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php include 'includes/Menu.php'; ?>
            <div class="layout-page">
                <?php include 'includes/Navbar.php'; ?>
                <div class="content-wrapper">
                    <div class="flex-grow-1 container-p-y container-fluid">
                        <div class="row g-6">
                            <div class="col-12">
                                <div class="card mb-4">
                                    <form action="operations/Add/bon" method="POST">
                                        <div class="row g-6">
                                            <div class="col-12">
                                                <div class="mt-2 p-4">
                                                    <label for="select_Livreur" class="form-label">Sélectionner Un Livreur</label>
                                                    <select id="select_Livreur" name="Livreur" class="select_Livreur form-select" data-allow-clear="true" required>
                                                        <option value="">Sélectionner Un Livreur</option>
                                                        <?php foreach ($Livreurs as $Livreur): ?>
                                                            <option value="<?= $Livreur["id"] ?>">
                                                                <?= $Livreur["name"] ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-lg-2 col-12 m-0">
                                                <div class="p-4">
                                                    <button type="submit" class="btn btn-primary w-100">Ajouter</button>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header d-flex justify-content-between">
                                        <div class="card-title mb-0">
                                            <h5 class="mb-1">Brouillon Bons</h5>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <table id="Bons_d_Affectation" class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>REF</th>
                                                    <th>livreur</th>
                                                    <th>Zone</th>
                                                    <th>statu</th>
                                                    <th>Colis</th>
                                                    <th>Creation Date</th>
                                                    <th>En Cour Date</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody class="table-border-bottom-0">
                                                <?php foreach ($Bons as $Bon) : ?>
                                                    <tr id="row-<?= $Bon['bon_livraison'] ?>">
                                                        <td><?= $Bon['bon_livraison']; ?></td>
                                                        <td><?= $Bon['livreur']; ?></td>
                                                        <td><?= $Bon['ville']; ?></td>
                                                        <td>
                                                            <span
                                                                class="badge bg-label-<?= $classList[$Bon["bon_livraison_statu"]] ?>"><?= $Bon["bon_livraison_statu"] ?>
                                                            </span>
                                                        </td>
                                                        <td><?= $Bon['num_colis']; ?></td>
                                                        <td><?= $Bon['date_creation']; ?></td>
                                                        <td><?= $Bon['date_validation']; ?></td>
                                                        <td>
                                                            <a class="btn btn-icon btn-text-secondary waves-effect rounded-pill"
                                                                href="<?= parcelText(Livreur_URL_) ?>operations/Get/Document?document=Bons_Livraison&amp;S-id=<?= (int) $Bon["id"] ?>" target="_blank">
                                                                <i class="ti ti-printer"></i>
                                                            </a>
                                                            <?php if ($Bon['bon_livraison_statu'] === "Brouillon") : ?>
                                                                <a class="btn btn-icon btn-text-secondary waves-effect rounded-pill"
                                                                    href="Affectation?bon_livraison=<?= $Bon['bon_livraison']; ?>">
                                                                    <i class="ti ti-pencil"></i>
                                                                </a>
                                                                <a class="btn btn-icon btn-text-secondary waves-effect rounded-pill text-danger"
                                                                    data-id="<?= $Bon['id'] ?>"
                                                                    href="javascript:void(0)"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#deleteBonModal"
                                                                    title="Détails">
                                                                    <i class="ti ti-trash"></i>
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
                        <div class="modal fade" id="deleteBonModal" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog" role="Bon">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="deleteBonModalLabel">Confirmer la Suppression du Bon</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p>Êtes-Vous Sûr de Vouloir Supprimer Cette Bon ? Cette Action est Irréversible et Entraînera la Suppression Définitive de Toutes Les Informations Liées à Cette Bon.</p>
                                        <form action="operations/Delete/Bon_Livraison" method="POST" id="deleteBonForm">
                                            <input type="hidden" name="Bon_Id" id="Delete_Bon_Id">
                                            <div class="modal-footer py-2">
                                                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Annuler</button>
                                                <button type="submit" class="btn btn-danger" id="confirmDelete">Supprimer</button>
                                            </div>
                                        </form>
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
    <!-- Core JS -->

    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <!-- Main JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <!-- Page JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script>
        $(document).ready(function() {
            $(".select_Livreur").select2();
        });

        // ====================== Bons d'Affectation ======================
        var Bons_d_Affectation = $('#Bons_d_Affectation');
        if (Bons_d_Affectation.length) {
            Bons_d_Affectation.dataTable({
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
            $(document).on("click", "[data-bs-target='#deleteBonModal']", function() {
                let BonId = $(this).data("id");
                $("#Delete_Bon_Id").val(BonId);
            });
        });
    </script>
</body>

</html>
