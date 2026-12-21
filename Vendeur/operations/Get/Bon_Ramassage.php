<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../includes/Parcel_Pickup_Bon.php';
require_once __DIR__ . '/../../includes/Parcel_Pickup_Tracking.php';

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
$reference = is_string($_GET['id'] ?? null) ? trim($_GET['id']) : '';
$bon = sellerPickupBon($pdo, (int) $user_id, $reference);
if (!$bon) {
    http_response_code(404);
    header('Cache-Control: no-store');
    exit('Bon de ramassage introuvable.');
}
require_once __DIR__ . '/../../../Cdn/vendor/autoload.php';

$items = sellerPickupBonDisplayItems($pdo, $bon);
$stock = $bon['type'] === 'Stock';
[, $status] = sellerPickupTrackingState($bon);
$fields = [
    'Création' => sellerPickupBonDate($bon['creation_date']),
    'Statut' => $status,
    'Vendeur' => $bon['vendeur_name'],
    'Téléphone du vendeur' => $bon['vendeur_phone'],
    'Lieu de ramassage' => $bon['vendeur_ville'],
    'Adresse de ramassage' => $bon['vendeur_adresse'],
    $stock ? 'Produits' : 'Nombre de colis' => $bon['colis_number'],
    'Livreur affecté' => $bon['livreur_name'],
];
if ($stock) $fields['Quantité totale'] = $bon['quantite'];
if ($bon['date_ramassage']) $fields['Date de ramassage'] = sellerPickupBonDate($bon['date_ramassage'], false);
$image = base64_encode(file_get_contents(__DIR__ . '/../../../Cdn/assets/img/valimex-seller-brand.png'));
$money = static fn ($value): string => is_numeric($value) ? number_format((float) $value, 2, ',', ' ') . ' MAD' : '—';
ob_start();
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 30pt 32pt 44pt; }
    body { font-family: "DejaVu Sans", sans-serif; color: #24213c; font-size: 9pt; }
    header { padding-bottom: 13pt; margin-bottom: 16pt; border-bottom: 2pt solid #6740c5; }
    header img { width: 112pt; }
    h1 { margin: 12pt 0 2pt; color: #432589; font-size: 23pt; }
    h2 { margin: 20pt 0 7pt; font-size: 13pt; color: #432589; }
    .ref { color: #544b67; font-size: 12pt; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    th, td { padding: 7pt; vertical-align: top; text-align: left; overflow-wrap: break-word; word-wrap: break-word; }
    .info { background: #f5f1fc; }
    .info th { width: 30%; }
    .info th, .info td { border-bottom: 1pt solid #e5e0ee; }
    thead th { background: #eee8f9; color: #432589; }
    .items td { border-bottom: 1pt solid #e5e0ee; }
    .item-label { margin-top: 3pt; color: #544b67; }
    .money { text-align: right; }
    tr { page-break-inside: avoid; }
    thead { display: table-header-group; }
    .note { margin-top: 14pt; }
</style>
</head>
<body>
<header>
    <img src="data:image/png;base64,<?= $image ?>" alt="VALIMEX">
    <h1>Bon de ramassage<?= $stock ? ' de stock' : '' ?></h1>
    <div class="ref"><?= parcelText($bon['ramassage_id']) ?></div>
</header>
<table class="info">
    <?php foreach ($fields as $label => $value): if ($value === null || $value === '') continue; ?>
        <tr><th><?= $label ?></th><td><?= parcelText(sellerPickupBonText((string) $value)) ?></td></tr>
    <?php endforeach; ?>
</table>
<?php if ($bon['commentaire'] !== null && trim($bon['commentaire']) !== ''): ?>
    <p class="note"><strong>Commentaire</strong><br><?= nl2br(parcelText(sellerPickupBonText($bon['commentaire']))) ?></p>
<?php endif; ?>
<h2><?= $stock ? 'Produits du bon' : 'Colis du bon' ?></h2>
<?php if (!$items): ?>
    <p>Aucun élément détaillé n’est enregistré pour ce bon.</p>
<?php else: ?>
    <table class="items">
        <thead><tr>
            <th style="width: 26%">Code</th><th>Détails</th>
            <?php if ($stock): ?><th style="width: 19%" class="money">Quantité</th>
            <?php else: ?><th style="width: 15%" class="money">Montant</th><th style="width: 15%" class="money">Livraison</th><?php endif; ?>
        </tr></thead>
        <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= parcelText($item['code']) ?></td>
                <td>
                    <?php if (isset($item['source'])): ?>
                        <?php if (!empty($item['title'])): ?><strong><?= parcelText(sellerPickupBonText($item['title'])) ?></strong><?php endif; ?>
                        <?php if (!$stock): ?>
                            <div class="item-label">
                                <?= parcelText(sellerPickupBonText(implode(' · ', array_filter([$item['client_name'], $item['client_ville'], $item['client_quartier']])))) ?>
                                <?php if (!empty($item['quantites'])): ?><br>Quantité : <?= (int) $item['quantites'] ?><?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>Détail indisponible<?php endif; ?>
                </td>
                <?php if ($stock): ?><td class="money">
                    <?= parcelText($item['quantites_demandees'] ?? $item['quantites_totale'] ?? '—') ?>
                    <?php if ($bon['statu'] === 'Ramassé' && isset($item['quantites_demandees'])): ?>
                        <div class="item-label"><?= (int) $item['quantites_totale'] ?> ramassée(s)</div>
                    <?php endif; ?>
                </td>
                <?php else: ?>
                    <td class="money"><?= $money($item['prix'] ?? null) ?></td>
                    <td class="money"><?= $money($item['tarif'] ?? null) ?></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</body>
</html>
<?php
$html = ob_get_clean();
$pdf = new Dompdf\Dompdf(['isRemoteEnabled' => false]);
$pdf->loadHtml($html, 'UTF-8');
$pdf->setPaper('A4', 'portrait');
$pdf->render();
$pdf->getCanvas()->page_text(484, 810, 'Page {PAGE_NUM} / {PAGE_COUNT}', $pdf->getFontMetrics()->getFont('DejaVu Sans'), 8, [.32, .29, .40]);
$filename = 'VALIMEX-ramassage-' . preg_replace('/[^a-zA-Z0-9_-]/', '-', $bon['ramassage_id']) . '.pdf';
header('Cache-Control: private, no-store');
$pdf->stream($filename, ['Attachment' => false]);
