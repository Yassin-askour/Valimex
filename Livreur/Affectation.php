<?php
require "Config/config.php";
require 'operations/verify.php';



$bon_livraison = $_GET['bon_livraison'] ?? null;
if (!$bon_livraison) {
    message("bon livraison invalide.", "Ajouter_Bons_Livraison", "error");
}

$query = "SELECT livreur_id FROM bon_sous_livreur WHERE bon_livraison = :bon_livraison AND bon_livraison_statu = 'Brouillon'";
$stmt = $pdo->prepare($query);
$stmt->execute(['bon_livraison' => $bon_livraison]);
$Bon = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$Bon) {
    message("Ce bon n'est plus disponible pour modification.", "Affectation", "error");
}
?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Affectation des colis — VALIMEX</title>
    <meta name="description" content="" />
    <?php require_once __DIR__ . '/../Config/Favicon_Head.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&ampdisplay=swap" rel="stylesheet" />
    <!-- Icons -->
    <!-- Fonts -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/flag-icons.css" />
    <!-- Core CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <!-- Vendors CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css " />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />
    <!-- Page CSS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js?v=2"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <style>
        .flash-error {
            background-color: red !important;
            transition: background-color 0.5s ease;
        }

        .flash-warning {
            background-color: var(--admin-accent) !important;
            transition: background-color 0.5s ease;
        }

        .flash-success {
            background-color: var(--admin-green) !important;
            transition: background-color 0.5s ease;
        }

        span.select2-container.select2-container--default.select2-container--open {
            z-index: 99999;
        }
    </style>
    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
</head>

<body style="overflow-x: hidden;">
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php include 'includes/Menu.php'; ?>
            <div class="layout-page">
                <?php include 'includes/Navbar.php'; ?>
                <div class="content-wrapper">
                    <div class="flex-grow-1 container-p-y container-fluid">
                        <div class="row g-6">
                            <div class="col-lg-6 col-12">
                                <div class="card">
                                    <div class="card-header d-flex justify-content-between">
                                        <div class="card-title mb-0">
                                            <h5 class="mb-1">Colis de La Même Zone</h5>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <table id="Colis-Meme-Zone" class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Colis</th>
                                                    <th>Vendeur name</th>
                                                    <th>Colis id</th>
                                                    <th>Ville</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody class="table-border-bottom-0">
                                                <script>
                                                    function Get_Colis_Meme_Zone() {
                                                        fetch(`operations/Get/Colis_Meme_Livreur.php?bon_livraison=${encodeURIComponent("<?= $bon_livraison ?? ''; ?>")}`)
                                                            .then(response => response.json())
                                                            .then(data => {
                                                                let table = $('#Colis-Meme-Zone').DataTable();
                                                                table.clear();
                                                                data.forEach(coli => {
                                                                    table.row.add([
                                                                        `<div class="d-flex justify-content-start align-items-center text-nowrap">
                                                                        <div class="avatar-wrapper">
                                                                            <div class="avatar avatar-sm me-3">
                                                                                <img src="<?= Vendeur_URL_ ?>doc/Articles/${coli.photo}" alt="${coli.title}" class="rounded-2">
                                                                            </div>
                                                                        </div>
                                                                        <div class="d-flex flex-column">
                                                                            <h6 class="text-heading mb-0">${coli.title.length > 20 ? coli.title.substring(0, 20) + '...' : coli.title}</h6>
                                                                            <small>Prix: ${coli.prix} Dh</small>
                                                                        </div>
                                                                    </div>`,
                                                                        coli.vendeur_name,
                                                                        coli.colis_id,
                                                                        coli.client_ville,
                                                                        `<span class="p-0" href="javascript:void(0);" style="width: auto;">
                                                                        <a class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill dropdown-toggle hide-arrow"
                                                                            data-bs-toggle="dropdown">
                                                                            <i class="ti ti-sticker-2"></i>
                                                                        </a>
                                                                        <ul class="dropdown-menu">
                                                                            <li>
                                                                                <a class="dropdown-item d-flex align-items-center" href="<?= parcelText(Livreur_URL_) ?>operations/Get/Document?document=Etiquette_A4&amp;id=${coli.colis_id}" target="_blank">
                                                                                    <i class="ti ti-file scaleX-n1-rtl"></i> Formate A4
                                                                                </a>
                                                                            </li>
                                                                            <li>
                                                                                <a class="dropdown-item d-flex align-items-center" href="<?= parcelText(Livreur_URL_) ?>operations/Get/Document?document=Etiquette_10cm&amp;id=${coli.colis_id}" target="_blank">
                                                                                    <i class="ti ti-sticker-2 scaleX-n1-rtl"></i> 10cm x 7cm
                                                                                </a>
                                                                            </li>
                                                                        </ul>
                                                                        <a class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill text-success AddColis"
                                                                            data-id="${coli.colis_id}">
                                                                            <i class="ti ti-corner-up-right-double"></i>
                                                                        </a>
                                                                    </span>`
                                                                    ]);
                                                                });
                                                                table.draw(); // تحديث الجدول
                                                            })
                                                            .catch(error => console.error("Error fetching data:", error));
                                                    }
                                                </script>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-6 col-sm-6">
                                <div class="card mb-6">
                                    <div class="card-header d-flex justify-content-between">
                                        <div class="card-title mb-0">
                                            <h5 class="mb-1">Colis Avec Livreur (<span class="Colis_Avec_Livreur_Number">0</span>)</h5>
                                        </div>
                                        <div>
                                            <button class="btn rounded-pill border-0 p-2 me-n1 waves-effect waves-light show" type="button" id="reloadTable">
                                                <i class="ti ti-reload ti-md text-muted"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <table id="Colis_Avec_Livreur" class="table table-striped" style="width:100%">
                                            <thead>
                                                <tr>
                                                    <th>Colis</th>
                                                    <th>Vendeur name</th>
                                                    <th>Colis id</th>
                                                    <th>Ville</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody id="Colis_Avec_Livreur">
                                                <script>
                                                    function Get_Colis_Avec_Livreur() {
                                                        fetch(`operations/Get/bon_affectation_colis.php?bon_livraison=${encodeURIComponent("<?= $bon_livraison ?? ''; ?>")}`)
                                                            .then(response => response.json())
                                                            .then(data => {
                                                                let table = $('#Colis_Avec_Livreur').DataTable();
                                                                table.clear();
                                                                Colis_Avec_Livreur_Number = 0;
                                                                data.forEach(coli => {
                                                                    Colis_Avec_Livreur_Number++;
                                                                    table.row.add([
                                                                        `<div class="d-flex justify-content-start align-items-center text-nowrap">
                                                                            <div class="avatar-wrapper">
                                                                                <div class="avatar avatar-sm me-3">
                                                                                    <img src="<?= Vendeur_URL_ ?>doc/Articles/${coli.photo}" alt="${coli.title}" class="rounded-2">
                                                                                </div>
                                                                            </div>
                                                                            <div class="d-flex flex-column">
                                                                                <h6 class="text-heading mb-0">${coli.title.length > 20 ? coli.title.substring(0, 20) + '...' : coli.title}</h6>
                                                                                <small>Prix: ${coli.prix} Dh</small>
                                                                            </div>
                                                                        </div>`,
                                                                        coli.vendeur_name,
                                                                        coli.colis_id,
                                                                        coli.client_ville,
                                                                        `<span class="p-0" href="javascript:void(0);" style="width: auto;">
                                                                            <a class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill dropdown-toggle hide-arrow"
                                                                                data-bs-toggle="dropdown">
                                                                                <i class="ti ti-sticker-2"></i>
                                                                            </a>
                                                                            <ul class="dropdown-menu">
                                                                                <li>
                                                                                    <a class="dropdown-item d-flex align-items-center" href="<?= parcelText(Livreur_URL_) ?>operations/Get/Document?document=Etiquette_A4&amp;id=${coli.colis_id}" target="_blank">
                                                                                        <i class="ti ti-file scaleX-n1-rtl"></i> Formate A4
                                                                                    </a>
                                                                                </li>
                                                                                <li>
                                                                                    <a class="dropdown-item d-flex align-items-center" href="<?= parcelText(Livreur_URL_) ?>operations/Get/Document?document=Etiquette_10cm&amp;id=${coli.colis_id}" target="_blank">
                                                                                        <i class="ti ti-sticker-2 scaleX-n1-rtl"></i> 10cm x 7cm
                                                                                    </a>
                                                                                </li>
                                                                            </ul>
                                                                            <a class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill text-danger RemoveColis"
                                                                                data-id="${coli.colis_id}">
                                                                                <i class="ti ti-x"></i>
                                                                            </a>
                                                                        </span>`
                                                                    ]);
                                                                });
                                                                table.draw();
                                                                $(".Colis_Avec_Livreur_Number").text(Colis_Avec_Livreur_Number);
                                                            })
                                                            .catch(error => console.error("Error fetching data:", error));
                                                    }
                                                </script>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <audio id="successSound" src="success.mp3"></audio>
                        <audio id="errorSound" src="error.mp3"></audio>
                        <audio id="warningSound" src="warning.mp3"></audio>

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

    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <!-- Main JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
    <!-- Page JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script>
        // ====================== Add Colis To Bon Livraison ======================
        $(document).on("click", ".AddColis", function() {
            console.log("X")
            let colisId = $(this).attr("data-id");
            let bon_livraison = new URLSearchParams(window.location.search).get("bon_livraison");

            if (!colisId || !bon_livraison) {
                return;
            }

            $.ajax({
                url: "operations/Modifier/Colis_To_Livreur.php",
                type: "POST",
                data: {
                    colis_id: colisId,
                    bon_livraison: bon_livraison
                },
                dataType: "json",
                success: function(response) {
                    let statusClass = response.success ? "success" : (response.warning ? "warning" : "error");
                    document.getElementById(`${statusClass}Sound`).play();
                    $("body").addClass(`flash-${statusClass}`);
                    $("#reloadTable").click();

                    let alertElement = $('#JsAlert .alert');
                    alertElement.removeClass('alert-success alert-warning alert-danger');

                    if (Object.keys(response)[0] == "success") {
                        alertElement.addClass(`alert-success`);
                        alertElement.text(response.success);
                        Get_Colis_Meme_Zone();
                        Get_Colis_Avec_Livreur();
                    } else if (Object.keys(response)[0] == "warning") {
                        alertElement.addClass(`alert-warning`);
                        alertElement.text(response.warning);
                    } else if (Object.keys(response)[0] == "error") {
                        alertElement.addClass(`alert-danger`);
                        alertElement.text(response.error);
                    }

                    $('#JsAlert').removeClass('d-none');
                    setTimeout(function() {
                        $('#JsAlert').fadeOut(function() {
                            $(this).addClass('d-none');
                        });
                    }, 5000);

                    setTimeout(() => $("body").removeClass(`flash-${statusClass}`), 1000);
                }
            });
        });
        $(document).on("click", ".RemoveColis", function() {
            console.log("XZ")
            let colisId = $(this).attr("data-id");
            let bon_livraison = new URLSearchParams(window.location.search).get("bon_livraison");

            if (!colisId || !bon_livraison) {
                return;
            }

            $.ajax({
                url: "operations/Modifier/Remove_From_Livreur.php",
                type: "POST",
                data: {
                    colis_id: colisId,
                    bon_livraison: bon_livraison
                },
                dataType: "json",
                success: function(response) {
                    let statusClass = response.success ? "success" : (response.warning ? "warning" : "error");
                    document.getElementById(`${statusClass}Sound`).play();
                    $("body").addClass(`flash-${statusClass}`);
                    $("#reloadTable").click();

                    let alertElement = $('#JsAlert .alert');
                    alertElement.removeClass('alert-success alert-warning alert-danger');

                    if (Object.keys(response)[0] == "success") {
                        alertElement.addClass(`alert-success`);
                        alertElement.text(response.success);
                        Get_Colis_Meme_Zone();
                        Get_Colis_Avec_Livreur();
                    } else if (Object.keys(response)[0] == "warning") {
                        alertElement.addClass(`alert-warning`);
                        alertElement.text(response.warning);
                    } else if (Object.keys(response)[0] == "error") {
                        alertElement.addClass(`alert-danger`);
                        alertElement.text(response.error);
                    }

                    $('#JsAlert').removeClass('d-none');
                    setTimeout(function() {
                        $('#JsAlert').fadeOut(function() {
                            $(this).addClass('d-none');
                        });
                    }, 5000);

                    setTimeout(() => $("body").removeClass(`flash-${statusClass}`), 1000);
                }
            });
        });

        window.onload = function() {
            Get_Colis_Meme_Zone();
            Get_Colis_Avec_Livreur();
        };
        // ====================== Colis de La Même Zone Table ======================
        // var dt_articles_table = $('#Colis-Meme-Zone');
        // if (dt_articles_table.length) {
        //     dt_articles_table.dataTable({
        //         processing: true,
        //         order: [],
        //         dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end mt-n6 mt-md-0"f>><"table-responsive"t><"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
        //         language: {
        //             paginate: {
        //                 next: '<i class="ti ti-chevron-right ti-sm"></i>',
        //                 previous: '<i class="ti ti-chevron-left ti-sm"></i>'
        //             }
        //         }
        //     });
        // }
    </script>
</body>

</html>