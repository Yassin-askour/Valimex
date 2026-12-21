<?php
require "Config/config.php";
require 'operations/verify.php';

if (isset($_GET["id"])) {
    $Ramassage_id = $_GET["id"];
    $stmt = $pdo->prepare("SELECT * FROM ramassage WHERE id = ? AND livreur_id = ?");
    $stmt->execute([$Ramassage_id, $user_id]);
    $Ramassage = $stmt->fetch();
    if (!$Ramassage) {
        header('Location: ' . Livreur_URL_ . 'Ramassage_Colis');
        exit();
    }
    if ($Ramassage['type'] === 'Stock') {
        require __DIR__ . '/includes/Stock_Pickup_Detail.php';
        return;
    }

    $sql = "SELECT * FROM historique WHERE code = :code ORDER BY id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':code', $Ramassage["ramassage_id"]);
    $stmt->execute();
    $Historiques = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $colisList = explode(',', $Ramassage["colis_list"]);

    $colisList = array_map('trim', $colisList);
    $placeholders = implode(',', array_fill(0, count($colisList), '?'));
    $sql = "SELECT * FROM active_legacy_parcels WHERE colis_id IN ($placeholders) ORDER BY id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($colisList);
    $Colis = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $pdo = null;
} else {
    header('Location: ' . Livreur_URL_ . 'Ramassage_Colis');
    exit();
}
?>
<!doctype html>
<html lang="fr" class="valimex-courier light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-courier" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Détail du ramassage — VALIMEX</title>
    <meta name="description" content="" />
    <?php require_once __DIR__ . '/../Config/Favicon_Head.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&ampdisplay=swap" rel="stylesheet" />

    <!-- Icons -->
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
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-checkboxes-jquery/datatables.checkboxes.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/@form-validation/form-validation.css" />

    <!-- Page CSS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js?v=2"></script>

    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
</head>

<body>
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <!-- Menu -->
            <?php include 'includes/Menu.php'; ?>
            <!-- Layout container -->
            <div class="layout-page">
                <!-- Navbar -->
                <?php include 'includes/Navbar.php'; ?>
                <!-- Content wrapper -->
                <div class="content-wrapper">
                    <!-- Content -->
                    <div class="flex-grow-1 container-p-y container-fluid">
                        <div
                            class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-6 row-gap-4">
                            <div class="d-flex flex-column justify-content-center">
                                <div class="mb-1">
                                    <span class="h5">Code de Ramassage : <?= $Ramassage["ramassage_id"] ?></span>
                                    <span class="badge bg-label-<?= $classList[$Ramassage["statu"]] ?>"><?= $Ramassage["statu"] ?></span>
                                </div>
                                <p class="mb-0">Date de Création : <?= $Ramassage["creation_date_text"] ?></p>
                            </div>
                        </div>
                        <!-- Order Details Table -->
                        <div class="row">
                            <div class="col-12 col-lg-8">
                                <div class="card mb-6">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h5 class="card-title m-0">Détails de Colis</h5>
                                    </div>
                                    <div class="card-header justify-content-between align-items-center col-2 text-end">
                                        <span class="p-0" href="javascript:void(0);" style="width: auto;">
                                            <a class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill dropdown-toggle hide-arrow" id="dropdownMenuButtonIcon2" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                <i class="ti ti-sticker-2"></i>
                                            </a>
                                            <ul class="dropdown-menu" aria-labelledby="dropdownMenuButtonIcon2">
                                                <li>
                                                    <a class="dropdown-item d-flex align-items-center" target="_blank" href="<?= parcelText(Livreur_URL_) ?>operations/Get/Document?document=Etiquette_A4&amp;id=<?= $Ramassage["colis_list"] ?>">
                                                        <i class="ti ti-file scaleX-n1-rtl"></i>Formate A4
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item d-flex align-items-center" target="_blank" href="<?= parcelText(Livreur_URL_) ?>operations/Get/Document?document=Etiquette_10cm&amp;id=<?= $Ramassage["colis_list"] ?>">
                                                        <i class="ti ti-sticker-2 scaleX-n1-rtl"></i> 10cm x 7cm
                                                    </a>
                                                </li>
                                            </ul>
                                        </span>
                                    </div>
                                    <div class="card-datatable table-responsive">
                                        <div class="table-responsive">
                                            <table class="table table-sm">
                                                <thead>
                                                    <tr>
                                                        <th>produit</th>
                                                        <th>QTY</th>
                                                        <th>fragile</th>
                                                        <th>ouvrir</th>
                                                        <th>echange</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="table-border-bottom-0">
                                                    <?php foreach ($Colis as $Coli) : ?>
                                                        <tr>
                                                            <td class="sorting_1">
                                                                <div class="d-flex justify-content-start align-items-center text-nowrap">
                                                                    <div class="avatar-wrapper">
                                                                        <div class="avatar avatar-sm me-3"><img src="<?= Vendeur_URL_ ?>doc/Articles/<?= $Coli["photo"] ?>" alt="<?= $Coli["title"] ?>" class="rounded-2"></div>
                                                                    </div>
                                                                    <div class="d-flex flex-column">
                                                                        <h6 class="text-heading mb-0"><?= $Coli["title"] ?></h6><small>Prix: <?= $Coli["prix"] ?> Dh</small>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td><?= $Coli["quantites"] ?></td>
                                                            <td><?= $Coli["fragile"] ?></td>
                                                            <td><?= $Coli["ouvrir"] ?></td>
                                                            <td><?= $Coli["echange"] ?></td>
                                                            <td>
                                                                <span class="p-0" href="javascript:void(0);" style="width: auto;">
                                                                    <a class="btn btn-icon btn-text-secondary waves-effect waves-light rounded-pill dropdown-toggle hide-arrow" id="dropdownMenuButtonIcon2" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                                        <i class="ti ti-sticker-2"></i>
                                                                    </a>
                                                                    <ul class="dropdown-menu" aria-labelledby="dropdownMenuButtonIcon2">
                                                                        <li>
                                                                            <a class="dropdown-item d-flex align-items-center" target="_blank" href="<?= parcelText(Livreur_URL_) ?>operations/Get/Document?document=Etiquette_A4&amp;id=<?= $Coli["colis_id"] ?>">
                                                                                <i class="ti ti-file scaleX-n1-rtl"></i>Formate A4
                                                                            </a>
                                                                        </li>
                                                                        <li>
                                                                            <a class="dropdown-item d-flex align-items-center" target="_blank" href="<?= parcelText(Livreur_URL_) ?>operations/Get/Document?document=Etiquette_10cm&amp;id=<?= $Coli["colis_id"] ?>">
                                                                                <i class="ti ti-sticker-2 scaleX-n1-rtl"></i> 10cm x 7cm
                                                                            </a>
                                                                        </li>
                                                                    </ul>
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                <div class="card mb-6 row">
                                    <div class="card-header">
                                        <h5 class="card-title m-0">Activité d'expédition</h5>
                                    </div>
                                    <div class="card-body pt-1">
                                        <ul class="timeline pb-0 mb-0">
                                            <?php foreach ($Historiques as $Historique) :
                                                $statusClass = $classList[$Historique["statu"]] ?? ''; ?>
                                                <li class="timeline-item timeline-item-transparent ${borderClass}">
                                                    <span class="timeline-point timeline-point-primary"></span>
                                                    <div class="timeline-event">
                                                        <div class="timeline-header">
                                                            <h6 class="mb-0">
                                                                <span class="badge bg-label-<?= $statusClass ?>"><?= $Historique["statu"] ?></span>
                                                                <small>Par </small><b><?= $Historique["action_par"] ?></b>
                                                            </h6>
                                                            <small class="text-muted"><i class="ti ti-alarm ti-md"></i><?= $Historique["date_text"] ?></small>
                                                        </div>
                                                        <p class="mt-3 mb-3"><?= $Historique["commentaire"] ?></p>
                                                        <?php if ($Historique["fille"] != "" || $Historique["fille"] != null) : ?>
                                                            <div class="w-50">
                                                                <a href="../Storage/historique/<?= $Historique["fille"] ?>" target="_blank" onclick="event.stopPropagation();">
                                                                    <img class="d-block w-100" src="../Storage/historique/<?= $Historique["fille"] ?>" alt="First slide">
                                                                </a>
                                                            </div>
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
                                        <h5 class="card-title m-0">Détails du Vendeur</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="d-flex justify-content-start align-items-center mb-6">
                                            <div class="avatar me-3">
                                                <img src="<?= parcelText(Cdn_URL_ . 'doc/avatars/' . rawurlencode(basename($Ramassage['vendeur_profile'] ?: 'default_avatar.png'))) ?>" alt="" class="rounded-circle" />
                                            </div>
                                            <div class="d-flex flex-column">
                                                <a href="javascript:void(0)" class="text-body text-nowrap">
                                                    <h6 class="mb-0"><?= $Ramassage["vendeur_name"] ?></h6>
                                                </a>
                                                <span><?= $Ramassage["vendeur_ville"] ?></span>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <h6 class="mb-1">Coordonnées</h6>
                                        </div>
                                        <p class="mb-0">quantite : <?= $Ramassage["quantite"] ?></p>
                                        <p class="mb-0">Dernière Mise à Jour : <?= $Ramassage["last_uptade"] ?></p>
                                        <hr class="mb-0">
                                    </div>

                                    <div class="card-header py-0 mb-2">
                                        <h5 class="card-title m-0">Détails du Ramassage</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between">
                                            <h6 class="mb-0">Coordonnées</h6>
                                        </div>
                                        <p class="mb-0">Téléphone : <?= $Ramassage["vendeur_phone"] ?></p>
                                        <hr class="mb-0">
                                    </div>
                                </div>

                                <div class="card mb-6">
                                    <div class="card-header d-flex justify-content-between">
                                        <h5 class="card-title m-0">Adresse de livraison</h5>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-0">Ville : <?= $Ramassage["vendeur_ville"] ?></p>
                                        <p class="mb-0">Address : <?= $Ramassage["vendeur_adresse"] ?></p>
                                        <hr>
                                        <p class="mb-0">Commentaire : <?= $Ramassage["commentaire"] ?></p>
                                    </div>
                                </div>
                                <!-- <div class="card mb-6">
                                    <div class="card-header d-flex justify-content-between">
                                        <h5 class="card-title m-0">Billing address</h5>
                                        <h6 class="m-0">
                                            <a href=" javascript:void(0)" data-bs-toggle="modal" data-bs-target="#addNewAddress">Edit</a>
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-6">45 Roker Terrace <br />Latheronwheel <br />KW5 8NW,London <br />UK</p>
                                        <h5 class="mb-1">Mastercard</h5>
                                        <p class="mb-0">Card Number: ******4291</p>
                                    </div>
                                </div> -->
                            </div>
                        </div>

                        <!-- Edit User Modal -->
                        <!-- <div class="modal fade" id="editUser" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-simple modal-edit-user">
                                <div class="modal-content">
                                    <div class="modal-body">
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        <div class="text-center mb-6">
                                            <h4 class="mb-2">Edit User Information</h4>
                                            <p>Updating user details will receive a privacy audit.</p>
                                        </div>
                                        <form id="editUserForm" class="row g-6" onsubmit="return false">
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="modalEditUserFirstName">First Name</label>
                                                <input
                                                    type="text"
                                                    id="modalEditUserFirstName"
                                                    name="modalEditUserFirstName"
                                                    class="form-control"
                                                    placeholder="John"
                                                    value="John" />
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="modalEditUserLastName">Last Name</label>
                                                <input
                                                    type="text"
                                                    id="modalEditUserLastName"
                                                    name="modalEditUserLastName"
                                                    class="form-control"
                                                    placeholder="Doe"
                                                    value="Doe" />
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label" for="modalEditUserName">Username</label>
                                                <input
                                                    type="text"
                                                    id="modalEditUserName"
                                                    name="modalEditUserName"
                                                    class="form-control"
                                                    placeholder="johndoe007"
                                                    value="johndoe007" />
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="modalEditUserEmail">Email</label>
                                                <input
                                                    type="text"
                                                    id="modalEditUserEmail"
                                                    name="modalEditUserEmail"
                                                    class="form-control"
                                                    placeholder="example@domain.com"
                                                    value="example@domain.com" />
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="modalEditUserStatus">Status</label>
                                                <select
                                                    id="modalEditUserStatus"
                                                    name="modalEditUserStatus"
                                                    class="select2 form-select"
                                                    aria-label="Default select example">
                                                    <option selected>Status</option>
                                                    <option value="1">Active</option>
                                                    <option value="2">Inactive</option>
                                                    <option value="3">Suspended</option>
                                                </select>
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="modalEditTaxID">Tax ID</label>
                                                <input
                                                    type="text"
                                                    id="modalEditTaxID"
                                                    name="modalEditTaxID"
                                                    class="form-control modal-edit-tax-id"
                                                    placeholder="123 456 7890"
                                                    value="123 456 7890" />
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="modalEditUserPhone">Phone Number</label>
                                                <div class="input-group">
                                                    <span class="input-group-text">US (+1)</span>
                                                    <input
                                                        type="text"
                                                        id="modalEditUserPhone"
                                                        name="modalEditUserPhone"
                                                        class="form-control phone-number-mask"
                                                        placeholder="202 555 0111"
                                                        value="202 555 0111" />
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="modalEditUserLanguage">Language</label>
                                                <select
                                                    id="modalEditUserLanguage"
                                                    name="modalEditUserLanguage"
                                                    class="select2 form-select"
                                                    multiple>
                                                    <option value="">Select</option>
                                                    <option value="english" selected>English</option>
                                                    <option value="spanish">Spanish</option>
                                                    <option value="french">French</option>
                                                    <option value="german">German</option>
                                                    <option value="dutch">Dutch</option>
                                                    <option value="hebrew">Hebrew</option>
                                                    <option value="sanskrit">Sanskrit</option>
                                                    <option value="hindi">Hindi</option>
                                                </select>
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="modalEditUserCountry">Country</label>
                                                <select
                                                    id="modalEditUserCountry"
                                                    name="modalEditUserCountry"
                                                    class="select2 form-select"
                                                    data-allow-clear="true">
                                                    <option value="">Select</option>
                                                    <option value="Australia">Australia</option>
                                                    <option value="Bangladesh">Bangladesh</option>
                                                    <option value="Belarus">Belarus</option>
                                                    <option value="Brazil">Brazil</option>
                                                    <option value="Canada">Canada</option>
                                                    <option value="China">China</option>
                                                    <option value="France">France</option>
                                                    <option value="Germany">Germany</option>
                                                    <option value="India" selected>India</option>
                                                    <option value="Indonesia">Indonesia</option>
                                                    <option value="Israel">Israel</option>
                                                    <option value="Italy">Italy</option>
                                                    <option value="Japan">Japan</option>
                                                    <option value="Korea">Korea, Republic of</option>
                                                    <option value="Mexico">Mexico</option>
                                                    <option value="Philippines">Philippines</option>
                                                    <option value="Russia">Russian Federation</option>
                                                    <option value="South Africa">South Africa</option>
                                                    <option value="Thailand">Thailand</option>
                                                    <option value="Turkey">Turkey</option>
                                                    <option value="Ukraine">Ukraine</option>
                                                    <option value="United Arab Emirates">United Arab Emirates</option>
                                                    <option value="United Kingdom">United Kingdom</option>
                                                    <option value="United States">United States</option>
                                                </select>
                                            </div>
                                            <div class="col-12">
                                                <div class="form-check form-switch">
                                                    <input type="checkbox" class="form-check-input" id="editBillingAddress" />
                                                    <label for="editBillingAddress" class="switch-label">Use as a billing address?</label>
                                                </div>
                                            </div>
                                            <div class="col-12 text-center">
                                                <button type="submit" class="btn btn-primary me-3">Submit</button>
                                                <button
                                                    type="reset"
                                                    class="btn btn-label-secondary"
                                                    data-bs-dismiss="modal"
                                                    aria-label="Close">
                                                    Cancel
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div> -->
                        <!--/ Edit User Modal -->

                        <!-- Add New Address Modal -->
                        <!-- <div class="modal fade" id="addNewAddress" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-simple modal-add-new-address">
                                <div class="modal-content">
                                    <div class="modal-body">
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        <div class="text-center mb-6">
                                            <h4 class="address-title mb-2">Add New Address</h4>
                                            <p class="address-subtitle">Add new address for express delivery</p>
                                        </div>
                                        <form id="addNewAddressForm" class="row g-6" onsubmit="return false">
                                            <div class="col-12">
                                                <div class="row">
                                                    <div class="col-md mb-md-0 mb-4">
                                                        <div class="form-check custom-option custom-option-icon">
                                                            <label class="form-check-label custom-option-content" for="customRadioHome">
                                                                <span class="custom-option-body">
                                                                    <svg
                                                                        width="28"
                                                                        height="28"
                                                                        viewBox="0 0 28 28"
                                                                        fill="none"
                                                                        xmlns="http://www.w3.org/2000/svg">
                                                                        <path
                                                                            opacity="0.2"
                                                                            d="M16.625 23.625V16.625H11.375V23.625H4.37501V12.6328C4.37437 12.5113 4.39937 12.391 4.44837 12.2798C4.49737 12.1686 4.56928 12.069 4.65939 11.9875L13.4094 4.03592C13.5689 3.88911 13.7778 3.80762 13.9945 3.80762C14.2113 3.80762 14.4202 3.88911 14.5797 4.03592L23.3406 11.9875C23.4287 12.0706 23.4992 12.1706 23.548 12.2814C23.5969 12.3922 23.6231 12.5117 23.625 12.6328V23.625H16.625Z" />
                                                                        <path
                                                                            d="M23.625 23.625V12.6328C23.623 12.5117 23.5969 12.3922 23.548 12.2814C23.4992 12.1706 23.4287 12.0706 23.3406 11.9875L14.5797 4.03592C14.4202 3.88911 14.2113 3.80762 13.9945 3.80762C13.7777 3.80762 13.5689 3.88911 13.4094 4.03592L4.65937 11.9875C4.56926 12.069 4.49736 12.1686 4.44836 12.2798C4.39936 12.391 4.37436 12.5113 4.375 12.6328V23.625M1.75 23.625H26.25M16.625 23.625V17.5C16.625 17.2679 16.5328 17.0454 16.3687 16.8813C16.2046 16.7172 15.9821 16.625 15.75 16.625H12.25C12.0179 16.625 11.7954 16.7172 11.6313 16.8813C11.4672 17.0454 11.375 17.2679 11.375 17.5V23.625"
                                                                            stroke-width="2"
                                                                            stroke-linecap="round"
                                                                            stroke-linejoin="round" />
                                                                    </svg>
                                                                    <span class="custom-option-title">Home</span>
                                                                    <small> Delivery time (9am – 9pm) </small>
                                                                </span>
                                                                <input
                                                                    name="customRadioIcon"
                                                                    class="form-check-input"
                                                                    type="radio"
                                                                    value=""
                                                                    id="customRadioHome"
                                                                    checked />
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="col-md mb-md-0 mb-4">
                                                        <div class="form-check custom-option custom-option-icon">
                                                            <label class="form-check-label custom-option-content" for="customRadioOffice">
                                                                <span class="custom-option-body">
                                                                    <svg
                                                                        width="28"
                                                                        height="28"
                                                                        viewBox="0 0 28 28"
                                                                        fill="none"
                                                                        xmlns="http://www.w3.org/2000/svg">
                                                                        <path
                                                                            opacity="0.2"
                                                                            d="M15.75 23.625V4.375C15.75 4.14294 15.6578 3.92038 15.4937 3.75628C15.3296 3.59219 15.1071 3.5 14.875 3.5H4.375C4.14294 3.5 3.92038 3.59219 3.75628 3.75628C3.59219 3.92038 3.5 4.14294 3.5 4.375V23.625" />
                                                                        <path
                                                                            d="M1.75 23.625H26.25M15.75 23.625V4.375C15.75 4.14294 15.6578 3.92038 15.4937 3.75628C15.3296 3.59219 15.1071 3.5 14.875 3.5H4.375C4.14294 3.5 3.92038 3.59219 3.75628 3.75628C3.59219 3.92038 3.5 4.14294 3.5 4.375V23.625M24.5 23.625V11.375C24.5 11.1429 24.4078 10.9204 24.2437 10.7563C24.0796 10.5922 23.8571 10.5 23.625 10.5H15.75M7 7.875H10.5M8.75 14.875H12.25M7 19.25H10.5M19.25 19.25H21M19.25 14.875H21"
                                                                            stroke-opacity="0.9"
                                                                            stroke-width="2"
                                                                            stroke-linecap="round"
                                                                            stroke-linejoin="round" />
                                                                    </svg>
                                                                    <span class="custom-option-title"> Office </span>
                                                                    <small> Delivery time (9am – 5pm) </small>
                                                                </span>
                                                                <input
                                                                    name="customRadioIcon"
                                                                    class="form-check-input"
                                                                    type="radio"
                                                                    value=""
                                                                    id="customRadioOffice" />
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="modalAddressFirstName">First Name</label>
                                                <input
                                                    type="text"
                                                    id="modalAddressFirstName"
                                                    name="modalAddressFirstName"
                                                    class="form-control"
                                                    placeholder="John" />
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="modalAddressLastName">Last Name</label>
                                                <input
                                                    type="text"
                                                    id="modalAddressLastName"
                                                    name="modalAddressLastName"
                                                    class="form-control"
                                                    placeholder="Doe" />
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label" for="modalAddressCountry">Country</label>
                                                <select
                                                    id="modalAddressCountry"
                                                    name="modalAddressCountry"
                                                    class="select2 form-select"
                                                    data-allow-clear="true">
                                                    <option value="">Select</option>
                                                    <option value="Australia">Australia</option>
                                                    <option value="Bangladesh">Bangladesh</option>
                                                    <option value="Belarus">Belarus</option>
                                                    <option value="Brazil">Brazil</option>
                                                    <option value="Canada">Canada</option>
                                                    <option value="China">China</option>
                                                    <option value="France">France</option>
                                                    <option value="Germany">Germany</option>
                                                    <option value="India">India</option>
                                                    <option value="Indonesia">Indonesia</option>
                                                    <option value="Israel">Israel</option>
                                                    <option value="Italy">Italy</option>
                                                    <option value="Japan">Japan</option>
                                                    <option value="Korea">Korea, Republic of</option>
                                                    <option value="Mexico">Mexico</option>
                                                    <option value="Philippines">Philippines</option>
                                                    <option value="Russia">Russian Federation</option>
                                                    <option value="South Africa">South Africa</option>
                                                    <option value="Thailand">Thailand</option>
                                                    <option value="Turkey">Turkey</option>
                                                    <option value="Ukraine">Ukraine</option>
                                                    <option value="United Arab Emirates">United Arab Emirates</option>
                                                    <option value="United Kingdom">United Kingdom</option>
                                                    <option value="United States">United States</option>
                                                </select>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label" for="modalAddressAddress1">Address Line 1</label>
                                                <input
                                                    type="text"
                                                    id="modalAddressAddress1"
                                                    name="modalAddressAddress1"
                                                    class="form-control"
                                                    placeholder="12, Business Park" />
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label" for="modalAddressAddress2">Address Line 2</label>
                                                <input
                                                    type="text"
                                                    id="modalAddressAddress2"
                                                    name="modalAddressAddress2"
                                                    class="form-control"
                                                    placeholder="Mall Road" />
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="modalAddressLandmark">Landmark</label>
                                                <input
                                                    type="text"
                                                    id="modalAddressLandmark"
                                                    name="modalAddressLandmark"
                                                    class="form-control"
                                                    placeholder="Nr. Hard Rock Cafe" />
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="modalAddressCity">City</label>
                                                <input
                                                    type="text"
                                                    id="modalAddressCity"
                                                    name="modalAddressCity"
                                                    class="form-control"
                                                    placeholder="Los Angeles" />
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="modalAddressLandmark">State</label>
                                                <input
                                                    type="text"
                                                    id="modalAddressState"
                                                    name="modalAddressState"
                                                    class="form-control"
                                                    placeholder="California" />
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="modalAddressZipCode">Zip Code</label>
                                                <input
                                                    type="text"
                                                    id="modalAddressZipCode"
                                                    name="modalAddressZipCode"
                                                    class="form-control"
                                                    placeholder="99950" />
                                            </div>
                                            <div class="col-12">
                                                <div class="form-check form-switch">
                                                    <input type="checkbox" class="form-check-input" id="billingAddress" />
                                                    <label for="billingAddress" class="form-label">Use as a billing address?</label>
                                                </div>
                                            </div>
                                            <div class="col-12 text-center">
                                                <button type="submit" class="btn btn-primary me-3">Submit</button>
                                                <button
                                                    type="reset"
                                                    class="btn btn-label-secondary"
                                                    data-bs-dismiss="modal"
                                                    aria-label="Close">
                                                    Cancel
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div> -->
                        <!--/ Add New Address Modal -->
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
    <!-- <script src="<?= Cdn_URL_ ?>assets/vendor/libs/i18n/i18n.js"></script> -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/typeahead-js/typeahead.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <!-- Vendors JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/cleavejs/cleave.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/cleavejs/cleave-phone.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/select2/select2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/@form-validation/popular.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/@form-validation/bootstrap5.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/@form-validation/auto-focus.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.js"></script>
    <!-- Main JS -->
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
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
