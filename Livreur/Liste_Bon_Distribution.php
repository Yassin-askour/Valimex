<?php
    include "Config/config.php";
    require 'operations/verify.php';

    // Njbdo ga3 les bons mn la base de données
    $stmt = $pdo->query("SELECT * FROM bon_distribution ORDER BY id DESC");
    $bons = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Njbdo ga3 les livreurs actifs mn la base de données mara we7da
    $stmt_livreurs = $pdo->query("SELECT id, nom_complet, zone_id FROM livreurs WHERE statut = 'Active'");
    $tous_livreurs = $stmt_livreurs->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="fr" class="light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <title><?= $CompanyName ?? 'LogiTrack Pro' ?> | Liste Bon Distribution</title>
    <meta name="description" content="" />
    
    <?php require_once __DIR__ . '/../Config/Favicon_Head.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />
    
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />

    <!-- CSS dyal Bootstrap Select (Selectpicker) -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />

    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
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
                            <h4 class="fw-bold py-2 mb-0">
                                <span class="text-muted fw-light"></span> Liste Bon Distribution
                            </h4>
                            <a href="Ajouter_Bon_Distribution.php" class="btn btn-primary">
                                <i class="ti ti-plus me-1"></i> Nouveau Bon
                            </a>
                        </div>

                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive text-nowrap">
                                    <table class="table table-hover table-striped" id="BonsTable">
                                        <thead>
                                            <tr>
                                                <th>Référence</th>
                                                <th>Livreur</th>
                                                <th>Hub / Zone</th>
                                                <th class="text-center">Colis</th>
                                                <th>Statut</th>
                                                <th>Date Création</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody class="table-border-bottom-0">
                                            <?php foreach ($bons as $bon): ?>
                                                <tr>
                                                    <td>
                                                        <a href="Bon_Distribution.php?id=<?= htmlspecialchars($bon['reference']) ?>" class="fw-bold text-primary">
                                                            <?= htmlspecialchars($bon['reference']) ?>
                                                        </a>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="avatar avatar-sm me-2">
                                                                <span class="avatar-initial rounded-circle bg-label-dark"><i class="ti ti-user"></i></span>
                                                            </div>
                                                            <span class="fw-semibold"><?= htmlspecialchars($bon['livreur_name'] ?? 'N/A') ?></span>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span class="d-block text-heading mb-1"><?= htmlspecialchars($bon['hub_name'] ?? 'N/A') ?></span>
                                                        <small class="text-muted"><?= htmlspecialchars($bon['zone_name'] ?? 'N/A') ?></small>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge bg-label-dark rounded-pill fs-6"><?= $bon['num_colis'] ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-label-<?= $classList[$bon["statu"]] ?>"><?= htmlspecialchars($bon['statu']) ?></span>
                                                    </td>
                                                    <td>
                                                        <?= date('d/m/Y H:i', strtotime($bon['date_creation'])) ?>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <a href="Bon_Distribution.php?id=<?= htmlspecialchars($bon['reference']) ?>" class="btn btn-icon btn-sm btn-primary me-2" title="<?= $bon['statu'] == 'Brouillon' ? 'Continuer le Scan' : 'Voir les détails' ?>">
                                                                <i class="ti ti-<?= $bon['statu'] == 'Brouillon' ? 'barcode' : 'eye' ?>"></i>
                                                            </a>
                                                            
                                                            <div class="dropdown">
                                                                <button type="button" class="btn btn-icon btn-sm btn-label-secondary dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                                                    <i class="ti ti-dots-vertical"></i>
                                                                </button>
                                                                <ul class="dropdown-menu dropdown-menu-end">
                                                                    <li>
                                                                        <a class="dropdown-item" href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#changeLivreurModal_<?= $bon['id'] ?>">
                                                                            <i class="ti ti-user-edit me-2"></i> Changer Livreur
                                                                        </a>
                                                                    </li>
                                                                    <?php if ($bon['statu'] == 'Brouillon'): ?>
                                                                    <!-- <li>
                                                                        <a class="dropdown-item text-success" href="operations/Edit/Enregistrer_Bon_Distribution?id=<?= $bon['id'] ?>">
                                                                            <i class="ti ti-device-floppy me-2"></i> Enregistrer
                                                                        </a>
                                                                    </li> -->
                                                                    <?php endif; ?>
                                                                    <?php if ($bon['statu'] == 'Validé'): ?>
                                                                    <li>
                                                                        <a class="dropdown-item text-success" href="operations/Edit/Devalider_Bon_Distribution?id=<?= $bon['id'] ?>">
                                                                            <i class="ti ti-device-floppy me-2"></i> Dévalider
                                                                        </a>
                                                                    </li>
                                                                    <?php endif; ?>
                                                                </ul>
                                                            </div>
                                                        </div>

                                                        <!-- Modal Changer Livreur -->
                                                        <div class="modal fade" id="changeLivreurModal_<?= $bon['id'] ?>" tabindex="-1" aria-hidden="true">
                                                            <div class="modal-dialog modal-dialog-centered" role="document">
                                                                <div class="modal-content">
                                                                    <div class="modal-header">
                                                                        <h5 class="modal-title">Changer le livreur - <?= htmlspecialchars($bon['reference']) ?></h5>
                                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                    </div>
                                                                    <form action="operations/Edit/Changer_Livreur.php" method="POST">
                                                                        <div class="modal-body">
                                                                            <input type="hidden" name="bon_id" value="<?= $bon['id'] ?>">
                                                                            
                                                                            <!-- Design dyal selectpicker li tlbti -->
                                                                            <div class="mb-3">
                                                                                <label class="form-label" for="nouveau_livreur_id_<?= $bon['id'] ?>">Sélectionner un Livreur <span class="text-danger">*</span></label>
                                                                                <select id="nouveau_livreur_id_<?= $bon['id'] ?>" name="nouveau_livreur_id" class="my-custom-select w-100" data-style="btn-default" data-live-search="true" required>
                                                                                    <option value="" disabled selected>Choisir un Livreur...</option>
                                                                                    <?php 
                                                                                        // Filtrage dyal les livreurs 3la 7sab zone_id dyal had lbon
                                                                                        foreach($tous_livreurs as $livreur): 
                                                                                            if ($livreur['zone_id'] == $bon['zone_id']): 
                                                                                    ?>
                                                                                        <option value="<?= $livreur['id'] ?>"><?= htmlspecialchars($livreur['nom_complet']) ?></option>
                                                                                    <?php 
                                                                                            endif;
                                                                                        endforeach; 
                                                                                    ?>
                                                                                </select>
                                                                            </div>

                                                                        </div>
                                                                        <div class="modal-footer">
                                                                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Annuler</button>
                                                                            <button type="submit" class="btn btn-primary">Confirmer</button>
                                                                        </div>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <!-- Fin Modal -->

                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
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

    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    
    <!-- JS dyal Bootstrap Select (Selectpicker) -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>

    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
<script>
    $(document).ready(function() {
        var table = $('#BonsTable');
        if (table.length) {
            table.DataTable({
                order: [[5, 'desc']],
                dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end mt-n6 mt-md-0"f>><"table-responsive"t><"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
                language: {
                    search: "",
                    searchPlaceholder: "Rechercher...",
                    lengthMenu: "Afficher _MENU_ bons",
                    info: "Affichage de _START_ à _END_ sur _TOTAL_ bons",
                    infoEmpty: "Aucun bon disponible",
                    zeroRecords: "Aucun bon trouvé",
                    paginate: {
                        next: '<i class="ti ti-chevron-right ti-sm"></i>',
                        previous: '<i class="ti ti-chevron-left ti-sm"></i>'
                    }
                }
            });
        }

        // 1. Fach ybda l'modale yt7al -> Initialiser Selectpicker
        $('.modal').on('show.bs.modal', function () {
            $(this).find('.my-custom-select').selectpicker();
        });

        // 2. Fach ytsad l'modale -> Msa7 Selectpicker bach may-tdobelch
        $('.modal').on('hidden.bs.modal', function () {
            $(this).find('.my-custom-select').selectpicker('destroy');
        });
    });
</script>
</body>
</html>