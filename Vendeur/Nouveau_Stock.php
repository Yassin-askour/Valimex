<?php
require "Config/config.php";
require 'operations/verify.php';

$sql = "SELECT title, photo, stock_id FROM stock WHERE vendeur_id = ? AND parent_stock_id IS NULL AND statu = 'Valide' ORDER BY title, id";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$Stocks = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/tagify/tagify.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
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
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-6 row-gap-4">
                            <div class="d-flex flex-column justify-content-center">
                                <h4 class="mb-1">Ajouter Stock</h4>
                                <p class="mb-0"></p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <form action="operations/Add/Stock" method="POST" enctype="multipart/form-data">
                                    <div class="card mb-6">
                                        <h5 class="card-header"></h5>
                                        <div class="card-body" style="padding-bottom: 0;">
                                            <div class="d-flex align-items-start align-items-sm-center gap-6">
                                                <img src="<?= Cdn_URL_ ?>assets/img/avatars/product.png" alt="user-avatar" class="d-block w-px-100 h-px-100 rounded" id="uploadedAvatar">
                                                <div class="button-wrapper">
                                                    <label for="upload" class="btn btn-primary me-3 mb-4 waves-effect waves-light" tabindex="0">
                                                        <span class="d-none d-sm-block">Téléverser la photo</span>
                                                        <i class="ti ti-upload d-block d-sm-none"></i>
                                                        <input type="file" id="upload" name="_file1" class="account-file-input" hidden="" accept="image/png, image/jpeg">
                                                    </label>
                                                    <button type="button" class="btn btn-label-secondary account-image-reset mb-4 waves-effect">
                                                        <i class="ti ti-refresh-dot d-block d-sm-none"></i>
                                                        <span class="d-none d-sm-block">Réinitialiser</span>
                                                    </button>
                                                    <div>Formats acceptés : JPG, GIF ou PNG. Taille maximale : 1 Mo</div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="mb-3">
                                                    <label for="select2Icons" class="form-label">Ajouter la quantité à l\'ancien stock</label>
                                                    <select id="select2Icons" name="Stock" class="select2-icons form-select">
                                                        <option value="">Sélectionner le Stock</option>
                                                        <?php foreach ($Stocks as $Stock): ?>
                                                            <option value="<?= $sellerEscape($Stock["stock_id"]) ?>" data-image="<?= Cdn_URL_ ?>doc/Stock/<?= rawurlencode(basename($Stock["photo"])) ?>"><?= $sellerEscape($Stock["title"]) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-6 mb-4">
                                                    <label class="form-label" for="Titre_Stock">Titre de Stock</label>
                                                    <input type="text" class="form-control" id="Titre_Stock" placeholder="Titre de Stock" name="Titre_Stock" aria-label="Titre de Stock" required />
                                                </div>
                                                <div class="col-md-6 mb-4">
                                                    <label class="form-label" for="Quantite">Quantite</label>
                                                    <input type="number" class="form-control" id="Quantite" placeholder="20" name="Quantite" aria-label="Quantite" required />
                                                </div>
                                                <div class="col-md-12 mb-4">
                                                    <div class="">
                                                        <label class="col-sm-3 col-form-label text-sm-start" for="Commentaire" style="width: 100%;">Commentaire</label>
                                                        <textarea id="Commentaire" rows="3" class="form-control" spellcheck="false" name="Commentaire" style="overflow: hidden; overflow-wrap: break-word; resize: none; text-align: start; height: 87px;"></textarea>
                                                    </div>
                                                </div>
                                                <div class="d-flex align-content-center flex-wrap gap-4 justify-content-end">
                                                    <div class="d-flex gap-4">
                                                        <button type="submit" class="btn btn-primary">Ajouter</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </form>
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

    <script src="<?= Cdn_URL_ ?>assets/js/app-ecommerce-product-add.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/pages-account-settings-account.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/forms-selects.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/Nouveau_Stock.js"></script>
</body>
</html>
