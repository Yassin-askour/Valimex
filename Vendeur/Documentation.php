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
                        <h3 class="mb-4 text-center">Que peut-on faire pour vous aider aujourd'hui ?</h3>

                        <div class="row g-4">
                            <!-- 1. Horaires de travail -->
                            <div class="col-md-4">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-body text-center">
                                        <i class="ti ti-clock fs-1 mb-3 text-primary"></i>
                                        <h5 class="card-title">Horaires de travail</h5>
                                        <p class="card-text">
                                            Réception des commandes : 9h - 18h <br>
                                            Dernière demande de ramassage : 16h <br>
                                            Dernier ramassage : 18h <br>
                                            Support disponible : 10h - 17h30 <br>
                                            Samedi (support & confirmation) : jusqu’à 12h30
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- 2. Ajouter un colis -->
                            <div class="col-md-4">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-body text-center">
                                        <i class="ti ti-package fs-1 mb-3 text-success"></i>
                                        <h5 class="card-title">Ajouter un colis</h5>
                                        <p class="card-text">
                                            Ajoutez facilement vos colis via la section
                                            <strong>Ajouter Colis</strong> dans le menu.
                                            Remplissez les informations du client, adresse et
                                            méthode de livraison.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Liste des colis -->
                            <div class="col-md-4">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-body text-center">
                                        <i class="ti ti-list-check fs-1 mb-3 text-info"></i>
                                        <h5 class="card-title">Liste des Colis</h5>
                                        <p class="card-text">
                                            Consultez la liste de tous vos colis expédiés,
                                            en attente ou livrés. Possibilité de filtrer et
                                            rechercher par date ou statut.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Ramassage -->
                            <div class="col-md-4">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-body text-center">
                                        <i class="ti ti-truck fs-1 mb-3 text-warning"></i>
                                        <h5 class="card-title">Ramassage</h5>
                                        <p class="card-text">
                                            Planifiez un ramassage pour vos colis en attente.
                                            Dernière demande acceptée avant <strong>16h</strong>.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- 5. Gestion de Stock -->
                            <div class="col-md-4">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-body text-center">
                                        <i class="ti ti-box fs-1 mb-3 text-danger"></i>
                                        <h5 class="card-title">Gestion de Stock</h5>
                                        <p class="card-text">
                                            Suivez vos produits en stock et gérez leur disponibilité
                                            pour éviter les ruptures et retards de livraison.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- 6. Gestion des paiements -->
                            <div class="col-md-4">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-body text-center">
                                        <i class="ti ti-credit-card fs-1 mb-3 text-primary"></i>
                                        <h5 class="card-title">Gestion des paiements</h5>
                                        <p class="card-text">
                                            Suivi de vos encaissements, règlements et virements.
                                            Historique détaillé et possibilité d’export Excel.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- 7. Gestion des retours -->
                            <div class="col-md-4">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-body text-center">
                                        <i class="ti ti-arrow-back fs-1 mb-3 text-success"></i>
                                        <h5 class="card-title">Gestion des retours</h5>
                                        <p class="card-text">
                                            Suivi des retours clients, gestion des motifs et
                                            confirmation de réception.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- 8. Support & FAQ -->
                            <div class="col-md-4">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-body text-center">
                                        <i class="ti ti-help-circle fs-1 mb-3 text-warning"></i>
                                        <h5 class="card-title">Aide & Support</h5>
                                        <p class="card-text">
                                            Consultez notre FAQ ou contactez notre équipe
                                            support depuis la section <strong>Support</strong>.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- 9. Sécurité & Paramètres -->
                            <div class="col-md-4">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-body text-center">
                                        <i class="ti ti-settings fs-1 mb-3 text-secondary"></i>
                                        <h5 class="card-title">Sécurité & Paramètres</h5>
                                        <p class="card-text">
                                            Gérez vos informations personnelles, mots de passe
                                            et configurez vos préférences de sécurité.
                                        </p>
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
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <!-- Main JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
</body>

</html>