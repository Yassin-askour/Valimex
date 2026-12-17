<?php
require "Config/config.php";
require 'operations/verify.php';

if (valimexManagedAccess('courier')) {
    $workspaceRole = 'courier';
    $workspaceTitle = 'Tableau de bord';
    $managedSection = 'home';
    $workspaceView = __DIR__ . '/../Config/Managed_Portal_View.php';
    require __DIR__ . '/../Config/Portal_Workspace.php';
    exit;
}

// Modification: Table expeditions, tracking_code, statut, is_encours
$sql = "SELECT id, tracking_code, title, prix, photo, client_name, client_phone, client_ville, client_quartier, commentaire, statut, status_code, last_operation_date, date_livraison, is_new 
        FROM active_expeditions WHERE livreur_id = :livreur_id AND is_encours = 1 ORDER BY last_operation_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':livreur_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$Colis = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ramassage b9a kima howa hit mabdltoch f la demande
$sql = "SELECT id, ramassage_id, quantite, vendeur_ville, vendeur_adresse, statu, commentaire, vendeur_phone FROM ramassage WHERE livreur_id = :livreur_id AND statu = 'Ramassage En Cour' ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':livreur_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$Ramassages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!doctype html>
<html lang="en" class="light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <title>Vitliv | dashboard</title>
    <?php if (!empty($Colis)) : ?>
        <script src="https://unpkg.com/html5-qrcode/html5-qrcode.min.js"></script>
    <?php endif; ?>
    <meta name="description" content="" />
    <?php require_once __DIR__ . '/../Config/Favicon_Head.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&ampdisplay=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/flatpickr/flatpickr.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <style>
        .modalS {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.6);
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .modalS.open {
            display: flex;
        }

        .modalS-content {
            background: #fff;
            padding: 12px;
            border-radius: 8px;
            width: 90%;
            max-width: 420px;
        }

        #readerS {
            width: 100%;
            height: 320px;
            overflow: hidden;
        }

        .controlsS {
            display: flex;
            gap: 8px;
            margin-top: 8px;
            justify-content: space-between;
        }

        .flatpickr-wrapper {
            width: 100%;
        }

        .col-sm-12 {
            overflow: auto;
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
                            <?php if (!empty($Colis)) : ?>
                                <div class="row">
                                    <div class="col-12 col-lg-12">
                                        <div class="card mb-6">
                                            <div class="card-header d-flex justify-content-between">
                                                <div>
                                                    <h5 class="card-title mb-0">Liste des Colis En Cours</h5>
                                                </div>
                                                <div class="dropdown">
                                                    <button type="button" id="openScannerBtn" class="btn px-0">
                                                        <i class="ti ti-scan" style="color: #f3571a;font-size: 25px;"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="card-body">
                                                <table id="ListArticles" class="table table-striped" style="width:100%">
                                                    <thead>
                                                        <tr>
                                                            <th>produit</th>
                                                            <th>Code</th>
                                                            <th>Ville</th>
                                                            <th>quartier</th>
                                                            <th>statut</th>
                                                            <th>Destinataire</th>
                                                            <th>Note</th>
                                                            <th>Dernière action</th>
                                                            <th>Action</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($Colis as $Coli): ?>
                                                            <tr>
                                                                <td class="sorting_1">
                                                                    <div class="d-flex justify-content-start align-items-center text-nowrap">
                                                                        <div class="avatar-wrapper">
                                                                            <div class="avatar avatar-sm me-3">
                                                                                <img src="<?= Cdn_URL_ ?>doc/Articles/<?= htmlspecialchars($Coli["photo"]) ?>"
                                                                                    alt="<?= htmlspecialchars($Coli["title"]) ?>"
                                                                                    class="rounded-2">
                                                                            </div>
                                                                        </div>
                                                                        <div class="d-flex flex-column">
                                                                            <h6 class="text-heading mb-0 d-flex align-items-center">
                                                                                <?= htmlspecialchars($Coli["title"]) ?>
                                                                                <?php if (!empty($Coli['is_new']) && $Coli['is_new'] == 1): ?>
                                                                                    <span class="badge bg-success rounded-pill ms-2 animate-pulse"
                                                                                        style="font-size: 0.65em; padding: 0.35em 0.65em;">
                                                                                        <i class="ti ti-sparkles ti-xs me-1"></i>Nouveau
                                                                                    </span>
                                                                                <?php endif; ?>
                                                                            </h6>
                                                                            <small>Prix : <?= (int)$Coli["prix"] ?> Dh</small>
                                                                        </div>
                                                                    </div>
                                                                </td>
                                                                <td><?= $Coli['tracking_code']; ?></td>
                                                                <td><?= htmlspecialchars($Coli['client_ville']); ?></td>
                                                                <td><?= htmlspecialchars($Coli['client_quartier']); ?></td>
                                                                <td>
                                                                    <span
                                                                        class="badge btn" data-parcel-status="<?= parcelText($Coli['status_code']) ?>"
                                                                        data-bs-target="#change__statu"
                                                                        data-bs-toggle="modal"
                                                                        data-parcel-id="<?= (int) $Coli['id'] ?>"
                                                                        style="<?= parcelStatusStyle($Coli['status_code']) ?>;white-space:normal">
                                                                        <?= parcelText(parcelStatusView($Coli['status_code'] ?? $Coli['statut'], $Coli['statut'])['label']) ?>
                                                                        <?php if (($Coli["statut"] === "Reporté" || $Coli["statut"] === "Programmé") && !empty($Coli["date_livraison"])): ?>
                                                                            <br><?= $Coli["date_livraison"] ?>
                                                                        <?php endif; ?>
                                                                    </span>
                                                                </td>
                                                                <td class="text-center">
                                                                    <b><?= htmlspecialchars($Coli['client_name']); ?></b><br>
                                                                    <span class="badge bg-label-primary btn dropdown-toggle hide-arrow"
                                                                        id="dropdownMenuButtonIcon"
                                                                        data-bs-toggle="dropdown"
                                                                        aria-haspopup="true"
                                                                        aria-expanded="false">
                                                                        <i class="ti ti-phone pe-2"></i><?= $Coli["client_phone"] ?>
                                                                    </span>
                                                                    <ul class="dropdown-menu" aria-labelledby="dropdownMenuButtonIcon">
                                                                        <li>
                                                                            <a class="dropdown-item d-flex align-items-center" href="tel:<?= $Coli["client_phone"] ?>">
                                                                                <i class="ti ti-phone scaleX-n1-rtl"></i> Appeler Par Téléphone
                                                                            </a>
                                                                        </li>
                                                                        <li>
                                                                            <a class="dropdown-item d-flex align-items-center"
                                                                                href="https://wa.me/212<?= ltrim($Coli['client_phone'], '0') ?>?text=السلام%20عليكم،%20معكم%20الموصِّل%20بخصوص%20طلبكم.%20يُرجى%20تزويدنا%20بموقعكم%20المباشر%20لتسهيل%20وتسريع%20عملية%20التوصيل.%20شكراً%20لتعاونكم.">
                                                                                WhatsApp
                                                                            </a>
                                                                        </li>
                                                                    </ul>
                                                                </td>
                                                                <td><?= htmlspecialchars($Coli['commentaire']); ?></td>
                                                                <td><?= (new DateTime($Coli['last_operation_date']))->format('d/m/Y H:i') ?></td>
                                                                <td>
                                                                    <div class="row">
                                                                        <a href="javascript:void(0);"
                                                                            class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill"
                                                                            data-bs-toggle="modal"
                                                                            data-bs-target="#editUser2"
                                                                            title="Activité d'expédition"
                                                                            data-id="<?= $Coli['tracking_code']; ?>"
                                                                            onclick="loadHistorique('<?= $Coli['tracking_code']; ?>')">
                                                                            <i class="ti ti-eye ti-md"></i>
                                                                        </a>
                                                                        <a class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill"
                                                                            href="Detail_Commande?id=<?= $Coli['tracking_code'] ?>"
                                                                            data-bs-toggle="tooltip"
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
                                        </div>
                                    </div>
                                </div>
                                <?php $parcelPickerRole = 'courier'; include __DIR__ . '/../Admin/includes/Parcel_Status_Modal.php'; ?>
                            <div class="modal fade" id="editUser2" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header mb-4">
                                                <h5 class="modal-title" id="modalCenterTitle">Activité d'expédition</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body pt-1">
                                                <ul class="timeline pb-0 mb-0"></ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div id="scannerModal" class="modalS" role="dialog" aria-hidden="true">
                                    <div class="modalS-content">
                                        <div id="readerS"></div>
                                        <div class="controlsS">
                                            <button id="stopScannerBtn" class="btn btn-warning d-grid w-100 waves-effect waves-light w-100">
                                                <span class="d-flex align-items-center justify-content-center text-nowrap">Stop Scanner</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <div class="row g-4">
                                <div class="col-lg-3 col-sm-6">
                                    <div class="card card-border-shadow-primary h-100">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-2 justify-content-between">
                                                <div class="d-flex">
                                                    <h4 class="mb-0 total-colis-count">0</h4>
                                                </div>
                                                <div class="avatar me-4">
                                                    <span class="avatar-initial rounded bg-label-primary"><i class="ti ti-packages ti-28px"></i></span>
                                                </div>
                                            </div>
                                            <p class="mb-1">Aujourd'hui Colis</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-sm-6">
                                    <div class="card card-border-shadow-success h-100">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-2 justify-content-between">
                                                <div class="d-flex">
                                                    <h4 class="mb-0 total-livre-count">0</h4>
                                                </div>
                                                <div class="avatar me-4">
                                                    <span class="avatar-initial rounded bg-label-success"><i class="ti ti-circle-dashed-check ti-28px"></i></span>
                                                </div>
                                            </div>
                                            <p class="mb-1">Aujourd'hui Livré</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-sm-6">
                                    <div class="card card-border-shadow-danger h-100">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-2 justify-content-between">
                                                <div class="d-flex">
                                                    <h4 class="mb-0 total-annule-count">0</h4>
                                                </div>
                                                <div class="avatar me-4">
                                                    <span class="avatar-initial rounded bg-label-danger"><i class="ti ti-xbox-x ti-28px"></i></span>
                                                </div>
                                            </div>
                                            <p class="mb-1">Aujourd'hui Retour</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-sm-6">
                                    <div class="card card-border-shadow-warning h-100">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-2 justify-content-between">
                                                <div class="d-flex">
                                                    <h4 class="mb-0 Aujourdhui-Revenu-count">0</h4>
                                                </div>
                                                <div class="avatar me-4">
                                                    <span class="avatar-initial rounded bg-label-warning"><i class="ti ti-cash-register ti-28px"></i></span>
                                                </div>
                                            </div>
                                            <p class="mb-1">Aujourd'hui Revenu</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-4 col-sm-6">
                                    <div class="card card-border-shadow-primary h-100">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-2 justify-content-between">
                                                <div class="d-flex">
                                                    <h4 class="mb-0 All-total-Colis-count">0</h4>
                                                </div>
                                                <div class="avatar me-4">
                                                    <span class="avatar-initial rounded bg-label-primary"><i class="ti ti-packages ti-28px"></i></span>
                                                </div>
                                            </div>
                                            <p class="mb-1">Total Colis</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-4 col-sm-6">
                                    <div class="card card-border-shadow-success h-100">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-2 justify-content-between">
                                                <div class="d-flex">
                                                    <h4 class="mb-0 All-total-Colis-Livre-count">0</h4>
                                                </div>
                                                <div class="avatar me-4">
                                                    <span class="avatar-initial rounded bg-label-success"><i class="ti ti-circle-dashed-check ti-28px"></i></span>
                                                </div>
                                            </div>
                                            <p class="mb-1">Total Colis Livré</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-4 col-sm-6">
                                    <div class="card card-border-shadow-danger h-100">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-2 justify-content-between">
                                                <div class="d-flex">
                                                    <h4 class="mb-0 All-total-Colis-annule-count">0</h4>
                                                </div>
                                                <div class="avatar me-4">
                                                    <span class="avatar-initial rounded bg-label-danger"><i class="ti ti-xbox-x ti-28px"></i></span>
                                                </div>
                                            </div>
                                            <p class="mb-1">Total Colis Retour</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-4 col-sm-6">
                                    <div class="card h-100">
                                        <div class="card-header d-flex justify-content-between">
                                            <div class="card-title mb-0">
                                                <h5 class="mb-1">Performance Livreur — Ce mois-ci</h5>
                                                <p class="card-subtitle">Ces informations couvrent la période allant du 1er de ce mois jusqu’à aujourd’hui.</p>
                                            </div>
                                        </div>

                                        <div class="card-body row">
                                            <div class="col-12 col-sm-5 col-md-12 col-lg-5">
                                                <div class="mt-lg-2 mb-3">
                                                    <h2 class="mb-0" id="totalColis">0</h2>
                                                    <p class="mb-0">Total Colis (mois en cours)</p>
                                                </div>

                                                <ul class="p-0 m-0">
                                                    <li class="d-flex gap-4 align-items-center mb-3 pb-1">
                                                        <div class="badge rounded bg-label-success p-1_5">
                                                            <i class="ti ti-circle-dashed-check ti-md"></i>
                                                        </div>
                                                        <div>
                                                            <h6 class="mb-0 text-nowrap">Colis Livrés</h6>
                                                            <small class="text-muted" id="colisLivres">0</small>
                                                        </div>
                                                    </li>

                                                    <li class="d-flex gap-4 align-items-center mb-3 pb-1">
                                                        <div class="badge rounded bg-label-danger p-1_5">
                                                            <i class="ti ti-xbox-x ti-md"></i>
                                                        </div>
                                                        <div>
                                                            <h6 class="mb-0 text-nowrap">Colis Retournés</h6>
                                                            <small class="text-muted" id="colisRetours">0</small>
                                                        </div>
                                                    </li>

                                                    <li class="d-flex gap-4 align-items-center pb-1">
                                                        <button type="button" class="btn btn-outline-success btn-sm w-100" id="btnVoirCadeau">
                                                            🎁 Voir le cadeau de ce mois
                                                        </button>
                                                    </li>
                                                </ul>
                                            </div>

                                            <div class="col-12 col-sm-7 col-md-12 col-lg-7">
                                                <div id="supportTracker"></div>
                                            </div>
                                        </div>

                                        <hr class="my-2" />

                                        <div class="card-body pt-0">
                                            <button type="button" id="btnDemandeCadeau" class="btn btn-primary w-100" disabled aria-disabled="true" title="Le bouton s’activera après le 25 du mois si votre taux de livraison atteint au moins 80%." data-activate-after-day="25" data-min-delivery-rate="80">Demander mon cadeau</button>
                                            <small class="text-muted d-block mt-2">
                                                Le bouton s’active <strong>après le 25</strong> du mois et si votre taux de livraison est
                                                <strong>≥ 80%</strong>.
                                            </small>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-xl-8 col-12">
                                    <div class="card">
                                        <div class="card-header d-flex justify-content-between">
                                            <div>
                                                <h5 class="card-title mb-0">Analyse de Statuts Finaux</h5>
                                            </div>
                                            <div class="dropdown">
                                                <button type="button" class="btn dropdown-toggle px-0" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="ti ti-calendar"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <li><a href="javascript:void(0);" class="Dernieres_Mises_Jour dropdown-item d-flex align-items-center waves-effect">Les 7 derniers jours</a></li>
                                                    <li><a href="javascript:void(0);" class="Dernieres_Mises_Jour dropdown-item d-flex align-items-center waves-effect">Les 15 derniers jours</a></li>
                                                    <li><a href="javascript:void(0);" class="Dernieres_Mises_Jour dropdown-item d-flex align-items-center waves-effect">Les 30 derniers jours</a></li>
                                                    <li>
                                                        <hr class="dropdown-divider">
                                                    </li>
                                                    <li><a href="javascript:void(0);" class="Dernieres_Mises_Jour dropdown-item d-flex align-items-center waves-effect">Les 6 derniers mois</a></li>
                                                    <li><a href="javascript:void(0);" class="Dernieres_Mises_Jour dropdown-item d-flex align-items-center waves-effect">Les 12 derniers mois</a></li>
                                                </ul>
                                            </div>
                                        </div>
                                        <div class="card-body p-2">
                                            <div id="chart" style="max-height:300;"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php if (!empty($Ramassages)) : ?>
                            <div class="app-ecommerce pt-4">
                                <div class="row">
                                    <div class="col-12 col-lg-12">
                                        <div class="card mb-6">
                                            <div class="card-header">
                                                <h5 class="card-tile mb-0">Rammasage En Cour</h5>
                                            </div>
                                            <div class="card-body">
                                                <table id="ListRamassages" class="table table-striped" style="width:100%">
                                                    <thead>
                                                        <tr>
                                                            <th>ramassage Code</th>
                                                            <th>quantite</th>
                                                            <th>ville</th>
                                                            <th>adresse</th>
                                                            <th>statu</th>
                                                            <th>commentaire</th>
                                                            <th>Téléphone</th>
                                                            <th>Action</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($Ramassages as $Ramassage): ?>
                                                            <tr>
                                                                <td><?= $Ramassage['ramassage_id']; ?></td>
                                                                <td><?= $Ramassage['quantite']; ?></td>
                                                                <td><?= $Ramassage['vendeur_ville']; ?></td>
                                                                <td><?= $Ramassage['vendeur_adresse']; ?></td>
                                                                <td>
                                                                    <span
                                                                        class="badge bg-label-<?= $classList[$Ramassage["statu"]] ?> btn change-statu"
                                                                        data-statu="<?= $Ramassage['statu']; ?>"
                                                                        <?php if ($Ramassage['statu'] !== "Ramassé") : ?>
                                                                        onclick="document.getElementById('Ramassage_id').value = '<?= $Ramassage['id']; ?>';"
                                                                        data-bs-target="#change__statu2"
                                                                        data-bs-toggle="modal"
                                                                        <?php endif; ?>
                                                                        data-id="<?= $Ramassage['id']; ?>"><?= $Ramassage["statu"] ?>
                                                                    </span>
                                                                </td>
                                                                <td><?= $Ramassage['commentaire']; ?></td>
                                                                <td>
                                                                    <span
                                                                        class="badge bg-label-primary btn dropdown-toggle hide-arrow"
                                                                        id="dropdownMenuButtonIcon"
                                                                        data-bs-toggle="dropdown"
                                                                        aria-haspopup="true"
                                                                        aria-expanded="false">
                                                                        <i class="ti ti-phone pe-2"></i><?= $Ramassage["vendeur_phone"] ?>
                                                                    </span>
                                                                    <ul class="dropdown-menu" aria-labelledby="dropdownMenuButtonIcon">
                                                                        <li>
                                                                            <a class="dropdown-item d-flex align-items-center" href="tel:<?= $Ramassage["vendeur_phone"] ?>">
                                                                                <i class="ti ti-phone scaleX-n1-rtl"></i> Appeler Par Téléphone
                                                                            </a>
                                                                        </li>
                                                                        <li>
                                                                            <a class="dropdown-item d-flex align-items-center" href="https://wa.me/<?= $Ramassage["vendeur_phone"] ?>">
                                                                                <i class="ti ti-brand-whatsapp scaleX-n1-rtl"></i> Appel Par WhatsApp
                                                                            </a>
                                                                        </li>
                                                                    </ul>
                                                                </td>
                                                                <td>
                                                                    <div class="row">
                                                                        <a href="javascript:void(0);"
                                                                            class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill"
                                                                            data-bs-toggle="modal"
                                                                            data-bs-target="#editUser2"
                                                                            title="Activité d'expédition"
                                                                            data-bs-original-title="Activité d'expédition"
                                                                            data-id="<?= $Ramassage['ramassage_id']; ?>">
                                                                            <i class="ti ti-eye ti-md"></i>
                                                                        </a>
                                                                        <a class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill" href="Detail_Ramassage?id=<?= $Ramassage['id'] ?>" data-bs-toggle="tooltip" title="Détails">
                                                                            <i class="ti ti-info-circle ti-md"></i>
                                                                        </a>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal fade" id="editUser2" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header mb-4">
                                                <h5 class="modal-title" id="modalCenterTitle">Activité d'expédition</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body pt-1">
                                                <ul class="timeline pb-0 mb-0">
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal fade" id="change__statu2" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="modalCenterTitle">Changer le Statut du Colis</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <form id="statusForm2" action="operations/Modifier/Ramassage_Statut" method="POST" enctype="multipart/form-data">
                                            <div class="modal-body">
                                                <input type="hidden" name="id" id="Ramassage_id" />
                                                <div class="row">
                                                    <div class="col-12 col-md-12 mb-2 Form_Div">
                                                        <div class="form-check custom-option custom-option-basic">
                                                            <label class="form-check-label custom-option-content" for="Ramassé">
                                                                <input name="statu" class="form-check-input status-radio" type="radio" value="Ramassé" id="Ramassé" required />
                                                                <span class="custom-option-header">
                                                                    <span class="h6 mb-0">Ramassé</span>
                                                                </span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-6 mb-2 Form_Div">
                                                        <div class="form-check custom-option custom-option-basic">
                                                            <label class="form-check-label custom-option-content" for="Reporté">
                                                                <input name="statu" class="form-check-input status-radio" type="radio" value="Reporté" id="Reporté" required />
                                                                <span class="custom-option-header">
                                                                    <span class="h6 mb-0">Reporté</span>
                                                                </span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-6 mb-2 Form_Div">
                                                        <div class="form-check custom-option custom-option-basic">
                                                            <label class="form-check-label custom-option-content" for="Annulé">
                                                                <input name="statu" class="form-check-input status-radio" type="radio" value="Annulé" id="Annulé" required />
                                                                <span class="custom-option-header">
                                                                    <span class="h6 mb-0">Annulé</span>
                                                                </span>
                                                            </label>
                                                        </div>
                                                    </div>

                                                    <div class="mb-4">
                                                        <label for="formFile" class="form-label">Importer Une Capture d'écran</label>
                                                        <input class="form-control" type="file" name="_file1" id="formFile">
                                                    </div>
                                                    <div>
                                                        <label for="Commentaire" class="form-label">Commentaire</label>
                                                        <textarea class="form-control" name="Commentaire" id="Commentaire" rows="3"></textarea>
                                                    </div>
                                                    <div class="col-12 mb-6" id="dateReporteContainer" style="display: none;">
                                                        <label for="Reporte_Date" class="form-label">Choisissez la date Reportée</label>
                                                        <input type="text" name="Reporte_Date" class="form-control flatpickr-input" placeholder="DD/MM/YYYY" id="Reporte_Date">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Fermer</button>
                                                <button type="submit" class="btn btn-primary">Enregistrer</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <div class="modal fade" id="editUser2" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header mb-4">
                                            <h5 class="modal-title" id="modalCenterTitle">Activité d'expédition</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body pt-1">
                                            <ul class="timeline pb-0 mb-0">
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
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
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/flatpickr/flatpickr.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/apex-charts/apexcharts.js"></script>
    <?php if (!empty($Colis)) : ?>
        <script src="<?= Cdn_URL_ ?>assets/js/ScannerCodes.js"></script>
        <script src="<?= Cdn_URL_ ?>assets/js/Liste_Colis_Req.js"></script>
    <?php endif; ?>
    <script>
        const CDN_URL = "<?= Cdn_URL_ ?>";
    </script>
    <script src="<?= Cdn_URL_ ?>assets/js/loadHistorique.js"></script>
    <script>
        $(document).ready(function() {
            // Fach katsed ay modal smiytha editUser2 (wakha m3awdin), kan-khwiw l'input
            $(document).on('hidden.bs.modal', '[id="editUser2"]', function() {
                $('#Ramassage_id').val('');
            });
        });
        // ------------------------- Aujourd'hui Cards -------------------------
        function loadStats(url, map) {
            $.ajax({
                url: url,
                type: "GET",
                dataType: "json",
                success: function(response) {
                    if (!response.error) {
                        for (const key in map) {
                            if (response[key] !== undefined) {
                                $(map[key].selector).text(response[key] + (map[key].suffix || ""));
                            }
                        }
                    }
                },
                error: function() {
                    console.log("Erreur lors du chargement des statistiques depuis " + url);
                }
            });
        }
        // ------------------------- Total Cards -------------------------
        $(document).ready(function() {
            // API ديال colis
            loadStats("operations/Get/get_colis_stats.php", {
                total_colis: {
                    selector: ".total-colis-count",
                    suffix: " Colis"
                },
                total_livre: {
                    selector: ".total-livre-count",
                    suffix: " Colis"
                },
                total_annule: {
                    selector: ".total-annule-count",
                    suffix: " Colis"
                },
                total_revenu: {
                    selector: ".Aujourdhui-Revenu-count",
                    suffix: " Dh"
                },
            });

            // API ديال bon
            loadStats("operations/Get/get_bon_stats.php", {
                total_colis: {
                    selector: ".All-total-Colis-count",
                    suffix: " Colis"
                },
                total_colis_livre: {
                    selector: ".All-total-Colis-Livre-count",
                    suffix: " Colis"
                },
                total_colis_annule: {
                    selector: ".All-total-Colis-annule-count",
                    suffix: " Colis"
                },
            });

            // إعادة التحديث كل 30 ثانية
            setInterval(function() {
                loadStats("operations/Get/get_colis_stats.php", {
                    total_colis: {
                        selector: ".total-colis-count",
                        suffix: " Colis"
                    },
                    total_livre: {
                        selector: ".total-livre-count",
                        suffix: " Colis"
                    },
                    total_annule: {
                        selector: ".total-annule-count",
                        suffix: " Colis"
                    },
                    total_revenu: {
                        selector: ".Aujourdhui-Revenu-count",
                        suffix: " Dh"
                    },
                });

                loadStats("operations/Get/get_bon_stats.php", {
                    total_colis: {
                        selector: ".All-total-Colis-count",
                        suffix: " Colis"
                    },
                    total_colis_livre: {
                        selector: ".All-total-Colis-Livre-count",
                        suffix: " Colis"
                    },
                    total_colis_annule: {
                        selector: ".All-total-Colis-annule-count",
                        suffix: " Colis"
                    },
                });
            }, 30000);
        });
        // ------------------------- Taux de Livraison -------------------------
        let supportTrackerChart;

        function initSupportTracker() {
            const cardColor = isDarkStyle ? config.colors_dark.cardColor : config.colors.cardColor,
                labelColor = isDarkStyle ? config.colors_dark.textMuted : config.colors.textMuted,
                headingColor = isDarkStyle ? config.colors_dark.headingColor : config.colors.headingColor;

            const supportTrackerEl = document.querySelector('#supportTracker');
            const supportTrackerOptions = {
                series: [0], // نبدأ بصفر
                labels: ['Taux de Livraison'],
                chart: {
                    height: 360,
                    type: 'radialBar'
                },
                plotOptions: {
                    radialBar: {
                        offsetY: 10,
                        startAngle: -140,
                        endAngle: 220,
                        hollow: {
                            size: '65%'
                        },
                        track: {
                            background: cardColor,
                            strokeWidth: '100%'
                        },
                        dataLabels: {
                            name: {
                                offsetY: -20,
                                color: labelColor,
                                fontSize: '13px',
                                fontWeight: '400',
                                fontFamily: 'Public Sans'
                            },
                            value: {
                                offsetY: 10,
                                color: headingColor,
                                fontSize: '38px',
                                fontWeight: '400',
                                fontFamily: 'Public Sans'
                            }
                        }
                    }
                },
                colors: [({
                    value
                }) => {
                    if (value < 50) return "#ff0000";
                    if (value < 80) return "#f3571a";
                    return "#1a8f8c";
                }],
                stroke: {
                    dashArray: 10
                },
                grid: {
                    padding: {
                        top: -20,
                        bottom: 5
                    }
                }
            };

            if (supportTrackerEl) {
                supportTrackerChart = new ApexCharts(supportTrackerEl, supportTrackerOptions);
                supportTrackerChart.render();
            }
        }

        function loadLivreurStats() {
            $.ajax({
                url: "operations/Get/get_gift_stats.php",
                type: "GET",
                dataType: "json",
                success: function(response) {
                    if (!response.error) {
                        let livres = parseInt(response.colis_livres);
                        let retours = parseInt(response.colis_retours);
                        let total = livres + retours;

                        $("#colisLivres").text(livres);
                        $("#colisRetours").text(retours);
                        $("#totalColis").text(total);

                        // حساب taux livraison
                        let taux = total > 0 ? ((livres / total) * 100).toFixed(1) : 0;

                        // تحديث chart بلا ما نعاود نرندر
                        if (supportTrackerChart) {
                            supportTrackerChart.updateSeries([taux]);
                        }
                    } else {
                        console.error("Erreur:", response.error);
                    }
                },
                error: function(xhr, status, error) {
                    console.error("AJAX error:", error);
                }
            });
        }
        $(document).ready(function() {
            initSupportTracker();
            loadLivreurStats();
        });
        // ------------------------- Analyse de Statuts Finaux -------------------------

        const chartElement = document.querySelector("#chart");

        const createChartOptions = () => ({
            series: ["Livré", "Annulé", "Refusés"].map(name => ({
                name,
                data: []
            })),
            chart: {
                type: 'area',
                height: 350,
                zoom: {
                    enabled: false
                },
                toolbar: {
                    show: false
                }
            },
            colors: ['#1a8f8c', '#f02', '#7f74f1'],
            dataLabels: {
                enabled: false
            },
            stroke: {
                width: 2,
                curve: 'smooth'
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.4,
                    opacityTo: 0.05,
                    stops: [0, 90, 100]
                }
            },
            legend: {
                position: 'top',
                horizontalAlign: 'left'
            },
            xaxis: {
                categories: []
            },
            tooltip: {
                shared: true,
                intersect: false
            }
        });

        const chart = new ApexCharts(chartElement, createChartOptions());
        chart.render();

        function updateChart(days = 365) {
            fetch(`operations/Get/Chart_Data.php?days=${days}`)
                .then(res => res.json())
                .then(data => {
                    chart.updateOptions({
                        series: [{
                                name: "Livré",
                                data: data.Livre_data
                            },
                            {
                                name: "Annulé",
                                data: data.Annule_data
                            },
                            {
                                name: "Verification",
                                data: data.verification_data
                            }
                        ],
                        xaxis: {
                            categories: data.dates
                        }
                    });
                })
                .catch(err => console.error("Erreur lors du chargement du graphique:", err));
        }

        function getDaysFromLabel(label) {
            if (label.includes("15")) return 15;
            if (label.includes("30")) return 30;
            if (label.includes("6")) return 180;
            if (label.includes("12")) return 365;
            return 7;
        }

        function setupChartDateFilter() {
            document.querySelectorAll('.Dernieres_Mises_Jour').forEach(item => {
                item.addEventListener('click', () => {
                    const days = getDaysFromLabel(item.textContent.trim());
                    updateChart(days);
                });
            });
        }
        document.addEventListener("DOMContentLoaded", () => {
            updateChart(7);
            setupChartDateFilter();
        });
        <?php if (!empty($Ramassages)) : ?>
            $(document).ready(function() {
                // Initialiser DataTables (Client-Side)
                var dt_ajax_table = $("#ListRamassages");
                if (dt_ajax_table.length) {
                    var dt_ajax = dt_ajax_table.DataTable({
                        order: [
                            [7, "desc"] // Tri b 'Dernière action' fi blast 'Action'
                        ],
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
                            }
                        },
                    });
                }
            });
        <?php endif; ?>
        <?php if (!empty($Colis)) : ?>
            $(document).ready(function() {
                var dt_ajax_table = $("#ListArticles");

                // Vérifier si DataTables deja initialisé
                if (dt_ajax_table.length && !$.fn.DataTable.isDataTable("#ListArticles")) {
                    dt_ajax_table.DataTable({
                        order: [
                            [7, "desc"]
                        ],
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
                            }
                        },
                    });
                }
            });
        <?php endif; ?>

    </script>
    <script defer src="<?= Cdn_URL_ ?>assets/js/admin-parcel-status.js"></script>
</body>

</html>