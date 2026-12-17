<div class="card directory-panel">
    <form class="directory-filters" method="get">
        <div class="directory-field">
            <label class="mb-1" for="archive-search">Rechercher</label>
            <input class="form-control" id="archive-search" name="q" type="search" maxlength="120"
                placeholder="Référence, vendeur, destinataire ou ville" value="<?= parcelText($search) ?>">
        </div>
        <div class="directory-field">
            <label class="mb-1" for="archive-status">Statut</label>
            <select class="form-select" id="archive-status" name="status">
                <option value="">Tous les statuts</option>
                <?php foreach (parcelCatalog()['statuses'] as $code => $state): ?>
                    <option value="<?= parcelText($code) ?>" <?= $code === $status ? 'selected' : '' ?>><?= parcelText($state['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="directory-field">
            <label class="mb-1" for="archive-sort">Trier par</label>
            <select class="form-select" id="archive-sort" name="sort">
                <?php foreach (['recent' => 'Archivés récemment', 'oldest' => 'Archivés en premier', 'reference' => 'Référence', 'vendor' => 'Vendeur'] as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $value === $sort ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-primary" type="submit">Filtrer</button>
        <a class="btn btn-outline-secondary" href="<?= Admin_URL_ ?>Archive_Colis">Réinitialiser</a>
    </form>
    <div class="table-responsive">
        <table class="table directory-table">
            <thead><tr>
                <th scope="col">Référence</th><th scope="col">Vendeur</th><th scope="col">Destinataire</th>
                <th scope="col">Destination</th><th scope="col">Statut actuel</th><th scope="col">Archivé par</th>
                <th scope="col">Date d’archivage</th><?php if ($canRestore || $canDelete): ?><th scope="col">Actions</th><?php endif; ?>
            </tr></thead>
            <tbody>
            <?php foreach ($archiveRows as $parcel): ?>
                <tr>
                    <td data-label="Référence">
                        <?php if ($parcel['tracking_code'] && valimexCanRoute('admin', 'Colis_Info')): ?>
                            <a href="<?= Admin_URL_ ?>Colis_Info?archive=1&amp;source=<?= $parcel['source'] ?>&amp;id=<?= rawurlencode($parcel['tracking_code']) ?>"><?= parcelText($parcel['tracking_code']) ?></a>
                        <?php else: ?><?= parcelText($parcel['tracking_code'] ?: 'Non renseignée') ?><?php endif; ?>
                    </td>
                    <td data-label="Vendeur"><?= parcelText($parcel['vendor'] ?: 'Non renseigné') ?></td>
                    <td data-label="Destinataire"><?= parcelText($parcel['client_name']) ?></td>
                    <td data-label="Destination"><?= parcelText($parcel['client_ville']) ?></td>
                    <td data-label="Statut"><?= parcelStatusBadge($parcel['status_code'], $parcel['statut']) ?></td>
                    <td data-label="Archivé par">
                        <?php if ($parcel['archived_by_role']): ?>
                            <?= parcelText($parcel['actor_name'] ?: '#' . $parcel['archived_by_id']) ?>
                            <small class="d-block text-muted"><?= $parcel['archived_by_role'] === 'admin' ? 'Administration' : 'Vendeur' ?></small>
                        <?php else: ?>Non renseigné<?php endif; ?>
                    </td>
                    <td data-label="Date d’archivage"><?= $parcel['archived_at'] ? date('d/m/Y à H:i', strtotime($parcel['archived_at'])) : 'Non renseignée' ?></td>
                    <?php if ($canRestore || $canDelete): ?>
                        <td data-label="Actions"><div class="d-flex flex-wrap gap-2">
                            <?php foreach (['restore' => [$canRestore, 'Restaurer', 'btn-outline-primary'], 'delete' => [$canDelete, 'Supprimer définitivement', 'btn-outline-danger']] as $action => [$allowed, $label, $class]): ?>
                                <?php if ($allowed && ($action === 'restore' || $parcel['tracking_code'])): ?>
                                    <button type="button" class="btn btn-sm <?= $class ?>" data-seller-parcel-archive="<?= $action ?>"
                                        data-parcel-source="<?= $parcel['source'] ?>" data-parcel-id="<?= (int) $parcel['id'] ?>"
                                        data-parcel-code="<?= parcelText($parcel['tracking_code'] ?: 'Colis #' . $parcel['id']) ?>"><?= $label ?></button>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (!$archiveRows): ?><tr><td colspan="<?= ($canRestore || $canDelete) ? 8 : 7 ?>">Aucun colis archivé trouvé.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <nav class="directory-pages" aria-label="Pagination des archives">
        <span><?= $total ?> colis</span>
        <?php if ($page > 1): ?><a href="?<?= parcelText(http_build_query($archivePageFilters + ['page' => $page - 1])) ?>">Précédent</a><?php endif; ?>
        <span>Page <?= $page ?> sur <?= $pages ?></span>
        <?php if ($page < $pages): ?><a href="?<?= parcelText(http_build_query($archivePageFilters + ['page' => $page + 1])) ?>">Suivant</a><?php endif; ?>
    </nav>
</div>
<?php
$archiveModalRole = 'admin';
$archiveModalActions = array_keys(array_filter(['restore' => $canRestore, 'delete' => $canDelete]));
require __DIR__ . '/../../Config/Parcel_Archive_Modal.php';
