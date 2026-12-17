<?php
require "Config/config.php";
require 'operations/verify.php';

// التعديل: statut بلاصة statu
$statut = "En Attente";

// التعديل: قراءة من expeditions بـ الكولونات الجداد (tracking_code, statut)
$sql = "SELECT id, title, photo, client_ville, tracking_code 
        FROM active_expeditions
        WHERE vendeur_id = :vendeur_id AND statut = :statut 
        ORDER BY id DESC";
        
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':vendeur_id', $user_id, PDO::PARAM_INT);
$stmt->bindParam(':statut', $statut);
$stmt->execute();
$Colis = $stmt->fetchAll(PDO::FETCH_ASSOC);

$Villes = valimexCityCatalog($pdo);

?>
<!doctype html>
<html lang="fr" class="valimex-seller light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/flag-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/tagify/tagify.css " />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />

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
                                <h4 class="mb-1">Nouvelle demande de ramassage</h4>
                                <p class="mb-0"></p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <div class="card mb-6">
                                    <h5 class="card-header"></h5>
                                    <div class="card-body">
                                        <form action="operations/Add/Ramassage_Colis" method="POST">
                                            <div class="row">
                                                <div class="col-12 mb-4">
                                                    <label for="TagifyUserList" class="form-label">Colis List</label>
                                                    <input id="TagifyUserList" name="Colis_List" class="form-control" placeholder="Choisir Colis" required />
                                                </div>
                                                <div class="mb-4 col-md-6">
                                                    <label for="Select_Ville" class="form-label">Ville/Quartier du ramassage</label>
                                                    <select id="Select_Ville" name="ville" class="selectpicker w-100" data-style="btn-default" data-live-search="true" data-live-search-normalize="true" required>
                                                        <option value="">Sélectionnez Ville</option>
                                                        <?php foreach ($Villes as $Ville): ?>
                                                            <?php $savedCity = (string) ($_SESSION['ville'] ?? ''); ?>
                                                            <option data-tokens="<?= parcelText(implode(' ', $Ville['search_names'])) ?>" value="<?= (int) $Ville['id'] ?>" <?= $savedCity === (string) $Ville['id'] || $savedCity === $Ville['name'] ? 'selected' : '' ?>>
                                                                <?= htmlspecialchars($Ville['city_label'], ENT_QUOTES, 'UTF-8') ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>

                                                <div class="col-md-6 mb-4">
                                                    <label class="form-label" for="Adresse">Adresse</button> </label>
                                                    <input type="text" class="form-control" id="Adresse" placeholder="Adresse" name="Adresse" value="<?= $_SESSION['adresse'] ?? '' ?>" required />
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
        const usersList = <?php echo json_encode(array_map(function ($item) {
                                // التعديل هنا: قرينا tracking_code ولكن سميناها ColiId باش نضمنو الجافاسكريبت يبقى خدام
                                return [
                                    'value' => $item['id'], 
                                    'name' => $item['title'], 
                                    'avatar' => $item['photo'], 
                                    'ville' => $item['client_ville'], 
                                    'ColiId' => $item['tracking_code']
                                ];
                            }, $Colis)); ?>;
        window.CDN_URL = "<?= Cdn_URL_ ?>";
    </script>
    <script src="<?= Cdn_URL_ ?>assets/js/Nouvelle_Ramassage_Colis.js"></script>
</body>

</html>
