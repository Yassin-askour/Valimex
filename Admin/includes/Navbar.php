<?php
require_once __DIR__ . '/../../Config/Account.php';
$adminAvatar = valimexAccountAvatarUrl($_SESSION['profile_image'] ?? null);
$adminName = (string) ($_SESSION['name'] ?? 'Administration');
$adminInitial = mb_strtoupper(mb_substr(trim($adminName), 0, 1)) ?: 'A';
?>
<header class="layout-navbar navbar navbar-expand-xl admin-navbar" id="layout-navbar">
    <div class="admin-navbar-row" id="navbar-collapse">
        <button class="admin-icon-button admin-drawer-toggle" type="button" aria-label="Ouvrir le menu" aria-controls="layout-menu" aria-expanded="false" data-admin-tooltip>
            <i class="ti ti-menu-2" aria-hidden="true"></i>
        </button>
        <nav class="admin-breadcrumb" aria-label="Fil d’Ariane">
            <a href="<?= Admin_URL_ ?>dashboard"><i class="ti ti-home" aria-hidden="true"></i> Administration</a>
            <?php if ($adminParentTitle): ?>
                <i class="ti ti-chevron-right" aria-hidden="true"></i><span><?= parcelText($adminParentTitle) ?></span>
            <?php endif; ?>
            <i class="ti ti-chevron-right" aria-hidden="true"></i><strong aria-current="page"><?= parcelText($adminPageTitle) ?></strong>
        </nav>
        <?php if (valimexCanRoute('admin', 'Colis_Info')): ?>
        <form class="admin-search" role="search" action="<?= Admin_URL_ ?>Colis_Info" method="get">
            <label class="visually-hidden" for="admin-tracking-search">Rechercher par code de suivi</label>
            <input type="search" id="admin-tracking-search" name="id" placeholder="Code de suivi du colis" required maxlength="100" autocomplete="off">
            <button class="admin-icon-button" type="submit" aria-label="Rechercher le colis" data-admin-tooltip><i class="ti ti-search" aria-hidden="true"></i></button>
        </form>
        <?php endif; ?>
        <div class="admin-navbar-actions">
            <?php if (valimexCanRoute('admin', 'Support')): ?>
            <div class="dropdown">
                <button class="admin-icon-button" type="button" id="admin-notifications-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications" data-admin-tooltip>
                    <i class="ti ti-bell" aria-hidden="true"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end admin-notifications" aria-labelledby="admin-notifications-toggle">
                    <li><span class="dropdown-header">Notifications</span></li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2" href="<?= Admin_URL_ ?>Support">
                            <i class="ti ti-headset" aria-hidden="true"></i>
                            Réclamations et support
                            <?php if (isset($openTickets)): ?>
                                <span class="badge bg-label-warning admin-notice-count"><span class="visually-hidden">Réclamations ouvertes </span><?= (int) $openTickets ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                </ul>
            </div>
            <?php endif; ?>
            <button class="admin-icon-button" type="button" data-admin-theme aria-label="Mode sombre" aria-pressed="false" data-admin-tooltip hidden>
                <i class="ti ti-moon" aria-hidden="true"></i>
            </button>
            <div class="dropdown dropdown-user">
                <button class="admin-profile dropdown-toggle hide-arrow" type="button" id="admin-account-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu du compte" data-admin-tooltip>
                    <span class="admin-profile-avatar" aria-hidden="true">
                        <?php if ($adminAvatar): ?><img src="<?= parcelText($adminAvatar) ?>" class="w-100 h-100 object-fit-cover rounded-circle" width="34" height="34" alt="">
                        <?php else: ?><?= parcelText($adminInitial) ?><?php endif; ?>
                    </span>
                    <span class="admin-profile-name"><?= parcelText($adminName) ?></span>
                    <i class="ti ti-chevron-down" aria-hidden="true"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="admin-account-toggle">
                    <li class="admin-profile-details"><strong><?= parcelText($adminName) ?></strong><span>Administration</span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= Admin_URL_ ?>Parametre_Account"><i class="ti ti-user me-2" aria-hidden="true"></i>Mon compte</a></li>
                    <?php if (valimexCanRoute('admin', 'Liste_Villes')): ?>
                    <li><a class="dropdown-item" href="<?= Admin_URL_ ?>Liste_Villes"><i class="ti ti-map me-2" aria-hidden="true"></i>Zones et Villes</a></li>
                    <?php endif; ?>
                    <li><a class="dropdown-item text-danger" href="<?= Admin_URL_ ?>operations/logout"><i class="ti ti-logout me-2" aria-hidden="true"></i>Se déconnecter</a></li>
                </ul>
            </div>
        </div>
    </div>
</header>
<?php if (!empty($message)): ?>
    <ul class="alertPhp admin-flash navbar-nav">
        <li><div class="alert <?= parcelText($_classList) ?> alert-dismissible mb-0" role="alert">
            <?= $message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div></li>
    </ul>
<?php endif; ?>
<ul class="admin-flash navbar-nav d-none" id="JsAlert">
    <li class="nav-item"><div class="alert alert-dismissible mb-0" role="alert">
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
    </div></li>
</ul>
