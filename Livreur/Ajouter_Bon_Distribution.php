<?php
    include "Config/config.php";
    require 'operations/verify.php';

    $sql_hubs = "SELECT id, nom FROM hubs WHERE statut IN ('Active', 'Activer') AND id = (SELECT hub_id FROM livreurs WHERE id = " . (int) $user_id . " AND zone_id = hubs.zone_id) ORDER BY nom ASC";
    $stmt_hubs = $pdo->prepare($sql_hubs);
    $stmt_hubs->execute();
    $Hubs = $stmt_hubs->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ajouter un bon de distribution — VALIMEX</title>
    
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
                                        <h5 class="card-title mb-0">Ajouter Bon de Distribution</h5>
                                    </div>
                                    <div class="card-body mt-4">
                                        <form action="operations/Add/Bon_Distribution" method="POST">
                                            
                                            <div class="row g-3">
                                                <!-- L'Hub -->
                                                <div class="col-md-6">
                                                    <label class="form-label" for="hub_id">Sélectionner un Hub <span class="text-danger">*</span></label>
                                                    <select id="hub_id" name="hub_id" class="selectpicker w-100" data-style="btn-default" data-live-search="true" required>
                                                        <option value="" disabled selected>Choisir un Hub...</option>
                                                        <?php foreach ($Hubs as $hub): ?>
                                                            <option value="<?= $hub["id"] ?>"><?= htmlspecialchars($hub["nom"]) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>

                                                <!-- Le Livreur li ghadi ytl3 automatique -->
                                                <div class="col-md-6">
                                                    <label class="form-label" for="livreur_id">Sélectionner un Livreur <span class="text-danger">*</span></label>
                                                    <select id="livreur_id" name="livreur_id" class="selectpicker w-100" data-style="btn-default" data-live-search="true" disabled required>
                                                        <option value="" disabled selected>Veuillez d'abord choisir un Hub</option>
                                                    </select>
                                                    <div id="livreur_loading" class="text-muted small mt-1" style="display: none;">
                                                        <i class="ti ti-loader ti-spin me-1"></i> Chargement des livreurs...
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
            $('#hub_id').on('changed.bs.select', function() {
                var hub_id = $(this).val();
                var $livreurSelect = $('#livreur_id');
                var $loading = $('#livreur_loading');

                if (!hub_id) {
                    $livreurSelect.selectpicker('destroy');
                    $livreurSelect.empty().append('<option value="" disabled selected>Veuillez d\'abord choisir un Hub</option>');
                    $livreurSelect.prop('disabled', true).selectpicker({ style: 'btn-default', liveSearch: true });
                    return;
                }

                $loading.show();
                $livreurSelect.prop('disabled', true).selectpicker('refresh');

                $.getJSON('operations/Get/get_livreurs_by_hub.php', { hub_id: hub_id }, function(livreurs) {
                    if (String($('#hub_id').val()) !== String(hub_id)) return;
                    
                    $livreurSelect.selectpicker('destroy');
                    $livreurSelect.empty();

                    if (livreurs.length === 0) {
                        $livreurSelect.append('<option value="" disabled selected>Aucun livreur trouvé f had l\'hub</option>');
                    } else {
                        $livreurSelect.append('<option value="" disabled selected>Choisir un livreur...</option>');
                        $.each(livreurs, function(index, livreur) {
                            $livreurSelect.append(new Option(livreur.nom_complet, livreur.id));
                        });
                    }

                    $livreurSelect.prop('disabled', false).selectpicker({
                        style: 'btn-default',
                        liveSearch: true
                    });
                    
                    $loading.hide();

                }).fail(function() {
                    $loading.hide();
                    alert('Erreur lors du chargement des livreurs. Réesayez plus tard.');
                    
                    $livreurSelect.selectpicker('destroy');
                    $livreurSelect.empty().append('<option value="" disabled selected>Erreur de chargement</option>');
                    $livreurSelect.prop('disabled', true).selectpicker({ style: 'btn-default', liveSearch: true });
                });
            });
        });
    </script>
</body>
</html>