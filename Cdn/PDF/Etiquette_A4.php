<?php
include "../Config/config.php";
require_once Cdn_Path_  . '/vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;
use ArPHP\I18N\Arabic;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Writer\PngWriter;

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

require_once __DIR__ . '/Label_Parcels.php';
$tickets = valimexLabelParcels($pdo, $_GET);

$html = '<meta charset="UTF-8">';
$html .= '<html dir="rtl" lang="ar">';
$html .= '<style>
    * { 
        font-family: DejaVu Sans, sans-serif; 
        margin: 2px; 
        padding: 0; 
    }
    body {
        margin: 5px 2px;
        width: 99%;
    }
    .ticket_holder {
        width: 100%;
        overflow: hidden;
    }
    .ticket {
        display: inline-block;
        width: 240px;
        height: 350px;
        border: 1px solid #000;
        padding: 5px;
        font-size: 10px;
        vertical-align: top;
    }
    .f-z-10 {
        font-size: 10px;
    }
    .f-z-7 {
        font-size: 7px;
    }
    .ticket {
        width: 240px;
        height: 350px;
        border: 1px solid #000;
        padding: 5px;
        position: relative;
    }
    .header {
        display: inline-block;
        width: 100%;
        margin: 0;
        text-align: center;
        margin-bottom: 1px;
        vertical-align: top;
    }
    .header img {
        width: 70%;
    }
    .details {
        margin-top: 0px;
    }
    .2Titels {
        display: inline-block;
        width: 100%;
        margin-left: -0.5%;
        margin-bottom: 1px;
        vertical-align: top;
        padding-left:2px;
        text-align:center;
        font-weight:100;
    }
    .details .Child2 {
        display: inline-block;
        width: 73.5%;
        margin-left: -0.5%;
        margin-bottom: 1px;
        vertical-align: top;
        padding-left:2px;
        border:.1px solid black;
        border-radius:2px;
    }
    .details .Child3 {
        display: inline-block;
        width: 23.43%;
        margin-left: -0.5%;
        margin-right: 0px;
        margin-bottom: 1px;
        vertical-align: top;
        padding-left:2px;
        border:.1px solid black;
        border-radius:2px;
    }
    .details .Child {
        display: inline-block;
        width: 100%;
        margin-left: -0.5%;
        margin-bottom: 1px;
        vertical-align: top;
        padding-left:2px;
        border:.1px solid black;
        border-radius:2px;
    }
    .details_25 {
        margin: 0px;
        margin-top:5px;
    }
    .details_25 div {
        display: inline-block;
        width: 23%;
        margin: 0px;
        margin-bottom: 1px;
        vertical-align: top;
        font-size:7px;
        border:.1px solid black;
        padding:1px;
        border-radius:2px;
    }
    .details_100 {
        display: inline-block;
        width: 99%;
        margin: 0px;
        margin-top: 5px;
        margin-bottom: 1px;
        vertical-align: top;
        border:.1px solid black;
        padding-left:2px;
        height: 24px;
        border-radius:2px;
    }
    .footer {
        text-align: center;
        margin-top: 5px;
    }
    .barcode {
        text-align: center;
        margin-top: 5px;
    }
    .barcode img {
        width: 200px;
    }
    .F12 {
        font-size:15px;
    }
    .padding-top-2 {
        padding-top:2px;
    }
    .stock_code {
        position: absolute;
        bottom: -3px;
        right:-3px;
        font-size:13px;
        background-color: black;
        color: white;
        padding: 3px;
        border-radius: 10px 0 0 0;
    }
    .Res_Text {
        position: absolute;
        bottom: -3px;
        left:-5px;
        font-size:5.5px;
        padding: 3px;
    }
</style>
<body>
<div class="ticket_holder">
';
foreach ($tickets as $ticket) {
    $title = htmlspecialchars($ticket['title']);
    $shortTitle = (strlen($title) > 30) ? substr($title, 0, 30) . '...' : $title;
    $formattedTitle = formatIfFrench($arabic->utf8Glyphs($shortTitle));
    $quantity = htmlspecialchars($ticket['quantites']);

    $code = $barcode->getBarcode($ticket['tracking_code'], $barcode::TYPE_CODE_128);
    $barcodeBase64 = base64_encode($code);

    $writer = new PngWriter();

    // QR Code
    $qrCode = new QrCode(
        data: (string) $ticket['tracking_code'],
        encoding: new Encoding('UTF-8'),
        errorCorrectionLevel: ErrorCorrectionLevel::High,
        size: 200, // الحجم
        margin: 10,
        roundBlockSizeMode: RoundBlockSizeMode::Margin,
        foregroundColor: new Color(0, 0, 0),
        backgroundColor: new Color(255, 255, 255)
    );

    $writer = new PngWriter();
    $result = $writer->write($qrCode);
    $dataUri = $result->getDataUri();
    $html .= '
    <div class="ticket f-z-10">
        <div class="header">
            <img src="' . Cdn_URL_ . '/assets/img/Full_LogoW.png" alt="Logo">
        </div>
        <div class="details">
            <div class="2Titels f-z-7">Expéditeur : ' . $ticket['vendeur_name'] . ' - ' . $ticket['vendeur_phone'] .'</div>
            <div class="Child2 f-z-10">
                <u><strong>Produit :</strong></u><br>
                <span><strong>- ' . formatIfFrench(preserveLatinDigits((strlen($title = htmlspecialchars($ticket['title'])) > 30 ? substr($title, 0, 30) . '...' : $title), $arabic)) . '</strong> (x'. htmlspecialchars($ticket['quantites']) .')</span><br>
                <span><strong>- Prix : </strong><strong class="F12">' . htmlspecialchars($ticket['prix']) . ' Dh</strong></span><br>
            </div>
            <div class="Child3 f-z-10">
                <img src="' . $dataUri . '" alt="QR Code" style="width: 50px; height: 50px;">
            </div>
            <div class="Child f-z-10">
                <u><strong>Destinataire :</strong></u><br>
                <span><strong>- ' . formatIfFrench(preserveLatinDigits(htmlspecialchars($ticket['client_name']), $arabic)) . '</strong></span><br>
                <span><strong>- ' . htmlspecialchars($ticket['client_phone']) . '</strong></span><br>
                <span><strong>- ' . formatIfFrench(htmlspecialchars($ticket['client_ville'])) . 
                (!empty(trim($ticket["client_quartier"])) ? ' - ' . formatIfFrench(preserveLatinDigits(htmlspecialchars($ticket["client_quartier"]), $arabic)) : '') . 
                '</strong></span><br>' .

                (!empty(trim($ticket["client_adresse"])) ? '<span><strong>- ' . substr(formatIfFrench(preserveLatinDigits(htmlspecialchars($ticket["client_adresse"]), $arabic)), 0, 70) . (strlen($ticket["client_adresse"]) > 70 ? '...' : '') . '</strong></span>' : '') . '
            </div>
        </div>
        
        <div class="details_25">
            <div>Ouvert :  <strong>' . ($ticket['is_ouvrable'] == 1 ? '<span style="color: green;">✔</span>' : '<span style="color: red;">✖</span>') . '</strong></div>
            <div>Échange :  <strong>' . ($ticket['is_echange'] == 1 ? '<span style="color: green;">✔</span>' : '<span style="color: red;">✖</span>') . '</strong></div>
            <div>Essaye :  <strong>' . ($ticket['is_essayage'] == 1 ? '<span style="color: green;">✔</span>' : '<span style="color: red;">✖</span>') . '</strong></div>
            <div>Fragile :  <strong>' . ($ticket['is_fragile'] == 1 ? '<span style="color: green;">✔</span>' : '<span style="color: red;">✖</span>') . '</strong></div>
        </div>
        <div class="details_100">Remarque : <strong>' . (strlen($commentaire = htmlspecialchars($ticket['commentaire'])) > 70 ? substr($commentaire, 0, 70) . '...' : $commentaire) . '</strong> </div>

        <div class="barcode">
            <img src="data:image/png;base64,' . $barcodeBase64 . '" alt="Barcode"> 
            <p>' . htmlspecialchars($ticket['tracking_code']) . ' - ' . (new DateTime($ticket['creation_date']))->format('d/m/Y') . '</p>
        </div>
        <div class="Res_Text">
            <p><strong>VitLiv Est Responsable Uniquement du Service de Livraison.</strong></p>
        </div>  
        <div class="stock_code">
            <p>' . htmlspecialchars($ticket['stock_code']) . '</p>
        </div>
    </div>';
}

$html .= '</div></body>';

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("tickets.pdf", ["Attachment" => false]);