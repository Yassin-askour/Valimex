<?php
require "Config/config.php";
require 'operations/verify.php';

if (valimexManagedAccess('courier')) {
    $workspaceRole = 'courier';
    $workspaceTitle = 'Ramassages affectés';
    $managedSection = 'pickups';
    $workspaceView = __DIR__ . '/../Config/Managed_Portal_View.php';
    require __DIR__ . '/../Config/Portal_Workspace.php';
    exit;
}

$sql = "SELECT * FROM ramassage WHERE livreur_id = :livreur_id ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':livreur_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$Ramassages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ramassages de colis — VALIMEX</title>
    <meta name="description" content="" />
    <?php require_once __DIR__ . '/../Config/Favicon_Head.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&ampdisplay=swap" rel="stylesheet" />
    <!-- Icons -->
    <!-- Fonts -->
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
    <!-- Helpers -->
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
                        <div class="app-ecommerce">
                            <div class="row">
                                <div class="col-12 col-lg-12">
                                    <div class="card mb-6">
                                        <div class="card-header">
                                            <h5 class="card-tile mb-0">Liste des Colis</h5>
                                        </div>
                                        <div class="card-body">
                                            <table id="ListArticles" class="table table-striped" style="width:100%">
                                                <thead>
                                                    <tr>
                                                        <th>ramassage Code</th>
                                                        <th>quantite</th>
                                                        <th>ville</th>
                                                        <th>adresse</th>
                                                        <th>statu</th>
                                                        <th>commentaire</th>
                                                        <th>Téléphone</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($Ramassages as $Ramassage): ?>
                                                        <tr>
                                                            <td><?= $Ramassage['ramassage_id']; ?></td>
                                                            <td><?= $Ramassage['quantite']; ?></td>
                                                            <td><?= $Ramassage['vendeur_ville']; ?></td>
                                                            <td><?= $Ramassage['vendeur_adresse']; ?></td>
                                                            <td>
                                                                <span
                                                                    class="badge bg-label-<?= $classList[$Ramassage["statu"]] ?> btn change-statu"
                                                                    data-statu="<?= $Ramassage['statu']; ?>"
                                                                    <?php if ($Ramassage['statu'] !== "Ramassé") : ?>
                                                                    data-bs-target="#change__statu"
                                                                    data-bs-toggle="modal"
                                                                    <?php endif; ?>
                                                                    data-id="<?= $Ramassage['id']; ?>"><?= $Ramassage["statu"] ?>
                                                                </span>
                                                            </td>
                                                            <td><?= $Ramassage['commentaire']; ?></td>
                                                            <td>
                                                                <span
                                                                    class="badge bg-label-primary btn dropdown-toggle hide-arrow"
                                                                    id="dropdownMenuButtonIcon"
                                                                    data-bs-toggle="dropdown"
                                                                    aria-haspopup="true"
                                                                    aria-expanded="false">
                                                                    <i class="ti ti-phone pe-2"></i><?= $Ramassage["vendeur_phone"] ?>
                                                                </span>
                                                                <ul class="dropdown-menu" aria-labelledby="dropdownMenuButtonIcon">
                                                                    <li>
                                                                        <a class="dropdown-item d-flex align-items-center" href="tel:<?= $Ramassage["vendeur_phone"] ?>">
                                                                            <i class="ti ti-phone scaleX-n1-rtl"></i> Appeler Par Téléphone
                                                                        </a>
                                                                    </li>
                                                                    <li>
                                                                        <a class="dropdown-item d-flex align-items-center" href="https://wa.me/<?= $Ramassage["vendeur_phone"] ?>">
                                                                            <i class="ti ti-brand-whatsapp scaleX-n1-rtl"></i> Appel Par WhatsApp
                                                                        </a>
                                                                    </li>
                                                                </ul>
                                                            </td>
                                                            <td>
                                                                <div class="row">
                                                                    <a
                                                                        href="javascript:void(0);"
                                                                        class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#editUser2"
                                                                        title="Activité d'expédition"
                                                                        data-bs-original-title="Activité d'expédition"
                                                                        data-id="<?= $Ramassage['ramassage_id']; ?>">
                                                                        <i class="ti ti-eye ti-md"></i>
                                                                    </a>
                                                                    <a class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill" href="Detail_Ramassage?id=<?= $Ramassage['id'] ?>" data-bs-toggle="tooltip" title="Détails">
                                                                        <i class="ti ti-info-circle ti-md"></i>
                                                                    </a>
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
                            <!-- change statu -->
                            <div class="modal fade" id="change__statu" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="modalCenterTitle">Changer le Statut du Colis</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <form id="statusForm" action="operations/Modifier/Ramassage_Statut" method="POST" enctype="multipart/form-data">
                                            <div class="modal-body">
                                                <input type="hidden" name="id" id="Ramassage_id" />
                                                <div class="row">
                                                    <div class="col-12 col-md-12 mb-2 Form_Div">
                                                        <div class="form-check custom-option custom-option-basic">
                                                            <label class="form-check-label custom-option-content" for="Ramassé">
                                                                <input name="statu" class="form-check-input status-radio" type="radio" value="Ramassé" id="Ramassé" required />
                                                                <span class="custom-option-header">
                                                                    <span class="h6 mb-0">Ramassé</span>
                                                                </span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-6 mb-2 Form_Div">
                                                        <div class="form-check custom-option custom-option-basic">
                                                            <label class="form-check-label custom-option-content" for="Reporté">
                                                                <input name="statu" class="form-check-input status-radio" type="radio" value="Reporté" id="Reporté" required />
                                                                <span class="custom-option-header">
                                                                    <span class="h6 mb-0">Reporté</span>
                                                                </span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-6 mb-2 Form_Div">
                                                        <div class="form-check custom-option custom-option-basic">
                                                            <label class="form-check-label custom-option-content" for="Annulé">
                                                                <input name="statu" class="form-check-input status-radio" type="radio" value="Annulé" id="Annulé" required />
                                                                <span class="custom-option-header">
                                                                    <span class="h6 mb-0">Annulé</span>
                                                                </span>
                                                            </label>
                                                        </div>
                                                    </div>

                                                    <div class="mb-4">
                                                        <label for="formFile" class="form-label">Importer Une Capture d'écran</label>
                                                        <input class="form-control" type="file" name="_file1" id="formFile">
                                                    </div>
                                                    <div>
                                                        <label for="Commentaire" class="form-label">Commentaire</label>
                                                        <textarea class="form-control" name="Commentaire" id="Commentaire" rows="3"></textarea>
                                                    </div>
                                                    <!-- Date Reporté -->
                                                    <div class="col-12 mb-6" id="dateReporteContainer" style="display: none;">
                                                        <label for="Reporte_Date" class="form-label">Choisissez la date Reportée</label>
                                                        <input type="text" name="Reporte_Date" class="form-control flatpickr-input" placeholder="DD/MM/YYYY" id="Reporte_Date" required>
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
                            <!-- Activité -->
                            <div class="modal fade" id="editUser2" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header mb-4">
                                            <h5 class="modal-title" id="modalCenterTitle">Activité d'expédition</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body pt-1">
                                            <ul class="timeline pb-0 mb-0">
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Footer -->
                    <?php include 'includes/Footer.php'; ?>
                    <div class="content-backdrop fade"></div>
                </div>
                <!-- Content wrapper -->
            </div>
        </div>
        <!-- Overlay -->
        <div class="layout-overlay layout-menu-toggle"></div>
        <div class="drag-target"></div>
    </div>
    <!-- Core JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>
    <!-- Main JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <!-- Page JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script>
        const classList = {
            'En Attente': 'En-Attente',
            'En Attente Ramassage': 'En-Attente-Ramassage',
            'Brouillon': 'Draft',
            'Entrepote': 'Entrepote',
            'Injoiniable': 'Injoiniable',
            'A Préparé': 'A-Prepare',
            'Retour Entrepot': 'Retour-Entrepot',
            'En Cours Livraison': 'Chez-Livreur',
            'Reporté': 'Reporte',
            'Refuse': 'Refuse',
            'Demande Retour': 'Demande-Retour',
            'Retourné': 'Retourne',
            'Pas De Répons 1': 'Pas-De-Repons_1',
            'Pas De Répons 2': 'Pas-De-Repons_2',
            'Annulé': 'Annule',
            'Livré': 'Livre',
            'Ramassé': 'Ramasse',
            'Ramassage En Cour': 'Pas-De-Repons_1',
            'Ramassage Reporté': 'Reporte',
            'Ramassage Annulé': 'Annule',
            'Ramassage Encours': 'Ramassage-Encours',
            'success': 'alert-success',
            'warning': 'alert-warning',
            'error': 'alert-danger',
            'Relancer': 'Ramassage-Encours',
            'info': 'alert-danger'
        };
        // ------------------------------------------------------------------
        $("#Reporte_Date").datepicker({
            format: 'dd/mm/yyyy'
        });
        // ------------------------------------------------------------------
        var dt_ajax_table = $('#ListArticles');
        if (dt_ajax_table.length) {
            var dt_ajax = dt_ajax_table.dataTable({
                processing: true,
                order: [],
                dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end mt-n6 mt-md-0"f>><"table-responsive"t><"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
                language: {
                    paginate: {
                        next: '<i class="ti ti-chevron-right ti-sm"></i>',
                        previous: '<i class="ti ti-chevron-left ti-sm"></i>'
                    }
                }
            });
        }
        // ------------------------------------------------------------------
        document.addEventListener("DOMContentLoaded", function() {
            document.querySelectorAll('[data-bs-target="#editUser2"]').forEach(button => {
                button.addEventListener("click", function() {
                    const orderId = this.getAttribute("data-id");
                    fetch("operations/Get/Historique.php", {
                            method: "POST",
                            headers: {
                                "Content-Type": "application/x-www-form-urlencoded"
                            },
                            body: `id=${orderId}`
                        })
                        .then(response => response.json())
                        .then(data => {
                            const timelineContainer = document.querySelector("#editUser2 .timeline");

                            if (data.error) {
                                timelineContainer.innerHTML = `
                            <li class="timeline-item">
                                <div class="timeline-event">
                                    <div class="timeline-header">
                                        <h6 class="mb-0 text-danger">Error</h6>
                                    </div>
                                    <p>${data.error}</p>
                                </div>
                            </li>`;
                            } else {
                                timelineContainer.innerHTML = data.map((item, index) => {
                                    // Dynamically get the class based on the 'statu'
                                    const className = classList[item.statu] || "default-class"; // Fallback if statu isn't in classList
                                    const isLastItem = index === data.length - 1; // Check if it's the last item
                                    const borderClass = isLastItem ? 'border-none' : 'border-primary'; // Add border only if it's not the last item
                                    return `
                                        <li class="timeline-item timeline-item-transparent ${borderClass}">
                                            <span class="timeline-point timeline-point-primary"></span>
                                            <div class="timeline-event">
                                                <div class="timeline-header">
                                                    <h6 class="mb-0">
                                                        <span class="badge bg-label-${className}">${item.statu}</span>
                                                        <small>Par </small><b>${item.action_par}</b> 
                                                    </h6>
                                                    <small class="text-muted"><i class="ti ti-alarm ti-md"></i> ${item.date_text}</small>
                                                </div>
                                                <p class="mt-3 mb-3">${item.commentaire}</p>
                                                ${
                                                    item.fille ? 
                                                    `<div class="w-50">
                                                        <a href="../Storage/historique/${item.fille}" target="_blank" onclick="event.stopPropagation();">
                                                            <img class="d-block w-100" src="../Storage/historique/${item.fille}" alt="First slide">
                                                        </a>
                                                    </div>` : ""
                                                }
                                            </div>
                                        </li>`;
                                }).join('');
                            }
                        })
                        .catch(err => {
                            console.error("Error fetching data:", err);
                            document.querySelector("#editUser2 .timeline").innerHTML = `
                        <li class="timeline-item">
                            <div class="timeline-event">
                                <div class="timeline-header">
                                    <h6 class="mb-0 text-danger">Error</h6>
                                </div>
                                <p>Failed to load data. Please try again later.</p>
                            </div>
                        </li>`;
                        });
                });
            });
        });
        // ------------------------------------------------------------------
        document.addEventListener('DOMContentLoaded', function() {
            const changeStatuLinks = document.querySelectorAll('.change-statu');
            const radios = document.querySelectorAll('.status-radio');
            const commentaireField = document.getElementById('Commentaire');
            const dateReporteContainer = document.getElementById('dateReporteContainer');
            const reporteRadio = document.getElementById('Reporté');
            const annuleRadio = document.getElementById('Annulé');
            const formFileInput = document.getElementById('formFile'); // File input
            const RamasseRadio = document.getElementById('Ramassé'); // Livré radio button

            changeStatuLinks.forEach(link => {
                link.addEventListener('click', function() {
                    const currentStatu = this.getAttribute('data-statu');
                    const id = this.getAttribute('data-id');

                    // Populate modal fields
                    document.getElementById('Ramassage_id').value = id;

                    // Reset fields visibility and required attribute
                    dateReporteContainer.style.display = 'none';
                    commentaireField.removeAttribute('required');
                });
            });

            // Show date field for "Reporté"
            reporteRadio.addEventListener('change', function() {
                dateReporteContainer.style.display = 'block';
                document.getElementById('Reporte_Date').setAttribute('required', 'true'); // Make date required
                commentaireField.removeAttribute('required');
            });

            // Handle other radio changes
            radios.forEach(radio => {
                if (![reporteRadio, annuleRadio, RamasseRadio].includes(radio)) {
                    radio.addEventListener('change', function() {
                        dateReporteContainer.style.display = 'none';
                        document.getElementById('Reporte_Date').removeAttribute('required');
                        commentaireField.removeAttribute('required');
                        formFileInput.setAttribute('required', 'true'); // Make file input required for other radios
                    });
                }
            });

            // Handle "Livré" radio button
            RamasseRadio.addEventListener('change', function() {
                formFileInput.removeAttribute('required'); // Remove required for file input
                dateReporteContainer.style.display = 'none';
                commentaireField.removeAttribute('required');
                document.getElementById('Reporte_Date').removeAttribute('required');
            });
        });
    </script>
</body>

</html>