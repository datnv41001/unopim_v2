<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;
use App\Services\OdooRestService;
use App\Jobs\SyncProductToOdooJob;

class SyncProductsToOdoo extends Command
{
    protected $signature = 'sync:products-odoo';
    protected $description = 'Đồng bộ sản phẩm sang tất cả Odoo';

    public function handle()
    {
        $this->info('Bắt đầu đồng bộ sản phẩm sang Odoo: ' . now());

        // Đếm tổng số sản phẩm
        $totalProducts = Product::count();
        $this->info("Tổng số sản phẩm cần đồng bộ: {$totalProducts}");

        // Đồng bộ từng sản phẩm một
        // $processed = 0;
        // foreach (Product::query()->orderBy('id')->cursor() as $product) {
        //     $processed++;
        //     $this->info("Đang xử lý sản phẩm {$processed}/{$totalProducts}: {$product->sku}");
            
        //     // Dispatch job cho Odoo 15 (nhiều server)
        //     $servers = config('odoo.odoo15_servers') ?? [];
        //     foreach ($servers as $serverName => $config) {
        //         dispatch(new SyncProductToOdooJob($product, $config, 'odoo15'));
        //     }
            
        //     // Dispatch job cho Odoo 17
        //     dispatch(new SyncProductToOdooJob($product, config('odoo.v17'), 'odoo17'));
            
        //     // Dispatch job cho Odoo 18
        //     dispatch(new SyncProductToOdooJob($product, config('odoo.v18'), 'odoo18'));
        // }

    }
}
