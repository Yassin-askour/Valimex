<?php
require "Config/config.php";
require 'operations/verify.php';
require __DIR__ . '/includes/Parcel_Record.php';
$colisId = $_GET['id'] ?? '';
$_Coli = is_string($colisId) && $colisId !== '' ? findSellerParcel($pdo, $user_id, $colisId) : null;
if (!$_Coli) {
    message('Colis introuvable.', 'List_Colis', 'error');
}

$sql = "SELECT * FROM stock WHERE statu = 'Valide'";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$Stocks = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sql = "SELECT * FROM active_legacy_parcels WHERE vendeur_id = :vendeur_id AND statu IN ('Annule', 'Refuse')";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':vendeur_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$AnnuledColis = $stmt->fetchAll(PDO::FETCH_ASSOC);

$Villes = valimexCityCatalog($pdo, true, (int) ($_Coli['ville_livraison_id'] ?? 0));

?>
<!doctype html>
<html lang="fr" class="valimex-seller light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />


    <meta name="description" content="" />


    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />

    <!-- Icons -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/flag-icons.css" />

    <!-- Core CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />

    <!-- Vendors CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/quill/typography.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/quill/katex.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/quill/editor.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />


    <!-- Helpers -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>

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
                            <form class="form-repeater" action="operations/Modifier/Colis" method="POST" enctype="multipart/form-data">
                                <input type="hidden" id="ecommerce-product-code" name="code" value="<?= $_Coli["colis_id"] ?>" />
                                <!-- Add Product -->
                                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-6 row-gap-4">
                                    <div class="d-flex flex-column justify-content-center">
                                        <h4 class="mb-1">Modifier Colis (<?= $_Coli["colis_id"] ?>)</h4>
                                        <p class="mb-0"></p>
                                    </div>
                                    <div class="d-flex align-content-center flex-wrap gap-4">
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
                                                                        <small>Frais d'annulation</small>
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
                                        <!-- Product Information -->
                                        <div class="card mb-6">
                                            <div class="card-header">
                                                <h5 class="card-tile mb-0">Informations de produit</h5>
                                            </div>
                                            <div class="card-body" style="padding-bottom: 0;">
                                                <div class="d-flex align-items-start align-items-sm-center gap-6">
                                                    <img src="<?= Cdn_URL_ ?><?= !$_Coli['photo'] || $_Coli['photo'] === 'product.png' ? 'assets/img/avatars/product.png' : 'doc/Articles/' . rawurlencode(basename($_Coli['photo'])) ?>" alt="Photo du produit" class="d-block w-px-100 h-px-100 rounded" id="uploadedAvatar">
                                                    <div class="button-wrapper">
                                                        <label for="upload" class="btn btn-primary me-3 mb-4 waves-effect waves-light" tabindex="0">
                                                            <span class="d-none d-sm-block">Téléverser la photo</span>
                                                            <i class="ti ti-upload d-block d-sm-none"></i>
                                                            <input type="file" id="upload" name="_file1" class="account-file-input" hidden="" accept="image/png, image/jpeg">
                                                        </label>
                                                        <button type="button" class="btn btn-label-secondary account-image-reset mb-4 waves-effect">
                                                            <i class="ti ti-refresh-dot d-block d-sm-none"></i>
                                                            <span class="d-none d-sm-block">Réinitialiser</span>
                                                        </button>
                                                        <div>Formats acceptés : JPG, GIF ou PNG. Taille maximale : 1 Mo</div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="card-body">
                                                <div class="row mb-6">
                                                    <div class="mb-6 col-12">
                                                        <label class="form-label" for="ecommerce-product-title">Titre du produit</label>
                                                        <input type="text" class="form-control" id="ecommerce-product-title" value="<?= $_Coli["title"] ?>" placeholder="Titre du produit" name="title" aria-label="Titre du produit" />
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label" for="ecommerce-product-Quantite">Quantité</label>
                                                        <input type="number" class="form-control" id="ecommerce-product-Quantite" value="<?= $_Coli["quantites"] ?>" name="quantites" aria-label="Quantité du produit" />
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label" for="ecommerce-product-Price">Prix</label>
                                                        <input type="number" class="form-control" id="ecommerce-product-Price" value="<?= $_Coli["prix"] ?>" placeholder="0 Dh" name="prix" aria-label="Prix du produit" required />
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <!-- Client Information -->
                                        <div class="card mb-6">
                                            <div class="card-header">
                                                <h5 class="card-tile mb-0">Informations Client</button></h5>
                                            </div>
                                            <div class="card-body">
                                                <div class="row mb-6">
                                                    <div class="col-md-6 mb-2">
                                                        <label class="form-label" for="Destinataire">Destinataire *</button> </label>
                                                        <input type="text" class="form-control" id="Destinataire" value="<?= $_Coli["client_name"] ?>" placeholder="Destinataire" oninput="validateInput(this)" name="client_name" required autocomplete="new-password" />
                                                    </div>
                                                    <div class="col-md-6 mb-2">
                                                        <label class="form-label" for="Phone">Numéro de téléphone *</button> </label>
                                                        <input type="tel" class="form-control" id="Phone" value="<?= $_Coli["client_phone"] ?>" placeholder="Numéro de téléphone" name="client_phone" required autocomplete="new-password" />
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label for="Select_Delivery_Zone" class="form-label">Zone de livraison</label>
                                                        <select id="Select_Delivery_Zone" name="delivery_zone_id" class="form-select" data-filters-delivery-city="Select_Ville">
                                                            <option value="">Zone du colis si inchangé</option>
                                                            <?php foreach (valimexDeliveryZones($pdo) as $zone): ?>
                                                                <option value="<?= (int) $zone['id'] ?>"><?= parcelText($zone['name']) ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="col">
                                                        <label for="Select_Ville" class="form-label">Ville *</label>
                                                        <select id="Select_Ville" name="client_ville" class="selectpicker w-100" data-style="btn-default" data-hide-disabled="true" data-live-search="true" data-live-search-normalize="true" required>
                                                            <option value="">Sélectionnez Ville</option>
                                                            <?php foreach ($Villes as $Ville): ?>
                                                                <option data-tokens="<?= parcelText(implode(' ', $Ville['search_names'])) ?>" data-city-id="<?= (int) $Ville['id'] ?>"
                                                                    data-zones="<?= parcelText(implode(' ', $Ville['delivery_zone_ids'])) ?>"
                                                                    value="<?= parcelText($Ville["reference"]) ?>|<?= parcelText($Ville["ville_name"]) ?>|<?= $Ville["frais_livraison_a"] ?>"
                                                                    <?= !empty($_Coli['ville_livraison_id']) ? ((int) $_Coli['ville_livraison_id'] === (int) $Ville['id'] ? 'selected' : '') : ($_Coli['client_ville'] === $Ville['name'] ? 'selected' : '') ?>>
                                                                    <?= parcelText($Ville['city_label']) ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6 mb-2">
                                                        <label class="form-label" for="Quartier">Quartier</button> </label>
                                                        <input type="text" class="form-control" id="Quartier" value="<?= $_Coli["client_quartier"] ?>" placeholder="Quartier" oninput="validateInput(this)" name="client_quartier" />
                                                    </div>
                                                    <div class="col-md-12">
                                                        <label class="form-label" for="Adress">Adresse *</button> </label>
                                                        <input type="text" class="form-control" id="Adress" value="<?= $_Coli["client_adresse"] ?>" placeholder="Adresse" oninput="validateInput(this)" name="client_adresse" />
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-12 col-lg-4">
                                        <div class="accordion" id="collapsibleSection">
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
                                                                    <input type="checkbox" class="switch-input" value="oui" name="ouvrir" onchange="toggleRequired()" <?= ($_Coli["ouvrir"] == "oui") ? 'checked' : '' ?>>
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
                                                                    <input type="checkbox" class="switch-input" value="oui" name="echange" <?= ($_Coli["echange"] == "oui") ? 'checked' : '' ?>>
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
                                                                    <input type="checkbox" class="switch-input" value="oui" name="fragile" <?= ($_Coli["fragile"] == "oui") ? 'checked' : '' ?>>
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
                                                                    <input type="checkbox" class="switch-input" value="oui" name="essayage" onchange="toggleRequired()" <?= ($_Coli["essayage"] == "oui") ? 'checked' : '' ?>>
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
                                                                <label class="col-sm-3 col-form-label text-sm-start" for="autosize-demo" style="width: 100%;">Commentaire</label>
                                                                <div>
                                                                    <textarea id="autosize-demo" rows="6" name="commentaire" class="form-control" spellcheck="false" oninput="validateInput(this)" style="overflow: hidden; overflow-wrap: break-word; resize: none; "><?= $_Coli["commentaire"] ?></textarea>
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

    <script>
        function toggleRequired() {
            let essayage = document.querySelector('input[name="essayage"]').checked;
            let ouvrir = document.querySelector('input[name="ouvrir"]').checked;
            let textarea = document.getElementById("autosize-demo");
            if (!essayage || !ouvrir) {
                textarea.setAttribute("required", "required");
            } else {
                textarea.removeAttribute("required");
            }
        }


        function validateInput(input) {
            const arabicRegex = /[\u0600-\u06FF]/g;
            input.value = input.value.replace(arabicRegex, '');
        }
        $(".selectpicker").selectpicker();
        let rateRequest;
        async function updateFrais() {
            const selectElement = document.getElementById('Select_Ville');
            const selectedOption = selectElement.options[selectElement.selectedIndex];
            rateRequest?.abort();
            const ids = ['frais_livraison', 'frais_annulation', 'frais_refus', 'delai'];
            ids.forEach(id => { document.getElementById(id).textContent = '—'; });
            if (!selectedOption?.dataset.cityId) return;
            const controller = new AbortController();
            rateRequest = controller;
            try {
                const params = new URLSearchParams({city: selectedOption.dataset.cityId, zone: document.getElementById('Select_Delivery_Zone').value});
                const response = await fetch('operations/Get/Parcel_Options?' + params, {signal: controller.signal});
                if (!response.ok) throw new Error();
                const {rate} = await response.json();
                if (controller.signal.aborted) return;
                const time = (rate.delai_min === rate.delai_max ? rate.delai_min : `${rate.delai_min}–${rate.delai_max}`) + ' h';
                const values = [rate.livraison + ' DH', rate.annulation + ' DH', rate.refus + ' DH', time];
                ids.forEach((id, index) => { document.getElementById(id).textContent = values[index]; });
            } catch (error) {
                if (error.name !== 'AbortError') ids.forEach(id => { document.getElementById(id).textContent = 'Indisponible'; });
            }
        }
        document.getElementById('Select_Ville').addEventListener('change', updateFrais);
        window.addEventListener('DOMContentLoaded', updateFrais);

        $(".bootstrap-maxlength-example").each(function() {
            $(this).maxlength({
                warningClass: "label label-success bg-success text-white",
                limitReachedClass: "label label-danger",
                separator: " out of ",
                preText: "You typed ",
                postText: " chars available.",
                validate: true,
                threshold: +this.getAttribute("maxlength")
            });
        });

        // ------------------------ 
        var formRepeater = $(".form-repeater");
        var row = 2;
        var col = 1;
        formRepeater.repeater({
            show: function() {
                var fromControl = $(this).find('.form-control, .form-select');
                var formLabel = $(this).find('.form-label');

                fromControl.each(function(i) {
                    var id = 'form-repeater-' + row + '-' + col;
                    $(fromControl[i]).attr('id', id);
                    $(formLabel[i]).attr('for', id);
                    col++;
                });

                row++;

                $(this).slideDown();
            },
            hide: function(e) {
                $(this).slideUp(e);
            }
        });
    </script>

</body>

</html>
