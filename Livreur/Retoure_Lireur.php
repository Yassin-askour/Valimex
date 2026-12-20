<?php
include "Config/config.php";
require 'operations/verify.php';

// --- Récupération des livreurs pour le filtre ---
$stmtLivreurs = $pdo->query("SELECT id, nom_complet FROM livreurs WHERE statut = 'Active' ORDER BY nom_complet ASC");
$livreurs_list = $stmtLivreurs->fetchAll(PDO::FETCH_ASSOC);

// --- Colis en retour (ba9in / non traités) ---
// On considère que les statuts de retour sont : Retour, Annulé, Refusé
// Si tu as d'autres statuts, modifie la condition IN(...)
$stmtColis = $pdo->prepare("SELECT e.id, e.tracking_code, e.client_name, e.client_phone, e.client_ville, e.livreur_name, e.livreur_id, e.bon_distribution_ref, e.prix, e.tarif, e.statut, e.creation_date, l.nom_complet as livreur_nom
    FROM active_expeditions e LEFT JOIN livreurs l ON e.livreur_id = l.id WHERE e.statut IN ('Retour', 'Annulé', 'Refusé', 'Retour en stock') AND e.livreur_id IS NOT NULL AND bon_retour_livreur_id IS NOT NULL ORDER BY e.creation_date DESC
");
$stmtColis->execute();
$colis_list = $stmtColis->fetchAll(PDO::FETCH_ASSOC);
$total_retour = count($colis_list);

// --- Stats : Annulé ---
$stmtAnnule = $pdo->query("SELECT COUNT(*) FROM active_expeditions WHERE statut = 'Annulé' AND livreur_id IS NOT NULL AND bon_retour_livreur_id IS NOT NULL");
$total_annule = $stmtAnnule->fetchColumn();

// --- Stats : Refusé ---
$stmtRefuse = $pdo->query("SELECT COUNT(*) FROM active_expeditions WHERE statut = 'Refusé' AND livreur_id IS NOT NULL AND bon_retour_livreur_id IS NOT NULL");
$total_refuse = $stmtRefuse->fetchColumn();

// Mapping des classes de badges selon le statut
$classList = [
    'Retour' => 'warning',
    'Annulé' => 'danger',
    'Refusé' => 'danger',
    'Retour en stock' => 'info',
    'En cours' => 'primary',
    'Livré' => 'success',
];
?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Retours livreur — VALIMEX</title>

    <?php require_once __DIR__ . '/../Config/Favicon_Head.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />

    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />

    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js?v=2"></script>
    <script src="https://unpkg.com/html5-qrcode"></script>

    <style>
        .stat-card {
            border-left: 4px solid #7367f0;
            background-color: #fff;
        }
        .scan-input {
            font-size: 1.2rem;
            font-weight: 600;
            letter-spacing: 1px;
        }
        .flash-success { background-color: #28c76f !important; }
        .flash-warning { background-color: #ff9f43 !important; }
        .flash-error { background-color: #ea5455 !important; }
        .filter-livreur {
            max-width: 250px;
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
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h4 class="mb-0">Gestion des Retours</h4>
                                <p class="text-muted mb-0">Suivi des colis retournés, annulés et refusés</p>
                            </div>
                        </div>
                        <!-- Stat Cards -->
                        <div class="row mb-4 g-3">
                            <div class="col-sm-6 col-xl-4">
                                <div class="card stat-card shadow-sm h-100">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="content-left">
                                                <span class="text-muted mb-1 d-block">Total Retours</span>
                                                <h4 class="mb-0 fw-bold text-primary" id="total_retour"><?= $total_retour ?></h4>
                                            </div>
                                            <span class="badge bg-label-primary rounded p-2"><i class="ti ti-truck-return ti-sm"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-4">
                                <div class="card stat-card shadow-sm h-100" style="border-left-color: #ea5455;">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="content-left">
                                                <span class="text-muted mb-1 d-block">Annulés</span>
                                                <h4 class="mb-0 fw-bold text-danger" id="total_annule"><?= $total_annule ?></h4>
                                            </div>
                                            <span class="badge bg-label-danger rounded p-2"><i class="ti ti-ban ti-sm"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-4">
                                <div class="card stat-card shadow-sm h-100" style="border-left-color: #ff9f43;">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="content-left">
                                                <span class="text-muted mb-1 d-block">Refusés</span>
                                                <h4 class="mb-0 fw-bold text-warning" id="total_refuse"><?= $total_refuse ?></h4>
                                            </div>
                                            <span class="badge bg-label-warning rounded p-2"><i class="ti ti-thumb-down ti-sm"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Scan Input -->
                        <div class="card mb-4 shadow-sm border-0">
                            <div class="card-body p-4 text-center">
                                <form id="form-scan" action="operations/Modifier/Traiter_Retour" method="POST">
                                    <div class="input-group input-group-merge input-group-lg mx-auto" style="max-width: 600px;">
                                        <span class="input-group-text" id="openCamera" style="cursor:pointer;">
                                            <i class="ti ti-barcode"></i>
                                        </span>
                                        <input type="text" id="code_suivi" name="code_suivi" class="form-control scan-input text-center" placeholder="Scannez ou tapez le code suivi..." autofocus autocomplete="off" required>
                                        <button class="btn btn-primary" type="submit" id="btn-scan">Valider Retour</button>
                                    </div>
                                    <small class="text-muted mt-2 d-block">Le colis sera marqué comme retour traité / reçu.</small>
                                </form>
                            </div>
                        </div>

                        <!-- Table -->
                        <div class="card shadow-sm border-0">
                            <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <h5 class="card-title mb-0">Liste des colis en retour</h5>
                                <div class="d-flex align-items-center gap-2">
                                    <!-- Filtre par Livreur -->
                                    <select id="filterLivreur" class="form-select form-select-sm filter-livreur">
                                        <option value="">Tous les livreurs</option>
                                        <?php foreach ($livreurs_list as $liv): ?>
                                            <option value="<?= htmlspecialchars($liv['nom_complet']) ?>">
                                                <?= htmlspecialchars($liv['nom_complet']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" class="btn btn-sm btn-label-success" id="btn-traiter-selection">
                                        <i class="ti ti-check me-1"></i> Traiter la sélection
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive text-nowrap mt-3">
                                    <table id="ListArticles" class="table table-striped" style="width:100%">
                                        <thead>
                                            <tr>
                                                <th><input class="form-check-input" type="checkbox" id="checkAll"></th>
                                                <th>CODE SUIVI</th>
                                                <th>DESTINATAIRE</th>
                                                <th>TÉLÉPHONE</th>
                                                <th>VILLE</th>
                                                <th>LIVREUR</th>
                                                <th>BON DISTRIBUTION</th>
                                                <th>PRIX</th>
                                                <th>STATUT</th>
                                                <th>ACTIONS</th>
                                            </tr>
                                        </thead>
                                        <tbody class="table-border-bottom-0">
                                            <?php foreach ($colis_list as $c): ?>
                                                <tr data-id="<?= $c['id'] ?>">
                                                    <td><input class="form-check-input colis-checkbox" type="checkbox" value="<?= $c['id'] ?>"></td>
                                                    <td><span class="fw-bold text-primary"><?= htmlspecialchars($c['tracking_code']) ?></span></td>
                                                    <td><?= htmlspecialchars($c['client_name'] ?? '-') ?></td>
                                                    <td><?= htmlspecialchars($c['client_phone'] ?? '-') ?></td>
                                                    <td><?= htmlspecialchars($c['client_ville'] ?? '-') ?></td>
                                                    <td>
                                                        <span class="badge bg-label-info livreur-cell">
                                                            <?= htmlspecialchars($c['livreur_nom'] ?? $c['livreur_name'] ?? 'N/A') ?>
                                                        </span>
                                                    </td>
                                                    <td><?= htmlspecialchars($c['bon_distribution_ref'] ?? '-') ?></td>
                                                    <td><?= number_format((float)$c['prix'], 2) ?> DH</td>
                                                    <td>
                                                        <?= parcelStatusBadge($c['statut']) ?>
                                                    </td>
                                                    <td>
                                                        <button type="button" class="btn btn-icon btn-text-success rounded-pill btn-sm" onclick="traiterRetour(this, <?= $c['id'] ?>)" title="Marquer comme traité">
                                                            <i class="ti ti-check"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Camera Modal -->
                        <div class="modal fade" id="cameraModal" tabindex="-1">
                            <div class="modal-dialog modal-fullscreen-sm-down modal-lg modal-dialog-centered">
                                <div class="modal-content" style="height: auto;">
                                    <div class="modal-header">
                                        <h5>Scanner les colis</h5>
                                        <button class="btn btn-danger btn-sm" id="stopCamera" style="position: absolute;top: 5px;right: 5px;">X</button>
                                    </div>
                                    <div class="modal-body">
                                        <div id="reader" style="width:100%;"></div>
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
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>

    <script>
        let html5QrCode;
        let lastCode = "";
        var dt_ajax;
        var soundSuccess = new Audio('success.mp3');
        var soundWarning = new Audio('warning.mp3');
        var soundError = new Audio('error.mp3');

        // Camera QR Scanner
        $("#openCamera").click(function() {
            $("#cameraModal").modal("show");
            setTimeout(function() {
                html5QrCode = new Html5Qrcode("reader");
                html5QrCode.start(
                    { facingMode: "environment" },
                    { fps: 10, qrbox: { width: 300, height: 120 } },
                    function(decodedText) {
                        if (lastCode == decodedText) return;
                        lastCode = decodedText;
                        $("#code_suivi").val(decodedText);
                        $("#form-scan").submit();
                        setTimeout(function() { lastCode = ""; }, 1000);
                    }
                );
            }, 500);
        });

        $("#stopCamera").click(function() {
            if (html5QrCode) {
                html5QrCode.stop().then(function() { $("#cameraModal").modal("hide"); });
            }
        });

        $('#cameraModal').on('hidden.bs.modal', function() {
            if (html5QrCode) html5QrCode.stop().catch(() => {});
        });

        function flashScreen(color) {
            $('body').css('background-color', color);
            setTimeout(function() { $('body').css('background-color', "#f8f7fa"); }, 800);
        }

        $(document).ready(function() {
            // DataTable
            dt_ajax = $("#ListArticles").DataTable({
                processing: true,
                order: [],
                dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end mt-n6 mt-md-0"f>><"table-responsive"t><"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
                language: {
                    paginate: {
                        next: '<i class="ti ti-chevron-right ti-sm"></i>',
                        previous: '<i class="ti ti-chevron-left ti-sm"></i>',
                    },
                },
            });

            // Filtre par livreur
            $('#filterLivreur').on('change', function() {
                var livreur = $(this).val();
                // On filtre la colonne Livreur (index 5)
                dt_ajax.column(5).search(livreur ? livreur : '', true, false).draw();
            });

            // Auto-focus scan input
            $('body').on('click', function(e) {
                if (!$(e.target).closest('button, a, input[type="checkbox"], select, .modal').length) {
                    $('#code_suivi').focus();
                }
            });

            // Check all
            $('#checkAll').on('change', function() {
                $('.colis-checkbox').prop('checked', $(this).prop('checked'));
            });

            // Scan / Traiter submit
            $('#form-scan').on('submit', function(e) {
                e.preventDefault();
                var form = $(this);
                var codeInput = $('#code_suivi');
                var codeVal = codeInput.val().trim();
                var btnScan = $('#btn-scan');

                if (codeVal === '') return;

                btnScan.prop('disabled', true).html('<i class="ti ti-loader ti-spin"></i>');

                $.ajax({
                    url: form.attr('action'),
                    type: 'POST',
                    data: form.serialize(),
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            soundSuccess.currentTime = 0;
                            soundSuccess.play();
                            flashScreen('#28c76f');

                            // Update stats selon le statut retourné
                            $('#total_retour').text(Math.max(0, parseInt($('#total_retour').text()) - 1));
                            if (response.statut === 'Annulé') {
                                $('#total_annule').text(Math.max(0, parseInt($('#total_annule').text()) - 1));
                            } else if (response.statut === 'Refusé') {
                                $('#total_refuse').text(Math.max(0, parseInt($('#total_refuse').text()) - 1));
                            }

                            // Remove row
                            dt_ajax.row($('tr[data-id="' + response.colis_id + '"]')).remove().draw();

                            codeInput.val('').focus();
                        } else {
                            if (response.message && response.message.indexOf('déjà') !== -1) {
                                soundWarning.currentTime = 0;
                                soundWarning.play();
                                flashScreen('#ff9f43');
                            } else {
                                soundError.currentTime = 0;
                                soundError.play();
                                flashScreen('#ea5455');
                            }
                            codeInput.select().focus();
                        }
                    },
                    error: function() {
                        soundError.currentTime = 0;
                        soundError.play();
                        flashScreen('#ea5455');
                        codeInput.select().focus();
                    },
                    complete: function() {
                        btnScan.prop('disabled', false).text('Valider Retour');
                    }
                });
            });

            // Bulk traiter
            $('#btn-traiter-selection').on('click', function() {
                var selectedIds = [];
                var selectedRows = [];

                $('.colis-checkbox:checked').each(function() {
                    selectedIds.push($(this).val());
                    selectedRows.push($(this).parents('tr'));
                });

                if (selectedIds.length === 0) return;
                executerTraitement(selectedIds, selectedRows);
            });
        });

        function traiterRetour(btn, colis_id) {
            executerTraitement([colis_id], [$(btn).parents('tr')]);
        }

        function executerTraitement(idsArray, rowsArray) {
            $.ajax({
                url: 'operations/Modifier/Traiter_Retour_Multiple.php',
                type: 'POST',
                data: { colis_ids: idsArray },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        soundSuccess.currentTime = 0;
                        soundSuccess.play();

                        for (var i = 0; i < rowsArray.length; i++) {
                            dt_ajax.row(rowsArray[i]).remove();
                        }
                        dt_ajax.draw();

                        // Update stats
                        $('#total_retour').text(Math.max(0, parseInt($('#total_retour').text()) - response.total));
                        $('#total_annule').text(Math.max(0, parseInt($('#total_annule').text()) - response.annule_count));
                        $('#total_refuse').text(Math.max(0, parseInt($('#total_refuse').text()) - response.refuse_count));

                        $('#checkAll').prop('checked', false);
                        $('#code_suivi').focus();
                    } else {
                        soundError.currentTime = 0;
                        soundError.play();
                    }
                },
                error: function() {
                    soundError.currentTime = 0;
                    soundError.play();
                }
            });
        }
    </script>
</body>
</html>