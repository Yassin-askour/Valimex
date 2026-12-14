<?php
include "Config/config.php";
require 'operations/verify.php';

if (valimexManagedAccess('admin')) {
    $workspaceRole = 'admin';
    $workspaceTitle = 'Paiements';
    $managedSection = 'seller-payments';
    $workspaceView = __DIR__ . '/../Config/Managed_Portal_View.php';
    require __DIR__ . '/../Config/Portal_Workspace.php';
    exit;
}

// Jib les demandes dyal payment
$stmt = $pdo->query("SELECT * FROM payment ORDER BY date_creation DESC");
$paiements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Nombre par status (statistiques fo9)
$stats = $pdo->query("SELECT 
        SUM(statu = 'Demande') AS demandes,
        SUM(statu = 'En Cour') AS encours,
        SUM(statu = 'Payé') AS payes,
        SUM(revenu_total) AS total_revenu
        FROM payment")->fetch(PDO::FETCH_ASSOC);

// Format dyal prix (dh)
function formatPrix($n)
{
    return number_format($n, 0, '.', ' ') . ' DH';
}
?>
<!doctype html>
<html lang="fr" class="valimex-admin light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>VALIMEX | Paiements Vendeurs</title>
    <meta name="description" content="Tableau de bord vendeur - VitLiv" />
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
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/animate-css/animate.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/flatpickr/flatpickr.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <style>
        .prix {
            font-weight: 600;
            font-family: monospace;
        }

        .table-vendeurs th {
            background: #f8f8fa;
            font-weight: 600;
            text-transform: uppercase;
            font-size: .72rem;
            letter-spacing: .5px;
        }

        .table-vendeurs tr:hover {
            background: #fafafe;
        }

        .btn-action {
            padding: .35rem .5rem;
            border-radius: .375rem;
        }

        .stat-card {
            border: none;
            border-radius: 12px;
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

                        <!-- Header -->
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h4 class="mb-1"><i class="ti ti-cash me-2"></i>Demandes de Paiement Vendeurs</h4>
                                <p class="text-muted mb-0">Gestion des paiements et revenus des vendeurs</p>
                            </div>
                        </div>

                        <!-- Statistiques -->
                        <div class="row g-3 mb-4">
                            <div class="col-md-3 col-sm-6">
                                <div class="card stat-card shadow-sm">
                                    <div class="card-body d-flex align-items-center">
                                        <div class="avatar me-3 rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;background:#fff2e6;">
                                            <i class="ti ti-file-invoice text-warning fs-4"></i>
                                        </div>
                                        <div>
                                            <div class="text-muted small">Demandes</div>
                                            <h5 class="mb-0"><?= (int)$stats['demandes'] ?></h5>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="card stat-card shadow-sm">
                                    <div class="card-body d-flex align-items-center">
                                        <div class="avatar me-3 rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;background:#e7f0ff;">
                                            <i class="ti ti-loader text-info fs-4"></i>
                                        </div>
                                        <div>
                                            <div class="text-muted small">En Cours</div>
                                            <h5 class="mb-0"><?= (int)$stats['encours'] ?></h5>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="card stat-card shadow-sm">
                                    <div class="card-body d-flex align-items-center">
                                        <div class="avatar me-3 rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;background:#e6f8ee;">
                                            <i class="ti ti-circle-check text-success fs-4"></i>
                                        </div>
                                        <div>
                                            <div class="text-muted small">Payés</div>
                                            <h5 class="mb-0"><?= (int)$stats['payes'] ?></h5>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="card stat-card shadow-sm">
                                    <div class="card-body d-flex align-items-center">
                                        <div class="avatar me-3 rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;background:#fdeef4;">
                                            <i class="ti ti-coins text-danger fs-4"></i>
                                        </div>
                                        <div>
                                            <div class="text-muted small">Total Revenu</div>
                                            <h5 class="mb-0"><?= formatPrix($stats['total_revenu'] ?? 0) ?></h5>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Table -->
                        <div class="card shadow-sm">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="ti ti-list me-2"></i>Liste des paiements</h5>
                                <input type="text" id="searchInput" class="form-control form-control-sm w-auto" placeholder="Rechercher...">
                            </div>
                            <div class="table-responsive text-nowrap">
                                <table class="table table-vendeurs mb-0" id="paymentsTable">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Référence</th>
                                            <th>Vendeur</th>
                                            <th>Colis</th>
                                            <th class="text-center">Qté</th>
                                            <th class="text-end">Prix Total</th>
                                            <th class="text-end">Frais</th>
                                            <th class="text-end">Revenu</th>
                                            <th class="text-center">Statut</th>
                                            <th>Date Création</th>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($paiements): ?>
                                            <?php foreach ($paiements as $p):
                                                $badge = [
                                                    'Demande' => 'bg-label-warning',
                                                    'En Cour' => 'bg-label-info',
                                                    'Payé'    => 'bg-label-success'
                                                ][$p['statu']] ?? 'bg-label-secondary';
                                            ?>
                                                <tr>
                                                    <td><?= $p['id'] ?></td>
                                                    <td><span class="badge bg-label-dark">#<?= htmlspecialchars($p['reference']) ?></span></td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="avatar avatar-sm me-2">
                                                                <span class="avatar-initial rounded-circle bg-label-primary">
                                                                    <?= strtoupper(substr($p['vendeur_name'], 0, 1)) ?>
                                                                </span>
                                                            </div>
                                                            <span><?= htmlspecialchars($p['vendeur_name']) ?></span>
                                                        </div>
                                                    </td>
                                                    <td><small class="text-muted"><?= mb_strimwidth($p['colis_list'] ?? '-', 0, 30, '...') ?></small></td>
                                                    <td class="text-center"><?= $p['quantity'] ?></td>
                                                    <td class="text-end prix"><?= formatPrix($p['prix_total']) ?></td>
                                                    <td class="text-end prix text-danger"><?= formatPrix($p['frait_total']) ?></td>
                                                    <td class="text-end prix text-success"><?= formatPrix($p['revenu_total']) ?></td>
                                                    <td class="text-center">
                                                        <span class="badge <?= $badge ?>"><?= $p['statu'] ?></span>
                                                    </td>
                                                    <td><small><?= date('d/m/Y H:i', strtotime($p['date_creation'])) ?></small></td>
                                                    <td class="text-center">
                                                        <!-- Modifier -->
                                                        <a href="edit_payment.php?id=<?= $p['id'] ?>"
                                                            class="btn btn-sm btn-label-secondary btn-action"
                                                            title="Modifier">
                                                            <i class="ti ti-edit"></i>
                                                        </a>
                                                        <!-- PDF -->
                                                        <a href="<?= Cdn_URL_ . 'PDF/Bon_Paiement_V?id=' . $p['id'] ?>"
                                                            class="btn btn-sm btn-label-danger btn-action"
                                                            title="Voir PDF" target="_blank">
                                                            <i class="ti ti-file-type-pdf"></i>
                                                        </a>
                                                        <!-- Marquer payé (ila mazal machi payé) -->
                                                        <?php if ($p['statu'] !== 'Payé'): ?>
                                                            <button type="button"
                                                                class="btn btn-sm btn-label-success btn-action btn-payer"
                                                                data-id="<?= $p['id'] ?>"
                                                                data-name="<?= htmlspecialchars($p['vendeur_name']) ?>"
                                                                title="Marquer comme payé">
                                                                <i class="ti ti-cash-banknote"></i>
                                                            </button>
                                                        <?php else: ?>
                                                            <small class="text-success d-block mt-1">
                                                                <i class="ti ti-check"></i> <?= $p['date_paiement'] ? date('d/m/Y', strtotime($p['date_paiement'])) : '' ?>
                                                            </small>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="11" class="text-center py-4 text-muted">
                                                    <i class="ti ti-inbox fs-2 d-block mb-2"></i>
                                                    Walou demandes dyal payment
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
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
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.js"></script>
    <script>
        // DataTable : pagination + tri + recherche (optimisé pour un grand nombre de lignes)
        const paymentsTable = $('#paymentsTable').DataTable({
            pageLength: 25,
            lengthMenu: [10, 25, 50, 100, {
                label: 'Tout',
                value: -1
            }],
            order: [], // garde l'ordre initial (date de création décroissante)
            processing: true,
            language: {
                url: '<?= Cdn_URL_ ?>assets/js/datatables-fr.json'
            },
            dom: "<'row align-items-center'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
                "<'row'<'col-sm-12'tr>>" +
                "<'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
        });

        // Recherche personnalisée connectée à la DataTable
        $('#searchInput').on('keyup', function() {
            paymentsTable.search(this.value).draw();
        });

        // Confirmation élégante avant de marquer comme payé (SweetAlert2)
        $(document).on('click', '.btn-payer', function() {
            const id = $(this).data('id');
            const name = $(this).data('name');
            Swal.fire({
                title: 'Confirmer le paiement',
                text: 'Voulez-vous marquer la demande de paiement de ' + name + ' comme payée ?',
                icon: 'question',
                iconColor: '#71dd37',
                showCancelButton: true,
                confirmButtonText: '<i class="ti ti-check me-1"></i> Oui, marquer payé',
                cancelButtonText: 'Annuler',
                reverseButtons: true,
                focusCancel: true,
                customClass: {
                    confirmButton: 'btn btn-success me-2',
                    cancelButton: 'btn btn-label-secondary'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'post';
                    form.action = 'operations/Edit/payer_Bon_Paiement.php';
                    for (const [key, value] of Object.entries({id, auth_csrf: <?= json_encode(valimexFormToken('settle-seller-payment')) ?>})) {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = key;
                        input.value = value;
                        form.append(input);
                    }
                    document.body.append(form);
                    form.submit();
                }
            });
        });

        // Toast de succès après redirection (si ?paid=1 présent dans l'URL)
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('paid') === '1') {
            Swal.fire({
                icon: 'success',
                title: 'Paiement confirmé',
                text: 'La demande a été marquée comme payée avec succès.',
                timer: 2500,
                showConfirmButton: false,
                toast: true,
                position: 'top-end'
            });

            // Nettoie l'URL
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    </script>
</body>

</html>
