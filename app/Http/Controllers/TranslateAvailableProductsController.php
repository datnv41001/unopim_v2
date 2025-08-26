<?php

namespace App\Http\Controllers;

use App\Services\TranslateServices\TranslateAvailableProductsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TranslateAvailableProductsController extends Controller
{
    public function bulkTranslate(Request $request)
    {
        $ids = $request->input('indices', []);  // indices là mảng ID được gửi từ mass action
        if ($ids === 'all') {
            // Lấy toàn bộ ID sản phẩm nếu chọn tất cả
            $ids = \Webkul\Product\Models\Product::pluck('id')->toArray();
        }
        if (empty($ids) || (is_array($ids) && empty($ids))) {
            return response()->json(['success' => false, 'message' => 'Không có sản phẩm nào được chọn!'], 422);
        }

        $service = new TranslateAvailableProductsService();
        $data = $service->bulkTranslate($ids);

        return response()->json($data, isset($data['success']) && $data['success'] === false ? 422 : 200);
    }
}
