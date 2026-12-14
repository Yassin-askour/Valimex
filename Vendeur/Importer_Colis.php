<?php
require "Config/config.php";
require 'operations/verify.php';
?>
<!doctype html>
<html lang="fr" class="valimex-seller light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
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
    <!-- Helpers -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <style>
        .dropzone-style {
            border: 2px dashed #007bff;
            text-align: center;
            border-radius: 10px;
            background-color: #f8f9fa;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .dropzone-style:hover {
            background-color: #e2e6ea;
        }

        .dz-message:before {
            top: 10rem;
        }

        .dz-message {
            padding: 10rem 0 5rem;
            font-weight: 500;
            text-align: center;
            width: 100%;
            height: 100%;
            margin: 0;
        }

        .dropzone-style.dragover {
            background-color: #d1ecf1;
            border-color: #17a2b8;
        }

        .dropzone-style.uploaded {
            background-color: #d4edda !important;
            border-color: #28a745 !important;
        }
    </style>

    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
</head>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php include 'includes/Menu.php'; ?>
            <div class="layout-page">
                <?php include 'includes/Navbar.php'; ?>
                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y">
                        <div class="row">
                            <!-- Basic  -->
                            <div class="col-12">
                                <div class="card mb-6">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0">Fichier Excel</h5>
                                        <div>
                                            <a href="<?= Cdn_URL_ ?>doc/VitLiv.xls" download="VALIMEX-modele-colis.xls" class="btn btn-outline-primary me-2">
                                                <i class="ti ti-file-type-xls me-1"></i>
                                                <span class="align-middle">Télécharger le Modèle</span>
                                            </a>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <form id="uploadForm" action="operations/Add/import_Data.php" method="POST" enctype="multipart/form-data" class="dropzone-style seller-import-surface">
                                            <input type="hidden" name="import_request" value="<?= bin2hex(random_bytes(16)) ?>">
                                            <div class="dz-message needsclick" id="dropzoneTrigger" role="button" tabindex="0" aria-describedby="seller-import-error">
                                                <p id="dropzoneText">Déposez le fichier ici ou cliquez pour le sélectionner.</p>
                                                <p id="fileName" class="fw-semibold mt-3" role="status"></p>
                                                <input type="file" name="file" id="fileInput" required hidden>
                                            </div>
                                        </form>
                                        <p class="mt-3 mb-0 text-danger" id="seller-import-error" role="alert" hidden></p>
                                        <button type="submit" name="draft" id="submitBtn" class="btn btn-primary waves-effect my-4 float-end">Importer</button>

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php include 'includes/Footer.php'; ?>
                    <div class="content-backdrop fade"></div>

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
    <!-- Main JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/Importer_Colis.js"></script>
</body>

</html>
