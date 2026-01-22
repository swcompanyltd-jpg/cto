<?php

declare(strict_types=1);

function generateSlug(string $text): string
{
    $slug = strtolower($text);
    $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
    $slug = preg_replace('/\s+/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);

    return trim($slug ?? '', '-');
}

function buildMetaDescription(string $text, int $maxLength = 155): string
{
    $clean = strip_tags($text);
    if (strlen($clean) <= $maxLength) {
        return $clean;
    }

    return substr($clean, 0, $maxLength - 3) . '...';
}
