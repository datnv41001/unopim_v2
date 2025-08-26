<?php
namespace Webkul\Admin\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Webkul\Product\Repositories\ProductRepository;
use Illuminate\Support\Str;
use App\Jobs\ExportProductToShopifyJob;
use Illuminate\Support\Facades\Auth;

class ShopifyExportController extends Controller
{

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        protected ProductRepository $productRepository,
    ) {}

    public function index()
    {
        return view('admin::shopify.export.manual');
    }

    public function export(Request $request)
    {

        $products =  $this->productRepository->all();
        foreach ($products as $product) {
            $values = $product->values;
            $localeValues = $values['channel_locale_specific']['default']['vi_VN'] ?? [];
            $commonValues = $values['common'] ?? [];
            $title = $localeValues['name'] ?? 'Default Product Name';
            $description = $localeValues['description'] ?? '';
            $price = $localeValues['price']['VND'] ?? '0.00';
            $sku = $commonValues['sku'] ?? ($product->sku ?? uniqid('SKU'));
            $quantity = $commonValues['quantity'] ?? 0;
            $imagePath = $localeValues['image']
                ?? $commonValues['image']
                ?? null;

            $fullImageUrl = null;

            if ($imagePath) {
                $fullImageUrl = str_starts_with($imagePath, 'http')
                    ? $imagePath
                    : 'https://s.alicdn.com/' . ltrim($imagePath, '/');
            }

            $payload = [
                'product' => [
                    'title' => $title,
                    'body_html' => $description,
                    'variants' => [
                        [
                            'price' => $price,
                            'sku' => $sku,
                            'inventory_management' => 'shopify',
                            'inventory_quantity' => $quantity,
                        ]
                        ],
                    'images' => $fullImageUrl ? [['src' => $fullImageUrl]] : [],        
                ]
            ];

            $response = Http::withHeaders([
                'X-Shopify-Access-Token' => env('SHOPIFY_ADMIN_TOKEN_DAISAN_STORE'),
            ])->post(env('SHOPIFY_URL_DAISAN_STORE') . '/admin/api/2024-07/products.json', $payload);

            // Ghi log
            if ($response->failed()) {
                logger()->error('Shopify export error:', [
                    'sku' => $sku,
                    'response' => $response->json()
                ]);
            } else {
                logger()->info('Shopify export success:', [
                    'sku' => $sku,
                    'response' => $response->json()
                ]);
            }
        }

        return redirect()->back()->with('success', 'Đã export xong sản phẩm!');
    }


    // public function bulkExport(Request $request)
    // {

    //        $shopKey = $request->input('value') // nếu dùng dropdown
    //           ?? $request->query('shop') // nếu gửi qua URL như /?shop=shop1
    //           ?? 'shop1';
    //     $username = Auth::user()?->name;
    //     $ids = $request->input('indices', []); // hoặc 'rows' nếu từ UnoPim

    //     if (empty($ids)) {
    //         return response()->json(['message' => 'Không có sản phẩm nào được chọn!'], 422);
    //     }

    //     // foreach ($ids as $productId) {
    //     //     // Gửi vào queue với delay 5s mỗi job để tránh vượt rate limit
    //     //     ExportProductToShopifyJob::dispatch($productId, $username)->delay(now()->addSeconds(5));
    //     // }

    //     foreach ($ids as $id) {
    //         ExportProductToShopifyJob::dispatch($id, $username, $shopKey)->delay(now()->addSeconds(5));
    //     }

    //     return response()->json([
    //         'message' => 'Đã gửi các sản phẩm vào hàng đợi để đồng bộ lên Shopify!',
    //         'count' => count($ids)
    //     ]);
    // }

    public function bulkExport(Request $request)
    {
        $ids = $request->input('indices', []);
        $shopKey = $request->input('shopKey'); // mặc định shop1
        $username = Auth::user()?->name;

        if (empty($ids)) {
            return response()->json(['message' => 'Không có sản phẩm nào được chọn!'], 422);
        }

        foreach ($ids as $productId) {
            ExportProductToShopifyJob::dispatch($productId, $username, $shopKey)->delay(now()->addSeconds(5));
        }

        return response()->json([
            'message' => "Đã gửi vào hàng đợi đồng bộ lên {$shopKey}!",
            'count' => count($ids)
        ]);
    }


}
