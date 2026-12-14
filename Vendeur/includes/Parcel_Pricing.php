<?php

function sellerStockPhoto(string $photo): ?string
{
    return $photo === '' || strcasecmp($photo, 'Stock.png') === 0
        ? null : Cdn_URL_ . 'doc/Stock/' . rawurlencode(basename($photo));
}

