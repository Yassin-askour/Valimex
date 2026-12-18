<?php
require_once __DIR__ . '/Parcel_Categories.php';

function sellerParcelIntent(string $key, int $seller): string
{
    return hash_hmac('sha256', $seller . ':' . $key, valimexFormToken('parcel-intent'));
}

// Creation and closing take this same per-seller lock, including the very first order.
function sellerSeriesLock(PDO $pdo, int $seller): int
{
    $pdo->prepare('INSERT INTO seller_parcel_series (seller_id) VALUES (?)
        ON DUPLICATE KEY UPDATE seller_id = VALUES(seller_id)')->execute([$seller]);
    $stmt = $pdo->prepare('SELECT generation FROM seller_parcel_series WHERE seller_id = ? FOR UPDATE');
    $stmt->execute([$seller]);
    return (int) $stmt->fetchColumn();
}

function sellerSeriesRead(PDO $pdo, int $seller): array
{
    // One snapshot for the list, confirmed amounts and the version used by the dialog and PDF.
    $stmt = $pdo->prepare('SELECT s.generation, e.id, e.tracking_code, e.client_name, e.client_ville,
        e.title, e.prix, e.tarif, e.status_code, e.statut,
        SUM(e.prix) OVER () AS gross, SUM(e.tarif) OVER () AS fees,
        SUM(e.prix - e.tarif) OVER () AS net
        FROM seller_parcel_series s
        LEFT JOIN seller_parcel_series_items i ON i.seller_id = s.seller_id
        LEFT JOIN active_expeditions e ON e.id = i.expedition_id AND e.vendeur_id = s.seller_id
        WHERE s.seller_id = ? ORDER BY e.id DESC');
    $stmt->execute([$seller]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $number = (int) ($rows[0]['generation'] ?? 1);
    $items = array_values(array_filter($rows, static fn ($row) => $row['id'] !== null));
    return [
        'number' => $number, 'items' => $items,
        'version' => hash('sha256', $seller . ':' . $number . ':' . implode(',', array_column($items, 'id'))),
    ];
}

function sellerSeriesPrint(array $series): never
{
    if (!valimexCanRoute('seller', 'Detail_Commande')) valimexDenyAccess();
    $version = $_GET['labels'] ?? null;
    if (!$series['items'] || !is_string($version) || !hash_equals($series['version'], $version)) {
        http_response_code(409);
        exit(parcelText(parcelEntryText('La série a changé. Actualisez la page avant d’imprimer.')));
    }
    // Use the authenticated seller session on this host, including during an authorized Admin visit.
    // The existing generator reads $_GET and checks seller ownership again.
    global $pdo;
    $_GET = ['id' => implode(',', array_column($series['items'], 'tracking_code'))];
    chdir(Cdn_Path_ . 'PDF');
    require Cdn_Path_ . 'PDF/Etiquette_A4.php';
    exit;
}

function sellerSeriesPanel(array $series): array
{
    $items = $series['items'];
    $first = $items[0] ?? [];
    $canRead = valimexCanRoute('seller', 'Detail_Commande');
    $t = 'parcelEntryText';
    $money = static fn ($value) => number_format((float) $value, 2, ',', ' ') . ' ' . parcelEntryText('DH');
    ob_start();
    ?>
    <header class="parcel-section-heading">
        <span class="parcel-section-icon"><i class="ti ti-stack-2" aria-hidden="true"></i></span>
        <h2 id="series-title"><?= $t('Ma série') ?></h2>
        <span class="series-count"><?= count($items) ?> <?= $t('colis') ?></span>
        <?php if ($items): ?>
            <button type="button" class="btn series-reset" id="series-reset" aria-label="<?= $t('Réinitialiser la série') ?>">
                <i class="ti ti-rotate" aria-hidden="true"></i>
                <span class="series-reset-tooltip" aria-hidden="true"><?= $t('Réinitialiser la série') ?></span>
            </button>
        <?php endif; ?>
    </header>
    <dl class="series-totals">
        <div><dt><?= $t('À encaisser') ?></dt><dd><?= $money($first['gross'] ?? 0) ?></dd></div>
        <div><dt><?= $t('Frais de livraison') ?></dt><dd><?= $money($first['fees'] ?? 0) ?></dd></div>
        <div class="series-net"><dt><?= $t('Net estimé') ?></dt><dd><?= $money($first['net'] ?? 0) ?></dd></div>
    </dl>
    <p class="parcel-hint"><?= $t('Encaissements moins frais de livraison, si tous les colis sont livrés.') ?></p>
    <?php if ($items): ?>
        <ol class="series-list" tabindex="0" aria-labelledby="series-title">
            <?php foreach ($items as $item): ?>
                <li>
                    <div class="series-line">
                        <?php if ($canRead): ?>
                            <a dir="ltr" href="<?= parcelText(Vendeur_URL_ . 'Detail_Commande?id=' . rawurlencode($item['tracking_code'])) ?>">
                                <?= parcelText($item['tracking_code']) ?><i class="ti ti-arrow-up-right" aria-hidden="true"></i>
                            </a>
                        <?php else: ?>
                            <bdi><?= parcelText($item['tracking_code']) ?></bdi>
                        <?php endif; ?>
                        <?php $status = parcelStatusView($item['status_code'], $item['statut']); ?>
                        <span class="badge" data-parcel-status="<?= parcelText($status['code']) ?>" style="<?= parcelText($status['style']) ?>">
                            <i class="ti <?= sellerParcelStatusIcon($status['code'], $item['statut']) ?>" aria-hidden="true"></i>
                            <?= parcelText($t($status['label'])) ?>
                        </span>
                    </div>
                    <strong><bdi><?= parcelText($item['client_name']) ?></bdi> · <bdi><?= parcelText($item['client_ville']) ?></bdi></strong>
                    <div class="series-line">
                        <bdi><?= parcelText($item['title']) ?></bdi>
                        <b><?= $money($item['prix']) ?></b>
                    </div>
                    <small><?= $t('Frais de livraison') ?> · <?= $money($item['tarif']) ?></small>
                </li>
            <?php endforeach; ?>
        </ol>
        <?php if ($canRead): ?>
            <div class="series-actions">
                <a class="btn parcel-secondary" target="_blank" rel="noopener" href="<?= parcelText(Vendeur_URL_ . 'Nouvelle_Colis?labels=' . $series['version'] . (parcelEntryArabic() ? '&lang=ar' : '')) ?>">
                    <i class="ti ti-printer" aria-hidden="true"></i><?= $t('Imprimer les étiquettes') ?>
                </a>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="series-empty">
            <i class="ti ti-package" aria-hidden="true"></i>
            <p><?= $t('Vos colis confirmés apparaîtront ici.') ?></p>
        </div>
    <?php endif; ?>
    <?php
    return [
        'html' => ob_get_clean(), 'count' => count($items),
        'number' => $series['number'], 'version' => $series['version'],
    ];
}
