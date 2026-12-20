<?php
require "Config/config.php";
require 'operations/verify.php';

if (valimexManagedAccess('courier')) {
    $workspaceRole = 'courier';
    $workspaceTitle = 'Détail du colis';
    $managedSection = 'parcels';
    $workspaceView = __DIR__ . '/../Config/Managed_Portal_View.php';
    require __DIR__ . '/../Config/Portal_Workspace.php';
    exit;
}

// session_start();
// if (!isset($_SESSION['livreur_id'])) { header("Location: login"); exit(); }

if (!isset($_GET["id"]) || empty($_GET["id"])) {
    header("Location: expeditions");
    exit();
}

$search_id = $_GET["id"];

try {
    // 1. Récupérer le colis depuis table expeditions
    $stmt = $pdo->prepare("SELECT * FROM active_expeditions WHERE (id = ? OR tracking_code = ?) AND livreur_id = ? LIMIT 1");
    $stmt->execute([$search_id, $search_id, $user_id]);
    $Colis = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$Colis) {
        header("Location: expeditions");
        exit();
    }

    // 2. Récupérer l'historique (SELECT * pour éviter erreur colonne)
    $Historiques = parcelTrackingTimeline($pdo, $Colis, true);

} catch (PDOException $e) {
    http_response_code(500);
    exit(valimexSafeError($e));
}

// Mapping couleurs statut
$classList = [
    'Brouillon' => 'secondary',
    'En Attente' => 'warning',
    'Entrepote' => 'info',
    'Injoignable' => 'danger',
    'En Cours de Livraison' => 'primary',
    'Livré' => 'success',
    'Refusé' => 'danger',
    'Retourné' => 'dark',
    'En Modification' => 'warning'
];

// --- RÉCUPÉRATION SÉCURISÉE DES DONNÉES ---
$tracking_code = $Colis['tracking_code'] ?? $Colis['id'] ?? 'N/A';
$statut        = $Colis['statut'] ?? 'Inconnu';
$statut_paiement = $Colis['statut_paiement'] ?? 'Non Payé';

$statusClass   = $classList[$statut] ?? 'secondary';
$paymentClass  = ($statut_paiement == "Payé") ? "success" : (($statut_paiement == "Non Payé") ? "danger" : "warning");

// Dates
$creation_date    = !empty($Colis['creation_date']) ? date('d/m/Y à H:i', strtotime($Colis['creation_date'])) : 'N/A';
$date_expedition  = !empty($Colis['date_expedition']) ? date('d/m/Y à H:i', strtotime($Colis['date_expedition'])) : null;
$date_livraison   = !empty($Colis['date_livraison']) ? date('d/m/Y à H:i', strtotime($Colis['date_livraison'])) : null;

// Client
$client_name     = htmlspecialchars($Colis['client_name'] ?? 'Inconnu');
$client_phone    = $Colis['client_phone'] ?? '';
$client_ville    = htmlspecialchars($Colis['client_ville'] ?? '');
$client_quartier = htmlspecialchars($Colis['client_quartier'] ?? '');
$client_adresse  = htmlspecialchars($Colis['client_adresse'] ?? '');

// Produit
$title      = htmlspecialchars($Colis['title'] ?? 'Produit');
$quantites  = intval($Colis['quantites'] ?? 1);
$photo      = $Colis['photo'] ?? 'product.png';
$prix       = floatval($Colis['prix'] ?? 0);
$tarif      = floatval($Colis['tarif'] ?? 0);
$commentaire= htmlspecialchars($Colis['commentaire'] ?? '');

// Flags (tinyint -> Oui/Non)
$fragile  = !empty($Colis['is_fragile']) ? 'Oui' : 'Non';
$ouvrable = !empty($Colis['is_ouvrable']) ? 'Oui' : 'Non';
$echange  = !empty($Colis['is_echange']) ? 'Oui' : 'Non';
$essayage = !empty($Colis['is_essayage']) ? 'Oui' : 'Non';

// Financier
$total_encaisser = $prix + $tarif;
$frais_retour    = floatval($Colis['frais_retour'] ?? 0);

// Vendeur / Hub
$vendeur_name = htmlspecialchars($Colis['vendeur_name'] ?? 'N/A');
$vendeur_phone= $Colis['vendeur_phone'] ?? '';
$hub_name     = htmlspecialchars($Colis['hub_name'] ?? 'Non assigné');

// WhatsApp
$phone_whatsapp = preg_replace('/[^0-9]/', '', $client_phone);
if (strpos($phone_whatsapp, '0') === 0) {
    $phone_whatsapp = '212' . substr($phone_whatsapp, 1);
}
$msg_whatsapp = urlencode("Salam " . ($Colis['client_name'] ?? '') . ", ana livreur dial VALIMEX. Ghadi nwsel lik daba b commande : " . $tracking_code);

// Google Maps
$adresse_maps = urlencode(trim($client_adresse . ', ' . $client_quartier . ', ' . $client_ville));

// Livreur ID pour actions
$livreur_id = $_SESSION['livreur_id'] ?? 0;
?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Détail Colis - <?= $tracking_code ?> — VALIMEX</title>
    <?php require_once __DIR__ . '/../Config/Favicon_Head.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/flag-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.css" />
    
    <style>
        @media (max-width: 991.98px) {
            .client-phone-btn { font-size: 1.1rem !important; padding: 0.75rem !important; }
            .mobile-card-body { padding: 1rem !important; }
            .timeline-item { padding-left: 1.5rem !important; }
            .sticky-mobile-header {
                position: sticky; top: 0; z-index: 1020;
                background: var(--admin-panel); border-bottom: 1px solid var(--admin-line);
            }
        }
        .total-box {
            background: linear-gradient(135deg, #696cff 0%, #5f61e6 100%);
            color: white; border-radius: 0.5rem; padding: 1.25rem;
        }
        .action-btn-lg { padding: 0.75rem 1.5rem; font-weight: 600; }
        .info-row {
            display: flex; justify-content: space-between;
            padding: 0.5rem 0; border-bottom: 1px solid #f0f0f0;
        }
        .info-row:last-child { border-bottom: none; }
        .flag-badge { font-size: 0.8rem; padding: 0.35em 0.65em; }
    </style>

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
                        
                        <!-- MOBILE STICKY HEADER -->
                        <div class="sticky-mobile-header mb-3 d-lg-none py-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="mb-0 fw-bold"><?= $tracking_code ?></h5>
                                    <small class="text-muted"><?= $creation_date ?></small>
                                </div>
                                <div class="text-end">
                                    <?= parcelStatusBadge($Colis['status_code'], $statut, 'mb-1 d-block') ?>
                                    <span class="badge bg-label-<?= $paymentClass ?>"><?= $statut_paiement ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- DESKTOP HEADER -->
                        <div class="d-none d-lg-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 row-gap-4">
                            <div class="d-flex flex-column justify-content-center">
                                <div class="mb-1">
                                    <span class="h4 fw-bold">Colis : <?= $tracking_code ?></span>
                                    <?= parcelStatusBadge($Colis['status_code'], $statut, 'me-1 ms-2 fs-6') ?>
                                    <span class="badge bg-label-<?= $paymentClass ?> fs-6"><?= $statut_paiement ?></span>
                                </div>
                                <p class="mb-0 text-muted"><i class="ti ti-calendar me-1"></i>Créé le <?= $creation_date ?></p>
                            </div>
                        </div>

                        <div class="row g-3">
                            <!-- COLONNE GAUCHE -->
                            <div class="col-12 col-lg-8">
                                
                                <!-- CARTE CLIENT (PRIORITAIRE) -->
                                <div class="card mb-3 border-primary border shadow-sm">
                                    <div class="card-header bg-label-primary">
                                        <h5 class="card-title m-0 text-white"><i class="ti ti-user me-2"></i>Client</h5>
                                    </div>
                                    <div class="card-body mobile-card-body">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="avatar avatar-lg me-3">
                                                <span class="avatar-initial rounded-circle bg-primary"><i class="ti ti-user ti-2x"></i></span>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h5 class="mb-0 fw-bold"><?= $client_name ?></h5>
                                                <span class="text-muted"><i class="ti ti-map-pin me-1"></i><?= $client_ville ?> - <?= $client_quartier ?></span>
                                            </div>
                                        </div>
                                        
                                        <!-- Téléphone (GRAND & CLIQUABLE) -->
                                        <?php if (!empty($client_phone)): ?>
                                        <div class="mb-3">
                                            <a href="tel:<?= $client_phone ?>" class="btn btn-success w-100 client-phone-btn action-btn-lg d-flex align-items-center justify-content-center gap-2">
                                                <i class="ti ti-phone-call ti-lg"></i>
                                                <span><?= $client_phone ?></span>
                                                <span class="badge bg-white text-success ms-2">Appeler</span>
                                            </a>
                                        </div>
                                        <?php endif; ?>

                                        <!-- WhatsApp + Maps (Desktop) -->
                                        <div class="row g-2 mb-3 d-none d-lg-flex">
                                            <?php if (!empty($phone_whatsapp)): ?>
                                            <div class="col-6">
                                                <a href="https://wa.me/<?= $phone_whatsapp ?>?text=<?= $msg_whatsapp ?>" target="_blank" class="btn btn-outline-success w-100">
                                                    <i class="ti ti-brand-whatsapp me-1"></i>WhatsApp
                                                </a>
                                            </div>
                                            <?php endif; ?>
                                            <?php if (!empty($adresse_maps)): ?>
                                            <div class="col-6">
                                                <a href="https://www.google.com/maps/search/?api=1&query=<?= $adresse_maps ?>" target="_blank" class="btn btn-outline-info w-100">
                                                    <i class="ti ti-map-pin me-1"></i>Google Maps
                                                </a>
                                            </div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Adresse -->
                                        <div class="bg-light rounded p-3">
                                            <div class="d-flex justify-content-between align-items-start mb-1">
                                                <small class="text-muted fw-semibold">ADRESSE DE LIVRAISON</small>
                                                <button class="btn btn-icon btn-xs btn-text-secondary" onclick="copyAddress()" title="Copier"><i class="ti ti-copy"></i></button>
                                            </div>
                                            <p class="mb-1 fw-semibold" id="clientAddress">
                                                <?= nl2br($client_adresse) ?><br>
                                                <span class="text-muted"><?= $client_quartier ?>, <?= $client_ville ?></span>
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <!-- CARTE PRODUIT -->
                                <div class="card mb-3">
                                    <div class="card-header">
                                        <h5 class="card-title m-0"><i class="ti ti-package me-2"></i>Produit à livrer</h5>
                                    </div>
                                    <div class="card-body mobile-card-body">
                                        <div class="d-flex gap-3">
                                            <div class="flex-shrink-0">
                                                <img src="<?= Cdn_URL_ ?>doc/Articles/<?= $photo ?>" alt="<?= $title ?>" class="rounded-2" style="width: 80px; height: 80px; object-fit: cover;">
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1 fw-bold"><?= $title ?></h6>
                                                <div class="d-flex flex-wrap gap-2 mb-2">
                                                    <?php if(!empty($Colis['is_fragile'])): ?><span class="badge bg-label-warning flag-badge"><i class="ti ti-alert-triangle me-1"></i>Fragile</span><?php endif; ?>
                                                    <?php if(!empty($Colis['is_ouvrable'])): ?><span class="badge bg-label-info flag-badge"><i class="ti ti-box me-1"></i>Ouvrable</span><?php endif; ?>
                                                    <?php if(!empty($Colis['is_echange'])): ?><span class="badge bg-label-primary flag-badge"><i class="ti ti-exchange me-1"></i>Échange</span><?php endif; ?>
                                                    <?php if(!empty($Colis['is_essayage'])): ?><span class="badge bg-label-success flag-badge"><i class="ti ti-shirt me-1"></i>Essayage</span><?php endif; ?>
                                                </div>
                                                <div class="row g-2 text-muted small">
                                                    <div class="col-6"><i class="ti ti-hash me-1"></i>Qté : <b><?= $quantites ?></b></div>
                                                    <div class="col-6"><i class="ti ti-currency-dirham me-1"></i>Prix : <b><?= number_format($prix, 2) ?> Dh</b></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- CARTE FINANCIÈRE -->
                                <div class="card mb-3">
                                    <div class="card-header">
                                        <h5 class="card-title m-0"><i class="ti ti-cash me-2"></i>Détails financiers</h5>
                                    </div>
                                    <div class="card-body mobile-card-body">
                                        <div class="info-row"><span class="text-muted">Prix du produit</span><span class="fw-semibold"><?= number_format($prix, 2) ?> Dh</span></div>
                                        <div class="info-row"><span class="text-muted">Tarif de livraison</span><span class="fw-semibold"><?= number_format($tarif, 2) ?> Dh</span></div>
                                        <div class="info-row"><span class="text-muted">Frais retour</span><span class="fw-semibold text-danger"><?= number_format($frais_retour, 2) ?> Dh</span></div>
                                        <hr class="my-2">
                                        <div class="total-box d-flex justify-content-between align-items-center mt-3">
                                            <div>
                                                <div class="small opacity-75">TOTAL À ENCAISSER</div>
                                                <div class="h3 mb-0 fw-bold"><?= number_format($total_encaisser, 2) ?> Dh</div>
                                            </div>
                                            <i class="ti ti-cash-banknote ti-2x opacity-50"></i>
                                        </div>
                                        <div class="mt-2 text-center">
                                            <span class="badge bg-<?= $paymentClass ?> bg-glow fs-6 px-3 py-2"><i class="ti ti-wallet me-1"></i><?= $statut_paiement ?></span>
                                        </div>
                                    </div>
                                </div>

                                <!-- COMMENTAIRE -->
                                <?php if(!empty($commentaire)): ?>
                                <div class="card mb-3 border-warning border">
                                    <div class="card-header bg-label-warning">
                                        <h5 class="card-title m-0 text-white"><i class="ti ti-notes me-2"></i>Instructions spéciales</h5>
                                    </div>
                                    <div class="card-body mobile-card-body">
                                        <p class="mb-0 fw-semibold text-warning"><?= nl2br($commentaire) ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <!-- VENDEUR (Desktop) -->
                                <div class="card mb-3 d-none d-lg-block">
                                    <div class="card-header">
                                        <h5 class="card-title m-0"><i class="ti ti-building-store me-2"></i>Vendeur</h5>
                                    </div>
                                    <div class="card-body mobile-card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-1"><?= $vendeur_name ?></h6>
                                                <small class="text-muted"><?= $vendeur_phone ?></small>
                                            </div>
                                            <?php if (!empty($vendeur_phone)): ?>
                                            <a href="tel:<?= $vendeur_phone ?>" class="btn btn-sm btn-icon btn-outline-primary"><i class="ti ti-phone"></i></a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- TIMELINE / HISTORIQUE -->
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title m-0"><i class="ti ti-history me-2"></i>Historique des statuts</h5>
                                    </div>
                                    <div class="card-body mobile-card-body">
                                        <ul class="timeline mb-0 pb-0">
                                            <?php 
                                            if (!empty($Historiques)):
                                                foreach ($Historiques as $index => $Historique) : 
                                                    $h_statut = $Historique['statu'] ?? $Historique['statut'] ?? 'Inconnu';
                                                    $hStatusClass = $classList[$h_statut] ?? 'secondary';
                                                    $h_action_par = htmlspecialchars($Historique['action_par'] ?? 'Système');
                                                    $h_date = $Historique['date_text'] ?? $Historique['date'] ?? $Historique['created_at'] ?? $Historique['operation_date'] ?? 'N/A';
                                                    $h_commentaire = htmlspecialchars($Historique['commentaire'] ?? '');
                                                    $h_fille = $Historique['fille'] ?? '';
                                                    $isLast = ($index === 0);
                                            ?>
                                                <li class="timeline-item timeline-item-transparent <?= $isLast ? 'border-primary' : '' ?>">
                                                    <span class="timeline-point timeline-point-<?= $isLast ? 'primary' : 'secondary' ?>"></span>
                                                    <div class="timeline-event">
                                                        <div class="timeline-header mb-1">
                                                            <h6 class="mb-0"><?= parcelStatusBadge($Historique['status_code'], $h_statut) ?></h6>
                                                            <small class="text-muted"><i class="ti ti-alarm me-1"></i><?= $h_date ?></small>
                                                        </div>
                                                        <p class="mb-0 small text-muted">Par <b><?= $h_action_par ?></b></p>
                                                        <p class="mb-0"><?= parcelText($Historique['description']) ?></p>
                                                        <small class="text-muted"><?= parcelText(implode(' · ', array_filter([
                                                            $Historique['location'], $Historique['pickup_ref'] ?? null, $Historique['receipt_ref'] ?? null,
                                                            $Historique['dispatch_ref'] ?? null, $Historique['return_ref'] ?? null,
                                                        ]))) ?></small>
                                                        <?php if (!empty($h_commentaire)) : ?>
                                                            <p class="mt-1 mb-0 small"><?= $h_commentaire ?></p>
                                                        <?php endif; ?>
                                                        <?php if (!empty($h_fille)) : ?>
                                                            <div class="mt-2" style="max-width: 200px;">
                                                                <a href="<?= Cdn_URL_ ?>Storage/historique/<?= rawurlencode(basename($h_fille)) ?>" target="_blank" rel="noopener">
                                                                    <img class="d-block w-100 rounded" src="<?= Cdn_URL_ ?>Storage/historique/<?= rawurlencode(basename($h_fille)) ?>" alt="Pièce jointe">
                                                                </a>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </li>
                                            <?php 
                                                endforeach;
                                            else:
                                            ?>
                                                <li class="timeline-item timeline-item-transparent">
                                                    <span class="timeline-point timeline-point-secondary"></span>
                                                    <div class="timeline-event">
                                                        <p class="text-muted mb-0">Aucun historique disponible</p>
                                                    </div>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- COLONNE DROITE -->
                            <div class="col-12 col-lg-4">
                                
                                <!-- ACTIONS RAPIDES (Desktop) -->
                                <div class="card mb-3 d-none d-lg-block">
                                    <div class="card-header">
                                        <h5 class="card-title m-0"><i class="ti ti-bolt me-2"></i>Actions rapides</h5>
                                    </div>
                                    <div class="card-body d-grid gap-2">
                                        <?php if (!empty($client_phone)): ?>
                                        <a href="tel:<?= $client_phone ?>" class="btn btn-success action-btn-lg"><i class="ti ti-phone-call me-2"></i>Appeler le client</a>
                                        <?php endif; ?>
                                        <?php if (!empty($phone_whatsapp)): ?>
                                        <a href="https://wa.me/<?= $phone_whatsapp ?>?text=<?= $msg_whatsapp ?>" target="_blank" class="btn btn-success action-btn-lg" style="background-color: #25D366; border-color: #25D366;"><i class="ti ti-brand-whatsapp me-2"></i>WhatsApp</a>
                                        <?php endif; ?>
                                        <?php if (!empty($adresse_maps)): ?>
                                        <a href="https://www.google.com/maps/search/?api=1&query=<?= $adresse_maps ?>" target="_blank" class="btn btn-info action-btn-lg"><i class="ti ti-map-pin me-2"></i>Ouvrir Maps</a>
                                        <?php endif; ?>
                                        <hr class="my-1">
                                        <!-- <button class="btn btn-primary action-btn-lg" onclick="updateStatus('Livré')"><i class="ti ti-check me-2"></i>Marquer Livré</button>
                                        <button class="btn btn-warning action-btn-lg" onclick="updateStatus('Injoignable')"><i class="ti ti-phone-off me-2"></i>Injoignable</button>
                                        <button class="btn btn-danger action-btn-lg" onclick="updateStatus('Refusé')"><i class="ti ti-x me-2"></i>Marquer Refusé</button> -->
                                    </div>
                                </div>

                                <!-- INFOS LIVRAISON -->
                                <div class="card mb-3">
                                    <div class="card-header">
                                        <h5 class="card-title m-0"><i class="ti ti-truck-delivery me-2"></i>Infos livraison</h5>
                                    </div>
                                    <div class="card-body mobile-card-body">
                                        <div class="info-row"><span class="text-muted">Hub</span><span class="fw-semibold"><?= $hub_name ?></span></div>
                                        <div class="info-row"><span class="text-muted">Zone ramassage</span><span class="fw-semibold">ID : <?= $Colis['zone_ramassage_id'] ?? '-' ?></span></div>
                                        <div class="info-row"><span class="text-muted">Zone livraison</span><span class="fw-semibold">ID : <?= $Colis['zone_livraison_id'] ?? '-' ?></span></div>
                                        <div class="info-row"><span class="text-muted">Date expédition</span><span class="fw-semibold"><?= $date_expedition ?: '-' ?></span></div>
                                        <div class="info-row"><span class="text-muted">Date livraison</span><span class="fw-semibold"><?= $date_livraison ?: 'En attente' ?></span></div>
                                    </div>
                                </div>

                                <!-- BONS ASSOCIÉS -->
                                <div class="card mb-3">
                                    <div class="card-header">
                                        <h5 class="card-title m-0"><i class="ti ti-file-invoice me-2"></i>Bons associés</h5>
                                    </div>
                                    <div class="card-body mobile-card-body">
                                        <?php 
                                        $hasBon = false;
                                        if(!empty($Colis['bon_reception_ref'])): $hasBon = true; ?>
                                            <div class="info-row"><span class="text-muted">Bon Réception</span><span class="badge bg-label-info"><?= $Colis['bon_reception_ref'] ?></span></div>
                                        <?php endif; ?>
                                        <?php if(!empty($Colis['bon_distribution_ref'])): $hasBon = true; ?>
                                            <div class="info-row"><span class="text-muted">Bon Distribution</span><span class="badge bg-label-primary"><?= $Colis['bon_distribution_ref'] ?></span></div>
                                        <?php endif; ?>
                                        <?php if(!empty($Colis['bon_envoi_ref'])): $hasBon = true; ?>
                                            <div class="info-row"><span class="text-muted">Bon Envoi</span><span class="badge bg-label-success"><?= $Colis['bon_envoi_ref'] ?></span></div>
                                        <?php endif; ?>
                                        <?php if(!$hasBon): ?>
                                            <p class="text-muted mb-0 text-center">Aucun bon associé</p>
                                        <?php endif; ?>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>

                    <!-- BARRE FIXE MOBILE (BOTTOM) -->
                    <div class="d-lg-none fixed-bottom bg-white border-top p-2 shadow-lg" style="z-index: 1030;">
                        <div class="container-fluid">
                            <div class="row g-2">
                                <?php if (!empty($client_phone)): ?>
                                <div class="col-4">
                                    <a href="tel:<?= $client_phone ?>" class="btn btn-success w-100 h-100 d-flex flex-column align-items-center justify-content-center py-2">
                                        <i class="ti ti-phone-call mb-1"></i><small style="font-size: 0.7rem;">Appeler</small>
                                    </a>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($phone_whatsapp)): ?>
                                <div class="col-4">
                                    <a href="https://wa.me/<?= $phone_whatsapp ?>?text=<?= $msg_whatsapp ?>" target="_blank" class="btn w-100 h-100 d-flex flex-column align-items-center justify-content-center py-2" style="background-color: #25D366; color: white;">
                                        <i class="ti ti-brand-whatsapp mb-1"></i><small style="font-size: 0.7rem;">WhatsApp</small>
                                    </a>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($adresse_maps)): ?>
                                <div class="col-4">
                                    <a href="https://www.google.com/maps/search/?api=1&query=<?= $adresse_maps ?>" target="_blank" class="btn btn-info w-100 h-100 d-flex flex-column align-items-center justify-content-center py-2">
                                        <i class="ti ti-map-pin mb-1"></i><small style="font-size: 0.7rem;">Maps</small>
                                    </a>
                                </div>
                                <?php endif; ?>
                                
                            </div>
                        </div>
                    </div>
                    <div class="d-lg-none" style="height: 80px;"></div>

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
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.js"></script>

    <script>
        function copyAddress() {
            const address = `<?= $client_name ?>\n<?= $client_phone ?>\n<?= $client_adresse ?>\n<?= $client_quartier ?>, <?= $client_ville ?>`;
            navigator.clipboard.writeText(address).then(() => {
                Swal.fire({ icon: 'success', title: 'Adresse copiée !', timer: 1500, showConfirmButton: false });
            });
        }

        function updateStatus(status) {
            let text = '', btn = '', color = '';
            if(status === 'Livré') { text = 'Confirmer la livraison ?'; btn = 'Oui, livré'; color = '#28a745'; }
            else if(status === 'Refusé') { text = 'Le client a refusé ?'; btn = 'Oui, refusé'; color = '#dc3545'; }
            else if(status === 'Injoignable') { text = 'Client injoignable ?'; btn = 'Oui'; color = '#ffc107'; }

            Swal.fire({
                title: text, icon: 'question', showCancelButton: true,
                confirmButtonText: btn, cancelButtonText: 'Annuler', confirmButtonColor: color
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: 'operations/update_status.php',
                        method: 'POST',
                        data: { colis_id: '<?= $tracking_code ?>', status: status, livreur_id: '<?= $livreur_id ?>' },
                        success: function() {
                            Swal.fire({ icon: 'success', title: 'Statut mis à jour !', timer: 1500, showConfirmButton: false })
                            .then(() => location.reload());
                        },
                        error: function() {
                            Swal.fire({ icon: 'error', title: 'Erreur', text: 'Mise à jour impossible' });
                        }
                    });
                }
            });
        }
    </script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
</body>
</html>
