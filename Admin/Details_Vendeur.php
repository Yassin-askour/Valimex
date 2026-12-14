<?php
include "Config/config.php";
require 'operations/verify.php';

// Verification dyal l'ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: vendeurs.php');
    exit;
}

$id = intval($_GET['id']);
$stmt = $pdo->prepare("SELECT * FROM vendeurs WHERE id = ?");
$stmt->execute([$id]);
$vendeur = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$vendeur) {
    header('Location: vendeurs.php');
    exit;
}

// Les fonctions sghar bash n9addo l'affichage dyal les statuts
function getStatusBadge($status) {
    $badges = [
        'actif' => 'success', 'non_verifie' => 'secondary', 'suspendu' => 'warning', 'bloque' => 'danger',
        'verifie' => 'success', 'rejete' => 'danger'
    ];
    $color = $badges[$status] ?? 'primary';
    return '<span class="badge bg-label-' . $color . '">' . ucfirst(htmlspecialchars($status)) . '</span>';
}
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VALIMEX | Détails Vendeur : <?= htmlspecialchars($vendeur['code_vendeur']) ?></title>
    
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
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/flatpickr/flatpickr.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    
    <style>
        .stat-box { transition: all 0.3s; }
        .stat-box:hover { transform: translateY(-3px); box-shadow: 0 .25rem 1rem rgba(161, 172, 184, .45); }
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
                            <h4 class="py-3 mb-0">
                                <span class="text-muted fw-light"></span> Profil de <?= htmlspecialchars($vendeur['nom_store']) ?>
                            </h4>
                            <div class="admin-heading-actions">
                                <a href="modifier_vendeur.php?id=<?= $vendeur['id'] ?>" class="btn btn-primary">
                                    <i class="ti ti-pencil me-1"></i> Modifier
                                </a>
                                <a href="vendeurs.php" class="btn btn-label-secondary">
                                    <i class="ti ti-arrow-left me-1"></i> Retour
                                </a>
                            </div>
                        </div>

                        <div class="row">
                            
                            <div class="col-md-8">
                                
                                <div class="card mb-4">
                                    <div class="card-body">
                                        <div class="d-flex align-items-start align-items-sm-center flex-wrap flex-sm-nowrap gap-3">
                                            <?php 
                                                $imgProfile = !empty($vendeur['image_profil']) ? htmlspecialchars($vendeur['image_profil']) : 'default_avatar.png';
                                            ?>
                                            <img src="<?= Cdn_URL_ ?>doc/avatars/<?= $imgProfile ?>" alt="user-avatar" class="d-block w-px-100 h-px-100 rounded-circle" style="object-fit: cover;" />
                                            <div class="w-100 text-break">
                                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                                    <h4 class="mb-0"><?= htmlspecialchars($vendeur['nom_complet']) ?></h4>
                                                    <?= getStatusBadge($vendeur['statut_compte']) ?>
                                                </div>
                                                <div class="d-flex align-items-center flex-wrap gap-3 mb-2">
                                                    <span class="d-flex align-items-center"><i class="ti ti-building-store me-1"></i> <?= htmlspecialchars($vendeur['nom_store']) ?></span>
                                                    <span class="d-flex align-items-center"><i class="ti ti-id me-1"></i> <?= htmlspecialchars($vendeur['code_vendeur']) ?></span>
                                                    <span class="d-flex align-items-center badge bg-label-info"><i class="ti ti-briefcase me-1"></i> <?= ucfirst(htmlspecialchars($vendeur['type_vendeur'])) ?></span>
                                                </div>
                                                <small class="text-muted">Inscrit le : <?= date('d M Y à H:i', strtotime($vendeur['created_at'])) ?></small>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="card mb-4">
                                    <div class="card-header border-bottom">
                                        <h5 class="card-title mb-0">Informations & Contact</h5>
                                    </div>
                                    <div class="card-body pt-3">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <span class="text-muted d-block fw-medium mb-1">Email</span>
                                                <span class="d-flex align-items-center"><i class="ti ti-mail text-primary me-2"></i> <?= htmlspecialchars($vendeur['email']) ?></span>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <span class="text-muted d-block fw-medium mb-1">Téléphone</span>
                                                <span class="d-flex align-items-center"><i class="ti ti-phone text-primary me-2"></i> <?= htmlspecialchars($vendeur['telephone']) ?></span>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <span class="text-muted d-block fw-medium mb-1">Ville & Zone</span>
                                                <span class="d-flex align-items-center"><i class="ti ti-map-pin text-primary me-2"></i> <?= htmlspecialchars($vendeur['ville_ramassage'] ?: '---') ?> <span class="ms-1 text-muted"> (<?= htmlspecialchars($vendeur['zone_ramassage'] ?: '---') ?>)</span></span>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <span class="text-muted d-block fw-medium mb-1">Site Web</span>
                                                <span class="d-flex align-items-center"><i class="ti ti-world text-primary me-2"></i> <?= !empty($vendeur['site_web']) ? '<a href="'.htmlspecialchars($vendeur['site_web']).'" target="_blank">Visiter le site</a>' : '---' ?></span>
                                            </div>
                                            <div class="col-12 mb-3">
                                                <span class="text-muted d-block fw-medium mb-1">Adresse Complète</span>
                                                <span><?= nl2br(htmlspecialchars($vendeur['adresse_complete'] ?: '---')) ?></span>
                                            </div>
                                            <div class="col-12">
                                                <span class="text-muted d-block fw-medium mb-1">Ramasseur Assigné</span>
                                                <span class="badge bg-label-secondary"><i class="ti ti-truck-delivery me-1"></i> <?= htmlspecialchars($vendeur['ramasseur_name'] ?: 'Aucun ramasseur assigné') ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="card mb-4">
                                    <div class="card-header border-bottom">
                                        <h5 class="card-title mb-0">Informations Bancaires & Légales</h5>
                                    </div>
                                    <div class="card-body pt-3">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <span class="text-muted d-block fw-medium mb-1">Numéro CIN</span>
                                                <span class="fw-bold"><?= htmlspecialchars($vendeur['cin'] ?: '---') ?></span>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <span class="text-muted d-block fw-medium mb-1">Banque</span>
                                                <span><i class="ti ti-building-bank text-primary me-2"></i> <?= htmlspecialchars($vendeur['banque'] ?: '---') ?></span>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <span class="text-muted d-block fw-medium mb-1">RIB</span>
                                                <span class="fw-medium text-heading" style="letter-spacing: 1px;"><?= htmlspecialchars($vendeur['rib'] ?: '---') ?></span>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <span class="text-muted d-block fw-medium mb-1">Code SWIFT</span>
                                                <span><?= htmlspecialchars($vendeur['swift'] ?: '---') ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>

                            <div class="col-md-4">
                                
                                <div class="card mb-4 border-primary border">
                                    <div class="card-header bg-label-primary">
                                        <h5 class="card-title mb-0 text-primary"><i class="ti ti-chart-pie me-2"></i>Statistiques Globales</h5>
                                    </div>
                                    <div class="card-body pt-4">
                                        <div class="row g-3">
                                            
                                            <div class="col-6">
                                                <div class="p-3 border rounded stat-box text-center bg-label-secondary">
                                                    <h3 class="mb-0 text-heading"><?= number_format($vendeur['total_colis']) ?></h3>
                                                    <span class="text-muted" style="font-size: 0.8rem;">Total Colis</span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="p-3 border rounded stat-box text-center bg-label-success">
                                                    <h3 class="mb-0 text-success"><?= number_format($vendeur['colis_livres']) ?></h3>
                                                    <span class="text-muted" style="font-size: 0.8rem;">Colis Livrés</span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="p-3 border rounded stat-box text-center bg-label-info">
                                                    <h3 class="mb-0 text-info"><?= number_format($vendeur['colis_en_cours']) ?></h3>
                                                    <span class="text-muted" style="font-size: 0.8rem;">En cours</span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="p-3 border rounded stat-box text-center bg-label-danger">
                                                    <?php $echoues = $vendeur['colis_refuses'] + $vendeur['colis_annules']; ?>
                                                    <h3 class="mb-0 text-danger"><?= number_format($echoues) ?></h3>
                                                    <span class="text-muted" style="font-size: 0.8rem;">Refus/Annulés</span>
                                                </div>
                                            </div>
                                            
                                            <div class="col-12 mt-3">
                                                <hr class="my-2">
                                            </div>

                                            <div class="col-12">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <span class="text-muted">Fonds Versés</span>
                                                    <span class="fw-bold text-success fs-5"><?= number_format($vendeur['total_fonds_verses'], 2) ?> DH</span>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="text-muted">Frais Déduits</span>
                                                    <span class="fw-bold text-warning"><?= number_format($vendeur['total_frais_deduits'], 2) ?> DH</span>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                </div>

                                <div class="card mb-4">
                                    <div class="card-header border-bottom">
                                        <h5 class="card-title mb-0">Documents Fournis</h5>
                                    </div>
                                    <div class="card-body pt-3">
                                        <ul class="list-group list-group-flush">
                                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                                <div class="d-flex align-items-center gap-2">
                                                    <i class="ti ti-id text-primary fs-4"></i>
                                                    <div>
                                                        <span class="d-block fw-medium">Carte d'identité (CIN)</span>
                                                        <?= getStatusBadge($vendeur['statut_cin']) ?>
                                                    </div>
                                                </div>
                                                <?php if (!empty($vendeur['cin_image'])): ?>
                                                    <a href="<?= Cdn_URL_ ?>doc/CIN/<?= htmlspecialchars($vendeur['cin_image']) ?>" target="_blank" class="btn btn-sm btn-icon btn-outline-primary" title="Voir le document">
                                                        <i class="ti ti-external-link"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted small">Non fourni</span>
                                                <?php endif; ?>
                                            </li>
                                            
                                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                                <div class="d-flex align-items-center gap-2">
                                                    <i class="ti ti-file-invoice text-primary fs-4"></i>
                                                    <div>
                                                        <span class="d-block fw-medium">Attestation RIB</span>
                                                        <?= getStatusBadge($vendeur['statut_rib']) ?>
                                                    </div>
                                                </div>
                                                <?php if (!empty($vendeur['attestation_rib'])): ?>
                                                    <a href="<?= Cdn_URL_ ?>doc/RIB/<?= htmlspecialchars($vendeur['attestation_rib']) ?>" target="_blank" class="btn btn-sm btn-icon btn-outline-primary" title="Voir le document">
                                                        <i class="ti ti-external-link"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted small">Non fourni</span>
                                                <?php endif; ?>
                                            </li>
                                        </ul>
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
    </div>

    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/flatpickr/flatpickr.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>

</body>
</html>
