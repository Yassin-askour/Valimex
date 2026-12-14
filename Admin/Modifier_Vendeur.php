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

$villes = $pdo->query("SELECT * FROM villes ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$zones = $pdo->query("SELECT * FROM zones ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$ramasseurs = $pdo->query("SELECT id, nom_complet FROM livreurs")->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VALIMEX | Modifier Vendeur : <?= htmlspecialchars($vendeur['code_vendeur']) ?></title>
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
                        <form id="formUpdateVendeur" enctype="multipart/form-data">
                            <div class="admin-page-heading mb-4">
                                <h4 class="py-3 mb-0">
                                    <span class="text-muted fw-light"></span> Modifier <?= htmlspecialchars($vendeur['nom_store']) ?>
                                </h4>
                                <button type="submit" class="btn btn-primary btn-lg" id="btnSave">
                                    <i class="ti ti-device-floppy me-2" aria-hidden="true"></i> Enregistrer les modifications
                                </button>
                            </div>
                            <input type="hidden" name="id" value="<?= $vendeur['id'] ?>">

                            <div class="row">
                                <div class="col-md-8">

                                    <div class="card mb-4">
                                        <h5 class="card-header border-bottom">Informations Générales</h5>
                                        <div class="card-body mt-3">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label">Nom Complet *</label>
                                                    <input type="text" name="nom_complet" class="form-control" value="<?= htmlspecialchars($vendeur['nom_complet']) ?>" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Nom du Store *</label>
                                                    <input type="text" name="nom_store" class="form-control" value="<?= htmlspecialchars($vendeur['nom_store']) ?>" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Email *</label>
                                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($vendeur['email']) ?>" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Téléphone *</label>
                                                    <input type="text" name="telephone" class="form-control" value="<?= htmlspecialchars($vendeur['telephone']) ?>" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Type de Vendeur</label>
                                                    <select name="type_vendeur" class="form-select select2">
                                                        <option value="e-commerce" <?= $vendeur['type_vendeur'] == 'e-commerce' ? 'selected' : '' ?>>E-commerce</option>
                                                        <option value="societe" <?= $vendeur['type_vendeur'] == 'societe' ? 'selected' : '' ?>>Société</option>
                                                        <option value="auto-entrepreneur" <?= $vendeur['type_vendeur'] == 'auto-entrepreneur' ? 'selected' : '' ?>>Auto-entrepreneur</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Site Web</label>
                                                    <input type="text" name="site_web" class="form-control" value="<?= htmlspecialchars($vendeur['site_web']) ?>">
                                                </div>
                                                <div class="col-md-12">
                                                    <label class="form-label">Nouveau Mot de passe (Laisser vide pour ne pas changer)</label>
                                                    <input type="password" name="password" class="form-control" placeholder="••••••••">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card mb-4">
                                        <h5 class="card-header border-bottom">Localisation & Ramassage</h5>
                                        <div class="card-body mt-3">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label">Ville de Ramassage</label>
                                                    <select name="ville_ramassage" class="form-select select2">
                                                        <option value="">Sélectionner</option>
                                                        <?php foreach ($villes as $v): ?>
                                                            <option value="<?= $v['name'] ?>" <?= ($vendeur['ville_ramassage'] == $v['name']) ? 'selected' : '' ?>><?= $v['name'] ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Zone de Ramassage</label>
                                                    <select name="zone_ramassage" class="form-select select2">
                                                        <option value="">Sélectionner</option>
                                                        <?php foreach ($zones as $z): ?>
                                                            <option value="<?= $z['name'] ?>" <?= ($vendeur['zone_ramassage'] == $z['name']) ? 'selected' : '' ?>><?= $z['name'] ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-12">
                                                    <label class="form-label">Adresse Complète</label>
                                                    <textarea name="adresse_complete" class="form-control" rows="2"><?= htmlspecialchars($vendeur['adresse_complete']) ?></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card mb-4">
                                        <h5 class="card-header border-bottom">Légal & Bancaire</h5>
                                        <div class="card-body mt-3">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label">Numéro CIN</label>
                                                    <input type="text" name="cin" class="form-control" value="<?= htmlspecialchars($vendeur['cin']) ?>">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Banque</label>
                                                    <input type="text" name="banque" class="form-control" value="<?= htmlspecialchars($vendeur['banque']) ?>">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">RIB (24 chiffres)</label>
                                                    <input type="text" name="rib" class="form-control" value="<?= htmlspecialchars($vendeur['rib']) ?>">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Code SWIFT</label>
                                                    <input type="text" name="swift" class="form-control" value="<?= htmlspecialchars($vendeur['swift']) ?>">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>

                                <div class="col-md-4">

                                    <div class="card mb-4">
                                        <h5 class="card-header border-bottom">Paramètres du Compte</h5>
                                        <div class="card-body mt-3">
                                            <div class="mb-3">
                                                <label class="form-label fw-bold text-primary">Statut du Compte</label>
                                                <select name="statut_compte" class="form-select">
                                                    <option value="actif" <?= $vendeur['statut_compte'] == 'actif' ? 'selected' : '' ?>>Actif</option>
                                                    <option value="non_verifie" <?= $vendeur['statut_compte'] == 'non_verifie' ? 'selected' : '' ?>>Non Vérifié</option>
                                                    <option value="suspendu" <?= $vendeur['statut_compte'] == 'suspendu' ? 'selected' : '' ?>>Suspendu</option>
                                                    <option value="bloque" <?= $vendeur['statut_compte'] == 'bloque' ? 'selected' : '' ?>>Bloqué</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Frais Livraison par Défaut (DH)</label>
                                                <input type="number" step="0.01" name="frais_livraison_defaut" class="form-control" value="<?= htmlspecialchars($vendeur['frais_livraison_defaut']) ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Ramasseur Assigné</label>
                                                <select name="ramasseur_name" class="form-select select2">
                                                    <option value="">Sélectionner un ramasseur</option>
                                                    <?php foreach ($ramasseurs as $r): ?>
                                                        <option value="<?= htmlspecialchars($r['nom_complet']) ?> | <?= htmlspecialchars($r['id']) ?>" <?= ($vendeur['ramasseur_name'] == $r['nom_complet']) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($r['nom_complet']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card mb-4">
                                        <h5 class="card-header border-bottom">Documents & Vérification</h5>
                                        <div class="card-body mt-3">

                                            <!-- Image de Profil -->
                                            <div class="mb-3">
                                                <label class="form-label">Image de Profil</label>
                                                <div class="input-group">
                                                    <input type="file" name="image_profil" class="form-control" accept="image/*">
                                                    <?php if (!empty($vendeur['image_profil']) && $vendeur['image_profil'] != 'default_avatar.png'): ?>
                                                        <a href="<?= Cdn_URL_ ?>doc/avatars/<?= htmlspecialchars($vendeur['image_profil']) ?>" target="_blank" class="btn btn-outline-primary" title="Voir l'image de profil">
                                                            <i class="ti ti-eye me-1"></i> Voir
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if (!empty($vendeur['image_profil']) && $vendeur['image_profil'] != 'default_avatar.png'): ?>
                                                    <small class="text-success mt-1 d-block"><i class="ti ti-check"></i> Image actuelle enregistrée</small>
                                                <?php endif; ?>
                                            </div>

                                            <hr>

                                            <!-- Image CIN -->
                                            <div class="mb-3">
                                                <label class="form-label d-flex justify-content-between">
                                                    <span>Image CIN</span>
                                                    <span class="badge bg-label-<?= $vendeur['statut_cin'] == 'verifie' ? 'success' : ($vendeur['statut_cin'] == 'rejete' ? 'danger' : 'warning') ?>">
                                                        <?= ucfirst(htmlspecialchars($vendeur['statut_cin'])) ?>
                                                    </span>
                                                </label>
                                                <div class="input-group">
                                                    <input type="file" name="cin_image" class="form-control" accept="image/*,application/pdf">
                                                    <?php if (!empty($vendeur['cin_image'])): ?>
                                                        <a href="<?= Cdn_URL_ ?>doc/CIN/<?= htmlspecialchars($vendeur['cin_image']) ?>" target="_blank" class="btn btn-outline-primary" title="Voir la CIN">
                                                            <i class="ti ti-eye me-1"></i> Voir
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                                <select name="statut_cin" class="form-select mt-2 form-select-sm">
                                                    <option value="non_verifie" <?= $vendeur['statut_cin'] == 'non_verifie' ? 'selected' : '' ?>>Non Vérifié</option>
                                                    <option value="verifie" <?= $vendeur['statut_cin'] == 'verifie' ? 'selected' : '' ?>>Vérifié</option>
                                                    <option value="rejete" <?= $vendeur['statut_cin'] == 'rejete' ? 'selected' : '' ?>>Rejeté</option>
                                                </select>
                                            </div>

                                            <hr>

                                            <!-- Attestation RIB -->
                                            <div class="mb-3">
                                                <label class="form-label d-flex justify-content-between">
                                                    <span>Attestation RIB</span>
                                                    <span class="badge bg-label-<?= $vendeur['statut_rib'] == 'verifie' ? 'success' : ($vendeur['statut_rib'] == 'rejete' ? 'danger' : 'warning') ?>">
                                                        <?= ucfirst(htmlspecialchars($vendeur['statut_rib'])) ?>
                                                    </span>
                                                </label>
                                                <div class="input-group">
                                                    <input type="file" name="attestation_rib" class="form-control" accept="image/*,application/pdf">
                                                    <?php if (!empty($vendeur['attestation_rib'])): ?>
                                                        <a href="<?= Cdn_URL_ ?>doc/RIB/<?= htmlspecialchars($vendeur['attestation_rib']) ?>" target="_blank" class="btn btn-outline-primary" title="Voir l'attestation RIB">
                                                            <i class="ti ti-eye me-1"></i> Voir
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                                <select name="statut_rib" class="form-select mt-2 form-select-sm">
                                                    <option value="non_verifie" <?= $vendeur['statut_rib'] == 'non_verifie' ? 'selected' : '' ?>>Non Vérifié</option>
                                                    <option value="verifie" <?= $vendeur['statut_rib'] == 'verifie' ? 'selected' : '' ?>>Vérifié</option>
                                                    <option value="rejete" <?= $vendeur['statut_rib'] == 'rejete' ? 'selected' : '' ?>>Rejeté</option>
                                                </select>
                                            </div>

                                        </div>
                                    </div>

                                </div>
                            </div>
                        </form>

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

    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/flatpickr/flatpickr.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            // Initialisation Select2
            $('.select2').select2({
                width: '100%'
            });

            // Soumission du formulaire b AJAX
            $('#formUpdateVendeur').on('submit', function(e) {
                e.preventDefault();

                var btn = $('#btnSave');
                var originalText = btn.html();
                btn.html('<span class="spinner-border spinner-border-sm me-2"></span> Sauvegarde...').prop('disabled', true);

                var formData = new FormData(this);

                $.ajax({
                    url: 'operations/Edit/Update_Vendeur.php',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        btn.html(originalText).prop('disabled', false);
                        var res = response; // ✅ jQuery a déjà parsé le JSON automatiquement

                        if (res.status === 'success') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Succès !',
                                text: res.message,
                                customClass: {
                                    confirmButton: 'btn btn-success'
                                }
                            }).then(() => {
                                window.location.reload(); // Wla dir window.location.href = 'vendeurs.php';
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Erreur',
                                text: res.message,
                                customClass: {
                                    confirmButton: 'btn btn-danger'
                                }
                            });
                        }
                    },
                    error: function() {
                        btn.html(originalText).prop('disabled', false);
                        Swal.fire('Erreur', 'Erreur serveur. Veuillez réessayer.', 'error');
                    }
                });
            });
        });
    </script>
</body>

</html>
