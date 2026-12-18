<?php

function sellerPickupMarkup(array $view, array $selected = []): array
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
                        <span class="pickup-status"><i class="ti ti-clock" aria-hidden="true"></i><?= $status ?></span>
                    </div>
                    <p class="pickup-meta">
                        <time datetime="<?= parcelText($request['creation_date']) ?>"><?= (new DateTimeImmutable($request['creation_date']))->format('d/m/Y à H:i') ?></time>
                        · <?= (int) $request['quantite'] ?> colis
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
        'eligible' => count($view['parcels']), 'pending' => count($view['pending']),
        'choices' => $choices, 'requests' => ob_get_clean(),
    ];
}
