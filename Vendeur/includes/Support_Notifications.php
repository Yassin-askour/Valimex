<?php

function sellerUnreadSupport(PDO $pdo, int $sellerId): array
{
    $stmt = $pdo->prepare("SELECT t.id, COUNT(*) FROM tickets t JOIN messages m ON m.ticket_id = t.id
        WHERE t.vendeur_id = ? AND m.sender_type = 'support' AND m.seen = 0 GROUP BY t.id");
    $stmt->execute([$sellerId]);
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}
