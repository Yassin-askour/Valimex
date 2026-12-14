<?php
include "../Config/config.php";
require_once Cdn_Path_  . '/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;
use ArPHP\I18N\Arabic;

$barcode = new \Picqer\Barcode\BarcodeGeneratorPNG();
$arabic = new Arabic('Glyphs');

$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'DejaVu Sans'); 
$options->set('isHtml5ParserEnabled', true);
$dompdf = new Dompdf($options);

function convertArabicDigitsToLatin($text) {
    return strtr($text, [
        '٠' => '0',
        '١' => '1',
        '٢' => '2',
        '٣' => '3',
        '٤' => '4',
        '٥' => '5',
        '٦' => '6',
        '٧' => '7',
        '٨' => '8',
        '٩' => '9',
    ]);
}
function preserveLatinDigits($text, $arabic) {
    $converted = $arabic->utf8Glyphs($text);
    return convertArabicDigitsToLatin($converted);
}
function formatIfFrench($text) {
    if (preg_match('/[\x{0600}-\x{06FF}]/u', $text)) {
        return $text;
    }
    $words = explode(' ', strtolower($text));
    $formattedWords = [];
    foreach ($words as $word) {
        $formattedWords[] = ucfirst($word);
    }
    return implode(' ', $formattedWords);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$admin = valimexHasRole('admin');
if (!$admin && !valimexHasRole('courier')) {
    http_response_code(403);
    exit('Connexion requise.');
}

if (isset($_GET["S-id"])) {
    $stmt = $pdo->prepare('SELECT id, bon_livraison AS reference, livreur AS livreur_name, num_colis, date_creation
        FROM bon_sous_livreur WHERE id = ?' . ($admin ? '' : ' AND responsable_id = ?'));
    $stmt->execute($admin ? [$_GET['S-id']] : [$_GET['S-id'], $_SESSION['user_id']]);
    $Bon = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($Bon) {
        $stmt = $pdo->prepare('SELECT colis_id AS tracking_code, vendeur_name, vendeur_phone, client_name,
            client_phone, title, client_ville, client_quartier, prix
            FROM colis WHERE bon_livraison_sous_livreur = ? ORDER BY id ASC');
        $stmt->execute([$Bon['reference']]);
        $Colis = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} elseif (isset($_GET["id"])) {
    $stmt = $pdo->prepare('SELECT * FROM bon_distribution WHERE id = ?' . ($admin ? '' : ' AND livreur_id = ?'));
    $stmt->execute($admin ? [$_GET['id']] : [$_GET['id'], $_SESSION['user_id']]);
    $Bon = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($Bon) {
        $stmt = $pdo->prepare('SELECT * FROM expeditions WHERE bon_distribution_id = ? ORDER BY id ASC');
        $stmt->execute([$_GET['id']]);
        $Colis = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (empty($Bon)) {
    http_response_code(404);
    exit('Bon de livraison introuvable.');
}
$signature = "";

$options = new Options();
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);
$maxRows = 13;

$calcRows = 0;
$html = '
<!DOCTYPE html>
    <html>
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        <style>
            body {
                margin: -50px!important;
                padding: 20px;
                font-family: \'DejaVu Sans\', Georgia, serif;
                background-size: cover;
                background-repeat: no-repeat;
                background-position: center;
            }
            p b {
                font-weight: 400;
            }
            p {
                margin: 5px;
            }
            hr {
                display:none;
            }
            .Logo {
                position:absolute; 
                top: 30px;
                left: -5px;
                height: 70px;
            }
            .ClientInfo {
                position: absolute;
                top: 180px;
                left: 320px;
            }
            .ClientName {
                font-weight:bold;
                font-size:17px;
            }
            .ClientInfo p {
                padding:5px;
                margin: 0 0 0 5px;
            }
            .Information_Text {
                position: absolute;
                top: 120px;
                left: 9px;
            }
            .FactInfo {
                padding:110px 0 50px 0;
                height: 70px;
                font-size:16px;
            }
            .FactNumber {
                font-weight:bold;
            }
            .L1_Titles {
                position: absolute;
                top: 140px;
                left: 25px;
                font-size:15px;
            }
            .L1_Values {
                position: absolute;
                top: 140px;
                left: 100px;
                font-size:15px;
                max-width:300px;
            }
            .L1_Titles p ,
            .L1_Values p {
                height: 25px;
            }
            .DocType {
                position: absolute;
                color:#1b8f8c;
                top:25px;
                right:-15px;
                font-size:55px;
                font-weight:1000;
                padding:5px; 
            }            
            .L2_T_V {
                position: absolute;
                top: 150px;
                left: 420px;
                font-size:15px;
            }
            .responsable_info {
                position: fixed;
                bottom: -30px;
                color:#1b8f8c;
                font-weight:bold;
                font-size: 10px;
                right: -30;
                width: 57%;
                height: 50px;
                text-align: center;
            }
            .responsable_info p {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                margin: 0;
                width: 95%;
            }
            .container {
                text-align: left;
                width: 100%;
            }
            .Table {
                border-collapse: collapse;
                margin: 0;
                width: 100%;
                font-weight:bold;
                padding:0;
            }
            .Table th {
                border: 1px solid #96979b;
                text-align: center;
                font-weight: bpld;
                font-size:14px;
                padding:7px;
                background-color: #1b8f8c;
                color:white;
            }
            .Table td {
                border: 1px solid #96979b;
                text-align: center;
                padding:5px;
                font-size:11px;
            }
            .XSFFSS {
                border-top: 2px solid#f9bc59;
            }
            .Table tr:nth-child(2n-1) {
                background-color: #e7e7e7b6;
            }
            .Table tr:nth-child(2n) {
                background-color: #ffffff9f;
            }
            .page-break {
                page-break-after: always;
            }
            .NumberPages {
                color:black;
                font-size:12px;
                position: fixed;
                top:-30px;
                right:-50%;
                background-color:#00000012;
            }
            .PaymentM {
                font-size:13px;
                margin-left:15px;
                border:3px solid #1b8f8c;
                padding:5px 10px;
                width: 92%
            }
            .SpanX {
                display:block;
                padding-bottom:5px;
            }
            .cachet {
                width: 100px;
                height: 100px;
                position: absolute;
                top:-15px;
                left:35%;
            }
        </style>
    </head>
    <body>
        <img src="' . Cdn_URL_ . '/assets/img/backgrounds/bonLV.png" style="position: absolute; top:-50px; left:-50; width:calc(100% + 115px); height: calc(100% + 110px)">
        <div style="position: relative; z-index: 10; margin:10px;">
            <img class="Logo" src="' . Cdn_URL_ . '/assets/img/logo.png">
            <p class="DocType">Bon de Livraison</p>
            <div>
                <div class="FactInfo">
                    <p class="ClientName">Livreur : ' . preserveLatinDigits($Bon['livreur_name'], $arabic) . '</p>
                    <p class="FactNumber">Bon Livraison N° : ' . $Bon['reference'] . '</p>
                    <p>Nb. Commandes : ' .  $Bon["num_colis"] . '</p>
                    <p>Date de Création : ' . DateTime::createFromFormat('Y-m-d H:i:s', $Bon["date_creation"])->format('d/m/Y | H:i') . '</p>
                </div>
            </div>
            
            <div class="container">
                <table class="Table">
                    <thead>
                        <tr>
                            <th>N</th>
                            <th>Code denvoi</th>
                            <th>Vendeur</th>
                            <th>Clint</th>
                            <th>Produit</th>
                            <th>Ville</th>
                            <th>Prix</th>
                            <th>Etat</th>
                        </tr>
                    </thead>
                    <tbody>';
                        $calcRows = 0;
                        foreach ($Colis as $index => $Coli) {
                            if ($calcRows <= $maxRows) {
                                $html .= '
                        <tr>
                            <td>' . ($index + 1) . '</td>
                            <td>' . $Coli['tracking_code'] . '</td>
                            <td>' . preserveLatinDigits($Coli['vendeur_name'], $arabic) . '<br>' . $Coli['vendeur_phone'] . '</td>
                            <td>' . preserveLatinDigits($Coli['client_name'], $arabic) . '<br>' . $Coli['client_phone'] . '</td>
                            <td>' . preserveLatinDigits($Coli['title'], $arabic) . '</td>
                            <td>' . preserveLatinDigits($Coli['client_ville'], $arabic) . ' - ' . preserveLatinDigits($Coli['client_quartier'], $arabic) . '</td>
                            <td>' . $Coli['prix'] . ' Dh</td>
                            <td></td>
                        </tr>';
                                $calcRows++;
                            } elseif ($calcRows > $maxRows) {
                                $maxRows = 22;
                                $calcRows = 0;
                                $html .= '
                        <tr>
                            <td>' . ($index + 1) . '</td>
                            <td>' . $Coli['tracking_code'] . '</td>
                            <td>' . preserveLatinDigits($Coli['vendeur_name'], $arabic) . '<br>' . $Coli['vendeur_phone'] . '</td>
                            <td>' . preserveLatinDigits($Coli['client_name'], $arabic) . '<br>' . $Coli['client_phone'] . '</td>
                            <td>' . preserveLatinDigits($Coli['title'], $arabic) . '</td>
                            <td>' . preserveLatinDigits($Coli['client_ville'], $arabic) . ' - ' . preserveLatinDigits($Coli['client_quartier'], $arabic) . '</td>
                            <td>' . $Coli['prix'] . ' Dh</td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="page-break"></div>
            <div style="position: absolute;top:-50px;left:-50px; width: 1000px; height:90%; background-color:white;display:none;"></div>
            <div class="container" style="position: absolute;top: 50px;left: 50%;width: 100%;height: 90%;background-color: transparent;transform: translate(-50%);">
                <table class="Table" style="margin-top:20px;">
                    <tbody>';
                            }
                        }
                        if (trim($Bon['id']) !== '') {
                            $cleaned_detail = ltrim($Bon['id']);
                            $services_detail = "<b>Information :</b> " . PHP_EOL . $cleaned_detail;
                        } else {
                            $services_detail = "";
                        }
                        $html .= '
                        

                    </tbody>
                </table>
            </div>
        </div>

    </body>
</html>';

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream($Bon["reference"] . '.pdf', ["Attachment" => false]);
