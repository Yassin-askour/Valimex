<?php
require "Config/config.php";
require 'operations/verify.php';

$sql = "SELECT name FROM villes";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$Villes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ajouter un membre — VALIMEX</title>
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
    <!-- Page CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
    <!-- ------------- -->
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
                            <div class="col-xl mb-6">
                                <div class="card">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0">Ajouter Nouvel Utilisateur</h5>
                                    </div>
                                    <div class="card-body">
                                        <form action="operations/Add/Equipe" method="POST">
                                            <div class="row">

                                                <div class="mb-4 col-12 col-md-6">
                                                    <label class="form-label" for="full-name">Nom Complet *</label>
                                                    <div class="input-group input-group-merge">
                                                        <span id="full-name2" class="input-group-text"><i class="ti ti-user"></i></span>
                                                        <input type="text" name="name" class="form-control" id="full-name" placeholder="Nom Complet *" required />
                                                    </div>
                                                </div>

                                                <div class="mb-4 col-12 col-md-6">
                                                    <label class="form-label" for="cin">C.I.N *</label>
                                                    <div class="input-group input-group-merge">
                                                        <span id="cin2" class="input-group-text"><i class="ti ti-id"></i></span>
                                                        <input type="text" name="cin" id="cin" class="form-control" placeholder="C.I.N *" required />
                                                    </div>
                                                </div>

                                                <div class="mb-4 col-12 col-md-6">
                                                    <label class="form-label" for="phone">Numéro de Téléphone</label>
                                                    <div class="input-group input-group-merge">
                                                        <span id="phone2" class="input-group-text"><i class="ti ti-phone"></i></span>
                                                        <input type="text" name="phone" id="phone" class="form-control" placeholder="06 00 00 00 00" />
                                                    </div>
                                                </div>

                                                <div class="mb-4 col-12 col-md-6">
                                                    <label for="Select_Ville" class="form-label">Select Ville</label>
                                                    <select id="Select_Ville" name="ville" class="selectpicker w-100" data-style="btn-default" data-live-search="true">
                                                        <?php foreach ($Villes as $Ville): ?>
                                                            <option value="<?= $Ville["name"] ?>"><?= $Ville["name"] ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>

                                                <div class="mb-4 col-12">
                                                    <label class="form-label" for="address">Adresse *</label>
                                                    <div class="input-group input-group-merge">
                                                        <span id="address2" class="input-group-text"><i class="ti ti-map-pin"></i></span>
                                                        <input type="text" name="adresse" id="address" class="form-control" placeholder="Adresse *" required />
                                                    </div>
                                                </div>

                                                <hr>

                                                <div class="mb-4 col-12 col-md-6">
                                                    <label class="form-label" for="email">Adresse Email</label>
                                                    <div class="input-group input-group-merge">
                                                        <span class="input-group-text"><i class="ti ti-mail"></i></span>
                                                        <input type="email" name="email" id="email" class="form-control" placeholder="Adresse Email" />
                                                    </div>
                                                </div>

                                                <div class="form-password-toggle mb-4 col-12 col-md-6">
                                                    <label class="form-label" for="password">Mot de Passe</label>
                                                    <div class="input-group input-group-merge">
                                                        <span class="input-group-text"><i class="ti ti-brand-samsungpass"></i></span>
                                                        <input type="password" name="password" id="password" class="form-control" placeholder="············" required autocomplete="new-password"/>
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <button type="submit" class="btn btn-primary w-100">Ajouter</button>
                                                </div>
                                            </div>
                                        </form>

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
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <!-- Page JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script>
        $(".selectpicker").selectpicker();
    </script>
</body>

</html>