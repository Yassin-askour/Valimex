<?php
include "Config/config.php";
require 'operations/verify.php';

$bon_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($bon_id <= 0) {
    message("Bon de paiement invalide.", "Liste_Bon_Paiement_Pour_Livreur", "error");
}

$stmt = $pdo->prepare("SELECT * FROM bons_paiement_livreur WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $bon_id]);
$Bon = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$Bon) {
    message("Bon de paiement introuvable.", "Liste_Bon_Paiement_Pour_Livreur", "error");
}

// Zedna client_adresse hna
$stmt = $pdo->prepare("SELECT id, tracking_code, vendeur_name, client_name, client_phone, client_ville, client_quartier, client_adresse, title, prix, frais_livreur, statut, status_code, statut_paiement, date_livraison, last_operation_date FROM expeditions WHERE bon_paiement_livreur_id = :bon_id ORDER BY date_livraison DESC, id DESC");
$stmt->execute([':bon_id' => $bon_id]);
$Colis = $stmt->fetchAll(PDO::FETCH_ASSOC);

$live_montant_total = 0;
$live_frais_total = 0;
foreach ($Colis as $colis) {
    $live_montant_total += (float) $colis['prix'];
    $live_frais_total += (float) $colis['frais_livreur'];
}
$live_net = max(0, $live_montant_total - $live_frais_total);
$has_total_gap = abs($live_montant_total - (float) $Bon['montant_total']) > 0.01
    || abs($live_frais_total - (float) $Bon['frais_livraison']) > 0.01
    || abs($live_net - (float) $Bon['net_a_payer']) > 0.01;

$canEdit = ($Bon['statut'] === 'Brouillon');
$badgeClass = [
    'Brouillon' => 'bg-label-secondary',
    'Valide' => 'bg-label-primary',
    'Partiellement Paye' => 'bg-label-warning',
    'Paye' => 'bg-label-success',
][$Bon['statut']] ?? 'bg-label-secondary';

function money($value): string
{
    return number_format((float) $value, 2, '.', ' ') . ' DH';
}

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
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VALIMEX | Details Bon Livreur</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />

    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />

    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>

    <style>
        .summary-card { min-height: 118px; transition: transform 0.2s; }
        .summary-card:hover { transform: translateY(-3px); }
        .money-positive { color: #178a4d; font-weight: 700; }
        .money-danger { color: #d92d20; font-weight: 700; }
        .money-info { color: #0066cc; font-weight: 700; }
        .code-chip {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
            font-size: .82rem;
        }
        .colis-row { transition: background-color 0.15s; }
        .colis-row:hover { background-color: #f8f9fa !important; }
        .address-box {
            max-width: 220px;
            line-height: 1.4;
        }
        .client-box { min-width: 140px; }
        .product-box { min-width: 160px; }
        .net-badge {
            background: #e6f7ed;
            color: #178a4d;
            padding: 4px 10px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        @media print {
            .layout-menu, .layout-navbar, .btn, .modal, .no-print, footer, .dataTables_length, .dataTables_filter, .dataTables_paginate, .dataTables_info { display: none !important; }
            .layout-page, .content-wrapper, .container-fluid { padding: 0 !important; margin: 0 !important; }
            .card { box-shadow: none !important; border: 1px solid #ddd !important; }
            .table { font-size: 0.85rem !important; }
        }
        .edit-btn-pulse { animation: pulse 2s infinite; }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(105, 108, 255, 0.4); }
            70% { box-shadow: 0 0 0 6px rgba(105, 108, 255, 0); }
            100% { box-shadow: 0 0 0 0 rgba(105, 108, 255, 0); }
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
                                <h4 class="mb-1">Bon de Paiement Livreur</h4>
                                <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                    <span class="badge bg-label-dark code-chip"><?= htmlspecialchars($Bon['reference']) ?></span>
                                    <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($Bon['statut']) ?></span>
                                    <?php if (!$canEdit): ?>
                                        <span class="badge bg-label-warning"><i class="ti ti-lock me-1"></i>Verrouillé</span>
                                    <?php else: ?>
                                        <span class="badge bg-label-success"><i class="ti ti-edit me-1"></i>Modifiable</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="d-flex gap-2 no-print">
                                <a href="Liste_Bon_Paiement_Pour_Livreur" class="btn btn-label-secondary">
                                    <i class="ti ti-arrow-left me-1"></i> Retour
                                </a>
                                <button type="button" class="btn btn-label-info" onclick="window.print()">
                                    <i class="ti ti-printer me-1"></i> Imprimer
                                </button>
                            </div>
                        </div>

                        <!-- Alert totaux -->
                        <?php if ($has_total_gap): ?>
                            <div class="alert alert-warning d-flex align-items-center" role="alert">
                                <span class="alert-icon text-warning me-2"><i class="ti ti-alert-triangle ti-md"></i></span>
                                <div>
                                    <strong>Attention :</strong> Les totaux sauvegardés diffèrent du calcul actuel des colis. 
                                    Modifier un prix/frais ou retirer un colis recalculera automatiquement le bon.
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Summary Cards -->
                        <div class="row g-4 mb-4">
                            <div class="col-sm-6 col-xl-3">
                                <div class="card summary-card border-start border-4 border-primary">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <span class="text-muted text-uppercase small fw-semibold">Colis</span>
                                                <h3 class="mb-0 mt-1"><?= count($Colis) ?></h3>
                                            </div>
                                            <span class="avatar rounded bg-label-primary"><i class="ti ti-package ti-lg"></i></span>
                                        </div>
                                        <small class="text-muted">Sauvegarde: <?= (int) $Bon['nbr_colis_livre'] ?></small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <div class="card summary-card border-start border-4 border-success">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <span class="text-muted text-uppercase small fw-semibold">Montant total</span>
                                                <h5 class="mb-0 mt-1 money-info"><?= money($Bon['montant_total']) ?></h5>
                                            </div>
                                            <span class="avatar rounded bg-label-success"><i class="ti ti-cash ti-lg"></i></span>
                                        </div>
                                        <small class="text-muted">Calcul live: <?= money($live_montant_total) ?></small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <div class="card summary-card border-start border-4 border-danger">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <span class="text-muted text-uppercase small fw-semibold">Frais livreur</span>
                                                <h5 class="mb-0 mt-1 money-danger"><?= money($Bon['frais_livraison']) ?></h5>
                                            </div>
                                            <span class="avatar rounded bg-label-danger"><i class="ti ti-receipt ti-lg"></i></span>
                                        </div>
                                        <small class="text-muted">Calcul live: <?= money($live_frais_total) ?></small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <div class="card summary-card border-start border-4 border-warning">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <span class="text-muted text-uppercase small fw-semibold">Reste à payer</span>
                                                <h5 class="mb-0 mt-1 money-positive"><?= money($Bon['reste_a_payer']) ?></h5>
                                            </div>
                                            <span class="avatar rounded bg-label-warning"><i class="ti ti-wallet ti-lg"></i></span>
                                        </div>
                                        <small class="text-muted">Net: <?= money($Bon['net_a_payer']) ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Info + Paiement -->
                        <div class="row g-4 mb-4">
                            <div class="col-lg-8">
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
                                                <small class="text-muted d-block mb-1"><i class="ti ti-credit-card me-1"></i>Date paiement</small>
                                                <div class="fw-medium fs-6"><?= shortDate($Bon['date_paiement']) ?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-header d-flex align-items-center">
                                        <i class="ti ti-cash me-2 text-success"></i>
                                        <h5 class="mb-0">Paiement</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between mb-3 py-1">
                                            <span class="text-muted">Net à payer</span>
                                            <strong class="fs-6"><?= money($Bon['net_a_payer']) ?></strong>
                                        </div>
                                        <div class="d-flex justify-content-between mb-3 py-1 border-bottom">
                                            <span class="text-muted">Montant payé</span>
                                            <strong class="text-success fs-6"><?= money($Bon['montant_paye']) ?></strong>
                                        </div>
                                        <div class="d-flex justify-content-between mb-3 py-1">
                                            <span class="text-muted">Reste</span>
                                            <strong class="text-danger fs-6"><?= money($Bon['reste_a_payer']) ?></strong>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2 py-1">
                                            <span class="text-muted">Méthode</span>
                                            <span class="badge bg-label-dark"><?= htmlspecialchars($Bon['methode_paiement'] ?: '-') ?></span>
                                        </div>
                                        <?php if (!empty($Bon['recu_file'])): ?>
                                            <a href="<?= Cdn_URL_ ?>Storage/paiements/<?= htmlspecialchars($Bon['recu_file']) ?>" target="_blank" class="btn btn-sm btn-label-primary w-100 mt-2">
                                                <i class="ti ti-file-invoice me-1"></i> Voir le reçu
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tableau des colis -->
                        <div class="card shadow-sm">
                            <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
                                <div>
                                    <h5 class="mb-1"><i class="ti ti-packages me-2 text-primary"></i>Colis du bon</h5>
                                    <small class="text-muted">
                                        <?php if ($canEdit): ?>
                                            <i class="ti ti-pencil me-1"></i>Cliquez sur <strong>Modifier</strong> pour changer le prix ou les frais.
                                        <?php else: ?>
                                            <i class="ti ti-lock me-1"></i>Modifications verrouillées — Statut non Brouillon.
                                        <?php endif; ?>
                                    </small>
                                </div>
                                <span class="badge bg-label-primary"><?= count($Colis) ?> colis</span>
                            </div>
                            <div class="card-datatable table-responsive">
                                <table id="tableColisBon" class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Tracking</th>
                                            <th>Client</th>
                                            <th>Destination</th>
                                            <th>Produit</th>
                                            <th>Date liv.</th>
                                            <th class="text-end">Prix</th>
                                            <th class="text-end">Frais</th>
                                            <th class="text-end">Net</th>
                                            <th>Paiement</th>
                                            <th class="no-print text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($Colis as $colis): 
                                            $prix = (float) $colis['prix'];
                                            $frais = (float) $colis['frais_livreur'];
                                            $net = max(0, $prix - $frais);
                                        ?>
                                            <tr class="colis-row">
                                                <td>
                                                    <span class="badge bg-label-dark code-chip mb-1"><?= htmlspecialchars($colis['tracking_code']) ?></span>
                                                    <div><?= parcelStatusBadge($colis['status_code'], $colis['statut']) ?></div>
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
                                                    <small><?= shortDate($colis['date_livraison'] ?: $colis['last_operation_date']) ?></small>
                                                </td>
                                                <td class="text-end fw-semibold money-info"><?= money($prix) ?></td>
                                                <td class="text-end fw-semibold money-danger"><?= money($frais) ?></td>
                                                <td class="text-end"><span class="net-badge"><?= money($net) ?></span></td>
                                                <td>
                                                    <span class="badge bg-label-<?= $colis['statut_paiement'] === 'Payé' ? 'success' : ($colis['statut_paiement'] === 'Non Payé' ? 'danger' : 'warning') ?>">
                                                        <?= htmlspecialchars($colis['statut_paiement']) ?>
                                                    </span>
                                                </td>
                                                <td class="no-print text-center">
                                                    <?php if ($canEdit): ?>
                                                        <div class="d-flex gap-1 justify-content-center">
                                                            <button type="button"
                                                                    class="btn btn-sm btn-icon btn-label-primary btn-edit-colis <?= $canEdit ? 'edit-btn-pulse' : '' ?>"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#modalEditColis"
                                                                    data-colis-id="<?= (int) $colis['id'] ?>"
                                                                    data-code="<?= htmlspecialchars($colis['tracking_code']) ?>"
                                                                    data-prix="<?= htmlspecialchars((string) $prix) ?>"
                                                                    data-frais="<?= htmlspecialchars((string) $frais) ?>"
                                                                    title="Modifier prix & frais">
                                                                <i class="ti ti-edit"></i>
                                                            </button>
                                                            <form method="POST" action="operations/Delete/Retirer_Colis_Bon_Paiement_Livreur" onsubmit="return confirm('Retirer ce colis du bon ? Les totaux seront recalculés.');" class="d-inline">
                                                                <input type="hidden" name="bon_id" value="<?= (int) $Bon['id'] ?>">
                                                                <input type="hidden" name="colis_id" value="<?= (int) $colis['id'] ?>">
                                                                <button type="submit" class="btn btn-sm btn-icon btn-label-danger" title="Retirer du bon">
                                                                    <i class="ti ti-trash"></i>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="badge bg-label-secondary"><i class="ti ti-lock me-1"></i>Verrouillé</span>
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

    <!-- Modal Modifier Prix + Frais -->
    <div class="modal fade" id="modalEditColis" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="operations/Edit/Update_Colis_Bon_Paiement_Livreur">
                    <div class="modal-header bg-label-primary">
                        <h5 class="modal-title text-white"><i class="ti ti-edit me-2"></i>Modifier Colis</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="bon_id" value="<?= (int) $Bon['id'] ?>">
                        <input type="hidden" name="colis_id" id="modal_colis_id">
                        
                        <div class="alert alert-info d-flex align-items-center mb-3">
                            <i class="ti ti-package ti-lg me-2"></i>
                            <div>
                                <div class="fw-semibold">Colis: <span id="modal_colis_code" class="code-chip"></span></div>
                                <small class="text-muted">Modifiez le prix et les frais ci-dessous</small>
                            </div>
                        </div>
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="modal_prix">
                                    <i class="ti ti-cash me-1 text-success"></i>Prix de vente (DH)
                                </label>
                                <input type="number" step="0.01" min="0" name="prix" id="modal_prix" class="form-control form-control-lg text-center fw-bold" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="modal_frais_livreur">
                                    <i class="ti ti-receipt me-1 text-danger"></i>Frais livreur (DH)
                                </label>
                                <input type="number" step="0.01" min="0" name="frais_livreur" id="modal_frais_livreur" class="form-control form-control-lg text-center fw-bold" required>
                            </div>
                        </div>
                        
                        <div class="mt-4 p-3 bg-label-success rounded-3 d-flex justify-content-between align-items-center">
                            <span class="fw-semibold"><i class="ti ti-calculator me-1"></i>Net calculé:</span>
                            <strong class="fs-4" id="modal_net" style="color: #178a4d;">0.00 DH</strong>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Fermer</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="ti ti-device-floppy me-1"></i>Enregistrer
                        </button>
                    </div>
                </form>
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

    <script>
        $(function () {
            $('#tableColisBon').DataTable({
                order: [[4, 'desc']],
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
                columnDefs: [
                    { orderable: false, targets: [2, 9] }
                ]
            });

            // Calcul live du net dans le modal
            function updateModalNet() {
                var prix = parseFloat($('#modal_prix').val()) || 0;
                var frais = parseFloat($('#modal_frais_livreur').val()) || 0;
                var net = Math.max(0, prix - frais);
                $('#modal_net').text(net.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, " ") + ' DH');
            }

            $(document).on('input', '#modal_prix, #modal_frais_livreur', updateModalNet);

            $(document).on('click', '.btn-edit-colis', function () {
                $('#modal_colis_id').val($(this).data('colis-id'));
                $('#modal_colis_code').text($(this).data('code'));
                $('#modal_prix').val($(this).data('prix'));
                $('#modal_frais_livreur').val($(this).data('frais'));
                updateModalNet();
            });
        });
    </script>
</body>
</html>