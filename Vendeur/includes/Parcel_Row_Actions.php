<?php
$code = $Expedition['tracking_code'];
$reference = parcelText($code);
$menuId = 'seller-parcel-menu-' . (int) $Expedition['id'];
ob_start();
?>
<div class="seller-parcel-row-actions">
    <button type="button" class="btn btn-icon btn-text-secondary rounded-pill seller-parcel-menu-trigger"
        data-seller-parcel-menu-toggle aria-label="Actions du colis <?= $reference ?>"
        aria-haspopup="menu" aria-expanded="false" aria-controls="<?= $menuId ?>">
        <i class="ti ti-dots-vertical ti-md" aria-hidden="true"></i>
    </button>
    <div id="<?= $menuId ?>" class="seller-parcel-menu" role="menu" aria-label="Actions du colis <?= $reference ?>" hidden>
        <a class="seller-parcel-menu-item" role="menuitem" href="Detail_Commande?id=<?= rawurlencode($code) ?>">
            <i class="ti ti-file-description" aria-hidden="true"></i> Voir les détails
        </a>
        <button type="button" class="seller-parcel-menu-item btn-historique" role="menuitem"
            data-bs-toggle="modal" data-bs-target="#editUser2" data-id="<?= $reference ?>">
            <i class="ti ti-history" aria-hidden="true"></i> Suivi du colis
        </button>
        <div class="seller-parcel-menu-group" role="group" aria-label="Imprimer">
            <div class="seller-parcel-menu-label" aria-hidden="true">Imprimer</div>
            <?php foreach (['Etiquette_A4' => 'A4', 'Etiquette_10cm' => '10 × 7 cm', 'Etiquette_Carre' => '10 × 10 cm'] as $format => $label): ?>
                <a class="seller-parcel-menu-item" role="menuitem" aria-label="Imprimer une étiquette <?= $label ?>"
                    href="<?= parcelText(valimexSellerLabelUrl($format, ['id' => $code])) ?>" target="_blank" rel="noopener">
                    <i class="ti ti-printer" aria-hidden="true"></i> Étiquette <?= $label ?>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="seller-parcel-menu-group" role="group" aria-label="Gestion du colis">
            <?php if ($Expedition['statut'] === 'Brouillon'): ?>
                <button type="button" class="seller-parcel-menu-item" role="menuitem" data-seller-parcel-action="register" data-id="<?= $reference ?>">
                    <i class="ti ti-check" aria-hidden="true"></i> Enregistrer
                </button>
            <?php endif; ?>
            <?php if (in_array($Expedition['statut'], ['Brouillon', 'En Attente Ramassage', 'En Attente'], true)): ?>
                <a class="seller-parcel-menu-item" role="menuitem" href="Modifier_Colis?id=<?= rawurlencode($code) ?>">
                    <i class="ti ti-pencil" aria-hidden="true"></i> Modifier
                </a>
            <?php endif; ?>
            <?php if ($Expedition['statut'] === 'Retour Entrepot'): ?>
                <button type="button" class="seller-parcel-menu-item" role="menuitem" data-seller-parcel-action="request-return" data-id="<?= $reference ?>">
                    <i class="ti ti-arrow-back-up" aria-hidden="true"></i> Demander un retour
                </button>
                <button type="button" class="seller-parcel-menu-item Relancer" role="menuitem" data-id="<?= $reference ?>"
                    data-bs-toggle="modal" data-bs-target="#Relancer">
                    <i class="ti ti-refresh" aria-hidden="true"></i> Relancer
                </button>
            <?php elseif ($Expedition['statut'] === 'Demande Retour'): ?>
                <button type="button" class="seller-parcel-menu-item" role="menuitem" data-seller-parcel-action="confirm-return" data-id="<?= $reference ?>">
                    <i class="ti ti-package" aria-hidden="true"></i> Confirmer le retour
                </button>
            <?php endif; ?>
            <button type="button" class="seller-parcel-menu-item Ajouter_Commentaire" role="menuitem"
                data-id="<?= $reference ?>" data-bs-toggle="modal" data-bs-target="#Ajouter_Commentaire">
                <i class="ti ti-message" aria-hidden="true"></i> Ajouter un commentaire
            </button>
            <?php if ($canArchive): ?>
                <button type="button" class="seller-parcel-menu-item seller-parcel-menu-accent" role="menuitem"
                    data-seller-parcel-archive="<?= $archived ? 'restore' : 'archive' ?>"
                    data-parcel-id="<?= (int) $Expedition['id'] ?>" data-parcel-code="<?= $reference ?>">
                    <i class="ti ti-<?= $archived ? 'arrow-back-up' : 'archive' ?>" aria-hidden="true"></i>
                    <?= $archived ? 'Restaurer' : 'Archiver' ?>
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php $rowActions = ob_get_clean();
