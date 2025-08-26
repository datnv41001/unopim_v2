<?php

namespace App\Jobs;

use App\Models\Product;
use App\Services\OdooRestService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SyncProductToOdooJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $product;
    protected $odooConfig;
    protected $odooVersion;

    /**
     * Create a new job instance.
     */
    public function __construct(Product $product, array $odooConfig, string $odooVersion)
    {
        $this->product = $product;
        $this->odooConfig = $odooConfig;
        $this->odooVersion = $odooVersion;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $odoo = new OdooRestService($this->odooConfig);
        $result = $odoo->syncProduct($this->product);

        if ($result && isset($result['id'])) {
            \Log::info("Đồng bộ thành công SKU: {$this->product->sku} lên Odoo {$this->odooVersion}, ID Odoo: {$result['id']}");
        } else {
            \Log::error("Đồng bộ thất bại SKU: {$this->product->sku} lên Odoo {$this->odooVersion}");
        }
    }
}
