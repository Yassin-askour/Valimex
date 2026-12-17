<?php
$adminMenu = [
    '' => [
        ['Tableau de bord', 'ti-layout-dashboard', 'dashboard'],
    ],
    'Opérations' => [
        ['Colis', 'ti-package', [
            'Colis_Info' => 'Suivi d’un colis',
            'Liste_Colis' => 'Liste des colis',
            'Archive_Colis' => 'Archive Colis',
            'Ajouter_Colis' => 'Ajouter un colis',
            'import_Colis' => 'Importer des colis',
        ]],
        ['Imports', 'ti-file-spreadsheet', [
            'Liste_Excel' => 'Lots Excel',
            'Import_CasaTawsil' => 'Casa Tawsil',
            'Import_Speedelex' => 'Speedelex',
            'Import_VioExpress' => 'Vio Express',
        ]],
        ['Ramassages', 'ti-truck', 'Liste_Bon_Ramassage'],
        ['Réceptions', 'ti-building-warehouse', 'Reception'],
        ['Bons d’envoi', 'ti-send', [
            'Ajouter_Bon_Envoie' => 'Créer un bon d’envoi',
            'Liste_Bon_Envoie' => 'Liste des bons d’envoi',
            'vide' => 'Bons d’envoi du jour',
        ]],
        ['Distribution', 'ti-route', [
            'Ajouter_Bon_Distribution' => 'Créer un bon de distribution',
            'Liste_Bon_Distribution' => 'Bons de distribution',
        ]],
        ['Retours', 'ti-arrow-back-up', [
            'Ajouter_Bon_Retour' => 'Créer un bon de retour',
            'Liste_Bon_Retour_Pour_Livreur' => 'Retours livreurs',
            'Liste_Bon_Retour_Pour_Vendeur' => 'Retours vendeurs',
        ]],
        ['Vérification livreur', 'ti-user-check', 'Verification_Lireur'],
        ['Retour livreur', 'ti-package-off', 'Retoure_Lireur'],
        ['Bons de vérification', 'ti-file-check', 'Liste_Bon_Verification'],
    ],
    'Finances' => [
        ['Paiements', 'ti-wallet', [
            'Ajouter_Bon_Paiement' => 'Créer un bon de paiement',
            'Liste_Bon_Paiement_Pour_Livreur' => 'Paiements livreurs',
            'Liste_Bon_Paiement_Pour_Vendeur' => 'Paiements vendeurs',
        ]],
    ],
    'Comptes et assistance' => [
        ['Mon compte', 'ti-user', 'Parametre_Account'],
        ['Support', 'ti-headset', 'Support'],
        ['Vendeurs', 'ti-building-store', 'Vendeurs'],
        ['Livreurs', 'ti-motorbike', [
            'Livreurs' => 'Liste des livreurs',
            'Ajouter_Livreur' => 'Ajouter un livreur',
        ]],
        ['Utilisateurs', 'ti-users-group', 'Utilisateurs'],
    ],
    'Configuration' => [
        ['Zones et villes', 'ti-map', [
            'Ajouter_Zone' => 'Ajouter une zone',
            'Liste_Zones' => 'Liste des zones',
            'Ajouter_Ville' => 'Ajouter une ville',
            'Liste_Villes' => 'Liste des villes',
        ]],
        ['Paramètres', 'ti-settings', ['Hubs' => 'Hubs']],
    ],
];
if (valimexManagedAccess('admin')) {
    foreach ($adminMenu as $group => $items) {
        $adminMenu[$group] = [];
        foreach ($items as [$label, $icon, $target]) {
            if (is_array($target)) {
                $targets = array_filter($target, static fn ($route) => valimexCanRoute('admin', $route), ARRAY_FILTER_USE_KEY);
                if ($targets) $adminMenu[$group][] = [$label, $icon, $targets];
            } elseif (valimexCanRoute('admin', $target)) {
                $adminMenu[$group][] = [$label, $icon, $target];
            }
        }
    }
    $adminMenu = array_filter($adminMenu);
}
$adminRoute = pathinfo($_SERVER['SCRIPT_NAME'] ?? '', PATHINFO_FILENAME);
$adminChildPages = [
    'Liste_Colis2' => ['Liste_Colis', 'Liste des colis'],
    'Modifier_Colis' => ['Liste_Colis', 'Modifier le colis'],
    'Modifier_Multi_Colis' => ['Liste_Excel', 'Modifier le lot'],
    'Details_Vendeur' => ['Vendeurs', 'Détail du vendeur'],
    'Modifier_Vendeur' => ['Vendeurs', 'Modifier le vendeur'],
    'Detail_Livreur' => ['Livreurs', 'Détail du livreur'],
    'Modifier_Livreur' => ['Livreurs', 'Modifier le livreur'],
    'Ajouter_Bon_Ramassage' => ['Liste_Bon_Ramassage', 'Ajouter un bon de ramassage'],
    'Voir_Ramassage' => ['Liste_Bon_Ramassage', 'Détail du ramassage'],
    'Reception' => ['Reception', 'Réception des colis', 'Réceptions'],
    'Liste_Bon_Reception' => ['Reception', 'Bons de réception', 'Réceptions'],
    'Bon_Distribution' => ['Liste_Bon_Distribution', 'Détail du bon de distribution'],
    'Liste_Bon_Livraison' => ['Liste_Bon_Distribution', 'Liste des bons de livraison'],
    'Ajouter_Bon_Livraison' => ['Liste_Bon_Distribution', 'Ajouter un bon de livraison'],
    'Details_Bon_Livreur' => ['Liste_Bon_Distribution', 'Détail du bon livreur'],
    'Bon_Retour_Livreur' => ['Liste_Bon_Retour_Pour_Livreur', 'Détail du retour livreur'],
    'Bon_Retour_Vendeur' => ['Liste_Bon_Retour_Pour_Vendeur', 'Détail du retour vendeur'],
];
$adminActiveRoute = $adminChildPages[$adminRoute][0] ?? $adminRoute;
$adminParcelMenuIcons = [
    'Colis_Info' => 'ti-list-search',
    'Liste_Colis' => 'ti-list-details',
    'Archive_Colis' => 'ti-archive',
    'Ajouter_Colis' => 'ti-square-plus',
    'import_Colis' => 'ti-package-export',
];
$adminPageTitle = $adminChildPages[$adminRoute][1] ?? 'Espace admin';
$adminParentTitle = $adminChildPages[$adminRoute][2] ?? null;
foreach ($adminMenu as $adminItems) {
    foreach ($adminItems as [$label, $icon, $target]) {
        if (is_array($target) && isset($target[$adminActiveRoute])) {
            $adminParentTitle = $label;
            $adminPageTitle = $adminChildPages[$adminRoute][1] ?? $target[$adminActiveRoute];
        } elseif ($target === $adminActiveRoute) {
            $adminPageTitle = $adminChildPages[$adminRoute][1] ?? $label;
        }
    }
}
?>
<a class="admin-skip" href="#admin-content">Aller au contenu</a>
<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme admin-menu" aria-label="Menu administrateur">
    <div class="app-brand admin-menu-brand">
        <a href="<?= Admin_URL_ ?>dashboard" class="app-brand-link" aria-label="VALIMEX · Tableau de bord" data-admin-tooltip>
            <span class="admin-wordmark"><img src="<?= Cdn_URL_ ?>assets/img/valimex-wordmark-transparent.png" width="1254" height="1254" alt="VALIMEX"></span>
            <span class="admin-brand-symbol" aria-hidden="true"><img src="<?= Cdn_URL_ ?>assets/img/valimex-wordmark-transparent.png" width="1254" height="1254" alt=""></span>
        </a>
        <button class="admin-icon-button admin-menu-toggle" type="button" aria-controls="layout-menu" aria-expanded="true" aria-label="Réduire le menu" data-admin-tooltip>
            <i class="ti ti-layout-sidebar-left-collapse" aria-hidden="true"></i>
        </button>
    </div>
    <ul class="menu-inner">
        <?php $adminGroup = 0; foreach ($adminMenu as $groupLabel => $adminItems): ?>
            <?php if ($groupLabel !== ''): ?>
                <li class="menu-header"><span><?= parcelText($groupLabel) ?></span></li>
            <?php endif; ?>
            <?php foreach ($adminItems as [$label, $icon, $target]): ?>
                <?php if (is_string($target)): ?>
                    <li class="menu-item<?= $target === $adminActiveRoute ? ' active' : '' ?>">
                        <a href="<?= Admin_URL_ . $target ?>" class="menu-link" aria-label="<?= parcelText($label) ?>"<?= $target === $adminRoute ? ' aria-current="page"' : '' ?>>
                            <i class="menu-icon ti <?= $icon ?>" aria-hidden="true"></i><span><?= parcelText($label) ?></span>
                        </a>
                    </li>
                <?php else: ?>
                    <?php $isOpen = isset($target[$adminActiveRoute]); $groupId = 'admin-menu-group-' . ++$adminGroup; ?>
                    <li class="menu-item<?= $isOpen ? ' open admin-menu-current' : '' ?>">
                        <a href="#<?= $groupId ?>" class="menu-link menu-toggle" role="button" aria-label="<?= parcelText($label) ?>" aria-controls="<?= $groupId ?>" aria-expanded="<?= $isOpen ? 'true' : 'false' ?>">
                            <i class="menu-icon ti <?= $icon ?>" aria-hidden="true"></i><span><?= parcelText($label) ?></span>
                            <i class="ti ti-chevron-down admin-menu-chevron" aria-hidden="true"></i>
                        </a>
                        <ul class="menu-sub" id="<?= $groupId ?>">
                            <?php foreach ($target as $link => $text): ?>
                                <li class="menu-item<?= $link === $adminActiveRoute ? ' active' : '' ?>">
                                    <?php if ($link === 'vide' && !is_file(__DIR__ . '/../vide.php')): ?>
                                        <span class="menu-link admin-unavailable" aria-disabled="true"><?= parcelText($text) ?></span>
                                    <?php else: ?>
                                        <a href="<?= Admin_URL_ . $link ?>" class="menu-link"<?= $link === $adminRoute
                                            ? ' aria-current="page"' : ($link === $adminActiveRoute ? ' aria-current="location"' : '') ?>>
                                            <?php if (isset($adminParcelMenuIcons[$link])): ?><i class="ti <?= $adminParcelMenuIcons[$link] ?>" aria-hidden="true"></i><?php endif; ?>
                                            <?= parcelText($text) ?>
                                        </a>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </ul>
</aside>
