<section class="card admin-parcel-filters" aria-labelledby="admin-parcel-filters-title">
    <div class="admin-parcel-card-heading">
        <h2 id="admin-parcel-filters-title"><i class="ti ti-adjustments-horizontal" aria-hidden="true"></i> Filtres avancés</h2>
    </div>
    <div class="admin-parcel-filter-columns">
        <fieldset class="admin-filter-group">
            <legend>Affectation et destination</legend>
            <div class="admin-filter-fields">
                <div>
                    <label for="f_client">Client</label>
                    <i class="ti ti-users-group admin-filter-icon" aria-hidden="true"></i>
                    <select class="form-select select2-ajax" id="f_client" data-placeholder="Tous"></select>
                </div>
                <div>
                    <label for="f_livreur">Livreur</label>
                    <i class="ti ti-user-square-rounded admin-filter-icon" aria-hidden="true"></i>
                    <select class="form-select select2-ajax" id="f_livreur" data-placeholder="Tous"></select>
                </div>
                <div>
                    <label for="f_zone">Zone</label>
                    <i class="ti ti-map-pin admin-filter-icon" aria-hidden="true"></i>
                    <select class="form-select select2-basic" id="f_zone" data-placeholder="Toutes">
                        <option value=""></option>
                        <option value="unassigned">Non affectée</option>
                        <?php foreach ($zones as $z): ?><option value="<?= $z['id'] ?>"><?= parcelText($z['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="f_ville">Ville</label>
                    <i class="ti ti-building-skyscraper admin-filter-icon" aria-hidden="true"></i>
                    <select class="form-select select2-basic" id="f_ville" data-placeholder="Toutes">
                        <option value=""></option>
                        <?php foreach ($villes as $v): ?><option value="<?= (int) $v['id'] ?>" data-zones="<?= parcelText(implode(' ', $v['delivery_zone_ids'])) ?>" data-tokens="<?= parcelText(implode(' ', $v['search_names'])) ?>"><?= parcelText($v['city_label']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="f_hub">Hub de réception</label>
                    <i class="ti ti-building-warehouse admin-filter-icon" aria-hidden="true"></i>
                    <select class="form-select select2-basic" id="f_hub" data-placeholder="Tous">
                        <option value=""></option>
                        <?php foreach ($hubs as $h): ?><option value="<?= $h['id'] ?>"><?= parcelText($h['nom']) ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
        </fieldset>
        <fieldset class="admin-filter-group">
            <legend>Suivi du colis</legend>
            <div class="admin-filter-fields">
                <div>
                    <label for="f_statut">Statut du colis</label>
                    <i class="ti ti-stack admin-filter-icon" aria-hidden="true"></i>
                    <select class="form-select select2-basic" id="f_statut" data-placeholder="Tous">
                        <option value=""></option>
                        <?= parcelStatusOptions(null) ?>
                    </select>
                </div>
                <div>
                    <label for="f_etat">État du paiement</label>
                    <i class="ti ti-credit-card admin-filter-icon" aria-hidden="true"></i>
                    <select class="form-select select2-basic" id="f_etat" data-placeholder="Tous">
                        <option value=""></option>
                        <?php foreach ($etats_paiement as $ep): ?><option value="<?= parcelText($ep) ?>"><?= parcelText($ep) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="f_nature">Type de colis</label>
                    <i class="ti ti-package admin-filter-icon" aria-hidden="true"></i>
                    <select class="form-select select2-basic" id="f_nature" data-placeholder="Tous">
                        <option value=""></option>
                        <option value="Stock">Stock</option>
                        <option value="Sample">Sample</option>
                    </select>
                </div>
                <div>
                    <label for="f_date_type">Date à filtrer</label>
                    <i class="ti ti-calendar-event admin-filter-icon" aria-hidden="true"></i>
                    <select class="form-select" id="f_date_type">
                        <option value="last_operation_date" selected>Mise à jour</option>
                        <option value="creation_date">Date de création</option>
                        <option value="date_livraison">Date de livraison</option>
                        <option value="date_ramassage">Date de ramassage</option>
                        <option value="date_expedition">Date d’expédition</option>
                        <option value="date_reception">Date de réception</option>
                    </select>
                </div>
                <div class="admin-filter-period">
                    <label for="f_date_range">Période</label>
                    <i class="ti ti-calendar admin-filter-icon" aria-hidden="true"></i>
                    <input type="text" id="f_date_range" class="form-control" placeholder="Sélectionner une période">
                </div>
            </div>
        </fieldset>
        <fieldset class="admin-filter-group">
            <legend>Réclamations</legend>
            <div class="admin-filter-fields">
                <div>
                    <label for="f_rec_statut">Statut</label>
                    <i class="ti ti-clipboard-list admin-filter-icon" aria-hidden="true"></i>
                    <select class="form-select select2-basic" id="f_rec_statut" data-placeholder="Tous">
                        <option value=""></option>
                        <option value="Nouvelle réclamation">Nouvelle réclamation</option>
                        <option value="Réponse de l'équipe">Réponse de l'équipe</option>
                        <option value="Réponse de livreur">Réponse de livreur</option>
                        <option value="Réponse du client">Réponse du client</option>
                        <option value="Réclamation traitée">Réclamation traitée</option>
                        <option value="En attente de réponse d'équipe">En attente de réponse d'équipe</option>
                    </select>
                </div>
                <div>
                    <label for="f_rec_type">Type</label>
                    <i class="ti ti-file-description admin-filter-icon" aria-hidden="true"></i>
                    <select class="form-select select2-basic" id="f_rec_type" data-placeholder="Tous">
                        <option value=""></option>
                        <option value="Modifier Le Prix">Modifier Le Prix</option>
                        <option value="Reporter le colis">Reporter le colis</option>
                        <option value="Changer le destinataire">Changer le destinataire</option>
                        <option value="Changement des informations (Adresse, Téléphone)">Changement des informations (Adresse, Téléphone)</option>
                        <option value="Demande de retour">Demande de retour</option>
                        <option value="Facturation">Facturation</option>
                        <option value="Statut du colis">Statut du colis</option>
                        <option value="Colis livré">Colis livré</option>
                        <option value="Annuler le colis">Annuler le colis</option>
                        <option value="Autres">Autres</option>
                    </select>
                </div>
            </div>
        </fieldset>
        <div class="admin-parcel-filter-actions">
            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnResetFiltres">
                <i class="ti ti-refresh" aria-hidden="true"></i> Réinitialiser
            </button>
            <button type="button" class="btn btn-sm btn-primary" id="btnAppliquerFiltres">
                <i class="ti ti-filter" aria-hidden="true"></i> Filtrer
            </button>
        </div>
    </div>
</section>
