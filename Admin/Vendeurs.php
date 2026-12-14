<?php
include "Config/config.php";
require 'operations/verify.php';

// Njibou les villes w les zones mn la base de données bash n3emro bihom les filtres
// Kanjme3hom b PDO kifma tlbti
$villes = $pdo->query("SELECT * FROM villes ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$zones = $pdo->query("SELECT * FROM zones ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VALIMEX | Les Vendeurs</title>

    <meta name="description" content="" />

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
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.css" />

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

                        <h4 class="py-3 mb-4"><span class="text-muted fw-light"></span>Vendeurs</h4>
                        <?php if (!empty($message)): ?>
                            <div class="alert <?= parcelText($_classList ?? 'alert-info') ?>" role="status"><?= $message ?></div>
                        <?php endif; ?>

                        <div class="card mb-4">
                            <div class="card-header border-bottom">
                                <h5 class="card-title mb-0">Filtres de recherche</h5>
                            </div>
                            <div class="card-body py-3">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label">Ville</label>
                                        <select id="filter_ville" class="form-select select2">
                                            <option value="">Toutes les villes</option>
                                            <?php foreach ($villes as $v): ?>
                                                <option value="<?= $v['name'] ?>"><?= $v['name'] ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Zone</label>
                                        <select id="filter_zone" class="form-select select2">
                                            <option value="">Toutes les zones</option>
                                            <?php foreach ($zones as $z): ?>
                                                <option value="<?= $z['name'] ?>"><?= $z['name'] ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Statut du compte</label>
                                        <select id="filter_statut" class="form-select select2">
                                            <option value="">Tous les statuts</option>
                                            <option value="actif">Actif</option>
                                            <option value="non_verifie">Non Vérifié</option>
                                            <option value="suspendu">Suspendu</option>
                                            <option value="bloque">Bloqué</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 d-flex align-items-end">
                                        <div class="d-flex w-100 gap-2">
                                            <button class="btn btn-primary flex-grow-1" id="btn_search">
                                                <i class="ti ti-search me-1"></i> Chercher
                                            </button>
                                            <button class="btn btn-outline-secondary px-3" id="btn_reset" title="Réinitialiser les filtres">
                                                <i class="ti ti-refresh"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-datatable table-responsive">
                                <table class="table border-top table-hover" id="vendeursTable">
                                    <thead>
                                        <tr>
                                            <th>Profil & Vendeur</th>
                                            <th>Contact</th>
                                            <th>Ville / Zone</th>
                                            <th>Colis</th>
                                            <th>Statut</th>
                                            <th>Actions</th>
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
    </div>

    <div class="modal fade" id="modalViewVendeur" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Détails du Vendeur <span id="view_code" class="text-primary"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4 text-center mb-3">
                            <img id="view_image" src="" alt="Profil" class="img-fluid rounded-circle mb-2" style="width: 120px; height: 120px; object-fit: cover;">
                            <h5 id="view_nom"></h5>
                            <span id="view_store" class="badge bg-label-info"></span>
                        </div>
                        <div class="col-md-8">
                            <table class="table table-borderless">
                                <tr>
                                    <th>Email :</th>
                                    <td id="view_email"></td>
                                </tr>
                                <tr>
                                    <th>Téléphone :</th>
                                    <td id="view_tel"></td>
                                </tr>
                                <tr>
                                    <th>Ville / Zone :</th>
                                    <td id="view_localisation"></td>
                                </tr>
                                <tr>
                                    <th>Banque / RIB :</th>
                                    <td id="view_banque"></td>
                                </tr>
                                <tr>
                                    <th>Fonds Versés :</th>
                                    <td id="view_fonds" class="text-success fw-bold"></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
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
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>

    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/flatpickr/flatpickr.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/admin-vendor-actions.js?v=2"></script>


    <script>
        $(document).ready(function() {
            // 1. Initialisation dyal DataTable b Server-Side
            $('.select2').select2({
                placeholder: "Sélectionnez une option",
                allowClear: true,
                width: '100%' // Bash tched l'3erd kaml dyal la colonne
            });
            var dt_table = $("#vendeursTable").DataTable({
                processing: true,
                serverSide: true, // Hada howa sir bach mat9alch
                ajax: {
                    url: "operations/Get/vendeurs.php",
                    type: "POST",
                    data: function(d) {
                        // Sift les filtres m3a requete
                        d.action = 'load_list'; // Bash PHP y3ref achno ydir
                        d.ville = $('#filter_ville').val();
                        d.zone = $('#filter_zone').val();
                        d.statut = $('#filter_statut').val();
                    }
                },
                columns: [{
                        data: "profil"
                    }, // Colonne 0: Profil & Vendeur
                    {
                        data: "contact"
                    }, // Colonne 1: Contact
                    {
                        data: "localisation"
                    }, // Colonne 2: Ville / Zone
                    {
                        data: "colis"
                    }, // Colonne 3: Colis
                    {
                        data: "statut"
                    }, // Colonne 4: Statut
                    {
                        data: "actions",
                        orderable: false,
                        searchable: false
                    } // Colonne 5: Actions
                ],
                order: [
                    [0, "desc"]
                ], // Tri par défaut (par exemple id DESC)
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/fr-FR.json' // Ttrjem DataTables l Français
                }
            });

            // 2. Mli tbedel chi filtre, dir reload l DataTable
            $('#btn_search').click(function() {
                dt_table.ajax.reload();
            });

            // Action: Réinitialiser les filtres
            $('#btn_reset').click(function() {
                // 1. Nkhwiw les selects dyal Select2
                $('#filter_ville').val('').trigger('change');
                $('#filter_zone').val('').trigger('change');
                $('#filter_statut').val('').trigger('change');

                // 2. (Optionnel) Ila bghiti tkhwi 7ta dak Search l3adi (Recherche Globale) dyal DataTable
                dt_table.search('');

                // 3. Reload la table bash tjib ga3 les données mn jdid
                dt_table.ajax.reload();
            });
            // 3. Action: Supprimer
            // Action: Supprimer b SweetAlert
            $(document).on('click', '.btn-delete', function() {
                var id = $(this).data('id');

                Swal.fire({
                    title: 'Êtes-vous sûr ?',
                    text: "Le compte ne pourra plus se connecter. Ses colis et son historique seront conservés.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ea5455', // Loun 7mer dyal template
                    cancelButtonColor: '#8592a3', // Loun gris
                    confirmButtonText: 'Oui, désactiver !',
                    cancelButtonText: 'Annuler',
                    customClass: {
                        confirmButton: 'btn btn-danger me-3',
                        cancelButton: 'btn btn-label-secondary'
                    },
                    buttonsStyling: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post('operations/Get/vendeurs.php', {
                            action: 'delete',
                            auth_csrf: <?= json_encode(valimexFormToken('admin-seller-account')) ?>,
                            id: id
                        }, function(res) {
                            dt_table.ajax.reload(null, false);
                            Swal.fire({
                                icon: 'success',
                                title: 'Supprimé !',
                                text: 'Le vendeur a été désactivé avec succès.',
                                customClass: {
                                    confirmButton: 'btn btn-success'
                                }
                            });
                        });
                    }
                });
            });

            // Action: Changer Statut (Bloquer/Activer) b SweetAlert
            $(document).on('click', '.btn-status', function() {
                var id = $(this).data('id');
                var newStatus = $(this).data('status');

                var actionText = newStatus === 'actif' ? 'activer' : 'bloquer';
                var confirmColor = newStatus === 'actif' ? '#28c76f' : '#ff9f43';
                var btnClass = newStatus === 'actif' ? 'btn btn-success me-3' : 'btn btn-warning me-3';

                Swal.fire({
                    title: 'Confirmation',
                    text: "Voulez-vous vraiment " + actionText + " ce vendeur ?",
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: confirmColor,
                    cancelButtonColor: '#8592a3',
                    confirmButtonText: 'Oui, ' + actionText + ' !',
                    cancelButtonText: 'Annuler',
                    customClass: {
                        confirmButton: btnClass,
                        cancelButton: 'btn btn-label-secondary'
                    },
                    buttonsStyling: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post('operations/Get/vendeurs.php', {
                            action: 'change_status',
                            auth_csrf: <?= json_encode(valimexFormToken('admin-seller-account')) ?>,
                            id: id,
                            statut: newStatus
                        }, function(res) {
                            dt_table.ajax.reload(null, false);
                            Swal.fire({
                                icon: 'success',
                                title: 'Statut mis à jour !',
                                text: 'Le statut du vendeur a été modifié.',
                                customClass: {
                                    confirmButton: 'btn btn-success'
                                }
                            });
                        });
                    }
                });
            });

            // 5. Action: Afficher Modal Details (B9a kima howa, khdam mzyan)
            $(document).on('click', '.btn-view', function() {
                var id = $(this).data('id');
                $.post('operations/Get/vendeurs.php', {
                    action: 'get_details',
                    id: id
                }, function(res) {
                    var data = JSON.parse(res);
                    $('#view_code').text(data.code_vendeur);
                    $('#view_nom').text(data.nom_complet);
                    $('#view_store').text(data.nom_store);
                    $('#view_email').text(data.email);
                    $('#view_tel').text(data.telephone);
                    $('#view_localisation').text(data.ville_ramassage + ' - ' + data.zone_ramassage);
                    $('#view_banque').text((data.banque || 'N/A') + ' / ' + (data.rib || 'N/A'));
                    $('#view_fonds').text(data.total_fonds_verses + ' DH');

                    var img = data.image_profil ? data.image_profil : 'default_avatar.png';
                    $('#view_image').attr('src', 'assets/img/avatars/' + img); // modifier le chemin d'image au besoin

                    $('#modalViewVendeur').modal('show');
                });
            });
        });
    </script>
</body>

</html>
