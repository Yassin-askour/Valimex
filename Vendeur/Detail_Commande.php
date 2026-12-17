<?php
require "Config/config.php";
require 'operations/verify.php';
if (valimexManagedAccess('seller')) {
    $workspaceRole = 'seller';
    $workspaceTitle = 'Détail du colis';
    $managedSection = 'parcels';
    $workspaceView = __DIR__ . '/../Config/Managed_Portal_View.php';
    require __DIR__ . '/../Config/Portal_Workspace.php';
    exit;
}

require __DIR__ . '/includes/Payment_Status.php';
require __DIR__ . '/includes/Parcel_Record.php';
require __DIR__ . '/includes/Parcel_Pricing.php';
$colisId = $_GET['id'] ?? '';
$Colis = is_string($colisId) && $colisId !== '' ? findSellerParcel($pdo, $user_id, $colisId) : null;
if (!$Colis) {
    message('Colis introuvable.', 'List_Colis', 'error');
}
$Historiques = parcelTrackingTimeline($pdo, $Colis, includeArchiveEvents: true);
$labelCode = $Colis['colis_id'];
$photoName = basename((string) $Colis['photo']);
$productLines = [];
if ($Colis['source'] === 'expeditions') {
    $lines = $pdo->prepare('SELECT title, stock_reference, photo, quantity FROM expedition_stock_items WHERE expedition_id = ? ORDER BY stock_item_id');
    $lines->execute([$Colis['id']]);
    $productLines = $lines->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!doctype html>
<html lang="fr" class="valimex-seller light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <!-- Icons -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/flag-icons.css" />
    <!-- Core CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <!-- Vendors CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-checkboxes-jquery/datatables.checkboxes.css" />
    <!-- Page CSS -->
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
                        <div
                            class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-6 row-gap-4">
                            <div class="d-flex flex-column justify-content-center">
                                <div class="mb-1">
                                    <span class="h5"><?= $sellerEscape($Colis["colis_id"]) ?></span>
                                    <?= sellerParcelStatusBadge($Colis['status_code'], $Colis['statu']) ?>
                                    <?= sellerPaymentBadge($Colis['payment']) ?>
                                </div>
                                <p class="mb-0"><?= $Colis["creation_date_text"] ?></p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12 col-lg-8">
                                <div class="card mb-6">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h5 class="card-title m-0">Détails de la commande</h5>
                                    </div>
                                    <div class="card-datatable table-responsive">
                                        <div class="table-responsive">
                                            <table class="table table-sm">
                                                <thead>
                                                    <tr>
                                                        <th>Produit</th>
                                                        <th>Quantité</th>
                                                        <th>Étiquette</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="table-border-bottom-0">
                                                    <?php if ($productLines): ?>
                                                        <?php foreach ($productLines as $index => $line): ?>
                                                            <tr>
                                                                <td>
                                                                    <?php if ($image = sellerStockPhoto($line['photo'])): ?>
                                                                        <img width="36" height="36" class="rounded me-2 object-fit-cover" src="<?= $sellerEscape($image) ?>" alt="">
                                                                    <?php endif; ?>
                                                                    <strong><?= $sellerEscape($line['title']) ?></strong>
                                                                    <small class="d-block"><?= $sellerEscape($line['stock_reference']) ?></small>
                                                                </td>
                                                                <td><?= (int) $line['quantity'] ?></td>
                                                                <td>
                                                                    <?php if ($index === 0): ?>
                                                                        <a href="<?= parcelText(valimexSellerLabelUrl('Etiquette_A4', ['id' => $labelCode])) ?>" target="_blank" rel="noopener">A4</a>
                                                                        <a href="<?= parcelText(valimexSellerLabelUrl('Etiquette_10cm', ['id' => $labelCode])) ?>" target="_blank" rel="noopener">10 × 7</a>
                                                                        <a href="<?= parcelText(valimexSellerLabelUrl('Etiquette_Carre', ['id' => $labelCode])) ?>" target="_blank" rel="noopener">10 × 10</a>
                                                                    <?php endif; ?>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                    <tr>
                                                        <td class="sorting_1">
                                                            <div class="d-flex justify-content-start align-items-center text-nowrap">
                                                                <div class="avatar-wrapper">
                                                                    <div class="avatar avatar-sm me-3"><img src="<?= Cdn_URL_ ?><?= $photoName === '' || $photoName === 'product.png' ? 'assets/img/avatars/product.png' : 'doc/Articles/' . rawurlencode($photoName) ?>" alt="" class="rounded-2"></div>
                                                                </div>
                                                                <div class="d-flex flex-column">
                                                                    <h6 class="text-heading mb-0"><?= $sellerEscape($Colis["title"]) ?></h6>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td><?= $Colis["quantites"] ?></td>
                                                        <td>
                                                            <span class="p-0" href="javascript:void(0);" style="width: auto;">
                                                                <a class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill dropdown-toggle hide-arrow" id="dropdownMenuButtonIcon2" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                                    <i class="ti ti-sticker-2"></i>
                                                                </a>
                                                                <ul class="dropdown-menu" aria-labelledby="dropdownMenuButtonIcon2">
                                                                    <li>
                                                                        <a class="dropdown-item d-flex align-items-center" target="_blank" href="<?= parcelText(valimexSellerLabelUrl('Etiquette_A4', ['id' => $labelCode])) ?>">
                                                                            <i class="ti ti-file scaleX-n1-rtl"></i>Formate A4
                                                                        </a>
                                                                    </li>
                                                                    <li>
                                                                        <a class="dropdown-item d-flex align-items-center" target="_blank" href="<?= parcelText(valimexSellerLabelUrl('Etiquette_10cm', ['id' => $labelCode])) ?>">
                                                                            <i class="ti ti-rectangle-vertical scaleX-n1-rtl"></i> 10cm x 7cm
                                                                        </a>
                                                                    </li>
                                                                    <li>
                                                                        <a class="dropdown-item d-flex align-items-center" target="_blank" href="<?= parcelText(valimexSellerLabelUrl('Etiquette_Carre', ['id' => $labelCode])) ?>">
                                                                            <i class="ti ti-box-model-2 scaleX-n1-rtl"></i> 10cm x 10cm
                                                                        </a>
                                                                    </li>
                                                                </ul>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="card-body border-top">
                                        <dl class="row gy-2 mb-2">
                                            <div class="col-6 col-xl-3"><dt>Montant à encaisser</dt><dd class="mb-0"><?= $sellerEscape($Colis['prix']) ?> DH</dd></div>
                                            <div class="col-6 col-xl-3"><dt>Livraison</dt><dd class="mb-0"><?= $sellerEscape($Colis['tarif']) ?> DH</dd></div>
                                            <?php if (!empty($Colis['tarif_confirme_at'])): ?>
                                                <div class="col-6 col-xl-3"><dt>Annulation</dt><dd class="mb-0"><?= $sellerEscape($Colis['frais_retour']) ?> DH</dd></div>
                                                <div class="col-6 col-xl-3"><dt>Refus</dt><dd class="mb-0"><?= $sellerEscape($Colis['frais_refus']) ?> DH</dd></div>
                                            <?php endif; ?>
                                        </dl>
                                        <?php if (!empty($Colis['tarif_confirme_at'])): ?>
                                            <p class="mb-2">Délai prévu · <?= $sellerEscape($Colis['delai_min_confirme']) ?>–<?= $sellerEscape($Colis['delai_max_confirme']) ?> h</p>
                                        <?php endif; ?>
                                        <dl class="row gy-2 mb-0">
                                            <?php foreach (['ouvrir' => 'Ouvrir', 'echange' => 'Échange', 'fragile' => 'Fragile', 'essayage' => 'Essayage'] as $field => $label): ?>
                                                <div class="col-6 col-xl-3"><dt><?= $label ?></dt><dd class="mb-0"><?= ($Colis[$field] ?? '') === 'oui' ? 'Oui' : 'Non' ?></dd></div>
                                            <?php endforeach; ?>
                                        </dl>
                                        <?php if (!empty($Colis['commentaire'])): ?><p class="mt-3 mb-0"><?= $sellerEscape($Colis['commentaire']) ?></p><?php endif; ?>
                                    </div>
                                </div>
                                <div class="card mb-6 row">
                                    <div class="card-header">
                                        <h5 class="card-title m-0">Suivi du colis</h5>
                                    </div>
                                    <div class="card-body pt-1">
                                        <?php if (!$Historiques): ?><p class="text-muted mb-0">Aucune activité enregistrée pour ce colis.</p><?php endif; ?>
                                        <ul class="timeline pb-0 mb-0">
                                            <?php foreach ($Historiques as $index => $Historique): ?>
                                                <li class="timeline-item timeline-item-transparent">
                                                    <span class="timeline-point timeline-point-primary"></span>
                                                    <div class="timeline-event">
                                                        <div class="timeline-header">
                                                            <h6 class="mb-0">
                                                                <?= sellerParcelStatusBadge($Historique['status_code'], $Historique['statu']) ?>
                                                                <?php if ($index === 0): ?><small class="ms-2 text-muted">Dernier événement</small><?php endif; ?>
                                                            </h6>
                                                            <small class="text-muted"><i class="ti ti-alarm ti-md" aria-hidden="true"></i> <?= $sellerEscape($Historique['date_text']) ?></small>
                                                        </div>
                                                        <p class="mt-2 mb-1"><?= $sellerEscape($Historique['description']) ?></p>
                                                        <?php if (!empty($Historique['action_par'])): ?>
                                                            <small class="text-muted"><?= $sellerEscape($Historique['action_par']) ?></small>
                                                        <?php endif; ?>
                                                        <?php if (!empty($Historique['location'])): ?>
                                                            <small class="text-muted"><i class="ti ti-map-pin" aria-hidden="true"></i> <?= $sellerEscape($Historique['location']) ?></small>
                                                        <?php endif; ?>
                                                    </div>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-lg-4">
                                <div class="card mb-6">
                                    <div class="card-header">
                                        <h5 class="card-title m-0">Détails du Client</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="d-flex justify-content-start align-items-center mb-6">
                                            <div class="avatar me-3">
                                                <img src="<?= Cdn_URL_ ?>assets/img/avatars/1.png" alt="Avatar" class="rounded-circle" />
                                            </div>
                                            <div class="d-flex flex-column">
                                                <a href="javascript:void(0)" class="text-body text-nowrap">
                                                    <h6 class="mb-0"><?= $sellerEscape($Colis["client_name"]) ?></h6>
                                                </a>
                                                <span><?= $sellerEscape($Colis["client_ville"]) ?></span>
                                            </div>
                                        </div>
                                        <hr>
                                        <div class="d-flex justify-content-between">
                                            <h6 class="mb-1">Coordonnées</h6>
                                        </div>
                                        <p class="mb-0">Téléphone: <?= $sellerEscape($Colis["client_phone"]) ?></p>
                                    </div>
                                </div>

                                <div class="card mb-6">
                                    <div class="card-header d-flex justify-content-between">
                                        <h5 class="card-title m-0">Adresse de livraison</h5>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-0"><?= $sellerEscape($Colis["client_ville"]) ?></p>
                                        <p class="mb-0"><?= $sellerEscape(trim(($Colis["client_quartier"] ?? '') . ' ' . $Colis["client_adresse"])) ?></p>
                                        <hr>
                                        <p class="mb-0">Commentaire : <?= $Colis["commentaire"] ?></p>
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
        <!-- Overlay -->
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
    <!-- Vendors JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <!-- Main JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <!-- Page JS -->
    <script>
        var dt_ajax_table = $('.datatables-ajax');
        if (dt_ajax_table.length) {
            var dt_ajax = dt_ajax_table.dataTable({
                processing: true,
                order: [],
                dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end mt-n6 mt-md-0"f>><"table-responsive"t><"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
                language: {
                    paginate: {
                        next: '<i class="ti ti-chevron-right ti-sm"></i>',
                        previous: '<i class="ti ti-chevron-left ti-sm"></i>'
                    }
                }
            });
        }
    </script>
</body>

</html>
