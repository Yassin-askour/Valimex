<?php if (isset($receiptError)): ?>
    <section class="card receipt-panel"><div class="card-body">
        <h1>Bon de réception</h1>
        <p class="alert alert-warning"><?= parcelText($receiptError) ?></p>
        <a class="btn btn-outline-primary" href="<?= Admin_URL_ ?>Reception">Retour aux bons</a>
    </div></section>
    <?php return; ?>
<?php endif; ?>
<div class="admin-page-heading receipt-heading">
    <div>
        <a href="<?= Admin_URL_ ?>Reception" class="receipt-back"><i class="ti ti-arrow-left" aria-hidden="true"></i> Bons de réception</a>
        <h1>Réception des colis</h1>
        <p class="receipt-reference"><?= parcelText($reference) ?></p>
    </div>
    <div class="admin-heading-actions">
        <span class="badge bg-label-<?= $deleted ? 'secondary' : ($receiptOpen ? 'info' : 'success') ?>">
            <?= $deleted ? 'Supprimé' : ($receiptOpen ? 'Ouvert' : 'Clôturé') ?>
        </span>
        <?php if ($receiptOpen): ?>
            <button type="button" class="btn btn-outline-danger" id="receipt-delete-button" data-bs-toggle="modal" data-bs-target="#receipt-delete"
                <?= $parcels || (int) $receipt['total_colis'] !== 0 ? 'hidden' : '' ?>><i class="ti ti-trash me-1" aria-hidden="true"></i> Supprimer le bon vide</button>
            <button type="button" class="btn btn-primary" id="receipt-close-button" data-bs-toggle="modal" data-bs-target="#receipt-close"
                <?= !$parcels ? 'disabled' : '' ?>><i class="ti ti-lock me-1" aria-hidden="true"></i> Clôturer le bon</button>
        <?php endif; ?>
    </div>
</div>
<section class="card receipt-panel"><div class="card-body">
    <dl class="receipt-summary">
        <div><dt>Hub</dt><dd><?= parcelText($receipt['hub_name'] ?? '—') ?></dd></div>
        <div><dt>Ville et zone</dt><dd><?= parcelText(($receipt['city'] ?? '—') . ' · ' . ($receipt['zone'] ?? '—')) ?></dd></div>
        <div><dt>Créé par</dt><dd><?= parcelText($receipt['creator'] ?? '—') ?><small><?= parcelText($receipt['date_creation'] ?? '') ?></small></dd></div>
        <div><dt>Clôturé par</dt><dd><?= parcelText($receipt['closer'] ?? '—') ?><small><?= parcelText($receipt['date_enregistrement'] ?? '') ?></small></dd></div>
        <div><dt>Colis ajoutés</dt><dd id="total_scanne"><?= count($parcels) ?></dd></div>
    </dl>
</div></section>
<?php if ($receiptOpen): ?>
<section class="card receipt-panel receipt-scan-panel" aria-labelledby="receipt-scan-title"><div class="card-body">
    <h2 id="receipt-scan-title" class="receipt-section-title"><i class="ti ti-barcode" aria-hidden="true"></i> Scanner un colis</h2>
    <form id="form-scan" method="post" action="<?= Admin_URL_ ?>operations/Add/Scan_Colis.php">
        <?= valimexFormTokenField('scan-receipt') ?>
        <input type="hidden" name="reference" value="<?= parcelText($reference) ?>">
        <label class="form-label" for="code_suivi">Code de suivi</label>
        <div class="input-group input-group-merge input-group-lg receipt-scan-group">
            <span class="input-group-text"><i class="ti ti-barcode" aria-hidden="true"></i></span>
            <input class="form-control receipt-scan-input" id="code_suivi" name="code_suivi" type="text" maxlength="100"
                placeholder="Scannez ou tapez le code de suivi" autofocus autocomplete="off" spellcheck="false" required>
            <button class="btn btn-primary" type="submit" id="btn-scan">Ajouter</button>
        </div>
        <div class="receipt-scan-help">
            <small class="text-muted">Appuyez sur Entrée ou utilisez une douchette.</small>
            <button class="btn btn-sm btn-outline-primary" type="button" id="openCamera" data-bs-toggle="modal" data-bs-target="#cameraModal">
                <i class="ti ti-camera me-1" aria-hidden="true"></i> Scanner avec la caméra
            </button>
            <button class="btn btn-sm btn-outline-secondary receipt-scan-sound" type="button" id="receipt-scan-sound"
                aria-label="Son des scans" aria-pressed="true" hidden>
                <i class="ti ti-volume" aria-hidden="true"></i><span>Son activé</span>
            </button>
        </div>
    </form>
    <div class="alert receipt-feedback mb-0" id="receipt-feedback" role="status" aria-live="polite" aria-atomic="true" hidden>
        <i class="ti" aria-hidden="true"></i><span></span>
    </div>
</div></section>
<?php endif; ?>
<section class="card receipt-panel" aria-labelledby="receipt-parcels-title"><div class="card-body">
    <h2 id="receipt-parcels-title" class="receipt-section-title"><i class="ti ti-box-seam" aria-hidden="true"></i> Colis du bon</h2>
    <p class="receipt-empty" id="receipt-parcel-empty" <?= $parcels ? 'hidden' : '' ?>>Aucun colis ajouté à ce bon.</p>
    <?php if ($receiptOpen): ?>
    <form id="receipt-remove-form" method="post" action="<?= Admin_URL_ ?>operations/Delete/Remove_Colis.php">
        <?= valimexFormTokenField('remove-receipt-parcels') ?>
        <input type="hidden" name="reference" value="<?= parcelText($reference) ?>">
    <?php endif; ?>
    <div class="table-responsive" tabindex="0" role="region" aria-labelledby="receipt-parcels-title" id="receipt-parcels-scroll" <?= !$parcels ? 'hidden' : '' ?>>
        <table class="table table-striped receipt-table mb-0" id="receipt-parcels">
            <thead><tr>
                <?php if ($receiptOpen): ?><th scope="col"><input id="receipt-check-all" type="checkbox" class="form-check-input" aria-label="Sélectionner les colis"></th><?php endif; ?>
                <th scope="col">Code de suivi</th><th scope="col">Produit</th><th scope="col">Destinataire</th><th scope="col">Destination</th>
                <th scope="col">Montant</th><th scope="col">Réception</th><th scope="col">Statut actuel</th>
                <?php if ($receiptOpen): ?><th scope="col">Actions</th><?php endif; ?>
            </tr></thead>
            <tbody>
            <?php foreach ($parcels as $parcel): ?>
                <tr data-parcel-id="<?= (int) $parcel['id'] ?>">
                    <?php if ($receiptOpen): ?><td><input type="checkbox" name="colis_ids[]" class="form-check-input" value="<?= (int) $parcel['id'] ?>"
                        aria-label="Sélectionner <?= parcelText($parcel['tracking_code']) ?>"></td><?php endif; ?>
                    <td><a class="fw-semibold" href="<?= Admin_URL_ ?>Colis_Info?id=<?= rawurlencode($parcel['tracking_code']) ?>"><?= parcelText($parcel['tracking_code']) ?></a></td>
                    <td><?= parcelText($parcel['title'] ?? '—') ?></td><td><?= parcelText($parcel['client_name'] ?? '—') ?></td>
                    <td><?= parcelText($parcel['client_ville'] ?? '—') ?></td><td><?= number_format((float) $parcel['prix'], 2, '.', '') ?> DH</td>
                    <td><?= $parcel['received_status'] ? parcelStatusBadge('at_hub', $parcel['received_status']) : '<span class="text-muted">Scan historique</span>' ?></td>
                    <td><?= parcelStatusBadge($parcel['status_code'], $parcel['statut']) ?></td>
                    <?php if ($receiptOpen): ?><td><button type="button" class="btn btn-sm btn-outline-danger" data-remove-parcel="<?= (int) $parcel['id'] ?>">Retirer</button></td><?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($receiptOpen): ?>
        <button class="btn btn-sm btn-outline-danger mt-3" id="receipt-remove-selected" type="submit" disabled>Retirer la sélection</button>
    </form>
    <?php endif; ?>
</div></section>
<section class="card receipt-panel" id="receipt-history" aria-labelledby="receipt-history-title"><div class="card-body">
    <h2 id="receipt-history-title" class="receipt-section-title"><i class="ti ti-history" aria-hidden="true"></i> Historique du bon</h2>
    <div id="receipt-history-content" data-fragment="<?= parcelText($receiptUrl . '&fragment=history') ?>">
        <?php require __DIR__ . '/Reception_History.php'; ?>
    </div>
</div></section>

<?php if ($receiptOpen): ?>
<div class="modal fade" id="receipt-remove-confirmation" tabindex="-1" aria-hidden="true"
    aria-labelledby="receipt-remove-title" aria-describedby="receipt-remove-count receipt-remove-description">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <span class="receipt-remove-icon" aria-hidden="true"><i class="ti ti-package-off"></i></span>
                <h2 class="modal-title h5" id="receipt-remove-title">Retirer les colis sélectionnés ?</h2>
            </div>
            <div class="modal-body">
                <p class="receipt-remove-count" id="receipt-remove-count"></p>
                <p class="mb-0" id="receipt-remove-description">Les colis sélectionnés seront retirés de ce bon. Leur statut précédent sera restauré.</p>
                <div class="alert alert-danger mt-3 mb-0" id="receipt-remove-error" role="alert" hidden></div>
            </div>
            <div class="modal-footer">
                <button class="btn receipt-remove-cancel" type="button" data-bs-dismiss="modal">Annuler</button>
                <button class="btn receipt-remove-action" type="button" id="receipt-remove-confirm">Retirer les colis</button>
            </div>
        </div>
    </div>
</div>
<dialog class="receipt-scan-result" id="receipt-scan-result" aria-labelledby="receipt-scan-result-title"
    aria-describedby="receipt-scan-result-tracking receipt-scan-result-message">
    <div class="receipt-scan-result-body" tabindex="-1" autofocus>
        <span class="receipt-scan-result-icon" aria-hidden="true"></span>
        <h2 id="receipt-scan-result-title"></h2>
        <p class="receipt-scan-result-tracking" id="receipt-scan-result-tracking" hidden>
            <span>Code de suivi</span><strong></strong>
        </p>
        <p class="receipt-scan-result-message" id="receipt-scan-result-message"></p>
        <button class="btn receipt-scan-result-close" type="button" id="receipt-scan-result-close">Compris, reprendre le scan</button>
    </div>
</dialog>
<div class="modal fade" id="cameraModal" tabindex="-1" aria-labelledby="receipt-camera-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="receipt-camera-title" class="modal-title h5">Scanner avec la caméra</h2>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p id="receipt-camera-status" role="status" aria-live="polite">Initialisation de la caméra…</p>
                <div id="reader" class="receipt-camera-reader"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Arrêter et saisir le code</button>
            </div>
        </div>
    </div>
</div>
<?php foreach ([
    ['receipt-close', 'Clôturer le bon de réception', 'Vérifiez la liste des colis. Après clôture, le bon ne pourra plus être modifié.', 'Edit/Enregistrer', 'confirm-receipt', 'Clôturer le bon', 'primary'],
    ['receipt-delete', 'Supprimer le bon vide', 'Le bon disparaîtra de la liste active. Son historique restera consultable.', 'Delete/Bon_Reception', 'delete-receipt', 'Supprimer le bon', 'danger'],
] as [$id, $title, $description, $operation, $token, $label, $tone]): ?>
    <div class="modal fade" id="<?= $id ?>" tabindex="-1" aria-labelledby="<?= $id ?>-title" aria-hidden="true"
        <?= $id === 'receipt-delete' && ($_GET['supprimer'] ?? null) === '1' && !$parcels && (int) $receipt['total_colis'] === 0
            ? 'data-receipt-auto' : '' ?>>
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="<?= Admin_URL_ . 'operations/' . $operation ?>">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="<?= $id ?>-title"><?= $title ?></h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <?= valimexFormTokenField($token) ?>
                    <input type="hidden" name="reference" value="<?= parcelText($reference) ?>">
                    <p class="mb-0"><?= $description ?></p>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Annuler</button>
                    <button class="btn btn-<?= $tone ?>" type="submit"><?= $label ?></button>
                </div>
            </form>
        </div>
    </div>
<?php endforeach; ?>
<?php endif; ?>
