<?php

const SELLER_TERMS_VERSION = '2026-12-21-projet.1';
const SELLER_PRIVACY_VERSION = '2026-12-21-projet.1';
const SELLER_LEGAL_UPDATED = '2026-12-21';

function sellerLegalLanguage(): string
{
    return ($_GET['lang'] ?? '') === 'ar' ? 'ar' : 'fr';
}

function sellerLegalLinks(string $base, string $language): array
{
    $arabic = $language === 'ar';
    $query = $arabic ? '?lang=ar' : '';
    return [
        'terms' => [$base . 'Conditions_Utilisation' . $query, $arabic ? 'شروط الاستخدام' : 'Conditions d’utilisation'],
        'privacy' => [$base . 'Confidentialite' . $query, $arabic ? 'سياسة الخصوصية' : 'Politique de confidentialité'],
    ];
}
