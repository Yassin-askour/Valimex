<?php
    include "Config/config.php";
    require 'operations/verify.php';

    // Njbdo ga3 les bons mn la base de données
    $stmt = $pdo->query("SELECT * FROM multi_colis ORDER BY id DESC");
    $bons = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= $CompanyName ?? 'LogiTrack Pro' ?> | Liste des Fichiers Excel</title>
    <meta name="description" content="" />
    
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />
    
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />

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
                        
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="fw-bold py-2 mb-0">
                                <span class="text-muted fw-light"></span> Liste des Fichiers Excel
                            </h4>
                        </div>

                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive text-nowrap">
                                    <table class="table table-hover table-striped" id="BonsTable">
                                        <thead>
                                            <tr>
                                                <th>Référence</th>
                                                <th>Vendour</th>
                                                <th class="text-center">Prix Total</th>
                                                <th>n colis</th>
                                                <th>Statut</th>
                                                <th>Date Création</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody class="table-border-bottom-0">
                                            <?php foreach ($bons as $bon): ?>
                                                <tr>
                                                    <td>
                                                        <a href="Modifier_Multi_Colis?id=<?= htmlspecialchars($bon['uniq_id']) ?>" class="fw-bold text-primary">
                                                            <?= htmlspecialchars($bon['uniq_id']) ?>
                                                        </a>
                                                    </td>
                                                    <td>
                                                        <span class="fw-semibold"><?= htmlspecialchars($bon['vendeur_name'] ?? 'N/A') ?></span>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge bg-label-dark rounded-pill fs-6"><?= $bon['produit_prix'] ?> Dh</span>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge bg-label-dark rounded-pill fs-6"><?= $bon['n_colis'] ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-label-<?= $classList[$bon["statu"]] ?>"><?= htmlspecialchars($bon['statu']) ?></span>
                                                    </td>
                                                    <td>
                                                        <?= date('d/m/Y H:i', strtotime($bon['date_creation'])) ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($bon['statu'] == 'En Modification'): ?>
                                                            <a href="Modifier_Multi_Colis?id=<?= htmlspecialchars($bon['uniq_id']) ?>" class="btn btn-sm btn-warning">
                                                                <i class="ti ti-edit me-1"></i> Modifier
                                                            </a>
                                                        <?php else: ?>
                                                            <a href="" class="btn btn-sm btn-primary">
                                                                <i class="ti ti-eye me-1"></i> Voir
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
    
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
<script>
    $(document).ready(function() {
        var table = $('#BonsTable');
        if (table.length) {
            table.DataTable({
                order: [],
                dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end mt-n6 mt-md-0"f>><"table-responsive"t><"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
                language: {
                    search: "",
                    searchPlaceholder: "Rechercher...",
                    lengthMenu: "Afficher _MENU_ bons",
                    info: "Affichage de _START_ à _END_ sur _TOTAL_ bons",
                    infoEmpty: "Aucun bon disponible",
                    zeroRecords: "Aucun bon trouvé",
                    paginate: {
                        next: '<i class="ti ti-chevron-right ti-sm"></i>',
                        previous: '<i class="ti ti-chevron-left ti-sm"></i>'
                    }
                }
            });
        }
    });
</script>
</body>
</html>