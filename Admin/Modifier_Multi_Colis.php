<?php
require "Config/config.php";
require 'operations/verify.php';
// ----------------------------------------------------------------
if (isset($_GET["id"])) {
    $multi_colis_id = $_GET["id"];

    // 1. Correction de la requête SQL pour ramener les mêmes données que la page d'ajout
    $Villes = valimexBulkCityCatalog($pdo);

    $sql = "SELECT benefice, tarifs_prix, produit_prix, vendeur_id FROM multi_colis WHERE uniq_id = :multi_colis_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':multi_colis_id' => $multi_colis_id]);
    $MultiColis = $stmt->fetch(PDO::FETCH_ASSOC);

    // 🔴 التعديل هنا: قراءة البيانات من table expeditions بالكولونات الجداد
    $sql = "SELECT tracking_code, client_ville, prix, quantites, title, client_phone, client_name, tarif, client_adresse, client_quartier, commentaire, is_essayage, is_fragile, is_echange, is_ouvrable 
            FROM active_expeditions
            WHERE multi_colis_id = :multi_colis_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':multi_colis_id' => $multi_colis_id]);
    $ColisList = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $sql = "SELECT code_vendeur, nom_store, telephone, id FROM vendeurs WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':id' => $MultiColis["vendeur_id"]
    ]);

    $Vendeur = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VitLiv | Modifier Colis</title>
    <meta name="description" content="" />

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />

    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/animate-css/animate.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/pages/page-user-view.css" />

    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <style>
        td {
            padding: 5px 2px !important;
            text-align: center !important;
        }

        td select,
        td input {
            padding: 2px 0 !important;
            font-size: 12px !important;
            text-align: center !important;
            border: none !important;
            box-shadow: none !important;
        }

        th {
            padding: 5px 2px !important;
            text-align: center;
            font-size: 9px !important;
        }

        .readonly-input {
            color: #777;
            cursor: pointer;
        }

        #Frais_Totaux,
        #All_Prix,
        #Benefice_Net {
            border-color: green;
            color: green;
            font-weight: bold;
        }

        /* Tooltip style */
        .custom-tooltip-purple .tooltip-inner {
            background-color: var(--admin-accent);
            color: #fff;
            font-weight: 600;
            text-align: left;
            padding: 8px 12px;
            font-size: 12px;
            border-radius: 6px;
        }

        .custom-tooltip-purple.bs-tooltip-top .tooltip-arrow::before {
            border-top-color: var(--admin-accent);
        }

        .custom-tooltip-purple.bs-tooltip-bottom .tooltip-arrow::before {
            border-bottom-color: var(--admin-accent);
        }
    </style>
    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
</head>

<body>
    <div class="col-md-6 col-xl-4" id="ValidMessage" style="position: fixed;z-index: 9999;top: 10px;right: 10px;transition: all .3s ease-in-out; transform: translateX(150%);">
        <div class="card shadow-none bg-success-subtle">
            <div class="card-body">
                <h5 class="card-title text-success ValidMessageText">Informations Enregistrées Avec Succès</h5>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-4" id="UnvalidMessage" style="position: fixed;z-index: 9999;top: 10px;right: 10px;transition: all .3s ease-in-out; transform: translateX(150%);">
        <div class="card shadow-none bg-danger-subtle">
            <div class="card-body">
                <h5 class="card-title text-danger UnvalidMessageText"></h5>
            </div>
        </div>
    </div>

    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php include 'includes/Menu.php'; ?>
            <div class="layout-page">
                <?php include 'includes/Navbar.php'; ?>
                <div class="content-wrapper">
                    <div class="flex-grow-1 container-p-y container-fluid">
                        <form action="operations/Edit/Multi_Colis" id="exportForm" class="form-repeater" method="POST" autocomplete="off">
                            <?= valimexFormTokenField('admin-parcel-batch') ?>
                            <input type="text" name="uniqid" value="<?= htmlspecialchars($multi_colis_id) ?>" hidden>
                            <div class="card" style="margin-bottom: 10px;padding: 20px;">
                                <div class="card-header d-flex justify-content-between align-items-center pt-0 pb-10 px-0">
                                    <h5 class="mb-0">Modifier Colis Multiples</h5>
                                    <input type="hidden" name="Vendeur" value="<?= $Vendeur["id"] ?>|<?= $Vendeur["nom_store"] ?>|<?= $Vendeur["code_vendeur"] ?>|<?= $Vendeur["telephone"] ?>">
                                </div>

                                <div class="row g-6" id="activitiesContainer">
                                    <div class="col-12">
                                        <div class="table-responsive text-nowrap overflow-visible">
                                            <table class="table table-bordered dt-fixedheader">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 35px;">Nº</th>
                                                        <th style="width: 90px;">produit</th>
                                                        <th style="width: 30px;">Qty</th>
                                                        <th style="width: 40px;">Prix</th>
                                                        <th style="width: 90px;">Frais</th>
                                                        <th style="width: 100px;">Destinataire</th>
                                                        <th style="width: 80px;">téléphone</th>
                                                        <th style="width: 130px;">Ville</th>
                                                        <th style="width: 130px;">Quartier</th>
                                                        <th style="width: 130px;">Adresse</th>
                                                        <th style="width: 40px;">Ouvrir</th>
                                                        <th style="width: 40px;">Echange</th>
                                                        <th style="width: 40px;">Fragile</th>
                                                        <th style="width: 40px;">essayage</th>
                                                        <th style="width: 70px;">commentaire</th>
                                                        <th style="width: 15px;"><i class="ti ti-trash ti-xs w-100 text-center"></i></th>
                                                    </tr>
                                                </thead>
                                                <tbody data-repeater-list="group-a">
                                                    <?php foreach ($ColisList as $Colis) : ?>
                                                        <tr>
                                                            <td class="d-none"><input type="text" name="Colis_Id[]" value="<?= htmlspecialchars($Colis["tracking_code"]) ?>" readonly hidden class="form-control"></td>
                                                            <td class="d-none"><input type="text" name="ville_name[]" value="<?= htmlspecialchars($Colis["client_ville"]) ?>" readonly hidden class="form-control"></td>
                                                            <td><input type="text" name="OR[]" readonly class="form-control"></td>
                                                            <td><input type="text" name="titre[]" value="<?= htmlspecialchars($Colis["title"]) ?>" class="form-control titre" placeholder="Titre du produit"></td>
                                                            <td><input type="text" name="qty[]" value="<?= htmlspecialchars($Colis["quantites"]) ?>" class="form-control" placeholder="0"></td>
                                                            <td><input type="text" name="prix[]" value="<?= htmlspecialchars($Colis["prix"]) ?>" class="form-control prix" placeholder="0 Dh"></td>
                                                            <td><input type="text" name="tarif[]" value="<?= htmlspecialchars($Colis["tarif"]) ?>" class="form-control tarif" placeholder="0 DH / 0 DH" readonly style="cursor:help;"></td>
                                                            <td><input type="search" name="destinataire[]" value="<?= htmlspecialchars($Colis["client_name"]) ?>" class="form-control" placeholder="Destinataire"></td>
                                                            <td><input type="search" name="phone[]" value="<?= htmlspecialchars($Colis["client_phone"]) ?>" class="form-control" placeholder="06 06 06 06 06"></td>
                                                            <td><input type="search" name="vi_fake[]" value="<?= htmlspecialchars($Colis["client_ville"]) ?>" class="form-control" placeholder="Ville"></td>
                                                            <td><input type="search" name="quartier[]" value="<?= htmlspecialchars($Colis["client_quartier"]) ?>" class="form-control" placeholder="Quartier"></td>
                                                            <td><input type="search" name="Adresse[]" value="<?= htmlspecialchars($Colis["client_adresse"]) ?>" class="form-control" placeholder="Adresse"></td>

                                                            <td>
                                                                <label class="switch m-0" style="width: 40px;">
                                                                    <input type="checkbox" class="switch-input" <?= ($Colis["is_ouvrable"] == 1) ? "checked" : "" ?>>
                                                                    <input type="hidden" name="ouvrir[]" value="<?= $Colis["is_ouvrable"] ? 'oui' : 'no' ?>">
                                                                    <span class="switch-toggle-slider">
                                                                        <span class="switch-on"><i class="ti ti-check"></i></span>
                                                                        <span class="switch-off"><i class="ti ti-x"></i></span>
                                                                    </span>
                                                                    <span class="switch-label"></span>
                                                                </label>
                                                            </td>
                                                            <td>
                                                                <label class="switch m-0" style="width: 40px;">
                                                                    <input type="checkbox" class="switch-input" <?= ($Colis["is_echange"] == 1) ? "checked" : "" ?>>
                                                                    <input type="hidden" name="Echange[]" value="<?= $Colis["is_echange"] ? 'oui' : 'no' ?>">
                                                                    <span class="switch-toggle-slider">
                                                                        <span class="switch-on"><i class="ti ti-check"></i></span>
                                                                        <span class="switch-off"><i class="ti ti-x"></i></span>
                                                                    </span>
                                                                    <span class="switch-label"></span>
                                                                </label>
                                                            </td>
                                                            <td>
                                                                <label class="switch m-0" style="width: 40px;">
                                                                    <input type="checkbox" class="switch-input" <?= ($Colis["is_fragile"] == 1) ? "checked" : "" ?>>
                                                                    <input type="hidden" name="Fragile[]" value="<?= $Colis["is_fragile"] ? 'oui' : 'no' ?>">
                                                                    <span class="switch-toggle-slider">
                                                                        <span class="switch-on"><i class="ti ti-check"></i></span>
                                                                        <span class="switch-off"><i class="ti ti-x"></i></span>
                                                                    </span>
                                                                    <span class="switch-label"></span>
                                                                </label>
                                                            </td>
                                                            <td>
                                                                <label class="switch m-0" style="width: 40px;">
                                                                    <input type="checkbox" class="switch-input" <?= ($Colis["is_essayage"] == 1) ? "checked" : "" ?>>
                                                                    <input type="hidden" name="essayage[]" value="<?= $Colis["is_essayage"] ? 'oui' : 'no' ?>">
                                                                    <span class="switch-toggle-slider">
                                                                        <span class="switch-on"><i class="ti ti-check"></i></span>
                                                                        <span class="switch-off"><i class="ti ti-x"></i></span>
                                                                    </span>
                                                                    <span class="switch-label"></span>
                                                                </label>
                                                            </td>

                                                            <td><textarea name="Commentaire[]" placeholder="Commentaire"><?= htmlspecialchars($Colis["commentaire"]) ?></textarea></td>
                                                            <td><button type="button" class="btn btn-label-danger deleteRow p-1"><i class="ti ti-x ti-xs"></i></button></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <div class="col-12">
                                        <button type="button" class="btn btn-primary waves-effect w-100" id="addRow">
                                            <i class="fa-solid fa-plus me-4"></i>
                                            <span class="align-middle">Ajouter Ligne</span>
                                        </button>
                                    </div>

                                    <div class="mb-0" style="display: flex;justify-content: flex-end;">
                                        <!-- <button type="submit" name="exportType" value="Sauvegarder" class="btn bg-label-En-Attente me-2">
                                            <i class="ti ti-device-floppy me-1"></i>
                                            <span class="align-middle">Sauvegarder</span>
                                        </button> -->
                                        <button type="submit" name="exportType" value="Exporter En Attente" class="btn btn-primary me-2">
                                            <i class="ti ti-package-export me-1"></i>
                                            <span class="align-middle">Exporter Les Colis</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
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
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/moment/moment.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/form-layouts.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery-repeater/jquery-repeater.js"></script>

    <script>
        const Villes = <?php echo json_encode($Villes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    </script>

    <script>
        function attachSwitchEvents() {
            document.querySelectorAll(".switch-input").forEach(function(checkbox) {
                let newCheckbox = checkbox.cloneNode(true);
                checkbox.parentNode.replaceChild(newCheckbox, checkbox);

                newCheckbox.addEventListener("change", function() {
                    let label = this.closest("label.switch");
                    if (!label) return;
                    let hiddenInput = label.querySelector('input[type="hidden"]');
                    if (hiddenInput) {
                        hiddenInput.value = this.checked ? "oui" : "no";
                    }
                });
            });
        }

        const setTooltipToTarifInput = window.valimexBulkRatePreview;

        function activateLinkedTypeahead(inputElement, key) {
            $(inputElement)
                .typeahead({
                    highlight: true,
                    minLength: 1,
                }, {
                    name: key,
                    source: function(q, cb) {
                        cb(valimexCitySuggestions(Villes, q));
                    },
                })
                .bind("typeahead:select", function(ev, selected) {
                    const item = Villes.find((el) => el.ville_name === selected);
                    if (item) {
                        const row = inputElement.closest("tr");
                        row.querySelector('[name="vi_fake[]"]').value = item.ville_name;
                        const tarifInput = row.querySelector('[name="tarif[]"]');
                        setTooltipToTarifInput(tarifInput, item.frais_livraison_m, item.frais_livraison_a);
                        row.querySelector('[name="ville_name[]"]').value = item.ville_name;
                    }
                });

            inputElement.addEventListener("blur", function() {
                const typedValue = this.value.trim();
                const item = valimexFindCity(Villes, typedValue);

                if (!item && typedValue !== "") {
                    const td = this.closest("td");
                    const row = td.closest("tr");
                    td.style.backgroundColor = "#ffcccc";
                    row.querySelector('[name="tarif[]"]').value = "";
                    row.querySelector('[name="ville_name[]"]').value = "";
                } else if (item) {
                    const row = inputElement.closest("tr");
                    row.querySelector('[name="vi_fake[]"]').value = item.ville_name;
                    const tarifInput = row.querySelector('[name="tarif[]"]');
                    setTooltipToTarifInput(tarifInput, item.frais_livraison_m, item.frais_livraison_a);
                    row.querySelector('[name="ville_name[]"]').value = item.ville_name;
                    this.closest("td").style.backgroundColor = "";
                }
            });
        }

        function updateRowNumbers() {
            document.querySelectorAll('[data-repeater-list="group-a"] tr').forEach((row, i) => {
                row.querySelector('[name="OR[]"]').value = i + 1;
            });
        }

        // Ajouter une nouvelle ligne
        document.getElementById("addRow").addEventListener("click", () => {
            const rowHTML = `
                <tr>
                    <td class="d-none"><input type="text" name="Colis_Id[]" readonly hidden class="form-control" value="NEW"></td>
                    <td class="d-none"><input type="text" name="ville_name[]" readonly hidden class="form-control" ></td>
                    <td><input type="text" name="OR[]" readonly class="form-control" ></td>
                    <td><input type="text" name="titre[]" class="form-control titre" placeholder="Titre du produit" autocomplete="nope"></td>
                    <td><input type="text" name="qty[]" class="form-control" value="1" autocomplete="nope"></td>
                    <td><input type="text" name="prix[]" class="form-control prix" placeholder="0 Dh"></td>
                    <td><input type="text" name="tarif[]" class="form-control tarif" placeholder="0 DH / 0 DH" readonly style="cursor:help;"></td>
                    <td><input type="search" name="destinataire[]" class="form-control" placeholder="Destinataire" autocomplete="new-password"></td>
                    <td><input type="search" name="phone[]" class="form-control" placeholder="06 06 06 06 06" autocomplete="new-password"></td>
                    <td><input type="search" name="vi_fake[]" class="form-control" placeholder="Ville" autocomplete="new-password"></td>
                    <td><input type="search" name="quartier[]" class="form-control" placeholder="Quartier" autocomplete="new-password"></td>
                    <td><input type="search" name="Adresse[]" class="form-control" placeholder="Adresse" autocomplete="new-password"></td>
                    <td>
                        <label class="switch m-0" style="width: 40px;">
                            <input type="checkbox" class="switch-input" checked>
                            <input type="hidden" name="ouvrir[]" value="oui">
                            <span class="switch-toggle-slider"><span class="switch-on"><i class="ti ti-check"></i></span><span class="switch-off"><i class="ti ti-x"></i></span></span><span class="switch-label"></span>
                        </label>
                    </td>
                    <td>
                        <label class="switch m-0" style="width: 40px;">
                            <input type="checkbox" class="switch-input">
                            <input type="hidden" name="Echange[]" value="no">
                            <span class="switch-toggle-slider"><span class="switch-on"><i class="ti ti-check"></i></span><span class="switch-off"><i class="ti ti-x"></i></span></span><span class="switch-label"></span>
                        </label>
                    </td>
                    <td>
                        <label class="switch m-0" style="width: 40px;">
                            <input type="checkbox" class="switch-input">
                            <input type="hidden" name="Fragile[]" value="no">
                            <span class="switch-toggle-slider">
                                <span class="switch-on">
                                    <i class="ti ti-check"></i>
                                </span>
                                <span class="switch-off">
                                    <i class="ti ti-x"></i>
                                </span>
                            </span>
                            <span class="switch-label"></span>
                        </label>
                    </td>
                    <td>
                        <label class="switch m-0" style="width: 40px;">
                            <input type="checkbox" class="switch-input" checked>
                            <input type="hidden" name="essayage[]" value="oui">
                            <span class="switch-toggle-slider"><span class="switch-on"><i class="ti ti-check"></i></span><span class="switch-off"><i class="ti ti-x"></i></span></span><span class="switch-label"></span>
                        </label>
                    </td>
                    <td><textarea name="Commentaire[]" placeholder="Commentaire" autocomplete="nope"></textarea></td>
                    <td><button type="button" class="btn btn-label-danger deleteRow p-1"><i class="ti ti-x ti-xs"></i></button></td>
                </tr>
            `;

            const table = document.querySelector('[data-repeater-list="group-a"]');
            table.insertAdjacentHTML("beforeend", rowHTML);
            const newRow = table.lastElementChild;

            updateRowNumbers();
            attachSwitchEvents();

            newRow.querySelector(".deleteRow").addEventListener("click", function() {
                let tarifInput = this.closest("tr").querySelector('[name="tarif[]"]');
                let tooltipInstance = bootstrap.Tooltip.getInstance(tarifInput);
                if (tooltipInstance) {
                    tooltipInstance.dispose();
                }
                this.closest("tr").remove();
                updateRowNumbers();
            });

            activateLinkedTypeahead(newRow.querySelector('[name="vi_fake[]"]'), "ville_name");
        });

        // Setup Ajax Submission
        document.getElementById("exportForm").addEventListener("submit", function(e) {
            e.preventDefault();
            var formData = new FormData(this);
            const clickedButton = e.submitter;
            formData.set("exportType", clickedButton.value);

            var xhr = new XMLHttpRequest();
            xhr.open("POST", this.action, true);

            if (["xls", "xml", "zip"].includes(clickedButton.value)) {
                xhr.responseType = "blob";
            }

            xhr.onload = function() {
                if (xhr.status === 200) {
                    if (["xls", "xml", "zip"].includes(clickedButton.value)) {
                        let filename = "data";
                        const disposition = xhr.getResponseHeader("content-disposition");
                        if (disposition && disposition.indexOf("attachment") !== -1) {
                            const matches = /filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/.exec(disposition);
                            if (matches != null && matches[1]) {
                                filename = matches[1].replace(/['"]/g, "");
                            }
                        }
                        const blob = new Blob([xhr.response], {
                            type: xhr.getResponseHeader("content-type")
                        });
                        const link = document.createElement("a");
                        link.href = window.URL.createObjectURL(blob);
                        link.download = filename;
                        document.body.appendChild(link);
                        link.click();
                        document.body.removeChild(link);
                    } else {
                        const response = JSON.parse(xhr.responseText);
                        const popupId = response.status === "error" ? "UnvalidMessage" : "ValidMessage";
                        const textClass = response.status === "error" ? ".UnvalidMessageText" : ".ValidMessageText";

                        const popup = document.getElementById(popupId);
                        document.querySelector(textClass).innerHTML = response.message;
                        popup.style.transform = "translateX(0%)";

                        setTimeout(() => popup.style.transform = "translateX(150%)", 3000);

                        if (response.status === "redirect") {
                            setTimeout(() => window.location.href = "Liste_Colis", 2000);
                        }
                    }
                }
            };
            xhr.send(formData);
        });

        // INITIALISATION AU CHARGEMENT DE LA PAGE
        $(document).ready(function() {
            // Initialiser Typeahead et Tooltips pour les lignes existantes
            document.querySelectorAll('[data-repeater-list="group-a"] tr').forEach(row => {
                let viFakeInput = row.querySelector('[name="vi_fake[]"]');
                let villeName = viFakeInput.value;

                activateLinkedTypeahead(viFakeInput, "ville_name");

                if (villeName) {
                    let item = Villes.find(el =>
                        el.ville_name.toLowerCase() === villeName.trim().toLowerCase()
                    );

                    const td = row.querySelector('[name="vi_fake[]"]').closest("td");
                    const tarifInput = row.querySelector('[name="tarif[]"]');
                    const hiddenVille = row.querySelector('[name="ville_name[]"]');

                    if (item) {
                        // المدينة موجودة
                        td.style.backgroundColor = "";

                        setTooltipToTarifInput(
                            tarifInput,
                            item.frais_livraison_m,
                            item.frais_livraison_a
                        );

                        hiddenVille.value = item.ville_name;
                    } else {
                        // المدينة غير موجودة
                        td.style.backgroundColor = "#ffcccc";
                        tarifInput.value = "";
                        hiddenVille.value = "";
                    }
                }

                // Initialiser le bouton de suppression pour les lignes existantes
                row.querySelector(".deleteRow").addEventListener("click", function() {
                    let tarifInput = this.closest("tr").querySelector('[name="tarif[]"]');
                    let tooltipInstance = bootstrap.Tooltip.getInstance(tarifInput);
                    if (tooltipInstance) {
                        tooltipInstance.dispose();
                    }
                    this.closest("tr").remove();
                    updateRowNumbers();
                });
            });

            updateRowNumbers();
            attachSwitchEvents();
        });
    </script>
</body>

</html>
