<?php
namespace App\Http\Controllers;

use App\Services\OdooRestService;
use App\Models\Product;

class ProductSyncOdooController extends Controller
{
    public function sync()
    {
        // Đếm tổng số sản phẩm
        $totalProducts = Product::count();
        
        // Đồng bộ từng sản phẩm một
        $processed = 0;
        $successCount = 0;
        $errorCount = 0;
        
        foreach (Product::query()->orderBy('id')->cursor() as $product) {
            $processed++;
            
            // Đồng bộ sang Odoo 15 (nhiều server)
            $odoo15Servers = config('odoo.odoo15_servers') ?? [];
            foreach ($odoo15Servers as $serverName => $config) {
                try {
                    $odoo = new OdooRestService($config);
                    $result = $odoo->syncProduct($product);
                    
                    if (isset($result['action']) && in_array($result['action'], ['created', 'updated'])) {
                        $successCount++;
                    } else {
                        $errorCount++;
                    }
                } catch (\Exception $e) {
                    $errorCount++;
                    \Log::error("Lỗi đồng bộ sản phẩm {$product->sku} lên Odoo 15 ({$serverName}): " . $e->getMessage());
                }
            }
            
            // Đồng bộ sang Odoo 17
            try {
                $odoo = new OdooRestService(config('odoo.v17'));
                $result = $odoo->syncProduct($product);
                
                if (isset($result['action']) && in_array($result['action'], ['created', 'updated'])) {
                    $successCount++;
                } else {
                    $errorCount++;
                }
            } catch (\Exception $e) {
                $errorCount++;
                \Log::error("Lỗi đồng bộ sản phẩm {$product->sku} lên Odoo 17: " . $e->getMessage());
            }
            
            // Đồng bộ sang Odoo 18
            try {
                $odoo = new OdooRestService(config('odoo.v18'));
                $result = $odoo->syncProduct($product);
                
                if (isset($result['action']) && in_array($result['action'], ['created', 'updated'])) {
                    $successCount++;
                } else {
                    $errorCount++;
                }
            } catch (\Exception $e) {
                $errorCount++;
                \Log::error("Lỗi đồng bộ sản phẩm {$product->sku} lên Odoo 18: " . $e->getMessage());
            }
        }

        return response()->json([
            'message' => 'Đã đồng bộ sản phẩm sang tất cả Odoo (15, 17, 18)',
            'total_products' => $totalProducts,
            'total_sync_attempts' => $processed * (count($odoo15Servers) + 2), // +2 for Odoo 17 and 18
            'success' => $successCount,
            'errors' => $errorCount
        ]);
    }
}