<?php
require "Config/config.php";
require 'operations/verify.php';

// ----------------------------------------------------------------
// Récupérer les villes
$sql = "SELECT zones_name, name FROM villes ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$Villes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les infos depuis la table 'vendeurs'
$stmt = $pdo->prepare("SELECT * FROM vendeurs WHERE id = ?");
$stmt->execute([$user_id]);
$Vendeur = $stmt->fetch(PDO::FETCH_ASSOC);

// Gestion de l'affichage du statut CIN
$statut_cin_badge = ($Vendeur['statut_cin'] === 'verifie') ? 'bg-label-success' : (($Vendeur['statut_cin'] === 'rejete') ? 'bg-label-danger' : 'bg-label-warning');
$statut_cin_texte = ucfirst(str_replace('_', ' ', $Vendeur['statut_cin']));

// Gestion de l'affichage du statut RIB
$statut_rib_badge = ($Vendeur['statut_rib'] === 'verifie') ? 'bg-label-success' : (($Vendeur['statut_rib'] === 'rejete') ? 'bg-label-danger' : 'bg-label-warning');
$statut_rib_texte = ucfirst(str_replace('_', ' ', $Vendeur['statut_rib']));
?>
<!doctype html>
<html lang="fr" class="valimex-seller light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    
    <!-- CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/animate-css/animate.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/@form-validation/form-validation.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/pages/page-user-view.css" />
    
    <!-- Helpers -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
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
                        <div class="row">
                            <!-- User Sidebar -->
                            <div class="col-xl-4 col-lg-5 order-1 order-md-0">
                                <div class="card mb-6">
                                    <div class="card-body pt-12">
                                        <div class="user-avatar-section">
                                            <div class="d-flex align-items-center flex-column">
                                                <img class="img-fluid rounded mb-4" src="<?= Cdn_URL_ ?>doc/avatars/<?= $Vendeur['image_profil'] ?>" height="120" width="120" alt="Avatar" />
                                                <div class="user-info text-center">
                                                    <h5><?= htmlspecialchars($Vendeur['nom_store']) ?></h5>
                                                    <span class="badge bg-label-secondary mb-1">Vendeur</span>
                                                    <!-- Ajout du code vendeur -->
                                                    <span class="badge bg-label-primary"><?= $Vendeur['code_vendeur'] ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <h5 class="pb-4 border-bottom mb-4 mt-4">Détails</h5>
                                        <div class="info-container">
                                            <ul class="list-unstyled mb-6">
                                                <li class="mb-2">
                                                    <span class="h6">Nom et Prénom :</span>
                                                    <span><?= htmlspecialchars($Vendeur['nom_complet']) ?></span>
                                                </li>
                                                <li class="mb-2">
                                                    <span class="h6">Boutique :</span>
                                                    <span><?= htmlspecialchars($Vendeur['nom_store']) ?></span>
                                                </li>
                                                <li class="mb-2">
                                                    <span class="h6">Email :</span>
                                                    <span><?= htmlspecialchars($Vendeur['email']) ?></span>
                                                </li>
                                                <li class="mb-2">
                                                    <span class="h6">Téléphone :</span>
                                                    <span><?= htmlspecialchars($Vendeur['telephone']) ?></span>
                                                </li>
                                                <li class="mb-2">
                                                    <span class="h6">Ville :</span>
                                                    <span><?= htmlspecialchars($Vendeur['ville_ramassage']) ?></span>
                                                </li>
                                                <li class="mb-2">
                                                    <span class="h6">Adresse :</span>
                                                    <span><?= htmlspecialchars($Vendeur['adresse_complete']) ?></span>
                                                </li>
                                            </ul>
                                            <div class="d-flex justify-content-center">
                                                <a href="Parametre_Account" class="btn btn-primary me-4">Modifier mon compte</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- User Content (Onglets & Paiement) -->
                            <div class="col-xl-8 col-lg-7 order-0 order-md-1">
                                <!-- Navigation Pills -->
                                <div class="nav-align-top">
                                    <ul class="nav nav-pills flex-column flex-md-row flex-wrap mb-6 row-gap-2">
                                        <li class="nav-item">
                                            <a class="nav-link" href="Parametre_Account"><i class="ti ti-user-check ti-sm me-1_5"></i>Compte</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" href="Parametre_Security"><i class="ti ti-lock ti-sm me-1_5"></i>Sécurité</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link active" href="javascript:void(0);"><i class="ti ti-brand-cashapp ti-sm me-1_5"></i>Paiement</a>
                                        </li>
                                    </ul>
                                </div>
                                
                                <!-- Card: Informations Bancaires -->
                                <div class="card mb-6">
                                    <h5 class="card-header">Informations Bancaires</h5>
                                    <div class="card-body pt-1">
                                        <form action="operations/Modifier/Parametre_Paiement" method="POST" enctype="multipart/form-data">
                                            <div class="row">
                                                <div class="mb-6 col-md-12">
                                                    <label class="form-label" for="RIB">RIB (Relevé d'Identité Bancaire)</label>
                                                    <input class="form-control" type="text" id="RIB" name="RIB" placeholder="000000000000000000000000" value="<?= htmlspecialchars($Vendeur['rib'] ?? '') ?>" maxlength="24" />
                                                </div>
                                                <div class="mb-6 col-md-6">
                                                    <label class="form-label" for="banque">Nom de la Banque</label>
                                                    <input class="form-control" type="text" name="banque" id="banque" placeholder="Ex: Attijariwafa Bank" value="<?= htmlspecialchars($Vendeur['banque'] ?? '') ?>" />
                                                </div>
                                                <div class="mb-6 col-md-6">
                                                    <label class="form-label" for="Swift">Code Swift</label>
                                                    <input class="form-control" type="text" name="Swift" id="Swift" placeholder="Facultatif (ex: BCMAMCAM)" value="<?= htmlspecialchars($Vendeur['swift'] ?? '') ?>" />
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label" for="attestation_rib">Attestation de RIB (Photo ou PDF)</label>
                                                <?php if (empty($Vendeur['attestation_rib'])) : ?>
                                                    <input type="file" id="attestation_rib" name="attestation_rib" class="form-control" accept="image/png, image/jpeg, application/pdf" />
                                                <?php else : ?>
                                                    <div class="input-group">
                                                        <input type="text" class="form-control" value="<?= htmlspecialchars($Vendeur['attestation_rib']) ?>" readonly />
                                                        <span class="input-group-text">
                                                            <span class="badge <?= $statut_rib_badge ?>"><?= $statut_rib_texte ?></span>
                                                        </span>
                                                        <a href="<?= parcelText(valimexSellerPrivateDocPrefix('rib') . rawurlencode($Vendeur['attestation_rib'])) ?>" target="_blank" class="btn btn-outline-primary">Voir</a>
                                                    </div>
                                                    <small class="text-muted mt-2 d-block">Si vous téléchargez un nouveau fichier, le statut de votre RIB repassera en "Non Vérifié".</small>
                                                    <input type="file" id="attestation_rib" name="attestation_rib" class="form-control mt-2" accept="image/png, image/jpeg, application/pdf" />
                                                <?php endif; ?>
                                            </div>
                                            <div class="mt-6">
                                                <button type="submit" class="btn btn-primary me-3">Enregistrer</button>
                                                <button type="reset" class="btn btn-label-secondary">Annuler</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                    </div>
                    <!-- Footer -->
                    <?php include 'includes/Footer.php'; ?>
                    <div class="content-backdrop fade"></div>
                </div>
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
        <div class="drag-target"></div>
    </div>
    
    <!-- Scripts -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    
</body>
</html>
