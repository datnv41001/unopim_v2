<?php

namespace App\Jobs;

use App\Services\OdooRestService;
use App\Services\ProductDataMappingService;
use App\Services\AttributeLabelService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Webkul\Product\Repositories\ProductRepository;
use Illuminate\Support\Facades\Log;
use Exception;

class SyncProductToOdoo18Job implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $productId;

    /**
     * Create a new job instance.
     */
    public function __construct($productId)
    {
        $this->productId = $productId;
    }

    /**
     * Execute the job.
     */
    public function handle(
        ProductRepository $productRepository,
        ProductDataMappingService $productDataMappingService,
        AttributeLabelService $attributeLabelService
    ) {
        try {
            $odooConfig = config('odoo.v18');
            
            if (!$odooConfig) {
                throw new Exception('Cấu hình Odoo 18 không tồn tại');
            }
            
            $odoo = new OdooRestService($odooConfig);

            $product = $productRepository->find($this->productId);
            if (!$product) {
                throw new Exception("Không tìm thấy sản phẩm ID {$this->productId}");
            }

            $data = $productDataMappingService->mapToOdooData($product);
            $values = $product->values;
            $commonValues = $values['common'] ?? [];
            $skuParent = $commonValues['sku_parent'] ?? $commonValues['sku'];

            if (!$skuParent) {
                throw new Exception("Không tìm thấy SKU cho sản phẩm ID {$this->productId}");
            }

            // Tìm hoặc tạo template
            $template = $odoo->findProductTemplateBySKU($skuParent);
            if (!$template) {
                $template = $odoo->createProductTemplate([
                    'name' => $data['name'],
                    'default_code' => $skuParent,
                    'active' => true
                ]);
                Log::info("[Odoo18 Job] Tạo template mới cho SKU: {$skuParent}");
            }

            $templateId = $template['id'] ?? null;
            if (!$templateId) {
                throw new Exception("Không lấy được templateId cho SKU {$skuParent}");
            }

            $ptaValueIds = [];
            $attributeLabelMap = [
                'size'  => 'Kích thước',
                'color' => 'Màu sắc',
                'brand' => 'Thương hiệu',
            ];

            $odoo->deleteTemplateAttributeLines($templateId);

            foreach ($attributeLabelMap as $attr => $labelInOdoo) {
                $rawValue = $commonValues[$attr] ?? null;
                if (!$rawValue) continue;

                $valueItems = is_array($rawValue) ? $rawValue : explode(',', (string)$rawValue);
                $valueItems = array_filter(array_map('trim', $valueItems));
                $labelsMap = $attributeLabelService->getLabels($attr, $valueItems, 'vi_VN');

                $attrId = $odoo->ensureAttribute($labelInOdoo);
                $valIds = [];
                foreach ($valueItems as $code) {
                    $labelVi = $labelsMap[$code] ?? $code;
                    $valId = $odoo->ensureAttributeValue($attrId, $labelVi);
                    $ptaValId = $odoo->findProductTemplateAttributeValue($templateId, $valId);
                    if ($ptaValId) $ptaValueIds[] = $ptaValId;
                    $valIds[] = $valId;
                }
                $odoo->ensureTemplateAttributeLine($templateId, $attrId, $valIds);
            }

            $odoo->generateVariants($templateId);

            if (method_exists($product, 'variants') && $product->variants) {
                foreach ($product->variants as $variant) {
                    $variantData = $productDataMappingService->mapToOdooData($variant);
                    $variantData['product_tmpl_id'] = $templateId;
                    $variantData['default_code'] = $variantData['default_code'] ?? $skuParent;
                    $variantData['product_template_attribute_value_ids'] = [[6, 0, $ptaValueIds]];

                    $existing = $odoo->findProductBySKU($variantData['default_code']);
                    if ($existing && isset($existing['id'])) {
                        $odoo->updateProduct($existing['id'], $variantData);
                    } else {
                        $odoo->createProduct($variantData);
                    }
                }
            }

            $updateTemplateFields = [
                'name' => $data['name'],
                'default_code' => $skuParent,
                'description' => $data['description'] ?? '',
                'list_price' => (float)($data['list_price'] ?? 0),
            ];
            if (!empty($data['image_1920'])) {
                $updateTemplateFields['image_1920'] = $data['image_1920'];
            }

            $odoo->updateProductTemplate($templateId, $updateTemplateFields);

            Log::info("[Odoo18 Job] Đã đồng bộ SKU {$skuParent} tới Odoo 18: " . ($odooConfig['url'] ?? ''));
            
        } catch (Exception $e) {
            Log::error("[Odoo18 Job] ❌ Lỗi đồng bộ sản phẩm ID {$this->productId}: " . $e->getMessage());
            
            // Dừng job ngay lập tức khi có lỗi
            $this->fail($e);
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(Exception $exception)
    {
        Log::error("[Odoo18 Job] Job failed cho sản phẩm ID {$this->productId}: " . $exception->getMessage());

    }
}
