<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class APIShopify extends Controller
{
    private $shop;
    private $token;
    private $apiVersion;

    public function __construct()
    {
        
    }

    // Lấy toàn bộ sản phẩm Shopify bằng since_id
    private function getAllShopifyProducts()
    {
        $allProducts = [];
        $limit = 250;
        $since_id = 0;
        do {
            $query = "limit={$limit}";
            if ($since_id > 0) {
                $query .= "&since_id={$since_id}";
            }
            $resp = Http::withHeaders([
                'X-Shopify-Access-Token' => $this->token
            ])->get("https://{$this->shop}/admin/products.json?{$query}");

            if (!$resp->ok()) {
                // Trả lỗi luôn nếu có
                return ['error' => 'Shopify API error', 'status' => $resp->status(), 'body' => $resp->body()];
            }
            $batch = $resp['products'] ?? [];
            $allProducts = array_merge($allProducts, $batch);

            // since_id cho trang tiếp theo
            $since_id = !empty($batch) ? end($batch)['id'] : 0;
        } while (!empty($batch) && count($batch) == $limit);

        return $allProducts;
    }

    public function getProductWithInventory(Request $request)
    {
        $title = $request->query('title', '');
        $max_result = 10; // Trả tối đa 10 sản phẩm

        // 1. Lấy hết toàn bộ sản phẩm trong shop
        $allProducts = $this->getAllShopifyProducts();
        if (isset($allProducts['error'])) {
            return response()->json($allProducts, $allProducts['status'] ?? 500);
        }

        // 2. Lọc sản phẩm theo từ khóa title, lấy tối đa $max_result sản phẩm
        $filteredProducts = [];
        if ($title !== '') {
            foreach ($allProducts as $p) {
                if (stripos($p['title'], $title) !== false) {
                    $filteredProducts[] = $p;
                    if (count($filteredProducts) >= $max_result) break;
                }
            }
        } else {
            $filteredProducts = array_slice($allProducts, 0, $max_result);
        }

        if (empty($filteredProducts)) {
            return response()->json(['error' => 'No products found'], 404);
        }

        // 3. Lấy inventory_item_id của tất cả variant lọc được
        $allInventoryItemIds = [];
        foreach ($filteredProducts as $product) {
            foreach ($product['variants'] as $variant) {
                $allInventoryItemIds[] = $variant['inventory_item_id'];
            }
        }
        $idsQuery = implode(',', $allInventoryItemIds);

        // 4. Lấy inventory_levels cho các inventory_item_id này
        $inventoryLevels = [];
        if (!empty($allInventoryItemIds)) {
            $inventoryResp = Http::withHeaders([
                'X-Shopify-Access-Token' => $this->token
            ])->get("https://{$this->shop}/admin/api/{$this->apiVersion}/inventory_levels.json?inventory_item_ids={$idsQuery}");
            $inventoryLevels = $inventoryResp->ok() ? $inventoryResp['inventory_levels'] : [];
        }

        // 5. Lấy danh sách kho (locations)
        $locationsResp = Http::withHeaders([
            'X-Shopify-Access-Token' => $this->token
        ])->get("https://{$this->shop}/admin/api/{$this->apiVersion}/locations.json");
        $locations = $locationsResp->ok() ? $locationsResp['locations'] : [];

        // 6. Mapping kết quả từng sản phẩm/variant
        $result = [];
        foreach ($filteredProducts as $product) {
            $main_image = $product['image']['src'] ?? ($product['images'][0]['src'] ?? '');
            $description = $product['body_html'] ?? '';
            $variants = [];
            foreach ($product['variants'] as $variant) {
                $inventory_item_id = $variant['inventory_item_id'];
                $levels = array_filter($inventoryLevels, function($lvl) use ($inventory_item_id) {
                    return $lvl['inventory_item_id'] == $inventory_item_id;
                });
                $inventoryWithLocation = [];
                foreach ($levels as $level) {
                    $loc = collect($locations)->firstWhere('id', $level['location_id']);
                    $inventoryWithLocation[] = [
                        'location_id' => $level['location_id'],
                        'location_name' => $loc ? $loc['name'] : 'Không rõ',
                        'available' => $level['available']
                    ];
                }
                $variants[] = [
                    'id' => $variant['id'],
                    'sku' => $variant['sku'],
                    'inventory_item_id' => $inventory_item_id,
                    'inventory' => $inventoryWithLocation,
                    'price' => $variant['price'],
                    'option1' => $variant['option1'] ?? '',
                    'option2' => $variant['option2'] ?? '',
                    'option3' => $variant['option3'] ?? '',
                ];
            }
            $result[] = [
                'id' => $product['id'],
                'title' => $product['title'],
                'vendor' => $product['vendor'],
                'image' => $main_image,
                'description' => $description,
                'variants' => $variants,
            ];
        }

        return response()->json([
            'count' => count($result),
            'products' => $result
        ]);
    }
}
