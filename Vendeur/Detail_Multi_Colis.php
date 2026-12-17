<?php
require "Config/config.php";
require 'operations/verify.php';
// ----------------------------------------------------------------
$multi_colis_id = $_GET['id'] ?? '';
if (!is_string($multi_colis_id) || $multi_colis_id === '') {
    message('Lot Excel introuvable.', 'Multi_Colis_List', 'error');
}

$sql = "SELECT name AS ville_name, frais_livraison_m, frais_livraison_a FROM villes ORDER BY name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$Villes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sql = "SELECT benefice, tarifs_prix, produit_prix, vendeur_id FROM multi_colis WHERE uniq_id = :multi_colis_id AND vendeur_id = :vendeur_id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':multi_colis_id' => $multi_colis_id, ':vendeur_id' => $user_id]);
$MultiColis = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$MultiColis) {
    message('Lot Excel introuvable.', 'Multi_Colis_List', 'error');
}

$sql = "SELECT tracking_code, client_ville, prix, quantites, title, client_phone, client_name, tarif, client_adresse, client_quartier, commentaire, is_essayage, is_fragile, is_echange, is_ouvrable 
        FROM active_expeditions
        WHERE multi_colis_id = :multi_colis_id AND vendeur_id = :vendeur_id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':multi_colis_id' => $multi_colis_id, ':vendeur_id' => $user_id]);
$ColisList = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sql = "SELECT code_vendeur, nom_store, telephone, id FROM vendeurs WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':id' => $MultiColis["vendeur_id"]
]);
$Vendeur = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="fr" class="valimex-seller light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="" />

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />

    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/animate-css/animate.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/pages/page-user-view.css" />

    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <style>
        td {
            padding: 8px 6px !important;
            text-align: center !important;
            vertical-align: middle !important;
        }

        th {
            padding: 8px 6px !important;
            text-align: center;
            font-size: 11px !important;
        }

        .detail-text {
            font-size: 13px;
            color: #333;
        }

        .detail-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            font-size: 12px;
        }

        .badge-yes {
            background-color: #28c76f;
            color: #fff;
        }

        .badge-no {
            background-color: #ea5455;
            color: #fff;
        }

        .detail-comment {
            font-size: 12px;
            color: #666;
            max-width: 120px;
            word-wrap: break-word;
        }

        .detail-tarif {
            font-size: 11px;
            color: #7367f0;
            font-weight: 600;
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
                        <div class="card" style="margin-bottom: 10px;padding: 20px;">
                            <div class="card-header d-flex justify-content-between align-items-center pt-0 pb-10 px-0">
                                <h5 class="mb-0">Détail Colis Multiples — <?= htmlspecialchars($Vendeur["nom_store"] ?? '') ?> (<?= htmlspecialchars($Vendeur["code_vendeur"] ?? '') ?>)</h5>
                                <span class="text-muted">N° Multi-Colis: <?= htmlspecialchars($multi_colis_id) ?></span>
                            </div>

                            <div class="row g-6">
                                <div class="col-12">
                                    <div class="table-responsive text-nowrap">
                                        <table class="table table-bordered">
                                            <thead>
                                                <tr>
                                                    <th style="width: 35px;">Nº</th>
                                                    <th style="width: 90px;">Produit</th>
                                                    <th style="width: 30px;">Qty</th>
                                                    <th style="width: 40px;">Prix</th>
                                                    <th style="width: 90px;">Frais</th>
                                                    <th style="width: 100px;">Destinataire</th>
                                                    <th style="width: 80px;">Téléphone</th>
                                                    <th style="width: 130px;">Ville</th>
                                                    <th style="width: 130px;">Quartier</th>
                                                    <th style="width: 130px;">Adresse</th>
                                                    <th style="width: 40px;">Ouvrir</th>
                                                    <th style="width: 40px;">Echange</th>
                                                    <th style="width: 40px;">Fragile</th>
                                                    <th style="width: 40px;">Essayage</th>
                                                    <th style="width: 70px;">Commentaire</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($ColisList as $index => $Colis) : ?>
                                                    <tr>
                                                        <td><span class="detail-text"><?= $index + 1 ?></span></td>
                                                        <td><span class="detail-text"><?= htmlspecialchars($Colis["title"] ?? '') ?></span></td>
                                                        <td><span class="detail-text"><?= htmlspecialchars($Colis["quantites"] ?? '') ?></span></td>
                                                        <td><span class="detail-text"><?= htmlspecialchars($Colis["prix"] ?? '') ?> Dh</span></td>
                                                        <td><span class="detail-tarif"><?= htmlspecialchars($Colis["tarif"] ?? '-') ?></span></td>
                                                        <td><span class="detail-text"><?= htmlspecialchars($Colis["client_name"] ?? '') ?></span></td>
                                                        <td><span class="detail-text" dir="ltr"><?= htmlspecialchars($Colis["client_phone"] ?? '') ?></span></td>
                                                        <td><span class="detail-text"><?= htmlspecialchars($Colis["client_ville"] ?? '') ?></span></td>
                                                        <td><span class="detail-text"><?= htmlspecialchars($Colis["client_quartier"] ?? '') ?></span></td>
                                                        <td><span class="detail-text"><?= htmlspecialchars($Colis["client_adresse"] ?? '') ?></span></td>
                                                        <td>
                                                            <?php if ($Colis["is_ouvrable"] == 1) : ?>
                                                                <span class="detail-badge badge-yes"><i class="ti ti-check"></i></span>
                                                            <?php else : ?>
                                                                <span class="detail-badge badge-no"><i class="ti ti-x"></i></span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <?php if ($Colis["is_echange"] == 1) : ?>
                                                                <span class="detail-badge badge-yes"><i class="ti ti-check"></i></span>
                                                            <?php else : ?>
                                                                <span class="detail-badge badge-no"><i class="ti ti-x"></i></span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <?php if ($Colis["is_fragile"] == 1) : ?>
                                                                <span class="detail-badge badge-yes"><i class="ti ti-check"></i></span>
                                                            <?php else : ?>
                                                                <span class="detail-badge badge-no"><i class="ti ti-x"></i></span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <?php if ($Colis["is_essayage"] == 1) : ?>
                                                                <span class="detail-badge badge-yes"><i class="ti ti-check"></i></span>
                                                            <?php else : ?>
                                                                <span class="detail-badge badge-no"><i class="ti ti-x"></i></span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><span class="detail-comment"><?= nl2br(htmlspecialchars($Colis["commentaire"] ?? '')) ?></span></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="alert alert-info mb-0">
                                        <i class="ti ti-info-circle me-2"></i>
                                        <strong>Total colis :</strong> <?= count($ColisList) ?> &nbsp;|&nbsp;
                                        <strong>Vendeur :</strong> <?= htmlspecialchars($Vendeur["nom_store"] ?? '') ?> &nbsp;|&nbsp;
                                        <strong>Téléphone :</strong> <?= htmlspecialchars($Vendeur["telephone"] ?? '') ?>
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

    <!-- Core JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/moment/moment.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/form-layouts.js"></script>
</body>

</html>
