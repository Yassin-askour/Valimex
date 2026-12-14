<?php
$title = $receptionTitle ?? 'Réception des colis';
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark"
    data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= parcelText($title) ?> — VALIMEX</title>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css">
    <?php if (!empty($receiptList)): ?>
        <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
        <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css">
    <?php endif; ?>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <?php require __DIR__ . '/Workspace_Head.php'; ?>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/valimex-admin-reception.css">
</head>
<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        <?php require __DIR__ . '/Menu.php'; ?>
        <div class="layout-page">
            <?php require __DIR__ . '/Navbar.php'; ?>
            <div class="content-wrapper">
                <main id="admin-content" class="container-fluid container-p-y flex-grow-1 reception-workspace">
                    <?php require $receptionView; ?>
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
<?php if (!empty($receiptList)): ?>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.js"></script>
<?php endif; ?>
<script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
<script src="<?= Cdn_URL_ ?>assets/js/valimex-admin-reception.js"></script>
</body>
</html>
