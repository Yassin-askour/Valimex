<?php
include "Config/config.php";
require 'operations/verify.php';

$bon_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($bon_id <= 0) {
    message('Bon de retour invalide.', Livreur_URL_ . 'Liste_Bon_Retour_Pour_Livreur', 'error');
}

// ─── FETCH BON ───
$stmt = $pdo->prepare("SELECT * FROM bons_retour_livreur WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $bon_id]);
$Bon = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$Bon) {
    message('Bon de retour introuvable.', Livreur_URL_ . 'Liste_Bon_Retour_Pour_Livreur', 'error');
}

// ─── FETCH COLIS FROM JSON ───
$colisIds = json_decode($Bon['colis_ids'] ?? '[]', true);
$colisIds = array_values(array_filter(array_map('intval', $colisIds ?? []), fn($id) => $id > 0));

$Colis = [];
if (!empty($colisIds)) {
    $placeholders = implode(',', array_fill(0, count($colisIds), '?'));
    $stmt = $pdo->prepare("SELECT id, tracking_code, vendeur_name, client_name, client_phone, 
               client_ville, client_quartier, client_adresse, title, 
               prix, frais_livreur, statut, statut_paiement, 
               date_livraison, last_operation_date 
        FROM active_expeditions
        WHERE id IN ({$placeholders}) 
        ORDER BY last_operation_date DESC, id DESC
    ");
    $stmt->execute($colisIds);
    $Colis = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$canEdit = ($Bon['statu'] === 'Brouillon');
$badgeClass = [
    'Brouillon' => 'bg-label-secondary',
    'Validé'    => 'bg-label-success',
][$Bon['statu']] ?? 'bg-label-secondary';

$statutColors = [
    'Livré'      => 'success',
    'Retourné'   => 'danger',
    'En Attente' => 'warning',
    'Entrepoté'  => 'info',
    'En Cours'   => 'primary',
    'Annulé'     => 'dark',
    'Refusé'     => 'danger',
];

function shortDate($value): string
{
    if (empty($value) || strpos((string) $value, '0000-00-00') === 0) {
        return '-';
    }
    $timestamp = strtotime($value);
    return $timestamp ? date('d/m/Y H:i', $timestamp) : '-';
}
?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Détail du bon de retour — VALIMEX</title>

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
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />

    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js?v=2"></script>

    <style>
        .summary-card {
            min-height: 118px;
            transition: transform 0.2s;
        }

        .summary-card:hover {
            transform: translateY(-3px);
        }

        .code-chip {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
            font-size: .82rem;
        }

        .colis-row {
            transition: background-color 0.15s, opacity 0.4s;
        }

        .colis-row:hover {
            background-color: #f8f9fa !important;
        }

        .colis-row.removed {
            opacity: 0;
            pointer-events: none;
            height: 0;
            overflow: hidden;
        }

        .address-box {
            max-width: 220px;
            line-height: 1.4;
        }

        .client-box {
            min-width: 140px;
        }

        .product-box {
            min-width: 160px;
        }

        .scan-area {
            border: 2px dashed #696cff;
            border-radius: 0.75rem;
            background: #f8f9ff;
            padding: 1.5rem;
            text-align: center;
        }

        .scan-area.active {
            background: #e8e9ff;
            border-color: #5a61db;
        }

        #reader video {
            border-radius: 0.5rem;
            width: 100% !important;
            height: auto !important;
        }

        #reader {
            width: 100% !important;
            max-width: 500px;
            margin: 0 auto;
        }

        @media print {

            .layout-menu,
            .layout-navbar,
            .btn,
            .modal,
            .no-print,
            footer,
            .dataTables_length,
            .dataTables_filter,
            .dataTables_paginate,
            .dataTables_info,
            .scan-area {
                display: none !important;
            }

            .layout-page,
            .content-wrapper,
            .container-fluid {
                padding: 0 !important;
                margin: 0 !important;
            }

            .card {
                box-shadow: none !important;
                border: 1px solid #ddd !important;
            }

            .table {
                font-size: 0.85rem !important;
            }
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

                        <!-- Header -->
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
                            <div>
                                <h4 class="mb-1">Bon de Retour Livreur</h4>
                                <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                    <span class="badge bg-label-dark code-chip"><?= htmlspecialchars($Bon['reference']) ?></span>
                                    <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($Bon['statu']) ?></span>
                                    <?php if (!$canEdit): ?>
                                        <span class="badge bg-label-warning"><i class="ti ti-lock me-1"></i>Verrouillé</span>
                                    <?php else: ?>
                                        <span class="badge bg-label-success"><i class="ti ti-edit me-1"></i>Modifiable</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="d-flex gap-2 no-print">
                                <a href="<?= parcelText(Livreur_URL_) ?>Liste_Bon_Retour_Pour_Livreur" class="btn btn-label-secondary">
                                    <i class="ti ti-arrow-left me-1"></i> Retour
                                </a>
                                <button type="button" class="btn btn-label-info" onclick="window.print()">
                                    <i class="ti ti-printer me-1"></i> Imprimer
                                </button>
                            </div>
                        </div>

                        <!-- Summary Cards -->
                        <div class="row g-4 mb-4">
                            <div class="col-sm-6 col-xl-3">
                                <div class="card summary-card border-start border-4 border-primary">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <span class="text-muted text-uppercase small fw-semibold">Total Colis</span>
                                                <h3 class="mb-0 mt-1"><?= (int) $Bon['num_colis'] ?></h3>
                                            </div>
                                            <span class="avatar rounded bg-label-primary"><i class="ti ti-package ti-lg"></i></span>
                                        </div>
                                        <small class="text-muted">Dans le bon</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <div class="card summary-card border-start border-4 border-warning">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <span class="text-muted text-uppercase small fw-semibold">Annulés</span>
                                                <h3 class="mb-0 mt-1"><?= (int) $Bon['num_annule'] ?></h3>
                                            </div>
                                            <span class="avatar rounded bg-label-warning"><i class="ti ti-circle-x ti-lg"></i></span>
                                        </div>
                                        <small class="text-muted">Colis annulés</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <div class="card summary-card border-start border-4 border-danger">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <span class="text-muted text-uppercase small fw-semibold">Refusés</span>
                                                <h3 class="mb-0 mt-1"><?= (int) $Bon['num_refuse'] ?></h3>
                                            </div>
                                            <span class="avatar rounded bg-label-danger"><i class="ti ti-thumb-down ti-lg"></i></span>
                                        </div>
                                        <small class="text-muted">Colis refusés</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <div class="card summary-card border-start border-4 border-info">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <span class="text-muted text-uppercase small fw-semibold">Retours</span>
                                                <h3 class="mb-0 mt-1"><?= (int) $Bon['num_retour'] ?></h3>
                                            </div>
                                            <span class="avatar rounded bg-label-info"><i class="ti ti-refresh ti-lg"></i></span>
                                        </div>
                                        <small class="text-muted">Retours entrepôt</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Info -->
                        <div class="row g-4 mb-4">
                            <div class="col-lg-12">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-header d-flex align-items-center">
                                        <i class="ti ti-info-circle me-2 text-primary"></i>
                                        <h5 class="mb-0">Informations du bon</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <small class="text-muted d-block mb-1"><i class="ti ti-user me-1"></i>Livreur</small>
                                                <div class="fw-medium fs-6"><?= htmlspecialchars($Bon['livreur_name'] ?: 'Livreur #' . $Bon['livreur_id']) ?></div>
                                            </div>
                                            <div class="col-md-6">
                                                <small class="text-muted d-block mb-1"><i class="ti ti-building-warehouse me-1"></i>Hub</small>
                                                <div class="fw-medium fs-6"><?= htmlspecialchars($Bon['hub_name'] ?: 'Hub #' . $Bon['hub_id']) ?></div>
                                            </div>
                                            <div class="col-md-6">
                                                <small class="text-muted d-block mb-1"><i class="ti ti-map-pin me-1"></i>Zone</small>
                                                <div class="fw-medium fs-6"><?= htmlspecialchars($Bon['zone_name'] ?: 'Zone #' . $Bon['zone_id']) ?></div>
                                            </div>
                                            <div class="col-md-6">
                                                <small class="text-muted d-block mb-1"><i class="ti ti-calendar me-1"></i>Date création</small>
                                                <div class="fw-medium fs-6"><?= shortDate($Bon['date_creation']) ?></div>
                                            </div>
                                            <div class="col-md-6">
                                                <small class="text-muted d-block mb-1"><i class="ti ti-checks me-1"></i>Date validation</small>
                                                <div class="fw-medium fs-6"><?= shortDate($Bon['date_validation']) ?></div>
                                            </div>
                                            <div class="col-md-6">
                                                <small class="text-muted d-block mb-1"><i class="ti ti-file-text me-1"></i>Commentaire</small>
                                                <div class="fw-medium fs-6"><?= nl2br(htmlspecialchars($Bon['commentaire'] ?: '-')) ?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Zone de Scan -->
                        <?php if ($canEdit): ?>
                            <div class="card shadow-sm mb-4 no-print">
                                <div class="card-header d-flex align-items-center">
                                    <i class="ti ti-scan me-2 text-success"></i>
                                    <h5 class="mb-0">Zone de scan</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row g-4">
                                        <div class="col-lg-5">
                                            <div class="scan-area" id="scanArea">
                                                <div id="reader" style="display:none;"></div>
                                                <div id="scanPlaceholder">
                                                    <i class="ti ti-scan ti-3x text-primary mb-2"></i>
                                                    <h6>Scanner un colis</h6>
                                                    <p class="text-muted small mb-3">Barcode & QR Code</p>
                                                    <button type="button" class="btn btn-primary" id="btnStartScan">
                                                        <i class="ti ti-camera me-1"></i> Ouvrir la caméra
                                                    </button>
                                                </div>
                                                <div id="scanControls" style="display:none;" class="mt-2">
                                                    <button type="button" class="btn btn-sm btn-danger" id="btnStopScan">
                                                        <i class="ti ti-x me-1"></i> Arrêter
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-7">
                                            <div class="h-100 d-flex flex-column justify-content-center">
                                                <label class="form-label fw-semibold">
                                                    <i class="ti ti-keyboard me-1"></i>Saisie manuelle du tracking
                                                </label>
                                                <div class="input-group input-group-lg">
                                                    <span class="input-group-text"><i class="ti ti-barcode"></i></span>
                                                    <input type="text" class="form-control" id="manualTracking" placeholder="Entrez le code tracking..." autocomplete="off">
                                                    <button class="btn btn-success" type="button" id="btnManualScan">
                                                        <i class="ti ti-check me-1"></i> Valider
                                                    </button>
                                                </div>
                                                <div id="scanFeedback" class="mt-3"></div>
                                                <div class="alert alert-info d-flex align-items-start mt-3 mb-0">
                                                    <i class="ti ti-info-circle ti-sm me-2 mt-1"></i>
                                                    <small>
                                                        Scannez ou saisissez le code d'un colis présent dans ce bon pour le retirer automatiquement.
                                                        Le colis restera chez le livreur et sera transféré au bon de vérification.
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Tableau des colis -->
                        <div class="card shadow-sm">
                            <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
                                <div>
                                    <h5 class="mb-1"><i class="ti ti-packages me-2 text-primary"></i>Colis du bon</h5>
                                    <small class="text-muted">
                                        <?php if ($canEdit): ?>
                                            <i class="ti ti-pencil me-1"></i>Sélectionnez les colis à retirer.
                                        <?php else: ?>
                                            <i class="ti ti-lock me-1"></i>Modifications verrouillées.
                                        <?php endif; ?>
                                    </small>
                                </div>
                                <span class="badge bg-label-primary"><?= count($Colis) ?> colis</span>
                            </div>
                            <?php if ($canEdit): ?>
                                <div class="card-body pb-0 no-print" id="bulkActionsBar" style="display:none;">
                                    <div class="d-flex align-items-center gap-2 mb-3 p-2 bg-label-success rounded-3 border border-success">
                                        <i class="ti ti-circle-check text-success ms-2 ti-lg"></i>
                                        <span class="fw-semibold text-success"><span id="bulkCount">0</span> colis sélectionné(s)</span>
                                        <button type="button" class="btn btn-sm btn-success ms-auto" id="btnBulkRemove">
                                            <i class="ti ti-check me-1"></i> Retirer la sélection
                                        </button>
                                        <button type="button" class="btn btn-sm btn-label-secondary" id="btnBulkCancel">
                                            <i class="ti ti-x me-1"></i> Annuler
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <div class="card-datatable table-responsive">
                                <table id="tableColisBon" class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="no-print text-center" style="width:36px;">
                                                <input type="checkbox" class="form-check-input" id="selectAllColis">
                                            </th>
                                            <th>Tracking</th>
                                            <th>Client</th>
                                            <th>Destination</th>
                                            <th>Produit</th>
                                            <th>Statut</th>
                                            <th>Paiement</th>
                                            <th class="no-print text-center">Retirer</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($Colis as $colis):
                                            $statutColor = $statutColors[$colis['statut']] ?? 'secondary';
                                        ?>
                                            <tr class="colis-row" data-colis-id="<?= (int) $colis['id'] ?>" data-tracking="<?= htmlspecialchars($colis['tracking_code']) ?>">
                                                <td class="no-print text-center">
                                                    <input type="checkbox" class="form-check-input select-colis"
                                                        value="<?= htmlspecialchars($colis['tracking_code']) ?>">
                                                </td>
                                                <td>
                                                    <span class="badge bg-label-dark code-chip mb-1"><?= htmlspecialchars($colis['tracking_code']) ?></span>
                                                </td>
                                                <td class="client-box">
                                                    <div class="fw-medium"><?= htmlspecialchars($colis['client_name'] ?: '-') ?></div>
                                                    <small class="text-muted"><i class="ti ti-phone ti-xs me-1"></i><?= htmlspecialchars($colis['client_phone'] ?: '-') ?></small>
                                                </td>
                                                <td>
                                                    <div class="address-box">
                                                        <div class="fw-semibold text-dark">
                                                            <i class="ti ti-map-pin text-danger me-1"></i><?= htmlspecialchars($colis['client_ville'] ?: '-') ?>
                                                        </div>
                                                        <small class="text-muted"><?= htmlspecialchars($colis['client_quartier'] ?: '-') ?></small>
                                                        <?php if (!empty($colis['client_adresse'])): ?>
                                                            <div class="text-muted small text-wrap mt-1" style="font-size: 0.78rem;">
                                                                <?= htmlspecialchars($colis['client_adresse']) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td class="product-box">
                                                    <div class="fw-medium text-truncate" style="max-width: 180px;" title="<?= htmlspecialchars($colis['title'] ?: '-') ?>">
                                                        <?= htmlspecialchars($colis['title'] ?: '-') ?>
                                                    </div>
                                                    <small class="text-muted"><i class="ti ti-building-store ti-xs me-1"></i><?= htmlspecialchars($colis['vendeur_name'] ?: '-') ?></small>
                                                </td>
                                                <td>
                                                    <?= parcelStatusBadge($colis['statut']) ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-label-<?= $colis['statut_paiement'] === 'Payé' ? 'success' : ($colis['statut_paiement'] === 'Non Payé' ? 'danger' : 'warning') ?>">
                                                        <?= htmlspecialchars($colis['statut_paiement']) ?>
                                                    </span>
                                                </td>
                                                <td class="no-print text-center">
                                                    <?php if ($canEdit): ?>
                                                        <button type="button" class="btn btn-sm btn-icon btn-label-danger btn-remove-colis"
                                                            data-colis-id="<?= (int) $colis['id'] ?>"
                                                            data-tracking="<?= htmlspecialchars($colis['tracking_code']) ?>"
                                                            title="Retirer du bon">
                                                            <i class="ti ti-x"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="badge bg-label-secondary"><i class="ti ti-lock me-1"></i></span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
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

    <!-- Modal Confirmation Retrait -->
    <div class="modal fade" id="modalConfirmRemove" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header bg-label-danger">
                    <h5 class="modal-title text-white"><i class="ti ti-alert-triangle me-2"></i>Confirmer</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <p>Retirer le colis <strong id="confirmTracking" class="code-chip"></strong> du bon ?</p>
                    <small class="text-muted">Le colis restera chez le livreur et sera envoyé au bon de vérification.</small>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Annuler</button>
                    <form method="POST" action="operations/Modifier/Retirer_Colis_Bon_Retour_Livreur" class="d-inline" id="formRemoveColis">
                        <input type="hidden" name="bon_id" value="<?= (int) $Bon['id'] ?>">
                        <input type="hidden" name="colis_id" id="confirmColisId">
                        <button type="submit" class="btn btn-danger">Retirer</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="modalConfirmBulkRemove" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header bg-label-success">
                    <h5 class="modal-title text-white"><i class="ti ti-check-circle me-2"></i>Confirmer le retrait</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <p>Retirer <strong id="bulkConfirmCount" class="code-chip text-success fs-5"></strong> colis du bon ?</p>
                    <small class="text-muted">Les colis seront transférés au bon de vérification.</small>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">
                        <i class="ti ti-x me-1"></i> Annuler
                    </button>
                    <button type="button" class="btn btn-success" id="btnConfirmBulkRemove">
                        <i class="ti ti-check me-1"></i> Confirmer
                    </button>
                </div>
            </div>
        </div>
    </div>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

    <script>
        $(function() {
            /* ============================================================
               1. DATATABLE
               ============================================================ */
            const table = $('#tableColisBon').DataTable({
                order: [
                    [0, 'asc']
                ],
                pageLength: 25,
                language: {
                    search: 'Rechercher:',
                    lengthMenu: 'Afficher _MENU_ colis',
                    info: 'Affichage de _START_ à _END_ sur _TOTAL_ colis',
                    paginate: {
                        next: '<i class="ti ti-chevron-right ti-sm"></i>',
                        previous: '<i class="ti ti-chevron-left ti-sm"></i>'
                    },
                    emptyTable: 'Aucun colis dans ce bon'
                },
                columnDefs: [{
                    orderable: false,
                    targets: [0, 7]
                }]
            });

            /* ============================================================
               2. RETRAIT MANUEL (bouton X)
               ============================================================ */
            $(document).on('click', '.btn-remove-colis', function() {
                const colisId = $(this).data('colis-id');
                const tracking = $(this).data('tracking');
                $('#confirmColisId').val(colisId);
                $('#confirmTracking').text(tracking);
                $('#modalConfirmRemove').modal('show');
            });

            /* ============================================================
               3. SONS (success.mp3 / warning.mp3 / error.mp3)
               ============================================================ */
            const soundSuccess = new Audio('success.mp3');
            const soundWarning = new Audio('warning.mp3');
            const soundError = new Audio('error.mp3');

            function playSuccess() {
                soundSuccess.currentTime = 0;
                soundSuccess.play().catch(() => {});
            }

            function playWarning() {
                soundWarning.currentTime = 0;
                soundWarning.play().catch(() => {});
            }

            function playError() {
                soundError.currentTime = 0;
                soundError.play().catch(() => {});
            }

            /* ============================================================
               4. FLASH ÉCRAN
               ============================================================ */
            function flashScreen(color) {
                const $flash = $('<div style="position:fixed;top:0;left:0;width:100%;height:100%;background:' + color + ';opacity:0.25;z-index:99999;pointer-events:none;transition:opacity 0.3s;"></div>');
                $('body').append($flash);
                setTimeout(() => $flash.css('opacity', '0'), 50);
                setTimeout(() => $flash.remove(), 400);
            }

            /* ============================================================
               5. FEEDBACK (message sous la zone de scan)
               ============================================================ */
            function showFeedback(html, type) {
                const cls = type === 'success' ? 'alert-success' : (type === 'warning' ? 'alert-warning' : 'alert-danger');
                $('#scanFeedback').html(`<div class="alert ${cls} d-flex align-items-center mb-0">${html}</div>`).show();
                setTimeout(() => $('#scanFeedback').fadeOut(600, function() {
                    $(this).html('').show();
                }), 5000);
            }

            /* ============================================================
               6. TRAITEMENT DU SCAN (caméra + manuel)
               ============================================================ */
            const bonId = <?= (int) $Bon['id'] ?>;

            function processScan(trackingCode) {
                if (!trackingCode) return;

                fetch('operations/Modifier/Scan_Colis_Bon_Retour_Livreur.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: `bon_id=${bonId}&tracking_code=${encodeURIComponent(trackingCode)}`
                    })
                    .then(r => r.text())
                    .then(text => {
                        console.log("=== RÉPONSE SERVEUR ===");
                        console.log(text);

                        let data;
                        try {
                            data = JSON.parse(text);
                        } catch (e) {
                            playError();
                            flashScreen('#ea5455');
                            showFeedback(`<i class="ti ti-bug me-1"></i>Erreur serveur (non-JSON)<br><small class="ms-4">${text.substring(0,200)}</small>`, 'error');
                            return;
                        }

                        if (data.type === 'success') {
                            playSuccess();
                            flashScreen('#28c76f');
                            showFeedback(`<i class="ti ti-check me-1"></i>${data.message}`, 'success');

                            const $allRows = $(table.rows().nodes());
                            const row = $allRows.filter(`[data-tracking="${trackingCode}"]`);
                            if (row.length) {
                                row.addClass('removed');
                                setTimeout(() => {
                                    table.row(row).remove().draw(false);
                                    updateCounters();
                                }, 400);
                            } else {
                                updateCounters();
                            }
                            if (data.bon_valide === true) {
                                setTimeout(() => {
                                    window.location.reload();
                                }, 1500);
                            }
                        } else if (data.type === 'warning') {
                            playWarning();
                            flashScreen('#ff9f43');
                            showFeedback(`<i class="ti ti-alert-triangle me-1"></i>${data.message}`, 'warning');
                        } else {
                            playError();
                            flashScreen('#ea5455');
                            showFeedback(`<i class="ti ti-x me-1"></i>${data.message}`, 'error');
                        }
                    })
                    .catch(() => {
                        playError();
                        flashScreen('#ea5455');
                        showFeedback(`<i class="ti ti-wifi-off me-1"></i>Erreur réseau — vérifiez la console (F12)`, 'error');
                    });
            }

            /* ============================================================
               7. MISE À JOUR COMPTEURS
               ============================================================ */
            function updateCounters() {
                const count = table.rows().count();
                $('.card-header .badge.bg-label-primary').text(count + ' colis');
                $('.summary-card.border-primary h3').text(count);
            }

            /* ============================================================
   BULK ACTIONS (Sélection multiple)
   ============================================================ */
            let pendingBulkTrackings = [];

            // Select All
            $('#selectAllColis').on('change', function() {
                const isChecked = $(this).is(':checked');
                $('.select-colis').prop('checked', isChecked);
                updateBulkBar();
            });

            // Select single
            $(document).on('change', '.select-colis', function() {
                const all = $('.select-colis').length;
                const checked = $('.select-colis:checked').length;
                $('#selectAllColis').prop('checked', all > 0 && all === checked);
                updateBulkBar();
            });

            function updateBulkBar() {
                const count = $('.select-colis:checked').length;
                $('#bulkCount').text(count);
                if (count > 0) {
                    $('#bulkActionsBar').show();
                } else {
                    $('#bulkActionsBar').hide();
                }
            }

            $('#btnBulkCancel').on('click', function() {
                $('.select-colis, #selectAllColis').prop('checked', false);
                updateBulkBar();
            });

            $('#btnBulkRemove').on('click', function() {
                const trackings = $('.select-colis:checked').map(function() {
                    return $(this).val();
                }).get();

                if (trackings.length === 0) return;

                pendingBulkTrackings = trackings;
                $('#bulkConfirmCount').text(trackings.length);
                $('#modalConfirmBulkRemove').modal('show');
            });

            $('#btnConfirmBulkRemove').on('click', function() {
                $('#modalConfirmBulkRemove').modal('hide');
                if (pendingBulkTrackings.length === 0) return;

                const trackings = pendingBulkTrackings;
                pendingBulkTrackings = [];

                fetch('operations/Modifier/Scan_Colis_Bon_Retour_Livreur_Bulk.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: `bon_id=${bonId}&` + trackings.map(t => `tracking_codes[]=${encodeURIComponent(t)}`).join('&')
                    })
                    .then(r => r.text())
                    .then(text => {
                        console.log("=== BULK SERVEUR ===");
                        console.log(text);
                        let data;
                        try {
                            data = JSON.parse(text);
                        } catch (e) {
                            playError();
                            flashScreen('#ea5455');
                            showFeedback(`<i class="ti ti-bug me-1"></i>Erreur serveur`, 'error');
                            return;
                        }

                        if (data.type === 'success') {
                            playSuccess();
                            flashScreen('#28c76f');
                            showFeedback(`<i class="ti ti-check me-1"></i>${data.message}`, 'success');

                            trackings.forEach(code => {
                                const $allRows = $(table.rows().nodes());
                                const row = $allRows.filter(`[data-tracking="${code}"]`);
                                if (row.length) {
                                    row.addClass('removed');
                                    setTimeout(() => {
                                        table.row(row).remove().draw(false);
                                    }, 400);
                                }
                            });
                            setTimeout(updateCounters, 500);

                            if (data.bon_valide) {
                                setTimeout(() => window.location.reload(), 1500);
                            }
                        } else if (data.type === 'warning') {
                            playWarning();
                            flashScreen('#ff9f43');
                            showFeedback(`<i class="ti ti-alert-triangle me-1"></i>${data.message}`, 'warning');
                        } else {
                            playError();
                            flashScreen('#ea5455');
                            showFeedback(`<i class="ti ti-x me-1"></i>${data.message}`, 'error');
                        }

                        $('.select-colis, #selectAllColis').prop('checked', false);
                        updateBulkBar();
                    })
                    .catch(() => {
                        playError();
                        flashScreen('#ea5455');
                        showFeedback(`<i class="ti ti-wifi-off me-1"></i>Erreur réseau`, 'error');
                    });
            });
            /* ============================================================
               8. CAMÉRA (Html5Qrcode)
               ============================================================ */
            let html5QrCode = null;
            let isScanning = false;

            $('#btnStartScan').on('click', async function() {
                if (isScanning) return;
                try {
                    html5QrCode = new Html5Qrcode("reader");
                    $('#scanPlaceholder').hide();
                    $('#reader').show();
                    $('#scanControls').show();
                    $('#scanArea').addClass('active');

                    await html5QrCode.start({
                            facingMode: "environment"
                        }, {
                            fps: 10,
                            qrbox: {
                                width: 250,
                                height: 250
                            }
                        },
                        (decodedText) => {
                            processScan(decodedText);
                        },
                        () => {}
                    );
                    isScanning = true;
                } catch (err) {
                    showFeedback(`<i class="ti ti-camera-off me-1"></i>Caméra inaccessible. Utilisez la saisie manuelle.`, 'error');
                    $('#scanPlaceholder').show();
                    $('#reader').hide();
                    $('#scanControls').hide();
                    $('#scanArea').removeClass('active');
                }
            });

            $('#btnStopScan').on('click', async function() {
                if (html5QrCode && isScanning) {
                    await html5QrCode.stop();
                    html5QrCode = null;
                }
                isScanning = false;
                $('#scanPlaceholder').show();
                $('#reader').hide();
                $('#scanControls').hide();
                $('#scanArea').removeClass('active');
            });

            /* ============================================================
               9. SAISIE MANUELLE
               ============================================================ */
            $('#btnManualScan').on('click', function() {
                const val = $('#manualTracking').val().trim();
                if (val) {
                    processScan(val);
                    $('#manualTracking').val('').focus();
                }
            });

            $('#manualTracking').on('keypress', function(e) {
                if (e.which === 13) {
                    $('#btnManualScan').click();
                }
            });
        });
    </script>
</body>

</html>
