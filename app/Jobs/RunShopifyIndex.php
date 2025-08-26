<?php

namespace App\Jobs;

use App\Services\ShopifyProductService;
use App\Services\ElasticsearchProductSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RunShopifyIndex implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $limit;
    public int $bulk;

    public $tries = 3;
    public $backoff = [10, 60, 120];

    public function __construct(int $limit = 250, int $bulk = 500)
    {
        $this->limit = min($limit, 250);
        $this->bulk  = max($bulk, 100);
        $this->onQueue('default');
        $this->afterCommit();
    }

    public function handle(): void
    {
        Log::info("[RunShopifyIndex] start (limit={$this->limit}, bulk={$this->bulk})");

        $shop    = env('SHOPIFY_SHOP');
        $token   = env('SHOPIFY_TOKEN');
        $version = env('SHOPIFY_API_VERSION', '2025-07');

        $shopify = new ShopifyProductService($shop, $token, $version, $this->limit);
        $es      = new ElasticsearchProductSyncService($this->bulk);

        $totalFetched = 0;
        $page = 0;

        foreach ($shopify->iterateProducts() as $pageBundle) {
            $page++;
            [$products, $inventoryItemIds] = $pageBundle;

            // merge tồn kho theo inventory_item_id
            $inventoryMap = $shopify->getInventoryLevels($inventoryItemIds);
            foreach ($products as &$p) {
                foreach ($p['variants'] as &$v) {
                    $v['inventory'] = $inventoryMap[$v['inventory_item_id']] ?? [];
                }
            }
            unset($p, $v);

            // index vào ES (Webkul)
            $es->bulkIndexProducts('shopify_products', $products);

            $totalFetched += count($products);
            Log::info("RunShopifyIndex • page {$page}: indexed " . count($products) . " (total: {$totalFetched})");
        }

        Log::info("[RunShopifyIndex] done, total={$totalFetched}");
    }
}
