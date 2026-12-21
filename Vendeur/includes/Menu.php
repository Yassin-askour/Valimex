<?php
$parcels = 'List_Colis';
require_once __DIR__ . '/Parcel_Pickup.php';
$pickupRoute = 'Nouvelle_Ramassage_Colis';
$pickupCounts = valimexCanRoute('seller', $pickupRoute)
    ? sellerPickupCounts($pdo, (int) $user_id, $pickupView ?? null) : ['eligible' => 0, 'stockEligible' => 0];
$pickupLabels = [];
if ($pickupCounts['eligible']) $pickupLabels[] = $pickupCounts['eligible'] . ' colis éligible(s)';
if ($pickupCounts['stockEligible']) $pickupLabels[] = $pickupCounts['stockEligible'] . ' unité(s) de stock en attente';
$stock = 'List_Stock';
$parcelLinks = [];
foreach (sellerParcelCategories() as $category => [$label, $icon]) {
    $parcelLinks[] = [$label, $parcels, $icon, 'category' => $category];
}

$sellerMenu = [
    '' => [
        ['Tableau de bord', 'dashboard', 'ti-layout-dashboard'],
    ],
    'Opérations' => [
        ['Ajouter un colis', 'Nouvelle_Colis', 'ti-package-export'],
        ['Liste des colis', $parcelLinks, 'ti-package'],
        ['VALIMEX Excel', [
            ['Importer un fichier', 'Importer_Colis'],
            ['Créer un lot', 'Multi_Colis'],
            ['Lots Excel', 'Multi_Colis_List'],
        ], 'ti-file-spreadsheet'],
        ['Demande de ramassage', $pickupRoute, 'ti-truck-loading'],
        ['Liste des ramassages', 'List_Ramassage', 'ti-list-details'],
        ['Gestion de stock', [
            ['Ajouter du stock', 'Nouveau_Stock'],
            ['Liste des stocks', [
                ['Tous les stocks', $stock],
                ['En attente', $stock, '', 'En Attente'],
                ['Validés', $stock, '', 'Valide'],
                ['Stocks morts', $stock, '', 'Mort'],
            ]],
        ], 'ti-stack-3'],
        ['Gestion des paiements', [
            ['Demandes de paiement', 'Demande_Paiement'],
            ['Liste des factures', 'Liste_Factures'],
        ], 'ti-wallet'],
    ],
    'Compte et assistance' => [
        ['Documentation', 'Documentation', 'ti-book-2'],
        ['Support', 'Support', 'ti-message-circle-question'],
        ['Mon compte', 'Parametre_Account', 'ti-user'],
        ['Paramètres de paiement', 'Parametre_Paiement', 'ti-settings'],
        ['Se déconnecter', 'operations/logout', 'ti-logout'],
    ],
];

if (valimexManagedAccess('seller')) {
    $visibleItem = static function (array $item) use (&$visibleItem): ?array {
        if (is_array($item[1])) {
            $item[1] = array_values(array_filter(array_map($visibleItem, $item[1])));
            return $item[1] ? $item : null;
        }
        return valimexCanRoute('seller', $item[1]) ? $item : null;
    };
    $sellerMenu = array_filter(array_map(static fn ($items) => array_values(array_filter(array_map($visibleItem, $items))), $sellerMenu));
}

$isSellerMenuItem = static function (array $item) use (&$isSellerMenuItem, $sellerRoute, $sellerParent, $sellerStatus, $sellerActiveParcelCategory, $pickupRoute): bool {
    $target = $item[1];
    if (is_array($target)) {
        foreach ($target as $child) {
            if ($isSellerMenuItem($child)) {
                return true;
            }
        }
        return false;
    }
    if (isset($item['category'])) {
        return ($target === $sellerRoute && $item['category'] === $sellerActiveParcelCategory)
            || ($target === $sellerParent && $item['category'] === 'tous');
    }
    if ($target === $pickupRoute) {
        return in_array($sellerRoute, [$pickupRoute, 'Detail_Ramassage'], true);
    }
    if ($target === 'List_Ramassage') {
        return $sellerRoute === $target;
    }

    $status = $item[3] ?? '';
    if ($target === 'List_Stock') {
        $menuStockStatus = in_array($sellerStatus, ['En Attente', 'Valide', 'Mort'], true) ? $sellerStatus : '';
        return $sellerRoute === $target && $status === $menuStockStatus;
    }
    return ($target === $sellerRoute && $status === $sellerStatus)
        || ($target === $sellerParent && $status === '');
};

$sellerMenuIndex = 0;
$renderSellerMenu = static function (array $items) use (&$renderSellerMenu, &$sellerMenuIndex, $isSellerMenuItem, $sellerRoute, $sellerEscape, $pickupRoute, $pickupCounts, $pickupLabels): void {
    foreach ($items as $item):
        [$label, $target] = $item;
        $icon = $item[2] ?? '';
        $category = $item['category'] ?? null;
        $selected = $isSellerMenuItem($item);
        $hasChildren = is_array($target);
        $current = !$hasChildren && $target === $sellerRoute && $selected;
        ?>
        <li class="menu-item<?= $selected ? ($hasChildren ? ' open seller-menu-current' : ' active') : '' ?>">
            <?php if ($hasChildren): $menuId = 'seller-menu-section-' . ++$sellerMenuIndex; ?>
                <a href="#<?= $menuId ?>" class="menu-link menu-toggle" role="button" aria-label="<?= $sellerEscape($label) ?>" aria-controls="<?= $menuId ?>" aria-expanded="<?= $selected ? 'true' : 'false' ?>">
                    <?php if ($icon !== ''): ?><i class="menu-icon ti <?= $sellerEscape($icon) ?>" aria-hidden="true"></i><?php endif; ?>
                    <span class="seller-menu-label"><?= $sellerEscape($label) ?></span>
                    <i class="ti ti-chevron-down seller-menu-chevron" aria-hidden="true"></i>
                </a>
                <ul class="menu-sub" id="<?= $menuId ?>"><?php $renderSellerMenu($target); ?></ul>
            <?php else:
                $href = in_array($target, [$pickupRoute, 'List_Ramassage'], true) ? Vendeur_URL_ . $target : $target;
                if ($category !== null && $category !== 'tous') $href .= '?categorie=' . rawurlencode($category);
                if (!empty($item[3])) $href .= '?statu=' . rawurlencode($item[3]);
                ?>
                <a href="<?= $sellerEscape($href) ?>" class="menu-link<?= $target === 'operations/logout' ? ' seller-menu-exit' : '' ?><?= $target === $pickupRoute ? ' seller-pickup-link' : '' ?>" aria-label="<?= $sellerEscape($label) ?>"<?= $current ? ' aria-current="page"' : '' ?><?= $target === $pickupRoute && $pickupLabels ? ' aria-describedby="seller-pickup-count-description"' : '' ?>>
                    <?php if ($category === 'livres'): ?>
                        <i class="menu-icon ti <?= $sellerEscape($icon) ?> seller-delivered-icon" aria-hidden="true"><i class="ti ti-check"></i></i>
                    <?php elseif ($icon !== ''): ?>
                        <i class="menu-icon ti <?= $sellerEscape($icon) ?>" aria-hidden="true"></i>
                    <?php endif; ?>
                    <?php if ($target === $pickupRoute): ?>
                        <span class="seller-pickup-label-group">
                            <span class="seller-menu-label"><?= $sellerEscape($label) ?></span>
                            <span class="seller-pickup-badges" aria-hidden="true">
                                <span class="seller-pickup-badge" data-seller-pickup-count="eligible" <?= $pickupCounts['eligible'] ? '' : 'hidden' ?>>
                                    <i class="ti ti-package" aria-hidden="true"></i> Colis <b><?= number_format($pickupCounts['eligible'], 0, ',', ' ') ?></b>
                                </span>
                                <span class="seller-pickup-badge" data-seller-pickup-count="stockEligible" <?= $pickupCounts['stockEligible'] ? '' : 'hidden' ?>>
                                    <i class="ti ti-building-warehouse" aria-hidden="true"></i> Stock <b><?= number_format($pickupCounts['stockEligible'], 0, ',', ' ') ?></b>
                                </span>
                            </span>
                            <span class="visually-hidden" id="seller-pickup-count-description"><?= $sellerEscape(implode(' · ', $pickupLabels)) ?></span>
                        </span>
                    <?php else: ?>
                        <span class="seller-menu-label"><?= $sellerEscape($label) ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
        </li>
        <?php
    endforeach;
};
?>
<a class="seller-skip" href="#seller-workspace-title">Aller au contenu</a>
<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme seller-menu" aria-label="Navigation vendeur">
    <div class="app-brand seller-menu-brand">
        <a href="dashboard" class="app-brand-link" aria-label="VALIMEX — Tableau de bord">
            <span class="seller-wordmark"><img src="<?= Cdn_URL_ ?>assets/img/valimex-seller-brand.png" width="1254" height="1254" alt="VALIMEX"></span>
            <span class="seller-wordmark-symbol" aria-hidden="true"></span>
        </a>
        <button type="button" class="layout-menu-toggle menu-link seller-menu-toggle" aria-label="Réduire ou fermer le menu vendeur" aria-controls="layout-menu">
            <i class="ti ti-layout-sidebar-left-collapse seller-menu-collapse d-none d-xl-block" aria-hidden="true"></i>
            <i class="ti ti-layout-sidebar-left-expand seller-menu-expand" aria-hidden="true"></i>
            <i class="ti ti-x d-xl-none" aria-hidden="true"></i>
        </button>
    </div>
    <ul class="menu-inner">
        <?php foreach ($sellerMenu as $group => $items): ?>
            <?php if ($group !== ''): ?><li class="menu-header"><span><?= $sellerEscape($group) ?></span></li><?php endif; ?>
            <?php $renderSellerMenu($items); ?>
        <?php endforeach; ?>
    </ul>
</aside>
