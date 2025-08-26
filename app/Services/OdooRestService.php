<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class OdooRestService
{
    protected $url, $db, $username, $password, $uid = null;

    public function __construct($config = null)
    {
        if ($config) {
            $this->url = rtrim($config['url'], '/');
            $this->db = $config['db'];
            $this->username = $config['username'];
            $this->password = $config['password'];
        } else {
            $this->url = rtrim(config('odoo.url'), '/');
            $this->db = config('odoo.db');
            $this->username = config('odoo.username');
            $this->password = config('odoo.password');
        }
        
        // Đảm bảo sử dụng endpoint JSON-RPC
        $this->url = $this->buildRpcUrl($this->url);
    }

    protected function buildRpcUrl(string $baseUrl): string
    {
        $baseUrl = rtrim($baseUrl, '/');
        if (stripos($baseUrl, 'jsonrpc') !== false) {
            return $baseUrl;
        }
        return $baseUrl . '/jsonrpc';
    }

    protected function authenticate()
    {
        if ($this->uid !== null) {
            return $this->uid;
        }
        $jsonrpcData = [
            "jsonrpc" => "2.0",
            "method" => "call",
            "params" => [
                "service" => "common",
                "method" => "login",
                "args" => [
                    $this->db,
                    $this->username,
                    $this->password
                ]
            ],
            "id" => time()
        ];
        $response = Http::withHeaders(['Content-Type' => 'application/json'])
            ->timeout(30)
            ->post($this->url, $jsonrpcData);
        if ($response->successful()) {
            $this->uid = $response->json('result');
            return $this->uid;
        }
        $status = $response->status();
        throw new \Exception('Odoo Auth error (HTTP ' . $status . '): ' . $response->body());
    }

    /**
     * Gửi request JSON-RPC chung cho Odoo
     */
    protected function jsonRpcRequest(string $model, string $operation, array $args = [], array $fields = null)
    {
        $params = [
            $this->db,
            $this->authenticate(),
            $this->password,
            $model,
            $operation,
            $args
        ];
        if ($fields !== null) {
            $params[] = $fields;
        }
        $jsonrpcData = [
            "jsonrpc" => "2.0",
            "method" => "call",
            "params" => [
                "service" => "object",
                "method" => "execute_kw",
                "args" => $params
            ],
            "id" => time()
        ];
        $response = Http::withHeaders(['Content-Type' => 'application/json'])
            ->timeout(30)
            ->post($this->url, $jsonrpcData);
        if ($response->successful()) {
            return $response->json('result');
        }
        $status = $response->status();
        throw new \Exception('Odoo API error (HTTP ' . $status . '): ' . $response->body());
    }

    public function findProductBySKU($sku)
    {
        return $this->findProductByField('default_code', $sku);
    }

    protected function findProductByField($field, $value)
    {
        $result = $this->jsonRpcRequest(
            'product.product',
            'search_read',
            [[[$field, '=', $value]]],
            ["fields" => ["id", "name", "default_code", "list_price"]]
        );
        return $result[0] ?? null;
    }

    public function findProductTemplateAttributeValue($templateId, $valueId)
    {
        $result = $this->jsonRpcRequest(
            'product.template.attribute.value',
            'search_read',
            [[['product_tmpl_id', '=', $templateId], ['product_attribute_value_id', '=', $valueId]]],
            ["fields" => ["id"]]
        );
        return $result[0]['id'] ?? null;
    }

    public function createProduct($data = [])
    {
        return $this->jsonRpcRequest(
            'product.product',
            'create',
            [$data]
        );
    }

    public function updateProduct($id, $data = [])
    {
        return $this->jsonRpcRequest(
            'product.product',
            'write',
            [[$id], $data]
        );
    }

    public function findProductTemplateBySKU(string $sku): ?array
    {
        $result = $this->jsonRpcRequest(
            'product.template',
            'search_read',
            [[['default_code', '=', $sku]]],
            ["fields" => ["id", "name", "default_code"]]
        );
        return $result[0] ?? null;
    }

    public function createProductTemplate(array $data): array
    {

        $id = $this->jsonRpcRequest(
            'product.template',
            'create',
            [$data]
        );
        return ['id' => $id];
    }

    public function updateProductTemplate(int $templateId, array $data)
    {
        $result = $this->jsonRpcRequest('product.template', 'write', [[$templateId], $data]);

        return (bool) $result;
    }

    public function updateAttributeValueName(int $valueId, string $newName): void
    {
        $this->jsonRpcRequest(
            'product.attribute.value',
            'write',
            [[$valueId], ["name" => $newName]]
        );
    }

    public function ensureAttribute(string $name): int
    {
        $result = $this->jsonRpcRequest(
            'product.attribute',
            'search_read',
            [[['name', '=', $name]]],
            ["fields" => ["id"], "limit" => 1]
        );
        if (!empty($result)) {
            return $result[0]['id'];
        }
        // Create attribute
        return $this->jsonRpcRequest(
            'product.attribute',
            'create',
            [["name" => $name]]
        );
    }

    public function ensureAttributeValue(int $attributeId, string $valueName): int
    {
        $result = $this->jsonRpcRequest(
            'product.attribute.value',
            'search_read',
            [[['attribute_id', '=', $attributeId], ['name', 'ilike', $valueName]]],
            ["fields" => ["id", "name"], "limit" => 1]
        );
        if (!empty($result)) {
            $existing = $result[0];
            if (strcasecmp($existing['name'], $valueName) !== 0) {
                $this->updateAttributeValueName($existing['id'], $valueName);
            }
            return $existing['id'];
        }
        // Nếu chưa có, tạo mới
        return $this->jsonRpcRequest(
            'product.attribute.value',
            'create',
            [["name" => $valueName, "attribute_id" => $attributeId]]
        );
    }

    public function ensureTemplateAttributeLine(int $templateId, int $attributeId, array $valueIds): void
    {
        $result = $this->jsonRpcRequest(
            'product.template.attribute.line',
            'search_read',
            [[['product_tmpl_id', '=', $templateId], ['attribute_id', '=', $attributeId]]],
            ["fields" => ["id"], "limit" => 1]
        );
        if (!empty($result)) {
            return; // đã tồn tại
        }
        // Create template.attribute.line
        $this->jsonRpcRequest(
            'product.template.attribute.line',
            'create',
            [[
                "product_tmpl_id" => $templateId,
                "attribute_id" => $attributeId,
                "value_ids" => [[6, false, $valueIds]]
            ]]
        );
    }

    public function generateVariants($templateId)
    {
        return $this->jsonRpcRequest(
            'product.template',
            'generate_variant_ids',
            [[$templateId]]
        );
    }

    public function deleteTemplateAttributeLines($templateId)
    {
        $lines = $this->jsonRpcRequest(
            'product.template.attribute.line',
            'search_read',
            [[['product_tmpl_id', '=', $templateId]]],
            ['fields' => ['id']]
        );
        if (!empty($lines)) {
            $ids = array_column($lines, 'id');
            $this->jsonRpcRequest(
                'product.template.attribute.line',
                'unlink',
                [$ids]
            );
        }
    }

    public function syncProduct($product)
    {
        try {
            // Tìm sản phẩm theo SKU
            $odooProduct = $this->findProductBySKU($product->sku);

            // Sử dụng service để mapping dữ liệu
            $mappingService = new ProductDataMappingService();
            $data = $mappingService->mapToOdooData($product);

            if ($odooProduct) {
                $updateResult = $this->updateProduct($odooProduct['id'], $data);
                if ($updateResult) {
                    return ['action' => 'updated', 'id' => $odooProduct['id']];
                } else {
                    \Log::error("Odoo update failed for SKU: {$product->sku}");
                    return ['action' => 'update_failed', 'sku' => $product->sku];
                }
            } else {
                $id = $this->createProduct($data);
                if ($id) {
                    return ['action' => 'created', 'id' => $id];
                } else {
                    \Log::error("Odoo create failed for SKU: {$product->sku}");
                    return ['action' => 'create_failed', 'sku' => $product->sku];
                }
            }
        } catch (\Exception $e) {
            \Log::error("Odoo sync error for SKU: {$product->sku} - " . $e->getMessage());
            return ['action' => 'error', 'sku' => $product->sku, 'message' => $e->getMessage()];
        }
    }
}