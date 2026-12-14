<?php
require "../../Config/config.php";
require '../verify.php';
require_once Cdn_Path_  . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

// Helper: Corriger / normaliser le nom de la ville avant recherche DB
function normalizeCityName($ville)
{
    $ville = trim($ville);
    $mapping = [
        'had swalem'     => 'Had Soualem',
        'had souwlem'    => 'Had Soualem',
        'had swalame'    => 'Had Soualem',
        'حد السوالم'     => 'Had Soualem',
        'حد سوالم'       => 'Had Soualem',
        'dar bouaza'     => 'Dar Bouazza',
        'dar boazza'     => 'Dar Bouazza',
        'dar bouaaza'    => 'Dar Bouazza',
        'dar bouazaa'    => 'Dar Bouazza',
        'دار بوعزة'      => 'Dar Bouazza',
        'الرحمة'         => 'Errahma',
        'الدار البيضاء'  => 'Casablanca',
        'sidi rehal'     => 'Sidi Rahal',
        'سيدي رحال'      => 'Sidi Rahal',
        'sbitt'          => 'Sbit',
        'sbiit'          => 'Sbit',
    ];
    
    $villeLower = mb_strtolower($ville, 'UTF-8');
    
    if (isset($mapping[$villeLower])) {
        return $mapping[$villeLower];
    }
    
    return ucwords(strtolower($ville));
}

// Helper: Formater le numéro de téléphone
function normalizePhone($phone)
{
    $phone = preg_replace('/\D/', '', $phone);
    if (preg_match('/^(?:\+?212|00212)([5-7]\d{8})$/', $phone, $matches)) return '0' . $matches[1];
    if (preg_match('/^([5-7]\d{8})$/', $phone)) return '0' . $phone;
    if (preg_match('/^0[5-7]\d{8}$/', $phone)) return $phone;
    return $phone;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $Prev_Page = valimexPortalReturn(Admin_URL_);

    // Vendeur fixe : speedelex (ID = 6)
    $Vendeur_id        = 6;
    $nom_store         = 'Speedelex';
    $Vendeur_telephone = '';

    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        message("Erreur de fichier. Veuillez réessayer", $Prev_Page, "error");
    }

    $file = $_FILES['file']['tmp_name'];
    $extension = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));

    if (!in_array($extension, ['xlsx', 'xls', 'csv'])) {
        message("Fichier non valide. Formats acceptés : xlsx, xls, csv", $Prev_Page, "error");
    }

    try {
        $spreadsheet = IOFactory::load($file);
        $data = $spreadsheet->getActiveSheet()->toArray();

        // ✅ UNIQ ID M9AAD W ZWIN : SP-20260810-A3F9B2
        $datePart = date('Ymd');
        $randomPart = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $uniqid = 'SP-' . $datePart . '-' . $randomPart;

        // Vérifier que l'uniq_id n'existe pas déjà (très rare mais possible)
        $checkUniq = $pdo->prepare("SELECT COUNT(*) FROM multi_colis WHERE uniq_id = :uid");
        do {
            $checkUniq->execute([':uid' => $uniqid]);
            if ($checkUniq->fetchColumn() > 0) {
                $randomPart = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
                $uniqid = 'SP-' . $datePart . '-' . $randomPart;
            } else {
                break;
            }
        } while (true);

        // Préparation des requêtes SQL
        $insertMultiColis = $pdo->prepare("INSERT INTO multi_colis 
            (uniq_id, vendeur_id, vendeur_name, statu, produit_prix, tarifs_prix, benefice, n_colis)
            VALUES (:uniq_id, :vendeur_id, :vendeur_name, 'En Modification', :produit_prix, 0, 0, :n_colis)");

        $insertExpedition = $pdo->prepare("INSERT INTO expeditions 
            (tracking_code, multi_colis_id, vendeur_id, vendeur_name, vendeur_phone, statut, title, quantites, prix, tarif, client_name, client_phone, client_ville, zone_livraison_id, ville_livraison_id, client_quartier, client_adresse, is_fragile, is_ouvrable, is_echange, is_essayage, commentaire) 
            VALUES 
            (:tracking_code, :mid, :vid, :vname, :vphone, 'En Modification', :title, :qte, :prix, 0, :cname, :cphone, :cville, :zone_id, :ville_id, :cquartier, :cadresse, :is_fragile, :is_ouvrable, :is_echange, :is_essayage, :comment)");

        $cityMatches = valimexCityIndex(valimexCityCatalog($pdo));
        $checkTracking = $pdo->prepare("SELECT COUNT(*) FROM expeditions WHERE tracking_code = :id");

        $isFirstRow = true;
        $errors = [];
        $skipCounter = 0;

        $totalProduitPrix = 0;
        $totalColis = 0;

        $seenTrackings = []; // ✅ Pour éviter les doublons dans le même fichier
        $successCount = 0;
        $failedCount = 0;

        // Début de la transaction globale
        $pdo->beginTransaction();

        // Insérer le parent "multi_colis"
        $insertMultiColis->execute([
            ':uniq_id'      => $uniqid,
            ':vendeur_id'   => $Vendeur_id,
            ':vendeur_name' => $nom_store,
            ':produit_prix' => 0,
            ':n_colis'      => 0
        ]);

        foreach ($data as $index => $row) {
            // Ignorer l'en-tête (Ligne 1)
            if ($isFirstRow) {
                $isFirstRow = false;
                continue;
            }

            // تخطي الأسطر الفارغة
            if (empty(trim(implode('', $row)))) {
                $skipCounter++;
                if ($skipCounter >= 5) break;
                continue;
            }
            $skipCounter = 0;

            /* 
             * Mapping Excel speedelex :
             * [0]  A = code_suivi    → tracking_code
             * [1]  B = destinataire  → client_name
             * [2]  C = telephone     → client_phone
             * [3]  D = adresse       → client_adresse
             * [4]  E = prix          → prix
             * [5]  F = ville         → client_ville
             * [6]  G = commentaire   → commentaire
             * [7]  H = marchandise   → title
             * [8]  I = qte           → quantites
             * [9]  J = peut_ouvrir   → is_ouvrable
             * [10] K = change        → is_echange
             */
            
            $tracking_code   = htmlspecialchars(trim($row[0] ?? ''));
            $client_name     = htmlspecialchars(trim($row[1] ?? ''));
            $client_phone    = normalizePhone(trim($row[2] ?? ''));
            $client_adresse  = htmlspecialchars(trim($row[3] ?? ''));
            $prix            = (float) str_replace(['Dh', 'DH', 'dh', ' ', ','], ['', '', '', '', '.'], $row[4] ?? 0);
            $client_ville_in = trim($row[5] ?? '');
            $commentaire     = htmlspecialchars(trim($row[6] ?? ''));
            $title           = htmlspecialchars(trim($row[7] ?? ''));
            $quantites       = is_numeric($row[8] ?? '') ? (int)$row[8] : 1;
            $is_ouvrable     = in_array(trim($row[9] ?? ''), ['1', 'oui', 'yes', 'true'], true) ? 1 : 0;
            $is_echange      = in_array(trim($row[10] ?? ''), ['1', 'oui', 'yes', 'true'], true) ? 1 : 0;
            
            // Normaliser le nom de la ville AVANT la recherche DB
            $client_ville_in = normalizeCityName($client_ville_in);
            
            // Valeurs par défaut
            $client_quartier = '';
            $is_fragile      = 0;
            $is_essayage     = 1;

            // ✅ Vérifier que le tracking_code n'est pas vide
            if (empty($tracking_code)) {
                $failedCount++;
                $errors[] = "Ligne " . ($index + 1) . " : Code tracking vide.";
                continue;
            }

            // ✅ Vérifier les doublons dans le même fichier Excel
            if (in_array($tracking_code, $seenTrackings)) {
                $failedCount++;
                $errors[] = "Ligne " . ($index + 1) . " : Doublon interne - Code '{$tracking_code}' déjà présent dans ce fichier.";
                continue;
            }

            // ✅ Vérifier les doublons dans la base de données
            $checkTracking->execute([':id' => $tracking_code]);
            if ($checkTracking->fetchColumn() > 0) {
                $failedCount++;
                $errors[] = "Ligne " . ($index + 1) . " : Code '{$tracking_code}' existe déjà dans le système.";
                continue;
            }

            $seenTrackings[] = $tracking_code;

            // Recherche de la ville dans la base de données
            $matches = array_values($cityMatches[valimexCityKey($client_ville_in)] ?? []);
            $villeData = count($matches) === 1 ? $matches[0] : null;

            if ($villeData) {
                $client_ville = $villeData['name'];
                $zone_id      = valimexDraftDeliveryZoneId($villeData);
                $ville_id     = $villeData['id'];
            } else {
                $client_ville = htmlspecialchars($client_ville_in, ENT_QUOTES, 'UTF-8');
                $zone_id      = null;
                $ville_id     = null;
            }

            try {
                $insertExpedition->execute([
                    ':tracking_code' => $tracking_code,
                    ':mid'           => $uniqid,
                    ':vid'           => $Vendeur_id,
                    ':vname'         => $nom_store,
                    ':vphone'        => $Vendeur_telephone,
                    ':title'         => $title,
                    ':qte'           => $quantites > 0 ? $quantites : 1,
                    ':prix'          => $prix,
                    ':cname'         => $client_name,
                    ':cphone'        => $client_phone,
                    ':cville'        => $client_ville,
                    ':zone_id'       => $zone_id,
                    ':ville_id'      => $ville_id,
                    ':cquartier'     => $client_quartier,
                    ':cadresse'      => $client_adresse,
                    ':is_fragile'    => $is_fragile,
                    ':is_ouvrable'   => $is_ouvrable,
                    ':is_echange'    => $is_echange,
                    ':is_essayage'   => $is_essayage,
                    ':comment'       => $commentaire
                ]);

                $totalProduitPrix += $prix;
                $totalColis++;
                $successCount++;
            } catch (Exception $e) {
                $failedCount++;
                $errors[] = "Erreur à la ligne " . ($index + 1) . " : " . valimexSafeError($e);
            }
        }

        // Mise à jour du multi_colis avec les vrais totaux
        $updateMultiColis = $pdo->prepare("UPDATE multi_colis SET produit_prix = :produit_prix, n_colis = :n_colis WHERE uniq_id = :uniq_id");
        $updateMultiColis->execute([
            ':produit_prix' => $totalProduitPrix,
            ':n_colis'      => $totalColis,
            ':uniq_id'      => $uniqid
        ]);

        $pdo->commit();

        if ($failedCount > 0) {
            $errorDetails = implode(" | ", array_slice($errors, 0, 3));
            if (count($errors) > 3) {
                $errorDetails .= " ... (+".(count($errors)-3)." autres)";
            }
            message(
                "{$successCount} colis ajoutés avec succès. | {$failedCount} colis non importés. Détails : " . $errorDetails,
                '../../Modifier_Multi_Colis?id=' . $uniqid,
                "warning"
            );
        } else {
            message(
                "{$successCount} colis ajoutés avec succès.",
                '../../Modifier_Multi_Colis?id=' . $uniqid,
                "success"
            );
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        message("Erreur lors de l'importation : " . valimexSafeError($e), $Prev_Page, "error");
    }
}
