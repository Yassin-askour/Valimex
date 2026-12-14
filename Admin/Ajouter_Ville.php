<?php
include "Config/config.php";
require 'operations/verify.php';

$sql = "SELECT * FROM zones WHERE statu = 'Active' ORDER BY name";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$Zones = $stmt->fetchAll(PDO::FETCH_ASSOC);

$zonesJson = json_encode($Zones);
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VALIMEX | Ajouter Ville</title>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&ampdisplay=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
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
                        <div class="row">
                            <div class="col-12 mb-6">
                                <div class="nav-align-top">
                                    <ul class="nav nav-pills flex-column flex-md-row mb-6 gap-2 gap-lg-0">
                                        <li class="nav-item">
                                            <a class="nav-link" href="Ajouter_Zone">
                                                <i class="ti-sm ti ti-map-plus me-1_5"></i> Ajouter une Zone
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" href="Liste_Zones">
                                                <i class="ti-sm ti ti-map me-1_5"></i> Liste des Zones
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link active" href="javascript:void(0);">
                                                <i class="ti-sm ti ti-map-pin-plus me-1_5"></i> Ajouter des Villes
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" href="Liste_Villes">
                                                <i class="ti-sm ti ti-map-pins me-1_5"></i> Liste des Villes
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                                <div class="card">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0">Ajouter des Nouvelles Villes</h5>
                                    </div>
                                    <div class="card-body">
                                        <form action="operations/Add/Villes.php" method="POST">
                                            <?= valimexFormTokenField('admin-ville-catalog') ?>
                                            <div class="row">

                                                <div class="col-md-5 mb-4">
                                                    <label for="Select_Zone" class="form-label">Zone *</label>
                                                    <select id="Select_Zone" name="zone_id" class="selectpicker w-100" data-style="btn-default" data-live-search="true" required>
                                                        <option value="">Sélectionnez une Zone</option>
                                                        <?php foreach ($Zones as $Zone): ?>
                                                            <option value="<?= $Zone["id"] ?>"><?= htmlspecialchars($Zone["name"]) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>

                                                <div class="col-md-7 mb-4">
                                                    <label class="form-label" for="Villes_names">Noms des Villes (Une ville par ligne) *</label>
                                                    <div class="input-group input-group-merge">
                                                        <span class="input-group-text"><i class="ti ti-map-pins"></i></span>
                                                        <textarea class="form-control" id="Villes_names" name="villes_names" rows="4" placeholder="Ex:&#10;Bouskoura&#10;Nouaceur&#10;Dar Bouazza" required></textarea>
                                                    </div>
                                                    <small class="text-muted">Appuyez sur 'Entrée' pour ajouter une autre ville.</small>
                                                </div>

                                                <div class="col-12">
                                                    <hr class="my-2">
                                                </div>

                                                <div class="col-md-4 mb-4">
                                                    <label class="form-label" for="Reference">Référence</label>
                                                    <div class="input-group input-group-merge">
                                                        <span class="input-group-text"><i class="ti ti-sticker-2"></i></span>
                                                        <input type="text" id="Reference" name="reference" class="form-control" placeholder="Générée automatiquement" pattern="[A-Z]{3}" maxlength="3" />
                                                    </div>
                                                </div>
                                                <div class="col-md-4 mb-4">
                                                    <label class="form-label" for="Code_Envoie">Code Envoi</label>
                                                    <div class="input-group input-group-merge">
                                                        <span class="input-group-text"><i class="ti ti-hash"></i></span>
                                                        <input type="text" id="Code_Envoie" name="code_envoie" class="form-control" placeholder="Ex: EN001" required />
                                                    </div>
                                                </div>
                                                <div class="col-md-4 mb-4">
                                                    <label class="form-label" for="Code_Retour">Code Retour</label>
                                                    <div class="input-group input-group-merge">
                                                        <span class="input-group-text"><i class="ti ti-hash"></i></span>
                                                        <input type="text" id="Code_Retour" name="code_retour" class="form-control" placeholder="Ex: RT001" required />
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <h6 class="text-muted mt-2">Frais de Livraison & Retour</h6>
                                                </div>

                                                <div class="col-md-3 mb-4">
                                                    <label class="form-label" for="Frais_Liv_M">Livraison (Même ville)</label>
                                                    <div class="input-group input-group-merge">
                                                        <span class="input-group-text"><i class="ti ti-truck"></i></span>
                                                        <input type="number" id="Frais_Liv_M" name="frais_livraison_m" class="form-control" placeholder="0" required />
                                                    </div>
                                                </div>
                                                <div class="col-md-3 mb-4">
                                                    <label class="form-label" for="Frais_Liv_A">Livraison (Autre ville)</label>
                                                    <div class="input-group input-group-merge">
                                                        <span class="input-group-text"><i class="ti ti-truck-delivery"></i></span>
                                                        <input type="number" id="Frais_Liv_A" name="frais_livraison_a" class="form-control" placeholder="0" required />
                                                    </div>
                                                </div>

                                                <div class="col-md-3 mb-4">
                                                    <label class="form-label" for="Frais_Ret_M">Retour (Même ville)</label>
                                                    <div class="input-group input-group-merge">
                                                        <span class="input-group-text"><i class="ti ti-refresh"></i></span>
                                                        <input type="number" id="Frais_Ret_M" name="frais_retour_m" class="form-control" placeholder="0" required />
                                                    </div>
                                                </div>
                                                <div class="col-md-3 mb-4">
                                                    <label class="form-label" for="Frais_Ret_A">Retour (Autre ville)</label>
                                                    <div class="input-group input-group-merge">
                                                        <span class="input-group-text"><i class="ti ti-arrow-back"></i></span>
                                                        <input type="number" id="Frais_Ret_A" name="frais_retour_a" class="form-control" placeholder="0" required />
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <h6 class="text-muted mt-2">Délais & Autres Frais</h6>
                                                </div>

                                                <div class="col-md-3 mb-4">
                                                    <label class="form-label" for="Delai_Min">Délai Minimum (H)</label>
                                                    <div class="input-group input-group-merge">
                                                        <span class="input-group-text"><i class="ti ti-clock"></i></span>
                                                        <input type="number" id="Delai_Min" name="delai_min" class="form-control" placeholder="12" required />
                                                    </div>
                                                </div>
                                                <div class="col-md-3 mb-4">
                                                    <label class="form-label" for="Delai_Max">Délai Maximum (H)</label>
                                                    <div class="input-group input-group-merge">
                                                        <span class="input-group-text"><i class="ti ti-alarm"></i></span>
                                                        <input type="number" id="Delai_Max" name="delai_max" class="form-control" placeholder="48" required />
                                                    </div>
                                                </div>
                                                <div class="col-md-3 mb-4">
                                                    <label class="form-label" for="Frais_Refus">Frais de Refus</label>
                                                    <div class="input-group input-group-merge">
                                                        <span class="input-group-text"><i class="ti ti-x"></i></span>
                                                        <input type="number" id="Frais_Refus" name="frais_refus" class="form-control" value="0" />
                                                    </div>
                                                </div>
                                                <div class="col-md-3 mb-4">
                                                    <label class="form-label" for="Frais_Annul">Frais d'annulation</label>
                                                    <div class="input-group input-group-merge">
                                                        <span class="input-group-text"><i class="ti ti-ban"></i></span>
                                                        <input type="number" id="Frais_Annul" name="frais_annulation" class="form-control" value="0" />
                                                    </div>
                                                </div>

                                                <div class="col-12 mt-4">
                                                    <button type="submit" class="btn btn-primary w-100">Enregistrer les villes</button>
                                                </div>

                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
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

    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>

    <script>
        $(document).ready(function() {
            $(".selectpicker").selectpicker();
            const zonesData = <?= $zonesJson ?>;
            $('#Select_Zone').on('change', function() {
                const selectedId = $(this).val();
                if (selectedId) {
                    const zone = zonesData.find(z => z.id == selectedId);
                    if (zone) {
                        $('#Code_Envoie').val(zone.code_envoie);
                        $('#Code_Retour').val(zone.code_retour);

                        $('#Frais_Liv_M').val(zone.delivery_source_id ? '' : zone.frais_livraison_m);
                        $('#Frais_Liv_A').val(zone.delivery_source_id ? '' : zone.frais_livraison_a);
                        $('#Frais_Ret_M').val(zone.delivery_source_id ? '' : zone.frais_retour_m);
                        $('#Frais_Ret_A').val(zone.delivery_source_id ? '' : zone.frais_retour_a);

                        $('#Delai_Min').val(zone.delivery_source_id ? '' : zone.delai_min);
                        $('#Delai_Max').val(zone.delivery_source_id ? '' : zone.delai_max);
                    }
                } else {
                    $('#Reference, #Code_Envoie, #Code_Retour').val('');
                    $('#Frais_Liv_M, #Frais_Liv_A, #Frais_Ret_M, #Frais_Ret_A, #Delai_Min, #Delai_Max').val('');
                }
            });
        });
    </script>
</body>

</html>
