<?php
require "Config/config.php";
require 'operations/verify.php';

// Vérifier si l'ID est fourni
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: Liste_Colis");
    exit;
}

$colis_id = $_GET['id'];

// Récupérer les données du colis
$sql = "SELECT * FROM active_expeditions WHERE tracking_code = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$colis_id]);
$Colis = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$Colis) {
    header("Location: Liste_Colis");
    exit;
}

// Récupérer les listes pour les select
$sql = "SELECT stock_id, title FROM stock WHERE statu = 'Valide'";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$Stocks = $stmt->fetchAll(PDO::FETCH_ASSOC);

$Villes = valimexCityCatalog($pdo, true, (int) $Colis['ville_livraison_id']);

$sql = "SELECT code_vendeur, nom_store, telephone, id FROM vendeurs ORDER BY nom_store ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$Vendeurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// AJOUT : Récupérer la liste des livreurs (adapte la table/colonnes selon ta BDD)
$sql = "SELECT id, nom_complet, telephone FROM livreurs WHERE statut = 'Active' ORDER BY nom_complet ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$Livreurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
// FIN AJOUT

// Décomposer la valeur du vendeur pour pré-sélection
$selected_vendeur_value = $Colis['vendeur_id'] . '|' . $Colis['vendeur_name'] . '|' . $Colis['vendeur_phone'] . '|' . $Colis['vendeur_phone'];

// Trouver la ville correspondante pour les frais
$selected_ville = null;
foreach ($Villes as $Ville) {
    if ($Ville['id'] == $Colis['ville_livraison_id']
        && (valimexCityDeliveryFee($Ville, 'same') !== null || valimexCityDeliveryFee($Ville, 'other') !== null)) {
        $selected_ville = $Ville;
        break;
    }
}
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VitLiv | Modifier un Colis</title>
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
        .price-wrapper {
            position: relative;
            display: inline-flex;
            align-items: center;
            cursor: help;
        }
        .price-main {
            font-weight: 600;
            font-size: 15px;
        }
        .price-secondary {
            font-weight: normal;
            font-size: 13px;
            color: #a1acb8;
        }
        .price-details {
            position: absolute;
            left: 100%;
            top: 50%;
            transform: translateY(-50%) translateX(-15px);
            opacity: 0;
            visibility: hidden;
            background-color: var(--admin-accent);
            color: #fff;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 12px;
            white-space: nowrap;
            box-shadow: 0 0.25rem 1rem rgba(165, 163, 174, 0.45);
            transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            z-index: 100;
            margin-left: 12px;
            line-height: 1.6;
        }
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
        .price-wrapper:hover .price-details {
            opacity: 1;
            visibility: visible;
            transform: translateY(-50%) translateX(0);
        }
        .form-switch-lg .form-check-input {
            width: 2.5em;
            height: 1.3em;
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
                            <form class="form-repeater" action="operations/Edit/Colis" method="POST" enctype="multipart/form-data">
                                <?= valimexFormTokenField('admin-edit-parcel') ?>
                                <input type="hidden" name="colis_id" value="<?= $Colis['id'] ?>">
                                
                                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-6 row-gap-4">
                                    <div class="d-flex flex-column justify-content-center">
                                        <h4 class="mb-1">Modifier un Colis</h4>
                                        <p class="mb-0 text-muted">Tracking: <span class="fw-bold text-primary"><?= htmlspecialchars($Colis['tracking_code']) ?></span></p>
                                    </div>
                                    <div class="d-flex align-content-center flex-wrap gap-4">
                                        <a href="Liste_Colis" class="btn btn-label-secondary">Annuler</a>
                                        <button type="submit" name="update" class="btn btn-primary">
                                            <i class="ti ti-device-floppy me-1"></i> Enregistrer les modifications
                                        </button>
                                    </div>
                                </div>

                                <div class="row">
                                    <!-- Colonne principale -->
                                    <div class="col-12 col-lg-8">
                                        
                                        <!-- Carte Statut & Infos rapides -->
                                        <div class="card mb-6 border-primary border">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                                                    <div>
                                                        <span class="text-muted small">Statut actuel</span>
                                                        <div class="mt-1">
                                                            <?= parcelStatusBadge($Colis['status_code'], $Colis['statut'], 'fs-6 px-3 py-2') ?>
                                                        </div>
                                                    </div>
                                                    <div class="text-md-end">
                                                        <span class="text-muted small">Créé le</span>
                                                        <div class="fw-semibold"><?= date('d/m/Y H:i', strtotime($Colis['creation_date'])) ?></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Carte Frais de la ville -->
                                        <div class="card mb-6">
                                            <div class="card h-100">
                                                <div class="card-body d-flex align-items-end">
                                                    <div class="w-100">
                                                        <div class="row gy-3" id="Ville_Details">
                                                            <div class="col-md-3 col-6">
                                                                <div class="d-flex align-items-center">
                                                                    <div class="badge rounded bg-label-success me-4 p-2"><i class="ti ti-currency-dollar ti-lg"></i></div>
                                                                    <div class="card-info">
                                                                        <h5 class="mb-0" id="frais_livraison">
                                                                            <?= $selected_ville ? (valimexCityDeliveryFee($selected_ville, 'same') ?? '—') . ' / ' . (valimexCityDeliveryFee($selected_ville, 'other') ?? '—') : '—' ?>
                                                                        </h5>
                                                                        <small>Frais de livraison</small>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-3 col-6">
                                                                <div class="d-flex align-items-center">
                                                                    <div class="badge rounded bg-label-danger me-4 p-2"><i class="ti ti-x ti-lg"></i></div>
                                                                    <div class="card-info">
                                                                        <h5 class="mb-0" id="frais_annulation">
                                                                            <?= $selected_ville ? $selected_ville['frais_retour_m'] . ' / ' . $selected_ville['frais_retour_a'] : '--' ?>
                                                                        </h5>
                                                                        <small>Frais d'annulation</small>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-3 col-6">
                                                                <div class="d-flex align-items-center">
                                                                    <div class="badge rounded bg-label-warning me-4 p-2"><i class="ti ti-hexagon-minus ti-lg"></i></div>
                                                                    <div class="card-info">
                                                                        <h5 class="mb-0" id="frais_refus">
                                                                            <?= $selected_ville ? $selected_ville['frais_refus_m'] . ' / ' . $selected_ville['frais_refus_a'] : '--' ?>
                                                                        </h5>
                                                                        <small>Frais de refus</small>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-3 col-6">
                                                                <div class="d-flex align-items-center">
                                                                    <div class="badge rounded bg-label-primary me-4 p-2"><i class="ti ti-clock-24 ti-lg"></i></div>
                                                                    <div class="card-info">
                                                                        <h5 class="mb-0" id="delai">
                                                                            <?= $selected_ville ? $selected_ville['delai_min'] . '–' . $selected_ville['delai_max'] . ' h' : '--' ?>
                                                                        </h5>
                                                                        <small>Délai</small>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Informations Produit -->
                                        <div class="card mb-6">
                                            <div class="card-header d-flex justify-content-between align-items-center">
                                                <h5 class="card-title mb-0"><i class="ti ti-package me-2 text-primary"></i>Informations de produit</h5>
                                            </div>
                                            <div class="card-body">
                                                <div class="row g-4">
                                                    <div class="col-md-12">
                                                        <label class="form-label fw-semibold" for="ecommerce-product-Tracking">Tracking Code</label>
                                                        <input type="text" class="form-control" id="ecommerce-product-Tracking" placeholder="Tracking Code" name="Tracking_Code" value="<?= htmlspecialchars($Colis['tracking_code'] ?? '') ?>" aria-label="Tracking Code" />
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label for="Select_Vendeur" class="form-label fw-semibold">Vendeur *</label>
                                                        <select id="Select_Vendeur" name="Vendeur" class="selectpicker w-100" data-style="btn-default" data-live-search="true" data-live-search-normalize="true" required autocomplete="new-password">
                                                            <option value="">Sélectionnez Vendeur</option>
                                                            <?php foreach ($Vendeurs as $Vendeur): 
                                                                $v_val = $Vendeur["id"] . '|' . $Vendeur["nom_store"] . '|' . $Vendeur["code_vendeur"] . '|' . $Vendeur["telephone"];
                                                                $selected = ($Vendeur['id'] == $Colis['vendeur_id']) ? 'selected' : '';
                                                            ?>
                                                                <option value="<?= $v_val ?>" <?= $selected ?>>
                                                                    <?= $Vendeur["nom_store"] ?> | <?= $Vendeur["code_vendeur"] ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    
                                                    <div class="col-md-6">
                                                        <label class="form-label fw-semibold" for="ecommerce-product-title">Titre du produit</label>
                                                        <input type="text" class="form-control" id="ecommerce-product-title" placeholder="Titre du produit" name="title" value="<?= htmlspecialchars($Colis['title'] ?? '') ?>" aria-label="Titre du produit" />
                                                    </div>

                                                    <div class="col-md-6">
                                                        <label class="form-label fw-semibold" for="ecommerce-product-Quantite">Quantité</label>
                                                        <input type="number" class="form-control" id="ecommerce-product-Quantite" value="<?= $Colis['quantites'] ?>" name="quantites" aria-label="Quantité du produit" min="1" />
                                                    </div>

                                                    <div class="col-md-6">
                                                        <label class="form-label fw-semibold" for="ecommerce-product-Price">Prix (DH) *</label>
                                                        <div class="input-group">
                                                            <span class="input-group-text"><i class="ti ti-currency-dirham"></i></span>
                                                            <input type="number" step="0.01" class="form-control" id="ecommerce-product-Price" placeholder="0.00" name="prix" value="<?= $Colis['prix'] ?>" aria-label="Prix du produit" required />
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <label class="form-label fw-semibold" for="Select_Stock">Stock</label>
                                                        <select id="Select_Stock" name="stock_id" class="selectpicker w-100" data-style="btn-default" data-live-search="true">
                                                            <option value="">Sélectionnez un stock</option>
                                                            <?php foreach ($Stocks as $Stock): 
                                                                $selected = ($Stock['stock_id'] == $Colis['stock_id']) ? 'selected' : '';
                                                            ?>
                                                                <option value="<?= $Stock["stock_id"] ?>" <?= $selected ?>>
                                                                    <?= $Stock["title"] ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <label class="form-label fw-semibold" for="nature_colis">Nature du colis</label>
                                                        <select id="nature_colis" name="nature_colis" class="form-select">
                                                            <option value="Stock" <?= ($Colis['nature_colis'] == 'Stock') ? 'selected' : '' ?>>Stock</option>
                                                            <option value="Sample" <?= ($Colis['nature_colis'] == 'Sample') ? 'selected' : '' ?>>Sample</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Informations Client -->
                                        <div class="card mb-6">
                                            <div class="card-header">
                                                <h5 class="card-title mb-0"><i class="ti ti-user me-2 text-success"></i>Informations Client</h5>
                                            </div>
                                            <div class="card-body">
                                                <div class="row g-4">
                                                    <div class="col-md-6">
                                                        <label class="form-label fw-semibold" for="Destinataire">Destinataire *</label>
                                                        <input type="text" class="form-control" id="Destinataire" placeholder="Nom complet" name="client_name" value="<?= htmlspecialchars($Colis['client_name'] ?? '') ?>" required autocomplete="new-password" />
                                                    </div>
                                                    
                                                    <div class="col-md-6">
                                                        <label class="form-label fw-semibold" for="Phone">Numéro de téléphone *</label>
                                                        <div class="input-group">
                                                            <span class="input-group-text"><i class="ti ti-phone"></i></span>
                                                            <input type="tel" class="form-control" id="Phone" placeholder="06XXXXXXXX" name="client_phone" value="<?= htmlspecialchars($Colis['client_phone'] ?? '') ?>" required autocomplete="new-password" />
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <label for="Select_Delivery_Zone" class="form-label fw-semibold">Zone de livraison</label>
                                                        <select id="Select_Delivery_Zone" name="delivery_zone_id" class="form-select" data-filters-delivery-city="Select_Ville">
                                                            <option value="">Zone du colis si inchangé</option>
                                                            <?php foreach (valimexDeliveryZones($pdo) as $zone): ?>
                                                                <option value="<?= (int) $zone['id'] ?>"><?= parcelText($zone['name']) ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label for="Select_Ville" class="form-label fw-semibold">Ville de livraison *</label>
                                                        <select id="Select_Ville" data-city-rate-preview name="client_ville" class="selectpicker w-100" data-style="btn-default" data-hide-disabled="true" data-live-search="true" data-live-search-normalize="true" required autocomplete="new-password">
                                                            <option value="">Sélectionnez Ville</option>
                                                            <?php foreach ($Villes as $Ville):
                                                                $selected = ($Ville['id'] == $Colis['ville_livraison_id']) ? 'selected' : '';
                                                                $sameFee = valimexCityDeliveryFee($Ville, 'same');
                                                                $otherFee = valimexCityDeliveryFee($Ville, 'other');
                                                            ?>
                                                                <option data-tokens="<?= parcelText(implode(' ', $Ville['search_names'])) ?>" value="<?= (int) $Ville['id'] ?>"
                                                                    data-zones="<?= parcelText(implode(' ', $Ville['delivery_zone_ids'])) ?>"
                                                                    <?= $selected ?>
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
                                                    </div>

                                                    <div class="col-md-6">
                                                        <label class="form-label fw-semibold" for="Quartier">Quartier</label>
                                                        <input type="text" class="form-control" id="Quartier" placeholder="Quartier" name="client_quartier" value="<?= htmlspecialchars($Colis['client_quartier'] ?? '') ?>" />
                                                    </div>

                                                    <div class="col-12">
                                                        <label class="form-label fw-semibold" for="Adress">Adresse complète *</label>
                                                        <textarea class="form-control" id="Adress" placeholder="Adresse détaillée" name="client_adresse" rows="2"><?= htmlspecialchars($Colis['client_adresse'] ?? '') ?></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Informations Livraison / Tarifs -->
                                        <div class="card mb-6">
                                            <div class="card-header">
                                                <h5 class="card-title mb-0"><i class="ti ti-cash me-2 text-warning"></i>Tarifs & Livraison</h5>
                                            </div>
                                            <div class="card-body">
                                                <div class="row g-4">
                                                    <!-- AJOUT : Sélection du livreur -->
                                                    <div class="col-md-6">
                                                        <label for="Select_Livreur" class="form-label fw-semibold">Livreur</label>
                                                        <select id="Select_Livreur" name="livreur_id" class="selectpicker w-100" data-style="btn-default" data-live-search="true">
                                                            <option value="">Sélectionnez un livreur</option>
                                                            <?php foreach ($Livreurs as $Livreur): $selected = ($Livreur['id'] == ($Colis['livreur_id'] ?? '')) ? 'selected' : ''; ?>
                                                                <option value="<?= $Livreur["id"] ?>" <?= $selected ?>>
                                                                    <?= htmlspecialchars($Livreur["nom_complet"]) ?> | <?= htmlspecialchars($Livreur["telephone"] ?? '') ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <!-- FIN AJOUT -->

                                                    <div class="col-md-6">
                                                        <label class="form-label fw-semibold" for="tarif">Tarif de livraison (DH)</label>
                                                        <input type="number" step="0.01" class="form-control" id="tarif" name="tarif" value="<?= $Colis['tarif'] ?>" placeholder="0.00" />
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label fw-semibold" for="frais_retour">Frais de retour (DH)</label>
                                                        <input type="number" step="0.01" class="form-control" id="frais_retour" name="frais_retour" value="<?= $Colis['frais_retour'] ?>" placeholder="0.00" />
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label fw-semibold" for="frais_refus">Frais de refus (DH)</label>
                                                        <input type="number" step="0.01" class="form-control" id="frais_refus" name="frais_refus" value="<?= $Colis['frais_refus'] ?>" placeholder="0.00" />
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label fw-semibold" for="frais_livreur">Frais livreur (DH)</label>
                                                        <input type="number" step="0.01" class="form-control" id="frais_livreur" name="frais_livreur" value="<?= $Colis['frais_livreur'] ?>" placeholder="10.00" />
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                    </div>

                                    <!-- Colonne latérale -->
                                    <div class="col-12 col-lg-4">
                                        <div class="accordion" id="accordionWithIcon">
                                            
                                            <!-- Informations Colis -->
                                            <div class="card accordion-item active mb-4">
                                                <h2 class="accordion-header" id="headingDeliveryAddress">
                                                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseDeliveryAddress" aria-expanded="true" aria-controls="collapseDeliveryAddress">
                                                        <i class="ti ti-package me-2"></i>Options du Colis
                                                    </button>
                                                </h2>
                                                <div id="collapseDeliveryAddress" class="accordion-collapse collapse show" aria-labelledby="headingDeliveryAddress" data-bs-parent="#accordionWithIcon">
                                                    <div class="accordion-body">
                                                        <div class="row g-4">
                                                            
                                                            <div class="col-6">
                                                                <div class="form-check form-switch form-switch-lg">
                                                                    <input class="form-check-input" type="checkbox" id="switchOuvrir" value="1" name="is_ouvrable" <?= ($Colis['is_ouvrable'] == 1) ? 'checked' : '' ?>>
                                                                    <label class="form-check-label ms-2" for="switchOuvrir">
                                                                        <i class="ti ti-box-seam me-1"></i>Ouvrir
                                                                    </label>
                                                                </div>
                                                            </div>

                                                            <div class="col-6">
                                                                <div class="form-check form-switch form-switch-lg">
                                                                    <input class="form-check-input" type="checkbox" id="switchEchange" value="1" name="is_echange" <?= ($Colis['is_echange'] == 1) ? 'checked' : '' ?>>
                                                                    <label class="form-check-label ms-2" for="switchEchange">
                                                                        <i class="ti ti-exchange me-1"></i>Échange
                                                                    </label>
                                                                </div>
                                                            </div>

                                                            <div class="col-6">
                                                                <div class="form-check form-switch form-switch-lg">
                                                                    <input class="form-check-input" type="checkbox" id="switchFragile" value="1" name="is_fragile" <?= ($Colis['is_fragile'] == 1) ? 'checked' : '' ?>>
                                                                    <label class="form-check-label ms-2" for="switchFragile">
                                                                        <i class="ti ti-glass me-1"></i>Fragile
                                                                    </label>
                                                                </div>
                                                            </div>

                                                            <div class="col-6">
                                                                <div class="form-check form-switch form-switch-lg">
                                                                    <input class="form-check-input" type="checkbox" id="switchEssayage" value="1" name="is_essayage" <?= ($Colis['is_essayage'] == 1) ? 'checked' : '' ?>>
                                                                    <label class="form-check-label ms-2" for="switchEssayage">
                                                                        <i class="ti ti-shirt me-1"></i>Essayage
                                                                    </label>
                                                                </div>
                                                            </div>

                                                            <div class="col-12 mt-3">
                                                                <label class="form-label fw-semibold" for="commentaire">
                                                                    <i class="ti ti-message-circle me-1"></i>Commentaire
                                                                </label>
                                                                <textarea id="commentaire" rows="4" name="commentaire" class="form-control" placeholder="Ajoutez un commentaire..."><?= htmlspecialchars($Colis['commentaire'] ?? '') ?></textarea>
                                                            </div>

                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Statut Paiement -->
                                            <div class="card accordion-item mb-4">
                                                <h2 class="accordion-header" id="headingPayment">
                                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePayment" aria-expanded="false" aria-controls="collapsePayment">
                                                        <i class="ti ti-credit-card me-2"></i>Paiement
                                                    </button>
                                                </h2>
                                                <div id="collapsePayment" class="accordion-collapse collapse" aria-labelledby="headingPayment" data-bs-parent="#accordionWithIcon">
                                                    <div class="accordion-body">
                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold">Statut de paiement</label>
                                                            <select name="statut_paiement" class="form-select">
                                                                <option value="Non Payé" <?= ($Colis['statut_paiement'] == 'Non Payé') ? 'selected' : '' ?>>Non Payé</option>
                                                                <option value="En Cours de Paiement" <?= ($Colis['statut_paiement'] == 'En Cours de Paiement') ? 'selected' : '' ?>>En Cours de Paiement</option>
                                                                <option value="Payé" <?= ($Colis['statut_paiement'] == 'Payé') ? 'selected' : '' ?>>Payé</option>
                                                                <option value="Facturé" <?= ($Colis['statut_paiement'] == 'Facturé') ? 'selected' : '' ?>>Facturé</option>
                                                            </select>
                                                        </div>
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" id="payment_demanded" name="payment_demanded" value="1" <?= ($Colis['payment_demanded'] == 1) ? 'checked' : '' ?>>
                                                            <label class="form-check-label" for="payment_demanded">Paiement demandé</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Photo du colis -->
                                            <div class="card accordion-item mb-4">
                                                <h2 class="accordion-header" id="headingPhoto">
                                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePhoto" aria-expanded="false" aria-controls="collapsePhoto">
                                                        <i class="ti ti-camera me-2"></i>Photo du produit
                                                    </button>
                                                </h2>
                                                <div id="collapsePhoto" class="accordion-collapse collapse" aria-labelledby="headingPhoto" data-bs-parent="#accordionWithIcon">
                                                    <div class="accordion-body text-center">
                                                        <?php if (!empty($Colis['photo']) && $Colis['photo'] != 'product.png'): ?>
                                                            <?php $photoName = basename((string) $Colis['photo']); ?>
                                                            <?php $photoUrl = is_file(Cdn_Path_ . 'doc/Articles/' . $photoName) ? Cdn_URL_ . 'doc/Articles/' : 'uploads/products/'; ?>
                                                            <img src="<?= htmlspecialchars($photoUrl . rawurlencode($photoName), ENT_QUOTES, 'UTF-8') ?>" alt="Produit" class="img-fluid rounded mb-3" style="max-height: 150px;">
                                                        <?php else: ?>
                                                            <div class="bg-label-secondary rounded p-4 mb-3">
                                                                <i class="ti ti-photo ti-3x text-muted"></i>
                                                                <p class="text-muted mb-0 small mt-2">Aucune image</p>
                                                            </div>
                                                        <?php endif; ?>
                                                        <input type="file" class="form-control" name="photo" accept="image/*">
                                                        <small class="text-muted">Laissez vide pour conserver l'image actuelle</small>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Métadonnées (lecture seule) -->
                                            <div class="card">
                                                <div class="card-body">
                                                    <h6 class="card-title mb-3 text-muted"><i class="ti ti-info-circle me-2"></i>Informations système</h6>
                                                    <div class="d-flex justify-content-between mb-2">
                                                        <small class="text-muted">ID:</small>
                                                        <small class="fw-semibold">#<?= $Colis['id'] ?></small>
                                                    </div>
                                                    <div class="d-flex justify-content-between mb-2">
                                                        <small class="text-muted">Tracking:</small>
                                                        <small class="fw-semibold text-primary"><?= htmlspecialchars($Colis['tracking_code']) ?></small>
                                                    </div>
                                                    <?php if ($Colis['livreur_name']): ?>
                                                    <div class="d-flex justify-content-between mb-2">
                                                        <small class="text-muted">Livreur:</small>
                                                        <small class="fw-semibold"><?= htmlspecialchars($Colis['livreur_name']) ?></small>
                                                    </div>
                                                    <?php endif; ?>
                                                    <div class="d-flex justify-content-between mb-2">
                                                        <small class="text-muted">Dernière modif:</small>
                                                        <small class="fw-semibold"><?= date('d/m/Y H:i', strtotime($Colis['last_operation_date'])) ?></small>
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
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <!-- Main JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>

</body>
</html>
