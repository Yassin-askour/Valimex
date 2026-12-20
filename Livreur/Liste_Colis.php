<?php
require "Config/config.php";
require 'operations/verify.php';

if (valimexManagedAccess('courier')) {
    $workspaceRole = 'courier';
    $workspaceTitle = 'Colis affectés';
    $managedSection = 'parcels';
    $workspaceView = __DIR__ . '/../Config/Managed_Portal_View.php';
    require __DIR__ . '/../Config/Portal_Workspace.php';
    exit;
}

// Modification: Table expeditions, tracking_code, statut
$sql = "SELECT id, tracking_code, title, prix, photo, client_name, client_phone, client_ville, client_quartier, commentaire, statut, status_code, last_operation_date, date_livraison, is_new 
        FROM active_expeditions WHERE livreur_id = :livreur_id ORDER BY last_operation_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':livreur_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$Colis = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Colis — VALIMEX</title>
    <script src="https://unpkg.com/html5-qrcode/html5-qrcode.min.js"></script>
    <meta name="description" content="" />
    <?php require_once __DIR__ . '/../Config/Favicon_Head.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />
    <!-- Icons -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/flag-icons.css" />
    <!-- Core CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <!-- Vendors CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/flatpickr/flatpickr.css" />
    <!-- Helpers -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js?v=2"></script>

    <style>
        /* ======== RESPONSIVE CARDS POUR MOBILE ======== */
        @media (max-width: 768px) {

            /* .layout-menu {
                display: none !important;
            } */
            .layout-page {
                padding-left: 0 !important;
            }

            .container-p-y {
                padding: 0.5rem !important;
            }

            .card-header {
                padding: 1rem !important;
            }

            .card-body {
                padding: 0.5rem !important;
            }

            /* Cacher table f mobile */
            .desktop-table {
                display: none !important;
            }

            /* Afficher cards f mobile */
            .mobile-cards {
                display: block !important;
            }

            .colis-card {
                background: var(--admin-panel);
                border-radius: 16px;
                padding: 16px;
                margin-bottom: 12px;
                box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
                border: 1px solid #f0f0f0;
            }

            .colis-card-header {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                margin-bottom: 12px;
            }

            .colis-card-product {
                display: flex;
                gap: 12px;
                align-items: center;
            }

            .colis-card-product img {
                width: 60px;
                height: 60px;
                object-fit: cover;
                border-radius: 12px;
            }

            .colis-card-info {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 8px;
                margin-top: 12px;
                padding-top: 12px;
                border-top: 1px solid #f5f5f5;
            }

            .colis-card-info-item {
                display: flex;
                flex-direction: column;
            }

            .colis-card-info-item label {
                font-size: 11px;
                color: #8e9aac;
                text-transform: uppercase;
                font-weight: 600;
                margin-bottom: 2px;
            }

            .colis-card-info-item span {
                font-size: 13px;
                color: #2c3e50;
                font-weight: 500;
            }

            .colis-card-actions {
                display: flex;
                gap: 8px;
                margin-top: 12px;
                padding-top: 12px;
                border-top: 1px solid #f5f5f5;
            }

            .colis-card-actions .btn {
                flex: 1;
                justify-content: center;
                font-size: 13px;
                padding: 8px;
            }

            .colis-card-phone {
                display: flex;
                align-items: center;
                gap: 6px;
                background: var(--admin-panel-cool);
                padding: 8px 12px;
                border-radius: 10px;
                margin-top: 10px;
            }

            .colis-card-phone a {
                color: #696cff;
                font-weight: 600;
                font-size: 14px;
                text-decoration: none;
            }

            .colis-card-status {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 6px 14px;
                border-radius: 20px;
                font-size: 12px;
                font-weight: 700;
                cursor: pointer;
                border: none;
            }

            .colis-card-status .status-dot {
                width: 8px;
                height: 8px;
                border-radius: 50%;
                display: inline-block;
            }

            .colis-card-code {
                background: #f0f2ff;
                color: #696cff;
                padding: 4px 10px;
                border-radius: 8px;
                font-size: 12px;
                font-weight: 700;
                font-family: monospace;
            }

            /* Navbar mobile */
            .navbar {
                padding: 0.5rem 1rem !important;
            }

            /* Scanner btn mobile */
            #openScannerBtn {
                position: fixed;
                bottom: 24px;
                right: 24px;
                width: 60px;
                height: 60px;
                border-radius: 50% !important;
                background: var(--admin-accent-gradient) !important;
                color: white !important;
                box-shadow: var(--admin-shadow);
                z-index: 1000;
                display: flex;
                align-items: center;
                justify-content: center;
                border: none;
            }

            #openScannerBtn i {
                color: white !important;
                font-size: 28px !important;
            }

            /* Stats summary mobile */
            .mobile-stats {
                display: flex !important;
                gap: 8px;
                overflow-x: auto;
                padding-bottom: 8px;
                margin-bottom: 12px;
                -webkit-overflow-scrolling: touch;
            }

            .mobile-stats::-webkit-scrollbar {
                display: none;
            }

            .stat-chip {
                background: var(--admin-panel);
                border-radius: 12px;
                padding: 10px 16px;
                min-width: 100px;
                text-align: center;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
                border: 1px solid #f0f0f0;
            }

            .stat-chip .stat-number {
                font-size: 20px;
                font-weight: 800;
                color: var(--admin-link);
            }

            .stat-chip .stat-label {
                font-size: 11px;
                color: #8e9aac;
                font-weight: 600;
            }

            /* Search mobile */
            .mobile-search {
                display: flex !important;
                margin-bottom: 12px;
            }

            .mobile-search input {
                border-radius: 12px;
                border: 1px solid var(--admin-line);
                padding: 12px 16px;
                font-size: 15px;
                background: var(--admin-panel);
            }
        }

        @media (min-width: 769px) {
            .mobile-cards {
                display: none !important;
            }

            .mobile-stats {
                display: none !important;
            }

            .mobile-search {
                display: none !important;
            }

            #openScannerBtn {
                position: relative;
                bottom: auto;
                right: auto;
                width: auto;
                height: auto;
                border-radius: 8px !important;
                background: transparent !important;
                box-shadow: none !important;
            }

            #openScannerBtn i {
                color: var(--admin-link) !important;
                font-size: 25px !important;
            }
        }

        /* ======== MODAL SCANNER ======== */
        .modalS {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.85);
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .modalS.open {
            display: flex;
        }

        .modalS-content {
            background: #1a1a2e;
            padding: 0;
            border-radius: 20px;
            width: 95%;
            max-width: 420px;
            overflow: hidden;
        }

        #readerS {
            width: 100%;
            height: 320px;
            overflow: hidden;
        }

        .controlsS {
            display: flex;
            gap: 8px;
            padding: 16px;
            justify-content: center;
        }

        .scanner-header {
            background: #1a1a2e;
            color: white;
            padding: 16px;
            text-align: center;
        }

        .scanner-header h5 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
        }

        .scanner-header p {
            margin: 4px 0 0;
            font-size: 12px;
            opacity: 0.7;
        }

        /* ======== MODAL STATUT RESPONSIVE ======== */
        .status-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }

        @media (max-width: 576px) {
            .status-grid {
                grid-template-columns: 1fr;
            }

            #change__statu .modal-dialog {
                margin: 0.5rem;
            }

            #change__statu .modal-content {
                border-radius: 16px;
            }

            .custom-option-content {
                padding: 12px !important;
            }
        }

        .custom-option-content {
            border-radius: 12px !important;
            padding: 14px 40px !important;
            cursor: pointer;
            transition: all 0.2s;
            border: 2px solid transparent !important;
        }

        .custom-option-content:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .form-check-input.status-radio:checked+.custom-option-content,
        .form-check-input.status-radio:checked~.custom-option-content {
            border-color: #696cff !important;
            box-shadow: 0 0 0 3px rgba(105, 108, 255, 0.15);
        }

        /* ======== ANIMATION LOADER ======== */
        div.dataTables_wrapper div.dataTables_processing {
            background: rgba(255, 255, 255, 0.9) !important;
            border: none !important;
            box-shadow: none !important;
            margin: 0 !important;
            padding: 0 !important;
            top: 0 !important;
            left: 0 !important;
            width: 100% !important;
            height: 100% !important;
            z-index: 1050 !important;
        }

        .vl-loader-wrapper {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .vl-spinner-ring {
            width: 65px;
            height: 65px;
            border: 4px solid #f0f0f0;
            border-top: 4px solid var(--admin-link);
            border-radius: 50%;
            animation: vl-spin 1s linear infinite;
            position: absolute;
        }

        .vl-spinner-text {
            font-size: 20px;
            font-weight: 800;
            color: var(--admin-link);
            letter-spacing: 1px;
            font-family: 'Public Sans', sans-serif;
            animation: vl-pulse 1.5s ease-in-out infinite;
            position: relative;
            top: -8px;
        }

        .vl-loader-text {
            margin-top: 45px;
            font-weight: 600;
            color: #566a7f;
            letter-spacing: 0.5px;
        }

        @keyframes vl-spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        @keyframes vl-pulse {

            0%,
            100% {
                opacity: 1;
                transform: scale(1);
            }

            50% {
                opacity: 0.5;
                transform: scale(0.85);
            }
        }

        /* ======== BADGES STATUTS COLORS ======== */
        .bg-label-success {
            background-color: rgba(40, 167, 69, 0.12) !important;
            color: #28a745 !important;
        }

        .bg-label-info {
            background-color: rgba(0, 188, 212, 0.12) !important;
            color: #00bcd4 !important;
        }

        .bg-label-secondary {
            background-color: rgba(108, 117, 125, 0.12) !important;
            color: #6c757d !important;
        }

        .bg-label-warning {
            background-color: rgba(253, 126, 20, 0.12) !important;
            color: #fd7e14 !important;
        }

        .bg-label-danger {
            background-color: rgba(220, 53, 69, 0.12) !important;
            color: #dc3545 !important;
        }

        .bg-label-dark {
            background-color: rgba(52, 58, 64, 0.12) !important;
            color: #343a40 !important;
        }

        .bg-label-primary {
            background-color: rgba(105, 108, 255, 0.12) !important;
            color: #696cff !important;
        }

        /* ======== FILTRES ======== */
        .filter-card {
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04);
            border: 1px solid #ebeef0;
            margin-bottom: 20px;
        }

        .flatpickr-wrapper {
            width: 100%;
        }
    </style>
    <style>
        /* Animation quand scan trouve un colis */
        .scan-highlight {
            animation: scanPulse 1.5s ease-in-out;
            border: 2px solid var(--admin-link) !important;
            box-shadow: 0 0 20px rgba(243, 87, 26, 0.3) !important;
        }

        @keyframes scanPulse {
            0% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.02);
            }

            100% {
                transform: scale(1);
            }
        }

        /* ======== BADGE NOUVEAU ANIMATION ======== */
        @keyframes pulse-green {
            0% {
                box-shadow: 0 0 0 0 rgba(40, 199, 111, 0.7);
                transform: scale(1);
            }

            50% {
                transform: scale(1.05);
            }

            70% {
                box-shadow: 0 0 0 8px rgba(40, 199, 111, 0);
                transform: scale(1);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(40, 199, 111, 0);
            }
        }

        .animate-pulse {
            animation: pulse-green 1.8s infinite;
        }
    </style>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/parcel-status-picker.css">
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
                        <div class="app-ecommerce">

                            <!-- Stats Mobile -->
                            <div class="mobile-stats">
                                <div class="stat-chip">
                                    <div class="stat-number"><?= count($Colis) ?></div>
                                    <div class="stat-label">Total</div>
                                </div>
                                <div class="stat-chip">
                                    <div class="stat-number" style="color:#28a745;">
                                        <?= count(array_filter($Colis, fn($c) => $c['statut'] === 'Livré')) ?>
                                    </div>
                                    <div class="stat-label">Livrés</div>
                                </div>
                                <div class="stat-chip">
                                    <div class="stat-number" style="color:#fd7e14;">
                                        <?= count(array_filter($Colis, fn($c) => in_array($c['statut'], ['Programmé', 'Reporté']))) ?>
                                    </div>
                                    <div class="stat-label">Reportés</div>
                                </div>
                                <div class="stat-chip">
                                    <div class="stat-number" style="color:#dc3545;">
                                        <?= count(array_filter($Colis, fn($c) => in_array($c['statut'], ['Annulé', 'Refusé']))) ?>
                                    </div>
                                    <div class="stat-label">Annulés</div>
                                </div>
                            </div>

                            <!-- Search Mobile -->
                            <div class="mobile-search">
                                <input type="text" id="mobileSearch" class="form-control" placeholder="🔍 Rechercher un colis...">
                            </div>

                            <div class="row">
                                <div class="col-12 col-lg-12">
                                    <div class="card mb-6">
                                        <div class="card-header d-flex justify-content-between align-items-center">
                                            <div>
                                                <h5 class="card-title mb-0">Liste des Colis</h5>
                                                <small class="text-muted d-none d-md-block"><?= count($Colis) ?> colis au total</small>
                                            </div>
                                            <button type="button" id="openScannerBtn" class="btn px-0" aria-label="Scanner un colis">
                                                <i class="ti ti-scan"></i>
                                            </button>
                                        </div>

                                        <div class="card-body">

                                            <!-- ====== DESKTOP TABLE ====== -->
                                            <div class="desktop-table">
                                                <table id="ListArticles" class="table table-striped" style="width:100%">
                                                    <thead>
                                                        <tr>
                                                            <th>Produit</th>
                                                            <th>Code</th>
                                                            <th>Ville</th>
                                                            <th>Quartier</th>
                                                            <th>Statut</th>
                                                            <th>Destinataire</th>
                                                            <th>Note</th>
                                                            <th>Dernière action</th>
                                                            <th>Action</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($Colis as $Coli): ?>
                                                            <tr>
                                                                <td>
                                                                    <div class="d-flex justify-content-start align-items-center text-nowrap">
                                                                        <div class="avatar-wrapper">
                                                                            <div class="avatar avatar-sm me-3">
                                                                                <img src="<?= Cdn_URL_ ?>doc/Articles/<?= htmlspecialchars($Coli["photo"]) ?>"
                                                                                    alt="<?= htmlspecialchars($Coli["title"]) ?>"
                                                                                    class="rounded-2">
                                                                            </div>
                                                                        </div>
                                                                        <div class="d-flex flex-column">
                                                                            <h6 class="text-heading mb-0 d-flex align-items-center flex-wrap">
                                                                                <?= htmlspecialchars($Coli["title"]) ?>
                                                                                <?php if (!empty($Coli['is_new']) && $Coli['is_new'] == 1): ?>
                                                                                    <span class="badge bg-success rounded-pill ms-2 animate-pulse"
                                                                                        style="font-size: 0.6em; padding: 0.4em 0.7em;">
                                                                                        <i class="ti ti-sparkles ti-xs me-1"></i>Nouveau
                                                                                    </span>
                                                                                <?php endif; ?>
                                                                            </h6>
                                                                            <small>Prix : <?= (int)$Coli["prix"] ?> Dh</small>
                                                                        </div>
                                                                    </div>
                                                                </td>
                                                                <td><span class="badge bg-label-primary"><?= $Coli['tracking_code']; ?></span></td>
                                                                <td><?= htmlspecialchars($Coli['client_ville']); ?></td>
                                                                <td><?= htmlspecialchars($Coli['client_quartier']); ?></td>
                                                                <td>
                                                                    <button type="button" class="badge btn" data-parcel-status="<?= parcelText($Coli['status_code']) ?>"
                                                                        data-bs-target="#change__statu"
                                                                        data-bs-toggle="modal"
                                                                        data-parcel-id="<?= (int) $Coli['id'] ?>"
                                                                        style="<?= parcelStatusStyle($Coli['status_code']) ?>;white-space:normal">
                                                                        <?= parcelText(parcelStatusView($Coli['status_code'] ?? $Coli['statut'], $Coli['statut'])['label']) ?>
                                                                        <?php if (($Coli["statut"] === "Reporté" || $Coli["statut"] === "Programmé") && !empty($Coli["date_livraison"])): ?>
                                                                            <br><small><?= date('d/m/Y', strtotime($Coli["date_livraison"])) ?></small>
                                                                        <?php endif; ?>
                                                                    </button>
                                                                </td>
                                                                <td class="text-center">
                                                                    <b><?= htmlspecialchars($Coli['client_name']); ?></b><br>
                                                                    <span class="badge bg-label-primary btn dropdown-toggle hide-arrow"
                                                                        data-bs-toggle="dropdown">
                                                                        <i class="ti ti-phone pe-1"></i><?= $Coli["client_phone"] ?>
                                                                    </span>
                                                                    <ul class="dropdown-menu">
                                                                        <li>
                                                                            <a class="dropdown-item" href="tel:<?= $Coli["client_phone"] ?>">
                                                                                <i class="ti ti-phone"></i> Appeler
                                                                            </a>
                                                                        </li>
                                                                        <li>
                                                                            <a class="dropdown-item" href="https://wa.me/212<?= ltrim($Coli['client_phone'], '0') ?>?text=السلام%20عليكم،%20معكم%20الموصِّل%20بخصوص%20طلبكم.%20يُرجى%20تزويدنا%20بموقعكم%20المباشر%20لتسهيل%20وتسريع%20عملية%20التوصيل.%20شكراً%20لتعاونكم.">
                                                                                <i class="ti ti-brand-whatsapp text-success"></i> WhatsApp
                                                                            </a>
                                                                        </li>
                                                                    </ul>
                                                                </td>
                                                                <td><?= htmlspecialchars($Coli['commentaire']); ?></td>
                                                                <td><?= (new DateTime($Coli['last_operation_date']))->format('d/m/Y H:i') ?></td>
                                                                <td>
                                                                    <div class="d-flex align-items-center">
                                                                        <a href="javascript:void(0);"
                                                                            class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill"
                                                                            data-bs-toggle="modal"
                                                                            data-bs-target="#editUser2"
                                                                            title="Activité"
                                                                            onclick="loadHistorique('<?= $Coli['tracking_code']; ?>')">
                                                                            <i class="ti ti-eye ti-md"></i>
                                                                        </a>
                                                                        <a class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill"
                                                                            href="Detail_Commande?id=<?= $Coli['tracking_code'] ?>"
                                                                            title="Détails">
                                                                            <i class="ti ti-info-circle ti-md"></i>
                                                                        </a>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>

                                            <!-- ====== MOBILE CARDS ====== -->
                                            <div class="mobile-cards">

                                                <?php
                                                foreach ($Colis as $Coli):
                                                    $statusColor = parcelStatusView($Coli['status_code'] ?? $Coli['statut'])['chart_color'];
                                                ?>
                                                    <div class="colis-card" data-search="<?= strtolower($Coli['tracking_code'] . ' ' . $Coli['title'] . ' ' . $Coli['client_name'] . ' ' . $Coli['client_ville'] . ' ' . $Coli['client_phone']) ?>">

                                                        <!-- Header: Code + Statut -->
                                                        <div class="colis-card-header">
                                                            <span class="colis-card-code">#<?= $Coli['tracking_code']; ?></span>
                                                            <button class="colis-card-status" style="<?= parcelStatusStyle($Coli['status_code']) ?>"
                                                                data-bs-target="#change__statu"
                                                                data-bs-toggle="modal"
                                                                data-parcel-id="<?= (int) $Coli['id'] ?>">
                                                                <span class="status-dot" style="background:<?= $statusColor ?>"></span>
                                                                <?= parcelText(parcelStatusView($Coli['status_code'] ?? $Coli['statut'], $Coli['statut'])['label']) ?>
                                                                <?php if (($Coli["statut"] === "Reporté" || $Coli["statut"] === "Programmé") && !empty($Coli["date_livraison"])): ?>
                                                                    <small style="margin-left:4px;">(<?= date('d/m', strtotime($Coli["date_livraison"])) ?>)</small>
                                                                <?php endif; ?>
                                                            </button>
                                                        </div>

                                                        <!-- Product Info -->
                                                        <div class="colis-card-product">
                                                            <img src="<?= Cdn_URL_ ?>doc/Articles/<?= htmlspecialchars($Coli["photo"]) ?>"
                                                                alt="<?= htmlspecialchars($Coli["title"]) ?>"
                                                                onerror="this.onerror=null;this.src='<?= Cdn_URL_ ?>assets/img/avatars/product.png'">
                                                            <div>
                                                                <h6 style="margin:0;font-size:15px;font-weight:700;color:#2c3e50; display:flex; align-items:center; flex-wrap:wrap;">
                                                                    <?= htmlspecialchars($Coli["title"]) ?>
                                                                    <?php if (!empty($Coli['is_new']) && $Coli['is_new'] == 1): ?>
                                                                        <span class="badge bg-success rounded-pill ms-2 animate-pulse"
                                                                            style="font-size: 0.65em; padding: 0.35em 0.6em;">
                                                                            <i class="ti ti-sparkles ti-xs me-1"></i>Nouveau
                                                                        </span>
                                                                    <?php endif; ?>
                                                                </h6>
                                                                <span style="color:var(--admin-link);font-weight:800;font-size:16px;">
                                                                    <?= (int)$Coli["prix"] ?> DH
                                                                </span>
                                                            </div>
                                                        </div>

                                                        <!-- Phone -->
                                                        <div class="colis-card-phone">
                                                            <i class="ti ti-user" style="color:#8e9aac;"></i>
                                                            <span style="font-weight:600;color:#2c3e50;font-size:14px;">
                                                                <?= htmlspecialchars($Coli['client_name']); ?>
                                                            </span>
                                                            <span style="color:#ddd;">|</span>
                                                            <a href="tel:<?= $Coli["client_phone"] ?>">
                                                                <i class="ti ti-phone" style="color:#696cff;"></i>
                                                                <?= $Coli["client_phone"] ?>
                                                            </a>
                                                            <a href="https://wa.me/212<?= ltrim($Coli['client_phone'], '0') ?>?text=السلام%20عليكم،%20معكم%20الموصِّل%20بخصوص%20طلبكم."
                                                                style="margin-left:auto;">
                                                                <i class="ti ti-brand-whatsapp" style="color:#25d366;font-size:20px;"></i>
                                                            </a>
                                                        </div>

                                                        <!-- Info Grid -->
                                                        <div class="colis-card-info">
                                                            <div class="colis-card-info-item">
                                                                <label>Ville</label>
                                                                <span><?= htmlspecialchars($Coli['client_ville'] ?: '-') ?></span>
                                                            </div>
                                                            <div class="colis-card-info-item">
                                                                <label>Quartier</label>
                                                                <span><?= htmlspecialchars($Coli['client_quartier'] ?: '-') ?></span>
                                                            </div>
                                                            <div class="colis-card-info-item">
                                                                <label>Dernière action</label>
                                                                <span><?= (new DateTime($Coli['last_operation_date']))->format('d/m H:i') ?></span>
                                                            </div>
                                                            <div class="colis-card-info-item">
                                                                <label>Note</label>
                                                                <span style="color:#8e9aac;font-size:12px;">
                                                                    <?= htmlspecialchars($Coli['commentaire'] ?: 'Aucune') ?>
                                                                </span>
                                                            </div>
                                                        </div>

                                                        <!-- Actions -->
                                                        <div class="colis-card-actions">
                                                            <button class="btn btn-outline-primary btn-sm"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#editUser2"
                                                                onclick="loadHistorique('<?= $Coli['tracking_code']; ?>')">
                                                                <i class="ti ti-eye"></i> Activité
                                                            </button>
                                                            <a href="Detail_Commande?id=<?= $Coli['tracking_code'] ?>" class="btn btn-primary btn-sm">
                                                                <i class="ti ti-info-circle"></i> Détails
                                                            </a>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>

                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ====== MODAL CHANGE STATUT ====== -->
                            <?php $parcelPickerRole = 'courier'; include __DIR__ . '/../Admin/includes/Parcel_Status_Modal.php'; ?>
                            <div class="modal fade" id="editUser2" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header mb-4">
                                            <h5 class="modal-title">Activité d'expédition</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body pt-1">
                                            <ul class="timeline pb-0 mb-0"></ul>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ====== MODAL SCANNER ====== -->
                            <div id="scannerModal" class="modalS" role="dialog" aria-hidden="true">
                                <div class="modalS-content">
                                    <div class="scanner-header">
                                        <h5><i class="ti ti-scan"></i> Scanner QR / Barcode</h5>
                                        <p>Placez le code dans le cadre</p>
                                    </div>
                                    <div id="readerS"></div>
                                    <div class="controlsS">
                                        <button id="stopScannerBtn" class="btn btn-danger w-100">
                                            <i class="ti ti-x"></i> Fermer
                                        </button>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <audio id="successSound" src="scanner.mp3"></audio>
                    <?php include 'includes/Footer.php'; ?>
                    <div class="content-backdrop fade"></div>
                </div>
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
        <div class="drag-target"></div>
    </div>

    <!-- Core JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/flatpickr/flatpickr.js"></script>
    <script>
        // ============ GLOBAL ============
        let dataTableInstance = null;
        let html5QrCode = null;
        let isScanning = false;

        // ============ DATA TABLE (UNE SEULE FOIS) ============
        $(document).ready(function() {
            var dt_ajax_table = $("#ListArticles");
            if (dt_ajax_table.length && !$.fn.DataTable.isDataTable("#ListArticles")) {
                dataTableInstance = dt_ajax_table.DataTable({
                    order: [],
                    responsive: true,
                    pageLength: 25,
                    language: {
                        processing: `
                            <div class="vl-loader-wrapper">
                                <div class="vl-spinner-ring"></div>
                                <div class="vl-spinner-text">VL</div>
                                <div class="vl-loader-text">Chargement...</div>
                            </div>
                        `,
                        paginate: {
                            next: '<i class="ti ti-chevron-right"></i>',
                            previous: '<i class="ti ti-chevron-left"></i>'
                        },
                        info: "Affichage _START_ à _END_ sur _TOTAL_",
                        infoEmpty: "Aucun colis",
                        lengthMenu: "Afficher _MENU_",
                        search: "Rechercher:",
                        zeroRecords: "Aucun résultat trouvé"
                    },
                });
            }

            // --- Search Mobile ---
            $('#mobileSearch').on('input', function() {
                const term = $(this).val().toLowerCase();
                $('.colis-card').each(function() {
                    const searchData = $(this).data('search');
                    $(this).toggle(searchData.includes(term));
                });
            });
        });

        // ============ SCANNER LOGIC ============
        const scannerModal = document.getElementById('scannerModal');
        const openScannerBtn = document.getElementById('openScannerBtn');
        const stopScannerBtn = document.getElementById('stopScannerBtn');
        const successSound = document.getElementById('successSound');

        openScannerBtn.addEventListener('click', async () => {
            scannerModal.classList.add('open');
            await startScanner();
        });

        stopScannerBtn.addEventListener('click', () => {
            stopScanner();
            scannerModal.classList.remove('open');
        });

        scannerModal.addEventListener('click', (e) => {
            if (e.target === scannerModal) {
                stopScanner();
                scannerModal.classList.remove('open');
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && scannerModal.classList.contains('open')) {
                stopScanner();
                scannerModal.classList.remove('open');
            }
        });

        async function startScanner() {
            if (isScanning) return;
            try {
                document.getElementById('readerS').innerHTML = '';
                html5QrCode = new Html5Qrcode("readerS");

                await html5QrCode.start({
                        facingMode: "environment"
                    }, {
                        fps: 10,
                        qrbox: {
                            width: 250,
                            height: 250
                        },
                        aspectRatio: 1.0
                    },
                    onScanSuccess,
                    onScanFailure
                );
                isScanning = true;
            } catch (err) {
                console.error("Erreur caméra:", err);
                alert("Impossible d'accéder à la caméra.\nVérifiez les permissions et utilisez HTTPS.");
                scannerModal.classList.remove('open');
            }
        }

        async function stopScanner() {
            if (html5QrCode && isScanning) {
                try {
                    await html5QrCode.stop();
                    await html5QrCode.clear();
                } catch (e) {
                    console.error("Erreur arrêt:", e);
                }
                isScanning = false;
                html5QrCode = null;
            }
        }

        function onScanSuccess(decodedText, decodedResult) {
            if (successSound) {
                successSound.currentTime = 0;
                successSound.play().catch(e => console.log('Audio bloqué:', e));
            }
            const code = decodedText.trim();
            stopScanner();
            scannerModal.classList.remove('open');

            const isMobile = window.innerWidth <= 768;

            if (isMobile) {
                $('#mobileSearch').val(code).trigger('input');
                setTimeout(() => {
                    const visible = $('.colis-card:visible').first();
                    if (visible.length) {
                        visible[0].scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });
                        visible.addClass('scan-highlight');
                        setTimeout(() => visible.removeClass('scan-highlight'), 2000);
                    } else {
                        alert('❌ Colis non trouvé : ' + code);
                    }
                }, 300);
            } else {
                if (dataTableInstance) {
                    dataTableInstance.search(code).draw();
                    setTimeout(() => {
                        const firstRow = $('#ListArticles tbody tr').first();
                        if (firstRow.length && !firstRow.hasClass('dataTables_empty')) {
                            firstRow[0].scrollIntoView({
                                behavior: 'smooth',
                                block: 'center'
                            });
                            firstRow.addClass('table-active');
                            setTimeout(() => firstRow.removeClass('table-active'), 2000);
                        } else {
                            alert('❌ Colis non trouvé : ' + code);
                        }
                    }, 300);
                }
            }
        }

        function onScanFailure(error) {
            // Ignorer
        }

        const CDN_URL = "<?= Cdn_URL_ ?>";
    </script>
    <script src="<?= Cdn_URL_ ?>assets/js/loadHistorique.js"></script>

    <script defer src="<?= Cdn_URL_ ?>assets/js/admin-parcel-status.js"></script>
</body>

</html>
</body>

</html>
