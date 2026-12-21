<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../../Config/Stock_Movements.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$token = $_POST['stock_receipt_csrf'] ?? '';
$location = Admin_URL_ . 'Voir_Ramassage?id=' . (int) $id;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$id || !is_string($token)
    || empty($_SESSION['stock_receipt_csrf']) || !hash_equals($_SESSION['stock_receipt_csrf'], $token)) {
    http_response_code(403);
    exit('Confirmation invalide.');
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT ramassage_id, vendeur_id FROM ramassage
        WHERE id = ? AND type = 'Stock' AND statu = 'Ramassé' FOR UPDATE");
    $stmt->execute([$id]);
    $pickup = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$pickup) {
        $pdo->rollBack();
        message('Le ramassage du stock doit être confirmé avant sa réception.', $location, 'error');
    }

    $stmt = $pdo->prepare("SELECT id, stock_id, parent_stock_id, product_id, quantites_totale, quantites_disponibles, statu FROM stock
        WHERE ramassage_id = ? AND vendeur_id = ? AND statu = 'Ramassé' ORDER BY id FOR UPDATE");
    $stmt->execute([$pickup['ramassage_id'], $pickup['vendeur_id']]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$items) {
        $pdo->commit();
        message('Aucun stock en attente de réception pour ce ramassage.', $location, 'info');
    }

    $activate = $pdo->prepare("UPDATE stock SET statu = 'Valide', quantites_disponibles = ? WHERE id = ?");
    $replenish = $pdo->prepare("UPDATE stock SET statu = 'Valide', quantites_disponibles = quantites_disponibles + ?,
        quantites_totale = quantites_totale + ?, derniere_quantite_ajoutee = ?
        WHERE id = ? AND vendeur_id = ? AND parent_stock_id IS NULL AND product_id <=> ?
            AND (statu = 'Valide' OR (product_id IS NOT NULL AND statu = 'En Attente'))");
    $history = $pdo->prepare("INSERT INTO historique (code, vendeur_id, statu, commentaire, action_par, date_text)
        VALUES (?, ?, 'Entrepote', ?, ?, ?)");
    $parentBalance = $pdo->prepare('SELECT quantites_disponibles FROM stock WHERE id = ? AND vendeur_id = ? FOR UPDATE');
    $actor = 'VALIMEX Admin : ' . ($_SESSION['name'] ?? '');
    $dateText = date('d/m/Y H:i');
    foreach ($items as $item) {
        $quantity = (int) $item['quantites_totale'];
        if ($quantity < 1) {
            $pdo->rollBack();
            message('Une quantité de stock est invalide.', $location, 'error');
        }
        $before = (int) $item['quantites_disponibles'];
        if ($item['parent_stock_id']) {
            $parentBalance->execute([$item['parent_stock_id'], $pickup['vendeur_id']]);
            $before = (int) $parentBalance->fetchColumn();
            $replenish->execute([$quantity, $quantity, $quantity, $item['parent_stock_id'], $pickup['vendeur_id'], $item['product_id']]);
            if ($replenish->rowCount() !== 1) {
                $pdo->rollBack();
                message('Le stock d’origine du réapprovisionnement est indisponible.', $location, 'error');
            }
        }
        $activate->execute([$item['parent_stock_id'] ? 0 : $quantity, $item['id']]);
        stockMovement($pdo, (int) ($item['parent_stock_id'] ?? $item['id']), (int) $pickup['vendeur_id'],
            'received', $quantity, 'transfer', 'hub', $pickup['ramassage_id'], [
                'before' => $before, 'after' => $item['parent_stock_id'] ? $before + $quantity : $quantity, 'bucket' => 'hub',
                'old_status' => $item['statu'], 'new_status' => 'Valide',
            ]);
        $history->execute([$item['stock_id'], $pickup['vendeur_id'], "$quantity unité(s) réceptionnée(s).", $actor, $dateText]);
    }
    $history->execute([$pickup['ramassage_id'], $pickup['vendeur_id'], 'Réception du stock confirmée.', $actor, $dateText]);
    $pdo->commit();
    message('Réception confirmée. Les produits sont disponibles.', $location, 'success');
} catch (PDOException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('VALIMEX stock receipt failed (' . $error->getCode() . ').');
    message('La réception n’a pas pu être confirmée.', $location, 'error');
}

