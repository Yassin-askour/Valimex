<?php
    include "Config/config.php";
    require 'operations/verify.php';

    // Jib les zones f blast les hubs
    $sql_zones = "SELECT * FROM zones ORDER BY name ASC";
    $stmt_zones = $pdo->prepare($sql_zones);
    $stmt_zones->execute();
    $Zones = $stmt_zones->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ajouter un bon de réception — VALIMEX</title> <!-- Baddalna l'titre -->
    
    <?php require_once __DIR__ . '/../Config/Favicon_Head.php'; ?>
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
    <script src="<?= Cdn_URL_ ?>assets/js/config.js?v=2"></script>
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
                            <div class="col-md-12">
                                <div class="card mb-4">
                                    <div class="card-header border-bottom">
                                        <h5 class="card-title mb-0">Ajouter Bon de Réception</h5>
                                    </div>
                                    <div class="card-body mt-4">
                                        <!-- Baddalna l'action l Bon_Reception -->
                                        <form action="operations/Add/Bon_Reception" method="POST">
                                            
                                            <div class="row g-3">
                                                <!-- La Zone (Blast L'Hub l9dim) -->
                                                <div class="col-md-6">
                                                    <label class="form-label" for="zone_id">Sélectionner une Zone <span class="text-danger">*</span></label>
                                                    <select id="zone_id" name="zone_id" class="selectpicker w-100" data-style="btn-default" data-live-search="true" required>
                                                        <option value="" disabled selected>Choisir une Zone...</option>
                                                        <?php foreach ($Zones as $zone): ?>
                                                            <option value="<?= $zone["id"] ?>"><?= htmlspecialchars($zone["name"]) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>

                                                <!-- L'Hub li ghadi ytl3 3la 7sab la Zone -->
                                                <div class="col-md-6">
                                                    <label class="form-label" for="hub_id">Sélectionner un Hub <span class="text-danger">*</span></label>
                                                    <select id="hub_id" name="hub_id" class="selectpicker w-100" data-style="btn-default" data-live-search="true" disabled required>
                                                        <option value="" disabled selected>Veuillez d'abord choisir une Zone</option>
                                                    </select>
                                                    <div id="hub_loading" class="text-muted small mt-1" style="display: none;">
                                                        <i class="ti ti-loader ti-spin me-1"></i> Chargement des hubs...
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="mt-4 text-end">
                                                <button type="submit" class="btn btn-primary"><i class="ti ti-check me-2"></i> Ajouter le Bon</button>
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
    </div>

    <!-- Scripts -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>

    <script>
        $(document).ready(function() {
            $('#zone_id').on('changed.bs.select', function() {
                var zone_id = $(this).val();
                var $hubSelect = $('#hub_id');
                var $loading = $('#hub_loading');

                if (!zone_id) {
                    $hubSelect.selectpicker('destroy');
                    $hubSelect.empty().append('<option value="" disabled selected>Veuillez d\'abord choisir une Zone</option>');
                    $hubSelect.prop('disabled', true).selectpicker({ style: 'btn-default', liveSearch: true });
                    return;
                }

                $loading.show();
                $hubSelect.prop('disabled', true).selectpicker('refresh');

                // Khas ykon 3ndk fichier PHP li kayjib les hubs b zone_id
                $.getJSON('operations/Get/get_hubs_by_zone.php', { zone_id: zone_id }, function(hubs) {
                    if (String($('#zone_id').val()) !== String(zone_id)) return;
                    
                    $hubSelect.selectpicker('destroy');
                    $hubSelect.empty();

                    if (hubs.length === 0) {
                        $hubSelect.append('<option value="" disabled selected>Aucun hub disponible dans cette zone</option>');
                    } else if (hubs.length === 1) {
                        // Hna fen kaydar select auto ila kan ghi hub wa7ed
                        $hubSelect.append(new Option(hubs[0].nom, hubs[0].id, true, true));
                    } else {
                        $hubSelect.append('<option value="" disabled selected>Choisir un Hub...</option>');
                        $.each(hubs, function(index, hub) {
                            $hubSelect.append(new Option(hub.nom, hub.id));
                        });
                    }

                    $hubSelect.prop('disabled', false).selectpicker({
                        style: 'btn-default',
                        liveSearch: true
                    });
                    
                    $loading.hide();

                }).fail(function() {
                    $loading.hide();
                    alert('Erreur lors du chargement des hubs. Réesayez plus tard.');
                    
                    $hubSelect.selectpicker('destroy');
                    $hubSelect.empty().append('<option value="" disabled selected>Erreur de chargement</option>');
                    $hubSelect.prop('disabled', true).selectpicker({ style: 'btn-default', liveSearch: true });
                });
            });
        });
    </script>
</body>
</html>