<?php

declare(strict_types=1);

function formatPrice(?float $amount, string $currency = 'USD'): string
{
    if ($amount === null) {
        return 'Check price';
    }

    $symbols = [
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'JPY' => '¥',
    ];

    $symbol = $symbols[$currency] ?? $currency . ' ';

    if ($currency === 'JPY') {
        return $symbol . number_format($amount, 0);
    }

    return $symbol . number_format($amount, 2);
}

function generateProductCard(array $product): string
{
    $price = formatPrice($product['price'] ?? null, $product['currency'] ?? 'USD');

    $html = '<div class="product-card">';
    $html .= '<img src="' . htmlspecialchars($product['image_url'] ?? '') . '" alt="' . htmlspecialchars($product['title'] ?? '') . '" loading="lazy">';
    $html .= '<h3>' . htmlspecialchars($product['title'] ?? '') . '</h3>';

    if (!empty($product['brand'])) {
        $html .= '<p class="brand">By ' . htmlspecialchars($product['brand']) . '</p>';
    }

    if (!empty($product['rating'])) {
        $html .= '<div class="rating">' . generateStars((float) $product['rating']) . '</div>';
    }

    $html .= '<div class="price">' . $price . '</div>';
    $html .= '<a href="' . htmlspecialchars($product['affiliate_url'] ?? '#') . '" class="buy-button" target="_blank" rel="noopener noreferrer nofollow sponsored">';
    $html .= 'View on Amazon</a>';
    $html .= '</div>';

    return $html;
}

function generateStars(float $rating): string
{
    $fullStars = (int) floor($rating);
    $halfStar = ($rating - $fullStars) >= 0.5;
    $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);

    $html = '';
    for ($i = 0; $i < $fullStars; $i++) {
        $html .= '⭐';
    }
    if ($halfStar) {
        $html .= '✨';
    }
    for ($i = 0; $i < $emptyStars; $i++) {
        $html .= '☆';
    }

    return $html . ' (' . number_format($rating, 1) . ')';
}

function getAmazonDisclosure(string $language = 'en'): string
{
    $disclosures = [
        'en' => 'As an Amazon Associate, we earn from qualifying purchases. Prices and availability are subject to change.',
        'es' => 'Como Asociado de Amazon, ganamos con las compras elegibles. Los precios y la disponibilidad están sujetos a cambios.',
        'de' => 'Als Amazon-Partner verdienen wir an qualifizierten Verkäufen. Preise und Verfügbarkeit können sich ändern.',
        'fr' => 'En tant que Partenaire Amazon, nous réalisons un bénéfice sur les achats remplissant les conditions requises. Les prix et la disponibilité sont sujets à changement.',
        'it' => 'In qualità di Affiliato Amazon, ricevo un guadagno dagli acquisti idonei. Prezzi e disponibilità sono soggetti a modifiche.',
        'ja' => 'Amazonアソシエイトとして、適格販売により収入を得ています。価格と在庫状況は変更される場合があります。',
    ];

    return $disclosures[$language] ?? $disclosures['en'];
}
