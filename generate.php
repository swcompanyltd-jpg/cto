<?php

declare(strict_types=1);

require_once __DIR__ . '/classes/AmazonAPI.php';
require_once __DIR__ . '/classes/PerplexityAPI.php';
require_once __DIR__ . '/classes/TemplateLoader.php';
require_once __DIR__ . '/helpers/amazon_helpers.php';
require_once __DIR__ . '/helpers/seo_helpers.php';
require_once __DIR__ . '/helpers/template_helpers.php';

$config = require __DIR__ . '/config.php';

$input = [];
if (PHP_SAPI === 'cli') {
    $options = getopt('', [
        'product:',
        'category::',
        'questions::',
        'language::',
        'template::',
        'ctaTemplate::',
        'test',
        'help',
    ]);

    if (isset($options['help'])) {
        echo "Usage: php generate.php --product \"Product Name\" [--category \"Electronics\"] [--questions 10] [--language en] [--template shop] [--ctaTemplate amazon_primary] [--test]\n";
        exit(0);
    }

    $input = $options;
} else {
    $input = $_POST;
}

$productName = $input['product'] ?? $input['productName'] ?? '';
$category = $input['category'] ?? 'All';
$questionsCount = (int) ($input['questions'] ?? $input['questionsCount'] ?? $config['default_questions_count']);
$language = $input['language'] ?? 'en';
$template = $input['template'] ?? $config['default_template'];
$ctaTemplateName = $input['ctaTemplate'] ?? $config['default_cta_template'];
$testMode = isset($input['test']);

if ($productName === '') {
    echo "Error: product name is required.\n";
    exit(1);
}

$questionsCount = max($config['min_questions'], min($questionsCount, $config['max_questions']));

$languageConfig = $config['languages'][$language] ?? $config['languages']['en'];

$amazonAPI = new AmazonAPI($config);
$perplexityAPI = new PerplexityAPI(
    $config['perplexity_api_key'],
    $config['perplexity_model'],
    (float) $config['perplexity_temperature']
);

if ($testMode) {
    $productDetails = buildSampleProduct($productName);
    $questions = buildSampleQuestions($productName, $questionsCount);
} else {
    $products = $amazonAPI->searchProducts($productName, [
        'category' => $category,
        'count' => 1,
    ]);

    if (empty($products)) {
        echo "Error: product not found or Amazon API unavailable.\n";
        exit(1);
    }

    $productDetails = $amazonAPI->getProduct($products[0]['asin']);
    if (!$productDetails) {
        $productDetails = $products[0];
    }

    $questions = fetchQuestions($perplexityAPI, $productDetails, $category, $questionsCount, $languageConfig['name']);
    if (empty($questions)) {
        $questions = buildSampleQuestions($productName, $questionsCount);
    }
}

$pages = [];
foreach ($questions as $question) {
    $answer = $testMode
        ? buildSampleAnswer($productDetails, $question, $languageConfig['name'])
        : fetchAnswer($perplexityAPI, $productDetails, $question, $languageConfig['name']);

    $pages[] = [
        'question' => $question,
        'answer' => $answer,
        'product' => $productDetails,
        'slug' => generateSlug($question),
    ];
}

$outputDir = __DIR__ . '/output/' . generateSlug($productName);
if (!is_dir($outputDir)) {
    mkdir($outputDir, 0777, true);
}

$templateLoader = new TemplateLoader($template);
$templateLoader->copyAssets($outputDir);

$ctaTemplate = loadCTATemplate($ctaTemplateName);
$ctaHtml = renderCTA($ctaTemplate, $productDetails);
$disclosure = getAmazonDisclosure($language);
$productCard = generateProductCard($productDetails);

foreach ($pages as $page) {
    $metaDescription = buildMetaDescription(strip_tags($page['answer']), $config['meta_description_length']);
    $html = $templateLoader->renderPage([
        'page' => $page,
        'product' => $productDetails,
        'ctaHtml' => $ctaHtml,
        'disclosure' => $disclosure,
        'metaDescription' => $metaDescription,
        'productCard' => $productCard,
        'language' => $language,
    ]);

    file_put_contents($outputDir . '/' . $page['slug'] . '.html', $html);
}

$indexHtml = $templateLoader->renderIndex([
    'title' => $productDetails['title'] ?? $productName,
    'subtitle' => 'Buyer-focused answers and product insights.',
    'pages' => $pages,
    'ctaHtml' => $ctaHtml,
    'disclosure' => $disclosure,
    'metaDescription' => buildMetaDescription('FAQ hub for ' . $productName, $config['meta_description_length']),
    'productCard' => $productCard,
    'language' => $language,
]);
file_put_contents($outputDir . '/index.html', $indexHtml);

generateSitemap($pages, $outputDir, 'https://example.com/' . generateSlug($productName));
file_put_contents($outputDir . '/robots.txt', "User-agent: *\nAllow: /\nSitemap: https://example.com/" . generateSlug($productName) . "/sitemap.xml\n");

echo "Generated FAQ site in {$outputDir}\n";

function buildQuestionsPrompt(array $product, string $category, int $count, string $languageName): array
{
    $productName = $product['title'] ?? 'Product';

    $userPrompt = "You are analyzing the product: '{$productName}' in category: {$category}\n\n"
        . "YOUR MISSION: Find {$count} UNIQUE questions that potential buyers ask but competitors don't answer well.\n\n"
        . 'LANGUAGE: ' . $languageName . "\n\nOUTPUT: Return ONLY valid JSON array.";

    return [
        ['role' => 'system', 'content' => 'You are an expert SEO researcher specializing in e-commerce and product discovery. Return only valid JSON arrays.'],
        ['role' => 'user', 'content' => $userPrompt],
    ];
}

function fetchQuestions(PerplexityAPI $api, array $product, string $category, int $count, string $languageName): array
{
    $messages = buildQuestionsPrompt($product, $category, $count, $languageName);
    $response = $api->chat($messages);
    if (!$response || empty($response['choices'][0]['message']['content'])) {
        return [];
    }

    $content = $response['choices'][0]['message']['content'];
    $decoded = json_decode($content, true);

    return is_array($decoded) ? $decoded : [];
}

function buildAnswerPrompt(array $product, string $question, string $languageName): array
{
    $productName = $product['title'] ?? 'Product';

    $userPrompt = "Product: {$productName}\nQuestion: {$question}\n\nWrite a detailed, honest answer (200-300 words) in {$languageName}.";

    return [
        ['role' => 'system', 'content' => 'You are a professional product reviewer writing honest, helpful content for buyers. Write comprehensive, unbiased reviews without citations.'],
        ['role' => 'user', 'content' => $userPrompt],
    ];
}

function fetchAnswer(PerplexityAPI $api, array $product, string $question, string $languageName): string
{
    $messages = buildAnswerPrompt($product, $question, $languageName);
    $response = $api->chat($messages, 0.3);
    if (!$response || empty($response['choices'][0]['message']['content'])) {
        return buildSampleAnswer($product, $question, $languageName);
    }

    return $response['choices'][0]['message']['content'];
}

function buildSampleProduct(string $productName): array
{
    return [
        'asin' => 'TESTASIN123',
        'title' => $productName,
        'brand' => 'Sample Brand',
        'price' => 129.99,
        'currency' => 'USD',
        'image_url' => 'https://via.placeholder.com/500x500?text=Product',
        'features' => ['Feature A', 'Feature B', 'Feature C'],
        'rating' => 4.6,
        'reviews_count' => 1120,
        'affiliate_url' => 'https://www.amazon.com/dp/TESTASIN123?tag=yourtag-20',
        'availability' => 'In stock',
    ];
}

function buildSampleQuestions(string $productName, int $count): array
{
    $baseQuestions = [
        "Is {$productName} worth it for daily use?",
        "How does {$productName} compare to similar alternatives?",
        "What are the key features of {$productName}?",
        "Does {$productName} work well for beginners?",
        "What should buyers know before purchasing {$productName}?",
    ];

    $questions = [];
    for ($i = 0; $i < $count; $i++) {
        $questions[] = $baseQuestions[$i % count($baseQuestions)] . ' (FAQ ' . ($i + 1) . ')';
    }

    return $questions;
}

function buildSampleAnswer(array $product, string $question, string $languageName): string
{
    $title = htmlspecialchars($product['title'] ?? 'Product');
    $brand = htmlspecialchars($product['brand'] ?? '');

    return "<p>The <strong>{$title}</strong> is a solid choice if you're looking for reliable performance in its category. It delivers a balanced mix of usability and value, especially for shoppers who want straightforward setup and everyday convenience.</p>"
        . "<p>Key advantages include its <strong>durable build</strong>, consistent output, and a feature set designed to simplify common tasks. {$brand} focuses on user comfort, so the product feels approachable even for first-time buyers.</p>"
        . "<p>Potential drawbacks include higher pricing than entry-level options and limited customization compared to premium competitors. If you need specialized capabilities, you may want to compare specs before deciding.</p>"
        . "<p>Best suited for buyers who value reliability and a clean user experience. Overall, it's a confident recommendation for most shoppers, particularly those who want dependable results without extra complexity.</p>";
}

function generateSitemap(array $pages, string $outputDir, string $baseUrl): void
{
    $entries = ["<?xml version=\"1.0\" encoding=\"UTF-8\"?>", '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];
    $entries[] = "  <url><loc>{$baseUrl}/index.html</loc></url>";

    foreach ($pages as $page) {
        $entries[] = "  <url><loc>{$baseUrl}/{$page['slug']}.html</loc></url>";
    }

    $entries[] = '</urlset>';
    file_put_contents($outputDir . '/sitemap.xml', implode("\n", $entries));
}
