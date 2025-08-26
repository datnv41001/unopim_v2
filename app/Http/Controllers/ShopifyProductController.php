<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Webkul\Core\Facades\ElasticSearch;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Jobs\RunShopifyIndex;

class ShopifyProductController extends Controller
{
    protected $shop;
    protected $token;
    protected $apiVersion;

    public function __construct()
    {
        $this->shop = env('SHOPIFY_SHOP');
        $this->token = env('SHOPIFY_TOKEN');
        $this->apiVersion = env('SHOPIFY_API_VERSION', '2023-10');
    }

    public function inventorySynced(Request $req)
    {
        // Debounce 5 phút để tránh spam
        if (! Cache::add('shopify_index_lock', 1, now()->addMinutes(5))) {
            Log::info('[OdooHook] Skip: locked/debounced');
            return response()->json(['ok' => 1, 'skipped' => 'debounced']);
        }

        // Chạy ngầm
        RunShopifyIndex::dispatch(250, 500)->onQueue('default');
        Log::info('[OdooHook] queued RunShopifyIndex');

        return response()->json(['ok' => 1]);
    }

    /**
     * API: Tìm kiếm sản phẩm trong Elasticsearch theo tên hoặc mã SKU
     */
    public function search(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        if ($q === '') {
            return response()->json(['error' => 'Thiếu tham số q'], 422);
        }

        // --- 1) Exact 100%: chỉ kiểm tra SKU.keyword và title.keyword (nếu có) ---
        // LƯU Ý: KHÔNG dùng match_phrase ở bước exact để tránh bắt nhầm từ chung như "gạch"
        $exactParams = [
            'index' => 'shopify_products',
            'body'  => [
                'size'  => 1,
                'query' => [
                    'bool' => [
                        'should' => [
                            ['term' => ['sku.keyword'   => $q]],   // exact SKU
                            ['term' => ['title.keyword' => $q]],   // exact Title (cần field keyword)
                        ],
                        'minimum_should_match' => 1
                    ]
                ]
            ]
        ];

        try {
            $exactRes  = \Webkul\Core\Facades\ElasticSearch::search($exactParams);
            $exactHits = $exactRes['hits']['hits'] ?? [];

            if (count($exactHits) > 0) {
                // Trả đúng 1 bản ghi khi đã exact
                return response()->json([
                    'q'          => $q,
                    'match_type' => 'exact',
                    'products'   => [$exactHits[0]['_source']],
                ]);
            }

            // --- 2) Gợi ý: lấy đúng 3 bản ghi ---
            // Mix: phrase (ưu tiên cao), match AND, fuzzy fallback
            $suggestParams = [
                'index' => 'shopify_products',
                'body'  => [
                    'size'  => 3,
                    'query' => [
                        'bool' => [
                            'should' => [
                                ['match_phrase' => ['title' => ['query' => $q, 'boost' => 5]]],
                                ['match' => ['title' => ['query' => $q, 'operator' => 'and', 'boost' => 3]]],
                                ['multi_match' => [
                                    'query'         => $q,
                                    'fields'        => ['title^2', 'sku'],
                                    'fuzziness'     => 'AUTO',
                                    'prefix_length' => 1,
                                    'boost'         => 1
                                ]]
                            ],
                            'minimum_should_match' => 1
                        ]
                    ],
                    'sort' => [
                        ['_score' => ['order' => 'desc']]
                    ]
                ]
            ];

            $sugRes  = \Webkul\Core\Facades\ElasticSearch::search($suggestParams);
            $sugHits = array_map(fn($h) => $h['_source'], $sugRes['hits']['hits'] ?? []);

            return response()->json([
                'q'          => $q,
                'match_type' => 'suggest',
                'products'   => $sugHits,   // luôn tối đa 3
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'error' => 'Lỗi khi tìm kiếm sản phẩm: ' . $e->getMessage(),
            ], 500);
        }
    }
}
