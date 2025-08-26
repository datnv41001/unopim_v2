<?php

namespace App\Http\Controllers;

use App\Services\OdooRestService;
use App\Models\Product;
use Exception;
use GuzzleHttp\Client;
use App\Models\Log;

class OdooProductRestSyncController extends Controller
{
    protected $odoo;

    public function __construct(OdooRestService $odoo)
    {
        $this->odoo = $odoo;
    }

    /**
     * Hiển thị trang giao diện đồng bộ.
     */
    public function showPage()
    {
        return view('admin::odoo.sync');
    }

    /**
     * Xử lý yêu cầu AJAX đồng bộ.
     */
    public function handleSyncAction()
    {
        try {
            $result = $this->pushProductsToOdoo();
            return response()->json(['success' => true, 'data' => $result]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Đồng bộ sản phẩm từ bảng products sang Odoo.
     */
    private function pushProductsToOdoo()
    {
        $products = Product::all();
        $created = 0;
        $updated = 0;
        $errors = [];

        foreach ($products as $product) {

            try {
                $values = json_decode($product->values, true);
                $common = $values['common'] ?? [];
                $channelLocale = $values['channel_locale_specific']['default']['vi_VN'] ?? [];
                $channelSpecific = $values['channel_specific']['default'] ?? [];

                $data = [];

                // Cơ bản
                $data['name'] = $channelLocale['name'] ?? $common['sku'] ?? 'No Name';
                $data['default_code'] = $common['sku'] ?? null;
                $data['list_price'] = isset($channelLocale['price']['USD']) ? (float)$channelLocale['price']['USD'] : 0;
                $data['standard_price'] = isset($channelSpecific['cost']['USD']) ? (float)$channelSpecific['cost']['USD'] : 0;
                $data['description'] = $channelLocale['description'] ?? '';
                $data['active'] = true; // Luôn bật hoạt động khi sync mới
                $data['barcode'] = $common['sku'] ?? null;
                $data['qty_available'] = $common['product_number'] ?? 0;
                $data['allow_out_of_stock_order'] = true;

                $client = new Client([
                    'verify' => false,
                    'timeout' => 10,
                ]);

                $imagePath = $common['image'] ?? '';

                if (!empty($imagePath)) {
                    // Nếu là URL tuyệt đối (http hoặc https)
                    if (filter_var($imagePath, FILTER_VALIDATE_URL)) {
                        $imgUrl = $imagePath;
                    } else {
                        // Nếu chỉ là path nội bộ, ghép vào domain của bạn
                        $publicDomain = 'https://unopim.daisan.asia';
                        $imgUrl = rtrim($publicDomain, '/') . '/storage/' . ltrim($imagePath, '/');
                    }

                    // Lấy ảnh bằng Guzzle (dùng cho mọi trường hợp)
                    $client = new Client([
                        'verify' => false,
                        'timeout' => 10,
                    ]);

                    try {
                        $response = $client->get($imgUrl, [
                            'headers' => [
                                'User-Agent' => 'Mozilla/5.0'
                            ]
                        ]);
                        if ($response->getStatusCode() === 200) {
                            $imgContent = $response->getBody()->getContents();

                            // Check đúng là file ảnh không (phòng trường hợp trả về HTML lỗi)
                            if (function_exists('getimagesizefromstring') && getimagesizefromstring($imgContent) !== false) {
                                $data['image_1920'] = base64_encode($imgContent);
                            } else {
                                // Không phải file ảnh (log lỗi hoặc bỏ qua)
                                // file_put_contents('/tmp/debug_image_error.png', $imgContent); // Nếu muốn debug
                            }
                        }
                    } catch (\Exception $e) {
                        // Xử lý lỗi nếu muốn, ví dụ log lại url lỗi
                    }
                }

                $existingProduct = $this->odoo->findProductBySKU($product->sku);

                if ($existingProduct) {
                    // Cập nhật sản phẩm đã có
                    $this->odoo->updateProduct($existingProduct['id'], $data);
                    $updated++;
                    // Log thành công cập nhật
                    $this->logSync('Thành công', 'Cập nhật thành công sản phẩm ID ' . $product->id . ' (SKU: ' . $product->sku . ')');
                } else {
                    // Tạo mới nếu chưa có
                    $this->odoo->createProduct($data);
                    $created++;
                    // Log thành công tạo mới
                    $this->logSync('Thành công', 'Tạo mới thành công sản phẩm ID ' . $product->id . ' (SKU: ' . $product->sku . ')');
                }
            } catch (Exception $e) {
                $errors[] = "Lỗi sản phẩm ID " . ($product->id ?? 'N/A') . ': ' . $e->getMessage();
                // Log lỗi sản phẩm
                $this->logSync('Thất bại', 'Lỗi sản phẩm ID ' . ($product->id ?? 'N/A') . ' (SKU: ' . ($product->sku ?? 'N/A') . '): ' . $e->getMessage());
            }
        }
        return [
            'message' => 'Đồng bộ hoàn tất',
            'created' => $created,
            'updated' => $updated,
            'errors'  => $errors,
        ];
    }

    /**
     * Ghi log đồng bộ sản phẩm
     */
    private function logSync($trang_thai, $mo_ta)
    {
        Log::create([
            'ngay' => now(),
            'trang_thai' => $trang_thai,
            'mo_ta' => $mo_ta,
        ]);
    }

    /**
     * Hiển thị bảng logs đồng bộ sản phẩm
     */
    public function showLogs()
    {
        $logs = \App\Models\Log::orderBy('ngay', 'desc')->paginate(50);
        return view('admin::odoo.logs', compact('logs'));
    }
}
