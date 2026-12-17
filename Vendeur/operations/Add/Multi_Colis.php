<?php
// --- L'ULTIME DEBUGGER BACH TCHED ERREUR 500 ---
error_reporting(E_ALL);
ini_set('display_errors', 0); // Kanhbso HTML bach maykhssarch JSON

register_shutdown_function(function() {
    $error = error_get_last();
    // Ila l'code mat b'Fatal Error aw Parse Error
    if ($error !== null && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_PARSE])) {
        // Kanforciw PHP yred 200 f'blast 500 bach l'AJAX yqraha mzyan
        http_response_code(200); 
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'error', 
            'message' => "Erreur Fatale : " . $error['message'] . " (Fichier: " . basename($error['file']) . " - Ligne: " . $error['line'] . ")"
        ]);
        exit;
    }
});
// ----------------------------------------------

require "../../Config/config.php";
require '../verify.php';
require_once Cdn_Path_ . 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

/**
 * Helper: Générer les premiers caractères pour le Tracking Code
 */
function getFirstCharacters($ville)
{
    $ville = strtoupper(preg_replace("/[^a-zA-Z\s]/", "", trim($ville)));
    if (ctype_alpha(substr($ville, 0, 3))) {
        return substr($ville, 0, 3);
    }
    return strtoupper(substr($ville, 0, 1) . substr(strstr($ville, " "), 1, 1));
}

/**
 * Helper: Obtenir la date formatée en Français
 */
function getFormattedDate()
{
    $date = new DateTime();
    $formatter = new IntlDateFormatter('fr_FR', IntlDateFormatter::FULL, IntlDateFormatter::SHORT);
    $formatter->setPattern('EEEE d MMMM y, à HH:mm');
    return ucfirst($formatter->format($date));
}

/**
 * Helper: Retourner une réponse JSON standardisée
 */
function jsonResponse($status, $message)
{
    echo json_encode(['status' => $status, 'message' => $message]);
    exit;
}

/**
 * Fonction: Exporter les données vers un fichier Excel
 */
function exportToXls($data)
{
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // Colonnes autorisées à l'export
    $allowedColumns = ['produit', 'Qty', 'Prix', 'Destinataire', 'téléphone', 'Ville', 'quartier', 'Adresse', 'commentaire'];

    // Ajustement des largeurs de colonnes
    $colWidths = ['A' => 25, 'B' => 10, 'C' => 15, 'D' => 25, 'E' => 20, 'F' => 20, 'G' => 20, 'H' => 35, 'I' => 40];
    foreach ($colWidths as $col => $width) {
        $sheet->getColumnDimension($col)->setWidth($width);
    }

    // Styles Excel
    $borderStyle = [
        'borders' => [
            'outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFFFFFFF']],
            'inside'  => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFFFFFFF']],
        ],
        'font' => ['color' => ['argb' => 'FF000000']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    ];
    $headerStyle = [
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => '1a8f8c']],
        'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    ];
    $rowStyles = [
        ['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFB8CCE4']]],
        ['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFDBE5F1']]],
    ];

    // Remplissage du fichier Excel
    foreach ($data as $rowIndex => $row) {
        $rowStyle = $rowIndex === 0 ? $headerStyle : $rowStyles[$rowIndex % 2];
        $colNumber = 1;

        foreach ($row as $columnIndex => $cellValue) {
            $headerName = $data[0][$columnIndex] ?? '';
            
            if (!in_array($headerName, $allowedColumns)) continue;

            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colNumber);
            $coord = $colLetter . ($rowIndex + 1);

            $sheet->setCellValue($coord, is_array($cellValue) ? implode(", ", $cellValue) : $cellValue);
            $sheet->getStyle($coord)->applyFromArray($rowStyle + $borderStyle);

            $colNumber++;
        }
    }

    // Téléchargement du fichier
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="Colis_Export.xls"');
    header('Cache-Control: max-age=0');
    $writer = new Xls($spreadsheet);
    $writer->save('php://output');
    exit;
}

/**
 * Fonction Principale: Sauvegarder en Base de Données
 */
function Sauvegarder(
    $data,
    $Vendeur_id,
    $Vendeur_username,
    $Vendeur_phone,
    $statut, 
    $produit_prix,
    $tarifs_prix,
    $benefice,
    $creation_date_text,
    $pdo,
    $CountColis
) {
    $uniq_id = $_POST["uniqid"] ?? null;
    if (!is_string($uniq_id) || $uniq_id === '') {
        jsonResponse('error', "Identifiant unique manquant.");
    }

    try {
        $pdo->beginTransaction();

        $batch = $pdo->prepare('SELECT vendeur_id FROM multi_colis WHERE uniq_id = ? FOR UPDATE');
        $batch->execute([$uniq_id]);
        $owner = $batch->fetchColumn();
        $other = $pdo->prepare('SELECT 1 FROM expeditions WHERE multi_colis_id = ? AND NOT (vendeur_id <=> ?) LIMIT 1');
        $other->execute([$uniq_id, $Vendeur_id]);
        if (($owner !== false && (int) $owner !== (int) $Vendeur_id) || $other->fetchColumn()) {
            $pdo->rollBack();
            valimexDenyAccess();
        }
        $archives = $pdo->prepare('SELECT id FROM expeditions WHERE multi_colis_id = ? AND is_archive <> 0 LIMIT 1 FOR UPDATE');
        $archives->execute([$uniq_id]);
        if ($archives->fetchColumn()) throw new DomainException('Ce lot contient des colis archivés. Contactez l’administration pour les restaurer.');
        $pdo->prepare('DELETE FROM multi_colis WHERE uniq_id = ? AND vendeur_id = ?')->execute([$uniq_id, $Vendeur_id]);
        $pdo->prepare('DELETE FROM expeditions WHERE is_archive = 0 AND multi_colis_id = ? AND vendeur_id = ?')->execute([$uniq_id, $Vendeur_id]);

        // 2. Enregistrement dans multi_colis (Uniquement si en modification)
        if ($statut === "En Modification") {
            $stmtMulti = $pdo->prepare("INSERT INTO multi_colis 
                (uniq_id, vendeur_id, statu, produit_prix, tarifs_prix, n_colis, benefice) 
                VALUES (:id, :vid, :statu, :pp, :tp, :nc, :b)");
            $stmtMulti->execute([
                ':id' => $uniq_id,
                ':vid' => $Vendeur_id,
                ':statu' => $statut,
                ':pp' => $produit_prix,
                ':tp' => $tarifs_prix,
                ':nc' => $CountColis,
                ':b' => $benefice
            ]);
        }

        // 3. Préparation de l'insertion dans "expeditions"
        $cityMatches = valimexCityIndex(valimexCityCatalog($pdo));
        $stmtColis = $pdo->prepare("INSERT INTO expeditions 
            (tracking_code, multi_colis_id, vendeur_id, vendeur_name, vendeur_phone, statut, title, quantites, prix, tarif, client_name, client_phone, client_ville, zone_livraison_id, ville_livraison_id, client_quartier, client_adresse, is_fragile, is_ouvrable, is_echange, is_essayage, commentaire, stock_code)
            VALUES
            (:tracking_code, :mid, :vid, :vname, :vphone, :statut, :title, :qte, :prix, :tarif, :cname, :cphone, :cville, :zone_livraison_id, :ville_livraison_id, :cquartier, :cadresse, :is_fragile, :is_ouvrable, :is_echange, :is_essayage, :comment, :stock_code)");

        // 4. Traitement de chaque colis
        foreach (array_slice($data, 1) as $index => $row) {
            // Vérification des champs requis si "En Attente"
            $required = [$row[1] ?? '', $row[2] ?? 1, $row[3] ?? '', $row[5] ?? '', $row[6] ?? '', $row[7] ?? '', $row[9] ?? ''];
            if ($statut === "En Attente" && in_array('', array_map('trim', $required), true)) {
                $pdo->rollBack();
                jsonResponse('error', "Certains champs obligatoires sont manquants à la ligne " . ($index + 1) . ".");
            }

            // Vérification de la ville
            $ville_name = trim($_POST['ville_name'][$index] ?? '');
            if (!$ville_name && $statut === "En Attente") {
                $pdo->rollBack();
                jsonResponse('error', "Le champ 'Ville' est obligatoire à la ligne " . ($index + 1) . ".");
            }

            // Recherche de la ville dans la base
            $matches = array_values($cityMatches[valimexCityKey($ville_name)] ?? []);
            if (count($matches) > 1) {
                $pdo->rollBack();
                jsonResponse('error', 'La ville de la ligne ' . ($index + 1) . ' correspond à plusieurs zones. Choisissez son identifiant dans le formulaire de colis individuel.');
            }
            $ville = $matches[0] ?? null;

            if (!$ville && $statut === "En Attente") {
                $pdo->rollBack();
                jsonResponse('error', "La ville '{$ville_name}' n'est pas reconnue. Vérifiez les noms saisis.");
            }

            // Si la ville n'est pas trouvée (ex: Brouillon/En Modification), on initialise un tableau vide pour éviter l'erreur
            if (!$ville) {
                $ville = [];
            }

            // Génération du Tracking Code
            $tracking_code = '';
            $villeCode = !empty($ville_name) ? ($ville["reference"] ?? getFirstCharacters($ville_name)) : 'XXX';
            do {
                $tracking_code = "VL-" . $villeCode . $Vendeur_id .
                    substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWYZ0123456789'), 0, 6);
                $check = $pdo->prepare("SELECT COUNT(*) FROM expeditions WHERE tracking_code = :id");
                $check->execute([':id' => $tracking_code]);
            } while ($check->fetchColumn() > 0);

            // Conversion des options (oui/non) en booléens (1/0)
            $is_ouvrable = (strtolower(trim($row[10] ?? 'oui')) === 'oui') ? 1 : 0;
            $is_echange  = (strtolower(trim($row[11] ?? 'non')) === 'oui') ? 1 : 0;
            $is_fragile  = (strtolower(trim($row[12] ?? 'non')) === 'oui') ? 1 : 0;
            $is_essayage = (strtolower(trim($row[13] ?? 'oui')) === 'oui') ? 1 : 0;

            // Insertion Expédition (Les frais de livraison ne sont PAS ajoutés ici)
            $stmtColis->execute([
                ':tracking_code'      => $tracking_code,
                ':mid'                => $uniq_id,
                ':vid'                => $Vendeur_id,
                ':vname'              => $Vendeur_username,
                ':vphone'             => $Vendeur_phone,
                ':statut'             => $statut,
                ':title'              => $row[1] ?? '',
                ':qte'                => $row[2] ?? 0,
                ':prix'               => isset($row[3]) ? floatval(str_replace('Dh', '', $row[3])) : 0,
                ':tarif'              => 0, // <-- TARIF = 0, ghadi ytt7sseb mn be3d machi daba
                ':cname'              => $row[5] ?? '',
                ':cphone'             => $row[6] ?? '',
                ':cville'             => $ville['name'] ?? $ville_name,
                ':zone_livraison_id'  => valimexDraftDeliveryZoneId($ville),
                ':ville_livraison_id' => $ville['id'] ?? null,
                ':cquartier'          => $row[8] ?? '',
                ':cadresse'           => $row[9] ?? '',
                ':is_fragile'         => $is_fragile,
                ':is_ouvrable'        => $is_ouvrable,
                ':is_echange'         => $is_echange,
                ':is_essayage'        => $is_essayage,
                ':comment'            => $row[14] ?? '',
                ':stock_code'         => $ville["reference"] ?? '',
            ]);

            // Insertion Historique (Uniquement si En Attente)
            if ($statut === "En Attente") {
                $stmtHist = $pdo->prepare("INSERT INTO historique 
                    (code, vendeur_id, statu, payment, commentaire, action_par, date_text) 
                    VALUES (:code, :vid, :statut, :pay, :comment, :action, :date)");
                $stmtHist->execute([
                    ':code'     => $tracking_code,
                    ':vid'      => $Vendeur_id,
                    ':statut'   => $statut,
                    ':pay'      => "Non Payé",
                    ':comment'  => $row[14] ?? '',
                    ':action'   => "VitLiv Vendeur : $Vendeur_username",
                    ':date'     => $creation_date_text,
                ]);
            }
        }

        // 5. Validation de la transaction
        $pdo->commit();
        if ($statut === "En Attente") {
            jsonResponse('redirect', "Les colis ont été enregistrés et envoyés avec succès.");
        } else {
            jsonResponse('success', "Le brouillon a été sauvegardé avec succès.");
        }

    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse('error', valimexSafeError($e));
    }
}


/* =========================================================
   ======================== MAIN ===========================
   ========================================================= */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse('error', "Méthode de requête invalide.");
}

try {
    // Variables générales postées
    $produit_prix = floatval($_POST['All_Prix'] ?? 0);
    $tarifs_prix  = floatval($_POST['Frais_Totaux'] ?? 0);
    $benefice     = floatval($_POST['Benefice_Net'] ?? 0);
    $exportType   = $_POST['exportType'] ?? '';

    // Nettoyage et structuration des données du formulaire
    $formData = [
        'OR'           => $_POST['OR'] ?? [],
        'titre'        => $_POST['titre'] ?? [],
        'qty'          => $_POST['qty'] ?? [],
        'prix'         => $_POST['prix'] ?? [],
        'tarif'        => $_POST['tarif'] ?? [],
        'destinataire' => $_POST['destinataire'] ?? [],
        'phone'        => $_POST['phone'] ?? [],
        'ouvrir'       => $_POST['ouvrir'] ?? [],
        'Echange'      => $_POST['Echange'] ?? [],
        'Fragile'      => $_POST['Fragile'] ?? [],
        'essayage'     => $_POST['essayage'] ?? [],
        'vi_fake'      => $_POST['vi_fake'] ?? [],
        'quartier'     => $_POST['quartier'] ?? [],
        'Adresse'      => $_POST['Adresse'] ?? [],
        'ville_name'   => $_POST['ville_name'] ?? [],
        'Commentaire'  => $_POST['Commentaire'] ?? []
    ];

    // Définition de l'en-tête (Headers) pour l'array final
    $headers = ['Nº', 'produit', 'Qty', 'Prix', 'Frais', 'Destinataire', 'téléphone', 'Ville', 'quartier', 'Adresse', 'Ouvrir', 'Echange', 'Fragile', 'essayage', 'commentaire'];
    $fieldMap = [
        'Nº'           => 'OR',
        'produit'      => 'titre',
        'Qty'          => 'qty',
        'Prix'         => 'prix',
        'Frais'        => 'tarif',
        'Destinataire' => 'destinataire',
        'téléphone'    => 'phone',
        'Ville'        => 'vi_fake',
        'quartier'     => 'quartier',
        'Adresse'      => 'Adresse',
        'Ouvrir'       => 'ouvrir',
        'Echange'      => 'Echange',
        'Fragile'      => 'Fragile',
        'essayage'     => 'essayage',
        'commentaire'  => 'Commentaire'
    ];

    // Construction du tableau de données final (Ligne 0 = Headers)
    $data = [$headers];
    $rowCount = count($formData['OR']);

    for ($i = 0; $i < $rowCount; $i++) {
        $row = [];
        foreach ($headers as $key) {
            $fieldKey = $fieldMap[$key];
            $row[] = $formData[$fieldKey][$i] ?? '';
        }
        $data[] = $row;
    }

    $CountColis = $rowCount;
    $creation_date_text = getFormattedDate();

    // Routage selon le bouton cliqué (Export Excel / Sauvegarder Brouillon / Exporter)
    switch ($exportType) {
        case 'xls':
            exportToXls($data);
            break;

        case 'Sauvegarder':
            Sauvegarder(
                $data,
                $user_id, // Variable issue de ../verify.php
                $_SESSION["nom_store"],
                $_SESSION['telephone'],
                "En Modification", // Statut
                $produit_prix,
                $tarifs_prix,
                $benefice,
                $creation_date_text,
                $pdo,
                $CountColis
            );
            break;

        case 'Exporter En Attente':
            Sauvegarder(
                $data,
                $user_id, // Variable issue de ../verify.php
                $_SESSION["nom_store"],
                $_SESSION['telephone'],
                "En Attente", // Statut
                $produit_prix,
                $tarifs_prix,
                $benefice,
                $creation_date_text,
                $pdo,
                $CountColis
            );
            break;

        default:
            jsonResponse('error', "Type d'action invalide ou non reconnu.");
    }
} catch (Throwable $e) {
    jsonResponse('error', valimexSafeError($e));
}
