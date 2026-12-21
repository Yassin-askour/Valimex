<?php

function sellerStockPhoto(string $photo): ?string
{
    if (preg_match('/^catalog-[0-9a-f]{32}\.(?:jpe?g|png|webp|gif)$/D', $photo)) {
        return Vendeur_URL_ . 'operations/Get/Stock_Photo?name=' . rawurlencode($photo);
    }
    return $photo === '' || strcasecmp($photo, 'Stock.png') === 0
        ? null : Cdn_URL_ . 'doc/Stock/' . rawurlencode(basename($photo));
}
