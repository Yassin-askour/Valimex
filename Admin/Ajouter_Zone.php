<?php
include "Config/config.php";
require 'operations/verify.php';
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VitLiv | Ajouter Une Nouvelle Zone</title>
    <meta name="description" content="" />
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
    <!-- Page CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <!------------->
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
                        <div class="row">
                            <div class="col-md-12">
                                <div class="nav-align-top">
                                    <ul class="nav nav-pills flex-column flex-md-row mb-6 gap-2 gap-lg-0">
                                        <li class="nav-item">
                                            <a class="nav-link active" href="javascript:void(0);"><i class="ti-sm ti ti-map-plus me-1_5"></i> Ajouter une Zone</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" href="Liste_Zones"><i class="ti-sm ti ti-map me-1_5"></i> Liste des Zones</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" href="Ajouter_Ville"><i class="ti-sm ti ti-map-pin-plus me-1_5"></i> Ajouter des Villes</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" href="Liste_Villes"><i class="ti-sm ti ti-map-pins me-1_5"></i> Liste des Villes</a>
                                        </li>
                                    </ul>
                                </div>
                                <div class="row">
                                    <div class="col-12 mb-6">
                                        <div class="card">
                                            <div class="card-header d-flex justify-content-between align-items-center">
                                                <h5 class="mb-0">Ajouter Une Nouvelle Zone</h5>
                                            </div>
                                            <div class="card-body">
                                                <form action="operations/Add/Zone" method="POST">
                                                    <?= valimexFormTokenField('admin-zone-catalog') ?>
                                                    <div class="row">

                                                        <!-- Reference -->
                                                        <div class="col-12 col-md-4 mb-4">
                                                            <label class="form-label" for="reference">Référence</label>
                                                            <div class="input-group input-group-merge">
                                                                <span id="reference-icon" class="input-group-text">
                                                                    <i class="ti ti-sticker-2"></i>
                                                                </span>
                                                                <input type="text" id="reference" name="reference" class="form-control" placeholder="Ex: ZN-CASA-01" aria-describedby="reference-icon" />
                                                            </div>
                                                        </div>

                                                        <!-- Zone Name -->
                                                        <div class="col-12 col-md-8 mb-4">
                                                            <label class="form-label" for="zone_name">Nom de la zone</label>
                                                            <div class="input-group input-group-merge">
                                                                <span id="zone_name-icon" class="input-group-text">
                                                                    <i class="ti ti-map"></i>
                                                                </span>
                                                                <input type="text" id="zone_name" name="zone_name" class="form-control" placeholder="Ex: Casablanca Centre" aria-describedby="zone_name-icon" />
                                                            </div>
                                                        </div>

                                                        <!-- Livraison -->
                                                        <div class="col-12">
                                                            <h6 class="text-muted">Frais de livraison</h6>
                                                        </div>

                                                        <div class="col-12 col-md-6 mb-4">
                                                            <label class="form-label" for="delivery_same">Même ville</label>
                                                            <div class="input-group input-group-merge">
                                                                <span id="delivery_same-icon" class="input-group-text">
                                                                    <i class="ti ti-truck"></i>
                                                                </span>
                                                                <input type="number" id="delivery_same" name="delivery_same" class="form-control" placeholder="Ex: 20" min="0" aria-describedby="delivery_same-icon" />
                                                            </div>
                                                        </div>

                                                        <div class="col-12 col-md-6 mb-4">
                                                            <label class="form-label" for="delivery_other">Autre ville</label>
                                                            <div class="input-group input-group-merge">
                                                                <span id="delivery_other-icon" class="input-group-text">
                                                                    <i class="ti ti-truck-delivery"></i>
                                                                </span>
                                                                <input type="number" id="delivery_other" name="delivery_other" class="form-control" placeholder="Ex: 35" min="0" aria-describedby="delivery_other-icon" />
                                                            </div>
                                                        </div>

                                                        <!-- Retour -->
                                                        <div class="col-12">
                                                            <h6 class="text-muted">Frais de retour</h6>
                                                        </div>

                                                        <div class="col-12 col-md-6 mb-4">
                                                            <label class="form-label" for="return_same">Même ville</label>
                                                            <div class="input-group input-group-merge">
                                                                <span id="return_same-icon" class="input-group-text">
                                                                    <i class="ti ti-refresh"></i>
                                                                </span>
                                                                <input type="number" id="return_same" name="return_same" class="form-control" placeholder="Ex: 15" min="0" aria-describedby="return_same-icon" />
                                                            </div>
                                                        </div>

                                                        <div class="col-12 col-md-6 mb-4">
                                                            <label class="form-label" for="return_other">Autre ville</label>
                                                            <div class="input-group input-group-merge">
                                                                <span id="return_other-icon" class="input-group-text">
                                                                    <i class="ti ti-arrow-back"></i>
                                                                </span>
                                                                <input type="number" id="return_other" name="return_other" class="form-control" placeholder="Ex: 25" min="0" aria-describedby="return_other-icon" />
                                                            </div>
                                                        </div>

                                                        <!-- Délais -->
                                                        <div class="col-12">
                                                            <h6 class="text-muted">Délais de livraison</h6>
                                                        </div>

                                                        <div class="col-12 col-md-6 mb-4">
                                                            <label class="form-label" for="delay_min">Délai minimum (heures)</label>
                                                            <div class="input-group input-group-merge">
                                                                <span id="delay_min-icon" class="input-group-text">
                                                                    <i class="ti ti-clock"></i>
                                                                </span>
                                                                <input type="number" id="delay_min" name="delay_min" class="form-control" placeholder="Ex: 12" min="0" aria-describedby="delay_min-icon" />
                                                            </div>
                                                        </div>

                                                        <div class="col-12 col-md-6 mb-4">
                                                            <label class="form-label" for="delay_max">Délai maximum (heures)</label>
                                                            <div class="input-group input-group-merge">
                                                                <span id="delay_max-icon" class="input-group-text">
                                                                    <i class="ti ti-alarm"></i>
                                                                </span>
                                                                <input type="number" id="delay_max" name="delay_max" class="form-control" placeholder="Ex: 48" min="0" aria-describedby="delay_max-icon" />
                                                            </div>
                                                        </div>

                                                        <!-- Codes -->
                                                        <div class="col-12">
                                                            <h6 class="text-muted">Codes</h6>
                                                        </div>

                                                        <div class="col-12 col-md-6 mb-4">
                                                            <label class="form-label" for="code_envoi">Code ENVOI</label>
                                                            <div class="input-group input-group-merge">
                                                                <span id="code_envoi-icon" class="input-group-text">
                                                                    <i class="ti ti-hash"></i>
                                                                </span>
                                                                <input type="text" id="code_envoi" name="code_envoi" class="form-control" placeholder="Ex: EN001" aria-describedby="code_envoi-icon" />
                                                            </div>
                                                        </div>

                                                        <div class="col-12 col-md-6 mb-4">
                                                            <label class="form-label" for="code_retour">Code RETOUR</label>
                                                            <div class="input-group input-group-merge">
                                                                <span id="code_retour-icon" class="input-group-text">
                                                                    <i class="ti ti-hash"></i>
                                                                </span>
                                                                <input type="text" id="code_retour" name="code_retour" class="form-control" placeholder="Ex: RT001" aria-describedby="code_retour-icon" />
                                                            </div>
                                                        </div>

                                                        <!-- Submit -->
                                                        <div class="col-12">
                                                            <button type="submit" class="btn btn-primary w-100">
                                                                Ajouter la zone
                                                            </button>
                                                        </div>

                                                    </div>
                                                </form>
                                            </div>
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
            <!-- Overlay -->
            <div class="layout-overlay layout-menu-toggle"></div>
            <div class="drag-target"></div>
        </div>
        <!-- Core JS -->

        <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
        <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
        <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
        <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
        <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
        <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
        <!-- Main JS -->
        <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
        <!-- Page JS -->
        <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
        <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
</body>

</html>