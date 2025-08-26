<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Webkul\Product\Repositories\ProductRepository;
use App\Services\B2BExportService;
use Illuminate\Support\Facades\Log;
use App\Services\AttributeLabelService;

class B2BExportController extends Controller
{
    /**
     * @param \Webkul\Product\Repositories\ProductRepository $productRepository
     * @param \App\Services\B2BExportService $b2bExportService
     */
    public function __construct(
        protected ProductRepository $productRepository,
        protected B2BExportService $b2bExportService,
        protected AttributeLabelService $attributeLabelService
    ) {
    }

    /**
     * Handle the bulk export of products to B2B.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function bulkExport(Request $request)
    {
        $productIds = $request->input('indices');

        Log::info('B2B bulkExport started', [
            'product_ids' => $productIds,
            'count' => count($productIds ?? []),
        ]);

        if (empty($productIds)) {
            Log::warning('B2B bulkExport: Không có sản phẩm nào được chọn!');
            return response()->json(['message' => 'Không có sản phẩm nào được chọn!'], 422);
        }

        $success = 0;
        $fail = 0;
        $errors = [];

        foreach ($productIds as $productId) {
            Log::info('B2B processing product', ['product_id' => $productId]);
            
            $product = $this->productRepository->find($productId);

            if (!$product) {
                Log::warning('B2B Sync: Product not found.', ['id' => $productId]);
                $fail++;
                $errors[] = "Sản phẩm với ID {$productId} không tồn tại.";
                continue;
            }

            $values = $product->values;
            $locale = 'vi_VN';
            $channel = 'default';

            $name        = $values['channel_locale_specific'][$channel][$locale]['name'] ?? $product->name ?? '';
            $sku         = $values['common']['sku'] ?? $product->sku ?? uniqid();
            $description = $values['channel_locale_specific'][$channel][$locale]['description'] ?? $product->description ?? '';
            $categories  = $values['categories'] ?? ($product->categories->name ?? '');
            $price       = $values['channel_locale_specific'][$channel][$locale]['price']['VND'] ?? $product->price ?? 0;
            // Đồng bộ thương hiệu theo TÊN (label) thay vì mã (code)
            $brandCode   = $values['common']['brand'] ?? null;
            if ($brandCode) {
                $brand = $this->attributeLabelService->getLabel('brand', (string) $brandCode, $locale) ?? (string) $brandCode;
            } else {
                $brand = $product->brand->name ?? '';
            }
            $url         = $values['common']['url_key'] ?? ($product->url ?? '');
            
            // Xử lý ảnh đúng cách
            $image = $this->resolveImageUrl($values['common']['image'] ?? $product->image ?? '');

            $productData = [
                'name'        => $name,
                'sku'         => $sku,
                'price'       => $price,
                'image'       => $image,
                'description' => $description,
                'categories'  => $categories,
                'brand'       => $brand,
                'url'         => $url,
            ];

            Log::info('B2B product data prepared', [
                'product_id' => $productId,
                'sku' => $sku,
                'product_data' => $productData,
                'original_values' => $values,
            ]);

            if ($this->b2bExportService->createOrUpdateProduct($productData)) {
                Log::info('B2B product sync success', [
                    'product_id' => $productId,
                    'sku' => $sku,
                ]);
                $success++;
            } else {
                Log::error('B2B product sync failed', [
                    'product_id' => $productId,
                    'sku' => $sku,
                ]);
                $fail++;
                $errors[] = "Không thể đồng bộ sản phẩm có SKU {$sku}.";
            }
        }

        $result = [
            'message' => 'Đã đồng bộ xong sản phẩm!',
            'success' => $success,
            'fail'    => $fail,
            'errors'  => $errors,
        ];

        Log::info('B2B bulkExport completed', $result);

        return response()->json($result);
    }

    /**
     * Resolve the image URL to ensure it's a full URL.
     *
     * @param mixed $imagePath
     * @return string|null
     */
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

        // Nếu là URL tuyệt đối (http hoặc https)
        if (str_starts_with($imagePath, 'http')) {
            return $imagePath;
        }

        // Nếu là đường dẫn nội bộ → ghép APP_URL
        if (str_starts_with($imagePath, '/')) {
            return rtrim(env('APP_URL'), '/') . $imagePath;
        }

        // Nếu là đường dẫn tương đối → ghép storage path
        return rtrim(env('APP_URL'), '/') . '/storage/' . ltrim($imagePath, '/');
    }
}
