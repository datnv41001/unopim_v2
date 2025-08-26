<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ShopifyProductService
{
    protected string $shop;
    protected string $token;
    protected string $apiVersion;
    protected int $limit;
    protected ?array $locationMap = null;

    public function __construct(string $shop, string $token, string $apiVersion = '2025-07', int $limit = 250)
    {
        $this->shop       = $shop;
        $this->token      = $token;
        $this->apiVersion = $apiVersion;
        $this->limit      = min($limit, 250);
    }

    # region – HTTP helper (timeout + retry + backoff)
    protected function httpGet(string $url)
    {
        return Http::withHeaders(['X-Shopify-Access-Token' => $this->token])
            ->timeout(30)
            ->retry(3, 2000, function ($exception, $request) {
                // backoff thêm khi 429
                if (method_exists($exception, 'getCode') && (int)$exception->getCode() === 429) {
                    usleep(800000); // 0.8s
                }
                return true;
            })
            ->get($url);
    }
    # endregion

    # region – iterateProducts: generator từng trang
    /**
     * @return \Generator yields [array $products, array $inventoryItemIds]
     */
    public function iterateProducts(): \Generator
    {
        $pageInfo = null;
        $baseUrl = "https://{$this->shop}/admin/api/{$this->apiVersion}/products.json?limit={$this->limit}";

        do {
            $url = $baseUrl . ($pageInfo ? "&page_info={$pageInfo}" : "");
            $res = $this->httpGet($url);

            if ($res->failed()) {
                Log::error('Shopify products failed: ' . $res->body());
                break;
            }

            $productsRaw = $res->json('products') ?? [];
            $products = [];
            $inventoryItemIds = [];

            foreach ($productsRaw as $product) {
                $slug = Str::slug($product['title']);
                $publicUrl = "https://daisanstore.com/products/{$slug}";
                $variants = [];
                foreach ($product['variants'] ?? [] as $variant) {
                    $iid = $variant['inventory_item_id'] ?? null;
                    if ($iid) {
                        $inventoryItemIds[] = $iid;
                    }

                    $variants[] = [
                        'id'                => $variant['id'] ?? null,
                        'sku'               => $variant['sku'] ?? null,
                        'inventory_item_id' => $iid,
                        'price'             => $variant['price'] ?? null,
                        'option1'           => $variant['option1'] ?? '',
                        'option2'           => $variant['option2'] ?? '',
                        'option3'           => $variant['option3'] ?? '',
                        // inventory sẽ merge sau
                    ];
                }

                $products[] = [
                    'id'          => $product['id'],
                    'title'       => $product['title'] ?? '',
                    'vendor'      => $product['vendor'] ?? '',
                    'image'       => $product['image']['src'] ?? null,
                    'description' => $product['body_html'] ?? '',
                    'sku'         => $product['variants'][0]['sku'] ?? null,
                    'url'         => $publicUrl,
                    'variants'    => $variants,
                ];
            }

            yield [$products, $inventoryItemIds];

            // phân trang page_info
            $linkHeader = $res->header('Link');
            $pageInfo = null;
            if ($linkHeader && preg_match('/<[^>]+page_info=([^&>]+)[^>]*>; rel="next"/', $linkHeader, $m)) {
                $pageInfo = $m[1];
            }
        } while ($pageInfo);
    }
    # endregion

    # region – Locations (cache 1 lần)
    public function getAllLocations(): array
    {
        if ($this->locationMap !== null) return $this->locationMap;

        $res = $this->httpGet("https://{$this->shop}/admin/api/{$this->apiVersion}/locations.json");
        $locations = $res->json('locations') ?? [];
        $this->locationMap = collect($locations)->keyBy('id')->map(fn($loc) => $loc['name'] ?? 'Unknown')->toArray();

        return $this->locationMap;
    }
    # endregion

    # region – Inventory batch (50 IDs/lần)
    /**
     * @param array<int|string> $inventoryItemIds
     * @return array inventoryMap [inventory_item_id => [ ['location_id'=>..,'location_name'=>..,'available'=>..], ... ]]
     */
    public function getInventoryLevels(array $inventoryItemIds): array
    {
        $inventoryItemIds = array_values(array_unique(array_filter($inventoryItemIds)));
        if (empty($inventoryItemIds)) return [];

        $locationMap = $this->getAllLocations();
        $chunks = array_chunk($inventoryItemIds, 50);
        $result = [];

        foreach ($chunks as $chunk) {
            $ids = implode(',', $chunk);
            $url = "https://{$this->shop}/admin/api/{$this->apiVersion}/inventory_levels.json?inventory_item_ids={$ids}";
            $res = $this->httpGet($url);

            if ($res->failed()) {
                Log::warning('Inventory levels failed: ' . $res->body());
                continue;
            }

            $levels = $res->json('inventory_levels') ?? [];
            foreach ($levels as $lv) {
                $iid = $lv['inventory_item_id'];
                $result[$iid][] = [
                    'location_id'   => $lv['location_id'],
                    'location_name' => $locationMap[$lv['location_id']] ?? 'Unknown',
                    'available'     => $lv['available'],
                ];
            }
        }

        return $result;
    }
    # endregion
}
