<?php
require "Config/config.php";
require 'operations/verify.php';

$sql = "SELECT code_vendeur, nom_store, telephone, id FROM vendeurs ORDER BY nom_store ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$Vendeurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VitLiv | Importer Colis</title>
    <meta name="description" content="" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&ampdisplay=swap" rel="stylesheet" />
    <!-- Icons -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/flag-icons.css" />
    <!-- Core CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <!-- Vendors CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/dropzone/dropzone.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
    <!-- Helpers -->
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
                        <div class="row">
                            <!-- Basic  -->
                            <div class="col-12">
                                <div class="card mb-6">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0">Importer Colis</h5>
                                        <!-- <div>
                                            <a href="doc/VitLiv.xls" download class="btn btn-success me-2">
                                                <i class="ti ti-file-type-xls me-1"></i>
                                                <span class="align-middle">Télécharger le Modèle</span>
                                            </a>
                                        </div> -->
                                    </div>
                                    <div class="card-body">
                                        <form id="uploadForm" action="operations/Add/import_Data.php" method="POST" enctype="multipart/form-data" class="dropzone-style">
                                            <div class="admin-import-seller">
                                                <label for="Select_Vendeur" class="form-label">Vendeur</label>
                                                <select id="Select_Vendeur" name="Vendeur" class="selectpicker w-100" data-style="btn-default" data-live-search="true" required autocomplete="new-password">
                                                    <option value="">Sélectionnez Vendeur</option>
                                                    <?php foreach ($Vendeurs as $Vendeur): ?>
                                                        <option
                                                            value="<?= $Vendeur["id"] ?>|<?= $Vendeur["nom_store"] ?>|<?= $Vendeur["code_vendeur"] ?>|<?= $Vendeur["telephone"] ?>">
                                                            <?= $Vendeur["nom_store"] ?> | <?= $Vendeur["code_vendeur"] ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="dz-message needsclick" id="dropzoneTrigger" role="button" tabindex="0" aria-labelledby="dropzoneText">
                                                <i class="ti ti-file-upload" aria-hidden="true"></i>
                                                <p id="dropzoneText">Déposez le fichier ici ou cliquez pour le sélectionner.</p>
                                                <p id="fileName" class="admin-import-filename" aria-live="polite"></p>
                                                <input type="file" name="file" id="fileInput" required hidden>
                                            </div>
                                        </form>
                                        <button type="submit" name="draft" id="submitBtn" class="btn btn-primary waves-effect my-3 float-end">Importer</button>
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
    <!-- Core JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/flatpickr/flatpickr.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>

    <!-- Main JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script>
        $(".selectpicker").selectpicker();
        const dropzone = document.getElementById("dropzoneTrigger");
        const fileInput = document.getElementById("fileInput");
        const form = document.getElementById("uploadForm");
        const fileNameDisplay = document.getElementById("fileName");
        const dropzoneText = document.getElementById("dropzoneText");

        function handleFile(file) {
            fileNameDisplay.textContent = file.name;
            dropzone.classList.add("uploaded");
        }
        dropzone.addEventListener("dragover", function(e) {
            e.preventDefault();
            dropzone.classList.add("dragover");
        });
        dropzone.addEventListener("dragleave", function(e) {
            e.preventDefault();
            dropzone.classList.remove("dragover");
        });
        dropzone.addEventListener("drop", function(e) {
            e.preventDefault();
            dropzone.classList.remove("dragover");
            if (e.dataTransfer.files.length > 0) {
                fileInput.files = e.dataTransfer.files;
                handleFile(e.dataTransfer.files[0]);
            }
        });
        dropzone.addEventListener("click", function() {
            fileInput.click();
        });
        fileInput.addEventListener("change", function() {
            if (fileInput.files.length > 0) {
                handleFile(fileInput.files[0]);
            }
        });
        document.getElementById("submitBtn").addEventListener("click", function() {
            form.submit();
        });
    </script>
</body>

</html>