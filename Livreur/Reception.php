<?php
include "Config/config.php";
require 'operations/verify.php';

// Njibo l'reference mn l'URL
$reference = $_GET['reference'] ?? '';

if (empty($reference)) {
    die("Référence invalide.");
}

// 1. Njibo les informations dyal l'bon de réception mn la base de données
$stmtBon = $pdo->prepare("
    SELECT b.*, h.nom AS hub_nom 
    FROM bons_reception b
    LEFT JOIN hubs h ON b.hub_id = h.id
    WHERE b.reference = ? AND b.deleted_at IS NULL AND b.hub_id = (SELECT hub_id FROM livreurs WHERE id = ?)
");
$stmtBon->execute([$reference, $user_id]);
$bon = $stmtBon->fetch(PDO::FETCH_ASSOC);

if (!$bon) {
    http_response_code(404);
    die("Bon de réception introuvable.");
}

$hub_nom = $bon['hub_nom'];
$date_creation = date('Y-m-d H:i', strtotime($bon['date_creation']));

// HADI HIYA LI ZEDNA BACH N3RFO WACH L'BON MSJEL WLA LA
$est_enregistre = ($bon['statut'] !== 'Nouveau');

// 2. Njibo les colis li deja dakhlin f had l'bon bach n-affichiwhom f l'tableau
// Modification : JOIN active_expeditions fi blast JOIN active_legacy_parcels
$stmtColis = $pdo->prepare("SELECT c.* FROM bon_reception_colis brc
    JOIN active_expeditions c ON brc.colis_id = c.id
    WHERE brc.bon_reception_id = ?
");
$stmtColis->execute([$bon['id']]);
$colis_list = $stmtColis->fetchAll(PDO::FETCH_ASSOC);

// N7esbo ch7al mn colis kayn
$total_scanne = count($colis_list);

?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Réception des colis — VALIMEX</title>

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
    </style>
    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
</head>

<body>
    <div id="flash-overlay" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 9999; pointer-events: none; display: none; opacity: 0.4;"></div>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php include 'includes/Menu.php'; ?>
            <div class="layout-page">
                <?php include 'includes/Navbar.php'; ?>
                <div class="content-wrapper">
                    <div class="flex-grow-1 container-p-y container-fluid">

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <p class="text-muted mb-0"><?= htmlspecialchars($reference) ?></p>
                            </div>
                            <div>
                                <?php if (!$est_enregistre): ?>
                                    <form action="operations/Modifier/Enregistrer" method="POST" id="form-valider">
                                        <?= valimexFormTokenField('confirm-receipt') ?>
                                        <input type="hidden" name="reference" value="<?= htmlspecialchars($reference) ?>">
                                        <button type="submit" class="btn btn-success">
                                            <i class="ti ti-device-floppy me-2"></i> Enregistrer le bon
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="badge bg-label-success fs-6"><i class="ti ti-check me-1"></i> Bon Enregistré</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="row mb-4 g-3">
                            <div class="col-sm-6 col-xl-3">
                                <div class="card stat-card shadow-sm h-100">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="content-left">
                                                <span class="text-muted mb-1 d-block">Référence</span>
                                                <h6 class="mb-0 fw-bold"><?= htmlspecialchars($reference) ?></h6>
                                            </div>
                                            <span class="badge bg-label-primary rounded p-2"><i class="ti ti-hash ti-sm"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <div class="card stat-card shadow-sm h-100" style="border-left-color: #00bad1;">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="content-left">
                                                <span class="text-muted mb-1 d-block">Hub Actuel</span>
                                                <h6 class="mb-0 fw-bold"><?= htmlspecialchars($hub_nom) ?></h6>
                                            </div>
                                            <span class="badge bg-label-info rounded p-2"><i class="ti ti-map-pin ti-sm"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <div class="card stat-card shadow-sm h-100" style="border-left-color: #ff9f43;">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="content-left">
                                                <span class="text-muted mb-1 d-block">Date Création</span>
                                                <h6 class="mb-0 fw-bold"><?= htmlspecialchars($date_creation) ?></h6>
                                            </div>
                                            <span class="badge bg-label-warning rounded p-2"><i class="ti ti-calendar ti-sm"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <div class="card stat-card shadow-sm h-100" style="border-left-color: #28c76f;">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="content-left">
                                                <span class="text-muted mb-1 d-block">Colis Scannés</span>
                                                <h4 class="mb-0 fw-bold text-success" id="total_scanne"><?= $total_scanne ?></h4>
                                            </div>
                                            <span class="badge bg-label-success rounded p-2"><i class="ti ti-package ti-sm"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if (!$est_enregistre): ?>
                            <div class="card mb-4 shadow-sm border-0">
                                <div class="card-body p-4 text-center">
                                    <form id="form-scan" action="operations/Add/Scan_Colis.php" method="POST">
                                        <input type="hidden" name="reference" value="<?= htmlspecialchars($reference) ?>">
                                        <div class="input-group input-group-merge input-group-lg mx-auto" style="max-width: 600px;">
                                            <span class="input-group-text" id="openCamera" style="cursor:pointer;">
                                                <i class="ti ti-barcode"></i>
                                            </span>
                                            <input type="text" id="code_suivi" name="code_suivi" class="form-control scan-input text-center" placeholder="Scannez ou tapez le code suivi ici..." autofocus autocomplete="off" required>
                                            <button class="btn btn-primary" type="submit" id="btn-scan">Ajouter</button>
                                        </div>
                                        <small class="text-muted mt-2 d-block">Appuyez sur "Entrée" ou utilisez la douchette pour scanner rapidement.</small>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="card shadow-sm border-0">
                            <div class="card-header border-bottom d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Liste des colis ajoutés</h5>
                                <?php if (!$est_enregistre): ?>
                                    <button type="button" class="btn btn-sm btn-label-danger" id="btn-retirer-selection">
                                        <i class="ti ti-trash me-1"></i> Retirer la sélection
                                    </button>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive text-nowrap mt-3">
                                    <table id="ListArticles" class="table table-striped" style="width:100%">
                                        <thead>
                                            <tr>
                                                <?php if (!$est_enregistre): ?>
                                                    <th><input class="form-check-input" type="checkbox" id="checkAll"></th>
                                                <?php endif; ?>
                                                <th>CODE SUIVI</th>
                                                <th>DESTINATAIRE</th>
                                                <th>DATE CRÉATION</th>
                                                <th>PRIX</th>
                                                <th>FRAIS</th>
                                                <th>VILLE</th>
                                                <th>STATUT</th>
                                                <?php if (!$est_enregistre): ?>
                                                    <th>ACTIONS</th>
                                                <?php endif; ?>
                                            </tr>
                                        </thead>
                                        <tbody class="table-border-bottom-0">
                                            <?php foreach ($colis_list as $c): ?>
                                                <tr>
                                                    <?php if (!$est_enregistre): ?>
                                                        <td><input class="form-check-input colis-checkbox" type="checkbox" value="<?= $c['id'] ?>"></td>
                                                    <?php endif; ?>
                                                    <td><span class="fw-bold text-primary"><?= htmlspecialchars($c['tracking_code']) ?></span></td>
                                                    <td><?= htmlspecialchars($c['client_name'] ?? '-') ?></td>
                                                    <td><?= htmlspecialchars($c['creation_date']) ?></td>
                                                    <td><?= number_format((float)$c['prix'], 2) ?> DH</td>
                                                    <td><?= number_format((float)$c['tarif'], 2) ?> DH</td>
                                                    <td><?= htmlspecialchars($c['client_ville'] ?? '-') ?></td>
                                                    <td><?= parcelStatusBadge($c['statut']) ?></td>
                                                    <?php if (!$est_enregistre): ?>
                                                        <td>
                                                            <button type="button" class="btn btn-icon btn-text-danger rounded-pill btn-sm" onclick="retirerColis(this, <?= $c['id'] ?>)"><i class="ti ti-x"></i></button>
                                                        </td>
                                                    <?php endif; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="modal fade" id="cameraModal" tabindex="-1">
                            <div class="modal-dialog modal-fullscreen-sm-down modal-lg modal-dialog-centered">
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
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>

    <script>
        let html5QrCode;
        let lastCode = "";
        $("#openCamera").click(function() {
            $("#cameraModal").modal("show");
            setTimeout(function() {
                html5QrCode = new Html5Qrcode("reader");
                html5QrCode.start(
                    {
                        facingMode: "environment"
                    },
                    {
                        fps: 10,
                        qrbox: {
                            width: 300,
                            height: 120
                        }
                    },
                    function(decodedText) {
                        if (lastCode == decodedText)
                            return;
                        lastCode = decodedText;
                        $("#code_suivi").val(decodedText);
                        $("#form-scan").submit();
                        setTimeout(function() {
                            lastCode = "";
                        }, 1000);
                    }
                );
            }, 500);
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
        var dt_ajax;
        var soundSuccess = new Audio('success.mp3');
        var soundWarning = new Audio('warning.mp3');
        var soundError = new Audio('error.mp3');

        $(document).ready(function() {
            var dt_ajax_table = $("#ListArticles");

            if (dt_ajax_table.length) {
                dt_ajax = dt_ajax_table.DataTable({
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
            }

            $('body').on('click', function(e) {
                if (!$(e.target).closest('button, a, input[type="checkbox"], select').length) {
                    $('#code_suivi').focus();
                }
            });

            $('#checkAll').on('change', function() {
                $('.colis-checkbox').prop('checked', $(this).prop('checked'));
            });

            function flashScreen(color) {
                var overlay = $('body');
                overlay.css('background-color', color);
                setTimeout(function() {
                    overlay.css('background-color', "#f8f7fa");
                }, 1000);
            }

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

                            var currentTotal = parseInt($('#total_scanne').text());
                            $('#total_scanne').text(currentTotal + 1);

                            var newRow = dt_ajax.row.add([
                                '<input class="form-check-input colis-checkbox" type="checkbox" value="' + response.colis.id + '">',
                                '<span class="fw-bold text-primary">' + response.colis.code_suivi + '</span>',
                                response.colis.destinataire,
                                response.colis.date_creation,
                                response.colis.prix,
                                response.colis.frais,
                                response.colis.ville,
                                '<span class="badge" style="' + response.colis.status_style + '">' + $('<div>').text(response.colis.status_label).html() + '</span>',
                                '<button type="button" class="btn btn-icon btn-text-danger rounded-pill btn-sm" onclick="retirerColis(this, ' + response.colis.id + ')"><i class="ti ti-x"></i></button>'
                            ]).draw(false).node();

                            codeInput.val('').focus();
                        } else {
                            if (response.message.indexOf('déjà scanné') !== -1) {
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
                        btnScan.prop('disabled', false).text('Ajouter');
                    }
                });
            });

            $('#btn-retirer-selection').on('click', function() {
                var selectedIds = [];
                var selectedRows = [];

                $('.colis-checkbox:checked').each(function() {
                    selectedIds.push($(this).val());
                    selectedRows.push($(this).parents('tr'));
                });

                if (selectedIds.length === 0) {
                    return;
                }

                executerRetrait(selectedIds, selectedRows);
            });
        });

        function retirerColis(btn, colis_id) {
            executerRetrait([colis_id], [$(btn).parents('tr')]);
        }

        function executerRetrait(idsArray, rowsArray) {
            var ref = $('input[name="reference"]').val();

            $.ajax({
                url: 'operations/Delete/Remove_Colis.php',
                type: 'POST',
                data: {
                    reference: ref,
                    colis_ids: idsArray
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        soundSuccess.currentTime = 0;
                        soundSuccess.play();

                        for (var i = 0; i < rowsArray.length; i++) {
                            dt_ajax.row(rowsArray[i]).remove();
                        }
                        dt_ajax.draw();

                        var currentTotal = parseInt($('#total_scanne').text());
                        $('#total_scanne').text(Math.max(0, currentTotal - response.removed));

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
