<?php
require "Config/config.php";
require 'operations/verify.php';

if (valimexManagedAccess('admin')) {
    $workspaceRole = 'admin';
    $workspaceTitle = 'Liste des colis';
    $managedSection = 'parcels';
    $workspaceView = __DIR__ . '/../Config/Managed_Portal_View.php';
    require __DIR__ . '/../Config/Portal_Workspace.php';
    exit;
}

// Tbdlat table l 'expeditions' w 'colis_id' l 'tracking_code' w 'statu' l 'statut'
$sql = "SELECT id, tracking_code, title, prix, photo, client_name, client_phone, client_ville, vendeur_name, client_quartier, commentaire, statut, last_operation_date, date_livraison, livreur_name
        FROM expeditions ORDER BY last_operation_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$Colis = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Jib les listes sghar li momkin ytloadaaw d9a w7da
$zones = $pdo->query("SELECT id, COALESCE(delivery_source_name, name) AS name FROM zones ORDER BY name, id")->fetchAll(PDO::FETCH_ASSOC);
$villes = valimexCityCatalog($pdo, false);
$hubs = $pdo->query("SELECT id, nom FROM hubs ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);

// Liste des statuts (Bhal li 3ndna f l'array l9dima) w Etats
$etats_paiement = ['Payé', 'Non Payé', 'Facturé', 'En Cours de Facturation'];
?>
<!doctype html>
<html lang="fr" class="valimex-admin admin-parcel-list light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Liste des colis — VALIMEX</title>

    <script src="https://unpkg.com/html5-qrcode/html5-qrcode.min.js"></script>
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

    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>

    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/valimex-admin-parcels.css?v=3">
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
                            <h1 class="admin-parcels-heading"><i class="ti ti-package" aria-hidden="true"></i> Liste des colis</h1>
                            <div class="row">
                                <div class="col-12 col-lg-12">
                                    <?php require __DIR__ . '/includes/Parcel_List_Filters.php'; ?>
                                    <section class="card admin-parcel-results" aria-labelledby="admin-parcel-results-title">
                                        <div class="admin-parcel-card-heading">
                                            <h2 id="admin-parcel-results-title">Résultats</h2>
                                            <button type="button" id="openScannerBtn" class="admin-icon-button" aria-label="Scanner un code de suivi" data-admin-tooltip>
                                                <i class="ti ti-scan" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                        <div class="admin-parcel-card-body">
                                            <table id="ListArticles" class="table table-striped" style="width:100%">
                                                <thead>
                                                    <tr>
                                                        <th scope="col">Produit</th>
                                                        <th scope="col">Livreur</th>
                                                        <th scope="col">Code</th>
                                                        <th scope="col">Ville</th>
                                                        <th scope="col">Quartier</th>
                                                        <th scope="col">Statut</th>
                                                        <th scope="col">Destinataire</th>
                                                        <th scope="col">Note</th>
                                                        <th scope="col">Dernière action</th>
                                                        <th scope="col">Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                </tbody>
                                            </table>
                                        </div>
                                    </section>
                                </div>
                            </div>

                            <?php include __DIR__ . '/includes/Parcel_Status_Modal.php'; ?>

                            <div class="modal fade" id="editUser2" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header mb-4">
                                            <h5 class="modal-title" id="modalCenterTitle">Activité d'expédition</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body pt-1">
                                            <ul class="timeline pb-0 mb-0"></ul>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="modal fade" id="Archive_Colis" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="modalCenterTitle">Confirmer l'archivage du colis</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                        </div>
                                        <form id="archiveParcelForm" action="operations/Modifier/Archive_Colis" method="POST" enctype="multipart/form-data">
                                            <div class="modal-body">
                                                <input type="hidden" name="Archive_Colis_id" id="Archive_Colis_id" />
                                                <p id="modalText">
                                                    Êtes-vous sûr de vouloir archiver ce colis ?<br><br>
                                                    Une fois archivé, ce colis ne sera plus visible dans la liste principale des colis.<br>
                                                    Cependant, vous pourrez toujours le retrouver dans la liste des colis archivés.<br><br>
                                                    Vous pourrez également consulter ses détails ou le modifier depuis la section d’archives.<br>
                                                    Aucune information ne sera perdue — le colis sera simplement déplacé vers la liste d’archives.
                                                </p>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Annuler</button>
                                                <button type="submit" class="btn btn-warning">Confirmer l'archivage</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div id="scannerModal" class="modalS" role="dialog" aria-hidden="true">
                                <div class="modalS-content">
                                    <div id="readerS"></div>
                                    <div class="controlsS">
                                        <button id="stopScannerBtn" class="btn btn-warning d-grid w-100 waves-effect waves-light w-100">
                                            <span class="d-flex align-items-center justify-content-center text-nowrap">Stop Scanner</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <audio id="successSound" src="scanner.mp3"></audio>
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
        const CDN_URL = "<?= Cdn_URL_ ?>";
    </script>
    <script src="<?= Cdn_URL_ ?>assets/js/loadHistorique.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/Liste_Colis_Req.js?v=5"></script>

    <script>
        function updateModal(id) {
            document.getElementById("Archive_Colis_id").value = id;
        }
    </script>

    <script>
    // ============================================================
    // SCANNER QR / CODE-BARRES — Mobile uniquement
    // ============================================================
    (function() {
        let html5QrCode = null;
        let isScanning = false;
        const scannerModal = document.getElementById('scannerModal');
        const openBtn = document.getElementById('openScannerBtn');
        const stopBtn = document.getElementById('stopScannerBtn');
        const successSound = document.getElementById('successSound');

        // Vérifier si on est sur mobile
        function isMobile() {
            return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)
                || window.innerWidth < 768;
        }

        // Ouvrir le modal
        openBtn.addEventListener('click', function() {
            if (!isMobile()) {
                alert('Le scanner est disponible uniquement sur mobile.');
                return;
            }
            scannerModal.classList.add('open');
            startScanner();
        });

        // Fermer le modal
        stopBtn.addEventListener('click', function() {
            stopScanner();
            scannerModal.classList.remove('open');
        });

        // Démarrer le scanner
        function startScanner() {
            if (isScanning) return;

            html5QrCode = new Html5Qrcode("readerS");
            const config = { fps: 10, qrbox: { width: 250, height: 250 } };

            html5QrCode.start(
                { facingMode: "environment" },
                config,
                onScanSuccess,
                onScanFailure
            ).then(() => {
                isScanning = true;
            }).catch(err => {
                console.error("Erreur démarrage scanner:", err);
                alert("Impossible d'accéder à la caméra. Vérifiez les permissions.");
                scannerModal.classList.remove('open');
            });
        }

        // Arrêter le scanner
        function stopScanner() {
            if (!isScanning || !html5QrCode) return;
            html5QrCode.stop().then(() => {
                isScanning = false;
                html5QrCode = null;
            }).catch(err => {
                console.error("Erreur arrêt scanner:", err);
            });
        }

        // Quand un code est scanné avec succès
        function onScanSuccess(decodedText, decodedResult) {
            // Jouer le son
            if (successSound) {
                successSound.currentTime = 0;
                successSound.play().catch(() => {});
            }

            // Arrêter le scanner et fermer le modal
            stopScanner();
            scannerModal.classList.remove('open');

            // Nettoyer le texte scanné
            const code = decodedText.trim();
            if (!code) return;

            // Mettre le code dans la recherche DataTable
            const table = $('#ListArticles').DataTable();
            if (table) {
                table.search(code).draw();

                // Scroll vers le tableau
                document.querySelector('.card.mb-6').scrollIntoView({ behavior: 'smooth' });
            }
        }

        function onScanFailure(error) {
            // Ignorer les erreurs de scan (normal quand aucun code n'est détecté)
        }
    })();
    </script>

    <script defer src="<?= Cdn_URL_ ?>assets/js/admin-parcel-status.js"></script>
</body>

</html>
