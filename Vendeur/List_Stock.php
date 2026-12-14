<?php
require "Config/config.php";
require "operations/verify.php";

$fields = "id, stock_id, title, photo, 
    quantites_disponibles, derniere_quantite_ajoutee, 
    quantites_totale, statu, commentaire, last_operation_date";

$sql = "SELECT $fields FROM stock WHERE vendeur_id = :vendeur_id";
$params = [':vendeur_id' => $user_id];

if (!empty($_GET['statu'])) {
    $sql .= " AND statu = :statu";
    $params[':statu'] = $_GET['statu'];
}

$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$Colis = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
                                            <h5 class="card-tile mb-0">Stock List</h5>
                                        </div>
                                        <div class="card-body">
                                            <table id="ListArticles" class="table table-striped" style="width:100%">
                                                <thead>
                                                    <tr>
                                                        <th>produit</th>
                                                        <th>Code</th>
                                                        <th>Dernières Quantités</th>
                                                        <th>Quantités totale</th>
                                                        <th>statu</th>
                                                        <th>Note</th>
                                                        <th>Dernière action</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($Colis as $Coli): ?>
                                                        <tr>
                                                            <td>
                                                                <div class="d-flex justify-content-start align-items-center text-nowrap">
                                                                    <div class="avatar-wrapper">
                                                                        <div class="avatar avatar-sm me-3">
                                                                            <img src="<?= Cdn_URL_ ?>doc/Stock/<?= htmlspecialchars($Coli["photo"]) ?>"
                                                                                alt="<?= htmlspecialchars($Coli["title"]) ?>"
                                                                                class="rounded-2" width="40">
                                                                        </div>
                                                                    </div>
                                                                    <div class="d-flex flex-column">
                                                                        <h6 class="text-heading mb-0">
                                                                            <?= strlen($Coli["title"]) > 20 ? substr($Coli["title"], 0, 20) . '...' : $Coli["title"] ?>
                                                                        </h6>
                                                                        <small>Quantité Restante : <?= $Coli["quantites_disponibles"] ?></small>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td><?= $Coli['stock_id'] ?></td>
                                                            <td><?= $Coli['derniere_quantite_ajoutee'] ?></td>
                                                            <td><?= $Coli['quantites_totale'] ?></td>
                                                            <td>
                                                                <span class="badge bg-label-<?= $classList[$Coli["statu"]] ?? "secondary" ?>">
                                                                    <?= $Coli["statu"] ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <?= strlen($Coli["commentaire"]) > 20 ? substr($Coli["commentaire"], 0, 20) . '...' : $Coli["commentaire"] ?>
                                                            </td>
                                                            <td><?= (new DateTime($Coli['last_operation_date']))->format('d/m/Y H:i') ?></td>
                                                            <td>
                                                                <a href="javascript:void(0);" class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill" data-bs-toggle="modal" data-bs-target="#editUser2" title="Activité d\'expédition" data-id="<?= $Coli["stock_id"] ?>">
                                                                    <i class="ti ti-eye ti-md"></i>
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
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/ajax/Get_Historique.js"></script>
    <script>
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
    </script>
</body>

</html>