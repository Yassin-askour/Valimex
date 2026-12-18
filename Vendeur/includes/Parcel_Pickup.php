<?php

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

function sellerPickupView(PDO $pdo, int $seller): array
{
    $stmt = $pdo->prepare('SELECT e.tracking_code, e.title, e.client_ville
        FROM active_expeditions e WHERE ' . sellerPickupEligibleSql() . ' ORDER BY e.id DESC');
    $stmt->execute([$seller]);
    $parcels = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("SELECT ramassage_id, creation_date, quantite, vendeur_ville,
            vendeur_adresse, statu, date_ramassage
        FROM ramassage WHERE vendeur_id = ? AND type = 'Colis'
          AND statu IN ('En Attente Ramassage', 'Ramassage En Cour', 'Reporté', 'Ramassage Reporté')
        ORDER BY creation_date DESC, id DESC");
    $stmt->execute([$seller]);
    return ['parcels' => $parcels, 'pending' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
}

function sellerPickupJson(array $data, int $status = 200): never
{
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($status);
    exit(json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));
}
