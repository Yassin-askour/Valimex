<?php

function sellerPaymentBadge(string $status): string
{
    $tone = match ($status) {
        'Payé' => 'settled',
        'Facturé', 'En Cours de Facturation' => 'processing',
        default => 'pending',
    };
    return '<span class="badge seller-payment-status" data-payment="' . $tone . '">' . parcelText($status) . '</span>';
}
