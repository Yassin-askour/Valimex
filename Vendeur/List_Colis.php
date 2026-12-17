<?php
require "Config/config.php";
require 'operations/verify.php';
require __DIR__ . '/includes/Parcel_Archive.php';

$archivesAvailable = sellerParcelArchivesAvailable($pdo);
$sellerArchiveView = $archivesAvailable && sellerArchiveRequested();
$canArchive = $archivesAvailable && sellerCanArchiveParcels();

if (valimexManagedAccess('seller')) {
    $workspaceRole = 'seller';
    $workspaceTitle = 'Liste des colis';
    $managedSection = 'parcels';
    $workspaceView = __DIR__ . '/../Config/Managed_Portal_View.php';
    $workspaceScript = 'assets/js/seller-parcel-actions.js?v=1';
    require __DIR__ . '/../Config/Portal_Workspace.php';
    exit;
}

// Récupération des villes
$Villes = valimexCityCatalog($pdo);

// Récupération du statut depuis l'URL s'il existe
$statu_url = isset($_GET['statu']) ? htmlspecialchars($_GET['statu']) : '';
?>
<!doctype html>
<html lang="fr" class="valimex-seller light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    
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
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/animate-css/animate.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-daterangepicker/bootstrap-daterangepicker.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
    
    <!-- Helpers -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    
    <style>
        td {
            padding: 10px 5px !important;
        }
        td:first-child {
            padding-left: 1.5rem !important;
            padding-right: 1.5rem !important;
        }
    </style>
    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/seller-parcel-actions.css?v=1">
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
                            
                            <!-- Filtres Section -->
                            <div class="row">
                                <input type="hidden" id="hidden_statu" value="<?= $statu_url ?>">
                                <div class="col-12 mb-4">
                                    <section class="card seller-filter-panel" aria-labelledby="seller-parcel-filters">
                                        <div class="card-header pb-2">
                                            <h5 class="card-title mb-0" id="seller-parcel-filters">Filtres</h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="row g-3 mb-3">
                                                <div class="col-md-2 col-sm-6">
                                                    <label class="form-label" for="Filter2">Ville</label>
                                                    <select id="Filter2" class="selectpicker w-100" data-style="btn-default" data-live-search="true" data-live-search-normalize="true" title="Ville ( TOUT )">
                                                        <option value="">Ville ( TOUT )</option>
                                                        <?php foreach ($Villes as $Ville) : ?>
                                                            <option value="<?= parcelText($Ville['name']) ?>" data-tokens="<?= parcelText(implode(' ', $Ville['search_names'])) ?>"><?= parcelText($Ville['city_label']) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>

                                                <div class="col-md-2 col-sm-6">
                                                    <label class="form-label" for="Filter4">Paiement</label>
                                                    <select id="Filter4" class="selectpicker w-100" data-style="btn-default" data-live-search="true" title="État ( TOUT )">
                                                        <option value="">État ( TOUT )</option>
                                                        <option value="Non Payé">Non Payé</option>
                                                        <option value="Payé">Payé</option>
                                                        <option value="Facturé">Facturé</option>
                                                        <option value="En Cours de Facturation">En Cours de Facturation</option>
                                                    </select>
                                                </div>

                                                <?php if (empty($statu_url)) : ?>
                                                    <div class="col-md-3 col-sm-6">
                                                        <label class="form-label" for="Filter3">Statut</label>
                                                        <select id="Filter3" class="selectpicker w-100" data-style="btn-default" data-live-search="true" title="Statut ( TOUT )">
                                                            <option value="">Statut ( TOUT )</option>
                                                            <?= parcelStatusOptions(null) ?>
                                                        </select>
                                                    </div>
                                                <?php endif; ?>

                                                <div class="col-md-2 col-sm-6">
                                                    <label class="form-label" for="Filter5">Date de référence</label>
                                                    <select id="Filter5" class="selectpicker w-100" data-style="btn-default" data-live-search="true" title="Type de date">
                                                        <option value="">Type de la date</option>
                                                        <option value="Date de Livraison">Date de Livraison</option>
                                                        <option value="Date de Création">Date de Création</option>
                                                        <option value="Dernière Action">Dernière Action</option>
                                                    </select>
                                                </div>

                                                <div class="col-md-3 col-sm-12">
                                                    <label class="form-label" for="Filter6">Période</label>
                                                    <input type="text" id="Filter6" class="form-control" placeholder="Sélectionnez la période" />
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-12">
                                                    <button type="button" id="btn-filtrer" class="btn btn-primary">
                                                        <i class="ti ti-filter me-1"></i> Filtrer
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </section>
                                </div>
                                
                                <!-- Table Section -->
                                <div class="col-12 col-lg-12">
                                    <div class="card mb-6 seller-parcels-card">
                                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap pb-0">
                                            <h5 class="mb-0"><?= $sellerArchiveView ? 'Colis archivés' : 'Expéditions' ?></h5>
                                            <?php if ($archivesAvailable) require __DIR__ . '/includes/Parcel_Archive_Tabs.php'; ?>
                                            <div class="seller-parcels-actions">
                                                <div class="btn-group me-2 bulk-actions d-none">
                                                    <button type="button" class="btn btn-primary dropdown-toggle" id="bulkActionsDropdown" data-bs-toggle="dropdown">
                                                        <i class="me-2 ti ti-sticker-2"></i> Exporter étiquettes
                                                    </button>
                                                    <ul class="dropdown-menu" aria-labelledby="bulkActionsDropdown">
                                                        <li><a class="dropdown-item bulk-export" data-type="a4" href="#">A4</a></li>
                                                        <li><a class="dropdown-item bulk-export" data-type="10cm" href="#">10cm * 7cm</a></li>
                                                        <li><a class="dropdown-item bulk-export" data-type="carre" href="#">10cm * 10cm</a></li>
                                                    </ul>
                                                </div>
                                                <a href="Nouvelle_Colis" class="btn btn-primary"><i class="me-1 ti ti-plus" aria-hidden="true"></i> Ajouter un colis</a>
                                                <a href="Importer_Colis" class="btn btn-outline-primary"><i class="me-1 ti ti-package-import" aria-hidden="true"></i> Importer</a>
                                            </div>
                                        </div>
                                        <div class="alert alert-success mx-3 mt-3 mb-0" id="seller-parcel-archive-feedback" role="status" tabindex="-1" hidden></div>
                                        <div class="card-datatable table-responsive pt-0">
                                            <table id="Table" class="datatables-basic table seller-parcel-table">
                                                <thead>
                                                    <tr>
                                                        <th><input type="checkbox" id="selectAll"></th>
                                                        <th>Produit</th>
                                                        <th>Code</th>
                                                        <th>Ville</th>
                                                        <th>Statut</th>
                                                        <th>Paiement</th>
                                                        <th>Nom</th>
                                                        <th>Téléphone</th>
                                                        <th>Note</th>
                                                        <th>Dernière action</th>
                                                        <th class="seller-parcel-action-cell">Actions</th>
                                                        <th class="d-none"></th>
                                                        <th class="d-none"></th>
                                                        <th class="d-none"></th>
                                                    </tr>
                                                </thead>
                                                <tbody></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Modals Section -->
                            <?php if ($canArchive) require __DIR__ . '/includes/Parcel_Archive_Modal.php'; ?>
                            <div class="modal fade" id="editUser2" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header mb-4">
                                            <h5 class="modal-title">Activité d'expédition</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body pt-1">
                                            <ul class="timeline pb-0 mb-0"></ul>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="modal fade" id="Ajouter_Commentaire" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-scrollable modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Ajouter Un Commentaire</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <form action="operations/Add/Colis_Commentaire.php" method="POST" class="row g-2" enctype='multipart/form-data'>
                                                <input type="hidden" id="Colis_reference" name="colis_id">
                                                <div class="col-md-12 mb-4">
                                                    <label class="form-label" for="AD_Commentaire">Commentaire</label>
                                                    <textarea name="commentaire" class="form-control" rows="4" id="AD_Commentaire"></textarea>
                                                </div>
                                                <div class="col-md-12 mb-4 text-end">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                                                    <button type="submit" class="btn btn-primary">Ajouter</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="modal fade" id="Relancer" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-scrollable modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Relancer le Colis</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <form action="operations/Modifier/Relancer_Colis.php" method="POST" class="row g-2" enctype='multipart/form-data'>
                                                <input type="hidden" id="Colis_reference2" name="colis_id">
                                                <div class="col-md-6 mb-4">
                                                    <label class="form-label" for="MD_Destinataire">Nouveau Client</label>
                                                    <input type="text" name="destinataire" class="form-control" id="MD_Destinataire" placeholder="Nouveau Client" required>
                                                </div>
                                                <div class="col-md-6 mb-4">
                                                    <label class="form-label" for="MD_Phone">Téléphone</label>
                                                    <input type="text" name="Phone" class="form-control" id="MD_Phone" placeholder="Téléphone" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="Relaunch_Delivery_Zone" class="form-label">Zone de livraison</label>
                                                    <select id="Relaunch_Delivery_Zone" name="delivery_zone_id" class="form-select" data-filters-delivery-city="Select_Ville">
                                                        <option value="">Toutes les zones</option>
                                                        <?php foreach (valimexDeliveryZones($pdo) as $zone): ?>
                                                            <option value="<?= (int) $zone['id'] ?>"><?= parcelText($zone['name']) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="Select_Ville" class="form-label">Ville</label>
                                                    <select id="Select_Ville" name="client_ville" class="selectpicker w-100" data-style="btn-default" data-hide-disabled="true" data-live-search="true" data-live-search-normalize="true" required>
                                                        <option value="">Sélectionnez Ville</option>
                                                        <?php foreach ($Villes as $Ville): ?>
                                                            <option value="<?= (int) $Ville['id'] ?>" data-tokens="<?= parcelText(implode(' ', $Ville['search_names'])) ?>"
                                                                data-zones="<?= parcelText(implode(' ', $Ville['delivery_zone_ids'])) ?>">
                                                                <?= parcelText($Ville['city_label']) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-6 mb-4">
                                                    <label class="form-label" for="MD_Adresse">Adresse</label>
                                                    <input type="text" name="Adresse" class="form-control" id="MD_Adresse" placeholder="Adresse" required>
                                                </div>
                                                <div class="col-md-12 mb-4">
                                                    <label class="form-label" for="MD_Commentaire2">Commentaire</label>
                                                    <textarea name="commentaire2" class="form-control" rows="4" id="MD_Commentaire2"></textarea>
                                                </div>
                                                <div class="col-md-12 mb-4 text-end">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                                                    <button type="submit" class="btn btn-primary">Relancer</button>
                                                </div>
                                            </form>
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
    </div>
    
    <form id="Coli-form" action="operations/Modifier/Coli_Enregistree" method="POST" hidden>
        <input type="hidden" name="Coli_id" id="Coli_id" hidden>
        <button type="submit" name="Coli_Enregistree" id="Coli_Enregistree" hidden></button>
    </form>

    <!-- Core & Vendor JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/moment/moment.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-daterangepicker/bootstrap-daterangepicker.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/List_Colis-f.js"></script>
    <script defer src="<?= Cdn_URL_ ?>assets/js/seller-parcel-actions.js?v=1"></script>

    <!-- Custom JS Initialization -->
    <script>
        $(document).ready(function() {
            // 1. Configuration Daterangepicker
            $("#Filter6").daterangepicker({
                autoUpdateInput: false,
                ranges: {
                    "Aujourd'hui": [moment(), moment()],
                    'Hier': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                    '7 derniers jours': [moment().subtract(6, 'days'), moment()],
                    '30 derniers jours': [moment().subtract(29, 'days'), moment()],
                    'Ce mois': [moment().startOf('month'), moment().endOf('month')],
                    'Le mois dernier': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
                },
                locale: {
                    cancelLabel: "Clear",
                    applyLabel: "Apply",
                    customRangeLabel: "Custom Range",
                    format: "MM/DD/YYYY",
                },
            });

            // Evenements Daterangepicker
            $("#Filter6").on("apply.daterangepicker", function(ev, picker) {
                $(this).val(picker.startDate.format("MM/DD/YYYY") + " - " + picker.endDate.format("MM/DD/YYYY"));
            }).on("cancel.daterangepicker", function() {
                $(this).val("");
            }).on("click", function() {
                $(this).data("daterangepicker").show();
            });

            $("#Filter5").on("change", function() {
                $("#Filter6").val("");
            });

            // 2. Initialisation DataTables (Serveur-side unifié)
            var table = $("#Table").DataTable({
                serverSide: true,
                processing: true,
                search: { search: <?= json_encode($sellerSearch, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?> },
                dom: '<"card-header p-0 flex-column flex-md-row"<"head-label text-center">><"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end mt-n6 mt-md-0"f>>t<"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
                ajax: {
                    url: "operations/Get/Colis.php",
                    type: "GET",
                    data: function(d) {
                        var hiddenStatu = $("#hidden_statu").val();
                        d.Filter2 = $("#Filter2").val();
                        d.Filter3 = hiddenStatu !== "" ? hiddenStatu : $("#Filter3").val();
                        d.Filter4 = $("#Filter4").val();
                        d.dateType = $("#Filter5").val();
                        d.dateRange = $("#Filter6").val();
                        d.archived = <?= $sellerArchiveView ? '"1"' : '"0"' ?>;
                    },
                },
                displayLength: 10,
                lengthMenu: [10, 25, 50, 75, 100, 500],
                language: {
                    paginate: {
                        next: '<i class="ti ti-chevron-right ti-sm"></i>',
                        previous: '<i class="ti ti-chevron-left ti-sm"></i>',
                    },
                    emptyTable: <?= json_encode($sellerArchiveView ? 'Aucun colis archivé.' : 'Aucun colis actif.', JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?>,
                },
                order: [[9, "desc"]],
                columns: [
                    {
                        data: null,
                        orderable: false,
                        className: "select-checkbox",
                        render: function(data, type, row) { return '<input type="checkbox" class="row-checkbox" value="' + row[1] + '">'; }
                    },
                    { data: 0 }, { data: 1 }, { data: 2 }, { data: 3 }, { data: 4 }, 
                    { data: 5 }, { data: 6 }, { data: 7 }, { data: 8 },
                    { data: 9, orderable: false, searchable: false, className: 'seller-parcel-action-cell' },
                    { data: 10, visible: false }, { data: 11, visible: false }, { data: 12, visible: false }
                ]
            });

            // Filtrage manuel
            $("#btn-filtrer").on("click", function() {
                table.ajax.reload();
            });

            // Events DataTable
            table.on("draw.dt", function() {
                if (typeof Add_Comment === "function") Add_Comment();
                if (typeof Relancer_code === "function") Relancer_code();
            });

            // 3. Gestion des Actions Groupées (Bulk Actions)
            $("#selectAll").on("click", function() {
                $(".row-checkbox").prop("checked", $(this).prop("checked"));
                toggleBulkActions();
            });

            $("#Table tbody").on("click", ".row-checkbox", function() {
                $("#selectAll").prop("checked", $(".row-checkbox:checked").length === $(".row-checkbox").length);
                toggleBulkActions();
            });

            function toggleBulkActions() {
                if ($(".row-checkbox:checked").length > 0) {
                    $(".bulk-actions").removeClass("d-none");
                } else {
                    $(".bulk-actions").addClass("d-none");
                }
            }

            // Exportation
            $(document).on("click", ".bulk-export", function(e) {
                e.preventDefault();
                let selectedIds = [];
                $(".row-checkbox:checked").each(function() { selectedIds.push($(this).val()); });

                if (selectedIds.length > 0) {
                    let exportType = $(this).data("type");
                    let baseUrl = "<?= Cdn_URL_ ?>";
                    let endpoints = {
                        "a4": "PDF/Etiquette_A4?id=",
                        "10cm": "PDF/Etiquette_10cm?id=",
                        "carre": "PDF/Etiquette_Carre?id="
                    };
                    if(endpoints[exportType]) {
                        window.open(baseUrl + endpoints[exportType] + selectedIds.join(","), "_blank");
                    }
                } else {
                    alert("Veuillez sélectionner au moins un colis pour l'exportation.");
                }
            });

            // 4. Historique
            function loadHistorique(orderId) {
                const timelineContainer = document.querySelector("#editUser2 .timeline");
                timelineContainer.innerHTML = `
                    <li class="timeline-item border-transparent">
                        <div class="timeline-event d-flex flex-column justify-content-center align-items-center" style="padding: 2rem 0;">
                            <div class="spinner-border text-primary mb-2" role="status"><span class="visually-hidden">Chargement...</span></div>
                            <p class="text-muted mb-0">Chargement en cours...</p>
                        </div>
                    </li>`;

                fetch("operations/Get/Historique.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: new URLSearchParams({id: orderId})
                })
                .then(res => res.json())
                .then(data => {
                    if (data.error) {
                        timelineContainer.innerHTML = `<li class="timeline-item"><div class="timeline-event"><h6 class="text-danger">Error</h6><p>${data.error}</p></div></li>`;
                    } else if (data.length === 0) {
                        timelineContainer.innerHTML = `<li class="timeline-item"><div class="timeline-event"><p>Aucun historique trouvé.</p></div></li>`;
                    } else {
                        const entries = data.map(item => {
                            const entry = document.createElement("li");
                            entry.className = "timeline-item timeline-item-transparent";
                            const event = document.createElement("div");
                            event.className = "timeline-event";
                            const badge = document.createElement("span");
                            badge.className = "badge";
                            badge.style.cssText = item.status_style;
                            badge.textContent = item.status_label;
                            const time = document.createElement("small");
                            time.className = "text-muted ms-2";
                            time.textContent = item.date_text;
                            const text = document.createElement("p");
                            text.className = "mb-1 mt-2";
                            text.textContent = item.commentaire;
                            event.append(badge, time, text);
                            if (item.location) {
                                const place = document.createElement("small");
                                place.textContent = item.location;
                                event.append(place);
                            }
                            entry.append(event);
                            return entry;
                        });
                        timelineContainer.replaceChildren(...entries);
                    }
                })
                .catch(err => {
                    timelineContainer.innerHTML = `<li class="timeline-item"><div class="timeline-event"><h6 class="text-danger">Error</h6><p>Échec du chargement.</p></div></li>`;
                });
            }

            $(document).on("click", ".btn-historique", function() {
                loadHistorique($(this).data("id"));
            });
        });
    </script>
</body>
</html>
