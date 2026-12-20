<?php
$courierPage = pathinfo(basename($_SERVER['SCRIPT_FILENAME'] ?? ''), PATHINFO_FILENAME);
$courierManaged = valimexManagedAccess('courier');
$courierDispatch = ($_SESSION['type'] ?? '') === 'Ramasser';
$courierGroups = [
    '' => ['dashboard' => ['Tableau de bord', 'ti-home']],
    'Opérations' => ['Liste_Colis' => ['Colis', 'ti-package']],
    'Documents' => [],
    'Compte' => [],
];
if ($courierManaged) {
    $courierGroups['Opérations']['Ramassage_Colis'] = ['Ramassages', 'ti-truck'];
    $courierGroups['Documents']['Bons_Paiement'] = ['Bons de paiement', 'ti-wallet'];
} else {
    $courierGroups['Opérations'] += [
        'Ramassage' => ['Ramassage', 'ti-truck', [
            'Ramassage_Colis' => ['Colis', 'ti-box'], 'Ramassage_Stock' => ['Stock', 'ti-building-warehouse'],
        ]],
        'Retoure_Lireur' => ['Retours livreur', 'ti-arrow-back-up'],
        'Demandes_Retour' => ['Demandes de retour', 'ti-package-import'],
    ];
    $courierGroups['Documents'] = [
        'Bons_Livraison' => ['Bons de livraison', 'ti-clipboard-text'],
        'Bons_Verification' => ['Bons de vérification', 'ti-file-check'],
        'Bons_Paiement' => ['Bons de paiement', 'ti-wallet'],
        'Bons_Retour' => ['Bons de retour', 'ti-file-invoice'],
    ];
    if ($courierDispatch) {
        $courierGroups['Documents']['Liste_Bon_Retour_Pour_Livreur'] = ['Bons de retour pour livreur', 'ti-file-export'];
        $courierGroups['Opérations'] += [
            'Reception_Menu' => ['Réception', 'ti-package-import', [
                'Ajouter_Bon_Reception' => ['Ajouter un bon', 'ti-plus'], 'Liste_Bon_Reception' => ['Bons de réception', 'ti-list-details'],
            ]],
            'Distribution_Menu' => ['Distribution', 'ti-route', [
                'Ajouter_Bon_Distribution' => ['Ajouter un bon', 'ti-plus'], 'Liste_Bon_Distribution' => ['Bons de distribution', 'ti-list-details'],
            ]],
        ];
    }
    $courierGroups['Compte']['Equipe'] = ['Mon équipe', 'ti-users', [
        'Ajouter_Membre' => ['Ajouter un membre', 'ti-user-plus'],
        'Equipe_Membres' => ['Membres de l’équipe', 'ti-users'],
        'Ajouter_Bons_Livraison' => ['Ajouter un bon de livraison', 'ti-plus'],
        'List_Bons_Livraison' => ['Bons de livraison de l’équipe', 'ti-clipboard-text'],
        'Eqiuep_Bons_Paiement' => ['Bons de paiement de l’équipe', 'ti-wallet'],
    ]];
}
$courierGroups['Compte']['Parametre_Account'] = ['Mon compte', 'ti-user'];

[$courierActive, $courierDetailTitle] = match ($courierPage) {
    'Detail_Commande' => ['Liste_Colis', 'Détail du colis'],
    'Detail_Ramassage' => [($Ramassage['type'] ?? '') === 'Stock' ? 'Ramassage_Stock' : 'Ramassage_Colis', 'Détail du ramassage'],
    'Detail_Sous_Livreur' => ['Equipe_Membres', 'Détail du membre'],
    'Affectation' => ['Ajouter_Bons_Livraison', 'Affectation des colis'],
    'Modifier_bon_payment' => ['Eqiuep_Bons_Paiement', 'Détail du paiement'],
    'Reception' => ['Liste_Bon_Reception', 'Détail de la réception'],
    'Bon_Distribution' => ['Liste_Bon_Distribution', 'Détail de la distribution'],
    'Verification_Lireur' => ['Bons_Verification', 'Vérification du livreur'],
    'Details_Bon_Retour_Livreur' => ['Liste_Bon_Retour_Pour_Livreur', 'Détail du bon de retour'],
    'Parametre_Paiement' => ['Parametre_Account', 'Coordonnées bancaires'],
    default => [$courierPage, ''],
};
$courierPageTitle = 'Espace livreur';
$courierParentTitle = '';
$courierMenu = [];
foreach ($courierGroups as $courierSection => $courierItems) {
    foreach ($courierItems as $courierKey => $courierItem) {
        [$courierLabel, $courierIcon] = $courierItem;
        $courierChildren = $courierItem[2] ?? null;
        if ($courierChildren !== null) {
            $courierChildren = array_filter($courierChildren, static fn ($route) => valimexCanRoute('courier', $route), ARRAY_FILTER_USE_KEY);
            if (!$courierChildren) continue;
            if (isset($courierChildren[$courierActive])) {
                $courierParentTitle = $courierLabel;
                $courierPageTitle = $courierDetailTitle ?: $courierChildren[$courierActive][0];
            }
        } else {
            if (!valimexCanRoute('courier', $courierKey)) continue;
            if ($courierActive === $courierKey) $courierPageTitle = $courierDetailTitle ?: $courierLabel;
        }
        $courierMenu[$courierSection][$courierKey] = [$courierLabel, $courierIcon, $courierChildren];
    }
}
?>
<a class="admin-skip" href="#livreur-content">Aller au contenu</a>
<aside id="layout-menu" class="layout-menu menu-vertical menu admin-menu" aria-label="Navigation livreur">
    <div class="app-brand admin-menu-brand">
        <a href="<?= parcelText(Livreur_URL_) ?>dashboard" class="app-brand-link" aria-label="VALIMEX, tableau de bord livreur">
            <span class="admin-wordmark"><img src="<?= parcelText(Cdn_URL_) ?>assets/img/valimex-wordmark-transparent.png" width="1254" height="1254" alt="VALIMEX"></span>
            <span class="admin-brand-symbol" aria-hidden="true"></span>
        </a>
        <button type="button" class="admin-icon-button admin-menu-toggle" aria-label="Réduire le menu" aria-controls="layout-menu" aria-expanded="true"><i class="ti ti-layout-sidebar-left-collapse" aria-hidden="true"></i></button>
    </div>
    <ul class="menu-inner">
        <?php foreach ($courierMenu as $courierSection => $courierItems): ?>
            <?php if ($courierSection !== ''): ?><li class="menu-header"><span><?= parcelText($courierSection) ?></span></li><?php endif; ?>
            <?php foreach ($courierItems as $courierKey => [$courierLabel, $courierIcon, $courierChildren]): ?>
                <?php if ($courierChildren === null): ?>
                    <li class="menu-item<?= $courierActive === $courierKey ? ' active' : '' ?>">
                        <a class="menu-link" href="<?= parcelText(Livreur_URL_ . $courierKey) ?>" aria-label="<?= parcelText($courierLabel) ?>"<?= $courierActive === $courierKey ? ' aria-current="page"' : '' ?>>
                            <i class="menu-icon ti <?= $courierIcon ?>" aria-hidden="true"></i><span><?= parcelText($courierLabel) ?></span>
                        </a>
                    </li>
                <?php else: $courierOpen = isset($courierChildren[$courierActive]); $courierMenuId = 'courier-menu-' . $courierKey; ?>
                    <li class="menu-item<?= $courierOpen ? ' open admin-menu-current' : '' ?>">
                        <a class="menu-link menu-toggle" href="#<?= $courierMenuId ?>" role="button" aria-label="<?= parcelText($courierLabel) ?>" aria-controls="<?= $courierMenuId ?>" aria-expanded="<?= $courierOpen ? 'true' : 'false' ?>">
                            <i class="menu-icon ti <?= $courierIcon ?>" aria-hidden="true"></i><span><?= parcelText($courierLabel) ?></span><i class="ti ti-chevron-down admin-menu-chevron" aria-hidden="true"></i>
                        </a>
                        <ul class="menu-sub" id="<?= $courierMenuId ?>">
                            <?php foreach ($courierChildren as $courierRoute => [$courierChildLabel, $courierChildIcon]): ?>
                                <li class="menu-item<?= $courierRoute === $courierActive ? ' active' : '' ?>">
                                    <a class="menu-link" href="<?= parcelText(Livreur_URL_ . $courierRoute) ?>"<?= $courierRoute === $courierActive ? ' aria-current="page"' : '' ?>>
                                        <i class="ti <?= $courierChildIcon ?>" aria-hidden="true"></i><span><?= parcelText($courierChildLabel) ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </ul>
</aside>
