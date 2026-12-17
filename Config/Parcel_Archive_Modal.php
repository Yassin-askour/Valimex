<?php foreach ($archiveModalActions as $modalAction):
    [$title, $description, $label, $style, $endpoint] = match ($modalAction) {
        'archive' => ['Supprimer le colis ?', 'Le colis disparaîtra des listes actives. Un administrateur pourra le retrouver et le restaurer dans « Archive Colis ».', 'Supprimer', 'btn-danger',
            $archiveModalRole === 'seller' ? Vendeur_URL_ . 'operations/Modifier/Parcel_Archive' : Admin_URL_ . 'operations/Edit/Archive_Colis'],
        'restore' => ['Restaurer le colis ?', 'Le colis reviendra dans les listes actives avec son statut actuel et tout son historique.', 'Restaurer', 'btn-primary', Admin_URL_ . 'operations/Edit/Restore_Parcel'],
        'delete' => ['Supprimer définitivement le colis ?', 'Le colis et son historique de suivi seront effacés définitivement. Cette action est irréversible.', 'Supprimer définitivement', 'btn-danger', Admin_URL_ . 'operations/Delete/Purge_Parcel'],
    };
    $modalId = 'parcel-archive-' . $modalAction;
    ?>
    <div class="modal fade" id="<?= $modalId ?>" tabindex="-1" aria-hidden="true" data-parcel-archive-dialog
        aria-labelledby="<?= $modalId ?>-title" aria-describedby="<?= $modalId ?>-description">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content" method="post" action="<?= $endpoint ?>">
                <?= valimexFormTokenField($archiveModalRole . '-parcel-' . $modalAction) ?>
                <input type="hidden" name="expedition_id">
                <input type="hidden" name="parcel_source" value="expeditions">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="<?= $modalId ?>-title"><?= $title ?></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <p class="fw-semibold text-break" data-seller-archive-reference></p>
                    <p id="<?= $modalId ?>-description"><?= $description ?></p>
                    <?php if ($modalAction === 'delete'): ?>
                        <label class="form-label" for="parcel-delete-confirmation">Saisissez la référence affichée ci-dessus</label>
                        <input class="form-control" id="parcel-delete-confirmation" name="confirmation" type="text"
                            required maxlength="255" autocomplete="off" spellcheck="false">
                    <?php endif; ?>
                    <div class="alert alert-danger mt-3 mb-0" data-seller-archive-error role="alert" hidden></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn <?= $style ?>"><?= $label ?></button>
                </div>
            </form>
        </div>
    </div>
<?php endforeach; ?>
