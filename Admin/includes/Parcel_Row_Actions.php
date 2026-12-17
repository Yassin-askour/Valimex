<?php
$tracking = parcelText($Coli['tracking_code']);
$urlTracking = rawurlencode($Coli['tracking_code']);
$menuId = 'admin-parcel-menu-' . (int) $Coli['id'];
ob_start();
?>
<div class="seller-parcel-row-actions">
    <button type="button" class="btn btn-icon btn-text-secondary rounded-pill seller-parcel-menu-trigger"
        data-seller-parcel-menu-toggle aria-label="Actions du colis <?= $tracking ?>"
        aria-haspopup="menu" aria-expanded="false" aria-controls="<?= $menuId ?>">
        <i class="ti ti-dots-vertical" aria-hidden="true"></i>
    </button>
    <div id="<?= $menuId ?>" class="seller-parcel-menu" role="menu" aria-label="Actions du colis <?= $tracking ?>" hidden>
        <a class="seller-parcel-menu-item" role="menuitem" href="Colis_Info?id=<?= $urlTracking ?>" target="_blank" rel="noopener">
            <i class="ti ti-file-description" aria-hidden="true"></i> Voir les détails
        </a>
        <button class="seller-parcel-menu-item" type="button" role="menuitem" data-bs-toggle="modal" data-bs-target="#editUser2"
            data-seller-parcel-action="admin-history" data-id="<?= $tracking ?>">
            <i class="ti ti-history" aria-hidden="true"></i> Suivi du colis
        </button>
        <a class="seller-parcel-menu-item" role="menuitem" href="Modifier_Colis?id=<?= $urlTracking ?>">
            <i class="ti ti-pencil" aria-hidden="true"></i> Modifier
        </a>
        <div class="seller-parcel-menu-group" role="group" aria-label="Imprimer">
            <div class="seller-parcel-menu-label" aria-hidden="true">Imprimer</div>
            <?php foreach (['Etiquette_A4' => 'A4', 'Etiquette_10cm' => '10 × 7 cm', 'Etiquette_Carre' => '10 × 10 cm'] as $format => $label): ?>
                <a class="seller-parcel-menu-item" role="menuitem" href="<?= Cdn_URL_ ?>PDF/<?= $format ?>?id=<?= $urlTracking ?>"
                    target="_blank" rel="noopener"><i class="ti ti-printer" aria-hidden="true"></i> Étiquette <?= $label ?></a>
            <?php endforeach; ?>
        </div>
        <?php if ($canArchive): ?>
            <button class="seller-parcel-menu-item text-danger" type="button" role="menuitem" data-seller-parcel-archive="archive"
                data-parcel-id="<?= (int) $Coli['id'] ?>" data-parcel-code="<?= $tracking ?>">
                <i class="ti ti-archive" aria-hidden="true"></i> Supprimer
            </button>
        <?php endif; ?>
    </div>
</div>
<?php $actionHTML = ob_get_clean();
