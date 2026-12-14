<?php
include "Config/config.php";
require 'operations/verify.php';

// Njibo les zones mn l'base de données bach n3mro bihom l'Select
$sql_zones = "SELECT * FROM zones ORDER BY name ASC";
$stmt_zones = $pdo->prepare($sql_zones);
$stmt_zones->execute();
$Zones = $stmt_zones->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ajouter un Livreur</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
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

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="fw-bold py-3 mb-0">
                                Ajouter un nouveau livreur
                            </h4>
                        </div>

                        <form action="operations/Add/Livreur.php" method="POST" enctype="multipart/form-data">

                            <div class="row">
                                <div class="col-xl-8 col-lg-7 col-md-12">

                                    <div class="card mb-4">
                                        <div class="card-header border-bottom">
                                            <h5 class="card-title mb-0"><i class="ti ti-user text-primary me-2"></i> Informations du Compte</h5>
                                        </div>
                                        <div class="card-body mt-3">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label" for="nom_complet">Nom complet <span class="text-danger">*</span></label>
                                                    <input type="text" id="nom_complet" name="nom_complet" class="form-control" placeholder="Ex: Nom Prenom" required />
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label" for="telephone">Numéro de téléphone <span class="text-danger">*</span></label>
                                                    <input type="text" id="telephone" name="telephone" class="form-control" placeholder="06XXXXXXXX" required />
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label" for="email">Adresse email <span class="text-danger">*</span></label>
                                                    <input type="email" id="email" name="email" class="form-control" placeholder="email@exemple.com" required />
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label" for="mot_de_passe">Mot de passe <span class="text-danger">*</span></label>
                                                    <div class="input-group form-password-toggle">
                                                        <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;" aria-describedby="mot_de_passe" required />
                                                        <span class="input-group-text cursor-pointer"><i class="ti ti-eye-off"></i></span>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label" for="adresse">Adresse <span class="text-danger">*</span></label>
                                                    <textarea id="adresse" name="adresse" class="form-control" rows="2" placeholder="Adresse complète..." required></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card mb-4">
                                        <div class="card-header border-bottom">
                                            <h5 class="card-title mb-0"><i class="ti ti-map-pin text-primary me-2"></i> Affectation & Identifiants</h5>
                                        </div>
                                        <div class="card-body mt-3">
                                            <div class="row g-3">
                                                <div class="col-md-12">
                                                    <label class="form-label" for="zone_id">Zone d'affectation <span class="text-danger">*</span></label>
                                                    <select id="zone_id" name="zone_id" class="selectpicker w-100" data-style="btn-default" data-live-search="true" required>
                                                        <option value="" disabled selected>Choisir une zone</option>
                                                        <?php foreach ($Zones as $Zone): ?>
                                                            <option value="<?= $Zone["id"] ?>"><?= $Zone["name"] ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>

                                                <!-- NOUVEAU : Hub dynamique -->
                                                <div class="col-md-12" id="hub_wrapper">
                                                    <label class="form-label" for="hub_id">Hub <span class="text-danger">*</span></label>
                                                    <select id="hub_id" name="hub_id" class="selectpicker w-100" data-style="btn-default" data-live-search="true">
                                                        <option value="" disabled selected>Choisir un hub</option>
                                                    </select>
                                                    <div id="hub_loading" class="text-muted small mt-1" style="display: none;">
                                                        <i class="ti ti-loader ti-spin me-1"></i> Chargement des hubs...
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label" for="cin">C.I.N <span class="text-danger">*</span></label>
                                                    <input type="text" id="cin" name="cin" class="form-control" placeholder="Ex: EE123456" required />
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label" for="ice">I.C.E (Auto-entrepreneur)</label>
                                                    <input type="text" id="ice" name="ice" class="form-control" placeholder="N° ICE" />
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>

                                <div class="col-xl-4 col-lg-5 col-md-12">
                                    <div class="card mb-4">
                                        <div class="card-header border-bottom">
                                            <h5 class="card-title mb-0"><i class="ti ti-building-bank text-primary me-2"></i> Coordonnées Bancaires</h5>
                                        </div>
                                        <div class="card-body mt-3">
                                            <div class="mb-3">
                                                <label class="form-label" for="nom_banque">Nom de la banque</label>
                                                <select id="nom_banque" name="nom_banque" class="selectpicker w-100" data-style="btn-default">
                                                    <option value="" selected>Choisir une banque</option>
                                                    <option value="CIH">CIH Bank</option>
                                                    <option value="Attijariwafa">Attijariwafa Bank</option>
                                                    <option value="BMCE">BMCE Bank of Africa</option>
                                                    <option value="Banque Populaire">Banque Populaire</option>
                                                    <option value="Societe Generale">Société Générale</option>
                                                    <option value="Credit Agricole">Crédit Agricole</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label" for="rib">Numéro de compte (RIB)</label>
                                                <input type="text" id="rib" name="rib" class="form-control" placeholder="Les 24 chiffres du RIB" maxlength="24" />
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card mb-4">
                                        <div class="card-header border-bottom">
                                            <h5 class="card-title mb-0"><i class="ti ti-file-upload text-primary me-2"></i> Documents (Upload)</h5>
                                        </div>
                                        <div class="card-body mt-3">
                                            <div class="mb-3">
                                                <label class="form-label" for="photo_profil">Photo de profil</label>
                                                <input class="form-control" type="file" id="photo_profil" name="photo_profil" accept="image/png, image/jpeg" />
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label" for="fichier_cin">Copie C.I.N (Recto/Verso)</label>
                                                <input class="form-control" type="file" id="fichier_cin" name="fichier_cin" accept=".jpg,.png,.pdf" />
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label" for="fichier_contrat">Contrat signé</label>
                                                <input class="form-control" type="file" id="fichier_contrat" name="fichier_contrat" accept=".pdf" />
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label" for="fichier_auto_entrepreneur">Auto Entrepreneur</label>
                                                <input class="form-control" type="file" id="fichier_auto_entrepreneur" name="fichier_auto_entrepreneur" accept=".pdf" />
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>

                            <div class="row">
                                <div class="col-12 text-end mt-2 mb-5">
                                    <button type="reset" class="btn btn-label-secondary me-2">Annuler</button>
                                    <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-2"></i> Enregistrer le Livreur</button>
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
        $(document).ready(function() {

            $('#zone_id').on('changed.bs.select', function() {
                var zone_id = $(this).val();
                var $hubWrapper = $('#hub_wrapper');
                var $hubSelect = $('#hub_id');
                var $loading = $('#hub_loading');

                if (!zone_id) {
                    $hubWrapper.hide();
                    return;
                }

                $loading.show();
                $hubWrapper.show();
                $hubSelect.prop('disabled', true);

                $.getJSON('operations/Get/get_hubs_by_zone.php', {
                    zone_id: zone_id
                }, function(hubs) {
                    if (String($('#zone_id').val()) !== String(zone_id)) return;

                    // ✅ Destroy d'abord, sinon kaydoubl
                    $hubSelect.selectpicker('destroy');

                    // ✅ Vider complètement + remettre le placeholder
                    $hubSelect.empty().append('<option value="" disabled selected>Choisir un hub</option>');

                    if (hubs.length === 0) {
                        $hubWrapper.hide();
                    } else if (hubs.length === 1) {
                        $hubSelect.append(new Option(hubs[0].nom, hubs[0].id, true, true));
                        $hubWrapper.show();
                    } else {
                        $.each(hubs, function(i, hub) {
                            $hubSelect.append(new Option(hub.nom, hub.id));
                        });
                        $hubWrapper.show();
                    }

                    // ✅ Reinitialiser selectpicker proprement
                    $hubSelect.prop('disabled', false).selectpicker({
                        style: 'btn-default',
                        liveSearch: true
                    });

                    $loading.hide();

                }).fail(function() {
                    $loading.hide();
                    $hubWrapper.hide();
                    alert('Erreur lors du chargement des hubs.');
                });
            });

        });
    </script>
</body>

</html>