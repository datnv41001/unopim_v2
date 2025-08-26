<?php

namespace App\Jobs;

use App\Models\Product;
use App\Services\UnoPimToEsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class IndexProductToSearch implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $productId;
    public $tries = 5;                 // retry nếu lỗi mạng
    public $backoff = [2, 10, 30, 60]; // giãn cách retry

    public function __construct(int $productId)
    {
        $this->productId = $productId;
        $this->onQueue('default');
        $this->afterCommit();          // chạy sau khi DB commit -> an toàn
    }

    public function handle(UnoPimToEsService $svc): void
    {
        $product = Product::find($this->productId);
        if (!$product) return;

        // build item + đặt _id theo SKU để upsert
        $item = $svc->buildBulkItem($product);

        // gửi 1 record trong nền
        $svc->sendBulk([$item]);
    }
}
