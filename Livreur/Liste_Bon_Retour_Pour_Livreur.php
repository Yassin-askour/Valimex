<?php
include "Config/config.php";
require 'operations/verify.php';

// Utilisation de PDO f blast mysqli
$query = "SELECT * FROM bons_retour_livreur ORDER BY date_creation DESC";
$stmt = $pdo->query($query); // Ila kant smyat la variable dyal base de données 3ndk hia $pdo, beddel $conn b $pdo
?>
<!doctype html>
<html lang="en" class="light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <title><?= $CompanyName ?> | Bons de Retour Livreur</title>

    <?php require_once __DIR__ . '/../Config/Favicon_Head.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />

    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />

    <!-- DataTables Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">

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

                        <h4 class="py-3 mb-4">
                            <span class="text-muted fw-light">Comptabilité /</span> Bons de Retour Livreurs
                        </h4>

                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Liste des Bons</h5>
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
                                                                    <!-- <a href="Details_Bon_Retour_Livreur?id=<?= $row['id'] ?>" class="btn btn-icon btn-text-primary waves-effect waves-light rounded-pill" title="Modifier le bon">
                                                                        <i class="ti ti-edit"></i>
                                                                    </a> -->
                                                                    <a href="operations/Modifier/Valide_Bon_Retour?id=<?= $row['id'] ?>" class="btn btn-icon btn-text-success waves-effect waves-light rounded-pill" title="Imprimer le bon">
                                                                        <i class="ti ti-copy-check"></i>
                                                                    </a>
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

    <!-- Modal : Ajouter un Bon -->
    <div class="modal fade" id="modalAjouterBon" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Générer un Bon de Paiement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="operations/ajouter_bon.php">
                    <div class="modal-body">
                        <!-- Remplacez ces options par des données venant de votre DB si possible -->
                        <div class="mb-3">
                            <label for="hub_id" class="form-label">Sélectionner le Hub</label>
                            <select id="hub_id" name="hub_id" class="form-select" required>
                                <option value="">Choisir un Hub...</option>
                                <option value="1">Casablanca Hub</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="livreur_id" class="form-label">Sélectionner le Livreur</label>
                            <select id="livreur_id" name="livreur_id" class="form-select" required>
                                <option value="">Choisir un livreur...</option>
                                <option value="1">Amine</option>
                            </select>
                            <small class="form-text text-muted">Le système récupèrera automatiquement les colis livrés et non payés de ce livreur.</small>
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

    <!-- Modal : Ajouter un Paiement -->
    <div class="modal fade" id="modalAjouterPaiement" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="titreModalPaiement">Enregistrer un Paiement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="operations/Edit/Payer_Bons_Paiement_Livreurs" enctype="multipart/form-data">
                    <div class="modal-body">
                        <!-- Input caché pour stocker l'ID du bon -->
                        <input type="hidden" name="bon_id" id="form_bon_id" value="">

                        <div class="alert alert-info d-flex align-items-center" role="alert">
                            <span class="alert-icon text-info me-2">
                                <i class="ti ti-info-circle ti-xs"></i>
                            </span>
                            Reste à payer pour ce bon : <strong class="ms-1 text-danger" id="display_reste_payer">0.00 DH</strong>
                        </div>

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label" for="montant_paye">Montant Payé (DH)</label>
                                <!-- L'attribut max empêchera le livreur de payer plus que ce qu'il reste -->
                                <input type="number" step="0.01" id="montant_paye" name="montant_paye" class="form-control" required />
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="methode_paiement">Méthode</label>
                                <select id="methode_paiement" name="methode_paiement" class="form-select" required>
                                    <option value="Espece">Espèce</option>
                                    <option value="Virement">Virement</option>
                                    <option value="Application">Application / Wafacash</option>
                                </select>
                            </div>
                            <div class="col-12 mt-3">
                                <label class="form-label" for="recu_file">Reçu de paiement (Optionnel)</label>
                                <input type="file" id="recu_file" name="recu_file" class="form-control" accept="image/*,.pdf" />
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Fermer</button>
                        <button type="submit" class="btn btn-success">Enregistrer le paiement</button>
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
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>

    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>

    <!-- Script personnalisé pour DataTables et l'injection des données dans le Modal -->
    <script>
        $(document).ready(function() {
            // 1. Initialisation de la DataTable
            $('#tableBonsPaiement').DataTable({
                responsive: true,
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/fr-FR.json', // Traduction en Français
                },
                order: [
                    [0, 'desc']
                ] // Trier par référence ou ID décroissant par défaut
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