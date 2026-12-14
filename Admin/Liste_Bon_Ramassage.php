<?php
include "Config/config.php";
require 'operations/verify.php';
if (valimexManagedAccess('admin')) {
    $workspaceRole = 'admin';
    $workspaceTitle = 'Ramassages';
    $managedSection = 'pickups';
    $workspaceView = __DIR__ . '/../Config/Managed_Portal_View.php';
    require __DIR__ . '/../Config/Portal_Workspace.php';
    exit;
}

?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VALIMEX | Liste Bons de Ramassage</title>
    <meta name="description" content="" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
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

                        <h4 class="fw-bold py-3 mb-4">
                            <span class="text-muted fw-light"></span> Liste Bons de Ramassage
                        </h4>

                        <div class="card mb-4">
                            <div class="card-body">
                                <form id="filterForm" class="row g-3">
                                    <div class="col-md-2">
                                        <label class="form-label">Statut</label>
                                        <select id="filter_statut" class="form-select">
                                            <option value="">Tous les statuts</option>
                                            <option value="En Attente Ramassage">En Attente Ramassage</option>
                                            <option value="Ramassage En Cour">Ramassage En Cour</option>
                                            <option value="Ramassé">Ramassé</option>
                                            <option value="Annulé">Annulé</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Ville / Zone</label>
                                        <input type="text" id="filter_ville" class="form-control" placeholder="Ex: Casablanca">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Store (Vendeur)</label>
                                        <input type="text" id="filter_vendeur" class="form-control" placeholder="Nom du store">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Ramasseur</label>
                                        <input type="text" id="filter_ramasseur" class="form-control" placeholder="Nom du livreur">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Date</label>
                                        <input type="date" id="filter_date" class="form-control">
                                    </div>
                                    <div class="col-md-2 d-flex align-items-end">
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="ti ti-search me-1"></i> Filtrer
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div class="card shadow-sm">
                            <div class="card-datatable table-responsive pt-0">
                                <table class="table table-hover" id="table-ramassage">
                                    <thead>
                                        <tr>
                                            <th>Référence</th>
                                            <th>Store</th>
                                            <th>Ramasseur</th>
                                            <th>Ville</th>
                                            <th>Colis</th>
                                            <th>Date</th>
                                            <th>Statut</th>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="ramassage_tbody">
                                        <tr>
                                            <td colspan="8" class="text-center py-4">
                                                <div class="spinner-border text-primary" role="status"></div>
                                                <div class="mt-2">Chargement des données...</div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="modal fade" id="change__statu" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="modalCenterTitle">Changer le statut du ramassage</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <?php
                                    // Tableau structuré fih ghir les 5 statuts li 7tajiti hna, b l'class w l'loun s7i7 mn l'CSS
                                    $statuts = [
                                        ['label' => 'Ramassé', 'class' => 'Ramasse', 'color' => '#20c997'],
                                        ['label' => 'Ramassage Annulé', 'class' => 'Ramassage-Annule', 'color' => '#c0392b'],
                                        ['label' => 'Reporté', 'class' => 'Reporte', 'color' => '#fd7e14'],
                                        ['label' => 'En Attente Ramassage', 'class' => 'En-Attente-Ramassage', 'color' => '#31b0d5'],
                                        ['label' => 'Ramassage En Cour', 'class' => 'Ramassage-En-Cour', 'color' => '#8e44ad']
                                    ];
                                    ?>

                                    <form id="statusForm" action="operations/Edit/Ramassage_Statut" method="POST" enctype="multipart/form-data">
                                        <div class="modal-body">
                                            <input type="hidden" name="id" id="Coli_id" />
                                            <div class="row">

                                                <?php foreach ($statuts as $statut): ?>
                                                    <div class="col-12 col-md-6 mb-2 Form_Div">
                                                        <div class="form-check custom-option custom-option-basic">
                                                            <label class="form-check-label custom-option-content bg-label-<?= $statut['class'] ?>" for="status_<?= $statut['class'] ?>">
                                                                <input name="statut" class="form-check-input status-radio" type="radio" value="<?= $statut['label'] ?>" id="status_<?= $statut['class'] ?>" style="border: 2px solid <?= $statut['color'] ?>;" required />
                                                                <span class="custom-option-header">
                                                                    <span class="h6 mb-0 bg-label-<?= $statut['class'] ?> bg-transparent"><?= $statut['label'] ?></span>
                                                                </span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>

                                                <div class="mb-2 mt-3">
                                                    <label for="formFile" class="form-label">Importer Une Capture d'écran</label>
                                                    <input class="form-control" type="file" name="_file1" id="formFile">
                                                </div>

                                                <div class="col-12 mb-2">
                                                    <label for="Commentaire" class="form-label">Commentaire</label>
                                                    <textarea class="form-control" name="Commentaire" id="Commentaire" rows="3"></textarea>
                                                </div>

                                                <div class="col-12 mb-2" id="dateReporteContainer" style="display: none;">
                                                    <label for="Reporte_Date" class="form-label">Choisissez la date Reportée</label>
                                                    <input type="text" name="Reporte_Date" class="form-control flatpickr-input w-100" placeholder="DD/MM/YYYY" id="Reporte_Date">
                                                </div>

                                            </div>
                                        </div>

                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Fermer</button>
                                            <button type="submit" class="btn btn-primary">Enregistrer</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <!-- Modal: Changer le Ramasseur -->
                        <div class="modal fade" id="change_ramasseur" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Changer le Ramasseur</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <form id="ramasseurForm" action="operations/Edit/Change_Ramasseur" method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="id" id="Bon_id" />
                                            <div class="mb-3">
                                                <label class="form-label">Choisir le Ramasseur (Livreur)</label>
                                                <select name="livreur_id" id="livreurSelect" class="form-select" required>
                                                    <option value="">Chargement...</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Fermer</button>
                                            <button type="submit" class="btn btn-primary">Enregistrer</button>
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
        <div class="drag-target"></div>
    </div>

    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>

    <script>
        const dateReporteContainer = document.getElementById('dateReporteContainer');
        const commentaireField = document.getElementById('Commentaire');
        const formFileInput = document.getElementById('formFile');
        const reporteRadioId = 'Reporté';
        const annuleRadioId = 'Annulé';
        const ramasseRadioId = 'Ramassé';

        // 1. Fonction li kat7el l'Modal w kat3mer les données
        function openModal(id, currentStatu) {
            // N7to l'ID f l'input hidden
            document.getElementById('Coli_id').value = id;

            // Nkhwiw les radios w les inputs (Reset)
            document.querySelectorAll('.status-radio').forEach(r => r.checked = false);
            dateReporteContainer.style.display = 'none';
            document.getElementById('Reporte_Date').removeAttribute('required');
            commentaireField.removeAttribute('required');
            formFileInput.removeAttribute('required');

            // N-checkiw l'statu l7ali ila kan
            if (currentStatu) {
                let safeId = currentStatu.replace(/ /g, '_');
                let radioToSelect = document.getElementById(safeId);
                if (radioToSelect) {
                    radioToSelect.checked = true;
                    // Ndeclanchiw l'event "change" bach tbiyen/tkhbi les inputs 3la hssab radio
                    radioToSelect.dispatchEvent(new Event('change'));
                }
            }

            // Nbyen l'modal b tari9a s7i7a d Bootstrap 5 bach maytbuggach
            const modalElement = document.getElementById('change__statu');
            const myModal = bootstrap.Modal.getInstance(modalElement) || new bootstrap.Modal(modalElement);
            myModal.show();
        }

        // 2. Événements dyal les Radios
        document.querySelectorAll('.status-radio').forEach(radio => {
            radio.addEventListener('change', function() {
                let val = this.value;

                if (val === 'Reporté') {
                    dateReporteContainer.style.display = 'block';
                    document.getElementById('Reporte_Date').setAttribute('required', 'true');
                    commentaireField.removeAttribute('required');
                    formFileInput.setAttribute('required', 'true');
                } else if (val === 'Ramassé' || val === 'Annulé') {
                    dateReporteContainer.style.display = 'none';
                    document.getElementById('Reporte_Date').removeAttribute('required');
                    commentaireField.removeAttribute('required');
                    formFileInput.removeAttribute('required');
                } else {
                    dateReporteContainer.style.display = 'none';
                    document.getElementById('Reporte_Date').removeAttribute('required');
                    commentaireField.removeAttribute('required');
                    formFileInput.setAttribute('required', 'true');
                }
            });
        });

        // 3. Initialisation f chargement d la page
        $(document).ready(function() {

            // DataTable Initialization
            var dt_table = $("#table-ramassage").DataTable({
                processing: true,
                serverSide: true,
                search: { search: new URLSearchParams(window.location.search).get('reference') || '' },
                ajax: {
                    url: "operations/Get/get_bons_ramassage.php",
                    type: "POST",
                    data: function(d) {
                        d.statut = $('#filter_statut').val();
                        d.ville = $('#filter_ville').val();
                        d.vendeur = $('#filter_vendeur').val();
                        d.ramasseur = $('#filter_ramasseur').val();
                        d.date = $('#filter_date').val();
                    }
                },
                columns: [{
                        data: "reference"
                    },
                    {
                        data: "vendeur"
                    },
                    {
                        data: "ramasseur"
                    },
                    {
                        data: "ville"
                    },
                    {
                        data: "colis"
                    },
                    {
                        data: "date"
                    },
                    {
                        data: "statut"
                    },
                    {
                        data: "actions",
                        orderable: false,
                        searchable: false
                    }
                ],
                order: [
                    [5, 'desc']
                ],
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

            // Filtres
            $('#filter_statut, #filter_date').on('change', function() {
                dt_table.ajax.reload();
            });

            $('#filter_ville, #filter_vendeur, #filter_ramasseur').on('keyup', function() {
                dt_table.ajax.reload();
            });

            $('#filterForm').on('submit', function(e) {
                e.preventDefault();
                dt_table.ajax.reload();
            });

            // --------------------------------------------------------
            // HADCHI LI KAN 3LA BERRA, RJE3 DAKHEL DOCUMENT.READY
            // --------------------------------------------------------
            $('#statusForm').on('submit', function(e) {
                e.preventDefault();

                var formData = new FormData(this);
                let btnSubmit = $(this).find('button[type="submit"]');
                let oldText = btnSubmit.text();
                btnSubmit.text('Enregistrement...').prop('disabled', true);

                $.ajax({
                    url: $(this).attr('action') + '.php',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        $('#change__statu').modal('hide');
                        $('#table-ramassage').DataTable().ajax.reload(null, false);
                    },
                    error: function() {
                        alert("Erreur lors de la modification du statut.");
                    },
                    complete: function() {
                        btnSubmit.text(oldText).prop('disabled', false);
                    }
                });
            });

        }); // Fin dyal document.ready

        // 4. Fonctions d'Action (khalihom 3la berra bach t3ayet lihom mn l'HTML)
        function deleteRamassage(id) {
            if (confirm("Voulez-vous vraiment supprimer ce bon ?")) {
                console.log("Suppression du bon: " + id);
                // Zid l'AJAX dyal delete hna mn b3d
            }
        }

        // --- Changer le Ramasseur ---
        function changeRamasseur(id) {
            document.getElementById('Bon_id').value = id;

            // N-jebbo les livreurs
            $.ajax({
                url: 'operations/Get/get_livreurs.php',
                type: 'GET',
                dataType: 'json',
                success: function(data) {
                    let options = '<option value="">Choisir un livreur</option>';
                    data.forEach(function(l) {
                        options += `<option value="${l.id}">${l.nom_complet}</option>`;
                    });
                    $('#livreurSelect').html(options);
                }
            });

            const modalEl = document.getElementById('change_ramasseur');
            const myModal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            myModal.show();
        }

        $('#ramasseurForm').on('submit', function(e) {
            e.preventDefault();

            let btnSubmit = $(this).find('button[type="submit"]');
            let oldText = btnSubmit.text();
            btnSubmit.text('Enregistrement...').prop('disabled', true);

            $.ajax({
                url: $(this).attr('action') + '.php',
                type: 'POST',
                data: $(this).serialize(),
                success: function() {
                    $('#change_ramasseur').modal('hide');
                    $('#table-ramassage').DataTable().ajax.reload(null, false);
                },
                error: function() {
                    alert("Erreur lors du changement du ramasseur.");
                },
                complete: function() {
                    btnSubmit.text(oldText).prop('disabled', false);
                }
            });
        });
    </script>
</body>

</html>
