<?php
require_once __DIR__ . '/../../Config/Account.php';
$sellerName = $_SESSION['nom_complet'] ?? '';
$sellerStore = $_SESSION['nom_store'] ?? '';
$sellerAvatar = valimexAccountAvatarUrl($_SESSION['image_profil'] ?? null);
$sellerInitial = mb_strtoupper(mb_substr($sellerStore ?: $sellerName ?: 'V', 0, 1));
$sellerSearch = filter_input(INPUT_GET, 'recherche', FILTER_UNSAFE_RAW);
$sellerSearch = is_string($sellerSearch) ? mb_substr(trim($sellerSearch), 0, 100) : '';
require_once __DIR__ . '/Support_Notifications.php';
try {
    $sellerUnread ??= valimexCanRoute('seller', 'Support') ? sellerUnreadSupport($pdo, (int) $user_id) : null;
} catch (PDOException $error) {
    error_log('VALIMEX seller notifications unavailable: ' . $error->getCode());
    $sellerUnread = null;
}
$sellerUnreadCount = array_sum($sellerUnread ?? []);
?>
<nav class="layout-navbar navbar navbar-expand-xl seller-navbar" id="layout-navbar" aria-label="Barre de l’espace vendeur">
    <div class="seller-navbar-row">
        <div class="layout-menu-toggle seller-drawer-toggle d-xl-none">
            <button type="button" class="btn seller-nav-toggle workspace-icon-button" aria-label="Ouvrir le menu vendeur" aria-controls="layout-menu">
                <i class="ti ti-menu-2" aria-hidden="true"></i>
            </button>
        </div>

        <div class="seller-breadcrumbs" role="navigation" aria-label="Fil d’Ariane">
            <ol>
                <li><a href="dashboard"><i class="ti ti-home" aria-hidden="true"></i> Espace vendeur</a></li>
                <?php if ($sellerParent !== null): ?>
                    <li><a href="<?= $sellerEscape($sellerParent) ?>"><?= $sellerEscape($sellerPages[$sellerParent][0]) ?></a></li>
                <?php elseif ($sellerPageTitle !== $sellerPage[0]): ?>
                    <li><a href="<?= $sellerEscape($sellerRoute) ?>"><?= $sellerEscape($sellerPage[0]) ?></a></li>
                <?php endif; ?>
                <li class="seller-breadcrumb-current" aria-current="page"><?= $sellerEscape($sellerPageTitle) ?></li>
            </ol>
        </div>

        <?php if (valimexCanRoute('seller', 'List_Colis')): ?>
        <form class="seller-global-search" action="List_Colis" method="get" role="search" aria-label="Recherche de colis">
            <button type="submit" class="workspace-icon-button" aria-label="Rechercher"><i class="ti ti-search" aria-hidden="true"></i></button>
            <input type="search" name="recherche" maxlength="100" value="<?= $sellerEscape($sellerSearch) ?>"
                placeholder="Rechercher un colis, une référence, un destinataire…" aria-label="Rechercher un colis, une référence ou un destinataire" required>
        </form>

        <?php endif; ?>
        <div class="seller-navbar-actions">
            <button type="button" hidden class="btn workspace-icon-button" data-seller-theme-toggle aria-label="Mode sombre">
                <i class="ti ti-moon seller-moon" aria-hidden="true"></i>
                <i class="ti ti-sun seller-sun" aria-hidden="true"></i>
            </button>

            <?php if ($sellerUnread !== null): ?>
                <a href="Support" class="btn seller-notifications workspace-icon-button" aria-label="<?= $sellerEscape($sellerUnreadCount ? "Support, $sellerUnreadCount message(s) non lu(s)" : 'Notifications du support') ?>">
                    <i class="ti ti-bell" aria-hidden="true"></i>
                    <?php if ($sellerUnreadCount): ?><span class="seller-unread-dot" aria-hidden="true"></span><?php endif; ?>
                </a>
            <?php endif; ?>

            <div class="dropdown seller-account">
                <button class="btn seller-account-toggle dropdown-toggle hide-arrow" type="button" id="seller-account-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu du compte vendeur">
                    <span class="seller-avatar">
                        <span aria-hidden="true"><?= $sellerEscape($sellerInitial) ?></span>
                        <?php if ($sellerAvatar): ?>
                            <img src="<?= $sellerEscape($sellerAvatar) ?>" alt="" width="34" height="34">
                        <?php endif; ?>
                    </span>
                    <span class="seller-account-text"><strong><?= $sellerEscape($sellerStore ?: 'Compte vendeur') ?></strong></span>
                    <i class="ti ti-chevron-down seller-account-chevron" aria-hidden="true"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="seller-account-toggle">
                    <li><div class="dropdown-header text-wrap">
                        <strong class="d-block"><?= $sellerEscape($sellerName ?: $sellerStore) ?></strong>
                        <span>Vendeur</span>
                    </div></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= Vendeur_URL_ ?>Parametre_Account"><i class="ti ti-user" aria-hidden="true"></i> Mon compte</a></li>
                    <li><a class="dropdown-item" href="<?= Vendeur_URL_ ?>Parametre_Account#mot-de-passe"><i class="ti ti-shield-lock" aria-hidden="true"></i> Sécurité</a></li>
                    <?php if (valimexCanRoute('seller', 'Parametre_Paiement')): ?><li><a class="dropdown-item" href="Parametre_Paiement"><i class="ti ti-credit-card" aria-hidden="true"></i> Paiement</a></li><?php endif; ?>
                    <?php if (valimexCanRoute('seller', 'Support')): ?><li><a class="dropdown-item" href="Support"><i class="ti ti-help-circle" aria-hidden="true"></i> Support</a></li><?php endif; ?>
                    <li><hr class="dropdown-divider"></li>
                    <?php if (valimexVendorViewing()): ?>
                        <li><button type="submit" form="vendor-view-end" class="dropdown-item seller-account-exit"><i class="ti ti-logout" aria-hidden="true"></i> Se déconnecter</button></li>
                    <?php else: ?>
                        <li><a class="dropdown-item seller-account-exit" href="operations/logout"><i class="ti ti-logout" aria-hidden="true"></i> Se déconnecter</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</nav>

<?php if (valimexVendorViewing()): ?>
    <div class="alert alert-info py-2 seller-page-feedback d-flex flex-wrap gap-2 justify-content-between align-items-center" id="vendor-view-banner" aria-label="Session vendeur temporaire">
        <small><strong>Compte vendeur ouvert par l’administration</strong><?php
            $actor = $GLOBALS['valimex_vendor_view']['admin_name'] ?? '';
            if ($actor !== ''): ?> · <?= $sellerEscape($actor) ?><?php endif; ?></small>
        <form method="post" action="<?= $sellerEscape(Vendeur_URL_ . 'operations/Leave_Admin_View') ?>" class="m-0" id="vendor-view-end">
            <?= valimexFormTokenField('leave-admin-vendor-view') ?>
            <button type="submit" class="btn btn-sm btn-outline-primary">Retour à l’administration et fermer la session vendeur</button>
        </form>
    </div>
    <script src="<?= $sellerEscape(Cdn_URL_ . 'assets/js/seller-impersonation.js') ?>"
        data-view-token="<?= $sellerEscape(valimexFormToken('vendor-view-action')) ?>"></script>
<?php endif; ?>

<header class="seller-page-heading<?= $sellerRoute === 'dashboard' ? ' seller-dashboard-heading' : '' ?>">
    <?php if (isset($dashboardToolbar)): ?>
        <div>
            <h1 id="seller-workspace-title" tabindex="-1">Bonjour, <?= $sellerEscape($sellerStore ?: $sellerName ?: 'et bienvenue') ?></h1>
            <p>Vue d’ensemble de vos expéditions.</p>
        </div>
        <?php $dashboardToolbar(); ?>
    <?php else: ?>
        <h1 id="seller-workspace-title" tabindex="-1"><?= $sellerEscape($sellerPageTitle) ?></h1>
        <?php if (isset($parcelEntryToolbar)) $parcelEntryToolbar(); ?>
    <?php endif; ?>
</header>
<?php if (!empty($message)): ?>
    <div class="seller-flash alert <?= $sellerEscape($_classList ?? 'alert-info') ?> alert-dismissible seller-page-feedback pe-12" role="<?= ($_classList ?? '') === 'alert-success' ? 'status' : 'alert' ?>">
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer le message"></button>
    </div>
<?php endif; ?>

