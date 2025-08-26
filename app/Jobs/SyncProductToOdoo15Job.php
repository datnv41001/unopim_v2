<?php

namespace App\Jobs;

use App\Services\OdooRestService;
use App\Services\ProductDataMappingService;
use App\Services\AttributeLabelService;
use Webkul\Product\Repositories\ProductRepository;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncProductToOdoo15Job implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected int $productId;
    protected string $serverKey;

    public function __construct(int $productId, string $serverKey)
    {
        $this->productId = $productId;
        $this->serverKey = $serverKey;
    }

    public function handle(
        ProductRepository $productRepository,
        ProductDataMappingService $productDataMappingService,
        AttributeLabelService $attributeLabelService
    ) {
        $odooServers = config('odoo.odoo15_servers');
        $odooConfig = $odooServers[$this->serverKey] ?? null;
        if (!$odooConfig) {
            Log::error("Odoo15: Không tìm thấy cấu hình cho server: {$this->serverKey}");
            return;
        }

        $odoo = new OdooRestService($odooConfig);
        $product = $productRepository->find($this->productId);
        if (!$product) {
            Log::error("Odoo15: Không tìm thấy sản phẩm ID {$this->productId}");
            return;
        }

        $data = $productDataMappingService->mapToOdooData($product);
        $values = $product->values;
        $commonValues = $values['common'] ?? [];
        $skuParent = $commonValues['sku_parent'] ?? $commonValues['sku'];

        if (!$skuParent) {
            Log::error("Odoo15: Sản phẩm ID {$this->productId} không có SKU");
            return;
        }

        try {
            Log::info("Queue Odoo15 [{$odooConfig['url']}] → SKU: $skuParent");

            $template = $odoo->findProductTemplateBySKU($skuParent);
            if (!$template) {
                $template = $odoo->createProductTemplate([
                    'name' => $data['name'],
                    'default_code' => $skuParent,
                    'active' => true
                ]);
            }
            $templateId = $template['id'] ?? null;
            if (!$templateId) return;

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

                $valueItems = is_array($rawValue) ? $rawValue : explode(',', (string) $rawValue);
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

            Log::info("✅ Queue Odoo15 đã đồng bộ SKU $skuParent");

        } catch (\Exception $e) {
            Log::error("❌ Queue Odoo15 lỗi SKU $skuParent: " . $e->getMessage());
        }
    }
}
