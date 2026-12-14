<?php
    include "Config/config.php";
    require 'operations/verify.php';

    // Njibo les utilisateurs bach n3mro bihom les selects dyal les filtres (Créé par / Enregistré par)
    $sql_users = "SELECT id, name FROM users ORDER BY name ASC";
    $stmt_users = $pdo->prepare($sql_users);
    $stmt_users->execute();
    $Users = $stmt_users->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en" class="light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <title><?=$CompanyName?> | Liste Bons de Réception</title>
    
    <meta name="description" content="" />

    <?php require_once __DIR__ . '/../Config/Favicon_Head.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />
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
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/flatpickr/flatpickr.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />

    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php include 'includes/Menu.php'; ?>
            <div class="layout-page">
                <?php include 'includes/Navbar.php'; ?>
                <div class="content-wrapper">
                    <div class="flex-grow-1 container-p-y container-fluid">
                        
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h4 class="fw-bold mb-1">
                                    <span class="text-muted fw-light"></span> Liste Bons de Réception
                                </h4>
                            </div>
                            <div>
                                <a href="Ajouter_Bon_Reception" class="btn btn-primary">
                                    <i class="ti ti-plus me-1"></i> Ajouter bon de réception
                                </a>
                            </div>
                        </div>

                        <div class="card mb-4 shadow-sm">
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label">Créé par</label>
                                        <select class="form-select select2" id="filter-createur">
                                            <option value="">Tout</option>
                                            <?php foreach($Users as $u): ?>
                                                <option value="<?=$u['id']?>"><?=htmlspecialchars($u['name'])?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Enregistré par</label>
                                        <select class="form-select select2" id="filter-enregistreur">
                                            <option value="">Tout</option>
                                            <?php foreach($Users as $u): ?>
                                                <option value="<?=$u['id']?>"><?=htmlspecialchars($u['name'])?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Type Date</label>
                                        <select class="form-select" id="filter-date-type">
                                            <option value="date_creation">Date de création</option>
                                            <option value="date_enregistrement">Date d'enregistrement</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Séléctionner la Date</label>
                                        <input type="text" class="form-control" id="filter-date" placeholder="YYYY-MM-DD">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Statut</label>
                                        <select class="form-select" id="filter-statut">
                                            <option value="">Tout</option>
                                            <option value="Nouveau">Nouveau</option>
                                            <option value="Enregistré">Enregistré</option>
                                        </select>
                                    </div>
                                    <div class="col-12 mt-3 text-start">
                                        <button id="btn-filter" class="btn btn-primary me-2"><i class="ti ti-filter me-1"></i> Filtrer</button>
                                        <button id="btn-reset" class="btn btn-label-secondary"><i class="ti ti-refresh me-1"></i> Réinitialiser</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card shadow-sm">
                            <div class="card-datatable table-responsive pt-0">
                                <table class="table table-hover" id="table-bons">
                                    <thead>
                                        <tr>
                                            <th>RÉF</th>
                                            <th>HUB</th>
                                            <th>CRÉATION</th>
                                            <th>ENREGISTREMENT</th>
                                            <th>STATUT</th>
                                            <th>COLIS</th>
                                            <th>ACTIONS</th>
                                        </tr>
                                    </thead>
                                </table>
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
    
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>

    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/flatpickr/flatpickr.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/ScannerCodes.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/loadHistorique.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/Liste_Colis_Req.js"></script>

    <script>
        $(document).ready(function() {
            // Initialisation des plugins
            $('.select2').select2();
            $('#filter-date').flatpickr({
                altInput: true,
                altFormat: "d-m-Y",
                dateFormat: "Y-m-d",
            });

            // Initialisation DataTables avec Server-Side Processing
            var dt_table = $("#table-bons").DataTable({
                processing: true,
                serverSide: true, // Hada howa sir bach mat9alch
                ajax: {
                    url: "operations/Get/get_bons_reception.php", // Chemin dyal fichier jdid
                    type: "POST",
                    data: function (d) {
                        // Sift les filtres m3a requete
                        d.createur = $('#filter-createur').val();
                        d.enregistreur = $('#filter-enregistreur').val();
                        d.date_type = $('#filter-date-type').val();
                        d.date = $('#filter-date').val();
                        d.statut = $('#filter-statut').val();
                    }
                },
                columns: [
                    { data: "reference" },
                    { data: "hub_nom" },
                    { data: "creation_info" },
                    { data: "enregistrement_info" },
                    { data: "statut" },
                    { data: "total_colis" },
                    { data: "actions", orderable: false, searchable: false }
                ],
                order: [[2, 'desc']], // Par defaut rtb b date de creation
                dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end mt-n6 mt-md-0"f>><"table-responsive"t><"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
                language: {
                    search: "Rechercher (Réf):",
                    lengthMenu: "Afficher _MENU_ entrées",
                    info: "Affichage _START_ à _END_ sur _TOTAL_",
                    paginate: {
                        next: '<i class="ti ti-chevron-right ti-sm"></i>',
                        previous: '<i class="ti ti-chevron-left ti-sm"></i>',
                    },
                }
            });

            // Lma tbrak 3la Filtrer
            $('#btn-filter').on('click', function() {
                dt_table.ajax.reload();
            });

            // Lma tbrak 3la Reinitialiser
            $('#btn-reset').on('click', function() {
                $('#filter-createur, #filter-enregistreur, #filter-statut').val('').trigger('change');
                $('#filter-date').val('');
                // reset flatpickr
                document.getElementById('filter-date')._flatpickr.clear();
                dt_table.ajax.reload();
            });
        });
    </script>
</body>
</html>
