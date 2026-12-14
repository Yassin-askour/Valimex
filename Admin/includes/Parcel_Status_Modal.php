<?php $pickerRole = $parcelPickerRole ?? 'admin'; ?>
<div class="modal fade parcel-picker" id="change__statu" tabindex="-1" aria-labelledby="adminParcelStatusTitle" aria-hidden="true"
    data-options-url="operations/Get/Parcel_Status_Actions.php" data-picker-role="<?= $pickerRole ?>">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="statusForm" action="<?= $pickerRole === 'courier' ? 'operations/Modifier' : 'operations/Edit' ?>/Colis_Statut"
            method="post" enctype="multipart/form-data">
            <?= valimexFormTokenField($pickerRole . '-parcel-outcome') ?>
            <input type="hidden" name="id">
            <input type="hidden" name="status_version">
            <header class="modal-header">
                <div class="parcel-picker-heading">
                    <span class="parcel-picker-heading-icon" aria-hidden="true"><i class="ti ti-package"></i></span>
                    <div>
                        <h2 class="modal-title" id="adminParcelStatusTitle">Changer le statut du colis</h2>
                        <p class="parcel-picker-tracking" data-parcel-tracking hidden></p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </header>

            <div class="modal-body">
                <div class="parcel-picker-feedback" data-picker-feedback hidden aria-live="polite" tabindex="-1"></div>
                <div class="parcel-picker-current" data-picker-current hidden>
                    <div>
                        <span class="parcel-picker-label">Statut actuel</span>
                        <span class="badge" data-current-badge></span>
                    </div>
                    <p data-current-definition></p>
                </div>
                <fieldset data-picker-options hidden>
                    <legend>Étapes suivantes</legend>
                    <div class="parcel-picker-search" data-picker-search hidden>
                        <label class="form-label" for="parcelPickerSearch">Filtrer les statuts</label>
                        <input class="form-control" type="search" id="parcelPickerSearch" autocomplete="off" aria-controls="parcelPickerList">
                    </div>
                    <div id="parcelPickerList"></div>
                    <p data-picker-empty hidden></p>
                </fieldset>
                <section class="parcel-picker-details" data-picker-details hidden>
                    <p class="parcel-picker-operation-note" data-option-help hidden></p>
                    <div class="mb-3" data-picker-field="pickup" hidden>
                        <div class="mb-2">
                            <label for="parcelPickerCity" class="form-label">Ville de ramassage <span>(obligatoire)</span></label>
                            <input class="form-control" name="pickup_city" id="parcelPickerCity" type="text" maxlength="150">
                        </div>
                        <label for="parcelPickerAddress" class="form-label">Adresse de ramassage <span>(obligatoire)</span></label>
                        <textarea class="form-control" name="pickup_address" id="parcelPickerAddress" rows="2" maxlength="500"></textarea>
                    </div>
                    <div class="mb-3" data-picker-field="courier" hidden>
                        <label for="parcelPickerCourier" class="form-label">Livreur du ramassage <span>(obligatoire)</span></label>
                        <select name="pickup_courier" id="parcelPickerCourier" class="form-select"></select>
                    </div>
                    <div class="mb-3" data-picker-field="reason" hidden>
                        <label for="incident_reason" class="form-label">Motif de l’incident <span>(obligatoire)</span></label>
                        <select name="incident_reason" id="incident_reason" class="form-select"></select>
                    </div>
                    <div class="mb-3" data-picker-field="date" hidden>
                        <label for="Reporte_Date" class="form-label">Nouvelle date de livraison <span>(obligatoire)</span></label>
                        <input type="date" name="Reporte_Date" class="form-control" id="Reporte_Date">
                    </div>
                    <div class="mb-3">
                        <label for="Commentaire" class="form-label">Commentaire de suivi <span>(facultatif)</span></label>
                        <textarea class="form-control" name="Commentaire" id="Commentaire" rows="2" maxlength="2000"
                            aria-describedby="parcelPickerCommentHelp"></textarea>
                        <small id="parcelPickerCommentHelp">Le commentaire est enregistré dans le suivi interne.</small>
                    </div>
                    <div data-picker-field="proof" hidden>
                        <label for="formFile" class="form-label">Preuve <span data-picker-proof-scope>(facultative)</span></label>
                        <input class="form-control" type="file" name="_file1" id="formFile" accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                            aria-describedby="parcelPickerProofHelp parcelPickerFileStatus">
                        <small id="parcelPickerProofHelp">Une image JPG ou PNG, 1 Mo maximum.</small>
                        <p class="parcel-picker-file" id="parcelPickerFileStatus" data-picker-file role="status"></p>
                    </div>
                </section>
            </div>
            <footer class="modal-footer">
                <button type="button" class="parcel-picker-cancel" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="parcel-picker-save" disabled>Enregistrer le statut</button>
            </footer>
        </form>
    </div>
</div>
