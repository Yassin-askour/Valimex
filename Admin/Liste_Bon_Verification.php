<?php
    include "Config/config.php";
    require 'operations/verify.php';

    // Mapping des couleurs des badges selon le statut
    $classList = [
        'Brouillon' => 'warning',
        'Verifie'   => 'info',
        'Valide'    => 'success'
    ];

    // Utilisation de PDO
    $query = "SELECT * FROM bons_verification ORDER BY date_creation DESC";
    $stmt = $pdo->query($query);
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VALIMEX | Bons de Vérification</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />
    
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    
    <!-- DataTables Bootstrap 5 CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css">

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
                        
                        <h4 class="py-3 mb-4">
                            <span class="text-muted fw-light"></span> Bons de Vérification
                        </h4>

                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Liste des Bons de Vérification</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive text-nowrap">
                                    <table id="tableBonsVerification" class="table table-hover dt-responsive nowrap" style="width:100%">
                                        <thead>
                                            <tr>
                                                <th>Référence</th>
                                                <th>Livreur</th>
                                                <th>Zone / Hub</th>
                                                <th>N° Colis</th>
                                                <th>Statut</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody class="table-border-bottom-0">
                                            <?php 
                                            if ($stmt && $stmt->rowCount() > 0) {
                                                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                    $statutClass = $classList[$row['statu']] ?? 'secondary';
                                            ?>
                                            <tr>
                                                <td><span class="fw-medium"><?= htmlspecialchars($row['reference']) ?></span></td>
                                                <td><?= htmlspecialchars($row['livreur_name'] ?? 'Livreur #'.$row['livreur_id']) ?></td>
                                                <td>
                                                    <?= htmlspecialchars($row['zone_name'] ?? 'Zone #'.$row['zone_id']) ?> 
                                                    <span class="text-muted">/ <?= htmlspecialchars($row['hub_name'] ?? 'Hub #'.$row['hub_id']) ?></span>
                                                </td>
                                                <td class="fw-bold"><?= number_format($row['num_colis']) ?></td>
                                                <td><span class="badge bg-label-<?= $statutClass ?>"><?= htmlspecialchars($row['statu']) ?></span></td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <?php if ($row['statu'] == 'Brouillon') { ?>
                                                            <!-- Brouillon : Modification possible -->
                                                            <!-- <a href="Details_Bon_Verification.php?id=<?= $row['id'] ?>" class="btn btn-icon btn-text-primary waves-effect waves-light rounded-pill" title="Modifier / Vérifier le bon">
                                                                <i class="ti ti-edit"></i>
                                                            </a> -->
                                                        <?php } else { ?>
                                                            <!-- Verifie ou Valide : Lecture seule -->
                                                            <a href="Details_Bon_Verification.php?id=<?= $row['id'] ?>" class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill" title="Voir les détails">
                                                                <i class="ti ti-eye"></i>
                                                            </a>
                                                        <?php } ?>

                                                        <!-- Bouton Imprimer PDF -->
                                                        <a href="<?= Cdn_URL_ ?>PDF/Bon_Verification?id=<?= $row['id'] ?>" class="btn btn-icon btn-text-info waves-effect waves-light rounded-pill" title="Imprimer le bon" target="_blank">
                                                            <i class="ti ti-printer"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php 
                                                } 
                                            }
                                            ?>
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
    </div>

    <!-- ============================================== -->
    <!-- MODALS -->
    <!-- ============================================== -->

    <!-- Modal : Ajouter un Bon de Vérification -->
    <div class="modal fade" id="modalAjouterBon" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Générer un Bon de Vérification</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="operations/ajouter_bon_verification.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="hub_id" class="form-label">Sélectionner le Hub</label>
                            <select id="hub_id" name="hub_id" class="form-select" required>
                                <option value="">Choisir un Hub...</option>
                                <option value="1">Casablanca Hub</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="zone_id" class="form-label">Sélectionner la Zone</label>
                            <select id="zone_id" name="zone_id" class="form-select">
                                <option value="">Choisir une zone...</option>
                                <option value="1">Zone A</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="livreur_id" class="form-label">Sélectionner le Livreur</label>
                            <select id="livreur_id" name="livreur_id" class="form-select" required>
                                <option value="">Choisir un livreur...</option>
                                <option value="1">Amine</option>
                            </select>
                            <small class="form-text text-muted">Le système récupèrera automatiquement les colis à vérifier pour ce livreur.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Générer le Bon</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts de base -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    
    <!-- DataTables Scripts -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>

    <!-- Script personnalisé pour DataTables -->
    <script>
        $(document).ready(function() {
            $('#tableBonsVerification').DataTable({
                responsive: true,
                language: {
                    url: '<?= Cdn_URL_ ?>assets/js/datatables-fr.json',
                },
                order: [[ 0, 'desc' ]]
            });
        });
    </script>
</body>
</html>