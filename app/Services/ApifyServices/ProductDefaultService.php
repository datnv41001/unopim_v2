<?php

namespace App\Services\ApifyServices;

use GuzzleHttp\Promise\Utils;
use Webkul\Product\Models\Product;
use Webkul\Product\Repositories\ProductRepository;
use Illuminate\Support\Facades\Log;

class ProductDefaultService
{
    public function saveProductFromApify(array $data)
    {
        $repo = app(ProductRepository::class);
        $type = 'simple';
        $attributeFamilyId = 1;

        if (isset($data[0]) && is_array($data[0])) {
            // Tải thumbnail song song trước
            $this->downloadThumbnailsAsync($data);
            // Tải media song song trước
            $this->downloadMediaAsync($data);
            foreach ($data as $item) {
                try {
                    $this->saveSingleProduct($repo, $type, $attributeFamilyId, $item, false, false);
                } catch (\Throwable $e) {
                    Log::error('Lỗi khi lưu sản phẩm ProductDefault: ' . $e->getMessage(), [
                        'sku' => $item['sku'] ?? null,
                        'exception' => $e
                    ]);
                    continue;
                }
            }
        } else {
            try {
                $this->saveSingleProduct($repo, $type, $attributeFamilyId, $data, true, true);
            } catch (\Throwable $e) {
                Log::error('Lỗi khi lưu sản phẩm ProductDefault: ' . $e->getMessage(), [
                    'sku' => $data['sku'] ?? null,
                    'exception' => $e
                ]);
            }
        }
    }

    private function saveSingleProduct($repo, $type, $attributeFamilyId, $item, $downloadThumbnail = true, $downloadMedia = true)
    {
        $sku = $item['sku'] ?? null;
        if (!$sku) {
            return;
        }
        // Kiểm tra trùng SKU

        if (Product::where('sku', $sku)->exists()) {
            return;
        }

        $priceVnd = null;
        if (isset($item['price'])) {
            $priceVnd = (int) preg_replace('/[^0-9]/', '', $item['price']);
        }
        // Lấy trường thumbnail (ảnh đại diện ngoài cùng)
        $imageUrl = !empty($item['thumbnail']) ? $item['thumbnail'] : null;
        $imagePath = null;
        if ($imageUrl && filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            $ext = pathinfo(parse_url($imageUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
            $filename = 'product/' . $sku . '.' . $ext;  // thumbnail path

            if ($downloadThumbnail) {
                try {
                    $client = new \GuzzleHttp\Client(['timeout' => 10]);
                    $imageContent = $client->get($imageUrl)->getBody()->getContents();
                    \Storage::disk('public')->put($filename, $imageContent);
                    Log::info('Tải thumbnail thành công: ' . $filename);
                    // Chỉ gán đường dẫn nếu tải thành công
                    $imagePath = $filename;
                } catch (\Exception $e) {
                    Log::warning('Lỗi tải thumbnail ProductDefault: ' . $imageUrl . ' - ' . $e->getMessage());
                    // Không gán đường dẫn nếu tải thất bại
                    $imagePath = null;
                }
            } else {
                // Nếu không tải thumbnail (trong trường hợp async), kiểm tra file đã tồn tại chưa
                if (\Storage::disk('public')->exists($filename)) {
                    $imagePath = $filename;
                }
            }
        }

        // Lấy mảng media từ images[] và tải về storage
        $mediaList = [];
        if (!empty($item['images']) && is_array($item['images'])) {
            foreach ($item['images'] as $imgUrl) {
                if ($imgUrl && filter_var($imgUrl, FILTER_VALIDATE_URL)) {
                    $mediaBaseName = basename(parse_url($imgUrl, PHP_URL_PATH));
                    $randomString = \Illuminate\Support\Str::random(32);
                    $mediaFileName = "product/{$sku}/media/{$randomString}/{$mediaBaseName}";  // media path

                    if ($downloadMedia) {
                        try {
                            $client = new \GuzzleHttp\Client(['timeout' => 15]);
                            $mediaContent = $client->get($imgUrl)->getBody()->getContents();
                            \Storage::disk('public')->makeDirectory(dirname($mediaFileName));
                            \Storage::disk('public')->put($mediaFileName, $mediaContent);
                            Log::info('Tải media thành công: ' . $mediaFileName);
                            // Chỉ thêm vào danh sách nếu tải thành công
                            $mediaList[] = $mediaFileName;
                        } catch (\Exception $e) {
                            Log::warning('Lỗi tải media ProductDefault: ' . $imgUrl . ' - ' . $e->getMessage());
                            continue;
                        }
                    } else {
                        // Nếu không tải media (trong trường hợp async), kiểm tra file đã tồn tại chưa
                        if (\Storage::disk('public')->exists($mediaFileName)) {
                            $mediaList[] = $mediaFileName;
                        }
                    }
                }
            }
        }

        $shortDesc = $item['description'] ?? null;
        // Gộp các trường vào description chi tiết
        $descParts = [];
        if (!empty($item['price'])) {
            $descParts[] = '<b>Giá:</b> ' . $item['price'];
        }
        if (!empty($item['categories'])) {
            $descParts[] = '<b>Danh mục:</b> ' . (is_array($item['categories']) ? implode(', ', $item['categories']) : $item['categories']);
        }
        if (!empty($item['tags'])) {
            $descParts[] = '<b>Tags:</b> ' . (is_array($item['tags']) ? implode(', ', $item['tags']) : $item['tags']);
        }
        if (!empty($item['content'])) {
            $descParts[] = $item['content'];
        }
        $desc = implode('<br>', $descParts);

        $metaKeywords = isset($item['tags']) && is_array($item['tags']) ? implode(',', $item['tags']) : null;
        $url = $item['url'] ?? null;

        $supplier = $item['supplier'] ?? '';
        $urlSupplier = $item['url_supplier'] ?? null;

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
                            'short_description' => $shortDesc,
                            'description' => $desc,
                            'meta_keywords' => $metaKeywords,
                        ],
                    ],
                ],
                'common' => [
                    'url_key' => $url,
                    'image' => $imagePath,
                    'media' => $mediaList,
                    'supplier' => $supplier,
                    'url_supplier' => $urlSupplier,
                    'description' => $shortDesc,
                ],
            ]
        ], $product->id);
    }

    public function downloadMediaAsync(array $products)
    {
        $client = new \GuzzleHttp\Client(['timeout' => 8]);
        $batchSize = 16;
        $mediaTasks = [];
        foreach ($products as $item) {
            $sku = $item['sku'] ?? '';
            if ($sku && !empty($item['images']) && is_array($item['images'])) {
                foreach ($item['images'] as $imgUrl) {
                    if (!empty($imgUrl) && filter_var($imgUrl, FILTER_VALIDATE_URL)) {
                        $mediaBaseName = basename(parse_url($imgUrl, PHP_URL_PATH));
                        $randomString = \Illuminate\Support\Str::random(32);
                        $mediaFileName = "product/{$sku}/media/{$randomString}/{$mediaBaseName}";
                        $mediaTasks[] = [
                            'url' => $imgUrl,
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
                            Log::info('Tải media song song thành công: ' . $task['file']);
                        },
                        function ($e) use ($task) {
                            Log::warning('Lỗi tải media song song: ' . $task['url'] . ' - ' . $e->getMessage());
                        }
                    );
            }
            Utils::settle($promises)->wait();
        }
    }

    public function downloadThumbnailsAsync(array $products)
    {
        $client = new \GuzzleHttp\Client(['timeout' => 8]);
        $batchSize = 16;
        $chunks = array_chunk($products, $batchSize);
        foreach ($chunks as $chunk) {
            $promises = [];
            foreach ($chunk as $item) {
                $sku = $item['sku'] ?? '';
                $imageUrl = $item['thumbnail'] ?? null;
                if ($sku && $imageUrl && filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                    $ext = pathinfo(parse_url($imageUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
                    $filename = 'product/' . $sku . '.' . $ext;
                    $promises[$sku] = $client
                        ->getAsync($imageUrl)
                        ->then(
                            function ($response) use ($filename) {
                                \Storage::disk('public')->put($filename, $response->getBody()->getContents());
                                Log::info('Tải thumbnail song song thành công: ' . $filename);
                            },
                            function ($e) use ($imageUrl) {
                                Log::warning('Lỗi tải thumbnail song song: ' . $imageUrl . ' - ' . $e->getMessage());
                            }
                        );
                }
            }
            Utils::settle($promises)->wait();
        }
    }
}
