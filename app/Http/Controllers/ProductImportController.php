<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class ProductImportController extends Controller
{
    public function checkProduct(Request $request)
    {
        $sku = $request->query('sku');
        if (!$sku) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng truyền tham số sku'
            ], 400);
        }

        $product = Product::where('sku', $sku)->first();

        if ($product) {
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'values' => $product->values,
                ]
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy sản phẩm'
            ], 404);
        }
    }

    public function checkMultipleProducts(Request $request)
    {
        $skus = $request->input('skus');
        if (!is_array($skus) || empty($skus)) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng truyền mảng skus hợp lệ'
            ], 400);
        }

        $products = Product::whereIn('sku', $skus)->get();

        $result = $products->map(function ($product) {
            return [
                'id' => $product->id,
                'sku' => $product->sku,
                'values' => $product->values,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $result,
            'not_found' => array_values(array_diff($skus, $products->pluck('sku')->toArray())),
        ]);
    }

    public function import(Request $request)
    {
        $sku = $request->input('sku');
        $values = $request->values;
        $imageUrl = $values['common']['image'] ?? null;

        if (!$values) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu values không hợp lệ'
            ], 400);
        }

        // Kiểm tra có tồn tại theo SKU chưa?
        $product = Product::where('sku', $sku)->first();

        // Nếu có sản phẩm và có ảnh cũ
        if ($product) {
            $oldValues = json_decode($product->values, true);
            $oldImagePath = $oldValues['common']['image'] ?? null;

            // Nếu có ảnh cũ và ảnh là trong storage
            if ($oldImagePath && strpos($oldImagePath, 'storage/product/') === 0) {
                $storagePath = str_replace('storage/', '', $oldImagePath);
                if (Storage::disk('public')->exists($storagePath)) {
                    Storage::disk('public')->delete($storagePath);
                }
            }
        }

        if ($imageUrl && filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            try {
                $imageContent = file_get_contents($imageUrl);
                $ext = pathinfo(parse_url($imageUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
                $filename = 'product/' . $sku . '.' . $ext;
                Storage::disk('public')->put($filename, $imageContent);
                $values['common']['image'] = $filename;
            } catch (\Exception $e) {
                dd($e->getMessage());
            }
        }

        // Xử lý media (nhiều ảnh)
        $mediaList = $values['common']['media'] ?? [];
        $newMediaList = [];

        $oldMediaList = [];
        if ($product) {
            $oldValues = json_decode($product->values, true);
            $oldMediaList = $oldValues['common']['media'] ?? [];
        }
        // Xóa các media cũ không còn trong danh sách media mới
        $mediaNeedDelete = [];
        foreach ($oldMediaList as $oldMediaItem) {
            // Nếu là đường dẫn local storage (KHÔNG phải URL ngoài)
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

        // Build lại danh sách media mới
        foreach ($mediaList as $idx => $mediaItem) {
            // Nếu là link storage cũ đã có (KHÔNG phải URL ngoài), giữ nguyên
            if (is_string($mediaItem) && strpos($mediaItem, 'product/media/') === 0) {
                $newMediaList[] = $mediaItem;
                continue;
            }
            // Nếu là URL ngoài thì phải kiểm tra đã có file trùng chưa
            // Lấy basename (tên file) để so trùng
            $isDuplicate = false;
            $mediaBaseName = basename(parse_url($mediaItem, PHP_URL_PATH));
            foreach ($oldMediaList as $oldMediaItem) {
                if (is_string($oldMediaItem) && strpos($oldMediaItem, 'product/media/') === 0) {
                    // So theo basename
                    if ($mediaBaseName && strpos($oldMediaItem, $mediaBaseName) !== false) {
                        $newMediaList[] = $oldMediaItem;
                        $isDuplicate = true;
                        break;
                    }
                }
            }
            if ($isDuplicate)
                continue;

            // Nếu chưa từng có, hoặc không trùng, thì tải về
            if (filter_var($mediaItem, FILTER_VALIDATE_URL)) {
                $mediaContent = @file_get_contents($mediaItem);
                if ($mediaContent === false) {
                    continue;
                }
                $mediaExt = pathinfo(parse_url($mediaItem, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
                // Có thể đặt tên kèm sku, cho dễ quản lý
                $mediaFileName = 'product/media/' . uniqid() . '_' . $idx . '_' . $sku . '.' . $mediaExt;
                Storage::disk('public')->put($mediaFileName, $mediaContent);
                $newMediaList[] = $mediaFileName;
            }
        }
        $values['common']['media'] = $newMediaList;

        // $values = json_encode($values, JSON_UNESCAPED_UNICODE);

        if ($product) {
            // Nếu có → cập nhật
            $product->sku = $sku;
            $product->values = $values;
            $product->updated_at = now();
            $product->save();

            \Illuminate\Support\Facades\Artisan::call('unopim:product:index', [
                '--product' => [$product->id],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Sản phẩm đã được cập nhật',
                'data' => [
                    'id' => $product->id,
                ]
            ]);
        } else {
            // Nếu chưa → tạo mới
            $product = new Product();
            $product->sku = $sku;
            $product->values = $values;
            $product->status = 1;
            $product->type = 'configurable';
            $product->attribute_family_id = 1;
            $product->created_at = now();
            $product->updated_at = now();
            $product->save();

            \Illuminate\Support\Facades\Artisan::call('unopim:product:index', [
                '--product' => [$product->id],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Tạo mới sản phẩm thành công',
                'data' => [
                    'id' => $product->id,
                ]
            ]);
        }
    }

    public function importMultiple(Request $request)
    {
        $productsInput = $request->input('products');
        if (!is_array($productsInput) || empty($productsInput)) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng truyền mảng products hợp lệ'
            ], 400);
        }

        $results = [];
        foreach ($productsInput as $item) {
            $sku = $item['sku'] ?? null;
            $values = $item['values'] ?? null;
            $imageUrl = $values['common']['image'] ?? null;

            if (!$sku || !$values) {
                $results[] = [
                    'sku' => $sku,
                    'success' => false,
                    'message' => 'Thiếu sku hoặc values'
                ];
                continue;
            }

            $product = Product::where('sku', $sku)->first();

            // Xử lý ảnh như cũ
            if ($product) {
                $oldValues = json_decode($product->values, true);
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
                    $imageContent = file_get_contents($imageUrl);
                    $ext = pathinfo(parse_url($imageUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
                    $filename = 'product/' . $sku . '.' . $ext;
                    Storage::disk('public')->put($filename, $imageContent);
                    $values['common']['image'] = $filename;
                } catch (\Exception $e) {
                    $results[] = [
                        'sku' => $sku,
                        'success' => false,
                        'message' => 'Lỗi tải ảnh: ' . $e->getMessage()
                    ];
                    continue;
                }
            }
            $valuesJson = json_encode($values, JSON_UNESCAPED_UNICODE);

            if ($product) {
                $product->sku = $sku;
                $product->values = $valuesJson;
                $product->updated_at = now();
                $product->save();
                $results[] = [
                    'sku' => $sku,
                    'success' => true,
                    'message' => 'Sản phẩm đã được cập nhật',
                    'id' => $product->id
                ];
            } else {
                $product = new Product();
                $product->sku = $sku;
                $product->values = $valuesJson;
                $product->status = 1;
                $product->type = 'configurable';
                $product->attribute_family_id = 1;
                $product->created_at = now();
                $product->updated_at = now();
                $product->save();
                $results[] = [
                    'sku' => $sku,
                    'success' => true,
                    'message' => 'Tạo mới sản phẩm thành công',
                    'id' => $product->id
                ];
            }
        }

        return response()->json([
            'success' => true,
            'results' => $results
        ]);
    }

    public function importProductData(Request $request)
    {
        try {
            // Debug để kiểm tra dữ liệu nhận được
            Log::info('Import product data request', [
                'headers' => $request->headers->all(),
                'body' => $request->getContent(),
                'all' => $request->all()
            ]);

            $data = $request->all();

            // Nếu không có dữ liệu, thử parse JSON từ body
            if (empty($data)) {
                $jsonContent = $request->getContent();
                $data = json_decode($jsonContent, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid JSON format',
                        'error' => json_last_error_msg()
                    ], 400);
                }
            }

            // Validate dữ liệu đầu vào
            $validator = \Validator::make($data, [
                'sku' => 'required|string',
                'title' => 'required|string',
                'url' => 'required|url',
                'thumbnail' => 'required|url',
                'images' => 'array',
                'images.*' => 'url',
                'supplier' => 'string',
                'url_supplier' => 'url',
                'content' => 'string',
                'price' => 'string',
                'description' => 'string',
                'categories' => 'array',
                'tags' => 'array',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 400);
            }

            // Gọi ProductDefaultService để xử lý
            app(\App\Services\ApifyServices\ProductDefaultService::class)->saveProductFromApify($data);

            return response()->json([
                'success' => true,
                'message' => 'Product imported successfully',
                'data' => [
                    'sku' => $data['sku'],
                    'title' => $data['title']
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error importing product data: ' . $e->getMessage(), [
                'data' => $request->all(),
                'exception' => $e
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error importing product: ' . $e->getMessage()
            ], 500);
        }
    }

    public function importMultipleProductData(Request $request)
    {
        try {
            // Debug để kiểm tra dữ liệu nhận được
            Log::info('Import multiple product data request', [
                'headers' => $request->headers->all(),
                'body' => $request->getContent(),
                'all' => $request->all()
            ]);

            $data = $request->all();

            // Nếu không có dữ liệu, thử parse JSON từ body
            if (empty($data)) {
                $jsonContent = $request->getContent();
                $data = json_decode($jsonContent, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid JSON format',
                        'error' => json_last_error_msg()
                    ], 400);
                }
            }

            // Kiểm tra dữ liệu phải là mảng
            if (!is_array($data)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data must be an array'
                ], 400);
            }

            $results = [];
            $successCount = 0;
            $errorCount = 0;

            foreach ($data as $index => $item) {
                try {
                    // Validate dữ liệu đầu vào cho từng item
                    $validator = \Validator::make($item, [
                        'sku' => 'required|string',
                        'title' => 'required|string',
                        'url' => 'required|url',
                        'thumbnail' => 'required|url',
                        'images' => 'array',
                        'images.*' => 'url',
                        'supplier' => 'string',
                        'url_supplier' => 'url',
                        'content' => 'string',
                        'price' => 'string',
                        'description' => 'string',
                        'categories' => 'array',
                        'tags' => 'array',
                    ]);

                    if ($validator->fails()) {
                        $results[] = [
                            'index' => $index,
                            'sku' => $item['sku'] ?? 'unknown',
                            'success' => false,
                            'message' => 'Validation failed',
                            'errors' => $validator->errors()
                        ];
                        $errorCount++;
                        continue;
                    }

                    // Gọi ProductDefaultService để xử lý
                    app(\App\Services\ApifyServices\ProductDefaultService::class)->saveProductFromApify($item);

                    $results[] = [
                        'index' => $index,
                        'sku' => $item['sku'],
                        'title' => $item['title'],
                        'success' => true,
                        'message' => 'Product imported successfully'
                    ];
                    $successCount++;
                } catch (\Exception $e) {
                    Log::error('Error importing product at index ' . $index . ': ' . $e->getMessage(), [
                        'item' => $item,
                        'exception' => $e
                    ]);

                    $results[] = [
                        'index' => $index,
                        'sku' => $item['sku'] ?? 'unknown',
                        'success' => false,
                        'message' => 'Error importing product: ' . $e->getMessage()
                    ];
                    $errorCount++;
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Import completed',
                'summary' => [
                    'total' => count($data),
                    'success' => $successCount,
                    'error' => $errorCount
                ],
                'results' => $results
            ]);
        } catch (\Exception $e) {
            Log::error('Error importing multiple product data: ' . $e->getMessage(), [
                'data' => $request->all(),
                'exception' => $e
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error importing products: ' . $e->getMessage()
            ], 500);
        }
    }
}
