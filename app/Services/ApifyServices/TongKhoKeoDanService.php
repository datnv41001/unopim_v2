<?php

namespace App\Services\ApifyServices;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Webkul\Product\Models\Product;
use Webkul\Product\Repositories\ProductRepository;
use Illuminate\Support\Facades\Log;

class TongKhoKeoDanService
{
    public function saveProductFromApify(array $data)
    {
        $repo = app(ProductRepository::class);
        $type = 'simple';
        $attributeFamilyId = 1;

        if (isset($data[0]) && is_array($data[0])) {
            foreach ($data as $item) {
                $this->saveSingleProduct($repo, $type, $attributeFamilyId, $item);
            }
        } else {
            $this->saveSingleProduct($repo, $type, $attributeFamilyId, $data);
        }
    }

    private function saveSingleProduct($repo, $type, $attributeFamilyId, $item)
    {
        $sku = $item['sku'] ?? null;
        if (!$sku) {
            return;
        }
        $priceVnd = null;
        if (isset($item['price'])) {
            $priceVnd = (int) preg_replace('/[^0-9]/', '', $item['price']);
        }
        // Xử lý ảnh đại diện (image) và media (nhiều ảnh)
        $imageUrl = null;
        $mediaList = [];
        if (!empty($item['thumbnail'])) {
            if (is_array($item['thumbnail'])) {
                $imageUrl = $item['thumbnail'][0] ?? null;
                // Các ảnh còn lại trong thumbnail cho vào media
                $mediaList = array_slice($item['thumbnail'], 1);
            } else {
                $imageUrl = $item['thumbnail'];
            }
        }
        // Nếu có images, gộp vào mediaList
        if (!empty($item['images'])) {
            $mediaList = array_merge($mediaList, is_array($item['images']) ? $item['images'] : [$item['images']]);
        }
        $product = Product::where('sku', $sku)->first();
        $values = [];
        // Nếu có sản phẩm và có ảnh cũ
        if ($product) {
            $oldValues = is_array($product->values) ? $product->values : json_decode($product->values, true);
            $oldImagePath = $oldValues['common']['image'] ?? null;
            if ($oldImagePath && strpos($oldImagePath, 'storage/product/') === 0) {
                $storagePath = str_replace('storage/', '', $oldImagePath);
                if (Storage::disk('public')->exists($storagePath)) {
                    Storage::disk('public')->delete($storagePath);
                }
            }
        }
        if ($imageUrl && filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            try {
                $client = new Client(['timeout' => 10]);
                $imageContent = $client->get($imageUrl)->getBody()->getContents();
                $ext = pathinfo(parse_url($imageUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
                $filename = 'product/' . $sku . '.' . $ext;
                Storage::disk('public')->put($filename, $imageContent);  // luôn ghi đè file
                $values['common']['image'] = $filename;
            } catch (\Exception $e) {
                // Bỏ qua ảnh lỗi
            }
        }
        // Xử lý media (nhiều ảnh)
        $newMediaList = [];
        $oldMediaList = [];
        if ($product) {
            $oldValues = is_array($product->values) ? $product->values : json_decode($product->values, true);
            $oldMediaList = $oldValues['common']['media'] ?? [];
        }
        $mediaNeedDelete = [];
        foreach ($oldMediaList as $oldMediaItem) {
            if (is_string($oldMediaItem) && strpos($oldMediaItem, 'product/media/') === 0) {
                if (!in_array($oldMediaItem, $mediaList)) {
                    $mediaNeedDelete[] = $oldMediaItem;
                }
            }
        }
        foreach ($mediaNeedDelete as $mediaPath) {
            if (Storage::disk('public')->exists($mediaPath)) {
                Storage::disk('public')->delete($mediaPath);
            }
        }
        foreach ($mediaList as $idx => $mediaItem) {
            if (is_string($mediaItem) && strpos($mediaItem, 'product/media/') === 0) {
                $newMediaList[] = $mediaItem;
                continue;
            }
            $mediaBaseName = basename(parse_url($mediaItem, PHP_URL_PATH));
            $randomString = Str::random(32);
            $mediaFileName = "product/{$sku}/media/{$randomString}/{$mediaBaseName}";
            if (filter_var($mediaItem, FILTER_VALIDATE_URL)) {
                try {
                    $client = new Client(['timeout' => 15]);
                    $mediaContent = $client->get($mediaItem)->getBody()->getContents();
                    // Đảm bảo thư mục cha tồn tại
                    Storage::disk('public')->makeDirectory(dirname($mediaFileName));
                    Storage::disk('public')->put($mediaFileName, $mediaContent);  // luôn ghi đè file
                    $newMediaList[] = $mediaFileName;
                } catch (\Exception $e) {
                    Log::warning('Lỗi tải ảnh media: ' . $mediaItem . ' - ' . $e->getMessage());
                    continue;
                }
            } elseif (Storage::disk('public')->exists($mediaFileName)) {
                $newMediaList[] = $mediaFileName;
            }
        }
        $values['common']['media'] = $newMediaList;
        $shortDesc = $item['description'] ?? null;
        $desc = $item['content'] ?? null;

        $supplier = $item['supplier'] ?? 'TongKhoKeoDan';
        $urlSupplier = $item['url_supplier'] ?? ($item['url'] ?? null);
        if (!$product) {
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
        }
        // Lấy lại toàn bộ common cũ (nếu có), sau đó override các trường cần thiết
        $common = $values['common'] ?? [];
        $common['media'] = $values['common']['media'] ?? [];
        $common['image'] = $values['common']['image'] ?? null;
        $common['url_key'] = $item['url'] ?? null;
        $common['supplier'] = $supplier;
        $common['url_supplier'] = $urlSupplier;
        $common['description'] = $shortDesc;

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
                        ],
                    ],
                ],
                'common' => $common,
            ]
        ], $product->id);
    }
}
