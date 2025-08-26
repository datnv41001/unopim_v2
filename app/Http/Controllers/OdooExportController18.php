<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Webkul\Product\Repositories\ProductRepository;
use App\Services\ProductDataMappingService;
use App\Services\AttributeLabelService;
use App\Jobs\SyncProductToOdoo18Job;

class OdooExportController18 extends Controller
{
    public function __construct(
        protected ProductRepository $productRepository,
        protected ProductDataMappingService $productDataMappingService,
        protected AttributeLabelService $attributeLabelService,
    ) {}

    public function bulkExport(Request $request)
    {
        $ids = $request->input('indices', []);

        if (empty($ids)) {
            return response()->json(['message' => 'Không có sản phẩm nào được chọn!'], 422);
        }

        foreach ($ids as $productId) {
            // Dispatch Job cho từng sản phẩm (sang queue)
            SyncProductToOdoo18Job::dispatch($productId);
        }

        return response()->json([
            'message' => 'Đã đồng bộ sản phẩm thành công sang Odoo kinh doanh 18!',
            'success' => count($ids),
        ]);
    }
}
