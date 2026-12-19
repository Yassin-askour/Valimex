<?php
require __DIR__ . '/Config/config.php';
$adminUsesPageFlash = true;
require __DIR__ . '/operations/verify.php';

header('Content-Type: text/html; charset=UTF-8');
$feedback = $_SESSION['admin_courier_creation'] ?? [];
unset($_SESSION['admin_courier_creation']);
$values = $feedback['values'] ?? [];
$errors = $feedback['errors'] ?? [];
$zones = $pdo->query('SELECT id, name FROM zones ORDER BY name, id')->fetchAll(PDO::FETCH_ASSOC);
$hubs = $pdo->query('SELECT zone_id, id, nom FROM hubs WHERE ' . VALIMEX_ACTIVE_HUBS . ' ORDER BY nom, id')
    ->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
$selectedZone = valimexLocationId($values['zone_id'] ?? null);
$selectedHub = valimexLocationId($values['hub_id'] ?? null);
$banks = [
    'CIH' => 'CIH Bank', 'Attijariwafa' => 'Attijariwafa Bank', 'BMCE' => 'BMCE Bank of Africa',
    'Banque Populaire' => 'Banque Populaire', 'Societe Generale' => 'Société Générale', 'Credit Agricole' => 'Crédit Agricole',
];

$courierLabel = static function (string $field, string $text, bool $required = false): void {
    ?>
    <label class="form-label" for="<?= $field ?>"><?= parcelText($text) ?><?php if ($required): ?> <span class="courier-required" aria-hidden="true">*</span><?php endif; ?></label>
    <?php
};
$fieldAttributes = static function (string $field, string $class = 'form-control', string $hint = '') use ($errors): string {
    $invalid = isset($errors[$field]);
    $description = trim($hint . ($invalid ? ' ' . $field . '-error' : ''));
    return ' id="' . $field . '" name="' . $field . '" class="' . $class . ($invalid ? ' is-invalid' : '') . '"'
        . ($invalid ? ' aria-invalid="true"' : '') . ($description !== '' ? ' aria-describedby="' . $description . '"' : '');
};
$fieldError = static function (string $field) use ($errors): void {
    if (isset($errors[$field])): ?>
        <p class="courier-field-error" id="<?= $field ?>-error"><?= parcelText($errors[$field]) ?></p>
    <?php endif;
};
$input = static function (string $field, string $text, string $type, string $attributes = '', bool $required = false)
    use ($courierLabel, $fieldAttributes, $fieldError, $values): void {
    $courierLabel($field, $text, $required);
    ?>
    <input type="<?= $type ?>"<?= $fieldAttributes($field) ?> <?= $attributes ?><?= $required ? ' required' : '' ?>
        <?php if ($type !== 'file'): ?>value="<?= parcelText($values[$field] ?? '') ?>"<?php endif; ?>>
    <?php
    $fieldError($field);
};
?>
<!doctype html>
<html lang="fr" class="valimex-admin valimex-add-courier-page light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ajouter un livreur | VALIMEX</title>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css">
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/valimex-add-courier.css?v=1">
</head>
<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php require __DIR__ . '/includes/Menu.php'; ?>
            <div class="layout-page">
                <?php require __DIR__ . '/includes/Navbar.php'; ?>
                <div class="content-wrapper">
                    <main class="courier-create flex-grow-1">
                        <header class="courier-page-heading">
                            <a class="courier-back" href="<?= Admin_URL_ ?>Livreurs"><i class="ti ti-arrow-left" aria-hidden="true"></i> Liste des livreurs</a>
                            <div class="courier-title">
                                <span class="courier-icon" aria-hidden="true"><i class="ti ti-user-plus"></i></span>
                                <div>
                                    <h1>Ajouter un livreur</h1>
                                    <p>Créez le compte et rattachez-le à son hub de livraison.</p>
                                </div>
                            </div>
                        </header>

                        <?php if (!empty($feedback['saved'])): ?>
                            <div class="courier-notice courier-notice-success" role="status">
                                <i class="ti ti-circle-check" aria-hidden="true"></i><span>Le compte du livreur a bien été créé.</span>
                            </div>
                        <?php elseif ($errors || !empty($feedback['notice'])): ?>
                            <div class="courier-notice courier-notice-error" role="alert" tabindex="-1" data-courier-error>
                                <i class="ti ti-alert-circle" aria-hidden="true"></i>
                                <span><?= parcelText($feedback['notice'] ?? 'Le compte n’a pas été créé. Vérifiez les champs signalés.') ?></span>
                            </div>
                            <?php if (!empty($feedback['reselect_files'])): ?>
                                <div class="courier-notice courier-notice-warning" role="status">
                                    <i class="ti ti-alert-triangle" aria-hidden="true"></i><span>Sélectionnez de nouveau les documents joints avant de renvoyer le formulaire.</span>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <form id="courier-form" action="<?= Admin_URL_ ?>operations/Add/Livreur.php" method="post" enctype="multipart/form-data" accept-charset="UTF-8">
                            <?= valimexFormTokenField('admin-add-courier') ?>
                            <div class="courier-form-grid">
                                <div class="courier-form-column">
                                    <section class="courier-card" aria-labelledby="courier-account-title">
                                        <header class="courier-card-heading">
                                            <span class="courier-icon" aria-hidden="true"><i class="ti ti-user"></i></span>
                                            <h2 id="courier-account-title">Informations du compte</h2>
                                        </header>
                                        <div class="courier-fields">
                                            <div><?php $input('nom_complet', 'Nom complet', 'text', 'autocomplete="name" maxlength="255"', true); ?></div>
                                            <div><?php $input('telephone', 'Téléphone', 'tel', 'autocomplete="tel" placeholder="06 00 00 00 00"', true); ?></div>
                                            <div><?php $input('email', 'Adresse e-mail', 'email', 'autocomplete="off" maxlength="254"', true); ?></div>
                                            <div>
                                                <?php $courierLabel('mot_de_passe', 'Mot de passe', true); ?>
                                                <div class="courier-password">
                                                    <input type="password"<?= $fieldAttributes('mot_de_passe', 'form-control', 'courier-password-hint') ?> autocomplete="new-password" required>
                                                    <button type="button" aria-controls="mot_de_passe" aria-label="Afficher le mot de passe" class="courier-password-toggle" hidden><i class="ti ti-eye" aria-hidden="true"></i></button>
                                                </div>
                                                <p class="courier-hint" id="courier-password-hint">8 à 72 octets. Les caractères accentués peuvent compter pour plusieurs octets.</p>
                                                <?php $fieldError('mot_de_passe'); ?>
                                            </div>
                                            <div class="courier-field-wide">
                                                <?php $courierLabel('adresse', 'Adresse', true); ?>
                                                <textarea<?= $fieldAttributes('adresse') ?> rows="2" autocomplete="street-address" required><?= parcelText($values['adresse'] ?? '') ?></textarea>
                                                <?php $fieldError('adresse'); ?>
                                            </div>
                                        </div>
                                    </section>

                                    <section class="courier-card" aria-labelledby="courier-assignment-title">
                                        <header class="courier-card-heading">
                                            <span class="courier-icon courier-icon-info" aria-hidden="true"><i class="ti ti-map-pin"></i></span>
                                            <h2 id="courier-assignment-title">Affectation et identification</h2>
                                        </header>
                                        <div class="courier-fields">
                                            <div>
                                                <?php $courierLabel('zone_id', 'Zone d’affectation', true); ?>
                                                <select<?= $fieldAttributes('zone_id', 'form-select') ?> required>
                                                    <option value="">Choisir une zone</option>
                                                    <?php foreach ($zones as $zone): ?>
                                                        <option value="<?= (int) $zone['id'] ?>"<?= (int) $zone['id'] === $selectedZone ? ' selected' : '' ?>><?= parcelText($zone['name']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <?php $fieldError('zone_id'); ?>
                                            </div>
                                            <div>
                                                <label class="form-label" for="hub_id" id="courier-hub-label">Hub <span class="courier-required" aria-hidden="true">*</span></label>
                                                <select<?= $fieldAttributes('hub_id', 'form-select', 'courier-hub-hint') ?> required>
                                                    <option value="" hidden>Choisir un hub</option>
                                                    <?php foreach ($zones as $zone): ?>
                                                        <?php if (!empty($hubs[$zone['id']])): ?>
                                                            <optgroup label="<?= parcelText($zone['name']) ?>">
                                                                <?php foreach ($hubs[$zone['id']] as $hub): ?>
                                                                    <option data-zone="<?= (int) $zone['id'] ?>" value="<?= (int) $hub['id'] ?>"<?= (int) $zone['id'] === $selectedZone && (int) $hub['id'] === $selectedHub ? ' selected' : '' ?>><?= parcelText($hub['nom']) ?></option>
                                                                <?php endforeach; ?>
                                                            </optgroup>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                </select>
                                                <p class="courier-hint courier-hub-hint" id="courier-hub-hint" aria-live="polite" hidden></p>
                                                <?php $fieldError('hub_id'); ?>
                                            </div>
                                            <div><?php $input('cin', 'CIN', 'text', 'maxlength="20" autocapitalize="characters"', true); ?></div>
                                            <div><?php $input('ice', 'ICE (auto-entrepreneur)', 'text', 'maxlength="50" inputmode="numeric"'); ?></div>
                                        </div>
                                    </section>
                                </div>

                                <div class="courier-form-column">
                                    <section class="courier-card" aria-labelledby="courier-bank-title">
                                        <header class="courier-card-heading">
                                            <span class="courier-icon courier-icon-green" aria-hidden="true"><i class="ti ti-building-bank"></i></span>
                                            <h2 id="courier-bank-title">Coordonnées bancaires</h2>
                                        </header>
                                        <div class="courier-fields courier-fields-single">
                                            <div>
                                                <?php $courierLabel('nom_banque', 'Banque'); ?>
                                                <select<?= $fieldAttributes('nom_banque', 'form-select') ?>>
                                                    <option value="">Choisir une banque</option>
                                                    <?php foreach ($banks as $key => $name): ?>
                                                        <option value="<?= parcelText($key) ?>"<?= ($values['nom_banque'] ?? '') === $key ? ' selected' : '' ?>><?= parcelText($name) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <?php $fieldError('nom_banque'); ?>
                                            </div>
                                            <div><?php $input('rib', 'RIB', 'text', 'inputmode="numeric" maxlength="24" placeholder="24 chiffres"'); ?></div>
                                        </div>
                                    </section>

                                    <section class="courier-card" aria-labelledby="courier-documents-title">
                                        <header class="courier-card-heading">
                                            <span class="courier-icon courier-icon-amber" aria-hidden="true"><i class="ti ti-file-upload"></i></span>
                                            <div>
                                                <h2 id="courier-documents-title">Documents</h2>
                                                <p>Facultatifs · 10 Mo par fichier</p>
                                            </div>
                                        </header>
                                        <div class="courier-fields courier-fields-single">
                                            <div><?php $input('photo_profil', 'Photo de profil', 'file', 'accept=".jpg,.jpeg,.png,.gif"'); ?></div>
                                            <div><?php $input('fichier_cin', 'Copie du CIN (recto et verso)', 'file', 'accept=".jpg,.jpeg,.png,.pdf"'); ?></div>
                                            <div><?php $input('fichier_contrat', 'Contrat signé', 'file', 'accept=".jpg,.jpeg,.png,.pdf"'); ?></div>
                                            <div><?php $input('fichier_auto_entrepreneur', 'Attestation auto-entrepreneur (PDF)', 'file', 'accept=".pdf"'); ?></div>
                                        </div>
                                    </section>
                                </div>
                            </div>
                            <div class="courier-actions">
                                <p><span class="courier-required" aria-hidden="true">*</span> Champs obligatoires</p>
                                <div>
                                    <a class="btn courier-reset" href="<?= Admin_URL_ ?>Ajouter_Livreur">Réinitialiser</a>
                                    <button class="btn btn-primary courier-submit" type="submit">
                                        <i class="ti ti-device-floppy" aria-hidden="true"></i><span>Créer le compte</span>
                                    </button>
                                    <span class="visually-hidden" role="status" id="courier-submit-status"></span>
                                </div>
                            </div>
                        </form>
                    </main>
                    <?php require __DIR__ . '/includes/Footer.php'; ?>
                    <div class="content-backdrop fade"></div>
                </div>
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
    </div>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script>
        (() => {
            const form = document.getElementById('courier-form');
            const zone = form.elements.zone_id;
            const hub = form.elements.hub_id;
            const hint = document.getElementById('courier-hub-hint');
            const hubOptions = Array.from(hub.querySelectorAll('[data-zone]'));
            const placeholder = hub.options[0];
            const usePicker = typeof window.jQuery?.fn.selectpicker === 'function';
            const $hub = usePicker ? window.jQuery(hub) : null;
            const pickerOptions = {
                liveSearch: true, liveSearchNormalize: true, width: '100%', style: 'btn-default',
                liveSearchPlaceholder: 'Rechercher', noneResultsText: 'Aucun résultat pour {0}'
            };
            let renderedZone;

            function updateHubs() {
                if (renderedZone === zone.value) return;
                renderedZone = zone.value;

                const selected = hub.value;
                const options = hubOptions.filter(option => option.dataset.zone === zone.value);
                // This Bootstrap Select version appends to its previous results on refresh.
                if ($hub?.data('selectpicker')) $hub.selectpicker('destroy');
                hub.replaceChildren(placeholder, ...options.map(option => option.cloneNode(true)));
                hub.value = options.some(option => option.value === selected) ? selected : '';
                const unavailable = Boolean(zone.value) && options.length === 0;
                hub.disabled = options.length === 0;
                zone.setCustomValidity(unavailable ? 'Choisissez une zone disposant d’un hub actif.' : '');
                hint.textContent = unavailable ? 'Aucun hub actif dans cette zone. Choisissez une autre zone.'
                    : zone.value ? '' : 'Choisissez d’abord une zone.';
                hint.hidden = !hint.textContent;
                hint.classList.toggle('courier-hub-warning', unavailable);
                if (!$hub) return;

                $hub.selectpicker({
                    ...pickerOptions,
                    noneSelectedText: placeholder.textContent,
                    liveSearchPlaceholder: 'Rechercher un hub',
                    noneResultsText: 'Aucun hub trouvé.'
                });
                const wrapper = hub.parentElement;
                const button = wrapper.querySelector('button.dropdown-toggle');
                button.querySelector('.filter-option-inner-inner').id = 'courier-hub-current';
                button.setAttribute('aria-labelledby', 'courier-hub-label courier-hub-current');
                button.setAttribute('aria-required', 'true');
                button.setAttribute('aria-describedby', hub.getAttribute('aria-describedby'));
                if (hub.hasAttribute('aria-invalid')) button.setAttribute('aria-invalid', 'true');
                const search = wrapper.querySelector('.bs-searchbox input');
                search.setAttribute('aria-label', 'Rechercher un hub');
                // Bootstrap can open the menu with the arrow keys without dispatching a click.
                $hub.on('show.bs.select', () => $hub.selectpicker('setSize'));
                search.addEventListener('keydown', event => {
                    if (event.key !== 'Enter' || !search.getAttribute('aria-activedescendant')) return;
                    // Let Bootstrap Select apply the option before closing and restoring focus.
                    requestAnimationFrame(() => {
                        if (button.getAttribute('aria-expanded') === 'true') button.click();
                        button.focus();
                    });
                });
            }

            updateHubs();
            if (usePicker) {
                const $zone = window.jQuery(zone).selectpicker(pickerOptions);
                const button = zone.parentElement.querySelector('button.dropdown-toggle');
                button.setAttribute('aria-label', zone.labels[0].textContent.trim());
                for (const attribute of ['aria-invalid', 'aria-describedby']) {
                    if (zone.hasAttribute(attribute)) button.setAttribute(attribute, zone.getAttribute(attribute));
                }
                $zone.on('changed.bs.select', updateHubs);
            } else {
                zone.addEventListener('change', updateHubs);
            }

            const password = form.elements.mot_de_passe;
            const toggle = form.querySelector('.courier-password-toggle');
            toggle.hidden = false;
            toggle.addEventListener('click', () => {
                const show = password.type === 'password';
                password.type = show ? 'text' : 'password';
                toggle.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
                toggle.firstElementChild.className = show ? 'ti ti-eye-off' : 'ti ti-eye';
            });

            const submit = form.querySelector('.courier-submit');
            const status = document.getElementById('courier-submit-status');
            const setSaving = saving => {
                submit.disabled = saving;
                submit.querySelector('i').className = saving ? 'ti ti-loader-2' : 'ti ti-device-floppy';
                submit.querySelector('span').textContent = saving ? 'Enregistrement…' : 'Créer le compte';
                status.textContent = saving ? 'Enregistrement du compte en cours.' : '';
            };
            form.addEventListener('submit', () => setSaving(true));
            window.addEventListener('pageshow', () => setSaving(false));
            document.querySelector('[data-courier-error]')?.focus();
        })();
    </script>
</body>
</html>
