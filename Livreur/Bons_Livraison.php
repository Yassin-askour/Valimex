<?php
require "Config/config.php";
require 'operations/verify.php';

$sql = "SELECT * FROM bon_distribution WHERE livreur_id = :livreur_id ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute(['livreur_id' => $user_id]);
$Bons = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Bons de livraison — VALIMEX</title>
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
                            <h5 class="card-header">Bons Livraison</h5>
                            <div class="card-datatable text-nowrap">
                                <table class="datatables-ajax table">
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
                                    <tbody>
                                        <?php foreach ($Bons as $Bon) : ?>
                                            <tr id="row-<?= $Bon['reference'] ?>">
                                                <td><?= $Bon['reference']; ?></td>
                                                <td><?= $Bon['livreur_name']; ?></td>
                                                <td><?= $Bon['zone_name']; ?></td>
                                                <td>
                                                    <span
                                                        class="badge bg-label-<?= $classList[$Bon["statu"]] ?>"><?= $Bon["statu"] ?>
                                                    </span>
                                                </td>
                                                <td><?= $Bon['num_colis']; ?></td>
                                                <td><?= $Bon['date_creation']; ?></td>
                                                <td><?= $Bon['date_validation']; ?></td>
                                                <td>
                                                    <a class="btn btn-icon btn-text-secondary waves-effect rounded-pill"
                                                        href="<?= parcelText(Livreur_URL_) ?>operations/Get/Document?document=Bons_Livraison&amp;id=<?= $Bon["id"] ?>" target="_blank">
                                                        <i class="ti ti-printer"></i>
                                                    </a>
                                                    <?php if ($Bon['statu'] === "Brouillon") : ?>
                                                        <a class="btn btn-icon btn-text-secondary waves-effect rounded-pill text-primary"
                                                            data-id="<?= $Bon['reference'] ?>"
                                                            href="javascript:void(0)"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#ValidBonModal"
                                                            title="Détails">
                                                            <i class="ti ti-copy-check"></i>
                                                        </a>
                                                    <?php endif;
                                                    if ($Bon['statu'] === "Enregistrer") : ?>
                                                        <a class="btn btn-icon btn-text-secondary waves-effect rounded-pill text-success"
                                                            data-id="<?= $Bon['reference'] ?>"
                                                            href="javascript:void(0)"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#EnregistrerBonModal"
                                                            title="Détails">
                                                            <i class="ti ti-clipboard-check"></i>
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
                    <div class="modal fade" id="ValidBonModal" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog" role="Bon">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="ValidBonModalLabel">Confirmer le Bon de Livraison</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                </div>
                                <div class="modal-body">
                                    <p>
                                        <strong>En cliquant sur Valide, vous confirmez avoir reçu et pris en charge
                                            tous les colis listés dans ce bon de livraison.
                                            Vous êtes désormais entièrement responsable de leur acheminement et de leur état jusqu’à leur destination.</strong>
                                    </p>
                                    <p style="direction: rtl; text-align: right; margin-top: 10px;">
                                        <strong>بالضغط على زر تأكيد، فإنك تؤكد أنك قد استلمت وتوليت مسؤولية
                                            جميع الطرود المدرجة في هذا سند التسليم، وأنك أصبحت مسؤولاً عنها بالكامل
                                            من حيث نقلها وحالتها حتى وصولها إلى وجهتها النهائية.</strong>
                                    </p>
                                    <form action="operations/Modifier/Enregistrer_Bon_Distribution" method="POST" id="ValidBonForm">
                                        <input type="hidden" name="reference" id="Valid_Bon_Id">
                                        <div class="modal-footer px-0 py-4">
                                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Annuler</button>
                                            <button type="submit" class="btn btn-success" id="confirmValid">Valide</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal fade" id="EnregistrerBonModal" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog" role="Bon">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="EnregistrerBonModalLabel">Enregistrer le Bon de Livraison</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                </div>
                                <div class="modal-body">
                                    <p>
                                        <strong>
                                            En cliquant sur "Enregistrer", vous confirmez avoir terminé la gestion de tous les colis listés dans ce bon.
                                            Après cet enregistrement, vous ne pourrez plus modifier ces colis ni annuler cette décision.
                                            Assurez-vous que toutes les informations sont correctes avant de continuer.
                                        </strong>
                                    </p>
                                    <p style="direction: rtl; text-align: right; margin-top: 10px;">
                                        <strong>
                                            بالضغط على زر "Enregistrer"، فإنك تؤكد أنك قد أنهيت معالجة جميع الطرود المدرجة في هذا السند.
                                            بعد هذا التسجيل، لن تتمكن من تعديل هذه الطرود أو التراجع عن هذا القرار.
                                            تأكد من صحة جميع المعلومات قبل المتابعة.
                                        </strong>
                                    </p>
                                    <form action="operations/Modifier/Valid_bon_livraison" method="POST" id="EnregistrerBonForm">
                                        <input type="hidden" name="reference" id="Enregistrer_Bon_Id">
                                        <div class="modal-footer px-0 py-4">
                                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Annuler</button>
                                            <button type="submit" class="btn btn-success" id="confirmEnregistrer">Enregistrer</button>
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
        $(document).ready(function() {
            $(document).on("click", "[data-bs-target='#ValidBonModal']", function() {
                let BonId = $(this).data("id");
                $("#Valid_Bon_Id").val(BonId);
            });
        });
        $(document).ready(function() {
            $(document).on("click", "[data-bs-target='#EnregistrerBonModal']", function() {
                let BonId = $(this).data("id");
                $("#Enregistrer_Bon_Id").val(BonId);
            });
        });
    </script>
</body>

</html>