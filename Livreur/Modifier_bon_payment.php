<?php
require "Config/config.php";
require 'operations/verify.php';
// ----------------------------------------------------------------
if (isset($_GET["id"])) {
    $sql = "SELECT * FROM bon_sous_livreur WHERE bon_payment = :bon_payment AND responsable_id = :responsable_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':bon_payment' => $_GET["id"],
        ':responsable_id' => $user_id
    ]);
    $bon_payment = $stmt->fetch(PDO::FETCH_ASSOC);

    $ids = $bon_payment["bon_payment_colis_list"];
    $idArray = array_map('trim', explode(',', $ids));

    $placeholders = implode(',', array_fill(0, count($idArray), '?'));

    $sql = "SELECT * FROM colis WHERE id IN ($placeholders)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($idArray);
    $AllColis = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Détail du paiement — VALIMEX</title>
    <meta name="description" content="" />
    <?php require_once __DIR__ . '/../Config/Favicon_Head.php'; ?>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&ampdisplay=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <!-- Core CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <!-- Vendors CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/animate-css/animate.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
    <!-- Page CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/pages/page-user-view.css" />
    <!-- Helpers -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js?v=2"></script>
    <style>
        td {
            padding: 5px 2px !important;
            text-align: center !important;
        }

        td select,
        td input {
            padding: 2px 0 !important;
            text-align: center !important;
            border: none !important;
            box-shadow: none !important;
        }

        th {
            padding: 5px 2px !important;
            text-align: center;
        }

        .readonly-input {
            color: #777;
            cursor: pointer;
        }

        #Frais_Totaux,
        #All_Prix {
            border-color: green;
            color: green;
        }

        #Benefice_Net {
            border-color: green;
            color: green;
        }
    </style>
    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
</head>

<body>
    <div class="col-md-6 col-xl-4" id="UnvalidClient" style="position: fixed;z-index: 9999;top: 10px;right: 10px;transition: all .3s ease-in-out; transform: translateX(150%);">
        <div class="card shadow-none bg-success-subtle">
            <div class="card-body">
                <h5 class="card-title text-success">Informations Enregistrées Avec Succès</h5>
            </div>
        </div>
    </div>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <!-- Menu -->
            <?php include 'includes/Menu.php'; ?>
            <div class="layout-page">
                <!-- Navbar -->
                <?php include 'includes/Navbar.php'; ?>
                <div class="content-wrapper">
                    <!-- Content -->
                    <div class="flex-grow-1 container-p-y container-fluid">
                        <form action="operations/Modifier/Update_Frait_Livruer" id="exportForm" class="form-repeater" method="POST">
                            <input type="text" name="uniqid" value="<?= $Uniq_Id ?>" hidden>
                            <div class="card" style="margin-bottom: 10px;padding: 20px;">
                                <div class="card-header d-flex justify-content-between align-items-center pt-0 pb-10 px-0">
                                    <h5 class="mb-0">List des Colis</h5>
                                </div>
                                <div class="row g-6" id="activitiesContainer">
                                    <!--------------- repeater-list -------------->
                                    <div class="col-12">
                                        <div class="table-responsive text-nowrap overflow-visible">
                                            <table class="table table-bordered dt-fixedheader">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 35px;">Nº</th>
                                                        <th style="width: 35px;">Colis Code</th>
                                                        <th style="width: 90px;">produit</th>
                                                        <th style="width: 130px;">Ville</th>
                                                        <th style="width: 130px;">Adresse</th>
                                                        <th style="width: 40px;">Prix</th>
                                                        <th style="width: 40px;">Frais</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($AllColis as $index => $Colis) : ?>
                                                        <tr>
                                                            <td><input type="text" readonly class="form-control" value="<?= $index + 1 ?>"></td>
                                                            <td><input type="text" name="Colis_Id[]" readonly value="<?= $Colis["colis_id"] ?>" class="form-control"></td>
                                                            <td><input type="text" readonly value="<?= $Colis["title"] ?>" class="form-control titre"></td>
                                                            <td><input type="text" readonly value="<?= $Colis["client_ville"] . " - " . $Colis["client_ville"] ?>" class="form-control"></td>
                                                            <td><input type="text" readonly value="<?= $Colis["client_adresse"] ?>" class="form-control"></td>
                                                            <td><input type="text" readonly value="<?= $Colis["prix"] ?> Dh" class="form-control prix" placeholder="0"></td>
                                                            <td><input type="text" name="tarif[]" value="<?= $Colis["frais_sous_livreur"] ?> Dh" class="form-control tarif" placeholder="0"></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <!--------------- All HT -------------->
                                    <div class="col-md-4">
                                        <label class="form-label" for="All_Prix">Prix Total des Produits</label>
                                        <input type="text" id="All_Prix" name="All_Prix" class="form-control readonly-input" placeholder="0.00" readonly>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="Frais_Totaux">Frais de Livreur</label>
                                        <input type="text" id="Frais_Totaux" name="Frais_Totaux" class="form-control readonly-input" placeholder="0.00" readonly>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="Benefice_Net">Montant Net</label>
                                        <input type="text" id="Benefice_Net" name="Benefice_Net" class="form-control readonly-input" placeholder="0.00" readonly>
                                    </div>
                                    <!--------------- Sauvegarder -------------->
                                    <div class="mb-0" style="display: flex;justify-content: flex-end;">
                                    <a href="../PDF/Bon_Paiement?S-id=<?= $bon_payment["id"] ?>" target="_blank" class="btn btn-success me-2">
                                            <i class="me-2 ti ti-pdf"></i> Voir le Bon de Paiement PDF
                                        </a>
                                        <button type="submit" name="exportType" value="Sauvegarder" class="btn btn-primary me-2">
                                            <i class="ti ti-device-floppy me-1"></i>
                                            <span class="align-middle">Sauvegarder</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <!-- Footer -->
                    <?php include 'includes/Footer.php'; ?>
                    <div class="content-backdrop fade"></div>
                </div>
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
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <!-- Vendors JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/moment/moment.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <!-- Main JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/form-layouts.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery-repeater/jquery-repeater.js"></script>

    <script>
        function updateTotals() {
            let totalPrix = 0;
            let totalFrais = 0;

            // جمع الأسعار
            document.querySelectorAll('.prix').forEach(input => {
                let val = parseFloat(input.value.replace(/[^\d.-]/g, '')) || 0;
                totalPrix += val;
            });

            // جمع الفراي
            document.querySelectorAll('.tarif').forEach(input => {
                let val = parseFloat(input.value.replace(/[^\d.-]/g, '')) || 0;
                totalFrais += val;
            });

            // عرض النتائج
            document.getElementById('All_Prix').value = totalPrix.toFixed(2) + " Dh";
            document.getElementById('Frais_Totaux').value = totalFrais.toFixed(2) + " Dh";
            document.getElementById('Benefice_Net').value = (totalPrix - totalFrais).toFixed(2) + " Dh";
        }

        // أول مرة نحسب
        updateTotals();

        // إعادة الحساب كلما تغيّر شي frais
        document.querySelectorAll('.tarif').forEach(input => {
            input.addEventListener('input', updateTotals);
        });
    </script>
    <!-- Page JS -->
</body>

</html>