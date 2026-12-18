<?php
require __DIR__ . '/Config/config.php';
require __DIR__ . '/operations/verify.php';
require __DIR__ . '/includes/Parcel_Pricing.php';

require __DIR__ . '/includes/Parcel_Entry_Language.php';
require __DIR__ . '/includes/Parcel_Series.php';

$series = sellerSeriesRead($pdo, $user_id);
if (isset($_GET['labels'])) sellerSeriesPrint($series);
$panel = sellerSeriesPanel($series);
$t = 'parcelEntryText';
$entryLang = parcelEntryArabic() ? 'ar' : 'fr';
$entryDir = parcelEntryArabic() ? 'rtl' : 'ltr';
$cities = valimexCityCatalog($pdo);
$previous = $_SESSION['parcel_form'] ?? [];
unset($_SESSION['parcel_form']);
$old = $previous['old'] ?? [];
$errors = $previous['errors'] ?? [];
$mode = ($old['product_mode'] ?? '') === 'stock' ? 'stock' : 'manual';
$_SESSION['parcel_csrf'] ??= bin2hex(random_bytes(32));
$key = $previous['key'] ?? bin2hex(random_bytes(16));
$selectedCity = (int) substr(strrchr('|' . ($old['client_ville'] ?? ''), '|'), 1);
$selected = [];
if (!empty($previous['items'])) {
    $ids = array_keys($previous['items']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id, title, stock_id AS reference, photo, quantites_disponibles AS available
        FROM stock WHERE vendeur_id = ? AND id IN ($placeholders) ORDER BY id");
    $stmt->execute(array_merge([$user_id], $ids));
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
        $item['quantity'] = $previous['items'][$item['id']];
        $item['photo'] = sellerStockPhoto($item['photo']);
        $selected[] = $item;
    }
}
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$err = static function (string $field) use ($errors, $e): void {
    echo '<p class="parcel-error" id="' . $field . '-error" data-error="' . $field . '"'
        . (empty($errors[$field]) ? ' hidden' : '') . '>' . $e($errors[$field] ?? '') . '</p>';
};
$invalid = static fn (string $field): string => empty($errors[$field]) ? 'false' : 'true';
?>
<!doctype html>
<html lang="fr" class="valimex-seller parcel-workspace light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css">
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/parcel-entry.css?v=5">
</head>
<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        <?php include __DIR__ . '/includes/Menu.php'; ?>
        <div class="layout-page">
            <?php
            $sellerPageTitle = $t('Ajouter un colis');
            $parcelEntryToolbar = static function () use ($panel, $t, $entryLang, $entryDir): void {
                if (!valimexCanRoute('seller', 'Nouvelle_Ramassage_Colis')) return;
                ?>
                <a id="series-pickup" href="<?= parcelText(Vendeur_URL_ . 'Nouvelle_Ramassage_Colis') ?>"
                    class="btn btn-primary" lang="<?= $entryLang ?>" dir="<?= $entryDir ?>" <?= $panel['count'] ? '' : 'hidden' ?>>
                    <i class="ti ti-truck-delivery" aria-hidden="true"></i><?= $t('Demander un ramassage') ?>
                    <span><?= $panel['count'] ?></span>
                </a>
                <?php
            };
            include __DIR__ . '/includes/Navbar.php';
            ?>
            <div class="content-wrapper">
                <main class="flex-grow-1 container-fluid container-p-y" lang="<?= $entryLang ?>" dir="<?= $entryDir ?>">
                    <script type="application/json" id="parcel-language"><?= json_encode(parcelEntryTranslations(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
                    <div id="parcel-confirmed" role="status" aria-live="polite" aria-atomic="true" hidden>
                        <i class="ti ti-circle-check" aria-hidden="true"></i>
                        <span><?= $t('Colis créé') ?> <bdi id="confirmed-code"></bdi> · <bdi id="confirmed-city"></bdi></span>
                        <a id="confirmed-link"><?= $t('Voir le colis') ?><i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
                    </div>
                    <form class="parcel-entry" id="parcel-entry" action="<?= $e(Vendeur_URL_ . 'operations/Add/Colis') ?>" method="post" autocomplete="off"
                        enctype="multipart/form-data" data-options="<?= $e(Vendeur_URL_ . 'operations/Get/Parcel_Options') ?>">
                        <input type="hidden" name="lang" value="<?= $entryLang ?>">
                        <input type="hidden" name="parcel_series" value="<?= $panel['number'] ?>">
                        <input type="hidden" name="parcel_signature" value="<?= sellerParcelIntent($key, $user_id) ?>">
                        <input type="hidden" name="parcel_csrf" value="<?= $e($_SESSION['parcel_csrf']) ?>">
                        <input type="hidden" name="parcel_request" value="<?= $e($key) ?>">
                        <div class="parcel-form-alert" id="parcel-feedback" role="alert" tabindex="-1" <?= $errors ? '' : 'hidden' ?>>
                            <span><?= $e($errors['form'] ?? $t('Vérifiez les champs indiqués pour enregistrer le colis.')) ?></span>
                            <button type="button" class="btn btn-sm parcel-secondary" id="parcel-check" hidden><?= $t('Vérifier la création') ?></button>
                        </div>
                        <div class="parcel-layout">
                            <div class="parcel-main">
                                <section class="parcel-card" aria-labelledby="recipient-heading">
                                    <header class="parcel-section-heading">
                                        <span class="parcel-section-icon"><i class="ti ti-map-pin" aria-hidden="true"></i></span>
                                        <h2 id="recipient-heading"><?= $t('Destinataire') ?></h2>
                                    </header>
                                    <div class="parcel-fields">
                                        <div>
                                            <label for="recipient-name"><?= $t('Nom du destinataire') ?> <span class="parcel-required" aria-hidden="true">*</span></label>
                                            <input class="form-control" id="recipient-name" name="client_name" type="text" autocomplete="off" maxlength="150" required
                                                value="<?= $e($old['client_name'] ?? '') ?>" aria-invalid="<?= $invalid('client_name') ?>" aria-describedby="client_name-error">
                                            <?php $err('client_name'); ?>
                                        </div>
                                        <div>
                                            <label for="recipient-phone"><?= $t('Numéro de téléphone') ?> <span class="parcel-required" aria-hidden="true">*</span></label>
                                            <input class="form-control" id="recipient-phone" name="client_phone" type="tel" autocomplete="off" maxlength="50" required
                                                value="<?= $e($old['client_phone'] ?? '') ?>" aria-invalid="<?= $invalid('client_phone') ?>" aria-describedby="client_phone-error">
                                            <?php $err('client_phone'); ?>
                                        </div>
                                        <div class="parcel-city">
                                            <label for="recipient-city" id="recipient-city-label"><?= $t('Ville de livraison') ?> <span class="parcel-required" aria-hidden="true">*</span></label>
                                            <select class="form-select" id="recipient-city" dir="<?= $entryDir ?>" name="client_ville" required aria-describedby="client_ville-error parcel-rate-note" aria-invalid="<?= $invalid('client_ville') ?>">
                                                <option value=""><?= $t('Rechercher une ville') ?></option>
                                                <?php foreach ($cities as $city): ?>
                                                    <option value="<?= $e($city['id']) ?>" data-tokens="<?= $e(implode(' ', $city['search_names'])) ?>" <?= $selectedCity === (int) $city['id'] ? 'selected' : '' ?>><?= $e($city['city_label']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <?php $err('client_ville'); ?>
                                        </div>
                                        <div class="parcel-fees" aria-live="polite" aria-atomic="true">
                                            <dl>
                                                <?php foreach (['same' => 'Même ville', 'other' => 'Autre ville'] as $case => $label): ?>
                                                    <div class="parcel-rate" data-rate-case="<?= $case ?>">
                                                        <dt><?= $t('Frais de livraison') ?> · <?= $t($label) ?></dt>
                                                        <dd><strong data-rate="<?= $case ?>">—</strong><span class="parcel-rate-applied" hidden><?= $t('Tarif appliqué') ?></span></dd>
                                                    </div>
                                                <?php endforeach; ?>
                                            </dl>
                                            <p id="parcel-rate-note"><?= $t('Sélectionnez une ville pour afficher ses tarifs.') ?></p>
                                            <button type="button" class="btn btn-sm parcel-secondary" id="parcel-rate-retry" hidden><?= $t('Réessayer') ?></button>
                                        </div>
                                        <div>
                                            <label for="recipient-district"><?= $t('Quartier') ?></label>
                                            <input class="form-control" id="recipient-district" type="text" name="client_quartier" maxlength="150"
                                                value="<?= $e($old['client_quartier'] ?? '') ?>" aria-invalid="<?= $invalid('client_quartier') ?>" aria-describedby="client_quartier-error">
                                            <?php $err('client_quartier'); ?>
                                        </div>
                                        <div>
                                            <label for="recipient-address"><?= $t('Adresse') ?> <span class="parcel-required" aria-hidden="true">*</span></label>
                                            <input class="form-control" id="recipient-address" type="text" name="client_adresse" autocomplete="off" maxlength="1000" required
                                                value="<?= $e($old['client_adresse'] ?? '') ?>" aria-invalid="<?= $invalid('client_adresse') ?>" aria-describedby="client_adresse-error">
                                            <?php $err('client_adresse'); ?>
                                        </div>
                                    </div>
                                </section>

                                <section class="parcel-card" aria-labelledby="products-heading">
                                    <header class="parcel-section-heading">
                                        <span class="parcel-section-icon"><i class="ti ti-package" aria-hidden="true"></i></span>
                                        <h2 id="products-heading"><?= $t('Produits et montant') ?></h2>
                                        <button type="button" id="parcel-clear-products" class="btn btn-sm btn-text-primary">
                                            <i class="ti ti-eraser" aria-hidden="true"></i><?= $t('Effacer les champs produit') ?>
                                        </button>
                                    </header>
                                    <fieldset class="parcel-modes" aria-label="<?= $t('Mode de saisie') ?>">
                                        <label>
                                            <input name="product_mode" value="manual" type="radio" <?= $mode === 'manual' ? 'checked' : '' ?> aria-controls="parcel-manual">
                                            <span><i class="ti ti-pencil" aria-hidden="true"></i> <?= $t('Saisie manuelle') ?></span>
                                        </label>
                                        <label>
                                            <input name="product_mode" value="stock" type="radio" <?= $mode === 'stock' ? 'checked' : '' ?> aria-controls="parcel-stock">
                                            <span><i class="ti ti-box-seam" aria-hidden="true"></i> <?= $t('Depuis mon stock') ?></span>
                                        </label>
                                    </fieldset>

                                    <fieldset class="parcel-mode-panel" id="parcel-manual" <?= $mode === 'manual' ? '' : 'hidden disabled' ?>>
                                        <div class="parcel-fields parcel-manual-fields">
                                            <div>
                                                <label for="parcel-title"><?= $t('Titre du produit') ?></label>
                                                <input class="form-control" id="parcel-title" name="title" maxlength="255" placeholder="<?= $t('Ex. T-shirt blanc') ?>"
                                                    value="<?= $e($old['title'] ?? '') ?>" aria-invalid="<?= $invalid('title') ?>" aria-describedby="title-error">
                                                <?php $err('title'); ?>
                                            </div>
                                            <div>
                                                <label for="parcel-quantity"><?= $t('Quantité') ?> <span class="parcel-required" aria-hidden="true">*</span></label>
                                                <input class="form-control" id="parcel-quantity" name="quantites" type="number" min="1" max="2147483647" required
                                                    value="<?= $e($old['quantites'] ?? '1') ?>" aria-invalid="<?= $invalid('quantites') ?>" aria-describedby="quantites-error">
                                                <?php $err('quantites'); ?>
                                            </div>
                                        </div>
                                        <div class="parcel-photo">
                                            <div class="parcel-photo-preview" id="parcel-photo-placeholder"><i class="ti ti-photo" aria-hidden="true"></i></div>
                                            <img class="parcel-photo-preview" id="parcel-photo-preview" alt="<?= $t('Aperçu de la photo du produit') ?>" hidden>
                                            <div>
                                                <span class="parcel-photo-label" id="parcel-photo-label"><?= $t('Photo du produit') ?></span>
                                                <div class="parcel-photo-actions">
                                                    <label class="btn btn-sm parcel-secondary" for="parcel-photo">
                                                        <input class="visually-hidden" id="parcel-photo" type="file" name="_file1" accept=".jpg,.jpeg,.png,.gif" aria-labelledby="parcel-photo-label" aria-describedby="parcel-photo-help _file1-error" aria-invalid="<?= $invalid('_file1') ?>">
                                                        <i class="ti ti-upload" aria-hidden="true"></i> <?= $t('Choisir une photo') ?>
                                                    </label>
                                                    <span id="parcel-photo-name" class="parcel-hint" role="status"></span>
                                                    <button class="btn btn-sm parcel-secondary" id="parcel-remove-photo" type="button" hidden><?= $t('Retirer') ?></button>
                                                </div>
                                                <p id="parcel-photo-help" class="parcel-hint"><?= $t('JPG, PNG ou GIF · 1 Mo maximum') ?></p>
                                                <?php $err('_file1'); ?>
                                            </div>
                                        </div>
                                    </fieldset>

                                    <fieldset class="parcel-mode-panel" id="parcel-stock" <?= $mode === 'stock' ? '' : 'hidden disabled' ?>>
                                        <noscript><p><?= $t('Activez JavaScript pour sélectionner des produits du stock.') ?></p></noscript>
                                        <div class="parcel-stock-search">
                                            <label for="parcel-stock-search"><?= $t('Rechercher dans mon stock') ?></label>
                                            <input class="form-control" id="parcel-stock-search" type="search" maxlength="100" placeholder="<?= $t('Nom ou référence') ?>" autocomplete="off">
                                        </div>
                                        <p id="parcel-stock-status" class="parcel-stock-status" role="status"></p>
                                        <table class="parcel-stock-table" id="parcel-stock-table" hidden>
                                            <thead><tr><th scope="col"><?= $t('Produit') ?></th><th scope="col"><?= $t('Disponible') ?></th><th scope="col"><span class="visually-hidden"><?= $t('Action') ?></span></th></tr></thead>
                                            <tbody id="parcel-stock-results"></tbody>
                                        </table>
                                        <div class="parcel-stock-pagination" id="parcel-stock-pagination" hidden>
                                            <button class="btn btn-sm parcel-secondary" type="button" id="parcel-stock-prev"><i class="ti ti-chevron-left" aria-hidden="true"></i> <?= $t('Précédent') ?></button>
                                            <span id="parcel-stock-page"></span>
                                            <button class="btn btn-sm parcel-secondary" type="button" id="parcel-stock-next"><?= $t('Suivant') ?> <i class="ti ti-chevron-right" aria-hidden="true"></i></button>
                                        </div>
                                        <div class="parcel-selected">
                                            <h3><?= $t('Produits sélectionnés') ?></h3>
                                            <p id="parcel-selected-empty" class="parcel-hint"><?= $t('Ajoutez un produit depuis votre stock.') ?></p>
                                            <ul id="parcel-selected-items" aria-label="<?= $t('Produits sélectionnés') ?>"></ul>
                                            <?php $err('stock_qty'); ?>
                                            <p class="visually-hidden" id="parcel-stock-announcement" role="status"></p>
                                        </div>
                                        <script type="application/json" id="parcel-stock-initial"><?= json_encode($selected, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
                                    </fieldset>

                                    <div class="parcel-amount">
                                        <label for="parcel-amount"><?= $t('Montant à encaisser') ?> <span class="parcel-required" aria-hidden="true">*</span></label>
                                        <div class="parcel-currency">
                                            <input class="form-control" id="parcel-amount" name="prix" inputmode="decimal" maxlength="11" required placeholder="0,00"
                                                value="<?= $e($old['prix'] ?? '') ?>" aria-invalid="<?= $invalid('prix') ?>" aria-describedby="parcel-amount-help prix-error">
                                            <span aria-hidden="true"><?= $t('DH') ?></span>
                                        </div>
                                        <p id="parcel-amount-help" class="parcel-hint"><?= $t('Montant total demandé au destinataire. Les frais de livraison sont déduits du versement.') ?></p>
                                        <?php $err('prix'); ?>
                                    </div>
                                </section>
                            </div>

                            <div class="parcel-side">
                                <section class="parcel-card parcel-options" aria-labelledby="options-heading">
                                    <header class="parcel-section-heading">
                                        <span class="parcel-section-icon"><i class="ti ti-adjustments" aria-hidden="true"></i></span>
                                        <h2 id="options-heading"><?= $t('Options du colis') ?></h2>
                                    </header>
                                    <div class="parcel-switches">
                                        <?php foreach (['ouvrir' => ['Ouvrir', 'package'], 'echange' => ['Échange', 'arrows-exchange'],
                                            'fragile' => ['Fragile', 'glass'], 'essayage' => ['Essayage', 'shirt']] as $field => [$label, $icon]): ?>
                                            <label class="parcel-switch">
                                                <span><i class="ti ti-<?= $icon ?>" aria-hidden="true"></i><?= $e($t($label)) ?></span>
                                                <input type="checkbox" name="<?= $field ?>" value="oui" role="switch" <?= ($old[$field] ?? in_array($field, ['ouvrir', 'essayage'], true)) ? 'checked' : '' ?>>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                    <label for="parcel-comment"><?= $t('Commentaire') ?> <span class="parcel-required" id="parcel-comment-required" aria-hidden="true" <?= (($old['ouvrir'] ?? true) && ($old['essayage'] ?? true)) ? 'hidden' : '' ?>>*</span></label>
                                    <textarea class="form-control" id="parcel-comment" name="commentaire" rows="4" maxlength="5000" aria-describedby="parcel-comment-help commentaire-error"
                                        aria-invalid="<?= $invalid('commentaire') ?>" <?= (($old['ouvrir'] ?? true) && ($old['essayage'] ?? true)) ? '' : 'required' ?>><?= $e($old['commentaire'] ?? '') ?></textarea>
                                    <p class="parcel-hint" id="parcel-comment-help"><?= $t('Requis si l’ouverture ou l’essayage est désactivé.') ?></p>
                                    <?php $err('commentaire'); ?>
                                </section>
                                <section class="parcel-card parcel-series" id="parcel-series" aria-labelledby="series-title" data-version="<?= $panel['version'] ?>">
                                    <?= $panel['html'] ?>
                                </section>
                            </div>
                        </div>
                        <div class="parcel-save">
                            <?php if (valimexCanRoute('seller', 'List_Colis')): ?>
                                <a href="<?= $e(Vendeur_URL_ . 'List_Colis') ?>"><?= $t('Liste des colis') ?></a>
                            <?php endif; ?>
                            <span id="parcel-progress" role="status" hidden><span class="spinner-border spinner-border-sm" aria-hidden="true"></span> <?= $t('Création en cours…') ?></span>
                            <button class="btn btn-primary" type="submit" name="save" value="1" id="parcel-create">
                                <i class="ti ti-check" aria-hidden="true"></i><?= $t('Créer le colis') ?>
                            </button>
                            <button class="btn btn-outline-primary" type="submit" name="save" value="continue" id="parcel-continue" aria-keyshortcuts="Control+Enter Meta+Enter" hidden>
                                <i class="ti ti-plus" aria-hidden="true"></i><?= $t('Créer et continuer') ?><kbd dir="ltr">Ctrl ↵</kbd>
                            </button>
                        </div>
                    </form>
                </main>
                <?php include __DIR__ . '/includes/Footer.php'; ?>
                <div class="content-backdrop fade"></div>
            </div>
        </div>
    </div>
    <div class="layout-overlay layout-menu-toggle"></div>
    <div class="drag-target"></div>
</div>
<div class="modal" id="series-dialog" tabindex="-1" aria-hidden="true" aria-labelledby="series-dialog-title"
    aria-describedby="series-description" lang="<?= $entryLang ?>" dir="<?= $entryDir ?>">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="series-dialog-title"><?= $t('Terminer la série ?') ?></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= $t('Fermer') ?>"></button>
            </div>
            <div class="modal-body">
                <p id="series-description"><?= $t('Une nouvelle série vide s’ouvrira. Vos colis resteront dans la liste, avec leur statut et leur historique.') ?></p>
                <div class="alert alert-danger" id="series-error" role="alert" hidden></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= $t('Annuler') ?></button>
                <button type="button" class="btn btn-primary" id="series-close"><?= $t('Terminer la série') ?></button>
            </div>
        </div>
    </div>
</div>
<script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
<script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
<script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
<script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
<script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
<script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
<script src="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.js"></script>
<script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
<script defer src="<?= Cdn_URL_ ?>assets/js/Nouvelle_Colis.js?v=9"></script>
</body>
</html>
