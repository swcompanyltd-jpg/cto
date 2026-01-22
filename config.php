<?php

declare(strict_types=1);

return [
    'perplexity_api_key' => getenv('PERPLEXITY_API_KEY') ?: '',
    'amazon_access_key' => getenv('AMAZON_ACCESS_KEY') ?: '',
    'amazon_secret_key' => getenv('AMAZON_SECRET_KEY') ?: '',
    'amazon_partner_tag' => getenv('AMAZON_PARTNER_TAG') ?: 'yourtag-20',
    'amazon_marketplace' => getenv('AMAZON_MARKETPLACE') ?: 'www.amazon.com',
    'amazon_region' => getenv('AMAZON_REGION') ?: 'us-east-1',
    'perplexity_model' => 'sonar-pro',
    'perplexity_temperature' => 0.7,
    'max_retries' => 3,
    'cache_duration' => 86400,
    'default_questions_count' => 25,
    'min_questions' => 10,
    'max_questions' => 50,
    'answer_word_count' => [200, 300],
    'meta_description_length' => 155,
    'internal_links_count' => [2, 4],
    'default_cta_template' => 'amazon_primary',
    'show_prices' => true,
    'price_update_frequency' => 3600,
    'default_template' => 'shop',
    'languages' => [
        'en' => ['name' => 'English', 'amazon' => 'com'],
        'es' => ['name' => 'Spanish', 'amazon' => 'es'],
        'de' => ['name' => 'German', 'amazon' => 'de'],
        'fr' => ['name' => 'French', 'amazon' => 'fr'],
        'it' => ['name' => 'Italian', 'amazon' => 'it'],
        'ja' => ['name' => 'Japanese', 'amazon' => 'co.jp'],
    ],
];
