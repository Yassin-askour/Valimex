<?php
$workspacePortal = valimexAccessPortal($workspaceRole);
$workspaceDir = dirname(__DIR__) . '/' . $workspacePortal . '/includes/';
$workspaceTheme = match ($workspaceRole) {
    'admin' => 'valimex-admin', 'seller' => 'valimex-seller', 'courier' => 'valimex-courier',
};
ob_start();
?>
<!doctype html>
<html lang="fr" dir="ltr" class="<?= $workspaceTheme ?> light-style layout-compact layout-menu-fixed"
    data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-<?= $workspaceRole === 'courier' ? 'courier' : 'starter' ?>" data-style="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php if ($workspaceRole !== 'seller'): ?><title><?= parcelText($workspaceTitle) ?> — VALIMEX</title><?php endif; ?>
    <?php require_once __DIR__ . '/Favicon_Head.php'; ?>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css">
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js<?= $workspaceRole === 'courier' ? '?v=2' : '' ?>"></script>
    <?php require $workspaceDir . 'Workspace_Head.php'; ?>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/valimex-users.css">
    <?php if (isset($workspaceStylesheet)): ?><link rel="stylesheet" href="<?= Cdn_URL_ . $workspaceStylesheet ?>"><?php endif; ?>
    <?php if (isset($workspaceScript)): ?><script defer src="<?= Cdn_URL_ . $workspaceScript ?>"></script><?php endif; ?>
</head>
<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        <?php require $workspaceDir . 'Menu.php'; ?>
        <div class="layout-page">
            <?php require $workspaceDir . 'Navbar.php'; ?>
            <main class="container-fluid account-directory" id="<?= match ($workspaceRole) { 'seller' => 'seller-main', 'courier' => 'livreur-content', default => 'admin-content' } ?>">
                <?php if ($workspaceRole !== 'seller'): ?><h1><?= parcelText($workspaceTitle) ?></h1><?php endif; ?>
                <?php require $workspaceView; ?>
            </main>
            <?php require $workspaceDir . 'Footer.php'; ?>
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
</body>
</html>
<?php ob_end_flush(); ?>
