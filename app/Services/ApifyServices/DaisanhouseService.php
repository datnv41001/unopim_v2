<?php

namespace App\Services\ApifyServices;

use Webkul\Product\Models\Product;
use Webkul\Product\Repositories\ProductRepository;
use Illuminate\Support\Facades\Log;

class DaisanhouseService
{
    public function saveProductFromApify(array $data)
    {
        $repo = app(ProductRepository::class);
        $type = 'simple';
        $attributeFamilyId = 1;

        if (isset($data[0]) && is_array($data[0])) {
            foreach ($data as $item) {
                try {
                    $this->saveSingleProduct($repo, $type, $attributeFamilyId, $item);
                } catch (\Throwable $e) {
                    Log::error('Lỗi khi lưu sản phẩm Daisanhouse: ' . $e->getMessage(), [
                        'sku' => $item['sku'] ?? null,
                        'exception' => $e
                    ]);
                    continue;
                }
            }
        } else {
            try {
                $this->saveSingleProduct($repo, $type, $attributeFamilyId, $data);
            } catch (\Throwable $e) {
                Log::error('Lỗi khi lưu sản phẩm Daisanhouse: ' . $e->getMessage(), [
                    'sku' => $data['sku'] ?? null,
                    'exception' => $e
                ]);
            }
        }
    }

    private function saveSingleProduct($repo, $type, $attributeFamilyId, $item)
    {
        $sku = $item['sku'] ?? '';
        if (!$sku) {
            return;
        }

        // Kiểm tra trùng SKU trước
        if (Product::where('sku', $sku)->exists()) {
            return;
        }

        // Lấy giá (nếu có)
        $priceVnd = null;
        if (!empty($item['price'])) {
            $priceVnd = (int) preg_replace('/[^0-9]/', '', $item['price']);
        }

        // Lấy image từ thumbnail
        $imageUrl = $item['thumbnail'] ?? null;
        $imagePath = null;
        if ($imageUrl && filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            $ext = pathinfo(parse_url($imageUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
            $filename = 'product/' . $sku . '.' . $ext;
            if (!\Storage::disk('public')->exists($filename)) {
                try {
                    $client = new \GuzzleHttp\Client(['timeout' => 10]);
                    $imageContent = $client->get($imageUrl)->getBody()->getContents();
                    \Storage::disk('public')->put($filename, $imageContent);
                } catch (\Exception $e) {
                    Log::warning('Lỗi tải thumbnail Daisanhouse: ' . $imageUrl . ' - ' . $e->getMessage());
                }
            }
            $imagePath = $filename;
        }

        // // Lấy media từ images
        // $mediaList = [];
        // if (!empty($item['images']) && is_array($item['images'])) {
        //     foreach ($item['images'] as $imgUrl) {
        //         if (filter_var($imgUrl, FILTER_VALIDATE_URL)) {
        //             $mediaBaseName = basename(parse_url($imgUrl, PHP_URL_PATH));
        //             $randomString = \Illuminate\Support\Str::random(32);
        //             $mediaDir = "product/{$sku}/media/{$randomString}";
        //             $mediaFileName = "$mediaDir/{$mediaBaseName}";
        //             // Đảm bảo folder media tồn tại
        //             if (!\Storage::disk('public')->exists($mediaDir)) {
        //                 \Storage::disk('public')->makeDirectory($mediaDir);
        //             }
        //             if (!\Storage::disk('public')->exists($mediaFileName)) {
        //                 try {
        //                     $client = new \GuzzleHttp\Client(['timeout' => 15]);
        //                     $mediaContent = $client->get($imgUrl)->getBody()->getContents();
        //                     \Storage::disk('public')->put($mediaFileName, $mediaContent);
        //                 } catch (\Exception $e) {
        //                     \Log::warning('Lỗi tải media Daisanhouse: ' . $imgUrl . ' - ' . $e->getMessage());
        //                     continue;
        //                 }
        //             }
        //             $mediaList[] = $mediaFileName;
        //         }
        //     }
        // }

        try {
            $product = $repo->create([
                'type' => $type,
                'attribute_family_id' => $attributeFamilyId,
                'sku' => $sku,
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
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
                            'short_description' => $item['description'] ?? null,
                            'description' => $item['content'] ?? null,
                        ],
                    ],
                ],
                'common' => [
                    'url_key' => $item['url'] ?? null,
                    'image' => $imagePath,
                    // 'media' => $mediaList,
                    'supplier' => $item['supplier'] ?? null,
                    'url_supplier' => $item['url_supplier'] ?? null,
                ],
            ]
        ], $product->id);
    }
}
