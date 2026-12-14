<div class="admin-page-heading receipt-heading">
    <div>
        <h1>Bons de réception</h1>
        <p>Ouvrez un bon pour réceptionner les colis dans un hub et suivez sa clôture.</p>
    </div>
    <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#receipt-create">
        <i class="ti ti-plus me-1" aria-hidden="true"></i> Ajouter un bon de réception
    </button>
</div>
<section class="card receipt-panel" aria-labelledby="receipt-filters-title">
    <div class="card-body">
        <h2 id="receipt-filters-title" class="receipt-section-title"><i class="ti ti-adjustments-horizontal" aria-hidden="true"></i> Filtres</h2>
        <form class="receipt-filter-grid" id="receipt-filters">
            <label>Statut<select class="form-select" name="statut">
                <option value="">Bons actifs</option><option value="Nouveau">Ouverts</option>
                <option value="Enregistré">Clôturés</option><option value="deleted">Supprimés</option>
            </select></label>
            <label>Zone<select class="form-select" name="zone_id">
                <option value="">Toutes les zones</option>
                <?php foreach ($zones as $zone): ?><option value="<?= (int) $zone['id'] ?>"><?= parcelText($zone['name']) ?></option><?php endforeach; ?>
            </select></label>
            <label>Hub<select class="form-select" name="hub_id">
                <option value="">Tous les hubs</option>
                <?php foreach ($hubs as $hub): ?><option value="<?= (int) $hub['id'] ?>"><?= parcelText($hub['nom']) ?></option><?php endforeach; ?>
            </select></label>
            <label>Créateur<select class="form-select" name="createur">
                <option value="">Tous les créateurs</option>
                <?php foreach ($actors as $actor): ?><option value="<?= parcelText($actor['role'] . ':' . $actor['id']) ?>"><?= parcelText($actor['name'] . ($actor['role'] === 'courier' ? ' · Livreur' : ' · Admin')) ?></option><?php endforeach; ?>
            </select></label>
            <label>Clôturé par<select class="form-select" name="enregistreur">
                <option value="">Tous les comptes</option>
                <?php foreach ($actors as $actor): ?><option value="<?= parcelText($actor['role'] . ':' . $actor['id']) ?>"><?= parcelText($actor['name'] . ($actor['role'] === 'courier' ? ' · Livreur' : ' · Admin')) ?></option><?php endforeach; ?>
            </select></label>
            <label>Date à filtrer<select class="form-select" name="date_type">
                <option value="date_creation">Date de création</option><option value="date_enregistrement">Date de clôture</option>
            </select></label>
            <label>Date<input class="form-control" type="date" name="date"></label>
            <div class="receipt-filter-actions">
                <button class="btn btn-outline-primary" type="reset">Réinitialiser</button>
                <button class="btn btn-primary" type="submit">Filtrer</button>
            </div>
        </form>
    </div>
</section>
<section class="card receipt-panel" aria-labelledby="receipt-list-title">
    <div class="card-body">
        <h2 id="receipt-list-title" class="receipt-section-title"><i class="ti ti-package" aria-hidden="true"></i> Bons de réception</h2>
        <p class="alert alert-danger" id="receipt-list-error" role="alert" hidden></p>
        <table class="table table-striped receipt-table" id="receipt-list" data-source="<?= Admin_URL_ ?>operations/Get/get_bons_reception.php">
            <thead><tr>
                <th scope="col">Référence</th><th scope="col">Hub</th><th scope="col">Zone</th><th scope="col">Statut</th>
                <th scope="col">Colis</th><th scope="col">Créateur</th><th scope="col">Création</th>
                <th scope="col">Clôture</th><th scope="col">Actions</th>
            </tr></thead><tbody></tbody>
        </table>
        <noscript>Activez JavaScript pour consulter la liste des bons.</noscript>
    </div>
</section>
<?php
$createMessage = $receiptCreateFeedback['message'] ?? '';
$createErrorField = $receiptCreateFeedback['field'] ?? null;
$createZone = $receiptCreateFeedback['zone'] ?? 0;
$createHub = $receiptCreateFeedback['hub'] ?? 0;
?>
<div class="modal fade" id="receipt-create" tabindex="-1" aria-labelledby="receipt-create-title" aria-hidden="true"
    <?= ($_GET['ajouter'] ?? null) === '1' ? 'data-receipt-auto' : '' ?>>
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="receipt-create-form" action="<?= Admin_URL_ ?>operations/Add/Bon_Reception" method="post">
            <div class="modal-header">
                <h2 class="modal-title h5" id="receipt-create-title">Ajouter un bon de réception</h2>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <?= valimexFormTokenField('create-receipt') ?>
                <input type="hidden" name="request_key" value="<?= parcelText($receiptCreateFeedback['request'] ?? bin2hex(random_bytes(16))) ?>">
                <?php if ($createMessage && (!$createErrorField || !$createOptions)): ?>
                    <p class="alert alert-danger" role="alert"><?= parcelText($createMessage) ?></p>
                <?php endif; ?>
                <?php if ($createOptions): ?>
                    <div class="receipt-field">
                        <label id="receipt-create-zone-label" for="receipt-create-zone">Zone de réception</label>
                        <select class="form-select" id="receipt-create-zone" name="zone_id" required
                            data-placeholder="Choisir une zone" aria-describedby="receipt-create-zone-error"
                            <?= $createErrorField === 'zone' ? 'aria-invalid="true"' : '' ?>>
                            <option value="">Choisir une zone</option>
                            <?php foreach ($createZones as $id => $zone): ?>
                                <option value="<?= (int) $id ?>" <?= (int) $id === $createZone ? 'selected' : '' ?>><?= parcelText($zone) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="receipt-select-error" id="receipt-create-zone-error" aria-live="polite" <?= $createErrorField === 'zone' ? '' : 'hidden' ?>><?= $createErrorField === 'zone' ? parcelText($createMessage) : '' ?></p>
                    </div>
                    <div class="receipt-field mt-3">
                        <label id="receipt-create-hub-label" for="receipt-create-hub">Hub de réception</label>
                        <select class="form-select" id="receipt-create-hub" name="hub_id" required
                            data-placeholder="Choisir un hub" aria-describedby="receipt-create-hub-hint receipt-create-hub-error"
                            <?= $createErrorField === 'hub' ? 'aria-invalid="true"' : '' ?>>
                            <option value="">Choisir un hub</option>
                            <?php foreach ($createOptions as $hub): ?>
                                <option value="<?= (int) $hub['id'] ?>" data-zone="<?= (int) $hub['zone_id'] ?>"
                                    <?= (int) $hub['id'] === $createHub && (int) $hub['zone_id'] === $createZone ? 'selected' : '' ?>>
                                    <?= parcelText($hub['nom'] . ' · ' . $hub['city']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="receipt-select-hint" id="receipt-create-hub-hint">Sélectionnez une zone pour voir ses hubs de réception.</p>
                        <p class="receipt-select-error" id="receipt-create-hub-error" aria-live="polite" <?= $createErrorField === 'hub' ? '' : 'hidden' ?>><?= $createErrorField === 'hub' ? parcelText($createMessage) : '' ?></p>
                    </div>
                <?php else: ?>
                    <p class="alert alert-warning mb-0">Aucun hub actif n’est rattaché à une ville et une zone actives.</p>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Annuler</button>
                <?php if ($createOptions): ?>
                    <button class="btn btn-primary" type="submit">Créer et scanner</button>
                    <span class="visually-hidden" id="receipt-create-progress" role="status"></span>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
