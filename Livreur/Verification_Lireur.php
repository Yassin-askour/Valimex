<?php
include "Config/config.php";
require 'operations/verify.php';

// Njibo ga3 les colis li 3endhom livreur (livreur_id != 0)
$stmtColis = $pdo->prepare("SELECT id, tracking_code, client_name, client_phone, client_ville, livreur_name, livreur_id, bon_distribution_ref, prix, tarif, statut, creation_date FROM active_expeditions WHERE livreur_id != 0 ORDER BY creation_date DESC");
$stmtColis->execute();
$colis_list = $stmtColis->fetchAll(PDO::FETCH_ASSOC);
$total_avec_livreur = count($colis_list);

// N7esbo ch7al mn colis 3endhom distribution
$stmtDist = $pdo->query("SELECT COUNT(*) FROM active_expeditions WHERE bon_distribution_id IS NOT NULL AND livreur_id != 0");
$total_en_distribution = $stmtDist->fetchColumn();

// N7esbo ch7al mn colis en cours
$stmtEncours = $pdo->query("SELECT COUNT(*) FROM active_expeditions WHERE is_encours = 1 AND livreur_id != 0");
$total_encours = $stmtEncours->fetchColumn();
?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Vérification du livreur — VALIMEX</title>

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
                                <h4 class="mb-0">Désaffectation des Colis</h4>
                                <p class="text-muted mb-0">Retirer les colis du livreur / distribution</p>
                            </div>
                        </div>

                        <!-- Stat Cards -->
                        <div class="row mb-4 g-3">
                            <div class="col-sm-6 col-xl-4">
                                <div class="card stat-card shadow-sm h-100">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="content-left">
                                                <span class="text-muted mb-1 d-block">Total Avec Livreur</span>
                                                <h4 class="mb-0 fw-bold text-primary" id="total_avec_livreur"><?= $total_avec_livreur ?></h4>
                                            </div>
                                            <span class="badge bg-label-primary rounded p-2"><i class="ti ti-truck ti-sm"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-4">
                                <div class="card stat-card shadow-sm h-100" style="border-left-color: #ff9f43;">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="content-left">
                                                <span class="text-muted mb-1 d-block">En Distribution</span>
                                                <h4 class="mb-0 fw-bold text-warning" id="total_en_distribution"><?= $total_en_distribution ?></h4>
                                            </div>
                                            <span class="badge bg-label-warning rounded p-2"><i class="ti ti-package ti-sm"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-4">
                                <div class="card stat-card shadow-sm h-100" style="border-left-color: #28c76f;">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="content-left">
                                                <span class="text-muted mb-1 d-block">En Cours</span>
                                                <h4 class="mb-0 fw-bold text-success" id="total_encours"><?= $total_encours ?></h4>
                                            </div>
                                            <span class="badge bg-label-success rounded p-2"><i class="ti ti-clock ti-sm"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Scan Input -->
                        <div class="card mb-4 shadow-sm border-0">
                            <div class="card-body p-4 text-center">
                                <form id="form-scan" action="operations/Modifier/Desaffecter_Colis" method="POST">
                                    <div class="input-group input-group-merge input-group-lg mx-auto" style="max-width: 600px;">
                                        <span class="input-group-text" id="openCamera" style="cursor:pointer;">
                                            <i class="ti ti-barcode"></i>
                                        </span>
                                        <input type="text" id="code_suivi" name="code_suivi" class="form-control scan-input text-center" placeholder="Scannez ou tapez le code suivi..." autofocus autocomplete="off" required>
                                        <button class="btn btn-primary" type="submit" id="btn-scan">Désaffecter</button>
                                    </div>
                                    <small class="text-muted mt-2 d-block">Le colis sera retiré du livreur et de la distribution.</small>
                                </form>
                            </div>
                        </div>

                        <!-- Table -->
                        <div class="card shadow-sm border-0">
                            <div class="card-header border-bottom d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Colis encore affectés aux livreurs</h5>
                                <button type="button" class="btn btn-sm btn-label-danger" id="btn-desaffecter-selection">
                                    <i class="ti ti-trash me-1"></i> Désaffecter la sélection
                                </button>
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
                                                    <td><span class="badge bg-label-info"><?= htmlspecialchars($c['livreur_name'] ?? 'N/A') ?></span></td>
                                                    <td><?= htmlspecialchars($c['bon_distribution_ref'] ?? '-') ?></td>
                                                    <td><?= number_format((float)$c['prix'], 2) ?> DH</td>
                                                    <td><?= parcelStatusBadge($c['statut']) ?></td>
                                                    <td>
                                                        <button type="button" class="btn btn-icon btn-text-danger rounded-pill btn-sm" onclick="desaffecterColis(this, <?= $c['id'] ?>)"><i class="ti ti-x"></i></button>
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

            // Scan / Desaffecter submit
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

                            // Update stats
                            $('#total_avec_livreur').text(parseInt($('#total_avec_livreur').text()) - 1);
                            if (response.was_distribution) {
                                $('#total_en_distribution').text(parseInt($('#total_en_distribution').text()) - 1);
                            }
                            if (response.was_encours) {
                                $('#total_encours').text(parseInt($('#total_encours').text()) - 1);
                            }

                            // Remove row from table if it exists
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
                        btnScan.prop('disabled', false).text('Désaffecter');
                    }
                });
            });

            // Bulk desaffecter
            $('#btn-desaffecter-selection').on('click', function() {
                var selectedIds = [];
                var selectedRows = [];

                $('.colis-checkbox:checked').each(function() {
                    selectedIds.push($(this).val());
                    selectedRows.push($(this).parents('tr'));
                });

                if (selectedIds.length === 0) return;
                executerDesaffection(selectedIds, selectedRows);
            });
        });

        function desaffecterColis(btn, colis_id) {
            executerDesaffection([colis_id], [$(btn).parents('tr')]);
        }

        function executerDesaffection(idsArray, rowsArray) {
            $.ajax({
                url: 'operations/Modifier/Desaffecter_Colis_Multiple.php',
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
                        $('#total_avec_livreur').text(Math.max(0, parseInt($('#total_avec_livreur').text()) - response.desaffected));
                        $('#total_en_distribution').text(Math.max(0, parseInt($('#total_en_distribution').text()) - response.distribution_count));
                        $('#total_encours').text(Math.max(0, parseInt($('#total_encours').text()) - response.encours_count));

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