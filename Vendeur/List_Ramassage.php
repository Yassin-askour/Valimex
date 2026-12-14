<?php
require "Config/config.php";
require 'operations/verify.php';

$statu = "";
if (isset($_GET["statu"])) {
    $statu = $_GET["statu"];
    $sql = "SELECT ramassage_id, quantite, vendeur_ville, statu, commentaire, creation_date_text FROM ramassage WHERE vendeur_id = :vendeur_id AND statu = :statu ORDER BY id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':vendeur_id', $user_id, PDO::PARAM_INT);
    $stmt->bindParam(':statu', $statu);
    $stmt->execute();
    $Ramassages = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $sql = "SELECT ramassage_id, quantite, vendeur_ville, statu, commentaire, creation_date_text FROM ramassage WHERE vendeur_id = :vendeur_id ORDER BY id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':vendeur_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $Ramassages = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!doctype html>
<html lang="fr" class="valimex-seller light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="" />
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
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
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
                        <div class="app-ecommerce">
                            <div class="row">
                                <div class="col-12 col-lg-12">
                                    <div class="card mb-6">
                                        <div class="card-header">
                                            <h5 class="card-tile mb-0">Liste des Ramassage</h5>
                                        </div>
                                        <div class="card-body">
                                            <table id="Table" class="table table-striped" style="width:100%">
                                                <thead>
                                                    <tr>
                                                        <th>ramassage Code</th>
                                                        <th>quantite</th>
                                                        <th>ville</th>
                                                        <th>statu</th>
                                                        <th>commentaire</th>
                                                        <th>creation date</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($Ramassages as $Ramassage): ?>
                                                        <tr>
                                                            <td><?= $Ramassage['ramassage_id']; ?></td>
                                                            <td><?= $Ramassage['quantite']; ?> Colis</td>
                                                            <td><?= $Ramassage['vendeur_ville']; ?></td>
                                                            <td>
                                                                <span class="badge bg-label-<?= $classList[$Ramassage["statu"]] ?? 'primary' ?>"><?= $Ramassage["statu"] ?></span>
                                                            </td>
                                                            <td><?= $Ramassage['commentaire']; ?></td>
                                                            <td><?= $Ramassage['creation_date_text']; ?></td>
                                                            <td>
                                                                <a href="javascript:void(0);" class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill btn-historique" data-bs-toggle="modal" data-bs-target="#editUser2" title="Activité d'expédition" data-bs-original-title="Activité d'expédition" data-id="<?= $Ramassage['ramassage_id']; ?>">
                                                                    <i class="ti ti-eye ti-md"></i>
                                                                </a>
                                                                <a class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill" href="Detail_Ramassage?id=<?= $Ramassage['ramassage_id'] ?>" data-bs-toggle="tooltip" title="Détails">
                                                                    <i class="ti ti-info-circle ti-md"></i>
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Modal -->
                            <div class="modal fade" id="editUser2" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header mb-4">
                                            <h5 class="modal-title" id="modalCenterTitle">Activité d'expédition</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body pt-1">
                                            <ul class="timeline pb-0 mb-0">
                                            </ul>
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
        <div class="layout-overlay layout-menu-toggle"></div>
        <div class="drag-target"></div>
    </div>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/ajax/Get_Historique.js"></script>
</body>

</html>