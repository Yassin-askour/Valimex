<?php
require "Config/config.php";
require 'operations/verify.php';

// 1. Fetch les villes mn DB
$villes = valimexCityCatalog($pdo, false);

// 2. Fetch les zones bach n7tohom f l'modal dyal Modifier (bach t9dr tbedel l'zone dyal l'ville)
$sqlZones = "SELECT id, name FROM zones ORDER BY name ASC";
$stmtZones = $pdo->prepare($sqlZones);
$stmtZones->execute();
$zones_list = $stmtZones->fetchAll(PDO::FETCH_ASSOC);

function getZoneStyle($id){
    $hue = ($id * 137.5) % 360;
    $textColor = "hsl({$hue}, 80%, 45%)";
    $bgColor = "hsla({$hue}, 80%, 45%, 0.15)";
    return "background-color: {$bgColor} !important; color: {$textColor} !important;";
}

?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VitLiv | Liste des Villes</title>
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
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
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
                                            <a class="nav-link" href="Liste_Zones"><i class="ti-sm ti ti-map me-1_5"></i> Liste des Zones</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" href="Ajouter_Ville"><i class="ti-sm ti ti-map-pin-plus me-1_5"></i> Ajouter des Villes</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link active" href="javascript:void(0);"><i class="ti-sm ti ti-map-pins me-1_5"></i> Liste des Villes</a>
                                        </li>
                                    </ul>
                                </div>
                                    <div class="card mb-6">
                                        <div class="card-header d-flex justify-content-between">
                                            <div>
                                                <h5 class="card-title mb-0">Liste des Villes</h5>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="table-responsive text-nowrap">
                                                <table id="ListArticles" class="table table-striped" style="width:100%">
                                                    <thead>
                                                        <tr>
                                                            <th>Référence</th>
                                                            <th>Ville</th>
                                                            <th>Zones de livraison</th>
                                                            <th>Zone opérationnelle</th>
                                                            <th>Frais Livraison (M/A)</th>
                                                            <th>Frais Retour (M/A)</th>
                                                            <th>Délai</th>
                                                            <th>Statut</th>
                                                            <th>Actions</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($villes as $ville): ?>
                                                            <tr>
                                                                <td><span class="fw-medium"><?= htmlspecialchars($ville['reference']) ?></span></td>
                                                                <td data-search="<?= parcelText(valimexCityKey(implode(' ', [$ville['name'], ...$ville['search_names']]))) ?>"><strong><?= htmlspecialchars($ville['name']) ?></strong></td>
                                                                <td><?= parcelText(implode(' · ', array_column($ville['delivery_zones'], 'name')) ?: ($ville['zone_name'] ?? 'Non affectée')) ?></td>
                                                                <td>
                                                                    <span class="badge" style="<?= getZoneStyle((int) $ville['zones_id']) ?>">
                                                                        <?= htmlspecialchars($ville['zone_name'] ?? 'Non affectée') ?>
                                                                    </span>
                                                                </td>
                                                                <?php if ($ville['tariff_state'] === 'configured'): ?>
                                                                    <td><?= (int) $ville['frais_livraison_m'] ?> / <?= (int) $ville['frais_livraison_a'] ?> DH</td>
                                                                    <td><?= (int) $ville['frais_retour_m'] ?> / <?= (int) $ville['frais_retour_a'] ?> DH</td>
                                                                    <td><?= (int) $ville['delai_min'] ?>–<?= (int) $ville['delai_max'] ?> h</td>
                                                                <?php else: ?>
                                                                    <td><?= $ville['tariff_state'] === 'review' ? 'Tarif à vérifier' : 'Tarif manquant' ?></td>
                                                                    <td>—</td><td>—</td>
                                                                <?php endif; ?>
                                                                <td>
                                                                    <?php if ($ville['statu'] == 'Active'): ?>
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
                                                                            <a class="dropdown-item edit-ville-btn" href="javascript:void(0);"
                                                                                data-id="<?= $ville['id'] ?>"
                                                                                data-name="<?= htmlspecialchars($ville['name']) ?>"
                                                                                data-zones_id="<?= $ville['zones_id'] ?>"
                                                                                data-reference="<?= htmlspecialchars($ville['reference']) ?>"
                                                                                data-tariff_state="<?= parcelText($ville['tariff_state']) ?>"
                                                                                data-frais_livraison_m="<?= $ville['frais_livraison_m'] ?>"
                                                                                data-frais_livraison_a="<?= $ville['frais_livraison_a'] ?>"
                                                                                data-frais_retour_m="<?= $ville['frais_retour_m'] ?>"
                                                                                data-frais_retour_a="<?= $ville['frais_retour_a'] ?>"
                                                                                data-delai_min="<?= $ville['delai_min'] ?>"
                                                                                data-delai_max="<?= $ville['delai_max'] ?>"
                                                                                data-code_envoie="<?= htmlspecialchars($ville['code_envoie'] ?? '') ?>"
                                                                                data-code_retour="<?= htmlspecialchars($ville['code_retour']) ?>"
                                                                                data-statu="<?= $ville['statu'] ?>"
                                                                                data-bs-toggle="modal" data-bs-target="#editVilleModal">
                                                                                <i class="ti ti-pencil me-1"></i> Modifier
                                                                            </a>

                                                                            <a class="dropdown-item block-ville-btn" href="javascript:void(0);"
                                                                                data-id="<?= $ville['id'] ?>"
                                                                                data-name="<?= htmlspecialchars($ville['name']) ?>"
                                                                                data-statu="<?= $ville['statu'] ?>"
                                                                                data-bs-toggle="modal" data-bs-target="#globalBlockModal">
                                                                                <i class="ti ti-ban me-1"></i> <?= $ville['statu'] == 'Active' ? 'Bloquer' : 'Débloquer' ?>
                                                                            </a>

                                                                            <a class="dropdown-item text-danger delete-ville-btn" href="javascript:void(0);"
                                                                                data-id="<?= $ville['id'] ?>"
                                                                                data-name="<?= htmlspecialchars($ville['name']) ?>"
                                                                                data-bs-toggle="modal" data-bs-target="#globalDeleteModal">
                                                                                <i class="ti ti-archive me-1"></i> Archiver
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

                            <div class="modal fade" id="editVilleModal" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header mb-4">
                                            <h5 class="modal-title">Modifier la Ville</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body pt-1">
                                            <form action="operations/Edit/Ville" method="POST">
                                                <?= valimexFormTokenField('admin-ville-catalog') ?>
                                                <input type="hidden" id="edit_ville_id" name="id" value="">
                                                <div class="row">

                                                    <div class="col-12 col-md-4 mb-4">
                                                        <label class="form-label" for="edit_name">Nom de la ville</label>
                                                        <div class="input-group input-group-merge">
                                                            <span class="input-group-text"><i class="ti ti-map-pin"></i></span>
                                                            <input type="text" id="edit_name" name="name" class="form-control" required />
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-4 mb-4">
                                                        <label class="form-label" for="edit_zones_id">Zone opérationnelle</label>
                                                        <select id="edit_zones_id" name="zones_id" class="select2 form-select w-100">
                                                            <option value="">Non affectée</option>
                                                            <?php foreach ($zones_list as $z): ?>
                                                                <option value="<?= $z['id'] ?>"><?= htmlspecialchars($z['name']) ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>

                                                    <div class="col-12 col-md-4 mb-4">
                                                        <label class="form-label" for="edit_reference">Référence</label>
                                                        <div class="input-group input-group-merge">
                                                            <span class="input-group-text"><i class="ti ti-sticker-2"></i></span>
                                                            <input type="text" id="edit_reference" name="reference" class="form-control" maxlength="3" pattern="[A-Z]{3}" required />
                                                        </div>
                                                    </div>

                                                    <div class="col-12 mb-4">
                                                        <label class="form-label" for="edit_tariff_state">Disponibilité du tarif</label>
                                                        <select id="edit_tariff_state" name="tariff_state" class="form-select">
                                                            <option value="configured">Configuré</option>
                                                            <option value="missing">Manquant</option>
                                                            <option value="review">À vérifier</option>
                                                        </select>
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
                                                        <h6 class="text-muted">Délais de livraison & Codes</h6>
                                                    </div>

                                                    <div class="col-12 col-md-3 mb-4">
                                                        <label class="form-label" for="edit_delay_min">Délai min (h)</label>
                                                        <input type="number" id="edit_delay_min" name="delai_min" class="form-control" min="0" required />
                                                    </div>
                                                    <div class="col-12 col-md-3 mb-4">
                                                        <label class="form-label" for="edit_delay_max">Délai max (h)</label>
                                                        <input type="number" id="edit_delay_max" name="delai_max" class="form-control" min="0" required />
                                                    </div>
                                                    <div class="col-12 col-md-3 mb-4">
                                                        <label class="form-label" for="edit_code_envoi">Code ENVOI</label>
                                                        <input type="text" id="edit_code_envoi" name="code_envoie" class="form-control" />
                                                    </div>
                                                    <div class="col-12 col-md-3 mb-4">
                                                        <label class="form-label" for="edit_code_retour">Code RETOUR</label>
                                                        <input type="text" id="edit_code_retour" name="code_retour" class="form-control" />
                                                    </div>

                                                    <div class="col-12 mb-4">
                                                        <label class="form-label" for="edit_statu">Statut</label>
                                                        <select id="edit_statu" name="statu" class="form-select">
                                                            <option value="Active">Active</option>
                                                            <option value="Inactive">Inactive</option>
                                                            <option value="Archive">Archivée</option>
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
                                            <h5 class="modal-title">Archiver la ville</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            Confirmez-vous le retrait du service de la ville <strong id="delete_ville_name_display"></strong> ?
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Annuler</button>
                                            <form action="operations/Delete/Ville" method="POST">
                                                <?= valimexFormTokenField('admin-ville-catalog') ?>
                                                <input type="hidden" name="ville_id" id="delete_ville_id" value="">
                                                <button type="submit" class="btn btn-danger">Archiver</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="modal fade" id="globalBlockModal" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-sm">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="block_modal_title">Bloquer la ville</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            Es-tu sûr de vouloir <span id="block_action_text">bloquer</span> la ville <strong id="block_ville_name_display"></strong> ?
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Annuler</button>
                                            <form action="operations/Status/Ville" method="POST">
                                                <?= valimexFormTokenField('admin-ville-catalog') ?>
                                                <input type="hidden" name="ville_id" id="block_ville_id" value="">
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
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/flatpickr/flatpickr.js"></script>

    <script>
        $(document).ready(function() {
            // 1. Initialisation dyal Select2 w nrbtoha b l'Modal
            $('.select2').select2({
                dropdownParent: $('#editVilleModal') // Darouri bach l'menu yban fo9 l'modal
            });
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

            // --- JS dyal les Modals VILLES ---

            // 2. Remplir Modal Modifier
            const tariffFields = $('#edit_delivery_same, #edit_delivery_other, #edit_return_same, #edit_return_other, #edit_delay_min, #edit_delay_max');
            $('#edit_tariff_state').on('change', function () {
                const configured = this.value === 'configured';
                tariffFields.prop('disabled', !configured).prop('required', configured);
            });
            $(document).on('click', '.edit-ville-btn', function() {
                $('#edit_ville_id').val($(this).data('id'));
                $('#edit_name').val($(this).data('name'));

                // --- Hka kanbedlo l'valeur dyal Select2 automaticly ---
                $('#edit_zones_id').val($(this).data('zones_id')).trigger('change');
                // -------------------------------------------------------

                $('#edit_reference').val($(this).data('reference'));
                $('#edit_delivery_same').val($(this).data('frais_livraison_m'));
                $('#edit_delivery_other').val($(this).data('frais_livraison_a'));
                $('#edit_return_same').val($(this).data('frais_retour_m'));
                $('#edit_return_other').val($(this).data('frais_retour_a'));
                $('#edit_delay_min').val($(this).data('delai_min'));
                $('#edit_delay_max').val($(this).data('delai_max'));
                const tariffState = $(this).data('tariff_state');
                if (tariffState === 'missing') tariffFields.val('');
                $('#edit_tariff_state').val(tariffState).trigger('change');
                $('#edit_code_envoi').val($(this).data('code_envoie'));
                $('#edit_code_retour').val($(this).data('code_retour'));
                $('#edit_statu').val($(this).data('statu'));
            });

            // 2. Remplir Modal Supprimer
            $(document).on('click', '.delete-ville-btn', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');

                $('#delete_ville_id').val(id);
                $('#delete_ville_name_display').text(name);
            });

            // 3. Remplir Modal Bloquer/Débloquer
            $(document).on('click', '.block-ville-btn', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');
                const statu = $(this).data('statu');

                const isActif = (statu === 'Active');

                const actionText = isActif ? 'bloquer' : 'débloquer';
                const actionTitle = isActif ? 'Bloquer la ville' : 'Débloquer la ville';
                const newStatus = isActif ? 'Inactive' : 'Active';
                const btnClass = isActif ? 'btn-warning' : 'btn-success';

                $('#block_ville_id').val(id);
                $('#block_new_status').val(newStatus);
                $('#block_ville_name_display').text(name);
                $('#block_action_text').text(actionText);
                $('#block_modal_title').text(actionTitle);

                $('#block_submit_btn').removeClass('btn-warning btn-success').addClass(btnClass);
            });
        });
    </script>
</body>

</html>
