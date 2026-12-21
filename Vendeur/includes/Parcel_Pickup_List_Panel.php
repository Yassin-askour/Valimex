<section id="demande-ramassage" class="card pickup-list-panel" aria-labelledby="pickup-panel-title" tabindex="-1">
    <div class="pickup-results-heading">
        <h2 id="pickup-panel-title">
            <?= ['suivi' => 'Suivi du ramassage', 'modifier' => 'Modifier la demande', 'supprimer' => 'Supprimer la demande',
                'restaurer' => 'Restaurer la demande'][$panel] ?>
            <small><?= parcelText($bon['ramassage_id']) ?></small>
        </h2>
        <a class="btn btn-outline-secondary" href="<?= parcelText($pageUrl($page)) ?>">Fermer</a>
    </div>
    <?php if ($flash): ?>
        <div class="pickup-list-feedback" data-state="<?= $flash[0] ?>" role="<?= $flash[0] === 'error' ? 'alert' : 'status' ?>"><?= parcelText($flash[1]) ?></div>
    <?php endif; ?>
    <?php if ($panel === 'suivi'): ?>
        <?php $events = sellerPickupBonHistory($pdo, $bon); ?>
        <ol class="pickup-list-history">
            <?php foreach (array_reverse($events) as $event): ?>
                <li>
                    <span class="pickup-history-icon"><i class="ti ti-history" aria-hidden="true"></i></span>
                    <div>
                        <strong><?= parcelText($event['action']) ?></strong>
                        <small><time datetime="<?= parcelText(str_replace(' ', 'T', $event['date'])) ?>"><?= sellerPickupBonDate($event['date']) ?></time>
                            · <?= parcelText($event['actor'] ?: 'Auteur non renseigné') ?></small>
                        <?php if ($event['to'] !== ''): ?>
                            <span class="pickup-history-status">
                                <?= $event['from'] && $event['from'] !== $event['to'] ? parcelText($event['from']) . ' → ' : '' ?><?= parcelText($event['to']) ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($event['note'] !== ''): ?><p><?= nl2br(parcelText($event['note'])) ?></p><?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php else: ?>
        <form method="post" action="<?= parcelText(Vendeur_URL_ . SELLER_PICKUP_MANAGE_ROUTE) ?>">
            <?= valimexFormTokenField(SELLER_PICKUP_MANAGE_TOKEN) ?>
            <input type="hidden" name="reference" value="<?= parcelText($bon['ramassage_id']) ?>">
            <input type="hidden" name="version" value="<?= sellerPickupBonVersion($bon) ?>">
            <input type="hidden" name="action" value="<?= ['supprimer' => 'delete', 'restaurer' => 'restore', 'modifier' => 'edit'][$panel] ?>">
            <?php foreach ($returnFilters as $key => $value): ?>
                <input type="hidden" name="<?= $key ?>" value="<?= parcelText($value) ?>">
            <?php endforeach; ?>
            <?php if ($panel === 'supprimer'): ?>
                <p>La demande sera retirée de la liste active. Chaque colis ou produit retrouvera son statut précédent si son historique permet de le vérifier.</p>
                <p class="pickup-overview-note">Vous pourrez consulter le bon et son suivi avec le filtre « Supprimée ».</p>
            <?php elseif ($panel === 'restaurer'): ?>
                <p>La demande retrouvera sa référence et sera remise en attente si tous ses colis ou quantités sont encore disponibles.</p>
            <?php else: ?>
                <div class="pickup-panel-fields">
                    <div>
                        <label class="form-label" for="pickup-edit-city">Ville ou quartier de ramassage</label>
                        <select class="form-select" name="ville" id="pickup-edit-city">
                            <option value="">Conserver <?= parcelText(sellerPickupBonText($bon['vendeur_ville'])) ?></option>
                            <?php foreach (valimexCityCatalog($pdo) as $city): ?>
                                <option value="<?= (int) $city['id'] ?>"><?= parcelText($city['city_label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="pickup-edit-address">Adresse de ramassage</label>
                        <input class="form-control" name="Adresse" id="pickup-edit-address" maxlength="255" required
                            value="<?= parcelText(sellerPickupBonText($bon['vendeur_adresse'])) ?>">
                    </div>
                    <div class="pickup-panel-comment">
                        <label class="form-label" for="pickup-edit-comment">Commentaire</label>
                        <textarea class="form-control" name="Commentaire" id="pickup-edit-comment" maxlength="255" rows="2"><?= parcelText(sellerPickupBonText($bon['commentaire'])) ?></textarea>
                    </div>
                </div>
                <?php
                $existing = sellerPickupBonDisplayItems($pdo, $bon);
                $entries = sellerPickupManifest($bon);
                $grouped = [
                    ['remove', 'Retirer du bon', array_slice($existing, 0, count($entries))],
                    ['add', 'Ajouter au bon', sellerPickupEditOptions($pdo, $bon)],
                ];
                ?>
                <div class="pickup-panel-fields">
                    <?php foreach ($grouped as [$name, $legend, $items]): ?>
                        <fieldset>
                            <legend><?= $legend ?></legend>
                            <?php if (!$items): ?>
                                <p class="pickup-tracking-empty"><?= $name === 'add' ? 'Aucun élément disponible.' : 'Aucun élément enregistré.' ?></p>
                            <?php else: ?>
                                <div class="pickup-edit-choices">
                                    <?php foreach ($items as $index => $item): ?>
                                        <label>
                                            <input class="form-check-input" type="checkbox" name="<?= $name ?>[]"
                                                value="<?= parcelText($name === 'remove' ? $entries[$index] : $item['entry']) ?>">
                                            <span><strong><?= parcelText($item['code']) ?></strong>
                                                <?php if (!empty($item['title'])): ?><small><?= parcelText(sellerPickupBonText($item['title'])) ?></small><?php endif; ?>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </fieldset>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <input type="hidden" name="form_complete" value="yes">
            <div class="pickup-panel-actions">
                <a class="btn btn-outline-secondary" href="<?= parcelText($pageUrl($page)) ?>">Annuler</a>
                <button type="submit" class="btn <?= $panel === 'supprimer' ? 'btn-danger' : 'btn-primary' ?>">
                    <?= ['supprimer' => 'Supprimer la demande', 'restaurer' => 'Restaurer la demande', 'modifier' => 'Enregistrer les modifications'][$panel] ?>
                </button>
            </div>
        </form>
    <?php endif; ?>
</section>
