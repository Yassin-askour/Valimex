<?php

function sellerParcelArchivesAvailable(PDO $pdo): bool
{
    static $available = null;
    if ($available !== null) return $available;

    try {
        $pdo->query('SELECT active_expedition_id FROM seller_parcel_archives LIMIT 0');
        return $available = true;
    } catch (PDOException $error) {
        // Keep the list available when the application deploys before the archive migration.
        if ((int) ($error->errorInfo[1] ?? 0) !== 1146) throw $error;
        return $available = false;
    }
}

function sellerArchiveRequested(): bool
{
    return ($_GET['archived'] ?? '') === '1';
}

function sellerArchiveListCondition(bool $archived): string
{
    return ($archived ? 'EXISTS' : 'NOT EXISTS') . ' (
        SELECT 1 FROM seller_parcel_archives a WHERE a.seller_id = expeditions.vendeur_id AND a.active_expedition_id = expeditions.id
    )';
}

function sellerCanArchiveParcels(): bool
{
    return valimexCanRoute('seller', 'List_Colis') && valimexCanRoute('seller', 'operations/Modifier/Parcel_Archive', 'POST');
}
