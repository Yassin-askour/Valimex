<?php
require "Config/config.php";
require 'operations/verify.php';
// ----------------------------------------------------------------
$Villes = valimexBulkCityCatalog($pdo);

$Uniq_Id = uniqid('Colis_', true);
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
        #All_Prix {
            border-color: green;
            color: green;
        }

        #Benefice_Net {
            border-color: green;
            color: green;
        }

        /* Tooltip custom style bach yban b7al li f tswira */
        .custom-tooltip-purple .tooltip-inner {
            background-color: #7367f0;
            /* Couleur violet dyal l'admin template */
            color: #fff;
            font-weight: 600;
            text-align: left;
            padding: 8px 12px;
            font-size: 12px;
            border-radius: 6px;
        }

        .custom-tooltip-purple.bs-tooltip-top .tooltip-arrow::before {
            border-top-color: #7367f0;
        }

        .custom-tooltip-purple.bs-tooltip-bottom .tooltip-arrow::before {
            border-bottom-color: #7367f0;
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
                        <form action="operations/Add/Multi_Colis" id="exportForm" class="form-repeater" method="POST" autocomplete="off">
                            <input type="text" name="uniqid" value="<?= $Uniq_Id ?>" hidden>
                            <div class="card" style="margin-bottom: 10px;padding: 20px;">
                                <div class="card-header d-flex justify-content-between align-items-center pt-0 pb-10 px-0">
                                    <h5 class="mb-0">Ajouter Colis</h5>
                                    <div>
                                        <a href="Importer_Colis" target="_blank" class="btn btn-success me-2">
                                            <i class="me-2 ti ti-package-import"></i> Importer Colis
                                        </a>
                                        <button type="submit" name="exportType" value="xls" class="btn btn-success me-2">
                                            <i class="ti ti-file-type-xls me-1"></i>
                                            <span class="align-middle">Export Excel</span>
                                        </button>
                                    </div>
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
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <button type="button" class="btn btn-primary waves-effect w-100" id="addRow">
                                            <i class="fa-solid fa-plus me-4"></i>
                                            <span class="align-middle">Ajouter</span>
                                        </button>
                                    </div>
                                    <div class="mb-0" style="display: flex;justify-content: flex-end;">
                                        <button type="submit" name="exportType" value="Sauvegarder" class="btn bg-label-En-Attente me-2">
                                            <i class="ti ti-device-floppy me-1"></i>
                                            <span class="align-middle">Sauvegarder</span>
                                        </button>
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
                checkbox.addEventListener("change", function() {
                    let label = this.closest("label.switch");
                    if (!label) return;
                    let hiddenInput = label.querySelector('input[type="hidden"]');
                    if (hiddenInput) {
                        hiddenInput.value = this.checked ? "oui" : "no";
                    }
                });
            });
        }
        attachSwitchEvents();
        document.getElementById("exportForm").addEventListener("submit", function(e) {
            e.preventDefault();
            var formData = new FormData(this);
            const clickedButton = e.submitter;
            formData.set("exportType", clickedButton.value);

            var xhr = new XMLHttpRequest();
            xhr.open("POST", this.action, true);

            if (clickedButton.value === "xls") {
                xhr.responseType = "blob";
            } else if (clickedButton.value === "xml") {
                xhr.responseType = "blob";
            } else if (clickedButton.value === "zip") {
                xhr.responseType = "blob";
            }

            xhr.onload = function() {
                if (xhr.status === 200) {
                    if (
                        clickedButton.value === "xls" ||
                        clickedButton.value === "xml" ||
                        clickedButton.value === "zip"
                    ) {
                        let filename = "data";
                        const disposition = xhr.getResponseHeader(
                            "content-disposition"
                        );
                        if (disposition && disposition.indexOf("attachment") !== -1) {
                            const filenameRegex =
                                /filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/;
                            const matches = filenameRegex.exec(disposition);
                            if (matches != null && matches[1]) {
                                filename = matches[1].replace(/['"]/g, "");
                            }
                        }

                        const blob = new Blob([xhr.response], {
                            type: xhr.getResponseHeader("content-type"),
                        });
                        const link = document.createElement("a");
                        link.href = window.URL.createObjectURL(blob);
                        link.download = filename;
                        document.body.appendChild(link);
                        link.click();
                        document.body.removeChild(link);
                    } else {
                        const response = JSON.parse(xhr.responseText);
                        if (response.status === "success") {
                            const popup = document.getElementById("ValidMessage");
                            const texthtml =
                                document.querySelector(".ValidMessageText");
                            texthtml.innerHTML = response.message;
                            popup.style.transform = "translateX(20%)";
                            setTimeout(function() {
                                popup.style.transform = "translateX(150%)";
                            }, 3000);
                        } else if (response.status === "error") {
                            const popup = document.getElementById("UnvalidMessage");
                            const texthtml = document.querySelector(
                                ".UnvalidMessageText"
                            );
                            texthtml.innerHTML = response.message;
                            popup.style.transform = "translateX(20%)";
                            setTimeout(function() {
                                popup.style.transform = "translateX(150%)";
                            }, 3000);
                        } else if (response.status === "redirect") {
                            const popup = document.getElementById("ValidMessage");
                            const texthtml =
                                document.querySelector(".ValidMessageText");
                            texthtml.innerHTML = response.message;
                            popup.style.transform = "translateX(20%)";
                            setTimeout(function() {
                                popup.style.transform = "translateX(150%)";
                            }, 3000);
                            setTimeout(function() {
                                window.location.href = "List_Colis?statu=En%20Attente";
                            }, 2000);
                        } else {
                            alert(response.message);
                        }
                    }
                } else {
                    console.log("Request failed");
                }
            };

            xhr.onerror = function() {
                console.log("Request failed");
            };

            xhr.send(formData);
        });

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

        document.getElementById("addRow").addEventListener("click", () => {
            const rowHTML = `
                <tr>
                    <td class="d-none"><input type="text" name="Colis_Id[]" readonly hidden class="form-control" ></td>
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
                            <input type="checkbox" class="switch-input">
                            <input type="hidden" name="Echange[]" value="no">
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
                    <td><textarea name="Commentaire[]" id="Commentaire" placeholder="Commentaire" autocomplete="nope"></textarea></td>
                    <td><button class="btn btn-label-danger deleteRow p-1"><i class="ti ti-x ti-xs"></i></button></td>
                </tr>
            `;

            const table = document.querySelector('[data-repeater-list="group-a"]');
            table.insertAdjacentHTML("beforeend", rowHTML);
            const newRow = table.lastElementChild;
            updateRowNumbers();
            attachSwitchEvents();
            newRow.querySelector(".deleteRow").addEventListener("click", function() {
                // Hayd tooltip gbel ma tsupprimer tr bach mayb9ach laza9 f body
                let tarifInput = this.closest("tr").querySelector('[name="tarif[]"]');
                let tooltipInstance = bootstrap.Tooltip.getInstance(tarifInput);
                if (tooltipInstance) {
                    tooltipInstance.dispose();
                }

                this.closest("tr").remove();
                updateRowNumbers();
                attachSwitchEvents();
            });

            activateLinkedTypeahead(
                newRow.querySelector('[name="vi_fake[]"]'),
                "ville_name"
            );
        });

        document
            .querySelectorAll('[name="vi_fake[]"]')
            .forEach((input) => activateLinkedTypeahead(input, "ville_name"));

        function updateRowNumbers() {
            document
                .querySelectorAll('[data-repeater-list="group-a"] tr')
                .forEach((row, i) => {
                    row.querySelector('[name="OR[]"]').value = i + 1;
                });
        }

        $(document).ready(function() {
            $("#Selectionner_Entreprise").on("change", function() {
                let {
                    if: IF,
                    declaration_tva
                } = $(this)
                    .find("option:selected")
                    .data();
                $("#clientIF").val(IF);

                if (!declaration_tva) return;

                let currentMonth = new Date().getMonth() + 1,
                    selectedIndex;

                if (declaration_tva === "mois") {
                    $("#periodeSelect")
                        .val("mois")
                        .find(".Periode_Mois")
                        .show()
                        .end()
                        .find(".Periode_Trimestre")
                        .hide();
                    selectedIndex = 4 + (currentMonth > 1 ? currentMonth - 1 : 12);
                } else {
                    $("#periodeSelect")
                        .val("trimestre")
                        .find(".Periode_Trimestre")
                        .show()
                        .end()
                        .find(".Periode_Mois")
                        .hide();
                    selectedIndex =
                        currentMonth <= 3 ?
                        4 :
                        currentMonth <= 6 ?
                        1 :
                        currentMonth <= 9 ?
                        2 :
                        3;
                }

                document.querySelector("#periodeValues").selectedIndex = selectedIndex;
            });
        });
    </script>
</body>

</html>
