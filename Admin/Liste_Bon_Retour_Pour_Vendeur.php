<?php
include "Config/config.php";
require 'operations/verify.php';


// Liste de tous les vendeurs
$queryVendeurs = "
    SELECT id, code_vendeur, nom_store
    FROM vendeurs
    ORDER BY nom_store ASC
";

$stmtVendeurs = $pdo->query($queryVendeurs);
$vendeurs = $stmtVendeurs->fetchAll(PDO::FETCH_ASSOC);

// Récupération des bons de retour VENDEUR
$query = "SELECT * FROM bons_retour_vendeur ORDER BY date_creation DESC";
$stmt = $pdo->query($query);
?>

<!doctype html>
<html lang="fr"
    class="valimex-admin light-style layout-compact layout-menu-fixed"
    dir="ltr"
    data-theme="theme-semi-dark"
    data-assets-path="<?= Cdn_URL_ ?>assets/"
    data-template="vertical-menu-template-starter"
    data-style="light">

<head>
    <meta charset="utf-8" />
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1" />
    <title>VALIMEX | Bons de Retour Vendeur</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap"
        rel="stylesheet" />
    <link rel="stylesheet"
        href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet"
        href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet"
        href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet"
        href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet"
        href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" /> <!-- DataTables -->
    <link
        rel="stylesheet"
        href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
    <link
        rel="stylesheet"
        href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css">
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
</head>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container"> <?php include 'includes/Menu.php'; ?> <div class="layout-page"> <?php include 'includes/Navbar.php'; ?> <div class="content-wrapper">
                    <div class="flex-grow-1 container-p-y container-fluid">
                        <h4 class="py-3 mb-4">
                            Bons de Retour Vendeurs
                        </h4>
                        <div class="card">
                            <div
                                class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    Liste des Bons Vendeurs
                                </h5> <button
                                    type="button"
                                    class="btn btn-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalAjouterBon"> <i class="ti ti-plus me-sm-1"></i> <span class="d-none d-sm-inline-block">
                                        Ajouter un Bon
                                    </span> </button>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive text-nowrap">
                                    <table
                                        id="tableBonsRetourVendeur"
                                        class="table table-hover dt-responsive nowrap"
                                        style="width:100%">
                                        <thead>
                                            <tr>
                                                <th>Référence</th>
                                                <th>Vendeur</th>
                                                <th>Zone / Hub</th>
                                                <th>Annulé</th>
                                                <th>Refusé</th>
                                                <th>Total Retour</th>
                                                <th>Statut</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody class="table-border-bottom-0"> <?php if ($stmt && $stmt->rowCount() > 0) {
                                                                                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {                                           ?> <tr> <!-- Référence -->
                                                        <td> <span class="fw-medium"> <?= htmlspecialchars($row['reference']) ?> </span> </td>
                                                        <!-- VENDEUR -->
                                                        <td> <?= htmlspecialchars(
                                                                                            $row['vendeur_name']
                                                                                                ?? 'Vendeur #' . $row['vendeur_id']
                                                                                        ) ?> </td>
                                                        <!-- HUB -->
                                                        <td> <?= htmlspecialchars(
                                                                                            $row['hub_name']
                                                                                                ?? 'Hub #' . $row['hub_id']
                                                                                        ) ?> </td>
                                                        <!-- ANNULÉ -->
                                                        <td class="text-warning fw-bold"> <?= number_format($row['num_annule']) ?> Colis </td>
                                                        <!-- REFUSÉ -->
                                                        <td class="text-danger fw-bold"> <?= number_format($row['num_refuse']) ?> Colis </td>
                                                        <!-- TOTAL RETOUR -->
                                                        <td class="fw-bold"> <?= number_format($row['num_retour']) ?> Colis </td>
                                                        <!-- STATUT -->
                                                        <td> <span
                                                                class="badge bg-label-<?= $classList[$row['statu']] ?>"> <?= htmlspecialchars($row['statu']) ?> </span> </td>
                                                        <!-- ACTIONS -->
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <!-- PDF VENDEUR --> <a
                                                                    href="<?= Cdn_URL_ ?>PDF/Bon_Retour_Vendeur?id=<?= $row['id'] ?>"
                                                                    class="btn btn-icon btn-text-info waves-effect waves-light rounded-pill"
                                                                    title="Imprimer le bon"
                                                                    target="_blank"> <i class="ti ti-printer"></i> </a>
                                                                <!-- MODIFIER BROUILLON --> <?php if ($row['statu'] == 'Brouillon'): ?> <a
                                                                        href="Bon_Retour_Vendeur?id=<?= urlencode($row['reference']) ?>"
                                                                        class="btn btn-icon btn-text-primary waves-effect waves-light rounded-pill"
                                                                        title="Modifier le bon"> <i class="ti ti-edit"></i> </a> <?php endif; ?>
                                                            </div>
                                                        </td>
                                                    </tr> <?php                                               }
                                                                                }                                           ?> </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php include 'includes/Footer.php'; ?> <div class="content-backdrop fade"></div>
                </div>
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
    </div>
    <!-- ================================================= -->
    <!-- MODAL AJOUTER BON VENDEUR -->
    <!-- ================================================= -->
    <div
        class="modal fade"
        id="modalAjouterBon"
        tabindex="-1"
        aria-hidden="true">

        <div
            class="modal-dialog modal-dialog-centered"
            role="document">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title">
                        Générer un Bon de Retour Vendeur
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close">
                    </button>

                </div>

                <form method="POST" action="operations/Add/ajouter_bon_retour_vendeur.php">
                    <div class="modal-body">

                        <!-- VENDEUR -->
                        <div class="mb-3">

                            <label
                                for="vendeur_id"
                                class="form-label">

                                Sélectionner le Vendeur

                            </label>

                            <select
                                id="vendeur_id"
                                name="vendeur_id"
                                class="form-select"
                                required>

                                <option value="">
                                    Choisir un vendeur...
                                </option>

                                <?php foreach ($vendeurs as $vendeur): ?>

                                    <option value="<?= (int)$vendeur['id'] ?>">

                                        <?= htmlspecialchars($vendeur['nom_store']) ?>

                                        <?php if (!empty($vendeur['code_vendeur'])): ?>
                                            - <?= htmlspecialchars($vendeur['code_vendeur']) ?>
                                        <?php endif; ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <small class="form-text text-muted">
                                Sélectionnez le vendeur pour générer son bon de retour.
                            </small>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-label-secondary"
                            data-bs-dismiss="modal">

                            Annuler

                        </button>

                        <button
                            type="submit"
                            class="btn btn-primary">

                            Générer le Bon

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>
    <!-- Scripts -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <!-- DataTables -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <!-- DataTable -->
    <script>
        $(document).ready(function() {
            $('#tableBonsRetourVendeur').DataTable({
                responsive: true,
                language: {
                    url: '<?= Cdn_URL_ ?>assets/js/datatables-fr.json'
                },
                order: []
            });
        });
    </script>


</body>

</html>