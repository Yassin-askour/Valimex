<?php

function valimexPrivatePdf(PDO $pdo, string $document, mixed $id): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Cache-Control: private, no-store');
    $admin = valimexHasRole('admin');
    $role = $document === 'seller-payment' ? 'seller' : 'courier';
    if (!$admin && !valimexHasRole($role)) {
        http_response_code(403);
        exit;
    }
    if (!is_string($id) && !is_int($id) || !ctype_digit((string) $id) || (int) $id < 1) {
        return null;
    }

    [$table, $ownership] = match ($document) {
        'seller-payment' => ['payment', 'vendeur_id'],
        'courier-payment' => ['bons_paiement_livreur', 'livreur_id'],
        'courier-return' => ['bons_retour_livreur', 'livreur_id'],
        'courier-check' => ['bons_verification', 'livreur_id'],
    };
    $stmt = $pdo->prepare("SELECT * FROM $table WHERE id = ?" . ($admin ? '' : " AND $ownership = ?"));
    $stmt->execute($admin ? [(int) $id] : [(int) $id, (int) $_SESSION['user_id']]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

