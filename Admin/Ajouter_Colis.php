<?php
require "Config/config.php";
require 'operations/verify.php';

if (isset($_GET['quote_city'])) {
    $cityId = valimexLocationId($_GET['quote_city']);
    $sellerId = valimexLocationId($_GET['quote_seller'] ?? null);
    session_write_close();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: private, no-store');
    try {
        $rate = $cityId && $sellerId ? valimexDeliveryRate($pdo, $sellerId, $cityId, false, valimexLocationId($_GET['quote_zone'] ?? null)) : null;
        if (!$rate) http_response_code(404);
        echo json_encode(['rate' => $rate, 'message' => $rate ? null : 'Le tarif de cette ville est indisponible.'], JSON_INVALID_UTF8_SUBSTITUTE);
    } catch (DomainException $error) {
        http_response_code(422);
        echo json_encode(['rate' => null, 'message' => $error->getMessage()], JSON_INVALID_UTF8_SUBSTITUTE);
    }
    exit;
}

$sql = "SELECT stock_id, title FROM stock WHERE statu = 'Valide'";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$Stocks = $stmt->fetchAll(PDO::FETCH_ASSOC);

$Villes = valimexCityCatalog($pdo);
$deliveryZones = valimexDeliveryZones($pdo);

$sql = "SELECT code_vendeur, nom_store, telephone, id FROM vendeurs ORDER BY nom_store ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$Vendeurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VitLiv | Ajouter un Colis</title>
    <meta name="description" content="" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&ampdisplay=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/flag-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/quill/typography.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/quill/katex.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/quill/editor.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <style>
        /* الديزاين ديال Container اللي جامع الثمن */
        .price-wrapper {
            position: relative;
            display: inline-flex;
            align-items: center;
            cursor: help;
            /* كيبدل شكل لاسوري باش يبين بلي كاين تفاصيل */
        }

        /* الثمن اللول */
        .price-main {
            font-weight: 600;
            font-size: 15px;
        }

        /* الثمن التاني */
        .price-secondary {
            font-weight: normal;
            font-size: 13px;
            color: #a1acb8;
        }

        /* المربع اللي غايكون مخبي وغايبان فاش دير Hover */
        .price-details {
            position: absolute;
            left: 100%;
            /* باش يخرج من ليمن */
            top: 50%;
            transform: translateY(-50%) translateX(-15px);
            /* مخبي شوية لداخل */
            opacity: 0;
            visibility: hidden;
            background-color: var(--admin-accent);
            /* اللون الأزرق ديال Template ديالك */
            color: #fff;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 12px;
            white-space: nowrap;
            box-shadow: 0 0.25rem 1rem rgba(165, 163, 174, 0.45);
            transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            /* Animation زوينة فيها Bounce */
            z-index: 100;
            margin-left: 12px;
            line-height: 1.6;
        }

        /* المثلث الصغير اللي كيشير للثمن */
        .price-details::after {
            content: "";
            position: absolute;
            top: 50%;
            right: 100%;
            margin-top: -5px;
            border-width: 5px;
            border-style: solid;
            border-color: transparent var(--admin-accent) transparent transparent;
        }

        /* فاش كتحط لاسوري شنو كيوقع */
        .price-wrapper:hover .price-details {
            opacity: 1;
            visibility: visible;
            transform: translateY(-50%) translateX(0);
            /* كيخرج لبلاصتو الحقيقية */
        }
    </style>

    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
</head>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php include 'includes/Menu.php'; ?>
            <div class="layout-page">
                <?php include 'includes/Navbar.php'; ?>
                <div class="content-wrapper">
                    <div class="flex-grow-1 container-p-y container-fluid">
                        <div class="app-ecommerce">
                            <form class="form-repeater" action="operations/Add/Colis" method="POST" enctype="multipart/form-data">
                                <?= valimexFormTokenField('admin-create-parcel') ?>
                                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-6 row-gap-4">
                                    <div class="d-flex flex-column justify-content-center">
                                        <h4 class="mb-1">Ajouter un Colis</h4>
                                        <p class="mb-0"></p>
                                    </div>
                                    <div class="d-flex align-content-center flex-wrap gap-4">
                                        <button type="submit" name="draft" class="btn btn-label-primary">Enregistrer Comme Brouillon</button>
                                        <button type="submit" name="save" class="btn btn-primary">Enregistrer</button>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-12 col-lg-8">
                                        <div class="card mb-6">
                                            <div class="card h-100">
                                                <div class="card-body d-flex align-items-end">
                                                    <div class="w-100">
                                                        <div class="row gy-3" id="Ville_Details">
                                                            <div class="col-md-3 col-6">
                                                                <div class="d-flex align-items-center">
                                                                    <div class="badge rounded bg-label-success me-4 p-2"><i class="ti ti-currency-dollar ti-lg"></i></div>
                                                                    <div class="card-info">
                                                                        <h5 class="mb-0" id="frais_livraison">--</h5>
                                                                        <small>Frais de livraison</small>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-3 col-6">
                                                                <div class="d-flex align-items-center">
                                                                    <div class="badge rounded bg-label-danger me-4 p-2"><i class="ti ti-x ti-lg"></i></div>
                                                                    <div class="card-info">
                                                                        <h5 class="mb-0" id="frais_annulation">--</h5>
                                                                        <small>Frais de retour</small>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-3 col-6">
                                                                <div class="d-flex align-items-center">
                                                                    <div class="badge rounded bg-label-warning me-4 p-2"><i class="ti ti-hexagon-minus ti-lg"></i></div>
                                                                    <div class="card-info">
                                                                        <h5 class="mb-0" id="frais_refus">--</h5>
                                                                        <small>Frais de refus</small>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-3 col-6">
                                                                <div class="d-flex align-items-center">
                                                                    <div class="badge rounded bg-label-primary me-4 p-2"><i class="ti ti-clock-24 ti-lg"></i></div>
                                                                    <div class="card-info">
                                                                        <h5 class="mb-0" id="delai">--</h5>
                                                                        <small>Délai</small>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card mb-6">
                                            <div class="card-header">
                                                <h5 class="card-tile mb-0">Informations de produit</h5>
                                            </div>
                                            <div class="card-body">
                                                <div class="row mb-6">
                                                    <div class="mb-2 col-md-6">
                                                        <label for="Select_Vendeur" class="form-label">Vendeus *</label>
                                                        <select id="Select_Vendeur" name="Vendeur" class="selectpicker w-100" data-style="btn-default" data-live-search="true" data-live-search-normalize="true" required autocomplete="new-password">
                                                            <option value="">Sélectionnez Vendeur</option>
                                                            <?php foreach ($Vendeurs as $Vendeur): ?>
                                                                <option
                                                                    value="<?= $Vendeur["id"] ?>|<?= $Vendeur["nom_store"] ?>|<?= $Vendeur["code_vendeur"] ?>|<?= $Vendeur["telephone"] ?>">
                                                                    <?= $Vendeur["nom_store"] ?> | <?= $Vendeur["code_vendeur"] ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="mb-2 col-md-6">
                                                        <label class="form-label" for="ecommerce-product-title">Titre du produit</label>
                                                        <input type="text" class="form-control" id="ecommerce-product-title" placeholder="Titre du produit" name="title" aria-label="Titre du produit" />
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label" for="ecommerce-product-Quantite">Quantité</label>
                                                        <input type="number" class="form-control" id="ecommerce-product-Quantite" value="1" name="quantites" aria-label="Quantité du produit" />
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label" for="ecommerce-product-Price">Prix</label>
                                                        <input type="number" class="form-control" id="ecommerce-product-Price" placeholder="0 Dh" name="prix" aria-label="Prix du produit" required />
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="card mb-6">
                                            <div class="card-header">
                                                <h5 class="card-tile mb-0">Informations Client</button></h5>
                                            </div>
                                            <div class="card-body">
                                                <div class="row mb-6">
                                                    <div class="col-md-6 mb-2">
                                                        <label class="form-label" for="Destinataire">Destinataire *</button> </label>
                                                        <input type="text" class="form-control" id="Destinataire" placeholder="Destinataire" name="client_name" required autocomplete="new-password" />
                                                    </div>
                                                    <div class="col-md-6 mb-2">
                                                        <label class="form-label" for="Phone">Numéro de téléphone *</button> </label>
                                                        <input type="tel" class="form-control" id="Phone" placeholder="Numéro de téléphone" name="client_phone" required autocomplete="new-password" />
                                                    </div>
                                                    <div class="col-md-6 mb-2">
                                                        <label for="Select_Delivery_Zone" class="form-label">Zone de livraison</label>
                                                        <select id="Select_Delivery_Zone" name="delivery_zone_id" class="form-select" data-filters-delivery-city="Select_Ville">
                                                            <option value="">Toutes les zones</option>
                                                            <?php foreach ($deliveryZones as $zone): ?>
                                                                <option value="<?= (int) $zone['id'] ?>"><?= parcelText($zone['name']) ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6 mb-2">
                                                        <label for="Select_Ville" class="form-label">Ville *</label>
                                                        <select id="Select_Ville" data-city-rate-preview data-quote-seller="Select_Vendeur" aria-describedby="delivery-rate-message" name="client_ville" class="selectpicker w-100" data-style="btn-default" data-hide-disabled="true" data-live-search="true" data-live-search-normalize="true" required autocomplete="new-password">
                                                            <option value="">Sélectionnez Ville</option>
                                                            <?php foreach ($Villes as $Ville):
                                                                $sameFee = valimexCityDeliveryFee($Ville, 'same');
                                                                $otherFee = valimexCityDeliveryFee($Ville, 'other'); ?>
                                                                <option data-tokens="<?= parcelText(implode(' ', $Ville['search_names'])) ?>"
                                                                    data-zones="<?= parcelText(implode(' ', $Ville['delivery_zone_ids'])) ?>"
                                                                    value="<?= (int) $Ville['id'] ?>"
                                                                    data-livraison-m="<?= $sameFee ?>"
                                                                    data-livraison-a="<?= $otherFee ?>"
                                                                    <?php if ($sameFee !== null || $otherFee !== null): ?>
                                                                    data-annulation-m="<?= $Ville["frais_retour_m"] ?>"
                                                                    data-annulation-a="<?= $Ville["frais_retour_a"] ?>"
                                                                    data-refus-m="<?= $Ville["frais_refus_m"] ?>"
                                                                    data-refus-a="<?= $Ville["frais_refus_a"] ?>"
                                                                    data-delai-min="<?= $Ville["delai_min"] ?>"
                                                                    data-delai-max="<?= $Ville["delai_max"] ?>"
                                                                    <?php endif; ?>>
                                                                    <?= htmlspecialchars($Ville['city_label']) ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                        <small id="delivery-rate-message" role="status"></small>
                                                    </div>
                                                    <div class="col-md-6 mb-2">
                                                        <label class="form-label" for="Quartier">Quartier</button> </label>
                                                        <input type="text" class="form-control" id="Quartier" placeholder="Quartier" name="client_quartier" />
                                                    </div>
                                                    <div class="col-md-12">
                                                        <label class="form-label" for="Adress">Adresse *</button> </label>
                                                        <input type="text" class="form-control" id="Adress" placeholder="Adresse" name="client_adresse" />
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-12 col-lg-4">
                                        <div class="accordion" id="accordionWithIcon">
                                            <div class="card accordion-item active">
                                                <h2 class="accordion-header" id="headingDeliveryAddress">
                                                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseDeliveryAddress" aria-expanded="true" aria-controls="collapseDeliveryAddress">
                                                        <i class="ti ti-package me-2"></i>Informations de Colis
                                                    </button>
                                                </h2>
                                                <div id="collapseDeliveryAddress" class="accordion-collapse collapse show" aria-labelledby="headingDeliveryAddress" data-bs-parent="#collapsibleSection">
                                                    <div class="accordion-body">
                                                        <div class="row g-6">

                                                            <div class="col-6">
                                                                <label class="switch">
                                                                    <input type="checkbox" class="switch-input" value="oui" name="ouvrir" onchange="toggleRequired()" checked>
                                                                    <span class="switch-toggle-slider">
                                                                        <span class="switch-on">
                                                                            <i class="ti ti-check"></i>
                                                                        </span>
                                                                        <span class="switch-off">
                                                                            <i class="ti ti-x"></i>
                                                                        </span>
                                                                    </span>
                                                                    <span class="switch-label">Ouvrir</span>
                                                                </label>
                                                            </div>
                                                            <div class="col-6">
                                                                <label class="switch">
                                                                    <input type="checkbox" class="switch-input" value="oui" name="echange">
                                                                    <span class="switch-toggle-slider">
                                                                        <span class="switch-on">
                                                                            <i class="ti ti-check"></i>
                                                                        </span>
                                                                        <span class="switch-off">
                                                                            <i class="ti ti-x"></i>
                                                                        </span>
                                                                    </span>
                                                                    <span class="switch-label">Échange</span>
                                                                </label>
                                                            </div>
                                                            <div class="col-6">
                                                                <label class="switch">
                                                                    <input type="checkbox" class="switch-input" value="oui" name="fragile">
                                                                    <span class="switch-toggle-slider">
                                                                        <span class="switch-on">
                                                                            <i class="ti ti-check"></i>
                                                                        </span>
                                                                        <span class="switch-off">
                                                                            <i class="ti ti-x"></i>
                                                                        </span>
                                                                    </span>
                                                                    <span class="switch-label">Fragile</span>
                                                                </label>
                                                            </div>
                                                            <div class="col-6">
                                                                <label class="switch">
                                                                    <input type="checkbox" class="switch-input" value="oui" name="essayage" onchange="toggleRequired()" checked>
                                                                    <span class="switch-toggle-slider">
                                                                        <span class="switch-on">
                                                                            <i class="ti ti-check"></i>
                                                                        </span>
                                                                        <span class="switch-off">
                                                                            <i class="ti ti-x"></i>
                                                                        </span>
                                                                    </span>
                                                                    <span class="switch-label">Essayage</span>
                                                                </label>
                                                            </div>

                                                            <div class="col-12">
                                                                <label class="col-sm-3 col-form-label text-sm-start" for="collapsible-fullname" style="width: 100%;">Commentaire</label>
                                                                <div>
                                                                    <textarea id="autosize-demo" rows="3" name="commentaire" class="form-control" spellcheck="false" style="overflow: hidden; overflow-wrap: break-word; resize: none; text-align: start; height: 87px;"></textarea>
                                                                </div>
                                                            </div>

                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php include 'includes/Footer.php'; ?>
                    <div class="content-backdrop fade"></div>
                </div>
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
        <div class="drag-target"></div>
    </div>
    <!-- Core JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <!-- Vendors JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/quill/katex.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/dropzone/dropzone.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery-repeater/jquery-repeater.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/flatpickr/flatpickr.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/tagify/tagify.js"></script>
    <!-- Main JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <!-- Page JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/pages-account-settings-account.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/Nouvelle_Colis.js"></script>
</body>

</html>
