<?php
if (!$historyItem): ?>
    <p class="stock-empty" role="status">Cette référence est introuvable dans votre stock.</p>
    <?php return;
endif;
$actions = [
    'product_created' => ['Création du produit', 'package', 'positive'],
    'product_updated' => ['Modification du produit', 'pencil', 'transfer'],
    'variant_added' => ['Ajout de la variante', 'circle-plus', 'positive'],
    'variant_updated' => ['Modification de la variante', 'pencil', 'transfer'],
    'created' => ['Stock déclaré', 'package', 'positive'],
    'replenished' => ['Réapprovisionnement déclaré', 'circle-plus', 'positive'],
    'requested' => ['Réservation pour ramassage', 'clipboard-list', 'pending'],
    'collected' => ['Ramassage confirmé', 'truck-delivery', 'transfer'],
    'partially_collected' => ['Ramassage partiel', 'truck-delivery', 'transfer'],
    'not_collected' => ['Unités non ramassées', 'arrow-back-up', 'problem'],
    'cancelled' => ['Ramassage annulé', 'circle-x', 'problem'],
    'removed' => ['Retrait du bon', 'arrow-back-up', 'problem'],
    'restored' => ['Réservation après restauration du bon', 'rotate', 'pending'],
    'received' => ['Réception au hub', 'building-warehouse', 'positive'],
    'used' => ['Sortie du stock vers un colis', 'package-export', 'transfer'],
];
$roles = ['seller' => 'Vendeur', 'admin' => 'Administration', 'courier' => 'Livreur', 'system' => 'Système'];
$locations = ['seller' => 'Chez le vendeur', 'requested' => 'Réservées au ramassage', 'transfer' => 'En transfert',
    'hub' => 'Disponibles au hub', 'parcel' => 'Affectées à un colis'];
$states = ['En Attente' => 'En attente', 'En Attente Ramassage' => 'Ramassage demandé', 'Ramassé' => 'Ramassé',
    'Valide' => 'Reçu au hub', 'Mort' => 'Stock mort', 'Annulé' => 'Annulé'];
$transition = static function ($before, $after) {
    if ($before !== null && $after !== null && $before !== $after) return $before . ' → ' . $after;
    return $after ?? $before;
};
?>
<div class="stock-history-content">
    <p class="stock-history-reference"><strong><?= parcelText($historyItem['title']) ?></strong> · <?= parcelText($historyItem['stock_id']) ?></p>
    <?php if (!$moves && !$legacy): ?><p class="stock-empty">Aucun mouvement enregistré pour cette référence.</p><?php endif; ?>
    <?php if ($moves): ?>
        <ol class="stock-timeline" aria-label="Chronologie des mouvements">
            <?php foreach ($moves as $move):
                [$action, $icon, $tone] = $actions[$move['action']] ?? [$move['action'], 'history', 'transfer'];
                $productEvent = $move['stock_id'] === null;
                $subject = $productEvent ? $historyItem['product_name'] : $historyItem['title'];
                $reference = $productEvent ? $historyItem['product_reference'] : $historyItem['stock_id'];
                $from = $locations[$move['from_bucket']] ?? null;
                $to = $locations[$move['to_bucket']] ?? null;
                $state = $transition($states[$move['status_before']] ?? $move['status_before'],
                    $states[$move['status_after']] ?? $move['status_after']);
                $quantity = $transition($move['quantity_before'] === null ? null : (int) $move['quantity_before'],
                    $move['quantity_after'] === null ? null : (int) $move['quantity_after']);
                $date = new DateTimeImmutable($move['occurred_at']);
            ?>
                <li>
                    <span class="stock-timeline-icon" data-event-tone="<?= $tone ?>"><i class="ti ti-<?= $icon ?>" aria-hidden="true"></i></span>
                    <div class="stock-event">
                        <div class="stock-event-heading">
                            <strong><?= parcelText($action) ?></strong>
                            <?php if ($move['quantity']): ?><span class="stock-event-amount"><?= (int) $move['quantity'] ?> unité(s)</span><?php endif; ?>
                        </div>
                        <small class="stock-event-meta">
                            <time datetime="<?= parcelText($date->format(DATE_ATOM)) ?>"><?= $date->format('d/m/Y à H:i') ?></time>
                            · <?= parcelText($roles[$move['actor_role']] ?? $move['actor_role']) ?>
                            <?= $move['actor_id'] ? '#' . (int) $move['actor_id'] : '' ?>
                            <?= $move['actor_name'] ? ' · ' . parcelText($move['actor_name']) : '' ?>
                        </small>
                        <p class="stock-event-subject"><?= parcelText($subject) ?> · <?= parcelText($reference) ?></p>
                        <?php if ($from || $to || $state !== null || $quantity !== null || $move['pickup_ref']): ?>
                        <dl class="stock-event-data">
                            <?php if ($from || $to): ?><div><dt>Mouvement</dt><dd><?= parcelText($transition($from, $to)) ?></dd></div><?php endif; ?>
                            <?php if ($state !== null): ?><div><dt>État</dt><dd><?= parcelText($state) ?></dd></div><?php endif; ?>
                            <?php if ($quantity !== null): ?>
                                <div><dt><?= $move['quantity_bucket'] === 'pickup' ? 'Unités prévues puis ramassées'
                                    : ($move['quantity_bucket'] === 'hub' ? 'Solde au hub' : 'Solde chez le vendeur') ?></dt>
                                    <dd><?= parcelText($quantity) ?></dd></div>
                            <?php endif; ?>
                            <?php if ($move['pickup_ref']): ?><div><dt>Bon</dt><dd><?= parcelText($move['pickup_ref']) ?></dd></div><?php endif; ?>
                        </dl>
                        <?php endif; ?>
                        <?php if ($move['details']): ?><p class="stock-event-note"><?= parcelText($move['details']) ?></p><?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
    <?php if ($legacy): ?>
        <details class="stock-history-legacy" <?= $moves ? '' : 'open' ?>>
            <summary>Historique précédent</summary>
            <ol class="stock-timeline mt-2">
                <?php foreach ($legacy as $event): $date = new DateTimeImmutable($event['creation_date']); ?>
                    <li>
                        <span class="stock-timeline-icon" data-event-tone="transfer"><i class="ti ti-history" aria-hidden="true"></i></span>
                        <div class="stock-event">
                            <strong><?= parcelText($event['statu']) ?></strong>
                            <small class="stock-event-meta">
                                <time datetime="<?= parcelText($date->format(DATE_ATOM)) ?>"><?= $date->format('d/m/Y à H:i') ?></time>
                                · <?= parcelText($event['action_par']) ?>
                            </small>
                            <p class="stock-event-subject"><?= parcelText($historyItem['title'] . ' · ' . $historyItem['stock_id']) ?></p>
                            <?php if ($event['commentaire'] !== ''): ?><p class="stock-event-note"><?= parcelText($event['commentaire']) ?></p><?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </details>
    <?php endif; ?>
    <?php if ($historyPage > 1 || $more): ?>
        <nav class="stock-heading-row mt-3" aria-label="Pages de l’historique">
            <?php if ($historyPage > 1): ?>
                <a class="btn btn-outline-secondary" data-stock-history-link href="<?= parcelText($url(['mouvements' => $historyId, 'page_mouvements' => $historyPage - 1])) ?>#stock-history">Précédent</a>
            <?php endif; ?>
            <span>Page <?= $historyPage ?></span>
            <?php if ($more): ?>
                <a class="btn btn-outline-secondary" data-stock-history-link href="<?= parcelText($url(['mouvements' => $historyId, 'page_mouvements' => $historyPage + 1])) ?>#stock-history">Suivant</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
