<?php
include "Config/config.php";
require 'operations/verify.php';

// Utilisation de PDO f blast mysqli
$query = "SELECT * FROM bons_retour_livreur ORDER BY date_creation DESC";
$stmt = $pdo->query($query); // Ila kant smyat la variable dyal base de données 3ndk hia $pdo, beddel $conn b $pdo
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VALIMEX | Bons de Retour Livreur</title>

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
                            <span class="text-muted fw-light">Comptabilité /</span> Bons de Retour Livreurs
                        </h4>

                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Liste des Bons</h5>
                                <a href="Ajouter_Bon_Retour" class="btn btn-primary">
                                    <i class="ti ti-plus me-sm-1"></i> <span class="d-none d-sm-inline-block">Ajouter un Bon</span>
                                </a>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive text-nowrap">
                                    <table id="tableBonsPaiement" class="table table-hover dt-responsive nowrap" style="width:100%">
                                        <thead>
                                            <tr>
                                                <th>Référence</th>
                                                <th>Livreur</th>
                                                <th>Zone / Hub</th>
                                                <th>Annule</th>
                                                <th>Refuse</th>
                                                <th>Total Retour</th>
                                                <th>Statut</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody class="table-border-bottom-0">
                                            <?php
                                            // Boucle pour afficher les données de la base de données
                                            if ($stmt && $stmt->rowCount() > 0) {
                                                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) { ?>
                                                    <tr>
                                                        <td><span class="fw-medium"><?= htmlspecialchars($row['reference']) ?></span></td>
                                                        <td><?= htmlspecialchars($row['livreur_name'] ?? 'Livreur #' . $row['livreur_id']) ?></td>
                                                        <td><?= htmlspecialchars($row['hub_name'] ?? 'Hub #' . $row['hub_id']) ?></td>
                                                        <td class="text-warning fw-bold"><?= number_format($row['num_annule']) ?> Colis</td>
                                                        <td class="text-danger fw-bold"><?= number_format($row['num_refuse']) ?> Colis</td>
                                                        <td class="fw-bold"><?= number_format($row['num_retour']) ?> Colis</td>
                                                        <td><span class="badge bg-label-<?= $classList[$row['statu']] ?>"><?= htmlspecialchars($row['statu']) ?></span></td>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <?php if ($row['statu'] == 'Paye') { ?>
                                                                    <!-- Statut Payé : Lecture seule (Eye) -->
                                                                    <!-- <a href="Details_Bon_Livreur.php?id=<?= $row['id'] ?>" class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill" title="Voir les détails">
                                                                <i class="ti ti-eye"></i>
                                                            </a> -->
                                                                <?php } else { ?>
                                                                    <!-- Statut Non Payé : Modification possible (Edit) -->
                                                                    <!-- <a href="Details_Bon_Livreur.php?id=<?= $row['id'] ?>" class="btn btn-icon btn-text-primary waves-effect waves-light rounded-pill" title="Modifier le bon">
                                                                <i class="ti ti-edit"></i>
                                                            </a> -->
                                                                    <!-- Bouton Ajouter Paiement (Passe les données avec data-*) -->
                                                                    <!-- <button class="btn btn-icon btn-text-success waves-effect waves-light rounded-pill btn-ajouter-paiement" 
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#modalAjouterPaiement"
                                                                    data-id="<?= $row['id'] ?>"
                                                                    data-ref="<?= htmlspecialchars($row['reference']) ?>"
                                                                    data-reste="<?= $row['reste_a_payer'] ?>"
                                                                    title="Ajouter Paiement">
                                                                <i class="ti ti-cash"></i>
                                                            </button> -->
                                                                <?php } ?>

                                                                <!-- Bouton Imprimer PDF -->
                                                                <a href="<?= Cdn_URL_ ?>PDF/Bon_Retour?id=<?= $row['id'] ?>" class="btn btn-icon btn-text-info waves-effect waves-light rounded-pill" title="Imprimer le bon" target="_blank">
                                                                    <i class="ti ti-printer"></i>
                                                                </a>
                                                                <?php if ($row['statu'] == 'Brouillon'): ?>
                                                                    <a href="Bon_Retour_Livreur?id=<?= $row['reference'] ?>" class="btn btn-icon btn-text-primary waves-effect waves-light rounded-pill" title="Imprimer le bon">
                                                                        <i class="ti ti-edit"></i>
                                                                    </a>
                                                                    <!-- <a href="operations/Edit/Valide_Bon_Retour?id=<?= $row['id'] ?>" class="btn btn-icon btn-text-success waves-effect waves-light rounded-pill" title="Imprimer le bon">
                                                                        <i class="ti ti-copy-check"></i>
                                                                    </a> -->
                                                                <?php endif; ?>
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

    <!-- Script personnalisé pour DataTables et l'injection des données dans le Modal -->
    <script>
        $(document).ready(function() {
            // 1. Initialisation de la DataTable
            $('#tableBonsPaiement').DataTable({
                responsive: true,
                language: {
                    url: '<?= Cdn_URL_ ?>assets/js/datatables-fr.json', // Traduction en Français
                },
                order: [] // Conserver l'ordre initial par date de création
            });

            // 2. Remplissage automatique du modal Paiement
            // On utilise $(document).on() bach ykhdem m3a la pagination dyal DataTables
            $(document).on('click', '.btn-ajouter-paiement', function() {
                // Récupération des données depuis les attributs data-* du bouton cliqué
                let bonId = $(this).data('id');
                let reference = $(this).data('ref');
                let reste = parseFloat($(this).data('reste')).toFixed(2);

                // Injection des données dans le modal
                $('#form_bon_id').val(bonId);
                $('#titreModalPaiement').text('Enregistrer un Paiement - ' + reference);
                $('#display_reste_payer').text(reste + ' DH');

                // Pré-remplir l'input du montant par le reste à payer et mettre un max
                $('#montant_paye').val(reste);
                $('#montant_paye').attr('max', reste);
            });
        });
    </script>
</body>

</html>
