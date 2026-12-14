<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
    <div class="app-brand demo px-2 py-4">
        <a href="dashboard" class="app-brand-link py-4" aria-label="Tableau de bord livreur">
            <?php if (($accountRole ?? null) === 'courier' || valimexManagedAccess('courier')): ?>
                <span class="app-brand-text account-courier-brand"><img src="<?= Cdn_URL_ ?>assets/img/valimex-wordmark-transparent.png" alt="VALIMEX" width="1254" height="1254"></span>
            <?php else: ?>
                <span class="app-brand-logo demo w-px-50 h-px-50"><img class="w-100" src="<?= Cdn_URL_ ?>assets/img/favicon/favicon.png" alt=""></span>
                <span class="app-brand-text demo menu-text fw-bold"><img src="<?= Cdn_URL_ ?>assets/img/logomenu.png" alt="" style="width: 160px;"></span>
            <?php endif; ?>
        </a>
        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
            <i class="ti menu-toggle-icon d-none d-xl-block align-middle"></i>
            <i class="ti ti-x d-block d-xl-none ti-md align-middle"></i>
        </a>
    </div>
    <div class="menu-inner-shadow"></div>
    <ul class="menu-inner py-1">
        <?php if (valimexManagedAccess('courier')): ?>
            <?php foreach (['dashboard' => ['Tableau de bord', 'ti-home'], 'Liste_Colis' => ['Colis', 'ti-package'],
                'Ramassage_Colis' => ['Ramassages', 'ti-truck'], 'Bons_Paiement' => ['Paiements', 'ti-wallet'],
                'Parametre_Account' => ['Mon compte', 'ti-user']]
                as $route => [$label, $icon]): if (!valimexCanRoute('courier', $route)) continue; ?>
                <li class="menu-item<?= $lastSegment === $route ? ' active' : '' ?>">
                    <a href="<?= Livreur_URL_ . $route ?>" class="menu-link"<?= $lastSegment === $route ? ' aria-current="page"' : '' ?>>
                        <i class="menu-icon ti <?= $icon ?>" aria-hidden="true"></i><span><?= parcelText($label) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        <?php else: ?>

        <!-- Page -->
        <!-- Dashboard ----------------------------------------------------------------------------------------------------------------------------------------------------->
        <li class="menu-item <?php if ($lastSegment === "dashboard") echo "active"; ?>">
            <a href="dashboard" class="menu-link">
                <i class="menu-icon tf-icons tf-icons ti ti-home"></i>
                <div data-i18n="Page 1">Dashboard</div>
            </a>
        </li>
        <!-- Colis ----------------------------------------------------------------------------------------------------------------------------------------------------->
        <li class="menu-item <?php if ($lastSegment === "Liste_Colis") echo "active"; ?>">
            <a href="Liste_Colis" class="menu-link">
                <i class="menu-icon tf-icons ti ti-box"></i>
                <div data-i18n="Page 1">Colis</div>
            </a>
        </li>
        <!-- Bons d'envoie ----------------------------------------------------------------------------------------------------------------------------------------------------->
        <li class="menu-item <?php if ($lastSegment === "Bons_Livraison") echo "active"; ?>">
            <a href="Bons_Livraison" class="menu-link">
                <i class="menu-icon tf-icons ti ti-clipboard-text"></i>
                <div data-i18n="Page 1">Bons Livraison</div>
            </a>
        </li>
        <!-- Bons de Vérification ----------------------------------------------------------------------------------------------------------------------------------------------------->
        <li class="menu-item <?php if ($lastSegment === "Bons_Verification") echo "active"; ?>">
            <a href="Bons_Verification" class="menu-link">
                <i class="menu-icon tf-icons ti ti-file-invoice"></i>
                <div data-i18n="Page 1">Bons de Vérification</div>
            </a>
        </li>
        <!-- Bons de Paiement ----------------------------------------------------------------------------------------------------------------------------------------------------->
        <li class="menu-item <?php if ($lastSegment === "Bons_Paiement") echo "active"; ?>">
            <a href="Bons_Paiement" class="menu-link">
                <i class="menu-icon tf-icons ti ti-file-dollar"></i>
                <div data-i18n="Page 1">Bons de Paiement</div>
            </a>
        </li>
        <!-- Bons de Retour ----------------------------------------------------------------------------------------------------------------------------------------------------->
        <li class="menu-item <?php if ($lastSegment === "Bons_Retour") echo "active"; ?>">
            <a href="Bons_Retour" class="menu-link">
                <i class="menu-icon tf-icons ti ti-file-isr"></i>
                <div data-i18n="Page 1">Bons de Retour</div>
            </a>
        </li>
        <li class="menu-item <?php if ($lastSegment === "Retoure_Lireur") echo "active"; ?>">
            <a href="Retoure_Lireur" class="menu-link">
                <i class="menu-icon tf-icons ti ti-file-invoice"></i>
                <div data-i18n="Page 1">Retoure Livreur</div>
            </a>
        </li>
        <?php if ($_SESSION['type'] == "Ramasser") : ?>
            <li class="menu-item <?php if ($lastSegment === "Liste_Bon_Retour_Pour_Livreur") echo "active"; ?>">
                <a href="Liste_Bon_Retour_Pour_Livreur" class="menu-link">
                    <i class="menu-icon tf-icons ti ti-file-isr"></i>
                    <div data-i18n="Page 1">Bons de Retour Pour Livreur</div>
                </a>
            </li>
            <li class="menu-item <?php if ($lastSegment === "Ajouter_Bon_Reception" || $lastSegment === "Liste_Bon_Reception") echo "open"; ?>">
                <a href="javascript:void(0)" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons ti ti-package-export"></i>
                    <div>Reception</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item <?php if ($lastSegment === "Ajouter_Bon_Reception") echo "active"; ?>">
                        <a href="Ajouter_Bon_Reception" class="menu-link">
                            <div>Ajouter Bon Reception</div>
                        </a>
                    </li>
                    <li class="menu-item <?php if ($lastSegment === "Liste_Bon_Reception") echo "active"; ?>">
                        <a href="Liste_Bon_Reception" class="menu-link">
                            <div>Liste Bon Reception</div>
                        </a>
                    </li>
                </ul>
            </li>
            <li class="menu-item <?php if ($lastSegment === "Ajouter_Bon_Distribution" || $lastSegment === "Liste_Bon_Distribution") echo "open"; ?>">
                <a href="javascript:void(0)" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons ti ti-text-scan-2"></i>
                    <div>Bon de Distribution</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item <?php if ($lastSegment === "Ajouter_Bon_Distribution") echo "active"; ?>">
                        <a href="Ajouter_Bon_Distribution" class="menu-link">
                            <div>Ajouter Bon de Distribution</div>
                        </a>
                    </li>
                    <li class="menu-item <?php if ($lastSegment === "Liste_Bon_Distribution") echo "active"; ?>">
                        <a href="Liste_Bon_Distribution" class="menu-link">
                            <div>Liste Bons de Distribution</div>
                        </a>
                    </li>
                </ul>
            </li>
        <?php endif; ?>
        <!-- Ramassage ----------------------------------------------------------------------------------------------------------------------------------------------------->
        <li class="menu-item <?php if ($lastSegment === "Ramassage_Colis" || $lastSegment === "Ramassage_Stock") echo "open"; ?>">
            <a href="javascript:void(0)" class="menu-link menu-toggle">
                <i class="menu-icon tf-icons ti ti-database-import"></i>
                <div>Ramassage</div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item <?php if ($lastSegment === "Ramassage_Colis") echo "active"; ?>">
                    <a href="Ramassage_Colis" class="menu-link">
                        <div>Colis</div>
                    </a>
                </li>
                <li class="menu-item <?php if ($lastSegment === "Ramassage_Stock") echo "active"; ?>">
                    <a href="Ramassage_Stock" class="menu-link">
                        <div>Stock</div>
                    </a>
                </li>
            </ul>
        </li>
        <!-- Demandes de Retour ----------------------------------------------------------------------------------------------------------------------------------------------------->
        <li class="menu-item <?php if ($lastSegment === "Demandes_Retour") echo "active"; ?>">
            <a href="Demandes_Retour" class="menu-link">
                <i class="menu-icon tf-icons ti ti-package-import"></i>
                <div data-i18n="Page 1">Demandes de Retour</div>
            </a>
        </li>
        <!-- Mon Equipe ----------------------------------------------------------------------------------------------------------------------------------------------------->
        <li class="menu-item <?php if ($lastSegment === "Ajouter_Membre" || $lastSegment === "Equipe_Membres" || $lastSegment === "Affectation" || $lastSegment === "Ajouter_Bons_Livraison" || $lastSegment === "List_Bons_Livraison" || $lastSegment ===  "Eqiuep_Bons_Paiement" || $lastSegment === "Detail_Sous_Livreur") echo "open"; ?>">
            <a href="javascript:void(0)" class="menu-link menu-toggle">
                <i class="menu-icon tf-icons ti ti-users"></i>
                <div>Mon Equipe</div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item <?php if ($lastSegment === "Ajouter_Membre") echo "active"; ?>">
                    <a href="Ajouter_Membre" class="menu-link">
                        <div>Ajouter un Membre</div>
                    </a>
                </li>
                <li class="menu-item <?php if ($lastSegment === "Equipe_Membres") echo "active"; ?>">
                    <a href="Equipe_Membres" class="menu-link">
                        <div>Membres de l'équipe</div>
                    </a>
                </li>
                <li class="menu-item <?php if ($lastSegment === "Ajouter_Bons_Livraison") echo "active"; ?>">
                    <a href="Ajouter_Bons_Livraison" class="menu-link">
                        <div>Ajouter Bon de Livraison</div>
                    </a>
                </li>
                <li class="menu-item <?php if ($lastSegment === "List_Bons_Livraison") echo "active"; ?>">
                    <a href="List_Bons_Livraison" class="menu-link">
                        <div>List des Bon Livraison</div>
                    </a>
                </li>
                <li class="menu-item <?php if ($lastSegment === "Eqiuep_Bons_Paiement") echo "active"; ?>">
                    <a href="Eqiuep_Bons_Paiement" class="menu-link">
                        <div>List des Bons Paiement</div>
                    </a>
                </li>
            </ul>
        </li>
        <!-- Parametres ----------------------------------------------------------------------------------------------------------------------------------------------------->
        <li class="menu-item <?php if ($lastSegment === "Parametre_Account" || $lastSegment === "Parametre_Security" || $lastSegment === "Parametre_Paiement") echo "active"; ?>">
            <a href="<?= Livreur_URL_ ?>Parametre_Account" class="menu-link" <?= $lastSegment === "Parametre_Account" ? 'aria-current="page"' : '' ?>>
                <i class="menu-icon tf-icons ti ti-user" aria-hidden="true"></i>
                <div>Mon compte</div>
            </a>
        </li>
        <?php endif; ?>
    </ul>
</aside>
