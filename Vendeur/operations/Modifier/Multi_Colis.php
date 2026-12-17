<?php
// --- L'ULTIME DEBUGGER BACH TCHED ERREUR 500 ---
error_reporting(E_ALL);
ini_set('display_errors', 0); // Kanhbso HTML bach maykhssarch JSON

register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_PARSE])) {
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

    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="Colis_Modifies_Export.xls"');
    header('Cache-Control: max-age=0');
    $writer = new Xls($spreadsheet);
    $writer->save('php://output');
    exit;
}

/**
 * Fonction Principale: Sauvegarder les Modifications en Base de Données
 */
function Sauvegarder(
    $data,
    $Vendeur_id,
    $Vendeur_username,
    $Vendeur_phone,
    $statut, 
    $produit_prix,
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

        $ownedBatch = $pdo->prepare('SELECT uniq_id FROM multi_colis WHERE uniq_id = ? AND vendeur_id = ? FOR UPDATE');
        $ownedBatch->execute([$uniq_id, $Vendeur_id]);
        if (!$ownedBatch->fetchColumn()) {
            $pdo->rollBack();
            valimexDenyAccess();
        }
        $archives = $pdo->prepare('SELECT id FROM expeditions WHERE multi_colis_id = ? AND vendeur_id = ? AND is_archive <> 0 LIMIT 1 FOR UPDATE');
        $archives->execute([$uniq_id, $Vendeur_id]);
        if ($archives->fetchColumn()) throw new DomainException('Ce lot contient des colis archivés. Contactez l’administration pour les restaurer.');

        // 🟢 Si tous les colis ont été supprimés manuellement depuis l'interface
        if ($CountColis == 0) {
            $pdo->prepare("DELETE FROM expeditions WHERE is_archive = 0 AND multi_colis_id = ? AND vendeur_id = ?")->execute([$uniq_id, $Vendeur_id]);
            $pdo->prepare("DELETE FROM multi_colis WHERE uniq_id = ? AND vendeur_id = ?")->execute([$uniq_id, $Vendeur_id]);
            $pdo->commit();
            jsonResponse('redirect', "Tous les colis ont été supprimés. L'enregistrement a été complètement effacé.");
        }

        $submitted_ids = [];
        $colis_id_array = $_POST['Colis_Id'] ?? [];
        foreach ($colis_id_array as $cid) {
            if ($cid !== 'NEW' && !empty(trim($cid))) {
                $submitted_ids[] = trim($cid);
            }
        }

        // Supprimer les expéditions qui ont été retirées (corbeille cliquée)
        if (!empty($submitted_ids)) {
            $placeholders = implode(',', array_fill(0, count($submitted_ids), '?'));
            $stmtDel = $pdo->prepare("DELETE FROM expeditions WHERE is_archive = 0 AND multi_colis_id = ? AND vendeur_id = ? AND tracking_code NOT IN ($placeholders)");
            $params = array_merge([$uniq_id, $Vendeur_id], $submitted_ids);
            $stmtDel->execute($params);
        } else {
            $pdo->prepare("DELETE FROM expeditions WHERE is_archive = 0 AND multi_colis_id = ? AND vendeur_id = ?")->execute([$uniq_id, $Vendeur_id]);
        }

        // 🟢 LA CORRECTION ICI: On supprime multi_colis si c'est "En Attente"
        if ($statut === "En Attente") {
            $pdo->prepare("DELETE FROM multi_colis WHERE uniq_id = :id AND vendeur_id = :vid")
                ->execute([':id' => $uniq_id, ':vid' => $Vendeur_id]);
        } else {
            // Sinon (Sauvegarder Brouillon), on le met à jour
            $stmtMulti = $pdo->prepare("UPDATE multi_colis SET statu = :statu, n_colis = :nc WHERE uniq_id = :id AND vendeur_id = :vid");
            $stmtMulti->execute([
                ':statu' => $statut,
                ':nc'    => $CountColis,
                ':id'    => $uniq_id,
                ':vid'   => $Vendeur_id
            ]);
        }

        $cityMatches = valimexCityIndex(valimexCityCatalog($pdo));
        $stmtInsert = $pdo->prepare("INSERT INTO expeditions (tracking_code, multi_colis_id, vendeur_id, vendeur_name, vendeur_phone, statut, title, quantites, prix, client_name, client_phone, client_ville, zone_livraison_id, ville_livraison_id, client_quartier, client_adresse, is_fragile, is_ouvrable, is_echange, is_essayage, commentaire, stock_code)
            VALUES (:tracking_code, :mid, :vid, :vname, :vphone, :statut, :title, :qte, :prix, :cname, :cphone, :cville, :zone_livraison_id, :ville_livraison_id, :cquartier, :cadresse, :is_fragile, :is_ouvrable, :is_echange, :is_essayage, :comment, :stock_code)");

        $stmtUpdate = $pdo->prepare("UPDATE expeditions SET 
            title = :title, quantites = :qte, prix = :prix, client_name = :cname, client_phone = :cphone, 
            client_ville = :cville, zone_livraison_id = :zone_livraison_id, ville_livraison_id = :ville_livraison_id, client_quartier = :cquartier, 
            client_adresse = :cadresse, is_fragile = :is_fragile, is_ouvrable = :is_ouvrable, 
            is_echange = :is_echange, is_essayage = :is_essayage, commentaire = :comment, stock_code = :stock_code, statut = :statut
            WHERE tracking_code = :tracking_code AND multi_colis_id = :mid AND vendeur_id = :vid");

        $stmtHist = $pdo->prepare("INSERT INTO historique 
            (code, vendeur_id, statu, payment, commentaire, action_par, date_text) 
            VALUES (:code, :vid, :statut, :pay, :comment, :action, :date)");

        foreach (array_slice($data, 1) as $index => $row) {
            $colis_id = trim($colis_id_array[$index] ?? 'NEW');
            $is_new = ($colis_id === 'NEW' || empty($colis_id));

            $required = [$row[1] ?? '', $row[2] ?? 1, $row[3] ?? '', $row[5] ?? '', $row[6] ?? '', $row[7] ?? '', $row[9] ?? ''];
            if ($statut === "En Attente" && in_array('', array_map('trim', $required), true)) {
                $pdo->rollBack();
                jsonResponse('error', "Certains champs obligatoires sont manquants à la ligne " . ($index + 1) . ".");
            }

            $ville_name = trim($_POST['ville_name'][$index] ?? '');
            if (!$ville_name && $statut === "En Attente") {
                $pdo->rollBack();
                jsonResponse('error', "Le champ 'Ville' est obligatoire à la ligne " . ($index + 1) . ".");
            }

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
            if (!$ville) $ville = [];

            $is_ouvrable = (strtolower(trim($row[10] ?? 'oui')) === 'oui') ? 1 : 0;
            $is_echange  = (strtolower(trim($row[11] ?? 'non')) === 'oui') ? 1 : 0;
            $is_fragile  = (strtolower(trim($row[12] ?? 'non')) === 'oui') ? 1 : 0;
            $is_essayage = (strtolower(trim($row[13] ?? 'oui')) === 'oui') ? 1 : 0;
            $prix_val    = isset($row[3]) ? floatval(str_replace('Dh', '', $row[3])) : 0;

            if ($is_new) {
                $tracking_code = '';
                $villeCode = !empty($ville_name) ? ($ville["reference"] ?? getFirstCharacters($ville_name)) : 'XXX';
                do {
                    $tracking_code = "VL-" . $villeCode . $Vendeur_id . substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWYZ0123456789'), 0, 6);
                    $check = $pdo->prepare("SELECT COUNT(*) FROM expeditions WHERE tracking_code = :id");
                    $check->execute([':id' => $tracking_code]);
                } while ($check->fetchColumn() > 0);

                $stmtInsert->execute([
                    ':tracking_code'     => $tracking_code,
                    ':mid'               => $uniq_id,
                    ':vid'               => $Vendeur_id,
                    ':vname'             => $Vendeur_username,
                    ':vphone'            => $Vendeur_phone,
                    ':statut'            => $statut,
                    ':title'             => $row[1] ?? '',
                    ':qte'               => $row[2] ?? 0,
                    ':prix'              => $prix_val,
                    ':cname'             => $row[5] ?? '',
                    ':cphone'            => $row[6] ?? '',
                    ':cville'            => $ville['name'] ?? $ville_name,
                    ':zone_livraison_id' => valimexDraftDeliveryZoneId($ville),
                    ':ville_livraison_id'=> $ville['id'] ?? null,
                    ':cquartier'         => $row[8] ?? '',
                    ':cadresse'          => $row[9] ?? '',
                    ':is_fragile'        => $is_fragile,
                    ':is_ouvrable'       => $is_ouvrable,
                    ':is_echange'        => $is_echange,
                    ':is_essayage'       => $is_essayage,
                    ':comment'           => $row[14] ?? '',
                    ':stock_code'           => $ville["reference"] ?? '',
                ]);
            } else {
                $tracking_code = $colis_id;
                $stmtUpdate->execute([
                    ':tracking_code'     => $tracking_code,
                    ':mid'               => $uniq_id,
                    ':vid'               => $Vendeur_id,
                    ':statut'            => $statut,
                    ':title'             => $row[1] ?? '',
                    ':qte'               => $row[2] ?? 0,
                    ':prix'              => $prix_val,
                    ':cname'             => $row[5] ?? '',
                    ':cphone'            => $row[6] ?? '',
                    ':cville'            => $ville['name'] ?? $ville_name,
                    ':zone_livraison_id' => valimexDraftDeliveryZoneId($ville),
                    ':ville_livraison_id'=> $ville['id'] ?? null,
                    ':cquartier'         => $row[8] ?? '',
                    ':cadresse'          => $row[9] ?? '',
                    ':is_fragile'        => $is_fragile,
                    ':is_ouvrable'       => $is_ouvrable,
                    ':is_echange'        => $is_echange,
                    ':is_essayage'       => $is_essayage,
                    ':comment'           => $row[14] ?? '',
                    ':stock_code'        => $ville["reference"] ?? '',
                ]);
            }

            if ($statut === "En Attente") {
                $checkHist = $pdo->prepare("SELECT COUNT(*) FROM historique WHERE code = :code AND statu = 'En Attente'");
                $checkHist->execute([':code' => $tracking_code]);
                
                if ($checkHist->fetchColumn() == 0) {
                    $stmtHist->execute([
                        ':code'    => $tracking_code,
                        ':vid'     => $Vendeur_id,
                        ':statut'  => $statut,
                        ':pay'     => "Non Payé",
                        ':comment' => $row[14] ?? '',
                        ':action'  => "VitLiv Vendeur : $Vendeur_username (Modification)",
                        ':date'    => $creation_date_text,
                    ]);
                }
            }
        }

        $pdo->commit();
        if ($statut === "En Attente") {
            jsonResponse('redirect', "Les colis ont été modifiés et envoyés avec succès.");
        } else {
            jsonResponse('success', "Les modifications du brouillon ont été sauvegardées avec succès.");
        }

    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse('error', valimexSafeError($e));
    }
}

/* ======================== MAIN =========================== */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse('error', "Méthode de requête invalide.");
}

try {
    $produit_prix = floatval($_POST['All_Prix'] ?? 0);
    $exportType   = $_POST['exportType'] ?? '';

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

    switch ($exportType) {
        case 'xls':
            exportToXls($data);
            break;

        case 'Sauvegarder':
            Sauvegarder(
                $data,
                $user_id,
                $_SESSION["nom_store"],
                $_SESSION['telephone'],
                "En Modification",
                $produit_prix,
                $creation_date_text,
                $pdo,
                $CountColis
            );
            break;

        case 'Exporter En Attente':
            Sauvegarder(
                $data,
                $user_id,
                $_SESSION["nom_store"],
                $_SESSION['telephone'],
                "En Attente",
                $produit_prix,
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
