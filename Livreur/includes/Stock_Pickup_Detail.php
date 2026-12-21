<?php
require_once __DIR__ . '/../../Config/Stock_Movements.php';
$items = stockPickupLines($pdo, $Ramassage);
$active = in_array($Ramassage['statu'], ['En Attente Ramassage', 'Ramassage En Cour', 'Reporté', 'Ramassage Reporté'], true);
$quantityForm = $active && $items;
?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark"
    data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ramassage de stock — VALIMEX</title>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css">
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <?php require __DIR__ . '/Workspace_Head.php'; ?>
</head>
<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php require __DIR__ . '/Menu.php'; ?>
            <div class="layout-page">
                <?php require __DIR__ . '/Navbar.php'; ?>
                <div class="content-wrapper">
                    <main class="container-fluid container-p-y">
                        <section class="card mb-3">
                            <div class="card-body">
                                <h2 class="h5">Stock du ramassage <?= parcelText($Ramassage['ramassage_id']) ?></h2>
                                <p><?= parcelText($Ramassage['vendeur_name'] . ' · '
                                    . html_entity_decode($Ramassage['vendeur_adresse'] . ', ' . $Ramassage['vendeur_ville'], ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?></p>
                                <p><span class="badge bg-label-primary"><?= parcelText($Ramassage['statu']) ?></span>
                                    <a class="ms-2" href="<?= Livreur_URL_ ?>Ramassage_Stock">Retour à la liste</a></p>
                                <?php if ($quantityForm): ?>
                                    <p>Indiquez les quantités effectivement remises. Les unités manquantes resteront chez le vendeur.</p>
                                    <form action="<?= Livreur_URL_ ?>operations/Modifier/Ramassage_Statut" method="post" enctype="multipart/form-data">
                                    <?= valimexFormTokenField('courier-stock-pickup') ?>
                                    <input type="hidden" name="id" value="<?= (int) $Ramassage['id'] ?>">
                                    <input type="hidden" name="statu" value="Ramassé">
                                <?php endif; ?>
                                <?php if (!$items): ?><p>Aucun produit enregistré pour ce ramassage.</p><?php endif; ?>
                                <ul class="list-group mb-3">
                                    <?php foreach ($items as $item): ?>
                                        <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-3">
                                            <div><strong><?= parcelText($item['title']) ?></strong>
                                                <div><?= parcelText($item['item_reference']) ?> · <?= (int) $item['requested'] ?> demandée(s)</div>
                                                <?php if ($Ramassage['statu'] === 'Ramassé'): ?><small><?= (int) $item['quantites_totale'] ?> ramassée(s)</small><?php endif; ?>
                                            </div>
                                            <?php if ($quantityForm && $item['product_id'] !== null): ?>
                                                <div><label class="form-label" for="collected-<?= (int) $item['id'] ?>">Quantité ramassée</label>
                                                    <input class="form-control" name="collected[<?= (int) $item['id'] ?>]" id="collected-<?= (int) $item['id'] ?>"
                                                        type="number" min="0" max="<?= (int) $item['requested'] ?>" value="<?= (int) $item['requested'] ?>" required>
                                                </div>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php if ($quantityForm): ?>
                                    <div class="mb-3"><label class="form-label" for="stock-proof">Photo de confirmation</label>
                                        <input class="form-control" type="file" id="stock-proof" name="_file1" accept="image/jpeg,image/png" required>
                                    </div>
                                    <div class="mb-3"><label class="form-label" for="stock-courier-note">Commentaire</label>
                                        <textarea class="form-control" name="Commentaire" id="stock-courier-note" rows="2"></textarea>
                                    </div>
                                    <button class="btn btn-primary" type="submit">Confirmer le ramassage</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </section>
                    </main>
                    <?php require __DIR__ . '/Footer.php'; ?>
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
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
</body>
</html>
