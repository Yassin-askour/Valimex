<?php
require "Config/config.php";
require 'operations/verify.php';
require_once __DIR__ . '/includes/Parcel_Pickup_Bon.php';
require_once __DIR__ . '/includes/Parcel_Pricing.php';
require_once __DIR__ . '/../Config/Stock_Movements.php';

// Liste des couleurs pour les statuts
$classList = [
    'Nouveau' => 'primary',
    'En attente' => 'warning',
    'Ramassé' => 'success',
    'Annulé' => 'danger',
    'Fermé' => 'secondary'
];

if (is_string($_GET['id'] ?? null) && trim($_GET['id']) !== '') {
    $ramassage_id = trim($_GET["id"]);
    
    // 1. Récupération des infos du Ramassage
    $Ramassage = sellerPickupBon($pdo, (int) $user_id, $ramassage_id);

    if (!$Ramassage) {
        header("Location: List_Ramassage");
        exit();
    }

    $statusColor = $classList[$Ramassage["statu"]] ?? 'info';
    $stockPickup = $Ramassage['type'] === 'Stock';
    $stockItems = $stockPickup ? stockPickupLines($pdo, $Ramassage) : [];

    // 2. Récupération des Colis depuis la NOUVELLE table 'expeditions'
    $sql_colis = "SELECT id, tracking_code, photo, title, prix, quantites, is_fragile, is_ouvrable, is_echange FROM active_expeditions WHERE bon_ramassage_ref = :bon_ramassage_ref AND vendeur_id = :vendeur_id ORDER BY id DESC";
    $Colis_List = [];
    if (!$stockPickup) {
        $stmt_colis = $pdo->prepare($sql_colis);
        $stmt_colis->execute([':bon_ramassage_ref' => $ramassage_id, ':vendeur_id' => $user_id]);
        $Colis_List = $stmt_colis->fetchAll(PDO::FETCH_ASSOC);
    }

    // 3. Récupération de l'Historique
    $sql_hist = "SELECT statu, action_par, date_text, commentaire, fille FROM historique
        WHERE code = :code AND vendeur_id = :vendeur_id ORDER BY id DESC";
    $stmt_hist = $pdo->prepare($sql_hist);
    $stmt_hist->execute([':code' => $Ramassage["ramassage_id"], ':vendeur_id' => $user_id]);
    $Historiques = $stmt_hist->fetchAll(PDO::FETCH_ASSOC);

} else {
    header("Location: List_Ramassage");
    exit();
}
?>
<!doctype html>
<html lang="fr" class="valimex-seller light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    
    <!-- Icons & CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    
    <!-- Vendors CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
    
    <!-- Custom CSS pour l'image cliquable -->
    <style>
        .image-zoomable {
            cursor: pointer;
            transition: transform 0.2s;
            object-fit: cover;
        }
        .image-zoomable:hover {
            transform: scale(1.05);
            opacity: 0.9;
        }
        /* Style pour le tracking code */
        .tracking-badge {
            font-size: 0.75rem;
            letter-spacing: 0.5px;
        }
    </style>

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
                        
                        <!-- Header Section -->
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-6 row-gap-4">
                            <div class="d-flex flex-column justify-content-center">
                                <div class="mb-1 d-flex align-items-center gap-2">
                                    <span class="h5 mb-0">Code de Ramassage : <strong><?= htmlspecialchars($Ramassage["ramassage_id"]) ?></strong></span>
                                    <span class="badge bg-label-primary"><?= $stockPickup ? 'Stock' : 'Colis' ?></span>
                                    <span class="badge bg-label-<?= $statusColor ?>"><?= htmlspecialchars($Ramassage["statu"]) ?></span>
                                </div>
                                <p class="mb-0 text-muted"><i class="ti ti-calendar ti-sm me-1"></i><?= htmlspecialchars($Ramassage["creation_date_text"]) ?></p>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Left Content : Colis & Historique -->
                            <div class="col-12 col-lg-8">
                                <?php if ($stockPickup): ?>
                                    <section class="card mb-6">
                                        <div class="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
                                            <h2 class="h5 mb-0">Stock du ramassage</h2>
                                            <?php if (valimexCanRoute('seller', 'operations/Get/Bon_Ramassage')): ?>
                                                <a class="btn btn-outline-primary" href="<?= parcelText(Vendeur_URL_ . 'operations/Get/Bon_Ramassage?id=' . rawurlencode($ramassage_id)) ?>">
                                                    <i class="ti ti-file-type-pdf" aria-hidden="true"></i> Bon PDF
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                        <div class="card-body">
                                            <?php if (!$stockItems): ?><p>Aucune référence de stock enregistrée.</p><?php endif; ?>
                                            <ul class="list-group">
                                                <?php foreach ($stockItems as $item): ?>
                                                    <li class="list-group-item d-flex flex-wrap align-items-center gap-2">
                                                        <?php if ($photo = sellerStockPhoto($item['photo'])): ?>
                                                            <img src="<?= parcelText($photo) ?>" width="44" height="44" alt="" class="rounded object-fit-cover" loading="lazy">
                                                        <?php endif; ?>
                                                        <div class="flex-grow-1 text-break"><strong><?= parcelText($item['title']) ?></strong><br><small><?= parcelText($item['item_reference']) ?></small></div>
                                                        <span><?= (int) $item['requested'] ?> demandée(s)
                                                            <?php if ($Ramassage['statu'] === 'Ramassé'): ?>
                                                                · <?= (int) $item['quantites_totale'] ?> ramassée(s)
                                                                <?= $item['statu'] === 'Valide' ? ' · Reçues au dépôt' : '' ?>
                                                            <?php endif; ?>
                                                        </span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    </section>
                                <?php else: ?>
                                
                                <!-- Card: Liste des Colis -->
                                <div class="card mb-6">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h5 class="card-title m-0">Liste des Colis (Expéditions)</h5>
                                        <div class="dropdown">
                                            <button class="btn btn-icon btn-text-secondary rounded-pill dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                                <i class="ti ti-printer ti-md text-primary"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li>
                                                    <a class="dropdown-item d-flex align-items-center" target="_blank" href="<?= parcelText(valimexSellerLabelUrl('Etiquette_A4', ['ramassage_id' => $ramassage_id])) ?>">
                                                        <i class="ti ti-file me-2"></i> Format A4
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item d-flex align-items-center" target="_blank" href="<?= parcelText(valimexSellerLabelUrl('Etiquette_10cm', ['ramassage_id' => $ramassage_id])) ?>">
                                                        <i class="ti ti-rectangle-vertical me-2"></i> 10cm x 7cm
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item d-flex align-items-center" target="_blank" href="<?= parcelText(valimexSellerLabelUrl('Etiquette_Carre', ['ramassage_id' => $ramassage_id])) ?>">
                                                        <i class="ti ti-box-model-2 me-2"></i> 10cm x 10cm
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                    <div class="card-datatable table-responsive">
                                        <table class="table table-sm dt-colis">
                                            <thead>
                                                <tr>
                                                    <th>Produit</th>
                                                    <th>QTE</th>
                                                    <th>Fragile</th>
                                                    <th>Ouvrir</th>
                                                    <th>Échange</th>
                                                    <th>Étiquette</th>
                                                </tr>
                                            </thead>
                                            <tbody class="table-border-bottom-0">
                                                <?php foreach ($Colis_List as $Coli) : ?>
                                                    <tr>
                                                        <td>
                                                            <div class="d-flex justify-content-start align-items-center">
                                                                <div class="avatar-wrapper me-3">
                                                                    <!-- Image cliquable (Lightbox) -->
                                                                    <img src="<?= Cdn_URL_ ?>doc/Articles/<?= htmlspecialchars($Coli["photo"]) ?>" 
                                                                         alt="<?= htmlspecialchars($Coli["title"]) ?>" 
                                                                         class="rounded-2 image-zoomable" 
                                                                         style="width: 45px; height: 45px;"
                                                                         onclick="openImagePreview('<?= Cdn_URL_ ?>doc/Articles/<?= htmlspecialchars($Coli["photo"]) ?>')">
                                                                </div>
                                                                <div class="d-flex flex-column">
                                                                    <h6 class="text-heading mb-0"><?= htmlspecialchars($Coli["title"]) ?></h6>
                                                                    <div class="d-flex align-items-center gap-2">
                                                                        <small class="text-primary fw-bold"><?= htmlspecialchars($Coli["prix"]) ?> Dh</small>
                                                                        <span class="badge bg-label-dark tracking-badge"><i class="ti ti-barcode ti-xs me-1"></i><?= htmlspecialchars($Coli["tracking_code"]) ?></span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td><span class="badge bg-label-secondary"><?= htmlspecialchars($Coli["quantites"]) ?></span></td>
                                                        <!-- Vérification des booléens de la nouvelle table -->
                                                        <td><?= $Coli["is_fragile"] == 1 ? '<i class="ti ti-check text-success"></i>' : '<i class="ti ti-x text-danger"></i>' ?></td>
                                                        <td><?= $Coli["is_ouvrable"] == 1 ? '<i class="ti ti-check text-success"></i>' : '<i class="ti ti-x text-danger"></i>' ?></td>
                                                        <td><?= $Coli["is_echange"] == 1 ? '<i class="ti ti-check text-success"></i>' : '<i class="ti ti-x text-danger"></i>' ?></td>
                                                        <td>
                                                            <a href="<?= parcelText(valimexSellerLabelUrl('Etiquette_10cm', ['id' => $Coli['tracking_code']])) ?>" target="_blank" class="btn btn-sm btn-icon btn-label-primary" title="Imprimer l'étiquette">
                                                                <i class="ti ti-printer"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <!-- Card: Historique -->
                                <div class="card mb-6">
                                    <div class="card-header">
                                        <h5 class="card-title m-0">Activité du Ramassage</h5>
                                    </div>
                                    <div class="card-body pt-1">
                                        <ul class="timeline pb-0 mb-0">
                                            <?php foreach ($Historiques as $Historique) :
                                                $hstColor = $classList[$Historique["statu"]] ?? 'primary'; 
                                            ?>
                                                <li class="timeline-item timeline-item-transparent border-<?= $hstColor ?>">
                                                    <span class="timeline-point timeline-point-<?= $hstColor ?>"></span>
                                                    <div class="timeline-event">
                                                        <div class="timeline-header mb-1">
                                                            <h6 class="mb-0">
                                                                <span class="badge bg-label-<?= $hstColor ?>"><?= htmlspecialchars($Historique["statu"]) ?></span>
                                                                <small class="text-muted ms-2">Par <b><?= htmlspecialchars($Historique["action_par"]) ?></b></small>
                                                            </h6>
                                                            <small class="text-muted"><i class="ti ti-clock ti-xs me-1"></i><?= htmlspecialchars($Historique["date_text"]) ?></small>
                                                        </div>
                                                        <p class="mb-2"><?= htmlspecialchars($Historique["commentaire"]) ?></p>
                                                        
                                                        <!-- Fichier joint dans l'historique -->
                                                        <?php if (!empty($Historique["fille"])) : ?>
                                                            <?php $historyAttachment = (valimexVendorViewing() ? valimexSellerPrivateDocPrefix('historique') : '../Storage/historique/') . rawurlencode($Historique['fille']); ?>
                                                            <div class="mt-2">
                                                                <img class="rounded image-zoomable border" 
                                                                     src="<?= parcelText($historyAttachment) ?>"
                                                                     alt="Pièce jointe" 
                                                                     style="max-width: 150px; max-height: 100px;"
                                                                     onclick="openImagePreview(this.src)">
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </li>
                                            <?php endforeach; ?>
                                            
                                            <?php if(empty($Historiques)): ?>
                                                <div class="text-center text-muted p-3">Aucun historique disponible.</div>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </div>

                            </div>

                            <!-- Right Content : Détails Vendeur & Adresse -->
                            <div class="col-12 col-lg-4">
                                <div class="card mb-6">
                                    <div class="card-header">
                                        <h5 class="card-title m-0">Détails du Vendeur</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="d-flex justify-content-start align-items-center mb-4">
                                            <div class="avatar me-3">
                                                <img src="<?= Cdn_URL_ ?>doc/avatars/<?= htmlspecialchars($Ramassage["vendeur_profile"]) ?>" alt="Avatar" class="rounded-circle" />
                                            </div>
                                            <div class="d-flex flex-column">
                                                <h6 class="mb-0"><?= htmlspecialchars($Ramassage["vendeur_name"]) ?></h6>
                                                <small class="text-muted"><?= parcelText(sellerPickupBonText($Ramassage['vendeur_ville'])) ?></small>
                                            </div>
                                        </div>
                                        <ul class="list-unstyled mb-0">
                                            <li class="d-flex align-items-center mb-2">
                                                <i class="ti ti-phone-call ti-sm me-2 text-primary"></i>
                                                <span><?= htmlspecialchars($Ramassage["vendeur_phone"]) ?></span>
                                            </li>
                                        </ul>
                                    </div>
                                </div>

                                <div class="card mb-6">
                                    <div class="card-header">
                                        <h5 class="card-title m-0">Adresse de Ramassage</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="d-flex align-items-center mb-2">
                                            <i class="ti ti-map-pin ti-sm me-2 text-primary"></i>
                                            <span class="fw-medium"><?= parcelText(sellerPickupBonText($Ramassage['vendeur_ville'])) ?></span>
                                        </div>
                                        <p class="mb-3 ps-4 text-muted"><?= parcelText(sellerPickupBonText($Ramassage['vendeur_adresse'])) ?></p>
                                        <hr>
                                        <h6 class="mb-1 text-uppercase text-muted" style="font-size: 0.75rem;">Note / Commentaire</h6>
                                        <p class="mb-0"><?= nl2br(parcelText(sellerPickupBonText($Ramassage['commentaire']))) ?: '<i class="text-muted">Aucune note.</i>' ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Modal Lightbox (Image Preview) -->
                        <div class="modal fade" id="imagePreviewModal" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content bg-transparent border-0 shadow-none">
                                    <div class="modal-body text-center position-relative">
                                        <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-2" data-bs-dismiss="modal" aria-label="Close" style="z-index: 10;"></button>
                                        <img id="previewImageSrc" src="" alt="Aperçu" class="img-fluid rounded shadow-lg" style="max-height: 85vh;">
                                        <div class="mt-3">
                                            <a id="downloadImageBtn" href="" download class="btn btn-primary"><i class="ti ti-download me-2"></i> Télécharger</a>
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

    <!-- Core JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    
    <!-- Vendors JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <!-- Main JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    
    <!-- Page JS -->
    <script>
        // Fonction pour ouvrir la Lightbox
        function openImagePreview(url) {
            const modal = new bootstrap.Modal(document.getElementById('imagePreviewModal'));
            document.getElementById('previewImageSrc').src = url;
            document.getElementById('downloadImageBtn').href = url; // Permet de télécharger l'image
            modal.show();
        }

        // Initialisation de DataTable
        $(document).ready(function() {
            var dt_ajax_table = $('.dt-colis');
            if (dt_ajax_table.length) {
                dt_ajax_table.dataTable({
                    processing: true,
                    order: [], // On garde l'ordre PHP
                    dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end mt-n6 mt-md-0"f>><"table-responsive"t><"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
                    language: {
                        search: "Rechercher:",
                        lengthMenu: "Afficher _MENU_ colis",
                        info: "Affichage de _START_ à _END_ sur _TOTAL_ colis",
                        paginate: {
                            next: '<i class="ti ti-chevron-right ti-sm"></i>',
                            previous: '<i class="ti ti-chevron-left ti-sm"></i>'
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>
