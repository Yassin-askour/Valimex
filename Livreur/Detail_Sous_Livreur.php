<?php
require "Config/config.php";
require 'operations/verify.php';

if (isset($_GET["id"])) {
    $id = $_GET["id"];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id AND type = 'Sous_Livreur' AND principal_compte_id = :principal_compte_id LIMIT 1");
    $stmt->execute([':id' => $id, ':principal_compte_id' => $user_id]);
    $Livreur = $stmt->fetch();

    $sql = "SELECT id, bon_payment, livreur, bon_payment_statu, num_colis_bon_payment, date_creation, date_validation FROM bon_sous_livreur WHERE responsable_id = :livreur_id  ORDER BY id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['livreur_id' => $user_id]);
    $bon_payment = $stmt->fetchAll(PDO::FETCH_ASSOC);


    $query = "SELECT id, bon_livraison, livreur, ville, bon_livraison_statu, num_colis, date_creation, date_validation FROM bon_sous_livreur WHERE bon_livraison_statu != 'Brouillon' ORDER BY id DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $bon_livraison = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    header("Location: Equipe_Membres");
    exit();
}
?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Détail du membre — VALIMEX</title>
    <meta name="description" content="" />
    <?php require_once __DIR__ . '/../Config/Favicon_Head.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&ampdisplay=swap" rel="stylesheet" />
    <!-- Icons -->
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
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-checkboxes-jquery/datatables.checkboxes.css" />
    <!-- Page CSS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js?v=2"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>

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
                        <div
                            class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-6 row-gap-4">
                            <div class="d-flex flex-column justify-content-center">
                                <div class="mb-1">
                                    <span class="h5">Livreur : <?= $Livreur["name"] ?></span>
                                    <span class="badge bg-label-<?= $classList[$Livreur["statu"]] ?>"><?= $Livreur["statu"] ?></span>
                                </div>
                                <p class="mb-0">Creation Date : <?= $Livreur["creation_date"] ?></p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12 col-lg-8">
                                <div class="card mb-6 row" style="flex-direction: row;">
                                    <div class="card-header justify-content-between align-items-center col-10">
                                        <h5 class="card-title m-0">Liste des Bons Livraison</h5>
                                    </div>
                                    <div class="card-datatable table-responsive">
                                        <div class="table-responsive">
                                            <table class="datatables-ajax table">
                                                <thead>
                                                    <tr>
                                                        <th>référence</th>
                                                        <th>statu</th>
                                                        <th>Colis</th>
                                                        <th>Creation Date</th>
                                                        <th>En Cour Date</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="table-border-bottom-0">
                                                    <?php foreach ($bon_livraison as $Bon) : ?>
                                                        <tr id="row-<?= $Bon['bon_livraison'] ?>">
                                                            <td><?= $Bon['bon_livraison']; ?></td>
                                                            <td>
                                                                <span
                                                                    class="badge bg-label-<?= $classList[$Bon["bon_livraison_statu"]] ?>"><?= $Bon["bon_livraison_statu"] ?>
                                                                </span>
                                                            </td>
                                                            <td><?= $Bon['num_colis']; ?> Colis</td>
                                                            <td><?= $Bon['date_creation']; ?></td>
                                                            <td><?= $Bon['date_validation']; ?></td>
                                                            <td>
                                                                <a class="btn btn-icon btn-text-secondary waves-effect rounded-pill"
                                                                    href="<?= parcelText(Livreur_URL_) ?>operations/Get/Document?document=Bons_Livraison&amp;S-id=<?= $Bon["id"] ?>" target="_blank">
                                                                    <i class="ti ti-printer"></i>
                                                                </a>
                                                                <?php if ($Bon['bon_livraison_statu'] === "Brouillon") : ?>
                                                                    <a class="btn btn-icon btn-text-secondary waves-effect rounded-pill"
                                                                        href="Affectation?bon_livraison=<?= $Bon['bon_livraison']; ?>">
                                                                        <i class="ti ti-pencil"></i>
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
                                <div class="card mb-6 row" style="flex-direction: row;">
                                    <div class="card-header justify-content-between align-items-center col-10">
                                        <h5 class="card-title m-0">Liste des Bons Livraison</h5>
                                    </div>
                                    <div class="card-datatable table-responsive">
                                        <div class="table-responsive">
                                            <table class="datatables-ajax table">
                                                <thead>
                                                    <tr>
                                                        <th>référence</th>
                                                        <th>statu</th>
                                                        <th>Colis</th>
                                                        <th>Creation Date</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($bon_payment as $Bon) : ?>
                                                        <tr id="row-<?= $Bon['bon_payment'] ?>">
                                                            <td><?= $Bon['bon_payment']; ?></td>
                                                            <td>
                                                                <span
                                                                    class="badge bg-label-<?= $classList[$Bon["bon_payment_statu"]] ?>"><?= $Bon["bon_payment_statu"] ?>
                                                                </span>
                                                            </td>
                                                            <td><?= $Bon['num_colis_bon_payment']; ?> Colis</td>
                                                            <td><?= $Bon['date_creation']; ?></td>
                                                            <td>
                                                                <a class="btn btn-icon btn-text-secondary waves-effect rounded-pill"
                                                                    href="<?= parcelText(Cdn_URL_) ?>PDF/Bon_Paiement?S-id=<?= $Bon["id"] ?>" target="_blank">
                                                                    <i class="ti ti-printer"></i>
                                                                </a>
                                                                <?php if ($Bon['bon_payment_statu'] === "Non Payé") : ?>
                                                                    <a class="btn btn-icon btn-text-secondary waves-effect rounded-pill"
                                                                        href="Modifier_bon_payment?id=<?= $Bon['bon_payment'] ?>"
                                                                        title="Modifier">
                                                                        <i class="ti ti-pencil"></i>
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
                            <div class="col-12 col-lg-4">
                                <div class="card mb-6">
                                    <div class="card-header">
                                        <h5 class="card-title m-0">Détails du Livreur</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="d-flex justify-content-start align-items-center mb-6">
                                            <div class="avatar me-3">
                                                <img src="../Livreur/doc/avatars/<?= $Livreur["profile_image"] ?>" alt="Avatar" class="rounded-circle" />
                                            </div>
                                            <div class="d-flex flex-column">
                                                <a href="javascript:void(0)" class="text-body text-nowrap">
                                                    <h6 class="mb-0"><?= $Livreur["name"] ?></h6>
                                                </a>
                                                <span>CIN : <?= $Livreur["cin"] ?></span>
                                            </div>
                                        </div>
                                        <hr>
                                        <div class="d-flex justify-content-between">
                                            <h6 class="mb-1">Coordonnées</h6>
                                        </div>
                                        <p class="mb-0">Email : <?= $Livreur["email"] ?></p>
                                        <p class="mb-0">Téléphone : <?= $Livreur["phone"] ?></p><br>
                                        <div class="d-flex justify-content-between">
                                            <h6 class="mb-1">Adresse</h6>
                                        </div>
                                        <p class="mb-0">Ville : <?= $Livreur["ville"] ?></p>
                                        <div class="d-flex justify-content-between">
                                            <h6 class="mb-1">Paiement</h6>
                                        </div>
                                        <p class="mb-0">Banque : <?= $Livreur["banque"] ?></p>
                                        <p class="mb-0">Swift : <?= $Livreur["swift"] ?></p>
                                        <p class="mb-0">RIB : <?= $Livreur["rib"] ?></p>
                                        <!-- <p class="mb-0">RIB Validation : <span class="badge bg-label-<?= $classList[$Livreur["rib_validation"]] ?>"><?= $Livreur["rib_validation"] ?></span></p> -->
                                    </div>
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
    <!-- Core JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <!-- Vendors JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <!-- Main JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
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