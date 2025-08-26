<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Webkul\Product\Repositories\ProductRepository;
use App\Services\ProductDataMappingService;
use App\Services\AttributeLabelService;
use App\Jobs\SyncProductToOdoo15Job;

class OdooExportController15 extends Controller
{
    public function __construct(
        protected ProductRepository $productRepository,
        protected ProductDataMappingService $productDataMappingService,
        protected AttributeLabelService $attributeLabelService,
    ) {}

    public function bulkExport(Request $request)
    {
        $serverKey = $request->input('v15');
        $odooServers = config('odoo.odoo15_servers');
        $odooConfig = $odooServers[$serverKey] ?? null;

        // Lấy label server theo key (ví dụ để hiển thị "Odoo 15 HN" ...)
        $serverLabels = [
            'server1' => 'Odoo 15 Daisantiles HN',
            'server2' => 'Odoo 15 Daisantiles HCM',
            'server3' => 'Odoo 15 Homepro Vietnam',
        ];
        $serverLabel = $serverLabels[$serverKey] ?? $serverKey;

        if (!$odooConfig) {
            return response()->json(['message' => 'Không tìm thấy cấu hình Odoo 15 cho server này!'], 422);
        }

        $ids = $request->input('indices', []);
        if (empty($ids)) {
            return response()->json(['message' => 'Không có sản phẩm nào được chọn!'], 422);
        }

        $success = 0;
        $fail = 0;
        $errors = [];
        foreach ($ids as $productId) {
            try {
                \App\Jobs\SyncProductToOdoo15Job::dispatch($productId, $serverKey);
                $success++;
            } catch (\Exception $e) {
                $fail++;
                $errors[] = "SKU $productId: " . $e->getMessage();
            }
        }

        // Tạo thông báo hiển thị chi tiết
        $message = "Đã đồng bộ $success sản phẩm thành công sang $serverLabel!";
        if ($fail > 0) {
            $message .= " <br><span style='color:red'>Có $fail sản phẩm lỗi!</span>";
        }

        return response()->json([
            'message' => $message,
            'success' => $success,
            'fail' => $fail,
            'errors' => $errors,
        ]);
    }
}
