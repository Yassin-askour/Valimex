<?php
require "Config/config.php";
require 'operations/verify.php';

// Fetch zones from DB
$sql = "SELECT z.*, (SELECT COUNT(*) FROM delivery_zone_cities d WHERE d.zone_id = z.id)
    + (SELECT COUNT(*) FROM villes v WHERE v.zones_id = z.id
        AND NOT EXISTS (SELECT 1 FROM delivery_zone_cities d WHERE d.ville_id = v.id)) AS delivery_members
    FROM zones z ORDER BY z.name, z.id";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$zones = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VitLiv | Liste des Zones</title>
    <script src="https://unpkg.com/html5-qrcode/html5-qrcode.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&ampdisplay=swap" rel="stylesheet" />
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
                                    <div class="nav-align-top">
                                        <ul class="nav nav-pills flex-column flex-md-row mb-6 gap-2 gap-lg-0">
                                            <li class="nav-item">
                                                <a class="nav-link" href="Ajouter_Zone"><i class="ti-sm ti ti-map-plus me-1_5"></i> Ajouter une Zone</a>
                                            </li>
                                            <li class="nav-item">
                                                <a class="nav-link active" href="javascript:void(0);"><i class="ti-sm ti ti-map me-1_5"></i> Liste des Zones</a>
                                            </li>
                                            <li class="nav-item">
                                                <a class="nav-link" href="Ajouter_Ville"><i class="ti-sm ti ti-map-pin-plus me-1_5"></i> Ajouter des Villes</a>
                                            </li>
                                            <li class="nav-item">
                                                <a class="nav-link" href="Liste_Villes"><i class="ti-sm ti ti-map-pins me-1_5"></i> Liste des Villes</a>
                                            </li>
                                        </ul>
                                    </div>
                                    <div class="card mb-6">
                                        <div class="card-header d-flex justify-content-between">
                                            <div>
                                                <h5 class="card-title mb-0">Liste des Zones</h5>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="table-responsive text-nowrap">
                                                <table id="ListArticles" class="table table-striped" style="width:100%">
                                                    <thead>
                                                        <tr>
                                                            <th>Référence</th>
                                                            <th>Nom de Zone</th>
                                                            <th>Localités</th>
                                                            <th>Frais Livraison (M/A)</th>
                                                            <th>Frais Retour (M/A)</th>
                                                            <th>Statut</th>
                                                            <th>Actions</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($zones as $zone): ?>
                                                            <tr>
                                                                <td><span class="fw-medium"><?= htmlspecialchars($zone['reference']) ?></span></td>
                                                                <td><?= parcelText($zone['delivery_source_name'] ?? $zone['name']) ?></td>
                                                                <td><?= (int) $zone['delivery_members'] ?></td>
                                                                <td><?= htmlspecialchars($zone['frais_livraison_m']) ?> / <?= htmlspecialchars($zone['frais_livraison_a']) ?> DH</td>
                                                                <td><?= htmlspecialchars($zone['frais_retour_m']) ?> / <?= htmlspecialchars($zone['frais_retour_a']) ?> DH</td>
                                                                <td>
                                                                    <?php if ($zone['statu'] == 'Active'): ?>
                                                                        <span class="badge bg-label-success">Active</span>
                                                                    <?php else: ?>
                                                                        <span class="badge bg-label-danger">Inactive</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td>
                                                                    <div class="dropdown">
                                                                        <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                                                            <i class="ti ti-dots-vertical"></i>
                                                                        </button>
                                                                        <div class="dropdown-menu">
                                                                            <a class="dropdown-item edit-zone-btn" href="javascript:void(0);"
                                                                                data-id="<?= $zone['id'] ?>"
                                                                                data-name="<?= htmlspecialchars($zone['name']) ?>"
                                                                                data-reference="<?= htmlspecialchars($zone['reference']) ?>"
                                                                                data-frais_livraison_m="<?= $zone['frais_livraison_m'] ?>"
                                                                                data-frais_livraison_a="<?= $zone['frais_livraison_a'] ?>"
                                                                                data-frais_retour_m="<?= $zone['frais_retour_m'] ?>"
                                                                                data-frais_retour_a="<?= $zone['frais_retour_a'] ?>"
                                                                                data-delai_min="<?= $zone['delai_min'] ?>"
                                                                                data-delai_max="<?= $zone['delai_max'] ?>"
                                                                                data-code_envoie="<?= htmlspecialchars($zone['code_envoie']) ?>"
                                                                                data-code_retour="<?= htmlspecialchars($zone['code_retour']) ?>"
                                                                                data-statu="<?= $zone['statu'] ?>"
                                                                                data-bs-toggle="modal" data-bs-target="#editZoneModal">
                                                                                <i class="ti ti-pencil me-1"></i> Modifier
                                                                            </a>

                                                                            <a class="dropdown-item block-zone-btn" href="javascript:void(0);"
                                                                                data-id="<?= $zone['id'] ?>"
                                                                                data-name="<?= htmlspecialchars($zone['name']) ?>"
                                                                                data-statu="<?= $zone['statu'] ?>"
                                                                                data-bs-toggle="modal" data-bs-target="#globalBlockModal">
                                                                                <i class="ti ti-ban me-1"></i> <?= $zone['statu'] == 'Active' ? 'Bloquer' : 'Débloquer' ?>
                                                                            </a>

                                                                            <a class="dropdown-item text-danger delete-zone-btn" href="javascript:void(0);"
                                                                                data-id="<?= $zone['id'] ?>"
                                                                                data-name="<?= htmlspecialchars($zone['name']) ?>"
                                                                                data-bs-toggle="modal" data-bs-target="#globalDeleteModal">
                                                                                <i class="ti ti-archive me-1"></i> Désactiver
                                                                            </a>
                                                                        </div>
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

                            <div class="modal fade" id="editZoneModal" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header mb-4">
                                            <h5 class="modal-title" id="modalCenterTitle">Modifier la Zone</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body pt-1">
                                            <form action="operations/Edit/Zone" method="POST">
                                                <?= valimexFormTokenField('admin-zone-catalog') ?>
                                                <input type="hidden" id="edit_zone_id" name="id" value="">
                                                <div class="row">
                                                    <div class="col-12 col-md-4 mb-4">
                                                        <label class="form-label" for="edit_reference">Référence</label>
                                                        <div class="input-group input-group-merge">
                                                            <span class="input-group-text"><i class="ti ti-sticker-2"></i></span>
                                                            <input type="text" id="edit_reference" name="reference" class="form-control" placeholder="Ex: ZN-CASA-01" required />
                                                        </div>
                                                    </div>

                                                    <div class="col-12 col-md-8 mb-4">
                                                        <label class="form-label" for="edit_name">Nom de la zone</label>
                                                        <div class="input-group input-group-merge">
                                                            <span class="input-group-text"><i class="ti ti-map"></i></span>
                                                            <input type="text" id="edit_name" name="name" class="form-control" placeholder="Ex: Casablanca Centre" required />
                                                        </div>
                                                    </div>

                                                    <div class="col-12">
                                                        <h6 class="text-muted">Frais de livraison</h6>
                                                    </div>

                                                    <div class="col-12 col-md-6 mb-4">
                                                        <label class="form-label" for="edit_delivery_same">Même ville</label>
                                                        <div class="input-group input-group-merge">
                                                            <span class="input-group-text"><i class="ti ti-truck"></i></span>
                                                            <input type="number" id="edit_delivery_same" name="frais_livraison_m" class="form-control" min="0" required />
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-6 mb-4">
                                                        <label class="form-label" for="edit_delivery_other">Autre ville</label>
                                                        <div class="input-group input-group-merge">
                                                            <span class="input-group-text"><i class="ti ti-truck-delivery"></i></span>
                                                            <input type="number" id="edit_delivery_other" name="frais_livraison_a" class="form-control" min="0" required />
                                                        </div>
                                                    </div>

                                                    <div class="col-12">
                                                        <h6 class="text-muted">Frais de retour</h6>
                                                    </div>

                                                    <div class="col-12 col-md-6 mb-4">
                                                        <label class="form-label" for="edit_return_same">Même ville</label>
                                                        <div class="input-group input-group-merge">
                                                            <span class="input-group-text"><i class="ti ti-refresh"></i></span>
                                                            <input type="number" id="edit_return_same" name="frais_retour_m" class="form-control" min="0" required />
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-6 mb-4">
                                                        <label class="form-label" for="edit_return_other">Autre ville</label>
                                                        <div class="input-group input-group-merge">
                                                            <span class="input-group-text"><i class="ti ti-arrow-back"></i></span>
                                                            <input type="number" id="edit_return_other" name="frais_retour_a" class="form-control" min="0" required />
                                                        </div>
                                                    </div>

                                                    <div class="col-12">
                                                        <h6 class="text-muted">Délais de livraison</h6>
                                                    </div>

                                                    <div class="col-12 col-md-6 mb-4">
                                                        <label class="form-label" for="edit_delay_min">Délai minimum (heures)</label>
                                                        <div class="input-group input-group-merge">
                                                            <span class="input-group-text"><i class="ti ti-clock"></i></span>
                                                            <input type="number" id="edit_delay_min" name="delai_min" class="form-control" min="0" required />
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-6 mb-4">
                                                        <label class="form-label" for="edit_delay_max">Délai maximum (heures)</label>
                                                        <div class="input-group input-group-merge">
                                                            <span class="input-group-text"><i class="ti ti-alarm"></i></span>
                                                            <input type="number" id="edit_delay_max" name="delai_max" class="form-control" min="0" required />
                                                        </div>
                                                    </div>

                                                    <div class="col-12">
                                                        <h6 class="text-muted">Codes</h6>
                                                    </div>

                                                    <div class="col-12 col-md-6 mb-4">
                                                        <label class="form-label" for="edit_code_envoi">Code ENVOI</label>
                                                        <div class="input-group input-group-merge">
                                                            <span class="input-group-text"><i class="ti ti-hash"></i></span>
                                                            <input type="text" id="edit_code_envoi" name="code_envoie" class="form-control" required />
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-6 mb-4">
                                                        <label class="form-label" for="edit_code_retour">Code RETOUR</label>
                                                        <div class="input-group input-group-merge">
                                                            <span class="input-group-text"><i class="ti ti-hash"></i></span>
                                                            <input type="text" id="edit_code_retour" name="code_retour" class="form-control" required />
                                                        </div>
                                                    </div>

                                                    <div class="col-12 mb-4">
                                                        <label class="form-label" for="edit_statu">Statut</label>
                                                        <select id="edit_statu" name="statu" class="form-select">
                                                            <option value="Active">Active</option>
                                                            <option value="Inactive">Inactive</option>
                                                        </select>
                                                    </div>

                                                    <div class="col-12 mt-2">
                                                        <button type="submit" class="btn btn-primary w-100">
                                                            Sauvegarder les modifications
                                                        </button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="modal fade" id="globalDeleteModal" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-sm">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Désactiver la zone</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            Confirmez-vous le retrait du service de la zone <strong id="delete_zone_name_display"></strong> ?
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Annuler</button>
                                            <form action="operations/Delete/Zone" method="POST">
                                                <?= valimexFormTokenField('admin-zone-catalog') ?>
                                                <input type="hidden" name="zone_id" id="delete_zone_id" value="">
                                                <button type="submit" class="btn btn-danger">Désactiver</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="modal fade" id="globalBlockModal" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-sm">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="block_modal_title">Bloquer la zone</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            Es-tu sûr de vouloir <span id="block_action_text">bloquer</span> la zone <strong id="block_zone_name_display"></strong> ?
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Annuler</button>
                                            <form action="operations/Status/Zone" method="POST">
                                                <?= valimexFormTokenField('admin-zone-catalog') ?>
                                                <input type="hidden" name="zone_id" id="block_zone_id" value="">
                                                <input type="hidden" name="new_status" id="block_new_status" value="">
                                                <button type="submit" class="btn" id="block_submit_btn">Confirmer</button>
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
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/flatpickr/flatpickr.js"></script>

    <script>
        $(document).ready(function() {
            // DataTables Initialization
            var dt_ajax_table = $("#ListArticles");
            if (dt_ajax_table.length) {
                var dt_ajax = dt_ajax_table.dataTable({
                    processing: true,
                    order: [],
                    dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end mt-n6 mt-md-0"f>><"table-responsive"t><"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
                    language: {
                        paginate: {
                            next: '<i class="ti ti-chevron-right ti-sm"></i>',
                            previous: '<i class="ti ti-chevron-left ti-sm"></i>',
                        },
                    },
                });
            }

            // --- JS dyal les Modals (Mkhdm b Event Delegation bach tkhdam m3a l'pagination dyal DataTables) ---

            // 1. Remplir Modal Modifier
            $(document).on('click', '.edit-zone-btn', function() {
                $('#edit_zone_id').val($(this).data('id'));
                $('#edit_name').val($(this).data('name'));
                $('#edit_reference').val($(this).data('reference'));
                $('#edit_delivery_same').val($(this).data('frais_livraison_m'));
                $('#edit_delivery_other').val($(this).data('frais_livraison_a'));
                $('#edit_return_same').val($(this).data('frais_retour_m'));
                $('#edit_return_other').val($(this).data('frais_retour_a'));
                $('#edit_delay_min').val($(this).data('delai_min'));
                $('#edit_delay_max').val($(this).data('delai_max'));
                $('#edit_code_envoi').val($(this).data('code_envoie'));
                $('#edit_code_retour').val($(this).data('code_retour'));
                $('#edit_statu').val($(this).data('statu'));
            });

            // 2. Remplir Modal Supprimer
            $(document).on('click', '.delete-zone-btn', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');

                $('#delete_zone_id').val(id);
                $('#delete_zone_name_display').text(name);
            });

            // 3. Remplir Modal Bloquer/Débloquer
            $(document).on('click', '.block-zone-btn', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');
                const statu = $(this).data('statu');

                // Nchofo la zone wach active wla la
                const isActif = (statu === 'Active');

                // N9ado Text w status jdid 3la 7sab l7ala
                const actionText = isActif ? 'bloquer' : 'débloquer';
                const actionTitle = isActif ? 'Bloquer la zone' : 'Débloquer la zone';
                const newStatus = isActif ? 'Inactive' : 'Active';
                const btnClass = isActif ? 'btn-warning' : 'btn-success';

                // N3mro l'modal
                $('#block_zone_id').val(id);
                $('#block_new_status').val(newStatus);
                $('#block_zone_name_display').text(name);
                $('#block_action_text').text(actionText);
                $('#block_modal_title').text(actionTitle);

                // Nbadlo couleur dyal btn Confirmer
                $('#block_submit_btn').removeClass('btn-warning btn-success').addClass(btnClass);
            });
        });
    </script>
</body>

</html>
