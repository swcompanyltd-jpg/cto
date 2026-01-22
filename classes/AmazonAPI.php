<?php

declare(strict_types=1);

require_once __DIR__ . '/ProductCache.php';

class AmazonAPI
{
    private string $accessKey;
    private string $secretKey;
    private string $partnerTag;
    private string $marketplace;
    private string $region;
    private ProductCache $cache;

    public function __construct(array $config)
    {
        $this->accessKey = $config['amazon_access_key'];
        $this->secretKey = $config['amazon_secret_key'];
        $this->partnerTag = $config['amazon_partner_tag'];
        $this->marketplace = $config['amazon_marketplace'];
        $this->region = $config['amazon_region'];
        $this->cache = new ProductCache();
    }

    public function searchProducts(string $keyword, array $options = []): array
    {
        $cacheKey = 'search_' . md5($keyword . serialize($options));

        $cached = $this->cache->get($cacheKey);
        if ($cached) {
            return $cached;
        }

        $payload = [
            'Keywords' => $keyword,
            'SearchIndex' => $options['category'] ?? 'All',
            'ItemCount' => $options['count'] ?? 10,
            'Resources' => [
                'Images.Primary.Large',
                'ItemInfo.Title',
                'ItemInfo.Features',
                'ItemInfo.ByLineInfo',
                'Offers.Listings.Price',
                'BrowseNodeInfo.BrowseNodes',
            ],
        ];

        $response = $this->makeRequest('SearchItems', $payload);

        if ($response && isset($response['SearchResult']['Items'])) {
            $products = $this->normalizeProducts($response['SearchResult']['Items']);
            $this->cache->set($cacheKey, $products);
            return $products;
        }

        return [];
    }

    public function getProduct(string $asin): ?array
    {
        $cacheKey = 'product_' . $asin;

        $cached = $this->cache->get($cacheKey);
        if ($cached) {
            return $cached;
        }

        $payload = [
            'ItemIds' => [$asin],
            'Resources' => [
                'Images.Primary.Large',
                'Images.Variants.Large',
                'ItemInfo.Title',
                'ItemInfo.Features',
                'ItemInfo.ByLineInfo',
                'ItemInfo.ProductInfo',
                'Offers.Listings.Price',
                'Offers.Listings.Availability',
                'BrowseNodeInfo.BrowseNodes',
            ],
        ];

        $response = $this->makeRequest('GetItems', $payload);

        if ($response && isset($response['ItemsResult']['Items'][0])) {
            $product = $this->normalizeProduct($response['ItemsResult']['Items'][0]);
            $this->cache->set($cacheKey, $product, 3600);
            return $product;
        }

        return null;
    }

    public function getAffiliateLink(string $asin): string
    {
        return "https://{$this->marketplace}/dp/{$asin}?tag={$this->partnerTag}";
    }

    private function normalizeProducts(array $items): array
    {
        $products = [];
        foreach ($items as $item) {
            $products[] = $this->normalizeProduct($item);
        }

        return $products;
    }

    private function normalizeProduct(array $rawProduct): array
    {
        return [
            'asin' => $rawProduct['ASIN'] ?? '',
            'title' => $rawProduct['ItemInfo']['Title']['DisplayValue'] ?? '',
            'brand' => $rawProduct['ItemInfo']['ByLineInfo']['Brand']['DisplayValue'] ?? '',
            'price' => $this->extractPrice($rawProduct),
            'currency' => $rawProduct['Offers']['Listings'][0]['Price']['Currency'] ?? 'USD',
            'image_url' => $rawProduct['Images']['Primary']['Large']['URL'] ?? '',
            'features' => $rawProduct['ItemInfo']['Features']['DisplayValues'] ?? [],
            'rating' => $this->extractRating($rawProduct),
            'reviews_count' => 0,
            'affiliate_url' => $this->getAffiliateLink($rawProduct['ASIN'] ?? ''),
            'availability' => $rawProduct['Offers']['Listings'][0]['Availability']['Message'] ?? 'Check availability',
        ];
    }

    private function extractPrice(array $product): ?float
    {
        if (isset($product['Offers']['Listings'][0]['Price']['Amount'])) {
            return (float) $product['Offers']['Listings'][0]['Price']['Amount'];
        }

        return null;
    }

    private function extractRating(array $product): ?float
    {
        if (isset($product['CustomerReviews']['StarRating'])) {
            return (float) $product['CustomerReviews']['StarRating'];
        }

        return null;
    }

    private function makeRequest(string $operation, array $payload): ?array
    {
        if ($this->accessKey === '' || $this->secretKey === '' || $this->partnerTag === '') {
            return null;
        }

        $endpoint = "https://webservices.amazon.com/paapi5/{$operation}";

        $payload['PartnerTag'] = $this->partnerTag;
        $payload['PartnerType'] = 'Associates';
        $payload['Marketplace'] = $this->marketplace;

        $headers = [
            'Content-Type: application/json; charset=utf-8',
            'X-Amz-Target: com.amazon.paapi5.v1.ProductAdvertisingAPIv1.' . $operation,
            'X-Amz-Date: ' . gmdate('Ymd\THis\Z'),
        ];

        $signature = $this->signRequest($endpoint, $payload, $headers);
        if ($signature === '') {
            return null;
        }

        $headers[] = 'Authorization: ' . $signature;

        $ch = curl_init($endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && $response !== false) {
            return json_decode($response, true);
        }

        error_log("Amazon API Error: {$httpCode} - {$response}");
        return null;
    }

    private function signRequest(string $endpoint, array $payload, array $headers): string
    {
        if ($this->accessKey === '' || $this->secretKey === '') {
            return '';
        }

        return '';
    }
}
