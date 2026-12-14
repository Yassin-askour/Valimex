<?php
include "Config/config.php";
require 'operations/verify.php';

// Bima anana drna table mfar9a, ghatweli tjib mn table livreurs
$query = "SELECT 
    livreurs.*, 
    zones.name AS zone_name,
    hubs.nom AS hub_name
FROM livreurs 
LEFT JOIN zones ON livreurs.zone_id = zones.id
LEFT JOIN hubs ON livreurs.hub_id = hubs.id
ORDER BY livreurs.id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute();
$Livreurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sql = "SELECT * FROM zones ORDER BY name";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$Zones = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Array dyal les couleurs dyal statuts bach tban zwina f l'interface
$classList = [
    'Active' => 'success',
    'Inactive' => 'warning',
    'Suspendu' => 'danger'
];
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Tous les Livreurs</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.css" />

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
                        <div class="nav-align-top">
                            <ul class="nav nav-pills flex-column flex-md-row mb-6 gap-2 gap-lg-0">
                                <li class="nav-item">
                                </li>
                            </ul>
                        </div>
                        <div class="card">
                            <div class="card-header d-flex justify-content-between">
                                <div>
                                    <h5 class="card-title mb-0">Liste des Livreurs</h5>
                                </div>
                                <div class="btn btn-primary">
                                    <a class="nav-link active waves-effect waves-light" href="Ajouter_Livreur"><i class="ti-sm ti ti-plus me-1_5"></i>Ajouter un livreur</a>

                                </div>
                            </div>
                            <div class="card-body py-3 border-bottom">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Filtrer par Zone</label>
                                        <select id="FilterZone" class="selectpicker w-100" data-style="btn-default" data-live-search="true">
                                            <option value="">Toutes les Zones</option>
                                            <?php foreach ($Zones as $Zone): ?>
                                                <option value="<?= $Zone["name"] ?>"><?= $Zone["name"] ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Filtrer par Statut</label>
                                        <select id="FilterStatut" class="selectpicker w-100" data-style="btn-default">
                                            <option value="">Tous les Statuts</option>
                                            <option value="Active">Active</option>
                                            <option value="Inactive">Inactive</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive text-nowrap">
                                    <table id="ListArticles" class="table table-striped" style="width:100%">
                                        <thead>
                                            <tr>
                                                <th>Livreur</th>
                                                <th>Contact</th>
                                                <th>Zone</th>
                                                <th>Hub</th>
                                                <th>Statut</th>
                                                <th>Date Création</th>
                                                <th class="text-center">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($Livreurs as $Livreur) : ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex justify-content-start align-items-center">
                                                            <div class="avatar avatar-sm me-3">
                                                                <?php if (!empty($Livreur["photo_profil"])): ?>
                                                                    <img src="<?= Cdn_URL_ ?>doc/avatars/<?= $Livreur["photo_profil"] ?>" alt="Avatar" class="rounded-circle">
                                                                <?php else: ?>
                                                                    <span class="avatar-initial rounded-circle bg-label-primary"><?= substr($Livreur["nom_complet"], 0, 2) ?></span>
                                                                <?php endif; ?>
                                                            </div>
                                                            <div class="d-flex flex-column">
                                                                <span class="fw-medium text-heading"><?= $Livreur["nom_complet"] ?></span>
                                                                <small class="text-muted">CIN: <?= $Livreur["cin"] ?></small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex flex-column">
                                                            <span class="text-heading"><?= $Livreur["telephone"] ?></span>
                                                            <small class="text-muted"><?= $Livreur["email"] ?></small>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span class="fw-medium"><?= $Livreur["zone_name"] ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="fw-medium"><?= $Livreur["hub_name"] ?></span>
                                                    </td>
                                                    <td>
                                                        <?php $statuClass = isset($classList[$Livreur["statut"]]) ? $classList[$Livreur["statut"]] : 'secondary'; ?>
                                                        <span class="badge bg-label-<?= $statuClass ?>"><?= $Livreur["statut"] ?></span>
                                                    </td>
                                                    <td><?= date("d/m/Y", strtotime($Livreur["created_at"])) ?></td>
                                                    <td class="text-center">
                                                        <div class="d-flex align-items-center justify-content-center">
                                                            <a href="Modifier_Livreur.php?id=<?= $Livreur['id'] ?>" class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill" data-bs-toggle="tooltip" title="Modifier">
                                                                <i class="ti ti-edit ti-md"></i>
                                                            </a>

                                                            <div class="dropdown">
                                                                <button class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="ti ti-dots-vertical ti-md"></i></button>
                                                                <div class="dropdown-menu dropdown-menu-end">
                                                                    <?php if ($Livreur["statut"] == 'Active'): ?>
                                                                        <a class="dropdown-item text-warning" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#change__statu" onclick="updateModal('<?= $Livreur['id'] ?>', 'Inactive')">
                                                                            <i class="ti ti-ban me-1"></i> Désactiver
                                                                        </a>
                                                                    <?php else: ?>
                                                                        <a class="dropdown-item text-success" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#change__statu" onclick="updateModal('<?= $Livreur['id'] ?>', 'Active')">
                                                                            <i class="ti ti-check me-1"></i> Activer
                                                                        </a>
                                                                    <?php endif; ?>
                                                                    <div class="dropdown-divider"></div>
                                                                    <a class="dropdown-item" href="Detail_Livreur?id=<?= $Livreur['id'] ?>">
                                                                        <i class="ti ti-info-circle"></i> Detail
                                                                    </a>
                                                                </div>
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

                        <div class="modal fade" id="change__statu" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="modalCenterTitle">Action Livreur</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <form id="statusForm" action="operations/Edit/Livreur_Statut" method="POST">
                                        <?= valimexFormTokenField('admin-courier-status') ?>
                                        <div class="modal-body">
                                            <input type="hidden" name="Livreur_id" id="Livreur_id" />
                                            <input type="hidden" name="Livreur_Action" id="Livreur_Action" />
                                            <p id="modalText" class="fs-5 text-center mb-0">Êtes-vous sûr de vouloir effectuer cette action ?</p>
                                        </div>
                                        <div class="modal-footer d-flex justify-content-center">
                                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Annuler</button>
                                            <button type="submit" id="modalSubmitBtn" class="btn btn-primary">Confirmer</button>
                                        </div>
                                    </form>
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

    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>

    <script>
        function updateModal(id, action) {
            // N3mro les inputs cachés
            document.getElementById('Livreur_id').value = id;
            document.getElementById('Livreur_Action').value = action;

            let modalTitle = document.getElementById('modalCenterTitle');
            let modalText = document.getElementById('modalText');
            let submitBtn = document.getElementById('modalSubmitBtn');

            // Nbedlo l'affichage 3la 7sab l'action
            if (action === 'Active') {
                modalTitle.innerHTML = "Activer le Livreur";
                modalText.innerHTML = "Voulez-vous vraiment activer ce compte livreur ?";
                submitBtn.className = "btn btn-success";
                submitBtn.innerHTML = "Oui, Activer";
            } else if (action === 'Inactive') {
                modalTitle.innerHTML = "Désactiver le Livreur";
                modalText.innerHTML = "Voulez-vous vraiment désactiver ce compte livreur ? Il n'aura plus accès à l'application.";
                submitBtn.className = "btn btn-warning";
                submitBtn.innerHTML = "Oui, Désactiver";
            } else if (action === 'Supprimer') {
                modalTitle.innerHTML = "Supprimer le Livreur";
                modalText.innerHTML = "<span class='text-danger fw-bold'>Attention!</span> Voulez-vous vraiment supprimer définitivement ce livreur ?";
                submitBtn.className = "btn btn-danger";
                submitBtn.innerHTML = "Oui, Supprimer";
            }
        }

        $(document).ready(function() {
            var dt_ajax_table = $("#ListArticles");

            if (dt_ajax_table.length) {
                // Initialisation dyal DataTable w kan7etouh f variable 'table'
                var table = dt_ajax_table.DataTable({
                    order: [], // Makandiro ta tri bzf par défaut (khliha b'Id DESC kima f PHP)
                    dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end mt-n6 mt-md-0"f>><"table-responsive"t><"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
                    language: {
                        paginate: {
                            next: '<i class="ti ti-chevron-right ti-sm"></i>',
                            previous: '<i class="ti ti-chevron-left ti-sm"></i>',
                        },
                        search: "Rechercher:",
                        lengthMenu: "Afficher _MENU_ entrées",
                        info: "Affichage de _START_ à _END_ sur _TOTAL_ entrées",
                        infoEmpty: "Affichage de 0 à 0 sur 0 entrées",
                        zeroRecords: "Aucun livreur trouvé"
                    },
                });

                // ==========================================
                // L'CODE LJDID DYAL LES FILTRES KAYBADA HNA
                // ==========================================

                // 1. Filtre par Zone (La colonne 'Zone' hia r9m 2 f HTML index: Livreur(0), Contact(1), Zone(2))
                $('#FilterZone').on('change', function() {
                    var val = $.fn.dataTable.util.escapeRegex($(this).val());
                    // Column(2) hia Zone. 'search' kat9leb. regex: true, smart: false
                    table.column(2).search(val ? '^' + val + '$' : '', true, false).draw();
                });

                // 2. Filtre par Statut (La colonne 'Statut' hia r9m 3)
                $('#FilterStatut').on('change', function() {
                    var val = $.fn.dataTable.util.escapeRegex($(this).val());

                    // Hna zedna '\\b' f lwel w f lkher bach y9leb 3la l'klma b dbt
                    // Haka 'Active' maghadich tmatchi m3a 'Inactive'
                    table.column(4).search(val ? '\\b' + val + '\\b' : '', true, false).draw();
                });
            }
        });
    </script>
</body>

</html>