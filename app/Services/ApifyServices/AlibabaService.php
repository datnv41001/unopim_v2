<?php

namespace App\Services\ApifyServices;

use Webkul\Product\Models\Product;
use Webkul\Product\Repositories\ProductRepository;
use Illuminate\Support\Facades\Log;

class AlibabaService
{
    public function downloadMediaAsync(array $products)
    {
        $client = new \GuzzleHttp\Client(['timeout' => 8]);
        $batchSize = 16;
        $mediaTasks = [];
        foreach ($products as $item) {
            $sku = $item['sku']['firstSkuId'] ?? '';
            if ($sku && !empty($item['images']) && is_array($item['images'])) {
                foreach ($item['images'] as $img) {
                    if (!empty($img['big']) && filter_var($img['big'], FILTER_VALIDATE_URL)) {
                        $mediaBaseName = basename(parse_url($img['big'], PHP_URL_PATH));
                        $randomString = \Illuminate\Support\Str::random(32);
                        $mediaFileName = "product/{$sku}/media/{$randomString}/{$mediaBaseName}";
                        $mediaTasks[] = [
                            'url' => $img['big'],
                            'file' => $mediaFileName
                        ];
                    }
                }
            }
        }
        $chunks = array_chunk($mediaTasks, $batchSize);
        foreach ($chunks as $chunk) {
            $promises = [];
            foreach ($chunk as $task) {
                $promises[$task['file']] = $client
                    ->getAsync($task['url'])
                    ->then(
                        function ($response) use ($task) {
                            \Storage::disk('public')->makeDirectory(dirname($task['file']));
                            \Storage::disk('public')->put($task['file'], $response->getBody()->getContents());
                        },
                        function ($e) use ($task) {
                            Log::warning('Lỗi tải media song song: ' . $task['url'] . ' - ' . $e->getMessage());
                        }
                    );
            }
            \GuzzleHttp\Promise\Utils::settle($promises)->wait();
            // sleep(1);
        }
    }

    public function saveProductFromApify(array $data)
    {
        $repo = app(ProductRepository::class);
        $type = 'simple';
        $attributeFamilyId = 1;  // Cần chỉnh lại cho đúng hệ thống nếu cần

        // Nếu là mảng nhiều sản phẩm
        if (isset($data[0]) && is_array($data[0])) {
            // Tải thumbnail song song trước
            $this->downloadThumbnailsAsync($data);
            // Tải media song song trước
            $this->downloadMediaAsync($data);
            foreach ($data as $item) {
                try {
                    $this->saveSingleProduct($repo, $type, $attributeFamilyId, $item, false, false);
                } catch (\Throwable $e) {
                    Log::error('Lỗi khi lưu sản phẩm Alibaba: ' . $e->getMessage(), [
                        'sku' => $item['sku']['firstSkuId'] ?? null,
                        'exception' => $e
                    ]);
                    continue;
                }
            }
        } else {
            try {
                $this->saveSingleProduct($repo, $type, $attributeFamilyId, $data, true, true);
            } catch (\Throwable $e) {
                Log::error('Lỗi khi lưu sản phẩm Alibaba: ' . $e->getMessage(), [
                    'sku' => $data['sku']['firstSkuId'] ?? null,
                    'exception' => $e
                ]);
            }
        }
    }

    private function saveSingleProduct($repo, $type, $attributeFamilyId, $item, $downloadThumbnail = true, $downloadMedia = true)
    {
        $sku = $item['sku']['firstSkuId'] ?? '';
        if (!$sku) {
            return;
        }

        // Kiểm tra trùng SKU trước (giảm xác suất lỗi)
        if (\Webkul\Product\Models\Product::where('sku', $sku)->exists()) {
            return;
        }

        // Lấy giá đô đầu tiên (nếu có), quy đổi sang VND
        $priceVnd = null;
        if (!empty($item['price']) && is_array($item['price'])) {
            $dollar = $item['price']['list'][0]['dollarPrice'] ?? null;
            if ($dollar !== null) {
                $priceVnd = round($dollar * 26000);
            }
        }

        // Lấy trường thumbnail (ảnh đại diện ngoài cùng)
        $imageUrl = !empty($item['thumbnail']) ? $item['thumbnail'] : null;
        if ($imageUrl) {
            $imageUrl = trim($imageUrl);
            Log::info('Đường dẫn thumbnail tải về: ' . $imageUrl);
            // Không encode path nữa, giữ nguyên URL
        }
        $imagePath = null;
        if ($imageUrl && filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            $ext = pathinfo(parse_url($imageUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
            $filename = 'product/' . $sku . '.' . $ext;  // thumbnail path
            try {
                $client = new \GuzzleHttp\Client(['timeout' => 10]);
                $imageContent = $client->get($imageUrl)->getBody()->getContents();
                \Storage::disk('public')->put($filename, $imageContent);  // luôn ghi đè file
            } catch (\Exception $e) {
                Log::warning('Lỗi tải thumbnail Alibaba: ' . $imageUrl . ' - ' . $e->getMessage());
            }
            $imagePath = $filename;
        }

        // Lấy mảng media từ images[] và tải về storage
        $mediaList = [];
        if (!empty($item['images']) && is_array($item['images'])) {
            foreach ($item['images'] as $img) {
                $imgUrl = $img['big'] ?? null;
                if ($imgUrl) {
                    $imgUrl = trim($imgUrl);
                    Log::info('Đường dẫn media tải về: ' . $imgUrl);
                    // Không encode path nữa, giữ nguyên URL
                }
                if ($imgUrl && filter_var($imgUrl, FILTER_VALIDATE_URL)) {
                    $mediaBaseName = basename(parse_url($imgUrl, PHP_URL_PATH));
                    $randomString = \Illuminate\Support\Str::random(32);
                    $mediaFileName = "product/{$sku}/media/{$randomString}/{$mediaBaseName}";  // media path
                    try {
                        $client = new \GuzzleHttp\Client(['timeout' => 15]);
                        $mediaContent = $client->get($imgUrl)->getBody()->getContents();
                        \Storage::disk('public')->makeDirectory(dirname($mediaFileName));
                        \Storage::disk('public')->put($mediaFileName, $mediaContent);
                    } catch (\Exception $e) {
                        Log::warning('Lỗi tải media Alibaba: ' . $imgUrl . ' - ' . $e->getMessage());
                        continue;
                    }
                    $mediaList[] = $mediaFileName;
                }
            }
        }

        try {
            $product = $repo->create([
                'type' => $type,
                'attribute_family_id' => $attributeFamilyId,
                'sku' => $sku,
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            // Nếu là lỗi duplicate SKU thì bỏ qua, không throw
            if ($e->getCode() == 23000) {
                Log::warning('Bỏ qua sản phẩm trùng SKU: ' . $sku);
                return;
            }
            throw $e;
        }

        $repo->update([
            'values' => [
                'channel_locale_specific' => [
                    'default' => [
                        'vi_VN' => [
                            'name' => $item['title'] ?? $item['name'] ?? null,
                            'price' => [
                                'VND' => $priceVnd,
                            ],
                            'description' => $item['content'] ?? null,
                        ],
                    ],
                ],
                'common' => [
                    'url_key' => $item['url'] ?? null,
                    'image' => $imagePath,
                    'media' => $mediaList,
                    'supplier' => $item['seller']['company']['name'] ?? null,
                    'url_supplier' => $item['seller']['company']['url'] ?? null,
                ],
            ]
        ], $product->id);
    }

    public function downloadThumbnailsAsync(array $products)
    {
        $client = new \GuzzleHttp\Client(['timeout' => 8]);
        $batchSize = 16;
        $chunks = array_chunk($products, $batchSize);
        foreach ($chunks as $chunk) {
            $promises = [];
            foreach ($chunk as $item) {
                $sku = $item['sku']['firstSkuId'] ?? '';
                $imageUrl = $item['thumbnail'] ?? null;
                if ($sku && $imageUrl && filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                    $ext = pathinfo(parse_url($imageUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
                    $filename = 'product/' . $sku . '.' . $ext;
                    $promises[$sku] = $client
                        ->getAsync($imageUrl)
                        ->then(
                            function ($response) use ($filename) {
                                \Storage::disk('public')->put($filename, $response->getBody()->getContents());
                            },
                            function ($e) use ($imageUrl) {
                                Log::warning('Lỗi tải thumbnail song song: ' . $imageUrl . ' - ' . $e->getMessage());
                            }
                        );
                }
            }
            \GuzzleHttp\Promise\Utils::settle($promises)->wait();
            // sleep(1); // Nếu muốn giảm tải server
        }
    }
}
