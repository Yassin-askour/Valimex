<div class="modal fade" id="seller-parcel-archive-modal" tabindex="-1" aria-hidden="true"
    aria-labelledby="seller-parcel-archive-title" aria-describedby="seller-parcel-archive-description">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="<?= Vendeur_URL_ ?>operations/Modifier/Parcel_Archive">
            <?= valimexFormTokenField('seller-parcel-archive') ?>
            <input type="hidden" name="expedition_id">
            <input type="hidden" name="archive_action">
            <div class="modal-header">
                <h2 class="modal-title h5" id="seller-parcel-archive-title">Archiver ce colis ?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="fw-semibold" data-seller-archive-reference></p>
                <p id="seller-parcel-archive-description" class="mb-0"></p>
                <div class="alert alert-danger mt-3 mb-0" data-seller-archive-error role="alert" hidden></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">Archiver</button>
            </div>
        </form>
    </div>
</div>
