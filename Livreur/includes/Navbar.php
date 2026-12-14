<?php
require_once __DIR__ . '/../../Config/Account.php';
$courierName = (string) ($_SESSION['name'] ?? '');
$courierInitial = mb_strtoupper(mb_substr(trim($courierName), 0, 1)) ?: 'L';
$courierRole = match ($_SESSION['type'] ?? '') {
    'Ramasser' => 'Ramasseur',
    'Sous Livreur' => 'Sous-livreur',
    default => 'Livreur',
};
$courierAvatar = valimexAccountAvatarUrl($_SESSION['profile_image'] ?? null);
?>
<nav class="layout-navbar navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme container-fluid" id="layout-navbar" aria-label="Barre de l’espace livreur">
    <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
        <button class="btn px-0 me-xl-4" type="button" aria-label="Ouvrir le menu livreur" aria-controls="layout-menu">
            <i class="ti ti-menu-2 ti-md" aria-hidden="true"></i>
        </button>
    </div>
    <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
        <?php if (!empty($message)): ?>
            <div class="alert <?= parcelText($_classList ?? 'alert-info') ?> alert-dismissible mb-0" role="alert">
                <?= $message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer le message"></button>
            </div>
        <?php endif; ?>
        <div class="dropdown dropdown-user ms-auto">
            <button type="button" class="btn dropdown-toggle hide-arrow p-1 d-flex align-items-center gap-2"
                id="courier-account-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu du compte livreur">
                <span class="avatar" aria-hidden="true">
                    <?php if ($courierAvatar): ?>
                        <img src="<?= parcelText($courierAvatar) ?>" class="rounded-circle object-fit-cover" width="38" height="38" alt="">
                    <?php else: ?>
                        <span class="avatar-initial rounded-circle bg-label-primary"><?= parcelText($courierInitial) ?></span>
                    <?php endif; ?>
                </span>
                <span class="d-none d-md-inline"><?= parcelText($courierName ?: 'Mon compte') ?></span>
                <i class="ti ti-chevron-down" aria-hidden="true"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="courier-account-toggle">
                <li><div class="dropdown-header text-wrap">
                    <strong class="d-block"><?= parcelText($courierName) ?></strong>
                    <span><?= parcelText($courierRole) ?></span>
                </div></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= Livreur_URL_ ?>Parametre_Account"><i class="ti ti-user me-2" aria-hidden="true"></i>Mon compte</a></li>
                <li><a class="dropdown-item text-danger" href="<?= Livreur_URL_ ?>operations/logout"><i class="ti ti-logout me-2" aria-hidden="true"></i>Se déconnecter</a></li>
            </ul>
        </div>
    </div>
</nav>
