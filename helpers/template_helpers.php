<?php

declare(strict_types=1);

require_once __DIR__ . '/amazon_helpers.php';

function loadCTATemplate(string $templateName): array
{
    $templates = json_decode((string) file_get_contents(__DIR__ . '/../cta-templates.json'), true);
    if (!$templates) {
        return [];
    }

    return $templates[$templateName] ?? $templates['none'];
}

function renderCTA(array $ctaTemplate, array $product): string
{
    if (empty($ctaTemplate) || empty($ctaTemplate['enabled'])) {
        return '';
    }

    $replacements = [
        '{product_name}' => $product['title'] ?? '',
        '{affiliate_url}' => $product['affiliate_url'] ?? '#',
        '{last_updated}' => date('Y-m-d H:i'),
        '{rating}' => $product['rating'] ?? '4.5',
        '{review_count}' => $product['reviews_count'] ?? '0',
        '{percentage}' => '90',
    ];

    $title = strtr($ctaTemplate['title'] ?? '', $replacements);
    $text = strtr($ctaTemplate['text'] ?? '', $replacements);
    $buttonText = strtr($ctaTemplate['button_text'] ?? '', $replacements);
    $buttonUrl = strtr($ctaTemplate['button_url'] ?? '#', $replacements);

    $priceHtml = '';
    if (!empty($ctaTemplate['show_price'])) {
        $priceHtml = '<p class="cta-price">' . formatPrice($product['price'] ?? null, $product['currency'] ?? 'USD') . '</p>';
    }

    $cardHtml = '';
    if (!empty($ctaTemplate['show_product_card'])) {
        $cardHtml = '<div class="cta-card">' . generateProductCard($product) . '</div>';
    }

    return '<section class="cta cta-' . htmlspecialchars($ctaTemplate['style'] ?? 'primary') . '">'
        . '<h2>' . htmlspecialchars($title) . '</h2>'
        . '<p>' . htmlspecialchars($text) . '</p>'
        . $priceHtml
        . $cardHtml
        . '<a class="cta-button" href="' . htmlspecialchars($buttonUrl) . '" target="_blank" rel="noopener noreferrer nofollow sponsored">'
        . htmlspecialchars($buttonText)
        . '</a>'
        . '</section>';
}
