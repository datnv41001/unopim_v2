<?php

namespace App\Services;

use Webkul\Core\Facades\ElasticSearch;
use Illuminate\Support\Facades\Log;

class ElasticsearchProductSyncService
{
    protected int $bulkSize;

    public function __construct(int $bulkSize = 500)
    {
        $this->bulkSize = $bulkSize;
    }

    /**
     * Bulk index theo lô; log lỗi chi tiết nếu có.
     * @param string $index
     * @param array  $products
     */
    public function bulkIndexProducts(string $index, array $products): void
    {
        foreach (array_chunk($products, $this->bulkSize) as $chunk) {
            $params = ['body' => []];

            foreach ($chunk as $p) {
                $params['body'][] = ['index' => ['_index' => $index, '_id' => $p['id']]];
                $params['body'][] = $p;
            }

            $attempt = 0;
            $max = 3;
            do {
                try {
                    $resp = ElasticSearch::bulk($params);

                    if (!empty($resp['errors'])) {
                        foreach ($resp['items'] as $it) {
                            if (!empty($it['index']['error'])) {
                                Log::error('ES item error: ' . json_encode($it['index']['error']));
                                break;
                            }
                        }
                    }
                    // (tùy chọn) đảm bảo thấy ngay khi đếm: refresh theo lô
                    // ElasticSearch::indices()->refresh(['index' => $index]);

                    break; // ok
                } catch (\Throwable $e) {
                    $attempt++;
                    Log::warning("ES bulk retry {$attempt}/{$max}: " . $e->getMessage());
                    usleep(500000); // 0.5s backoff
                    if ($attempt >= $max) {
                        Log::error('Bulk failed permanently: ' . $e->getMessage());
                    }
                }
            } while ($attempt < $max);
        }
    }
}
