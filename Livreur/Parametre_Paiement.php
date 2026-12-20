<?php
require "Config/config.php";
require 'operations/verify.php';

$stmt = $pdo->prepare("SELECT nom_complet, email, telephone, adresse, zone, photo_profil, rib, nom_banque FROM livreurs WHERE id = ?");
$stmt->execute([$user_id]);
$Livreur = $stmt->fetch(PDO::FETCH_ASSOC);
require_once __DIR__ . '/../Config/Account.php';
$courierPhoto = valimexAccountAvatarUrl($Livreur['photo_profil'] ?? null) ?? Cdn_URL_ . 'doc/avatars/default_avatar.png';
$rib = (string) ($Livreur['rib'] ?? '');
?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Coordonnées bancaires — VALIMEX</title>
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
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/animate-css/animate.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/@form-validation/form-validation.css" />
    <!-- Page CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/pages/page-user-view.css" />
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
                        <div class="row">
                            <div class="col-xl-4 col-lg-5 order-1 order-md-0">
                                <div class="card mb-6">
                                    <div class="card-body pt-12">
                                        <div class="user-avatar-section">
                                            <div class="d-flex align-items-center flex-column">
                                                <img class="img-fluid rounded mb-4" src="<?= parcelText($courierPhoto) ?>" height="120" width="120" alt="User avatar" />
                                                <div class="user-info text-center">
                                                    <h5><?= parcelText($Livreur['nom_complet'] ?? '') ?></h5>
                                                    <span class="badge bg-label-secondary">Livreur</span>
                                                </div>
                                            </div>
                                        </div>
                                        <h5 class="pb-4 border-bottom mb-4">Details</h5>
                                        <div class="info-container">
                                            <ul class="list-unstyled mb-6">
                                                <li class="mb-2">
                                                    <span class="h6">Nom et Prénom :</span>
                                                    <span><?= parcelText($Livreur['nom_complet'] ?? '') ?></span>
                                                </li>
                                                <li class="mb-2">
                                                    <span class="h6">Email :</span>
                                                    <span><?= parcelText($Livreur['email'] ?? '') ?></span>
                                                </li>
                                                <li class="mb-2">
                                                    <span class="h6">Téléphone :</span>
                                                    <span><?= parcelText($Livreur['telephone'] ?? '') ?></span>
                                                </li>
                                                <li class="mb-2">
                                                    <span class="h6">Zone :</span>
                                                    <span><?= parcelText($Livreur['zone'] ?? '') ?></span>
                                                </li>
                                                <li class="mb-2">
                                                    <span class="h6">Adresse :</span>
                                                    <span><?= parcelText($Livreur['adresse'] ?? '') ?></span>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- User Content -->
                            <div class="col-xl-8 col-lg-7 order-0 order-md-1">
                                <!-- User Pills -->
                                <div class="nav-align-top">
                                    <ul class="nav nav-pills flex-column flex-md-row flex-wrap mb-6 row-gap-2">
                                        <li class="nav-item">
                                            <a class="nav-link" href="Parametre_Account"><i class="ti ti-user-check ti-sm me-1_5"></i>Mon compte</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" href="Parametre_Security"><i class="ti ti-lock ti-sm me-1_5"></i>Mot de passe</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link active" href="javascript:void(0);"><i class="ti ti-brand-cashapp ti-sm me-1_5"></i>Paiement</a>
                                        </li>
                                    </ul>
                                </div>
                                <!-- Invoice table -->
                                <div class="card mb-6">
                                    <h5 class="card-header">Coordonnées bancaires</h5>
                                    <div class="card-body pt-1">
                                        <dl>
                                            <dt>Nom de la banque</dt>
                                            <dd><?= parcelText($Livreur['nom_banque'] ?: 'Non renseigné') ?></dd>
                                            <dt>RIB</dt>
                                            <dd><?= $rib !== '' ? 'Se termine par ' . parcelText(substr($rib, -4)) : 'Non renseigné' ?></dd>
                                        </dl>
                                        <p class="mb-0">Contactez VALIMEX pour modifier vos coordonnées bancaires.</p>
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
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <!-- Vendors JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <!-- Page JS -->
</body>

</html>