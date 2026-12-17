<?php
include "Config/config.php";
require 'operations/verify.php';

// Njibo référence dyal lbon mn URL (?id=BR-XXXX)
$reference = isset($_GET['id']) ? trim($_GET['id']) : '';

if ($reference === '') {
    header("Location: Liste_Bons_Retour_Livreur");
    exit();
}

// Njibo lbon
$stmtBon = $pdo->prepare("SELECT * FROM bons_retour_livreur WHERE reference = :ref LIMIT 1");
$stmtBon->execute([':ref' => $reference]);
$bon = $stmtBon->fetch(PDO::FETCH_ASSOC);

if (!$bon) {
    message("Bon de retour introuvable.", "Liste_Bons_Retour_Livreur", "error");
    exit();
}

$bon_id = (int)$bon['id'];

// Njibo les colis li mazal f lbon (Annulé / Refusé = mazal ma retournawch)
$stmtColis = $pdo->prepare("
    SELECT id, tracking_code, client_name, client_phone, client_ville, livreur_name,
           prix, statut, status_code, creation_date
    FROM active_expeditions
    WHERE bon_retour_livreur_id = :bon_id
      AND status_code IN ('cancelled', 'refused')
    ORDER BY creation_date DESC
");
$stmtColis->execute([':bon_id' => $bon_id]);
$colis_list = $stmtColis->fetchAll(PDO::FETCH_ASSOC);

// Njibo les colis li deja retournaw (bach yb9aw f historique)
$stmtDone = $pdo->prepare("
    SELECT id, tracking_code, client_name, client_phone, client_ville, livreur_name,
           prix, statut, status_code, creation_date
    FROM active_expeditions
    WHERE bon_retour_livreur_id = :bon_id
      AND status_code NOT IN ('cancelled', 'refused')
    ORDER BY last_operation_date DESC
");
$stmtDone->execute([':bon_id' => $bon_id]);
$colis_done = $stmtDone->fetchAll(PDO::FETCH_ASSOC);

$total_restant = count($colis_list);
$total_retournes = count($colis_done);
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VALIMEX | Bon Retour Livreur <?= htmlspecialchars($reference) ?></title>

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
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <script src="https://unpkg.com/html5-qrcode"></script>

    <style>
        .stat-card { border-left: 4px solid var(--admin-accent); background-color: var(--admin-panel); }
        .scan-input { font-size: 1.2rem; font-weight: 600; letter-spacing: 1px; }
        .bon-cloture { border: 2px solid #28c76f; background: var(--admin-green-bg); }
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

                        <div class="admin-page-heading mb-4">
                            <div>
                                <h4 class="mb-0">Bon Retour Livreur — <?= htmlspecialchars($reference) ?></h4>
                                <p class="text-muted mb-0">
                                    Livreur : <strong><?= htmlspecialchars($bon['livreur_name'] ?? '-') ?></strong>
                                    &nbsp;|&nbsp; Hub : <?= htmlspecialchars($bon['hub_name'] ?? '-') ?>
                                    &nbsp;|&nbsp; Zone : <?= htmlspecialchars($bon['zone_name'] ?? '-') ?>
                                    &nbsp;|&nbsp;
                                    <span class="badge bg-label-<?= $bon['statu'] === 'Validé' ? 'success' : 'warning' ?>" id="badge_statu">
                                        <?= htmlspecialchars($bon['statu']) ?>
                                    </span>
                                </p>
                            </div>
                            <div class="admin-heading-actions">
                                <a href="Liste_Bons_Retour_Livreur" class="btn btn-label-secondary">
                                    <i class="ti ti-arrow-left me-1"></i> Retour
                                </a>
                                <?php if ($bon['statu'] !== 'Validé'): ?>
                                <button type="button" class="btn btn-success" id="btn-cloturer">
                                    <i class="ti ti-lock me-1"></i> Clôturer le bon
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($bon['statu'] === 'Validé'): ?>
                        <div class="alert alert-success bon-cloture d-flex align-items-center" role="alert">
                            <i class="ti ti-circle-check me-2 ti-md"></i>
                            <div>
                                Ce bon a été clôturé le <?= $bon['date_validation'] ? date('d/m/Y H:i', strtotime($bon['date_validation'])) : '-' ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Stat Cards -->
                        <div class="row mb-4 g-3">
                            <div class="col-sm-6 col-xl-3">
                                <div class="card stat-card shadow-sm h-100">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="content-left">
                                                <span class="text-muted mb-1 d-block">Colis Restants</span>
                                                <h4 class="mb-0 fw-bold text-primary" id="total_restant"><?= $total_restant ?></h4>
                                            </div>
                                            <span class="badge bg-label-primary rounded p-2"><i class="ti ti-package ti-sm"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <div class="card stat-card shadow-sm h-100" style="border-left-color: #ff9f43;">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="content-left">
                                                <span class="text-muted mb-1 d-block">Annulés</span>
                                                <h4 class="mb-0 fw-bold text-warning"><?= (int)$bon['num_annule'] ?></h4>
                                            </div>
                                            <span class="badge bg-label-warning rounded p-2"><i class="ti ti-ban ti-sm"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <div class="card stat-card shadow-sm h-100" style="border-left-color: #ea5455;">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="content-left">
                                                <span class="text-muted mb-1 d-block">Refusés</span>
                                                <h4 class="mb-0 fw-bold text-danger"><?= (int)$bon['num_refuse'] ?></h4>
                                            </div>
                                            <span class="badge bg-label-danger rounded p-2"><i class="ti ti-x ti-sm"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <div class="card stat-card shadow-sm h-100" style="border-left-color: #28c76f;">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="content-left">
                                                <span class="text-muted mb-1 d-block">Retournés</span>
                                                <h4 class="mb-0 fw-bold text-success" id="total_retournes"><?= $total_retournes ?></h4>
                                            </div>
                                            <span class="badge bg-label-success rounded p-2"><i class="ti ti-check ti-sm"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if ($bon['statu'] !== 'Validé'): ?>
                        <!-- Scan Input -->
                        <div class="card mb-4 shadow-sm border-0">
                            <div class="card-body p-4 text-center">
                                <form id="form-scan" action="operations/Edit/Retour_Colis_Scan.php" method="POST">
                                    <input type="hidden" name="bon_id" value="<?= $bon_id ?>">
                                    <input type="hidden" name="bon_reference" value="<?= htmlspecialchars($reference) ?>">
                                    <div class="input-group input-group-merge input-group-lg mx-auto" style="max-width: 600px;">
                                        <span class="input-group-text" id="openCamera" style="cursor:pointer;">
                                            <i class="ti ti-barcode"></i>
                                        </span>
                                        <input type="text" id="code_suivi" name="code_suivi" class="form-control scan-input text-center" placeholder="Scannez le code suivi..." autofocus autocomplete="off" required>
                                        <button class="btn btn-primary" type="submit" id="btn-scan">Retourner</button>
                                    </div>
                                    <small class="text-muted mt-2 d-block">Le colis sera marqué comme retourné. Quand le bon est vide, il se clôture automatiquement.</small>
                                </form>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Table -->
                        <div class="card shadow-sm border-0">
                            <div class="card-header border-bottom d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Colis restants dans le bon (<?= $total_restant ?>)</h5>
                                <?php if ($bon['statu'] !== 'Validé'): ?>
                                <button type="button" class="btn btn-sm btn-label-primary" id="btn-retourner-selection">
                                    <i class="ti ti-check me-1"></i> Marquer la sélection comme retournée
                                </button>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive text-nowrap mt-3">
                                    <table id="ListArticles" class="table table-striped" style="width:100%">
                                        <thead>
                                            <tr>
                                                <?php if ($bon['statu'] !== 'Validé'): ?>
                                                <th><input class="form-check-input" type="checkbox" id="checkAll"></th>
                                                <?php endif; ?>
                                                <th>CODE SUIVI</th>
                                                <th>DESTINATAIRE</th>
                                                <th>TÉLÉPHONE</th>
                                                <th>VILLE</th>
                                                <th>LIVREUR</th>
                                                <th>PRIX</th>
                                                <th>STATUT</th>
                                                <th>ACTIONS</th>
                                            </tr>
                                        </thead>
                                        <tbody class="table-border-bottom-0">
                                            <?php foreach ($colis_list as $c): ?>
                                                <tr data-id="<?= $c['id'] ?>">
                                                    <?php if ($bon['statu'] !== 'Validé'): ?>
                                                    <td><input class="form-check-input colis-checkbox" type="checkbox" value="<?= $c['id'] ?>"></td>
                                                    <?php endif; ?>
                                                    <td><span class="fw-bold text-primary"><?= htmlspecialchars($c['tracking_code']) ?></span></td>
                                                    <td><?= htmlspecialchars($c['client_name'] ?? '-') ?></td>
                                                    <td><?= htmlspecialchars($c['client_phone'] ?? '-') ?></td>
                                                    <td><?= htmlspecialchars($c['client_ville'] ?? '-') ?></td>
                                                    <td><span class="badge bg-label-info"><?= htmlspecialchars($c['livreur_name'] ?? 'N/A') ?></span></td>
                                                    <td><?= number_format((float)$c['prix'], 2) ?> DH</td>
                                                    <td><?= parcelStatusBadge($c['status_code'], $c['statut']) ?></td>
                                                    <td>
                                                        <?php if ($bon['statu'] !== 'Validé'): ?>
                                                        <button type="button" class="btn btn-icon btn-text-success rounded-pill btn-sm" onclick="retournerColis(this, <?= $c['id'] ?>)"><i class="ti ti-check"></i></button>
                                                        <?php else: ?>
                                                        <span class="text-muted">—</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <?php if ($total_retournes > 0): ?>
                        <!-- Historique -->
                        <div class="card shadow-sm border-0 mt-4">
                            <div class="card-header border-bottom">
                                <h5 class="card-title mb-0">Colis déjà retournés (<?= $total_retournes ?>)</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive text-nowrap mt-3">
                                    <table id="ListDone" class="table table-striped" style="width:100%">
                                        <thead>
                                            <tr>
                                                <th>CODE SUIVI</th>
                                                <th>DESTINATAIRE</th>
                                                <th>TÉLÉPHONE</th>
                                                <th>VILLE</th>
                                                <th>PRIX</th>
                                                <th>STATUT</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($colis_done as $c): ?>
                                                <tr>
                                                    <td><span class="fw-bold text-primary"><?= htmlspecialchars($c['tracking_code']) ?></span></td>
                                                    <td><?= htmlspecialchars($c['client_name'] ?? '-') ?></td>
                                                    <td><?= htmlspecialchars($c['client_phone'] ?? '-') ?></td>
                                                    <td><?= htmlspecialchars($c['client_ville'] ?? '-') ?></td>
                                                    <td><?= number_format((float)$c['prix'], 2) ?> DH</td>
                                                    <td><span class="badge bg-label-success">Retourné</span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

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
        const BON_ID = <?= $bon_id ?>;
        const BON_REFERENCE = <?= json_encode($reference) ?>;
        const BON_STATU = <?= json_encode($bon['statu']) ?>;

        let html5QrCode;
        let lastCode = "";
        var dt_ajax;
        var soundSuccess = new Audio('success.mp3');
        var soundWarning = new Audio('warning.mp3');
        var soundError = new Audio('error.mp3');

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

        function cloturerBon() {
            $('#badge_statu').removeClass('bg-label-warning').addClass('bg-label-success').text('Validé');
            $('#btn-scan').prop('disabled', true);
            $('#btn-cloturer, #btn-retourner-selection, #checkAll').hide();
            location.reload();
        }

        $(document).ready(function() {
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

            if ($('#ListDone').length) {
                $("#ListDone").DataTable({
                    processing: true,
                    order: [],
                    language: {
                        paginate: {
                            next: '<i class="ti ti-chevron-right ti-sm"></i>',
                            previous: '<i class="ti ti-chevron-left ti-sm"></i>',
                        },
                    },
                });
            }

            $('body').on('click', function(e) {
                if (!$(e.target).closest('button, a, input[type="checkbox"], select, .modal').length) {
                    $('#code_suivi').focus();
                }
            });

            $('#checkAll').on('change', function() {
                $('.colis-checkbox').prop('checked', $(this).prop('checked'));
            });

            // Scan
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

                            $('#total_restant').text(parseInt($('#total_restant').text()) - 1);
                            $('#total_retournes').text(parseInt($('#total_retournes').text()) + 1);

                            dt_ajax.row($('tr[data-id="' + response.colis_id + '"]')).remove().draw();

                            codeInput.val('').focus();

                            if (response.bon_cloture) {
                                setTimeout(function() {
                                    alert("✅ Tous les colis sont retournés — le bon est clôturé !");
                                    cloturerBon();
                                }, 300);
                            }
                        } else {
                            if (response.message && (response.message.indexOf('déjà') !== -1 || response.message.indexOf('pas dans') !== -1)) {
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
                        btnScan.prop('disabled', false).text('Retourner');
                    }
                });
            });

            // Bulk retourner
            $('#btn-retourner-selection').on('click', function() {
                var selectedIds = [];
                var selectedRows = [];

                $('.colis-checkbox:checked').each(function() {
                    selectedIds.push($(this).val());
                    selectedRows.push($(this).parents('tr'));
                });

                if (selectedIds.length === 0) return;
                executerRetour(selectedIds, selectedRows);
            });

            // Clôturer manuellement
            $('#btn-cloturer').on('click', function() {
                if (!confirm("Êtes-vous sûr de vouloir clôturer ce bon ?")) return;

                $.ajax({
                    url: 'operations/Edit/Retour_Bon_Cloturer.php',
                    type: 'POST',
                    data: { bon_id: BON_ID, bon_reference: BON_REFERENCE },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert(response.message || "Erreur lors de la clôture.");
                        }
                    },
                    error: function() {
                        alert("Erreur serveur.");
                    }
                });
            });
        });

        function retournerColis(btn, colis_id) {
            executerRetour([colis_id], [$(btn).parents('tr')]);
        }

        function executerRetour(idsArray, rowsArray) {
            $.ajax({
                url: 'operations/Edit/Retour_Colis_Multiple.php',
                type: 'POST',
                data: { colis_ids: idsArray, bon_id: BON_ID, bon_reference: BON_REFERENCE },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        soundSuccess.currentTime = 0;
                        soundSuccess.play();

                        for (var i = 0; i < rowsArray.length; i++) {
                            dt_ajax.row(rowsArray[i]).remove();
                        }
                        dt_ajax.draw();

                        $('#total_restant').text(Math.max(0, parseInt($('#total_restant').text()) - response.retournes));
                        $('#total_retournes').text(parseInt($('#total_retournes').text()) + response.retournes);

                        $('#checkAll').prop('checked', false);
                        $('#code_suivi').focus();

                        if (response.bon_cloture) {
                            setTimeout(function() {
                                alert("✅ Tous les colis sont retournés — le bon est clôturé !");
                                cloturerBon();
                            }, 300);
                        }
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
