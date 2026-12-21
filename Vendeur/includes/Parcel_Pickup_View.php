<?php

require_once __DIR__ . '/Parcel_Pricing.php';

function sellerPickupMarkup(array $view, array $selected = [], array $quantities = []): array
{
    ob_start();
    foreach ($view['parcels'] as $parcel):
        $code = $parcel['tracking_code']; ?>
        <label class="pickup-choice">
            <input class="form-check-input" type="checkbox" name="Colis_List[]" value="<?= parcelText($code) ?>"
                <?= in_array($code, $selected, true) ? 'checked' : '' ?>>
            <span><strong><?= parcelText($code) ?></strong>
                <small><?= parcelText($parcel['title']) ?> · <?= parcelText($parcel['client_ville']) ?></small></span>
        </label>
    <?php endforeach;
    $choices = ob_get_clean();

    ob_start();
    foreach ($view['stock'] as $item):
        $id = (int) $item['id'];
        $pending = (int) $item['pending'];
        $value = (int) ($quantities[$id] ?? 0);
        if ($value > $pending) $value = 0;
        $inputId = "pickup-quantity-$id"; ?>
        <div class="pickup-stock-row">
            <span class="pickup-stock-image">
                <?php if ($photo = sellerStockPhoto($item['photo'])): ?>
                    <img src="<?= parcelText($photo) ?>" alt="" loading="lazy">
                <?php else: ?><i class="ti ti-building-warehouse" aria-hidden="true"></i><?php endif; ?>
            </span>
            <span class="pickup-stock-name">
                <strong><?= parcelText($item['title']) ?></strong>
                <small><?= parcelText($item['stock_id']) ?> · <?= $pending ?> disponible(s)</small>
            </span>
            <div class="pickup-stock-quantity">
                <label class="form-label" for="<?= $inputId ?>">À ramasser <span class="visually-hidden"><?= parcelText($item['stock_id']) ?></span></label>
                <?php if ($item['product_id'] === null): ?>
                    <select class="form-select" id="<?= $inputId ?>" name="quantity[<?= $id ?>]" data-pickup-stock>
                        <option value="">Aucune</option>
                        <option value="<?= $pending ?>" <?= $value === $pending ? 'selected' : '' ?>>Tout le dépôt</option>
                    </select>
                <?php else: ?>
                    <input class="form-control" id="<?= $inputId ?>" type="number" name="quantity[<?= $id ?>]"
                        min="0" max="<?= $pending ?>" value="<?= $value ?: '' ?>" placeholder="0" data-pickup-stock>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach;
    $stockChoices = ob_get_clean();

    ob_start();
    if (!$view['pending']): ?>
        <p class="pickup-empty"><i class="ti ti-calendar-time" aria-hidden="true"></i>Aucune demande en attente pour le moment.</p>
    <?php else: ?>
        <ul class="pickup-requests">
            <?php foreach ($view['pending'] as $request):
                $code = $request['ramassage_id'];
                $status = match ($request['statu']) {
                    'Ramassage En Cour' => 'Ramasseur affecté',
                    'Reporté', 'Ramassage Reporté' => 'Reporté',
                    default => 'En attente',
                };
                ?>
                <li>
                    <div class="pickup-request-heading">
                        <strong><?= parcelText($code) ?></strong>
                        <span class="pickup-type" data-type="<?= $request['type'] === 'Stock' ? 'stock' : 'parcel' ?>"><?= $request['type'] === 'Stock' ? 'Stock' : 'Colis' ?></span>
                        <span class="pickup-status"><i class="ti ti-clock" aria-hidden="true"></i><?= $status ?></span>
                    </div>
                    <p class="pickup-meta">
                        <time datetime="<?= parcelText($request['creation_date']) ?>"><?= (new DateTimeImmutable($request['creation_date']))->format('d/m/Y à H:i') ?></time>
                        · <?= (int) $request['quantite'] ?> <?= $request['type'] === 'Stock' ? 'unité(s)' : 'colis' ?>
                        <?php if ($status === 'Reporté' && $request['date_ramassage']): ?>
                            · Prévu le <?= (new DateTimeImmutable($request['date_ramassage']))->format('d/m/Y') ?>
                        <?php endif; ?>
                    </p>
                    <div class="pickup-location">
                        <i class="ti ti-map-pin" aria-hidden="true"></i>
                        <span><strong><?= parcelText(htmlspecialchars_decode($request['vendeur_ville'], ENT_QUOTES)) ?></strong><br>
                            <?= parcelText(htmlspecialchars_decode($request['vendeur_adresse'], ENT_QUOTES)) ?></span>
                    </div>
                    <?php if (valimexCanRoute('seller', 'Detail_Ramassage')): ?>
                        <a class="btn pickup-detail" href="<?= parcelText(Vendeur_URL_ . 'Detail_Ramassage?id=' . rawurlencode($code)) ?>">
                            Voir les détails <i class="ti ti-arrow-up-right" aria-hidden="true"></i>
                        </a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif;

    return [
        'eligible' => count($view['parcels']), 'stockEligible' => array_sum(array_column($view['stock'], 'pending')),
        'pending' => count($view['pending']), 'choices' => $choices, 'stockChoices' => $stockChoices, 'requests' => ob_get_clean(),
    ];
}
