<?php
require_once __DIR__ . '/../../Config/Account.php';
$courierName = (string) ($_SESSION['name'] ?? '');
$courierInitial = mb_strtoupper(mb_substr(trim($courierName), 0, 1)) ?: 'L';
$courierRole = match ($_SESSION['type'] ?? '') {
    'Ramasser' => 'Ramasseur', 'Sous Livreur' => 'Sous-livreur', default => 'Livreur',
};
$courierAvatar = valimexAccountAvatarUrl($_SESSION['profile_image'] ?? null);
?>
<header class="layout-navbar navbar navbar-expand-xl admin-navbar" id="layout-navbar">
    <div class="admin-navbar-row" id="navbar-collapse">
        <button class="admin-icon-button admin-drawer-toggle" type="button" aria-label="Ouvrir le menu" aria-controls="layout-menu" aria-expanded="false" data-admin-tooltip><i class="ti ti-menu-2" aria-hidden="true"></i></button>
        <nav class="admin-breadcrumb" aria-label="Fil d’Ariane">
            <a href="<?= parcelText(Livreur_URL_) ?>dashboard"><i class="ti ti-home" aria-hidden="true"></i> Espace livreur</a>
            <?php if ($courierParentTitle): ?><i class="ti ti-chevron-right" aria-hidden="true"></i><span><?= parcelText($courierParentTitle) ?></span><?php endif; ?>
            <i class="ti ti-chevron-right" aria-hidden="true"></i><strong aria-current="page"><?= parcelText($courierPageTitle) ?></strong>
        </nav>
        <div class="admin-navbar-actions">
            <button class="admin-icon-button" type="button" data-admin-theme aria-label="Mode sombre" aria-pressed="false" data-admin-tooltip hidden><i class="ti ti-moon" aria-hidden="true"></i></button>
            <div class="dropdown dropdown-user">
                <button type="button" class="admin-profile dropdown-toggle hide-arrow" id="courier-account-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu du compte livreur">
                    <span class="admin-profile-avatar" aria-hidden="true">
                        <?php if ($courierAvatar): ?><img src="<?= parcelText($courierAvatar) ?>" class="w-100 h-100 object-fit-cover rounded-circle" width="38" height="38" alt="">
                        <?php else: ?><?= parcelText($courierInitial) ?><?php endif; ?>
                    </span>
                    <span class="admin-profile-name"><?= parcelText($courierName ?: 'Mon compte') ?></span><i class="ti ti-chevron-down" aria-hidden="true"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="courier-account-toggle">
                    <li class="admin-profile-details"><strong><?= parcelText($courierName) ?></strong><span><?= parcelText($courierRole) ?></span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= parcelText(Livreur_URL_) ?>Parametre_Account"><i class="ti ti-user me-2" aria-hidden="true"></i>Mon compte</a></li>
                    <li><a class="dropdown-item text-danger" href="<?= parcelText(Livreur_URL_) ?>operations/logout"><i class="ti ti-logout me-2" aria-hidden="true"></i>Se déconnecter</a></li>
                </ul>
            </div>
        </div>
    </div>
</header>
<?php if (!empty($message)): ?>
    <div class="admin-flash"><div class="alert <?= parcelText($_classList ?: 'alert-info') ?> alert-dismissible mb-0" role="alert">
        <?= $message ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer le message"></button>
    </div></div>
<?php endif; ?>
