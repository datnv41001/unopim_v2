<?php

namespace App\Http\Controllers\Attributes;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;

use Illuminate\Support\Facades\Event;

use App\Http\Controllers\Controller as BaseController;
use App\DataGrids\SupplierDataGrid;

use Webkul\Core\Facades\ElasticSearch;
use Webkul\Product\Models\Product;

use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Product\Repositories\ProductRepository;

class SupplierController extends BaseController
{
    /**
     * @var \Webkul\Attribute\Repositories\AttributeRepository
     */
    protected $attributeRepository;

    /**
     * Create a new controller instance.
     *
     * @param  \Webkul\Attribute\Repositories\AttributeRepository  $attributeRepository
     * @return void
     */
    public function __construct(AttributeRepository $attributeRepository)
    {
        $this->attributeRepository = $attributeRepository;
    }

    public function index() {
        if (request()->ajax()) {
            return app(SupplierDataGrid::class)->toJson();
        }
        return view('admin::attributes.suppliers.index');
    }

    public function edit(string $key) {
        return view('admin::attributes.suppliers.edit', compact('key'));
    }

    /**
     * Xóa các sản phẩm của nhà cung cấp
     *
     * @param  string  $key
     * @return \Illuminate\Http\JsonResponse
     */
    public function delete(string $key): JsonResponse
    {
        // Kiểm tra xem Elasticsearch có được bật không
        if (!config('elasticsearch.enabled')) {
            return new JsonResponse(['message' => 'Elasticsearch không được bật.'], 503); // Service Unavailable
        }

        // 1. Dùng Elasticsearch tìm tất cả sản phẩm với supplier = id
        $productIndexName = strtolower(config('elasticsearch.prefix').'_products');
        $supplierAttrCode = 'supplier'; // mã thuộc tính nhà cung cấp
        $defaultLang = 'vi_VN'; // ngôn ngữ mặc định

        $attribute = $this->attributeRepository->findOneWhere(['code' => $supplierAttrCode]);

        if (!$attribute) {
            return new JsonResponse(['message' => 'Thuộc tính nhà cung cấp không tìm thấy.'], 404); // Trả về lỗi 404
        }

        $attrPath = 'values.common.'.$supplierAttrCode.'-text';
        if ($attribute->value_per_channel) {
            // Xác định attrPath dựa trên value_per_channel và locale
            $attrPath = 'values.channel_locale_specific.default.'.$defaultLang.'.'.$supplierAttrCode.'-text';
        }

        $queryBody = [
            'query' => [
                'term' => [
                    $attrPath.'.keyword' => $key
                ]
            ],
            'size' => 10000 // Giới hạn số lượng kết quả trả về
        ];

        try {
            $response = Elasticsearch::search([
                'index' => $productIndexName,
                'body' => $queryBody
            ]);

            $productIds = [];
            foreach (($response['hits']['hits']?? []) as $hit) {
                $productIds[] = $hit['_id']; // Lấy ID của sản phẩm từ Elasticsearch
            }

            // 2. Xóa tất cả sản phẩm của nhà bán này
            $productRepository = app(ProductRepository::class);

            foreach ($productIds as $productId) {
                $product = $productRepository->find($productId);
                if (isset($product)) {
                    Event::dispatch('catalog.product.delete.before', $productId);
                    $productRepository->delete($productId);
                    Event::dispatch('catalog.product.delete.after', $productId);
                }
            }

            // Xóa nhà cung cấp chính nếu cần
            // (Xóa nhà cung cấp từ bảng `attributes` tại đây nếu muốn)

            return new JsonResponse(['message' => 'Đã xóa nhà cung cấp và các sản phẩm.']);
        } catch (\Exception $e) {
            // Trả về lỗi 500 với thông báo lỗi
            return new JsonResponse(['message' => 'Đã xảy ra lỗi khi xóa nhà cung cấp: ' . $e->getMessage()], 500);
        }
    }
}