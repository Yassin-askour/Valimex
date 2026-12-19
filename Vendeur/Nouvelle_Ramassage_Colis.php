<?php
require __DIR__ . '/Config/config.php';
require __DIR__ . '/operations/verify.php';
require_once __DIR__ . '/includes/Parcel_Pickup.php';
require_once __DIR__ . '/includes/Parcel_Pickup_View.php';

$seller = (int) $user_id;
if (($_GET['pickup'] ?? null) === 'count') {
    sellerPickupJson(['eligible' => sellerPickupEligibleCount($pdo, $seller)]);
}

$pickupView = sellerPickupView($pdo, $seller);
$input = $_SESSION['pickup_input'] ?? [];
unset($_SESSION['pickup_input']);
$markup = sellerPickupMarkup($pickupView, $input['codes'] ?? []);
$canCreate = valimexCanRoute('seller', 'operations/Add/Ramassage_Colis', 'POST');
if ($canCreate) {
    $cities = valimexCityCatalog($pdo);
    $address = $pdo->prepare('SELECT adresse_complete FROM vendeurs WHERE id = ?');
    $address->execute([$seller]);
    $savedAddress = $input['address'] ?? htmlspecialchars_decode((string) $address->fetchColumn(), ENT_QUOTES);
    $savedCity = (string) ($input['city'] ?? $_SESSION['ville'] ?? '');
}
?>
<!doctype html>
<html lang="fr" class="valimex-seller light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />

    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css">
    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/seller-pickup.css?v=2">
</head>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php include 'includes/Menu.php'; ?>
            <div class="layout-page">
                <?php include 'includes/Navbar.php'; ?>
                <div class="content-wrapper">
                    <main class="flex-grow-1 container-fluid container-p-y seller-pickup">
                        <?php if (valimexCanRoute('seller', 'List_Ramassage')): ?>
                            <nav class="pickup-page-nav" aria-label="Pages de ramassage">
                                <span class="pickup-page-current" aria-current="page"><i class="ti ti-truck-loading" aria-hidden="true"></i>Nouvelle demande</span>
                                <a href="<?= parcelText(Vendeur_URL_ . 'List_Ramassage') ?>"><i class="ti ti-list-details" aria-hidden="true"></i>Liste des demandes</a>
                            </nav>
                        <?php endif; ?>
                        <?php if ($canCreate): ?>
                            <section class="card pickup-card" aria-labelledby="pickup-form-title">
                                <div class="pickup-heading">
                                    <span class="pickup-icon"><i class="ti ti-truck-loading" aria-hidden="true"></i></span>
                                    <h2 id="pickup-form-title">Nouvelle demande</h2>
                                    <span class="pickup-count" id="pickup-eligible-count"><?= $markup['eligible'] ?> éligibles</span>
                                </div>
                                <form id="pickup-form" action="<?= parcelText(Vendeur_URL_ . 'operations/Add/Ramassage_Colis') ?>" method="post">
                                    <?= valimexFormTokenField('seller-pickup') ?>
                                    <p id="pickup-feedback" class="pickup-feedback" role="status" tabindex="-1" hidden></p>
                                    <fieldset class="pickup-parcels">
                                        <legend>Colis à ramasser</legend>
                                        <div id="pickup-selector" <?= $markup['eligible'] ? '' : 'hidden' ?>>
                                            <label class="visually-hidden" for="pickup-search">Rechercher un colis</label>
                                            <input id="pickup-search" class="form-control" type="search" placeholder="Référence, produit ou ville" autocomplete="off" hidden>
                                            <button type="button" id="pickup-select-visible" class="btn btn-sm pickup-detail mt-2" hidden>Sélectionner les résultats</button>
                                            <div id="pickup-choices" class="pickup-choices"><?= $markup['choices'] ?></div>
                                            <p id="pickup-no-results" class="pickup-meta" hidden>Aucun colis ne correspond à la recherche.</p>
                                            <p id="pickup-selection" class="pickup-meta" aria-live="polite" hidden></p>
                                        </div>
                                        <p id="pickup-empty" class="pickup-empty" <?= $markup['eligible'] ? 'hidden' : '' ?>>
                                            <i class="ti ti-package" aria-hidden="true"></i>Aucun colis éligible au ramassage.
                                        </p>
                                    </fieldset>
                                    <div class="pickup-fields">
                                        <div>
                                            <label class="form-label" for="Select_Ville">Ville/Quartier du ramassage *</label>
                                            <select class="form-select" id="Select_Ville" name="ville" required>
                                                <option value="">Sélectionnez une ville</option>
                                                <?php foreach ($cities as $city): ?>
                                                    <option value="<?= (int) $city['id'] ?>" data-tokens="<?= parcelText(implode(' ', $city['search_names'])) ?>"
                                                        <?= $savedCity === (string) $city['id'] || $savedCity === $city['name'] ? 'selected' : '' ?>><?= parcelText($city['city_label']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label" for="Adresse">Adresse *</label>
                                            <input class="form-control" id="Adresse" name="Adresse" value="<?= parcelText($savedAddress) ?>" maxlength="255" required>
                                        </div>
                                    </div>
                                    <label class="form-label" for="Commentaire">Commentaire</label>
                                    <textarea class="form-control" id="Commentaire" name="Commentaire" rows="3" maxlength="255"><?= parcelText($input['comment'] ?? '') ?></textarea>
                                    <div class="pickup-actions">
                                        <button class="btn btn-primary" id="pickup-submit" type="submit" <?= $markup['eligible'] ? '' : 'disabled' ?>>
                                            <i class="ti ti-check" aria-hidden="true"></i>Enregistrer la demande
                                        </button>
                                    </div>
                                </form>
                            </section>
                        <?php endif; ?>
                        <section class="card pickup-card" aria-labelledby="pickup-pending-title">
                            <div class="pickup-heading">
                                <span class="pickup-icon pickup-icon-pending"><i class="ti ti-calendar-time" aria-hidden="true"></i></span>
                                <h2 id="pickup-pending-title">Demandes de ramassage en attente</h2>
                                <span class="pickup-count pickup-status" id="pickup-pending-count"><?= $markup['pending'] ?></span>
                            </div>
                            <div id="pickup-requests"><?= $markup['requests'] ?></div>
                            <div class="pickup-links">
                                <?php if (valimexCanRoute('seller', 'Nouvelle_Ramassage_Stock')): ?>
                                    <a href="<?= parcelText(Vendeur_URL_ . 'Nouvelle_Ramassage_Stock') ?>">Demander un ramassage de stock</a>
                                <?php endif; ?>
                            </div>
                        </section>
                    </main>
                    <?php include 'includes/Footer.php'; ?>
                    <div class="content-backdrop fade"></div>
                </div>
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
        <div class="drag-target"></div>
    </div>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <!-- Main JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.js"></script>
    <script defer src="<?= Cdn_URL_ ?>assets/js/Nouvelle_Ramassage_Colis.js?v=2"></script>
</body>
</html>
