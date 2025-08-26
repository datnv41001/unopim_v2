<?php

namespace App\Services;

use GuzzleHttp\Client;

class ProductDataMappingService
{
    /**
     * Map dữ liệu từ model Product sang mảng dữ liệu chuẩn để đồng bộ Odoo
     * @param $product
     * @return array
     */
    public function mapToOdooData($product): array
    {
        $values = $product->values;
        $localeValues = $values['channel_locale_specific']['default']['vi_VN'] ?? [];
        $commonValues = $values['common'] ?? [];
        $channelSpecific = $values['channel_specific']['default'] ?? [];

        $data = [
            'name' => $localeValues['name'] ?? $commonValues['sku'] ?? 'No Name',
            'default_code' => $commonValues['sku'] ?? $product->sku ?? null,
            'list_price' => isset($localeValues['price']['VND']) ? (float) $localeValues['price']['VND'] : 0,
            'standard_price' => isset($channelSpecific['cost']['VND']) ? (float) $channelSpecific['cost']['VND'] : 0,
            'description' => $localeValues['description'] ?? '',
            'is_published' => true,
            'active' => true,
            'barcode' => $commonValues['sku'] ?? null,
            'qty_available' => $commonValues['product_number'] ?? 0,
            'allow_out_of_stock_order' => true,
        ];

        // Lấy ảnh bằng Guzzle (dùng cho mọi trường hợp)
        $client = new Client([
            'verify' => false,
            'timeout' => 10,
        ]);

        $imagePath = $commonValues['image'] ?? null;
        
        // Xử lý trường hợp image là array
        if (is_array($imagePath)) {
            $imagePath = $imagePath[0] ?? null;
        }
        
        if (!empty($imagePath) && is_string($imagePath)) {
            // Nếu là URL tuyệt đối (http hoặc https)
            if (filter_var($imagePath, FILTER_VALIDATE_URL)) {   
                $imgUrl = $imagePath;
            } else {
                // Nếu chỉ là path nội bộ, ghép vào domain của bạn
                $publicDomain = 'https://unopim.daisan.asia';
                $imgUrl = rtrim($publicDomain, '/') . '/storage/' . ltrim($imagePath, '/');
            }

            try {
                $response = $client->get($imgUrl, [
                    'headers' => [
                        'User-Agent' => 'Mozilla/5.0'
                    ]
                ]);
                if ($response->getStatusCode() === 200) {
                    $imgContent = $response->getBody()->getContents();

                    // Check đúng là file ảnh không (phòng trường hợp trả về HTML lỗi)
                    if (function_exists('getimagesizefromstring') && getimagesizefromstring($imgContent) !== false) {
                        $data['image_1920'] = base64_encode($imgContent);
                    }

                }
            } catch (\Exception $e) {}
        }

        return $data;
    }

    protected function resolveImageUrl($imagePath): ?string
    {
        if (!$imagePath) {
            return null;
        }

        // Nếu là mảng → lấy phần tử đầu tiên
        if (is_array($imagePath)) {
            $imagePath = $imagePath[0] ?? null;
        }

        if (!is_string($imagePath)) {
            return null;
        }

        if (str_starts_with($imagePath, 'http')) {
            return $imagePath;
        }

        // Nếu là đường dẫn nội bộ → ghép APP_URL
        return rtrim(env('APP_URL'), '/') . '/storage/' . ltrim($imagePath, '/');
    }

} 