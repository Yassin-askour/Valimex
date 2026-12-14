<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../Config/config.php';

try {
    $pdo->beginTransaction();
    $current = $pdo->exec("UPDATE expeditions SET statut_paiement = 'Facturé'
        WHERE statut = 'Livré' AND statut_paiement = 'En Cours de Facturation'
          AND date_livraison <= NOW() - INTERVAL 24 HOUR");
    $legacy = $pdo->exec("UPDATE colis SET payment = 'Facturé'
        WHERE statu = 'livré' AND payment = 'En Cours de Facturation'
          AND TIMESTAMPDIFF(HOUR, date_livraison, NOW()) >= 24");
    $pdo->commit();

    $total = $current + $legacy;
    echo $total > 0 ? "$total colis mis à jour avec succès.\n" : "Aucun colis à mettre à jour.\n";
} catch (PDOException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "La mise à jour des factures a échoué.\n");
    exit(1);
}
