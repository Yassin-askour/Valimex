<?php

function valimexLabelParcels(PDO $pdo, array $query): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $scope = null;
    if (!empty($GLOBALS['valimex_vendor_view']) || valimexHasRole('seller')) {
        $scope = 'vendeur_id';
    } elseif (valimexHasRole('courier')) {
        $scope = 'livreur_id';
    } elseif (!valimexHasRole('admin')) {
        http_response_code(403);
        exit('Connexion requise.');
    }

    if (is_string($query['id'] ?? null) && trim($query['id']) !== '') {
        $values = explode(',', preg_replace('/\s+/', '', $query['id']));
        $codes = array_values(array_unique(array_filter($values, static fn ($value) => $value !== '')));
        if (!$codes) {
            http_response_code(404);
            exit('Colis introuvable.');
        }
        $condition = 'tracking_code IN (' . implode(',', array_fill(0, count($codes), '?')) . ')';
        $params = $codes;
    } elseif (is_string($query['ramassage_id'] ?? null) && trim($query['ramassage_id']) !== '') {
        $condition = 'bon_ramassage_ref = ?';
        $params = [trim($query['ramassage_id'])];
    } else {
        http_response_code(404);
        exit('Colis introuvable.');
    }

    if ($scope !== null) {
        $condition .= ' AND ' . $scope . ' = ?';
        $params[] = $_SESSION['user_id'];
    }
    $stmt = $pdo->prepare('SELECT * FROM expeditions WHERE ' . $condition);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        http_response_code(404);
        exit('Colis introuvable.');
    }
    return $rows;
}

