<?php

namespace App\Services\TranslateServices;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Webkul\Product\Models\Product;

class TranslateAvailableProductsService
{
    public function bulkTranslate(array $ids)
    {
        if (empty($ids)) {
            return [
                'success' => false,
                'message' => 'Không có sản phẩm nào được chọn!',
                'updated' => [],
                'not_found' => []
            ];
        }

        // Lấy mảng SKU từ ID
        $skus = Product::whereIn('id', $ids)->pluck('sku')->toArray();
        if (empty($skus)) {
            return [
                'success' => false,
                'message' => 'Không tìm thấy SKU nào!',
                'updated' => [],
                'not_found' => []
            ];
        }

        $skus = array_map('strval', $skus);

        // Gọi API dịch sản phẩm
        $apiUrl = config('apify.translate_available_products_api_url');
        $response = Http::post($apiUrl, [
            'ids' => $skus
        ]);
        $data = $response->json();
        $results = $data['results'] ?? [];
        $updated = [];
        $notFound = [];

        foreach ($results as $item) {
            $sku = isset($item['sku']) ? (string) $item['sku'] : null;
            if (!$sku)
                continue;

            $product = Product::where('sku', $sku)->first();
            if (!$product) {
                $notFound[] = $sku;
                continue;
            }

            $values = is_array($product->values) ? $product->values : json_decode($product->values, true);
            if (!isset($values['channel_locale_specific']['default']['vi_VN'])) {
                $values['channel_locale_specific']['default']['vi_VN'] = [];
            }
            if (isset($item['name']) && $item['name'] !== null && $item['name'] !== '') {
                $values['channel_locale_specific']['default']['vi_VN']['name'] = $item['name'];
            }
            if (!empty($item['description'])) {
                $values['channel_locale_specific']['default']['vi_VN']['description'] = $item['description'];
            }
            $product->values = $values;
            $product->save();
            $updated[] = $sku;
        }

        $data['updated'] = $updated;
        $data['not_found'] = $notFound;
        if (!empty($updated)) {
            $data['success'] = true;
            $data['message'] = 'Dịch thành công!';
        }
        return $data;
    }
}
