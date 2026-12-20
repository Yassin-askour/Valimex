<?php
include "Config/config.php";
require 'operations/verify.php';

// Utilisation de PDO f blast mysqli
$query = "SELECT * FROM bons_retour_livreur ORDER BY date_creation DESC";
$stmt = $pdo->query($query); // Ila kant smyat la variable dyal base de données 3ndk hia $pdo, beddel $conn b $pdo
?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Bons de retour pour livreur — VALIMEX</title>

    <?php require_once __DIR__ . '/../Config/Favicon_Head.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />

    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />

    <!-- DataTables Bootstrap 5 CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css">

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

                        <h4 class="py-3 mb-4">
                            <span class="text-muted fw-light">Comptabilité /</span> Bons de Retour Livreurs
                        </h4>

                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Liste des Bons</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive text-nowrap">
                                    <table id="tableBonsPaiement" class="table table-hover dt-responsive nowrap" style="width:100%">
                                        <thead>
                                            <tr>
                                                <th>Référence</th>
                                                <th>Livreur</th>
                                                <th>Zone / Hub</th>
                                                <th>Annule</th>
                                                <th>Refuse</th>
                                                <th>Total Retour</th>
                                                <th>Statut</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody class="table-border-bottom-0">
                                            <?php
                                            // Boucle pour afficher les données de la base de données
                                            if ($stmt && $stmt->rowCount() > 0) {
                                                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) { ?>
                                                    <tr>
                                                        <td><span class="fw-medium"><?= htmlspecialchars($row['reference']) ?></span></td>
                                                        <td><?= htmlspecialchars($row['livreur_name'] ?? 'Livreur #' . $row['livreur_id']) ?></td>
                                                        <td><?= htmlspecialchars($row['hub_name'] ?? 'Hub #' . $row['hub_id']) ?></td>
                                                        <td class="text-warning fw-bold"><?= number_format($row['num_annule']) ?> Colis</td>
                                                        <td class="text-danger fw-bold"><?= number_format($row['num_refuse']) ?> Colis</td>
                                                        <td class="fw-bold"><?= number_format($row['num_retour']) ?> Colis</td>
                                                        <td><span class="badge bg-label-<?= $classList[$row['statu']] ?>"><?= htmlspecialchars($row['statu']) ?></span></td>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <!-- Bouton Imprimer PDF -->
                                                                <a href="<?= parcelText(Livreur_URL_) ?>operations/Get/Document?document=Bon_Retour&amp;id=<?= $row['id'] ?>" class="btn btn-icon btn-text-info waves-effect waves-light rounded-pill" title="Imprimer le bon" target="_blank">
                                                                    <i class="ti ti-printer"></i>
                                                                </a>
                                                            </div>
                                                        </td>
                                                    </tr>
                                            <?php
                                                }
                                            }
                                            ?>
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
    </div>

    <!-- Scripts de base -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>

    <!-- DataTables Scripts -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>

    <script>
        $(function () {
            $('#tableBonsPaiement').DataTable({
                responsive: true,
                language: { search: 'Rechercher', emptyTable: 'Aucun bon de retour.', zeroRecords: 'Aucun résultat.',
                    lengthMenu: 'Afficher _MENU_ bons', info: '_START_ à _END_ sur _TOTAL_ bons', infoEmpty: 'Aucun bon',
                    paginate: { next: 'Suivant', previous: 'Précédent' } },
                order: [[0, 'desc']]
            });
        });
    </script>
</body>
</html>
