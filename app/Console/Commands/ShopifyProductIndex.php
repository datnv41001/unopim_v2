<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ShopifyProductService;
use App\Services\ElasticsearchProductSyncService;
use Illuminate\Support\Facades\Log;

class ShopifyProductIndex extends Command
{
    protected $signature = 'shopify:product:index {--limit=250 : Shopify page size (<=250)} {--bulk=500 : ES bulk size}';
    protected $description = 'Fetch all products from Shopify (with inventory) and index to Elasticsearch';

    public function handle()
    {
        $this->info('Bắt đầu lấy sản phẩm từ Shopify...');

        $shop    = env('SHOPIFY_SHOP');
        $token   = env('SHOPIFY_TOKEN');
        $version = env('SHOPIFY_API_VERSION', '2025-07');

        $pageLimit = min((int)$this->option('limit'), 250);
        $bulkSize  = max((int)$this->option('bulk'), 100);

        $shopify = new ShopifyProductService($shop, $token, $version, $pageLimit);
        $es      = new ElasticsearchProductSyncService($bulkSize);

        $totalFetched = 0;
        $page = 0;

        try {
            // Lặp từng trang -> fetch product IDs & variants -> fetch inventory batch -> merge -> ES bulk
            foreach ($shopify->iterateProducts() as $pageBundle) {
                $page++;
                [$products, $inventoryItemIds] = $pageBundle;

                // tồn kho cho trang này (batch 50)
                $inventoryMap = $shopify->getInventoryLevels($inventoryItemIds);

                // merge tồn kho vào variant
                foreach ($products as &$p) {
                    foreach ($p['variants'] as &$v) {
                        $v['inventory'] = $inventoryMap[$v['inventory_item_id']] ?? [];
                    }
                }
                unset($p, $v);

                // bulk vào ES theo lô
                $es->bulkIndexProducts('shopify_products', $products);

                $totalFetched += count($products);
                $this->info("• Trang {$page}: indexed " . count($products) . " (tổng: {$totalFetched})");
            }

            $this->info('✅ Đã index vào Elasticsearch thành công! Tổng sản phẩm: ' . $totalFetched);
        } catch (\Throwable $e) {
            $this->error('❌ Lỗi: ' . $e->getMessage());
            Log::error('[shopify:product:index] ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
        }
    }
}
