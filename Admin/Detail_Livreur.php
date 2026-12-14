<?php
include "Config/config.php";
require 'operations/verify.php';

// Njbdo l'ID mn l'URL
$id_livreur = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_livreur == 0) {
    header("Location: Livreurs.php");
    exit();
}

// Njibo les infos dyal livreur m3a smit la zone w l'hub
// Kanfterdo blli 3ndk table smitha "hubs" w fiha colonne "nom"
$sql = "SELECT l.*, z.name as zone_name, h.nom as hub_name 
        FROM livreurs l
        LEFT JOIN zones z ON l.zone_id = z.id
        LEFT JOIN hubs h ON l.hub_id = h.id
        WHERE l.id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $id_livreur]);
$livreur = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$livreur) {
    header("Location: Livreurs.php");
    exit();
}

// Configuration dyal les chemins d'images w les documents
$avatar_path = !empty($livreur['photo_profil']) ? Cdn_URL_ . "doc/avatars/" . htmlspecialchars($livreur['photo_profil']) : Cdn_URL_ . "assets/img/avatars/default.png";
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Détails du Livreur - <?= htmlspecialchars($livreur['nom_complet']) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />

    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>

    <style>
        .livreur-avatar {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid #fff;
            box-shadow: 0 0.25rem 1rem rgba(161, 172, 184, 0.45);
        }
        .doc-item {
            border: 1px solid #d9dee3;
            border-radius: 0.375rem;
            padding: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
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
                            <h4 class="fw-bold py-3 mb-0">
                                <span class="text-muted fw-light">Livreurs /</span> Détails du livreur
                            </h4>
                            <div>
                                <a href="Modifier_Livreur.php?id=<?= $livreur['id'] ?>" class="btn btn-primary">
                                    <i class="ti ti-edit me-2"></i> Modifier
                                </a>
                                <a href="Livreurs.php" class="btn btn-label-secondary">
                                    <i class="ti ti-arrow-left me-2"></i> Retour
                                </a>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Carte Profil (Côté gauche) -->
                            <div class="col-xl-4 col-lg-5 col-md-12 mb-4">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <div class="mt-3 mb-4">
                                            <img src="<?= $avatar_path ?>" alt="Avatar" class="livreur-avatar">
                                        </div>
                                        <h5 class="mb-1"><?= htmlspecialchars($livreur['nom_complet']) ?></h5>
                                        <p class="text-muted mb-2">Livreur</p>
                                        
                                        <?php if(isset($livreur['statut']) && $livreur['statut'] == 'Active'): ?>
                                            <span class="badge bg-label-success mb-3">Actif</span>
                                        <?php else: ?>
                                            <span class="badge bg-label-danger mb-3"><?= htmlspecialchars($livreur['statut'] ?? 'Inactif') ?></span>
                                        <?php endif; ?>

                                        <div class="d-flex justify-content-center flex-wrap gap-2 mb-4">
                                            <a href="tel:<?= htmlspecialchars($livreur['telephone']) ?>" class="btn btn-label-primary btn-sm">
                                                <i class="ti ti-phone me-1"></i> Appeler
                                            </a>
                                            <a href="mailto:<?= htmlspecialchars($livreur['email']) ?>" class="btn btn-label-secondary btn-sm">
                                                <i class="ti ti-mail me-1"></i> Email
                                            </a>
                                        </div>
                                    </div>
                                    <hr class="my-0" />
                                    <div class="card-body">
                                        <h6 class="text-uppercase text-muted fw-bold mb-3">Informations de base</h6>
                                        <ul class="list-unstyled mb-0">
                                            <li class="d-flex align-items-center mb-3">
                                                <i class="ti ti-phone text-heading me-2"></i>
                                                <span><?= htmlspecialchars($livreur['telephone']) ?></span>
                                            </li>
                                            <li class="d-flex align-items-center mb-3">
                                                <i class="ti ti-mail text-heading me-2"></i>
                                                <span><?= htmlspecialchars($livreur['email']) ?></span>
                                            </li>
                                            <li class="d-flex align-items-center mb-3">
                                                <i class="ti ti-id text-heading me-2"></i>
                                                <span class="fw-semibold">C.I.N : </span> <span class="ms-1"><?= htmlspecialchars($livreur['cin']) ?></span>
                                            </li>
                                            <li class="d-flex align-items-center mb-3">
                                                <i class="ti ti-certificate text-heading me-2"></i>
                                                <span class="fw-semibold">I.C.E : </span> <span class="ms-1"><?= !empty($livreur['ice']) ? htmlspecialchars($livreur['ice']) : '<span class="text-muted">Non défini</span>' ?></span>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Détails complets (Côté droit) -->
                            <div class="col-xl-8 col-lg-7 col-md-12">
                                
                                <!-- Affectation et Adresse -->
                                <div class="card mb-4">
                                    <div class="card-header border-bottom">
                                        <h5 class="card-title mb-0"><i class="ti ti-map-pin text-primary me-2"></i> Affectation & Adresse</h5>
                                    </div>
                                    <div class="card-body mt-3">
                                        <div class="row mb-3">
                                            <div class="col-sm-4 fw-semibold text-muted">Zone d'affectation :</div>
                                            <div class="col-sm-8"><?= !empty($livreur['zone_name']) ? htmlspecialchars($livreur['zone_name']) : '<span class="text-danger">Non assignée</span>' ?></div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-sm-4 fw-semibold text-muted">Hub / Agence :</div>
                                            <div class="col-sm-8"><?= !empty($livreur['hub_name']) ? htmlspecialchars($livreur['hub_name']) : '<span class="text-danger">Non assigné</span>' ?></div>
                                        </div>
                                        <div class="row">
                                            <div class="col-sm-4 fw-semibold text-muted">Adresse complète :</div>
                                            <div class="col-sm-8"><?= nl2br(htmlspecialchars($livreur['adresse'])) ?></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Infos Bancaires -->
                                <div class="card mb-4">
                                    <div class="card-header border-bottom">
                                        <h5 class="card-title mb-0"><i class="ti ti-building-bank text-primary me-2"></i> Coordonnées Bancaires</h5>
                                    </div>
                                    <div class="card-body mt-3">
                                        <div class="row mb-3">
                                            <div class="col-sm-4 fw-semibold text-muted">Banque :</div>
                                            <div class="col-sm-8">
                                                <?php if (!empty($livreur['nom_banque'])): ?>
                                                    <span class="badge bg-label-info"><?= htmlspecialchars($livreur['nom_banque']) ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">Non définie</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-sm-4 fw-semibold text-muted">R.I.B :</div>
                                            <div class="col-sm-8 fw-bold" style="letter-spacing: 1px;">
                                                <?= !empty($livreur['rib']) ? htmlspecialchars($livreur['rib']) : '<span class="text-muted fw-normal">Non défini</span>' ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Documents joints -->
                                <div class="card mb-4">
                                    <div class="card-header border-bottom">
                                        <h5 class="card-title mb-0"><i class="ti ti-folders text-primary me-2"></i> Documents Joints</h5>
                                    </div>
                                    <div class="card-body mt-3">
                                        <div class="row">
                                            <!-- Carte d'identité -->
                                            <div class="col-md-6">
                                                <div class="doc-item">
                                                    <div class="d-flex align-items-center">
                                                        <i class="ti ti-id-badge text-body fs-2 me-3"></i>
                                                        <div>
                                                            <p class="mb-0 fw-semibold">Carte C.I.N</p>
                                                            <small class="text-muted"><?= !empty($livreur['fichier_cin']) ? 'Document uploadé' : 'Aucun fichier' ?></small>
                                                        </div>
                                                    </div>
                                                    <?php if (!empty($livreur['fichier_cin'])): ?>
                                                        <a href="<?= Cdn_URL_ ?>doc/CIN/<?= htmlspecialchars($livreur['fichier_cin']) ?>" target="_blank" class="btn btn-icon btn-label-primary btn-sm" title="Voir">
                                                            <i class="ti ti-eye"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <button class="btn btn-icon btn-label-secondary btn-sm" disabled><i class="ti ti-eye-off"></i></button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <!-- Contrat -->
                                            <div class="col-md-6">
                                                <div class="doc-item">
                                                    <div class="d-flex align-items-center">
                                                        <i class="ti ti-file-text text-body fs-2 me-3"></i>
                                                        <div>
                                                            <p class="mb-0 fw-semibold">Contrat signé</p>
                                                            <small class="text-muted"><?= !empty($livreur['fichier_contrat']) ? 'Document uploadé' : 'Aucun fichier' ?></small>
                                                        </div>
                                                    </div>
                                                    <?php if (!empty($livreur['fichier_contrat'])): ?>
                                                        <a href="<?= Cdn_URL_ ?>doc/contrat/<?= htmlspecialchars($livreur['fichier_contrat']) ?>" target="_blank" class="btn btn-icon btn-label-primary btn-sm" title="Voir">
                                                            <i class="ti ti-eye"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <button class="btn btn-icon btn-label-secondary btn-sm" disabled><i class="ti ti-eye-off"></i></button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <!-- Auto Entrepreneur -->
                                            <div class="col-md-6">
                                                <div class="doc-item">
                                                    <div class="d-flex align-items-center">
                                                        <i class="ti ti-file-certificate text-body fs-2 me-3"></i>
                                                        <div>
                                                            <p class="mb-0 fw-semibold">Statut Auto-Entrepreneur</p>
                                                            <small class="text-muted"><?= !empty($livreur['fichier_auto_entrepreneur']) ? 'Document uploadé' : 'Aucun fichier' ?></small>
                                                        </div>
                                                    </div>
                                                    <?php if (!empty($livreur['fichier_auto_entrepreneur'])): ?>
                                                        <a href="<?= Cdn_URL_ ?>doc/Auto Entrepreneur/<?= htmlspecialchars($livreur['fichier_auto_entrepreneur']) ?>" target="_blank" class="btn btn-icon btn-label-primary btn-sm" title="Voir">
                                                            <i class="ti ti-eye"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <button class="btn btn-icon btn-label-secondary btn-sm" disabled><i class="ti ti-eye-off"></i></button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                        </div>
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
    </div>

    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
</body>

</html>