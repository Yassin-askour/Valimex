<?php

require_once __DIR__ . '/Stock_Catalog.php';

// The same predicate is used by the menu, the selector and the transaction.
function sellerPickupEligibleSql(): string
{
    return "e.vendeur_id = ? AND e.status_code = 'created' AND e.date_ramassage IS NULL
        AND NOT EXISTS (
            SELECT 1 FROM ramassage r
            WHERE r.vendeur_id = e.vendeur_id AND r.type = 'Colis'
              AND r.statu NOT IN ('Annulé', 'Ramassage Annulé')
              AND (r.id = e.bon_ramassage_id OR r.ramassage_id = e.bon_ramassage_ref
                   OR FIND_IN_SET(e.tracking_code, REPLACE(r.colis_list, ' ', '')) > 0)
        )";
}

function sellerPickupEligibleCount(PDO $pdo, int $seller): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM active_expeditions e WHERE ' . sellerPickupEligibleSql());
    $stmt->execute([$seller]);
    return (int) $stmt->fetchColumn();
}

function sellerPickupCounts(PDO $pdo, int $seller, ?array $view = null): array
{
    return [
        'eligible' => valimexCanRoute('seller', 'List_Ramassage')
            ? ($view === null ? sellerPickupEligibleCount($pdo, $seller) : count($view['parcels'])) : 0,
        'stockEligible' => valimexCanRoute('seller', 'operations/Add/Ramassage_Stock', 'POST')
            ? ($view === null ? sellerStockIncomingCount($pdo, $seller) : array_sum(array_column($view['stock'], 'pending'))) : 0,
    ];
}

function sellerPickupView(PDO $pdo, int $seller): array
{
    $parcels = $stock = [];
    $showRequests = valimexCanRoute('seller', 'List_Ramassage');
    if ($showRequests) {
        $stmt = $pdo->prepare('SELECT e.tracking_code, e.title, e.client_ville
            FROM active_expeditions e WHERE ' . sellerPickupEligibleSql() . ' ORDER BY e.id DESC');
        $stmt->execute([$seller]);
        $parcels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    if (valimexCanRoute('seller', 'operations/Add/Ramassage_Stock', 'POST')) {
        $stock = sellerStockIncoming($pdo, $seller);
    }
    $stmt = $pdo->prepare("SELECT ramassage_id, creation_date, type, quantite, vendeur_ville,
            vendeur_adresse, statu, date_ramassage
        FROM ramassage WHERE vendeur_id = ? AND seller_deleted_at IS NULL
          AND (? OR type = 'Stock') AND statu IN ('En Attente Ramassage', 'Ramassage En Cour', 'Reporté', 'Ramassage Reporté')
        ORDER BY creation_date DESC, id DESC");
    $stmt->execute([$seller, $showRequests ? 1 : 0]);
    return ['parcels' => $parcels, 'stock' => $stock, 'pending' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
}

function sellerPickupJson(array $data, int $status = 200): never
{
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($status);
    exit(json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));
}
