<?php
require "../../Config/config.php";
require '../verify.php';
require Cdn_Path_ . 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

// Helper: Générer les premiers caractères pour le Tracking Code (Ila mal9inach l'ville)
function getFirstCharacters($Ville) {
    $Ville = strtoupper(preg_replace("/[^a-zA-Z\s]/", "", trim($Ville)));
    return ctype_alpha(substr($Ville, 0, 3)) ? substr($Ville, 0, 3) : strtoupper(substr($Ville, 0, 1) . substr(strstr($Ville, " "), 1, 1));
}

// Helper: Formater le numéro de téléphone
function normalizePhone($phone) {
    $phone = preg_replace('/\D/', '', $phone);
    if (preg_match('/^(?:\+?212|00212)([5-7]\d{8})$/', $phone, $matches)) return '0' . $matches[1];
    if (preg_match('/^([5-7]\d{8})$/', $phone)) return '0' . $phone;
    if (preg_match('/^0[5-7]\d{8}$/', $phone)) return $phone;
    return $phone;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') { 
    $uniqid = uniqid('Colis_', true);
    $Prev_Page = valimexPortalReturn(Vendeur_URL_);
    $request = $_POST['import_request'] ?? '';
    if (!is_string($request) || ($request !== '' && !preg_match('/^[a-f0-9]{32}$/D', $request))) {
        message("Identifiant d'importation invalide. Veuillez recharger le formulaire.", $Prev_Page, 'error');
    }
    $requestKey = $request === '' ? null : hash('sha256', $request);
    $existingImport = static function () use ($pdo, $user_id, $requestKey): ?string {
        if ($requestKey === null) {
            return null;
        }
        $stmt = $pdo->prepare('SELECT uniq_id FROM multi_colis WHERE vendeur_id = ? AND import_request_key = ?');
        $stmt->execute([$user_id, $requestKey]);
        $ref = $stmt->fetchColumn();
        return $ref === false ? null : $ref;
    };
    $existing = $existingImport();
    if ($existing !== null) {
        message('Ce fichier a déjà été importé avec cette demande.', '../../Modifier_Multi_Colis?id=' . rawurlencode($existing), 'success');
    }

    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        message("Erreur de fichier. Veuillez réessayer", $Prev_Page, "error");
    }

    $file = $_FILES['file']['tmp_name'];
    $extension = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));

    if (!in_array($extension, ['xlsx','xls','csv'])) {
        message("Fichier non valide. Formats acceptés : xlsx, xls, csv", $Prev_Page, "error");
    }

    try {
        $spreadsheet = IOFactory::load($file);
        $data = $spreadsheet->getActiveSheet()->toArray();

        // Récupérer le numéro du vendeur depuis la session
        $vendeur_phone = $_SESSION['telephone'] ?? '';

        // 1. Préparation des requêtes SQL
        $insertMultiColis = $pdo->prepare("INSERT INTO multi_colis 
            (uniq_id, vendeur_id, statu, produit_prix, tarifs_prix, benefice, n_colis, import_request_key)
            VALUES (:uniq_id, :vendeur_id, 'En Modification', :produit_prix, 0, 0, :n_colis, :request_key)");

        $insertExpedition = $pdo->prepare("INSERT INTO expeditions 
            (tracking_code, multi_colis_id, vendeur_id, vendeur_name, vendeur_phone, statut, title, quantites, prix, tarif, client_name, client_phone, client_ville, zone_livraison_id, ville_livraison_id, client_quartier, client_adresse, is_fragile, is_ouvrable, is_echange, is_essayage, commentaire) 
            VALUES 
            (:tracking_code, :mid, :vid, :vname, :vphone, 'En Modification', :title, :qte, :prix, 0, :cname, :cphone, :cville, :zone_id, :ville_id, :cquartier, :cadresse, 0, 1, 0, 1, :comment)");

        $cityMatches = valimexCityIndex(valimexCityCatalog($pdo));
        $checkTracking = $pdo->prepare("SELECT COUNT(*) FROM expeditions WHERE tracking_code = :id");

        $isFirstRow = true;
        $errors = [];
        $skipCounter = 0;

        $totalProduitPrix = 0;
        $totalColis = 0;

        // Début de la transaction globale
        $pdo->beginTransaction();

        // Insérer le parent "multi_colis" en premier (avec des totaux à 0 pour l'instant)
        $insertMultiColis->execute([
            ':uniq_id'      => $uniqid,
            ':vendeur_id'   => $user_id,
            ':produit_prix' => 0,
            ':n_colis'      => 0,
            ':request_key'  => $requestKey
        ]);

        foreach ($data as $index => $row) {
            // Ignorer l'en-tête (Ligne 1)
            if ($isFirstRow) { $isFirstRow = false; continue; }

            // تخطي الأسطر الفارغة
            if (empty(trim(implode('', $row)))) {
                $skipCounter++;
                // Après 5 lignes vides successives, on arrête la boucle (fin du fichier)
                if ($skipCounter >= 5) break;
                continue;
            }
            $skipCounter = 0;

            // Récupération des données Excel
            $title           = htmlspecialchars(trim($row[0] ?? ''));
            $quantites       = (int)($row[1] ?? 1);
            $prix            = (float)str_replace(['Dh', ' ', ','], ['', '', '.'], $row[2] ?? 0);
            $client_name     = htmlspecialchars(trim($row[3] ?? ''));
            $client_phone    = normalizePhone(trim($row[4] ?? ''));
            $client_ville_in = trim($row[5] ?? '');
            $client_quartier = htmlspecialchars(trim($row[6] ?? ''));
            $client_adresse  = htmlspecialchars(trim($row[7] ?? ''));
            $commentaire     = htmlspecialchars(trim($row[8] ?? ''));

            // Recherche de la ville dans la base de données
            $matches = array_values($cityMatches[valimexCityKey($client_ville_in)] ?? []);
            $villeData = count($matches) === 1 ? $matches[0] : null;

            $client_ville = $villeData ? $villeData['name'] : htmlspecialchars($client_ville_in, ENT_QUOTES, 'UTF-8');
            $zone_id      = valimexDraftDeliveryZoneId($villeData);
            $ville_id      = $villeData ? $villeData['id'] : null;
            $villeRef     = $villeData ? $villeData['reference'] : getFirstCharacters($client_ville_in);

            // Génération d'un code de suivi (Tracking Code) unique
            do {
                $tracking_code = "VL-" . $villeRef . $user_id . substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWYZ0123456789'), 0, 6);
                $checkTracking->execute([':id' => $tracking_code]);
            } while ($checkTracking->fetchColumn() > 0);

            try {
                // Insertion dans la table expeditions (les frais 'tarif' sont fixés à 0)
                $insertExpedition->execute([
                    ':tracking_code' => $tracking_code,
                    ':mid'           => $uniqid,
                    ':vid'           => $user_id,
                    ':vname'         => $_SESSION["nom_store"],
                    ':vphone'        => $vendeur_phone,
                    ':title'         => $title,
                    ':qte'           => $quantites > 0 ? $quantites : 1,
                    ':prix'          => $prix,
                    ':cname'         => $client_name,
                    ':cphone'        => $client_phone,
                    ':cville'        => $client_ville,
                    ':zone_id'       => $zone_id,
                    ':ville_id'       => $ville_id,
                    ':cquartier'     => $client_quartier,
                    ':cadresse'      => $client_adresse,
                    ':comment'       => $commentaire
                ]);

                // Mise à jour des compteurs
                $totalProduitPrix += $prix;
                $totalColis++;

            } catch (Exception $e) {
                $errors[] = "Erreur à la ligne " . ($index + 1) . ".";
            }
        }

        // 3. Mettre à jour l'enregistrement "multi_colis" avec les vrais totaux
        $updateMultiColis = $pdo->prepare("UPDATE multi_colis SET produit_prix = :produit_prix, n_colis = :n_colis WHERE uniq_id = :uniq_id");
        $updateMultiColis->execute([
            ':produit_prix' => $totalProduitPrix,
            ':n_colis'      => $totalColis,
            ':uniq_id'      => $uniqid
        ]);

        // Validation de la transaction
        $pdo->commit();

        if (!empty($errors)) {
            // S'il y a des erreurs dans quelques lignes, on affiche un avertissement mais on redirige quand même
            message("Importé avec quelques avertissements :<br>".implode("<br>", $errors), '../../Modifier_Multi_Colis?id=' . $uniqid, "warning");
        } else {
            message("Tous les colis ont été importés avec succès.", '../../Modifier_Multi_Colis?id=' . $uniqid, "success");
        }

    } catch (Exception $e) {
        // En cas d'erreur globale, on annule tout
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException && $e->getCode() === '23000' && ($existing = $existingImport()) !== null) {
            message('Ce fichier a déjà été importé avec cette demande.', '../../Modifier_Multi_Colis?id=' . rawurlencode($existing), 'success');
        }
        error_log(sprintf('VALIMEX import failed (%s %s at %s:%d).', get_class($e), $e->getCode(), basename($e->getFile()), $e->getLine()));
        message("Erreur lors de l'importation. Vérifiez le format du fichier et réessayez.", $Prev_Page, "error");
    }
}
?>
