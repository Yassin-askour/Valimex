<?php
include "Config/config.php";
require 'operations/verify.php';

if (valimexManagedAccess('admin')) {
    $workspaceRole = 'admin';
    $workspaceTitle = 'Hubs';
    $managedSection = 'locations';
    $workspaceView = __DIR__ . '/../Config/Managed_Portal_View.php';
    require __DIR__ . '/../Config/Portal_Workspace.php';
    exit;
}

require_once __DIR__ . '/../Config/Locations.php';

$Zones = $pdo->query('SELECT id, name, statu FROM zones ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$villes = $pdo->query('SELECT id, name, zones_id, statu FROM villes WHERE zones_id IS NOT NULL ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$hubs = $pdo->query('SELECT h.*, COALESCE(z.name, h.zone) AS zone_label, COALESCE(v.name, h.ville) AS city_label
    FROM hubs h LEFT JOIN zones z ON z.id = h.zone_id LEFT JOIN villes v ON v.id = h.ville_id
    ORDER BY h.nom')->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VALIMEX | Hubs</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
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
                        <div class="app-ecommerce">
                            <div class="row">
                                <div class="col-12 col-lg-12">
                                    <div class="card mb-6">
                                        <div class="card-header d-flex justify-content-between">
                                            <div>
                                                <h5 class="card-title mb-0">Liste des hubs</h5>
                                            </div>
                                            <div class="dropdown">
                                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addHubModal">
                                                    <i class="ti ti-plus me-1"></i> Ajouter Hub
                                                </button>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <table id="Listhubs" class="table table-striped" style="width:100%">
                                                <thead>
                                                    <tr>
                                                        <th>NOM</th>
                                                        <th>ZONE</th>
                                                        <th>VILLE</th>
                                                        <th>TÉLÉPHONE</th>
                                                        <th>STATUT</th>
                                                        <th>ACTIONS</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($hubs as $hub): ?>
                                                        <tr>
                                                            <td><?= htmlspecialchars($hub['nom']) ?></td>
                                                            <td><?= htmlspecialchars($hub['zone_label']) ?></td>
                                                            <td><?= htmlspecialchars($hub['city_label']) ?></td>
                                                            <td><?= htmlspecialchars((string) $hub['telephone']) ?></td>
                                                            <td>
                                                                <span class="badge bg-label-<?= valimexHubIsActive($hub['statut']) ? 'success' : 'danger' ?>">
                                                                    <?= htmlspecialchars((string) $hub['statut']) ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <div class="dropdown">
                                                                    <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                                                        <i class="ti ti-dots-vertical"></i>
                                                                    </button>
                                                                    <div class="dropdown-menu">
                                                                        <a class="dropdown-item edit-hub-btn" href="javascript:void(0);"
                                                                            data-bs-toggle="modal" data-bs-target="#editHubModal"
                                                                            data-id="<?= $hub['id'] ?>"
                                                                            data-nom="<?= htmlspecialchars($hub['nom']) ?>"
                                                                            data-zone="<?= $hub['zone_id'] ?>"
                                                                            data-ville="<?= $hub['ville_id'] ?>"
                                                                            data-adresse="<?= htmlspecialchars((string) $hub['adresse']) ?>"
                                                                            data-telephone="<?= htmlspecialchars((string) $hub['telephone']) ?>"
                                                                            data-statut="<?= valimexHubIsActive($hub['statut']) ? 'Active' : 'Bloqué' ?>"
                                                                            data-stock="<?= htmlspecialchars((string) $hub['stock']) ?>"
                                                                            data-livreur="<?= htmlspecialchars((string) $hub['default_livreur']) ?>">
                                                                            <i class="ti ti-pencil me-1"></i> Modifier
                                                                        </a>

                                                                        <a class="dropdown-item block-hub-btn" href="javascript:void(0);"
                                                                            data-bs-toggle="modal" data-bs-target="#globalBlockModal"
                                                                            data-id="<?= $hub['id'] ?>">
                                                                            <i class="ti ti-ban me-1"></i> <?= valimexHubIsActive($hub['statut']) ? 'Bloquer' : 'Débloquer' ?>
                                                                        </a>

                                                                        <a class="dropdown-item text-danger delete-hub-btn" href="javascript:void(0);"
                                                                            data-bs-toggle="modal" data-bs-target="#globalDeleteModal"
                                                                            data-id="<?= $hub['id'] ?>">
                                                                            <i class="ti ti-archive me-1"></i> Désactiver et conserver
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
                    </div>
                    <?php include 'includes/Footer.php'; ?>
                    <div class="content-backdrop fade"></div>
                </div>
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
        <div class="drag-target"></div>
    </div>

    <div class="modal fade" id="addHubModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ajouter nouveau hub</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="operations/Edit/traitement_hub" method="POST">
                    <?= valimexFormTokenField('admin-hubs') ?>
                    <input type="hidden" name="action" value="add">
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-12">
                                <label class="form-label" for="add_nom">Nom</label>
                                <input type="text" id="add_nom" name="nom" maxlength="255" class="form-control" placeholder="Nom" required>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label class="form-label" for="add_zone">Zone</label>
                                <select id="add_zone" name="zone_id" class="selectpicker w-100" data-style="btn-default" data-live-search="true" required>
                                    <option value="" selected disabled hidden>Sélectionnez une Zone</option>
                                    <?php foreach ($Zones as $Zone): ?>
                                        <?php if ($Zone["statu"] !== "Active") continue; ?>
                                        <option value="<?= $Zone["id"] ?>" data-active="<?= $Zone["statu"] === "Active" ? "1" : "0" ?>"><?= htmlspecialchars($Zone["name"]) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label class="form-label" for="add_ville">Ville</label>
                                <select id="add_ville" name="ville_id" class="selectpicker w-100" data-style="btn-default" data-live-search="true" required>
                                    <option value="" selected disabled hidden>Sélectionnez d'abord une zone</option>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label class="form-label" for="add_adresse">Adresse</label>
                                <input type="text" id="add_adresse" name="adresse" maxlength="500" class="form-control" placeholder="Adresse">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label class="form-label" for="add_telephone">Téléphone</label>
                                <input type="text" id="add_telephone" name="telephone" maxlength="50" class="form-control" placeholder="Téléphone">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-center">
                        <button type="submit" class="btn btn-primary">Ajouter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editHubModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier hub</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="operations/Edit/traitement_hub" method="POST" id="editHubForm">
                    <?= valimexFormTokenField('admin-hubs') ?>
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" id="edit_id" name="id">
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-12">
                                <label class="form-label" for="edit_nom">Nom</label>
                                <input type="text" id="edit_nom" name="nom" maxlength="255" class="form-control" placeholder="Nom" required>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label class="form-label" for="edit_zone">Zone</label>
                                <select id="edit_zone" name="zone_id" class="selectpicker w-100" data-style="btn-default" data-live-search="true" required>
                                    <option value="" selected disabled hidden>Sélectionnez une Zone</option>
                                    <?php foreach ($Zones as $Zone): ?>
                                        <option value="<?= $Zone["id"] ?>" data-active="<?= $Zone["statu"] === "Active" ? "1" : "0" ?>"><?= htmlspecialchars($Zone["name"]) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label class="form-label" for="edit_ville">Ville</label>
                                <select id="edit_ville" name="ville_id" class="selectpicker w-100" data-style="btn-default" data-live-search="true" required>
                                    <option value="" selected disabled hidden>Sélectionnez d'abord une zone</option>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label class="form-label" for="edit_adresse">Adresse</label>
                                <input type="text" id="edit_adresse" name="adresse" maxlength="500" class="form-control">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label class="form-label" for="edit_telephone">Téléphone</label>
                                <input type="text" id="edit_telephone" name="telephone" maxlength="50" class="form-control">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label class="form-label" for="edit_statut">Statut</label>
                                <select id="edit_statut" name="statu" class="form-select">
                                    <option value="Active">Activer</option>
                                    <option value="Bloqué">Bloquer</option>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label class="form-label" for="edit_stock">Stock</label>
                                <input type="text" id="edit_stock" name="stock" class="form-control">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label class="form-label" for="edit_livreur">Default Livreur</label>
                                <input type="text" id="edit_livreur" name="default_livreur" class="form-control" placeholder="Livreur ID">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-center">
                        <button type="submit" class="btn btn-primary">Modifier</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="globalBlockModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
            <div class="modal-content">
                <form action="operations/Edit/traitement_hub" method="POST">
                    <?= valimexFormTokenField('admin-hubs') ?>
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" id="block_id" name="id">
                    <div class="modal-body text-center p-4">
                        <i class="ti ti-alert-circle text-warning mb-3" style="font-size: 48px;"></i>
                        <h5 class="mb-2">Confirmation</h5>
                        <p class="mb-0">Voulez-vous vraiment changer le statut de ce hub ?</p>
                    </div>
                    <div class="modal-footer justify-content-center">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-warning">Oui, Confirmer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="globalDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
            <div class="modal-content">
                <form action="operations/Edit/traitement_hub" method="POST">
                    <?= valimexFormTokenField('admin-hubs') ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" id="delete_id" name="id">
                    <div class="modal-body text-center p-4">
                        <i class="ti ti-archive text-danger mb-3" style="font-size: 48px;"></i>
                        <h5 class="mb-2">Désactivation</h5>
                        <p class="mb-0">Ce hub sera retiré des nouvelles affectations. Les colis et documents existants resteront accessibles.</p>
                    </div>
                    <div class="modal-footer justify-content-center">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-danger">Désactiver</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>

<script>
    const allVilles = <?= json_encode($villes, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    function filtreVillesParZone(zoneSelectId, villeSelectId, selectedVilleId = '') {
        const zone = document.getElementById(zoneSelectId);
        const city = document.getElementById(villeSelectId);
        const zoneId = Number(zone.value);
        const options = allVilles.filter(v => Number(v.zones_id) === zoneId
            && ((v.statu === 'Active' && zone.selectedOptions[0]?.dataset.active === '1')
                || Number(v.id) === Number(selectedVilleId)));
        const placeholder = new Option(
            !zoneId ? 'Sélectionnez d’abord une zone' : options.length ? 'Sélectionnez une ville' : 'Aucune ville active',
            '', true, true
        );
        placeholder.disabled = true;
        city.replaceChildren(placeholder, ...options.map(v => new Option(v.name, v.id)));
        city.value = options.some(v => Number(v.id) === Number(selectedVilleId)) ? selectedVilleId : '';
        $(city).selectpicker('refresh');
    }

    $(document).ready(function() {
        $('.selectpicker').selectpicker();

        $('#Listhubs').DataTable({
            "language": {
                "lengthMenu": "Afficher _MENU_ entrées",
                "zeroRecords": "Aucun résultat trouvé",
                "info": "Page _PAGE_ sur _PAGES_",
                "search": "Rechercher :"
            }
        });

        $('#add_zone').on('change', function() {
            filtreVillesParZone('add_zone', 'add_ville');
        });

        $('#edit_zone').on('change', function() {
            filtreVillesParZone('edit_zone', 'edit_ville');
        });

        $(document).on('click', '.edit-hub-btn', function() {
            let btn = $(this);

            $('#edit_id').val(btn.data('id'));
            $('#edit_nom').val(btn.data('nom'));
            $('#edit_adresse').val(btn.data('adresse'));
            $('#edit_telephone').val(btn.data('telephone'));
            $('#edit_statut').val(btn.data('statut'));
            $('#edit_stock').val(btn.data('stock'));
            $('#edit_livreur').val(btn.data('livreur'));

            $('#edit_zone').val(String(btn.data('zone'))).selectpicker('refresh');
            filtreVillesParZone('edit_zone', 'edit_ville', btn.data('ville'));
        });

        $('#editHubModal, #addHubModal').on('hidden.bs.modal', function() {
            const form = this.querySelector('form');
            form.reset();
            const zone = form.elements.zone_id;
            $(zone).selectpicker('refresh');
            filtreVillesParZone(zone.id, form.elements.ville_id.id);
        });

        $(document).on('click', '.block-hub-btn', function() {
            $('#block_id').val($(this).data('id'));
        });

        $(document).on('click', '.delete-hub-btn', function() {
            $('#delete_id').val($(this).data('id'));
        });

    });
</script>
</body>

</html>
