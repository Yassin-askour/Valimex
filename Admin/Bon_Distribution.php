<?php
include "Config/config.php";
require 'operations/verify.php';
require_once __DIR__ . '/../Config/Admin_Parcel_Status.php';

$reference = isset($_GET['id']) ? trim($_GET['id']) : '';

if (empty($reference)) {
    header("Location: Liste_Bon_Distribution");
    exit();
}

$stmt_bon = $pdo->prepare("SELECT * FROM bon_distribution WHERE reference = :ref");
$stmt_bon->execute([':ref' => $reference]);
$bon = $stmt_bon->fetch(PDO::FETCH_ASSOC);

if (!$bon) {
    header("Location: Liste_Bon_Distribution");
    exit();
}

$is_brouillon = ($bon['statu'] === 'Brouillon' || $bon['statu'] === 'Enregistrer');
$scanned_data_json = '[]';

if ($is_brouillon) {
    $stmt_count_s = $pdo->prepare("SELECT COUNT(*) FROM active_expeditions WHERE bon_distribution_id = :bon_id");
    $stmt_count_s->execute([':bon_id' => $bon['id']]);
    $count_scannes = $stmt_count_s->fetchColumn();

    $count_dispo = adminDispatchAvailability($pdo, (int) $hub_id);
} else {

    $stmt_count_s = $pdo->prepare("SELECT COUNT(*) FROM active_expeditions WHERE bon_distribution_ref = :reference AND bon_distribution_id = :bon_id");
    $stmt_count_s->execute([
        ':reference' => $reference,
        ':bon_id'    => $bon['id']
    ]);
    $count_scannes = $stmt_count_s->fetchColumn();

    $count_dispo = 0;

    $stmt_static = $pdo->prepare("SELECT tracking_code, client_name, client_phone, client_ville, prix, statut, status_code FROM active_expeditions WHERE bon_distribution_ref = :reference AND bon_distribution_id = :bon_id ORDER BY id ASC");
    $stmt_static->execute([
        ':reference' => $reference,
        ':bon_id'    => $bon['id']
    ]);

    $scanned_data_json = json_encode($stmt_static->fetchAll(PDO::FETCH_ASSOC));
}

?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Bon de Distribution - <?= htmlspecialchars($bon['reference']) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />

    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <script src="https://unpkg.com/html5-qrcode"></script>

    <style>
        /* ================= MOBILE ================= */

        @media (max-width:768px) {

            .container-fluid {
                padding: 12px !important;
            }

            .content-wrapper {
                padding-top: 10px;
            }

            /* Header */

            .d-flex.justify-content-between.align-items-center.mb-4 {

                display: block !important;

            }

            .d-flex.justify-content-between.align-items-center.mb-4 h4 {

                font-size: 20px;
                margin-bottom: 15px;

            }

            .d-flex.justify-content-between.align-items-center.mb-4 button {

                width: 100%;
                margin-bottom: 10px;

            }

            /* Stats */

            .stats-box {

                margin-bottom: 15px;

            }

            /* Scanner */

            .card .card-body {

                padding: 15px;

            }

            .input-group-lg {

                flex-wrap: wrap;

            }

            .input-group-lg .input-group-text {

                width: 60px;
                justify-content: center;

            }

            .input-group-lg input {

                width: 100% !important;
                margin-top: 10px;
                margin-bottom: 10px;
                border-radius: 8px !important;

            }

            .input-group-lg button {

                width: 100%;
                margin-top: 8px;
                border-radius: 8px !important;

            }

            /* Tables */

            .table-responsive {

                font-size: 13px;

            }

            /* DataTable */

            .dataTables_filter,
            .dataTables_length {

                width: 100%;
                margin-bottom: 10px;

            }

            .dataTables_filter input {

                width: 100% !important;

            }

            .dataTables_paginate {

                justify-content: center !important;

            }

            /* Camera */

            #reader {

                min-height: 400px;

            }

            .modal-dialog {

                margin: 0;

            }

            .modal-content {

                border-radius: 0;

                height: 100vh;

            }

        }

        @media (max-width:768px) {

            .card.mb-4 {

                position: sticky;
                top: 0;
                z-index: 999;
                background: var(--admin-panel);
                box-shadow: 0 3px 12px rgba(0, 0, 0, .12);

            }

        }

        @media(max-width:768px) {

            table {

                white-space: nowrap;

            }

            .table td,
            .table th {

                padding: .65rem;

            }

        }

        .scanner-input {
            text-align: center;
            font-size: 1.1rem;
            letter-spacing: 1px;
            padding: 12px;
        }

        .stats-box {
            transition: all 0.3s ease;
        }

        .stats-box:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        /* Style l checkbox bach tban kbira chwiya */
        .colis-checkbox,
        #checkAll {
            cursor: pointer;
            transform: scale(1.2);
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
                            <h4 class="fw-bold py-2 mb-0">
                                <span class="text-muted fw-light"></span>Bon de Distribution
                            </h4>
                            <div>
                                <a href="<?= Cdn_URL_ ?>PDF/Bons_Livraison?id=<?= $bon["id"] ?>" class="btn btn-label-secondary btn-sm" target="_blank"><i class="ti ti-file-text me-1"></i> Document</a>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-sm-6 col-lg-3 mb-3 mb-lg-0">
                                <div class="card <?= $is_brouillon ? 'bg-success' : 'bg-primary' ?> text-white h-100 stats-box">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h4 class="text-white mb-1"><?= htmlspecialchars($bon['reference']) ?></h4>
                                                <small class="d-block mb-1 opacity-75">Créé le : <?= date('d/m/Y H:i', strtotime($bon['date_creation'])) ?></small>
                                                <span class="badge bg-white <?= $is_brouillon ? 'text-success' : 'text-primary' ?> mt-1"><?= htmlspecialchars($bon['statu']) ?></span>
                                            </div>
                                            <div class="avatar">
                                                <span class="avatar-initial rounded bg-white <?= $is_brouillon ? 'text-success' : 'text-primary' ?> fs-4 fw-bold shadow-sm">
                                                    <span id="count_scanned"><?= $count_scannes ?></span>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-lg-3 mb-3 mb-lg-0">
                                <div class="card h-100 stats-box border-start border-warning border-3">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <p class="text-muted mb-1 fs-6">Hub Actuel</p>
                                                <h5 class="mb-0 fw-bold"><?= htmlspecialchars($bon['hub_name'] ?? 'N/A') ?></h5>
                                            </div>
                                            <div class="avatar"><span class="avatar-initial rounded bg-label-warning"><i class="ti ti-building fs-4"></i></span></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-lg-3 mb-3 mb-sm-0">
                                <div class="card h-100 stats-box border-start border-danger border-3">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <p class="text-muted mb-1 fs-6">Zone de Livraison</p>
                                                <h5 class="mb-0 fw-bold"><?= htmlspecialchars($bon['zone_name'] ?? 'N/A') ?></h5>
                                            </div>
                                            <div class="avatar"><span class="avatar-initial rounded bg-label-danger"><i class="ti ti-map-pin fs-4"></i></span></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <div class="card h-100 stats-box border-start border-primary border-3">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <p class="text-muted mb-1 fs-6">Livreur Assigné</p>
                                                <h5 class="mb-0 fw-bold"><?= htmlspecialchars($bon['livreur_name'] ?? 'N/A') ?></h5>
                                            </div>
                                            <div class="avatar"><span class="avatar-initial rounded bg-label-primary"><i class="ti ti-steering-wheel fs-4"></i></span></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if ($is_brouillon): ?>
                            <div class="card mb-4">
                                <div class="card-header border-bottom bg-lighter">
                                    <h5 class="mb-0 fw-bold"><i class="ti ti-barcode me-2"></i>Scanner le Code Suivi</h5>
                                </div>
                                <div class="card-body mt-4">
                                    <div class="row justify-content-center">
                                        <div class="col-md-8">
                                            <form id="scanForm" onsubmit="event.preventDefault(); ajouterColis();">
                                                <div class="input-group input-group-lg shadow-sm rounded">

                                                    <span class="input-group-text" id="openCamera" style="cursor:pointer;">
                                                        <i class="ti ti-camera"></i>
                                                    </span>

                                                    <input type="text"
                                                        id="code_suivi_input"
                                                        class="form-control scanner-input border-primary"
                                                        placeholder="Scanner ici..."
                                                        autofocus
                                                        autocomplete="off">

                                                    <button class="btn btn-primary" type="button" onclick="ajouterColis()">
                                                        <i class="ti ti-plus me-1"></i> Ajouter
                                                    </button>

                                                    <button class="btn btn-outline-secondary" type="button" onclick="location.reload()">
                                                        <i class="ti ti-refresh"></i>
                                                    </button>

                                                </div>
                                            </form>
                                            <div id="scanMsg" class="mt-2 text-center fw-semibold"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="row">
                            <div class="col-12 mb-4">
                                <div class="card">
                                    <div class="card-header border-bottom d-flex justify-content-between align-items-center">
                                        <h5 class="card-title mb-0 text-success"><i class="ti ti-package-export me-2"></i> Colis scannés (<span id="table_count_scanned"><?= $count_scannes ?></span>)</h5>

                                        <?php if ($is_brouillon): ?>
                                            <button class="btn btn-danger btn-sm" id="btn-retirer-selection" style="display: none;" onclick="retirerSelection()">
                                                <i class="ti ti-trash me-1"></i> Retirer la sélection
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive text-nowrap mt-3">
                                            <table class="table table-hover" id="ListArticles">
                                                <thead>
                                                    <tr>
                                                        <?php if ($is_brouillon): ?>
                                                            <th style="width: 50px;"><input class="form-check-input" type="checkbox" id="checkAll"></th>
                                                        <?php endif; ?>
                                                        <th>Code Suivi</th>
                                                        <th>Destinataire</th>
                                                        <th>Téléphone</th>
                                                        <th>Ville</th>
                                                        <th>Prix</th>
                                                        <th>Statut</th>
                                                        <?php if ($is_brouillon): ?>
                                                            <th>Action</th>
                                                        <?php endif; ?>
                                                    </tr>
                                                </thead>
                                                <tbody></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <?php if ($is_brouillon): ?>
                                <div class="col-12">
                                    <div class="card">
                                        <div class="card-header border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <h5 class="card-title mb-0"><i class="ti ti-list-check me-2"></i> Colis disponibles dans l'Hub (<span id="count_dispo"><?= $count_dispo ?></span>)</h5>
                                            <div class="d-flex align-items-center gap-2">
                                                <?= parcelStatusBadge('at_hub') ?>
                                                <!-- <button class="btn btn-success btn-sm" id="btn-ajouter-selection" style="display: none;" onclick="ajouterSelection()">
                                                    <i class="ti ti-plus me-1"></i> Ajouter la sélection (<span id="count-selection">0</span>)
                                                </button> -->
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="table-responsive text-nowrap mt-3">
                                                <table class="table table-striped" id="ListArticles2">
                                                    <thead>
                                                        <tr>
                                                            <th style="width: 50px;"><input class="form-check-input" type="checkbox" id="checkAllDispo"></th>
                                                            <th>Code Suivi</th>
                                                            <th>Destinataire</th>
                                                            <th>Téléphone</th>
                                                            <th>Ville</th>
                                                            <th>Prix</th>
                                                            <th>Statut</th>
                                                            <th>Action</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody></tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal fade" id="cameraModal" tabindex="-1">
                        <div class="modal-dialog modal-lg modal-dialog-centered modal-fullscreen-sm-down">
                            <div class="modal-content" style="height: auto;">
                                <div class="modal-header">
                                    <h5>Scanner les colis</h5>
                                    <button class="btn btn-danger btn-sm" id="stopCamera" style="position: absolute;top: 5px;right: 5px;">
                                        X
                                    </button>
                                </div>
                                <div class="modal-body">
                                    <div id="reader" style="width:100%;"></div>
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

    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>

    <script>
        const bon_id = <?= $bon['id'] ?>;
        const hub_id = <?= $bon['hub_id'] ?>;
        const is_brouillon = <?= $is_brouillon ? 'true' : 'false' ?>;

        var dt_scanned, dt_dispo;
        var soundSuccess = new Audio('success.mp3');
        var soundWarning = new Audio('warning.mp3');
        var soundError = new Audio('error.mp3');

        // ================= FONCTIONS GLOBALES =================
        function flashScreen(color) {
            var overlay = $('body');
            overlay.css('transition', 'background-color 0.2s');
            overlay.css('background-color', color);
            setTimeout(function() {
                overlay.css('background-color', "#f8f7fa");
            }, 800);
        }

        function updateCounters(scanned, dispo) {
            $('#count_scanned').text(scanned);
            $('#table_count_scanned').text(scanned);
            $('#count_dispo').text(dispo);
        }

        function toggleBulkAddBtn() {
            var count = $('.dispo-checkbox:checked').length;
            $('#count-selection').text(count);
            if (count > 0) {
                $('#btn-ajouter-selection').fadeIn(200);
            } else {
                $('#btn-ajouter-selection').fadeOut(200);
            }
        }

        function ajouterColis() {
            var code = $('#code_suivi_input').val().trim();
            if (code !== "") envoyerRequeteAjout([code]);
        }

        function ajouterColisDirect(code) {
            envoyerRequeteAjout([code]);
        }

        function ajouterSelection() {
            if (!is_brouillon) return;
            var selectedCodes = [];
            $('.dispo-checkbox:checked').each(function() {
                selectedCodes.push($(this).val());
            });

            if (selectedCodes.length === 0) return;

            var btn = $('#btn-ajouter-selection');
            btn.prop('disabled', true).html('<i class="ti ti-loader ti-spin me-1"></i> Ajout en cours...');

            envoyerRequeteAjout(selectedCodes, function() {
                btn.prop('disabled', false).html('<i class="ti ti-plus me-1"></i> Ajouter la sélection (<span id="count-selection">0</span>)');
                $('#checkAllDispo').prop('checked', false);
                toggleBulkAddBtn();
            });
        }

        function envoyerRequeteAjout(codesArray, callback) {
            if (!is_brouillon) return;

            var btnAdd = $('#scanForm button[type="button"]').first();
            var codeInput = $('#code_suivi_input');
            var msgDiv = $('#scanMsg');

            if (codesArray.length === 1 && !callback) {
                btnAdd.prop('disabled', true).html('<i class="ti ti-loader ti-spin"></i>');
            }

            $.ajax({
                url: 'operations/Add/Ajouter_Colis_Distribution.php',
                type: 'POST',
                data: {
                    bon_id: bon_id,
                    tracking_codes: codesArray
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        if (response.type === 'warning') {
                            soundWarning.currentTime = 0;
                            soundWarning.play();
                            flashScreen('#ff9f43');
                            msgDiv.html('<span class="text-warning">' + response.message + '</span>');
                        } else {
                            soundSuccess.currentTime = 0;
                            soundSuccess.play();
                            flashScreen('#28c76f');
                            msgDiv.html('<span class="text-success">' + response.message + '</span>');

                            updateCounters(response.new_scanned_count, response.new_dispo_count);
                            dt_scanned.ajax.reload(null, false);
                            dt_dispo.ajax.reload(null, false);
                            codeInput.val('').focus();
                        }
                    } else {
                        if (response.type === 'warning') {
                            soundWarning.currentTime = 0;
                            soundWarning.play();
                            flashScreen('#ff9f43');
                            msgDiv.html('<span class="text-warning">' + response.message + '</span>');
                        } else {
                            soundError.currentTime = 0;
                            soundError.play();
                            flashScreen('#ea5455');
                            msgDiv.html('<span class="text-danger">' + response.message + '</span>');
                        }
                        codeInput.select().focus();
                    }
                    if (typeof callback === 'function') callback();
                },
                error: function() {
                    soundError.currentTime = 0;
                    soundError.play();
                    flashScreen('#ea5455');
                    msgDiv.html('<span class="text-danger">Erreur serveur.</span>');
                    codeInput.select().focus();
                    if (typeof callback === 'function') callback();
                },
                complete: function() {
                    if (codesArray.length === 1 && !callback) {
                        btnAdd.prop('disabled', false).html('<i class="ti ti-plus me-1"></i> Ajouter');
                    }
                }
            });
        }

        function retirerColis(code) {
            if (!is_brouillon) return;
            executerRetrait([code]);
        }

        function retirerSelection() {
            if (!is_brouillon) return;
            var selectedCodes = [];
            $('.colis-checkbox:checked').each(function() {
                selectedCodes.push($(this).val());
            });

            if (selectedCodes.length > 0) {
                executerRetrait(selectedCodes);
            }
        }

        function executerRetrait(codesArray) {
            $.ajax({
                url: 'operations/Delete/Retirer_Colis_Distribution.php',
                type: 'POST',
                data: {
                    bon_id: bon_id,
                    codes: codesArray
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        soundSuccess.currentTime = 0;
                        soundSuccess.play();
                        updateCounters(response.new_scanned_count, response.new_dispo_count);
                        dt_scanned.ajax.reload(null, false);
                        dt_dispo.ajax.reload(null, false);
                        $('#checkAll').prop('checked', false);
                        $('#btn-retirer-selection').fadeOut();
                        $('#code_suivi_input').focus();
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

        let html5QrCode;
        let lastCode = "";
        $("#openCamera").click(function() {
            $("#cameraModal").modal("show");
            setTimeout(function() {
                html5QrCode = new Html5Qrcode("reader");
                html5QrCode.start({
                        facingMode: "environment"
                    }, {
                        fps: 10,
                        qrbox: {
                            width: 300,
                            height: 120
                        }
                    },
                    function(decodedText) {
                        if (lastCode === decodedText)
                            return;
                        lastCode = decodedText;
                        $("#code_suivi_input").val(decodedText);
                        ajouterColis();
                        setTimeout(function() {
                            lastCode = "";
                        }, 1000);
                    }
                );
            }, 400);
        });
        $("#stopCamera").click(function() {
            if (html5QrCode) {
                html5QrCode.stop().then(function() {
                    $("#cameraModal").modal("hide");
                });
            }
        });
        $('#cameraModal').on('hidden.bs.modal', function() {
            if (html5QrCode) {
                html5QrCode.stop().catch(() => {});
            }
        });

        $(document).ready(function() {

            if (is_brouillon) {
                // ================= MODE BROUILLON =================
                dt_scanned = $("#ListArticles").DataTable({
                    processing: true,
                    serverSide: false,
                    ajax: {
                        url: 'operations/Get/Get_Scanned_Colis.php',
                        type: 'POST',
                        data: {
                            bon_id: bon_id
                        }
                    },
                    order: [
                        [1, 'desc']
                    ],
                    dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end mt-n6 mt-md-0"f>><"table-responsive"t><"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
                    language: {
                        paginate: {
                            next: '<i class="ti ti-chevron-right ti-sm"></i>',
                            previous: '<i class="ti ti-chevron-left ti-sm"></i>'
                        },
                        emptyTable: "Aucun colis scanné pour le moment."
                    },
                    columns: [{
                            data: 'tracking_code',
                            orderable: false,
                            searchable: false,
                            render: function(data) {
                                return '<input class="form-check-input colis-checkbox" type="checkbox" value="' + data + '">';
                            }
                        },
                        {
                            data: 'tracking_code',
                            render: function(data) {
                                return '<span class="fw-semibold text-primary">' + data + '</span>';
                            }
                        },
                        {
                            data: 'client_name'
                        },
                        {
                            data: 'client_phone'
                        },
                        {
                            data: 'client_ville'
                        },
                        {
                            data: 'prix',
                            render: function(data) {
                                return data + ' DH';
                            }
                        },
                        {
                            data: 'statut',
                            render: function(data, type, row) {
                                const state = row.main_status;
                                const label = state ? state.label : data;
                                if (type !== 'display') return label;
                                const badge = $('<span>', {class: 'badge'}).text(label);
                                if (state) badge.attr({'data-parcel-status': state.code, style: state.style});
                                return badge.prop('outerHTML');
                            }
                        },
                        {
                            data: 'tracking_code',
                            orderable: false,
                            render: function(data) {
                                return '<button type="button" class="btn btn-icon btn-sm btn-label-danger" onclick="retirerColis(\'' + data + '\')"><i class="ti ti-trash"></i></button>';
                            }
                        }
                    ]
                });

                dt_dispo = $("#ListArticles2").DataTable({
                    processing: true,
                    ajax: {
                        url: 'operations/Get/Get_Dispo_Colis.php',
                        type: 'POST',
                        data: {
                            hub_id: hub_id,
                            bon_id: bon_id
                        }
                    },
                    order: [],
                    dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end mt-n6 mt-md-0"f>><"table-responsive"t><"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
                    language: {
                        paginate: {
                            next: '<i class="ti ti-chevron-right ti-sm"></i>',
                            previous: '<i class="ti ti-chevron-left ti-sm"></i>'
                        }
                    },
                    columns: [{
                            data: 'tracking_code',
                            orderable: false,
                            searchable: false,
                            render: function(data) {
                                return '<input class="form-check-input dispo-checkbox" type="checkbox" value="' + data + '">';
                            }
                        },
                        {
                            data: 'tracking_code',
                            render: function(data) {
                                return '<span class="fw-semibold">' + data + '</span>';
                            }
                        },
                        {
                            data: 'client_name'
                        },
                        {
                            data: 'client_phone'
                        },
                        {
                            data: 'client_ville'
                        },
                        {
                            data: 'prix',
                            render: function(data) {
                                return data + ' DH';
                            }
                        },
                        {
                            data: 'statut',
                            render: function(data, type, row) {
                                const state = row.main_status;
                                const label = state?.label || data;
                                if (type !== 'display') return label;
                                const badge = $('<span>', {class: 'badge'}).text(label);
                                if (state) badge.attr({'data-parcel-status': state.code, style: state.style});
                                return badge.prop('outerHTML');
                            }
                        },
                        {
                            data: 'tracking_code',
                            orderable: false,
                            render: function(data) {
                                return '<button type="button" class="btn btn-sm btn-primary" onclick="ajouterColisDirect(\'' + data + '\')"><i class="ti ti-plus me-1"></i> Ajouter</button>';
                            }
                        }
                    ]
                });

                // Keep focus on input only in mode Brouillon
                $('body').on('click', function(e) {
                    if (!$(e.target).closest('button, a, input, select').length) {
                        $('#code_suivi_input').focus();
                    }
                });

            } else {
                // ================= MODE HISTORIQUE =================
                dt_scanned = $("#ListArticles").DataTable({
                    data: <?= $scanned_data_json ?>,
                    order: [],
                    dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end mt-n6 mt-md-0"f>><"table-responsive"t><"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
                    language: {
                        paginate: {
                            next: '<i class="ti ti-chevron-right ti-sm"></i>',
                            previous: '<i class="ti ti-chevron-left ti-sm"></i>'
                        },
                        emptyTable: "Aucun colis trouvé pour ce bon."
                    },
                    columns: [{
                            data: 'tracking_code',
                            render: function(data) {
                                return '<span class="fw-semibold text-primary">' + data + '</span>';
                            }
                        },
                        {
                            data: 'client_name',
                            render: function(data) {
                                return data ? data : 'N/A';
                            }
                        },
                        {
                            data: 'client_phone',
                            render: function(data) {
                                return data ? data : 'N/A';
                            }
                        },
                        {
                            data: 'client_ville',
                            render: function(data) {
                                return data ? data : 'N/A';
                            }
                        },
                        {
                            data: 'prix',
                            render: function(data) {
                                return (data ? data : '0.00') + ' DH';
                            }
                        },
                        {
                            data: 'statut',
                            render: function(data, type, row) {
                                const state = row.main_status;
                                const label = state ? state.label : data;
                                if (type !== 'display') return label;
                                const badge = $('<span>', {class: 'badge'}).text(label);
                                if (state) badge.attr({'data-parcel-status': state.code, style: state.style});
                                return badge.prop('outerHTML');
                            }
                        }
                    ]
                });
            }

            // ================= CHECKBOXES SCANNES =================
            if (is_brouillon) {
                $('#checkAll').on('change', function() {
                    $('.colis-checkbox').prop('checked', $(this).prop('checked'));
                    toggleBulkRemoveBtn();
                });

                $('#ListArticles tbody').on('change', '.colis-checkbox', function() {
                    toggleBulkRemoveBtn();
                    if (!$(this).prop('checked')) {
                        $('#checkAll').prop('checked', false);
                    }
                });

                function toggleBulkRemoveBtn() {
                    if ($('.colis-checkbox:checked').length > 0) {
                        $('#btn-retirer-selection').fadeIn(200);
                    } else {
                        $('#btn-retirer-selection').fadeOut(200);
                    }
                }

                // ================= CHECKBOXES DISPO (JDID) =================
                $('#checkAllDispo').on('change', function() {
                    var isChecked = $(this).prop('checked');
                    $('.dispo-checkbox').each(function() {
                        $(this).prop('checked', isChecked);
                    });
                    toggleBulkAddBtn();
                });

                $('#ListArticles2 tbody').on('change', '.dispo-checkbox', function() {
                    toggleBulkAddBtn();
                    if (!$(this).prop('checked')) {
                        $('#checkAllDispo').prop('checked', false);
                    } else {
                        var total = $('.dispo-checkbox').length;
                        var checked = $('.dispo-checkbox:checked').length;
                        if (total === checked && total > 0) {
                            $('#checkAllDispo').prop('checked', true);
                        }
                    }
                });

                // Lorsque DataTables tbddel page wla treload
                dt_dispo.on('draw', function() {
                    $('#checkAllDispo').prop('checked', false);
                    toggleBulkAddBtn();
                });
            }
        });
    </script>
</body>

</html>