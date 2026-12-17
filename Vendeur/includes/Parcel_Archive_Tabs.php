<nav class="seller-parcels-actions" aria-label="Affichage des colis">
    <a class="btn <?= $sellerArchiveView ? 'btn-outline-primary' : 'btn-label-primary' ?>" href="<?= Vendeur_URL_ ?>List_Colis"
        <?= $sellerArchiveView ? '' : 'aria-current="page"' ?>>Colis actifs</a>
    <a class="btn <?= $sellerArchiveView ? 'btn-label-primary' : 'btn-outline-primary' ?>" href="<?= Vendeur_URL_ ?>List_Colis?archived=1"
        <?= $sellerArchiveView ? 'aria-current="page"' : '' ?>><i class="ti ti-archive me-1" aria-hidden="true"></i>Colis archivés</a>
</nav>
