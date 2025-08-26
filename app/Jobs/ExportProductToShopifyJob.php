<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Webkul\Product\Repositories\ProductRepository;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;

class ExportProductToShopifyJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

     protected $productId;
     protected $username;
     protected $shopKey;

    /**
     * Create a new job instance.
     */
    public function __construct($productId, $username, $shopKey = 'shop1')
    {
        $this->productId = $productId;
        $this->username = $username;
        $this->shopKey = $shopKey;
    }

    /**
     * Execute the job.
     */
    // public function handle(ProductRepository $productRepository): void
    // {
    //     $config = $this->resolveShopifyConfig($this->shopKey);
    //     $product = $productRepository->find($this->productId);

    //     if (!$product) return;

    //     // $shopUrl = env('SHOPIFY_URL');
    //     // $shopifyToken = env('SHOPIFY_ADMIN_TOKEN');
    //     $shopUrl = $config['url'];
    //     $shopifyToken = $config['token'];

    //     $values = $product->values;
    //     $localeValues = $values['channel_locale_specific']['default']['vi_VN'] ?? [];
    //     $commonValues = $values['common'] ?? [];

    //     $title = $localeValues['name'] ?? 'Default Product Name';
    //     $description = $localeValues['description'] ?? '';
    //     $price = $localeValues['price']['VND'] ?? '0.00';
    //     $sku = $commonValues['sku'] ?? ($product->sku ?? uniqid('SKU'));
    //     $quantity = $commonValues['quantity'] ?? 0;
    //     $imagePath = $localeValues['image'] ?? $commonValues['image'] ?? null;
    //     $color = $commonValues['color'] ?? null;
    //     $media = $localeValues['media'] ?? $commonValues['media'] ?? null;

    //     // $fullImageUrl = $this->resolveImageUrl($imagePath);

    //     // $fullMediaUrl = $this->resolveImageUrl($media);
    //     //  logger()->info( $sku);

    //     $imageUrls = $this->resolveImageUrls($imagePath);  // Ảnh đại diện
    //     $mediaUrls = $this->resolveImageUrls($media); 

    //     $allImageUrls = array_unique(array_merge($imageUrls, $mediaUrls));
    //     // --- Check SKU tồn tại bằng GraphQL ---
    //     $graphqlQuery = <<<GQL
    //     {
    //         products(first: 1, query: "sku:$sku") {
    //             edges {
    //                 node {
    //                     id
    //                     title
    //                     variants(first: 1) {
    //                         edges {
    //                             node {
    //                                 id
    //                                 sku
    //                             }
    //                         }
    //                     }
    //                 }
    //             }
    //         }
    //     }
    //     GQL;

    //     $searchResponse = Http::withHeaders([
    //         'X-Shopify-Access-Token' => $shopifyToken,
    //         'Content-Type' => 'application/json',
    //     ])->post("$shopUrl/admin/api/2024-07/graphql.json", [
    //         'query' => $graphqlQuery,
    //     ]);

    //     $foundProduct = null;
        
    //     if ($searchResponse->successful()) {
    //         $edges = $searchResponse->json()['data']['products']['edges'] ?? [];
    //          logger()->info($edges);
    //         if (!empty($edges)) {
    //             $node = $edges[0]['node'] ?? null;
    //             $foundProduct = $node
    //                 ? ['id' => Str::afterLast($node['id'], '/')]
    //                 : null;
    //         }
    //     }

    //     $payload = [
    //         'product' => [
    //             'title' => $title,
    //             'body_html' => $description,
    //             'options' => [[
    //                 'name' => 'Color',
    //                 'position' => 1,
    //                 'values' => [$color]
    //             ]],
    //             'variants' => [[
    //                 'price' => $price,
    //                 'sku' => $sku,
    //                 'option1' => $color,
    //                 'inventory_management' => 'shopify',
    //                 'inventory_quantity' => $quantity,
    //             ]],
    //             // 'images' => $fullImageUrl ? [['src' => $fullImageUrl]] : [],
    //             // 'images' => $fullMediaUrl ? [['src' => $fullMediaUrl]] : [],
    //             'images' => array_map(fn($url) => ['src' => $url], $allImageUrls),

    //         ]
    //     ];

    //     if ($foundProduct) {

    //          logger()->info( $foundProduct);
    //         $productId = $foundProduct['id'];
    //          logger()->info( $productId);
    //         $response = Http::withHeaders([
    //             'X-Shopify-Access-Token' => $shopifyToken,
    //         ])->put("$shopUrl/admin/api/2024-07/products/{$productId}.json", $payload);

    //         if ($response->successful()) {
    //             logger()->info('Updated Shopify product', ['sku' => $sku]);

    //             // ✅ Cập nhật trạng thái đồng bộ thành công
    //             $values = $product->values;
    //             // $values['common']['sync_shopify_status'] = 'Đã đồng bộ lúc ' . now()->toDateTimeString();
    //             $values['common']['sync_shopify_status'] = 'Đã đồng bộ thành công vào ' . $this->shopKey . ' lúc ' . now()->toDateTimeString() . ' bởi ' . $this->username;
    //             $product->values = $values;
    //             $product->save();

    //         } else {
    //             logger()->error('Cập nhật sản phẩm Shopify thất bại', [
    //                 'sku' => $sku,
    //                 'response' => $response->body(),
    //             ]);

    //             // ✅ Ghi trạng thái lỗi
    //             // $product->values['common']['sync_shopify_status'] = 'Lỗi cập nhật Shopify lúc ' . now()->toDateTimeString();
    //             $values['common']['sync_shopify_status'] = 'Đã đồng bộ thất bại vào ' . $this->shopKey . ' lúc ' . now()->toDateTimeString() . ' bởi ' . $this->username;
    //             $product->save();
    //         }
    //     } else {
    //         $response = Http::withHeaders([
    //             'X-Shopify-Access-Token' => $shopifyToken,
    //         ])->post("$shopUrl/admin/api/2024-07/products.json", $payload);

    //         if ($response->successful()) {
    //             logger()->info('Created Shopify product', ['sku' => $sku]);

    //             // ✅ Cập nhật trạng thái đồng bộ thành công
    //         $values = $product->values;
    //         // $values['common']['sync_shopify_status'] = 'Đã đồng bộ lúc ' . now()->toDateTimeString();
    //         $values['common']['sync_shopify_status'] = 'Đã đồng bộ thành công vào ' . $this->shopKey . ' lúc ' . now()->toDateTimeString() . ' bởi ' . $this->username;
    //         $product->values = $values;
    //         $product->save();           // lưu lại
    //         } else {
    //             logger()->error('Tạo sản phẩm Shopify thất bại', [
    //                 'sku' => $sku,
    //                 'response' => $response->body(),
    //             ]);

    //             // ✅ Ghi trạng thái lỗi
    //             // $product->values['common']['sync_shopify_status'] = 'Lỗi tạo sản phẩm Shopify lúc ' . now()->toDateTimeString();
    //             $values['common']['sync_shopify_status'] = 'Đã đồng bộ thất bại vào ' . $this->shopKey . ' lúc ' . now()->toDateTimeString() . ' bởi ' . $this->username;
    //             $product->save();
    //         }
    //     }

    //     // if ($foundProduct) {
    //     //     $productId = $foundProduct['id'];
    //     //     $response = Http::withHeaders([
    //     //         'X-Shopify-Access-Token' => $shopifyToken,
    //     //     ])->put("$shopUrl/admin/api/2024-07/products/{$productId}.json", $payload);

    //     //     logger()->info('Updated Shopify product', ['sku' => $sku]);
    //     // } else {
    //     //     $response = Http::withHeaders([
    //     //         'X-Shopify-Access-Token' => $shopifyToken,
    //     //     ])->post("$shopUrl/admin/api/2024-07/products.json", $payload);

    //     //     logger()->info('Created Shopify product', ['sku' => $sku]);
    //     // }
    // }

    // protected function resolveImageUrl($imagePath): ?string
    //     {
    //         if (!$imagePath) {
    //             return null;
    //         }

    //         // Nếu là mảng → lấy phần tử đầu tiên
    //         if (is_array($imagePath)) {
    //             $imagePath = $imagePath[0] ?? null;
    //         }

    //         if (!is_string($imagePath)) {
    //             return null;
    //         }

    //         if (str_starts_with($imagePath, 'http')) {
    //             return $imagePath;
    //         }

    //         // Nếu là đường dẫn nội bộ → ghép APP_URL
    //         return rtrim(env('APP_URL'), '/') . '/storage/' . ltrim($imagePath, '/');
    //     }

    // protected function resolveImageUrls($imagePaths): array
    // {
    //     $urls = [];
    //     if (!$imagePaths) return $urls;

    //     if (is_array($imagePaths)) {
    //         foreach ($imagePaths as $item) {
    //             $url = $this->resolveImageUrl($item);
    //             if ($url) $urls[] = $url;
    //         }
    //     } else {
    //         $url = $this->resolveImageUrl($imagePaths);
    //         if ($url) $urls[] = $url;
    //     }
    //     return $urls;
    // }

        public function handle(ProductRepository $productRepository): void
    {
        // 1. Lấy parent & toàn bộ variants cùng nhóm
        [$parent, $variants] = $this->getParentAndVariants($this->productId, $productRepository);
        if (!$parent) return;

        // 2. Build payload chuẩn Shopify
        $payload = $this->buildShopifyPayload($parent, $variants);

        // logger()->info('2', ['payload' => $payload]);

        // 3. Gửi lên Shopify
        $config = $this->resolveShopifyConfig($this->shopKey);
        $shopUrl = $config['url'];
        $shopifyToken = $config['token'];

        $values = is_array($parent->values) ? $parent->values : (array)$parent->values;
        $sku = $values['common']['sku'] ?? $parent->sku ?? null;

        $graphqlQuery = <<<GQL
        {
            products(first: 1, query: "sku:$sku") {
                edges {
                    node {
                        id
                        title
                        variants(first: 1) {
                            edges {
                                node {
                                    id
                                    sku
                                }
                            }
                        }
                    }
                }
            }
        }
        GQL;

        $searchResponse = Http::withHeaders([
            'X-Shopify-Access-Token' => $shopifyToken,
            'Content-Type' => 'application/json',
        ])->post("$shopUrl/admin/api/2024-07/graphql.json", [
            'query' => $graphqlQuery,
        ]);

        $shopifyProductId = null;
        
        if ($searchResponse->successful()) {
            $edges = $searchResponse->json()['data']['products']['edges'] ?? [];
            if (!empty($edges)) {
                $node = $edges[0]['node'] ?? null;
                $shopifyProductId = $node
                    ? ['id' => Str::afterLast($node['id'], '/')]
                    : null;
            }
        }
        if ($shopifyProductId) {
            // Nếu tồn tại → cập nhật (PUT)
             $productId = $shopifyProductId['id'];
            $response = Http::withHeaders([
                'X-Shopify-Access-Token' => $shopifyToken,
                'Content-Type' => 'application/json',
            ])->put("$shopUrl/admin/api/2024-07/products/{$productId}.json", $payload);
        } else {
            // Nếu chưa có → tạo mới (POST)
            $response = Http::withHeaders([
                'X-Shopify-Access-Token' => $shopifyToken,
                'Content-Type' => 'application/json',
            ])->post("$shopUrl/admin/api/2024-07/products.json", $payload);
        }

        // 4. Log trạng thái đồng bộ
        if ($response->successful()) {
            logger()->info('Đồng bộ sản phẩm Shopify thành công', [
                'product_id' => $parent->id,
                'shop' => $this->shopKey,
                'user' => $this->username
            ]);
            // Cập nhật trạng thái sync cho từng variant (nếu cần)
            foreach ($variants as $variant) {
                $values = $variant->values;
                $values['common']['sync_shopify_status'] = 'Đồng bộ thành công vào ' . $this->shopKey . ' lúc ' . now()->toDateTimeString() . ' bởi ' . $this->username;
                $variant->values = $values;
                $variant->save();
            }
            // Với parent (nếu parent cũng là 1 product có variant riêng)
            $values = $parent->values;
            $values['common']['sync_shopify_status'] = 'Đồng bộ thành công vào ' . $this->shopKey . ' lúc ' . now()->toDateTimeString() . ' bởi ' . $this->username;
            $parent->values = $values;
            $parent->save();
        } else {
            logger()->error('Đồng bộ sản phẩm Shopify thất bại', [
                'product_id' => $parent->id,
                'shop' => $this->shopKey,
                'user' => $this->username,
                'response' => $response->body()
            ]);
        }
    }

    // =============== Helper functions ====================

    /**
     * Tìm parent và danh sách tất cả variants (bao gồm cả parent nếu là variant chính)
     */
    protected function getParentAndVariants($productId, $productRepository)
    {
        $product = $productRepository->find($productId);
        if (!$product) return [null, []];

        // Nếu là sản phẩm cha
        if (empty($product->parent_id)) {
            $parent = $product;
        } else {
            $parent = $productRepository->find($product->parent_id);
        }

        // Lấy tất cả con (biến thể) có parent_id = $parent->id
        $variants = $productRepository->findWhere(['parent_id' => $parent->id]);

        // Thêm parent vào đầu danh sách variants để đồng bộ lên Shopify (nếu muốn)
        // array_unshift($variants, $parent);
        $variants = $variants->prepend($parent);

        return [$parent, $variants];
    }

    /**
     * Build payload chuẩn Shopify: 1 product, nhiều variants
     */
    protected function buildShopifyPayload($parent, $variants)
    {
        logger()->info('11');
        $parentValues = $parent->values;
        $locale = 'vi_VN'; // Bạn có thể cho biến động nếu cần
        $title = $parentValues['channel_locale_specific']['default'][$locale]['name'] ?? 'Product name';
        $description = $parentValues['channel_locale_specific']['default'][$locale]['description'] ?? '';
        // $supplier = $parentValues['common']['supplier'] ?? null;
        $allowedSuppliers = [
            'Gạch Cao Cấp Khánh Huyền',
            'TOTO',
            'Innomat',
            'tongkhokeodan',
            'DAISANB2B',
            'DaisanHouse',
            'Lecaophattiles',
            'Ecobiglaziotile',
            'Mosaichouse',
            'Taiceravn',
            'Công ty Viettrade Asia ( XNK)',
            'Stark',
            'Khánh Lâm',
            'HGC Stone',
            'GrandCeramics',
            'INAX',
            'Newlando',
            'CÔNG TY CỔ PHẦN ECOBIG',
            '1.Công ty cổ phần Ecobig- HCM',
            'Công ty cổ phần Ecobig HN (PPHN)',
            'Công ty Viettrade Asia (XNK)',
            'CN Đại Sàn HCM- Medici',
            '1.Công ty TNHH Mosaic House',
            'Chi nhánh Đại Sàn HCM- Medici',
            '1.Công ty Ánh Dương- Tân Phú',
            'CN Đại Sàn Hà Nội',
            'Công ty Minh An - Q7',
            'Công ty TNHH Mosaic House( HPR)',
            'ECO BIG',
            'THIEN QUANG SMART TOOLS AND EQUIPMENT COMPANY LIMITED',
            'Anh Huỳnh ITO - HYTO',
            'Chi nhánh Đại Sàn- Medici',
            'CMC JOINT STOCK COMPANY',
            'Công ty cổ phần Ecobig HCM (PPHN)',
            'Cửa hàng Kim Dung - Bình Chánh',
            'Cửa hàng Quang Bình Đức - Thủ Đức',
            'Cửa hàng Thành Lợi - Gò Vấp',
            'Daisan house HN (DSH HN)',
            'Daisan tiles',
            'Daisantiles HCM',
            'Gạch Ấn Độ Homepiness',
            'Hồng Apollo',
            'Khánh Huyền Long Biên',
            'Thu Hiền Ceramic',
            'Vĩnh Hoạt',
            'Đại Sàn PP HN',
            'Đại Sàn-HCM',
        ];

        $supplier = in_array($parentValues['common']['supplier'], $allowedSuppliers)
            ? $parentValues['common']['supplier']
            : 'Daisan Depot';

        // Build variants array
        $variantPayloads = [];
        $optionValues = [];

        foreach ($variants as $variant) {
            $values = $variant->values;
            $localeValues = $values['channel_locale_specific']['default'][$locale] ?? [];
            $commonValues = $values['common'] ?? [];
            $color = $commonValues['color'] ?? 'Default';
            $price = $localeValues['price']['VND'] ?? '0.00';
            $sku = $commonValues['sku'] ?? $variant->sku ?? uniqid('SKU');
            // $quantity = $commonValues['inventory_quantity'] ?? 0;
            
            if ($variant->type === 'simple' && empty($color) && $variant->parent_id != null) {
            continue;
        }
            // if (empty($color)) continue;

            $variantPayloads[] = [
                'price' => $price,
                'sku' => $sku,
                'option1' => $color,
                'inventory_management' => 'shopify',
                // 'inventory_quantity' => $quantity,
            ];
            if ($color) $optionValues[] = $color;
        }

        // Shopify yêu cầu phải có options nếu có variants
        $options = [
            [
                'name' => 'Color',
                'position' => 1,
                'values' => array_values(array_unique($optionValues))
            ]
        ];

        // Build images (tuỳ cấu trúc, ở đây mình gộp hết ảnh của các variant)
        $allImages = [];
        foreach ($variants as $variant) {
            $values = $variant->values;
            $localeValues = $values['channel_locale_specific']['default'][$locale] ?? [];
            $commonValues = $values['common'] ?? [];
            $imagePath = $localeValues['image'] ?? $commonValues['image'] ?? null;
            $media = $localeValues['media'] ?? $commonValues['media'] ?? null;

            $imageUrls = $this->resolveImageUrls($imagePath);
            $mediaUrls = $this->resolveImageUrls($media);

            $allImages = array_merge($allImages, $imageUrls, $mediaUrls);
        }
        $allImages = array_unique($allImages);
        $images = array_map(fn($url) => ['src' => $url], $allImages);

        return [
            'product' => [
                'title' => $title,
                'vendor' => $supplier,
                'body_html' => $description,
                'options' => $options,
                'variants' => $variantPayloads,
                'images' => $images,
            ]
        ];
    }

    // Hàm build url ảnh, như code gốc của bạn
    protected function resolveImageUrl($imagePath): ?string
    {
        if (!$imagePath) return null;
        if (is_array($imagePath)) $imagePath = $imagePath[0] ?? null;
        if (!is_string($imagePath)) return null;
        if (str_starts_with($imagePath, 'http')) return $imagePath;
        return rtrim(env('APP_URL'), '/') . '/storage/' . ltrim($imagePath, '/');
    }
    
    protected function resolveImageUrls($imagePaths): array
    {
        $urls = [];
        if (!$imagePaths) return $urls;
        if (is_array($imagePaths)) {
            foreach ($imagePaths as $item) {
                $url = $this->resolveImageUrl($item);
                if ($url) $urls[] = $url;
            }
        } else {
            $url = $this->resolveImageUrl($imagePaths);
            if ($url) $urls[] = $url;
        }
        return $urls;
    }


    protected function resolveShopifyConfig($shopKey): array
    {
        $shops = [
            'DaisanStore' => [
                'url'   => env('SHOPIFY_URL_DAISAN_STORE'),
                'token' => env('SHOPIFY_ADMIN_TOKEN_DAISAN_STORE'),
            ],
            'DaisanTile' => [
                'url'   => env('SHOPIFY_URL_DAISAN_TILE'),
                'token' => env('SHOPIFY_ADMIN_TOKEN_DAISAN_TILE'),
            ],
        ];

        return $shops[$shopKey] ?? $shops['shop1'];
    }

}
