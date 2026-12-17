<?php
/**
 * The shipment lists use expeditions, while older parcel links still reference colis.
 * Return the field names already expected by the seller detail and edit screens.
 */
function findSellerParcel(PDO $pdo, $sellerId, string $code): ?array
{
    $stmt = $pdo->prepare("SELECT expeditions.*, tracking_code AS colis_id, statut AS statu,
            statut_paiement AS payment, CASE WHEN is_fragile THEN 'oui' ELSE 'no' END AS fragile,
            CASE WHEN is_ouvrable THEN 'oui' ELSE 'no' END AS ouvrir,
            CASE WHEN is_echange THEN 'oui' ELSE 'no' END AS echange,
            CASE WHEN is_essayage THEN 'oui' ELSE 'no' END AS essayage,
            DATE_FORMAT(creation_date, '%d/%m/%Y %H:%i') AS creation_date_text
        FROM active_expeditions expeditions WHERE tracking_code = :code AND vendeur_id = :seller");
    $stmt->execute([':code' => $code, ':seller' => $sellerId]);
    $parcel = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($parcel) {
        $parcel['source'] = 'expeditions';
        return $parcel;
    }

    $stmt = $pdo->prepare('SELECT * FROM active_legacy_parcels WHERE colis_id = :code AND vendeur_id = :seller');
    $stmt->execute([':code' => $code, ':seller' => $sellerId]);
    $parcel = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$parcel) {
        return null;
    }

    $parcel['source'] = 'colis';
    return $parcel;
}

