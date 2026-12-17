<?php
$parcels = 'List_Colis';
$pickups = 'List_Ramassage';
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
        ['Ramassage', [
            ['Demander un ramassage', [
                ['Colis', 'Nouvelle_Ramassage_Colis'],
                ['Stock', 'Nouvelle_Ramassage_Stock'],
            ]],
            ['Liste des ramassages', [
                ['Tous les ramassages', $pickups],
                ['En attente', $pickups, '', 'En Attente Ramassage'],
                ['En cours', $pickups, '', 'Ramassage En Cour'],
                ['Ramassés', $pickups, '', 'Ramassé'],
                ['En entrepôt', $pickups, '', 'Entrepote'],
                ['Annulés', $pickups, '', 'Annulé'],
            ]],
        ], 'ti-truck-loading'],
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

$isSellerMenuItem = static function (array $item) use (&$isSellerMenuItem, $sellerRoute, $sellerParent, $sellerStatus, $sellerActiveParcelCategory): bool {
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

    $status = $item[3] ?? '';
    return ($target === $sellerRoute && $status === $sellerStatus)
        || ($target === $sellerParent && $status === '');
};

$sellerMenuIndex = 0;
$renderSellerMenu = static function (array $items) use (&$renderSellerMenu, &$sellerMenuIndex, $isSellerMenuItem, $sellerRoute, $sellerEscape): void {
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
                $href = $target;
                if ($category !== null && $category !== 'tous') $href .= '?categorie=' . rawurlencode($category);
                if (!empty($item[3])) $href .= '?statu=' . rawurlencode($item[3]);
                ?>
                <a href="<?= $sellerEscape($href) ?>" class="menu-link<?= $target === 'operations/logout' ? ' seller-menu-exit' : '' ?>" aria-label="<?= $sellerEscape($label) ?>"<?= $current ? ' aria-current="page"' : '' ?>>
                    <?php if ($category === 'livres'): ?>
                        <i class="menu-icon ti <?= $sellerEscape($icon) ?> seller-delivered-icon" aria-hidden="true"><i class="ti ti-check"></i></i>
                    <?php elseif ($icon !== ''): ?>
                        <i class="menu-icon ti <?= $sellerEscape($icon) ?>" aria-hidden="true"></i>
                    <?php endif; ?>
                    <span class="seller-menu-label"><?= $sellerEscape($label) ?></span>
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
