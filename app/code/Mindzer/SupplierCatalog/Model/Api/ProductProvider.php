<?php
declare(strict_types=1);

namespace Mindzer\SupplierCatalog\Model\Api;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\Serialize\Serializer\Json;
use Mindzer\SupplierCatalog\Model\Config;

class ProductProvider
{
    private const CACHE_TAG = 'MINDZER_SUPPLIER_PRODUCTS';
    private const CACHE_LIFETIME = 300;

    public function __construct(
        private readonly Config $config,
        private readonly Curl $curl,
        private readonly CacheInterface $cache,
        private readonly Json $json
    ) {
    }

    public function getProducts(): array
    {
        $url = $this->config->getApiUrl();
        $token = $this->config->getToken();
        $privateKey = $this->config->getPrivateKey();

        if ($url === '' || $token === '' || $privateKey === '') {
            throw new LocalizedException(__('Supplier API settings are incomplete.'));
        }

        $parsedUrl = parse_url($url);
        if (!is_array($parsedUrl)
            || strtolower((string) ($parsedUrl['scheme'] ?? '')) !== 'https'
            || empty($parsedUrl['host'])
        ) {
            throw new LocalizedException(__('The supplier products API URL must be a valid HTTPS URL.'));
        }

        $cacheKey = 'mindzer_supplier_products_v2_' . hash('sha256', $url . "\0" . $token . "\0" . $privateKey);
        $cachedProducts = $this->cache->load($cacheKey);
        if ($cachedProducts !== false) {
            $products = $this->json->unserialize($cachedProducts);
            if (is_array($products)) {
                return $products;
            }
        }

        $products = [];
        $firstPage = $this->fetchPage($this->buildPageUrl($url, 1), $token, $privateKey);
        $totalPages = $this->getTotalPages($firstPage);
        $totalProducts = $this->getTotalProducts($firstPage);

        for ($page = 1; $page <= $totalPages; $page++) {
            $payload = $page === 1
                ? $firstPage
                : $this->fetchPage($this->buildPageUrl($url, $page), $token, $privateKey);
            $responsePage = $this->getResponsePage($payload);
            if ($responsePage !== null && $responsePage !== $page) {
                throw new LocalizedException(__('The supplier products API returned an unexpected page.'));
            }

            $products = array_merge($products, $this->normalizeProducts($payload));
        }

        if ($totalProducts !== null && count($products) < $totalProducts) {
            throw new LocalizedException(__('The supplier products API returned an incomplete product list.'));
        }

        $this->cache->save(
            $this->json->serialize($products),
            $cacheKey,
            [self::CACHE_TAG],
            self::CACHE_LIFETIME
        );

        return $products;
    }

    private function fetchPage(string $url, string $token, string $privateKey): array
    {
        $this->curl->setTimeout(8);
        $this->curl->setOption(CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        $this->curl->setHeaders([
            'Accept' => 'application/json',
            'Token' => $token,
            'Private-Key' => $privateKey,
        ]);

        try {
            $this->curl->get($url);
        } catch (\Exception $exception) {
            throw new LocalizedException(__('The supplier products API request failed.'), $exception);
        }

        $status = $this->curl->getStatus();
        if ($status < 200 || $status >= 300) {
            throw new LocalizedException(
                __('The supplier products API returned HTTP status %1.', $status)
            );
        }

        try {
            $payload = $this->json->unserialize($this->curl->getBody());
        } catch (\InvalidArgumentException $exception) {
            throw new LocalizedException(__('The supplier products API returned invalid JSON.'), $exception);
        }

        if (!is_array($payload)) {
            throw new LocalizedException(__('The supplier products API response has an unsupported format.'));
        }

        return $payload;
    }

    private function buildPageUrl(string $url, int $page): string
    {
        $parts = parse_url($url);
        if (!is_array($parts)) {
            throw new LocalizedException(__('The supplier products API URL is invalid.'));
        }

        $query = [];
        parse_str((string) ($parts['query'] ?? ''), $query);
        $query['page'] = $page;

        $baseUrl = $url;
        $fragmentPosition = strpos($baseUrl, '#');
        if ($fragmentPosition !== false) {
            $baseUrl = substr($baseUrl, 0, $fragmentPosition);
        }
        $queryPosition = strpos($baseUrl, '?');
        if ($queryPosition !== false) {
            $baseUrl = substr($baseUrl, 0, $queryPosition);
        }

        return $baseUrl . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    private function getTotalPages(array $payload): int
    {
        $meta = $payload['meta'] ?? null;
        if (!is_array($meta)) {
            return 1;
        }

        if (isset($meta['total_pages']) && is_numeric($meta['total_pages'])) {
            $totalPages = (int) $meta['total_pages'];
            if ($totalPages < 1) {
                throw new LocalizedException(__('The supplier products API returned invalid pagination metadata.'));
            }

            return $totalPages;
        }

        $total = $meta['total'] ?? null;
        $perPage = $meta['per_page'] ?? null;
        if (is_numeric($total) && is_numeric($perPage) && (int) $perPage > 0) {
            return max(1, (int) ceil((int) $total / (int) $perPage));
        }

        return 1;
    }

    private function getResponsePage(array $payload): ?int
    {
        $page = $payload['meta']['page'] ?? null;

        return is_numeric($page) ? (int) $page : null;
    }

    private function getTotalProducts(array $payload): ?int
    {
        $total = $payload['meta']['total'] ?? null;

        return is_numeric($total) ? (int) $total : null;
    }

    private function normalizeProducts(mixed $payload): array
    {
        if (!is_array($payload)) {
            throw new LocalizedException(__('The supplier products API response has an unsupported format.'));
        }

        if (array_is_list($payload)) {
            $items = $payload;
        } elseif (isset($payload['products']) && is_array($payload['products'])) {
            $items = $payload['products'];
        } elseif (isset($payload['data']) && is_array($payload['data'])) {
            $items = isset($payload['data']['products']) && is_array($payload['data']['products'])
                ? $payload['data']['products']
                : $payload['data'];
        } else {
            throw new LocalizedException(__('The supplier products API response does not contain a product list.'));
        }

        if (!array_is_list($items)) {
            throw new LocalizedException(__('The supplier products API response product list is invalid.'));
        }

        $products = [];
        foreach ($items as $item) {
            $name = is_array($item) ? $this->normalizeProductName($item['name'] ?? null) : null;
            if (!is_array($item)
                || $name === null
                || !isset($item['price'])
                || !is_numeric($item['price'])
                || (float) $item['price'] < 0
            ) {
                throw new LocalizedException(__('A supplier product is missing a valid name or price.'));
            }

            $products[] = [
                'id' => $this->normalizeId($item['id'] ?? null),
                'sku' => $this->normalizeOptionalString($item['sku'] ?? null),
                'name' => $name,
                'price' => (float) $item['price'],
                'short_description' => $this->normalizeProductName($item['short_description'] ?? null),
                'category' => $this->normalizeOptionalString($item['category'] ?? null),
                'brand' => $this->normalizeOptionalString($item['brand'] ?? null),
                'image_url' => $this->normalizeImageUrl($item['image_url'] ?? null),
                'rating' => is_numeric($item['rating'] ?? null) ? (float) $item['rating'] : null,
                'review_count' => is_numeric($item['review_count'] ?? null) ? (int) $item['review_count'] : null,
                'is_in_stock' => is_bool($item['is_in_stock'] ?? null) ? $item['is_in_stock'] : null,
                'qty' => is_numeric($item['qty'] ?? null) ? (int) $item['qty'] : null,
                'weight_kg' => is_numeric($item['weight_kg'] ?? null) ? (float) $item['weight_kg'] : null,
            ];
        }

        return $products;
    }

    private function normalizeId(mixed $id): ?string
    {
        if (is_int($id) || (is_string($id) && ctype_digit($id))) {
            return (string) $id;
        }

        return null;
    }

    private function normalizeOptionalString(mixed $value): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }

    private function normalizeImageUrl(mixed $value): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim($value);
        $parts = parse_url($value);
        if (!is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
        ) {
            return null;
        }

        return $value;
    }

    private function normalizeProductName(mixed $name): ?string
    {
        if (is_scalar($name)) {
            $name = trim((string) $name);
            return $name !== '' ? $name : null;
        }

        if (!is_array($name)) {
            return null;
        }

        foreach (['en', 'en_US', 'default'] as $locale) {
            if (isset($name[$locale]) && is_scalar($name[$locale])) {
                $localizedName = trim((string) $name[$locale]);
                if ($localizedName !== '') {
                    return $localizedName;
                }
            }
        }

        foreach ($name as $localizedName) {
            if (is_scalar($localizedName)) {
                $localizedName = trim((string) $localizedName);
                if ($localizedName !== '') {
                    return $localizedName;
                }
            }
        }

        return null;
    }
}
