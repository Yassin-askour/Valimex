<?php
require "Config/config.php";
require 'operations/verify.php';

$statu = "En Attente";
$sql = "SELECT id, title, photo, quantites_totale, stock_id FROM stock WHERE vendeur_id = :Vendeur_id AND statu = :statu ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':Vendeur_id', $user_id, PDO::PARAM_INT);
$stmt->bindParam(':statu', $statu);
$stmt->execute();
$Stocks = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sql = "SELECT name AS ville_name FROM villes ORDER BY name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$Villes = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    <!-- Page CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/tagify/tagify.css " />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />

    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
</head>

<body>
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php include 'includes/Menu.php'; ?>
            <div class="layout-page">
                <?php include 'includes/Navbar.php'; ?>
                <div class="content-wrapper">

                    <div class="flex-grow-1 container-p-y container-fluid">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-6 row-gap-4">
                            <div class="d-flex flex-column justify-content-center">
                                <h4 class="mb-1">Demander Ramassage Stock</h4>
                                <p class="mb-0"></p>
                            </div>
                        </div>
                        <div class="row">
                            <!-- Tagify -->
                            <div class="col-12">
                                <div class="card mb-6">
                                    <h5 class="card-header"></h5>
                                    <div class="card-body">
                                        <form action="operations/Add/Ramassage_Stock" method="POST">
                                            <div class="row">
                                                <div class="col-12 mb-4">
                                                    <label for="TagifyUserList" class="form-label">Stock à ramasser</label>
                                                    <input id="TagifyUserList" name="Stock_List" class="form-control" placeholder="Choisir Stock" required/>
                                                </div>
                                                <div class="mb-4 col-md-6">
                                                    <label for="Select_Ville" class="form-label">Ville/Quartier du ramassage</label>
                                                    <select id="Select_Ville" name="ville" class="selectpicker w-100" data-style="btn-default" data-live-search="true" required>
                                                        <option value="">Sélectionnez Ville</option>
                                                        <?php foreach ($Villes as $Ville): ?>
                                                            <option data-tokens="<?= $Ville["ville_name"] ?>" <?= ($_SESSION['ville'] == $Ville["ville_name"]) ? 'selected' : '' ?>>
                                                                <?= $Ville["ville_name"] ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-6 mb-4">
                                                    <label class="form-label" for="Adresse">Adresse</label>
                                                    <input type="text" class="form-control" id="Adresse" placeholder="Adresse" name="Adresse" value="<?= $sellerEscape($_SESSION['adresse'] ?? '') ?>" required/>
                                                </div>
                                                <div class="col-md-12 mb-4">
                                                    <div class="">
                                                        <label class="col-sm-3 col-form-label text-sm-start" for="Commentaire" style="width: 100%;">Commentaire</label>
                                                        <textarea id="Commentaire" rows="3" class="form-control" spellcheck="false" name="Commentaire" style="overflow: hidden; overflow-wrap: break-word; resize: none; text-align: start; height: 87px;"></textarea>
                                                    </div>
                                                </div>
                                                <div class="d-flex align-content-center flex-wrap gap-4 justify-content-end">
                                                    <div class="d-flex gap-4">
                                                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                                                    </div>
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
    <!-- Main JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/tagify/tagify.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script>
        const usersList = <?php echo json_encode(array_map(function ($item) {return ['value' => $item['id'],'name' => $item['title'],'avatar' => $item['photo'],'Quantite' => $item['quantites_totale'],'Stock_Id' => $item['stock_id'],'ColiId' => $item['id']];}, $Stocks)); ?>;
    </script>
    <script src="<?= Cdn_URL_ ?>assets/js/Nouvelle_Ramassage_Stock.js"></script>
</body>
</html>
