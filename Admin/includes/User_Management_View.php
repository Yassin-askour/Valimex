<?php
$text = static fn ($value): string => parcelText($value ?? '');
$detailPath = static fn (string $role, int $id, string $mode = ''): string => $directoryUrl . '?' . http_build_query(
    ['account' => $role, 'user' => $id] + ($mode ? ['mode' => $mode] : []));
$errorFor = static function (string $key) use ($errors, $text): void {
    if (isset($errors[$key])) {
        echo '<p class="directory-field-error" id="error-' . $key . '">' . $text($errors[$key]) . '</p>';
    }
};
$ariaError = static fn (string $key): string => isset($errors[$key])
    ? ' aria-invalid="true" aria-describedby="error-' . $key . '"' : '';
$field = static function (string $key, string $label, string $type, bool $required = true, int $max = 255)
    use ($formValues, $text, $ariaError, $errorFor): void { ?>
    <div class="directory-field">
        <label for="field-<?= $key ?>"><?= $text($label) ?><?= $required ? ' *' : '' ?></label>
        <input class="form-control" id="field-<?= $key ?>" name="<?= $key ?>" type="<?= $type ?>"
            value="<?= $text($formValues[$key] ?? '') ?>" maxlength="<?= $max ?>"<?= $required ? ' required' : '' ?><?= $ariaError($key) ?>>
        <?php $errorFor($key); ?>
    </div>
<?php };
$formPath = $creating ? $directoryUrl . '?' . http_build_query(['mode' => 'new', 'account' => $selectedRole])
    : $detailPath($selectedRole, $selectedId, 'edit');
$listParams = array_filter(['q' => $search, 'type' => $filterRole, 'status' => $filterStatus]);
$eventLabels = ['created' => 'Création', 'updated' => 'Profil et accès enregistrés',
    'status' => 'Changement de statut', 'access_link_issued' => 'Lien d’accès généré',
    'vendor_view_opened' => 'Session vendeur ouverte par un administrateur',
    'vendor_view_action' => 'Action demandée en session vendeur',
    'vendor_view_ended' => 'Session vendeur fermée'];
?>
<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert"><?= $text($errors['form'] ?? 'Vérifiez les champs signalés.') ?></div>
<?php endif; ?>
<?php if ($editing || $managedTarget): ?>
    <section class="card directory-panel" aria-labelledby="directory-account-heading">
        <div class="directory-heading">
            <div>
                <a href="<?= $directoryUrl ?>" class="directory-return"><i class="ti ti-arrow-left" aria-hidden="true"></i> Liste des utilisateurs</a>
                <h2 id="directory-account-heading"><?= $creating ? 'Ajouter un utilisateur' : $text($managedTarget['name']) ?></h2>
            </div>
            <?php if ($managedTarget): [$label, $color] = valimexManagedStatus($managedTarget); ?>
                <span class="badge bg-label-<?= $color ?>"><?= $text($label) ?></span>
            <?php endif; ?>
        </div>
        <?php if ($creating): ?>
            <nav class="directory-type" aria-label="Type de compte">
                <?php foreach ($types as $key => $label): if ($key === 'legacy') continue; ?>
                    <a class="btn <?= $selectedRole === $key ? 'btn-primary' : 'btn-outline-primary' ?>"
                        href="<?= $directoryUrl ?>?mode=new&amp;account=<?= $key ?>"<?= $selectedRole === $key ? ' aria-current="page"' : '' ?>>
                        <?= $text($label) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <?php if ($editing): ?>
            <form method="post" action="<?= $text($formPath) ?>" id="directory-edit" novalidate>
                <?= valimexFormTokenField('user-management') ?>
                <input type="hidden" name="account_action" value="<?= $creating ? 'create' : 'edit' ?>">
                <input type="hidden" name="account_role" value="<?= $text($selectedRole) ?>">
                <?php if (!$creating): ?><input type="hidden" name="account_id" value="<?= $selectedId ?>"><?php endif; ?>
                <div class="directory-form-grid">
                    <?php $field('name', 'Nom complet', 'text', true, 150); ?>
                    <?php $field('email', 'Adresse e-mail', 'email', true, 254); ?>
                    <?php $field('phone', 'Téléphone', 'tel', true, 30); ?>
                    <?php if ($selectedRole !== 'courier'): ?>
                        <?php $field('login', $selectedRole === 'admin' ? 'Identifiant administrateur' : 'Nom de la boutique', 'text', true, 100); ?>
                    <?php endif; ?>
                    <?php if ($selectedRole !== 'admin'): ?>
                        <div class="directory-field">
                            <label for="field-kind"><?= $selectedRole === 'seller' ? 'Activité' : 'Type de livreur' ?> *</label>
                            <select class="form-select" id="field-kind" name="kind" required<?= $ariaError('kind') ?>>
                                <?php foreach ($selectedRole === 'seller' ? ['e-commerce' => 'E-commerce', 'societe' => 'Société',
                                    'auto-entrepreneur' => 'Auto-entrepreneur'] : ['Livreur' => 'Livreur', 'Ramasser' => 'Ramasseur',
                                    'Sous Livreur' => 'Sous-livreur'] as $key => $label): ?>
                                    <option value="<?= $key ?>"<?= ($formValues['kind'] ?? '') === $key ? ' selected' : '' ?>><?= $text($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php $errorFor('kind'); ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($selectedRole === 'seller'): ?>
                        <div class="directory-field">
                            <label for="field-city">Ville de ramassage *</label>
                            <select class="form-select" id="field-city" name="city" required<?= $ariaError('city') ?>>
                                <option value="">Sélectionnez une ville</option>
                                <?php foreach ($cities as $city): ?>
                                    <option value="<?= $text($city) ?>"<?= ($formValues['city'] ?? '') === $city ? ' selected' : '' ?>><?= $text($city) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php $errorFor('city'); ?>
                        </div>
                    <?php elseif ($selectedRole === 'courier'): ?>
                        <?php $field('cin', 'CIN', 'text', $creating, 8); ?>
                        <div class="directory-field">
                            <label for="field-hub_id">Hub et zone d’affectation *</label>
                            <select class="form-select" id="field-hub_id" name="hub_id" required<?= $ariaError('hub_id') ?>>
                                <option value="">Sélectionnez un hub actif</option>
                                <?php if (!empty($managedTarget['hub_id']) && !in_array((int) $managedTarget['hub_id'], array_map('intval', array_column($hubs, 'id')), true)): ?>
                                    <option value="<?= (int) $managedTarget['hub_id'] ?>"<?= (int) ($formValues['hub_id'] ?? 0) === (int) $managedTarget['hub_id'] ? ' selected' : '' ?>>
                                        Affectation actuelle · hub inactif
                                    </option>
                                <?php endif; ?>
                                <?php foreach ($hubs as $hub): ?>
                                    <option value="<?= (int) $hub['id'] ?>"<?= (int) ($formValues['hub_id'] ?? 0) === (int) $hub['id'] ? ' selected' : '' ?>>
                                        <?= $text($hub['nom'] . ' · ' . $hub['zone']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!$hubs): ?><p class="form-text">Ajoutez d’abord un hub actif dans <a href="<?= Admin_URL_ ?>Hubs">Gestion des hubs</a>.</p><?php endif; ?>
                            <?php $errorFor('hub_id'); ?>
                        </div>
                    <?php endif; ?>
                    <?php $field('address', 'Adresse', 'text', false); ?>
                </div>
                <fieldset class="directory-permissions"<?= $ariaError('permissions') ?>>
                    <legend>Autorisations</legend>
                    <p>Héritées du rôle · <strong>Tableau de bord, Mon compte et déconnexion</strong></p>
                    <?php if (!$creating && !(int) $managedTarget['managed_access']): ?>
                        <label class="directory-grant">
                            <input class="form-check-input" type="checkbox" name="restrict_access" value="1" id="restrict-access"<?= $limited ? ' checked' : '' ?>>
                            <span>Limiter les accès de ce compte à la sélection ci-dessous</span>
                        </label>
                        <p class="form-text">Ce compte utilise les accès historiques de son portail. Cochez cette option pour passer aux autorisations individuelles.</p>
                    <?php endif; ?>
                    <div class="directory-grant-groups">
                        <?php
                        $groups = [];
                        foreach ($catalog as $code => [$group, $label]) $groups[$group][$code] = $label;
                        foreach ($groups as $group => $items): ?>
                            <section class="directory-grant-group" aria-label="<?= $text($group) ?>">
                                <h3><?= $text($group) ?></h3>
                                <?php foreach ($items as $code => $label): ?>
                                    <label class="directory-grant">
                                        <input class="form-check-input" type="checkbox" name="grants[]" value="<?= $code ?>"
                                            data-grant-label="<?= $text($label) ?>"<?= in_array($code, $grants, true) ? ' checked' : '' ?>>
                                        <span><?= $text($label) ?><small><?= $code ?></small></span>
                                    </label>
                                <?php endforeach; ?>
                            </section>
                        <?php endforeach; ?>
                    </div>
                    <?php $errorFor('permissions'); ?>
                    <div class="directory-preview" aria-live="polite">
                        <strong>Accès effectifs après enregistrement</strong>
                        <p id="directory-effective"><?= !$limited ? 'Accès historiques du portail.'
                            : $text(implode(' · ', ['Tableau de bord', 'Mon compte', ...array_map(static fn ($code) => $catalog[$code][1] ?? $code, $grants)])) ?></p>
                    </div>
                </fieldset>
                <?php if ($creating): ?>
                    <p class="form-text">
                        <?= getenv('VALIMEX_SMTP_HOST') ? 'Une invitation sera envoyée pour définir le mot de passe.'
                            : 'Le compte restera en attente d’une invitation. Le service SMTP n’est pas configuré.' ?>
                    </p>
                <?php endif; ?>
                <div class="directory-actions">
                    <button class="btn btn-primary" type="submit"><?= $creating ? 'Créer le compte' : 'Enregistrer les modifications' ?></button>
                    <a class="btn btn-outline-primary" href="<?= $text($creating ? $directoryUrl : $detailPath($selectedRole, $selectedId)) ?>">Annuler</a>
                </div>
            </form>
        <?php elseif ($managedTarget): ?>
            <dl class="directory-details">
                <div><dt>Type</dt><dd><?= $text($types[$selectedRole] . ' · ' . $managedTarget['kind']) ?></dd></div>
                <div><dt>Adresse e-mail</dt><dd><?= $text($managedTarget['email']) ?></dd></div>
                <div><dt>Téléphone</dt><dd><?= $text($managedTarget['phone']) ?></dd></div>
                <div><dt>Création</dt><dd><?= $text(substr($managedTarget['created'], 0, 10)) ?></dd></div>
                <?php if (isset($managedTarget['login'])): ?><div><dt>Identifiant</dt><dd><?= $text($managedTarget['login']) ?></dd></div><?php endif; ?>
                <?php if (!empty($managedTarget['address'])): ?><div><dt>Adresse</dt><dd><?= $text($managedTarget['address']) ?></dd></div><?php endif; ?>
            </dl>
            <div class="directory-preview">
                <strong>Autorisations effectives</strong>
                <?php if ($selectedRole === 'legacy'): ?>
                    <p>Ce type historique n’est associé à aucun portail de connexion actuel.</p>
                <?php elseif (!$limited): ?>
                    <p>Accès historiques du portail<?= $selectedRole === 'admin' ? ', y compris la gestion des comptes' : '' ?>.</p>
                <?php else: ?>
                    <p>Héritées du rôle · Tableau de bord, Mon compte et déconnexion</p>
                    <?php if ($savedGrants): ?><ul>
                        <?php foreach ($savedGrants as $code): ?><li><?= $text($catalog[$code][1] ?? 'Autorisation inconnue') ?> <small><?= $text($code) ?></small></li><?php endforeach; ?>
                    </ul><?php else: ?><p>Aucune permission additionnelle.</p><?php endif; ?>
                <?php endif; ?>
            </div>
            <?php if ($editable): ?>
                <div class="directory-actions">
                    <a class="btn btn-primary" href="<?= $text($detailPath($selectedRole, $selectedId, 'edit')) ?>">Modifier le compte</a>
                    <form method="post" action="<?= $text($detailPath($selectedRole, $selectedId)) ?>">
                        <?= valimexFormTokenField('user-management') ?>
                        <input type="hidden" name="account_role" value="<?= $text($selectedRole) ?>">
                        <input type="hidden" name="account_id" value="<?= $selectedId ?>">
                        <button class="btn btn-outline-primary" name="account_action" value="<?= $managedTarget['enabled'] ? 'deactivate' : 'activate' ?>">
                            <?= $managedTarget['enabled'] ? 'Désactiver' : 'Activer' ?>
                        </button>
                        <?php if ($managedTarget['enabled']): ?>
                            <button class="btn btn-outline-primary" name="account_action" value="invite">
                                <?= $managedTarget['setup_pending'] ? 'Renvoyer l’invitation' : 'Envoyer un lien de réinitialisation' ?>
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            <?php endif; ?>
            <?php if ($events): ?>
                <h3 class="directory-audit-heading">Historique des modifications</h3>
                <ol class="directory-audit">
                    <?php foreach ($events as $event): $changes = json_decode($event['changes'], true); ?>
                        <li>
                            <strong><?= $text($eventLabels[$event['action']] ?? $event['action']) ?></strong>
                            <span><?= $text($event['actor']) ?> · <?= $text($event['created_at']) ?></span>
                            <?php if (($changes['from'] ?? null) !== null): ?>
                                <small><?= $text($changes['from'] . ' → ' . $changes['to']) ?></small>
                            <?php elseif (isset($changes['grants_before']) && $changes['grants_before'] !== $changes['grants_after']): ?>
                                <small>Permissions · <?= $text(implode(', ', $changes['grants_before']) ?: 'Aucune') ?>
                                    → <?= $text(implode(', ', $changes['grants_after']) ?: 'Aucune') ?></small>
                            <?php endif; ?>
                            <?php if (!empty($changes['type_before']) && $changes['type_before'] !== $changes['type_after']): ?>
                                <small>Type · <?= $text($changes['type_before'] . ' → ' . $changes['type_after']) ?></small>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        <?php endif; ?>
    </section>
<?php else: ?>
    <section class="card directory-panel" aria-labelledby="directory-list-heading">
        <div class="directory-heading">
            <div><h2 id="directory-list-heading">Comptes VALIMEX</h2><p><?= $total ?> compte<?= $total === 1 ? '' : 's' ?></p></div>
            <a class="btn btn-primary" href="<?= $directoryUrl ?>?mode=new&amp;account=seller"><i class="ti ti-plus" aria-hidden="true"></i> Ajouter un utilisateur</a>
        </div>
        <form class="directory-filters" action="<?= $directoryUrl ?>" method="get">
            <label for="directory-q">Rechercher<input class="form-control" id="directory-q" name="q" type="search" maxlength="100"
                placeholder="Nom, e-mail ou téléphone" value="<?= $text($search) ?>"></label>
            <label for="directory-type">Type<select class="form-select" id="directory-type" name="type">
                <option value="">Tous les types</option>
                <?php foreach ($types as $key => $label): ?><option value="<?= $key ?>"<?= $key === $filterRole ? ' selected' : '' ?>><?= $text($label) ?></option><?php endforeach; ?>
            </select></label>
            <label for="directory-status">Statut<select class="form-select" id="directory-status" name="status">
                <option value="">Tous les statuts</option>
                <?php foreach (['active' => 'Actifs', 'inactive' => 'Inactifs', 'pending' => 'Invitations en attente'] as $key => $label): ?>
                    <option value="<?= $key ?>"<?= $key === $filterStatus ? ' selected' : '' ?>><?= $text($label) ?></option>
                <?php endforeach; ?>
            </select></label>
            <button class="btn btn-outline-primary" type="submit">Filtrer</button>
            <?php if ($listParams): ?><a href="<?= $directoryUrl ?>">Réinitialiser</a><?php endif; ?>
        </form>
        <div class="table-responsive">
            <table class="table directory-table" aria-label="Comptes utilisateurs">
                <thead><tr><th scope="col">Compte</th><th scope="col">Type</th><th scope="col">Statut</th><th scope="col">Création</th><th scope="col">Action</th></tr></thead>
                <tbody>
                <?php foreach ($users as $item): [$label, $color] = valimexManagedStatus($item); ?>
                    <tr>
                        <td data-label="Compte"><strong><?= $text($item['name']) ?></strong><small><?= $text($item['email'] ?: $item['phone']) ?></small></td>
                        <td data-label="Type"><?= $text($types[$item['role']]) ?><small><?= $item['role'] === 'admin' ? '' : $text($item['kind']) ?></small></td>
                        <td data-label="Statut"><span class="badge bg-label-<?= $color ?>"><?= $text($label) ?></span></td>
                        <td data-label="Création"><time datetime="<?= $text(substr($item['created'], 0, 10)) ?>"><?= $text(substr($item['created'], 0, 10)) ?></time></td>
                        <td data-label="Action"><a class="btn btn-outline-primary btn-sm" href="<?= $text($detailPath($item['role'], (int) $item['id'])) ?>"
                            aria-label="Voir le compte de <?= $text($item['name']) ?>">Voir le compte</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (!$users): ?><p class="directory-empty">Aucun compte ne correspond aux filtres.</p><?php endif; ?>
        <?php if ($pages > 1): ?>
            <nav class="directory-pages" aria-label="Pagination des utilisateurs">
                <?php if ($page > 1): ?><a href="?<?= $text(http_build_query($listParams + ['page' => $page - 1])) ?>">Précédent</a><?php endif; ?>
                <span>Page <?= $page ?> sur <?= $pages ?></span>
                <?php if ($page < $pages): ?><a href="?<?= $text(http_build_query($listParams + ['page' => $page + 1])) ?>">Suivant</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
<?php endif; ?>
