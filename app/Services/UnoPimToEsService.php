<?php

namespace App\Services;

use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;


class UnoPimToEsService
{
    /**
     * Đọc DB theo lô, map → bulk-add.
     * @param bool $dry  true = chỉ map & ghi mẫu, KHÔNG POST
     * @return array     thống kê để in ra console
     */
    public function runFromDB(bool $dry = false): array
    {
        $stats = [
            'total'        => (int) Product::count(),
            'chunks'       => 0,
            'posted_items' => 0,
            'last_status'  => null,
            'last_body'    => null,
        ];

        info('SYNC DB -> ES: total products = ' . $stats['total']);

        if ($stats['total'] === 0) {
            // Có thể đang trỏ nhầm DB hoặc bảng rỗng
            return $stats;
        }

        $chunkSize = (int) config('services.bulk.chunk_size', 500);

        Product::query()
            ->orderBy('id')
            ->chunkById($chunkSize, function ($products) use (&$stats, $dry) {

                $stats['chunks']++;

                $ids = $products->pluck('id');
                info('CHUNK range id=' . $ids->min() . '..' . $ids->max() . ' size=' . $products->count());

                $payload = [];
                foreach ($products as $p) {
                    $payload[] = $this->mapProductRow($p);
                }

                // Lưu 1 mẫu payload lần đầu để tự soi
                static $dumped = false;
                if (!$dumped) {
                    Storage::put(
                        'bulk-sample.json',
                        json_encode(['bulk_data' => $payload], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    );
                    info('Saved sample payload to storage/app/bulk-sample.json');
                    $dumped = true;
                }

                if ($dry) {
                    info('DRY-RUN: prepared ' . count($payload) . ' items (not posted).');
                    return;
                }

                if (!empty($payload)) {
                    [$status, $body] = $this->sendBulk($payload);
                    $stats['posted_items'] += count($payload);
                    $stats['last_status'] = $status;
                    $stats['last_body']   = $body;
                }
            });

        info('UnoPimToEsService(DB): done.');
        return $stats;
    }

    /** Định dạng "DD-MM-YYYY HH:mm:ss" theo Asia/Bangkok */
    protected function bkTime(?Carbon $dt): string
    {
        $dt = $dt ?: now();
        return $dt->setTimezone('Asia/Bangkok')->format('d-m-Y H:i:s');
    }

    /** Biến path tương đối -> URL tuyệt đối (giữ nguyên nếu đã là URL) */
    protected function urlFromMedia($path): string
    {
        // Nếu là mảng, lấy trường 'url' hoặc rỗng
        if (is_array($path)) {
            $path = $path['url'] ?? '';
        }
        if (!$path) return '';
        if (Str::startsWith($path, ['http://', 'https://'])) return $path;

        $base = rtrim(config('services.media.base_url', ''), '/');
        return $base ? $base . '/' . ltrim($path, '/') : $path;
    }

    /** Helper lấy giá trị an toàn từ JSON */
    protected function v($arr, $key, $default = null)
    {
        return data_get($arr, $key, $default);
    }

    protected function makeDocId(?string $sku, string $from = 'daisanstore'): ?string
    {
        if (!$sku) return null;
        // Dùng nguyên sku nếu bạn muốn phân biệt HOA/thường; 
        // nếu không, slug để đồng nhất định dạng.
        return 'id:' . $from . ':' . $sku;
    }

    /** Map 1 dòng products -> đối tượng bulk_data */
    protected function mapProductRow(Product $p): array
    {
        // values có thể là chuỗi JSON hoặc mảng
        $v = $p->values ?? [];
        if (is_string($v)) {
            $decoded = json_decode($v, true);
            $v = is_array($decoded) ? $decoded : [];
        }

        // ---------- Lấy thông tin cơ bản ----------
        $nameRaw   = $this->v($v, 'channel_locale_specific.default.vi_VN.name', '');
        $title     = trim($nameRaw) !== '' ? $nameRaw : ($p->sku ?? '');
        $slug      = Str::slug($nameRaw);

        // Mô tả: description (text), content (HTML)
        $shortDescRaw = $this->v($v, 'channel_locale_specific.default.vi_VN.short_description', '');
        $longDescRaw  = $this->v($v, 'channel_locale_specific.default.vi_VN.description', '');
        $description  = trim(strip_tags(html_entity_decode($shortDescRaw ?? '', ENT_QUOTES, 'UTF-8')));  // text thuần
        $content      = html_entity_decode($longDescRaw ?? '', ENT_QUOTES, 'UTF-8');                     // giữ HTML

        // Giá
        $priceRaw = $this->v($v, 'channel_locale_specific.default.vi_VN.price.VND', null);
        $priceNum = is_numeric($priceRaw) ? (float) $priceRaw : null;
        $price    = ($priceNum !== null && $priceNum > 0) ? $priceNum : null;

        // Stock/thuộc tính khác
        $manageStock  = $this->v($v, 'channel_specific.default.manage_stock', 'false');
        $supplier     = $this->v($v, 'common.supplier', '');

        // Ảnh
        $imageMain = $this->urlFromMedia($this->v($v, 'common.image', ''));
        $mediaList = (array) $this->v($v, 'common.media', []);
        $mediaUrls = array_map(function ($m) {
            // Nếu $m là mảng, lấy trường 'url', nếu không thì giữ nguyên
            if (is_array($m)) {
                $m = $m['url'] ?? '';
            }
            return $this->urlFromMedia($m);
        }, $mediaList);

        $allImgs = $imageMain ? array_merge([$imageMain], $mediaUrls) : $mediaUrls;
        // chỉ giữ URL tuyệt đối http/https, bỏ trùng
        $allImgs = array_values(array_unique(array_filter($allImgs, fn($u) => is_string($u) && preg_match('#^https?://#i', $u))));
        $thumbnail = $allImgs[0] ?? '';
        $images    = $allImgs;

        // ---------- Xây URL sản phẩm theo yêu cầu ----------
        $urlKey = $this->v($v, 'common.url_key', '');
        $productBase = rtrim(env('PRODUCT_BASE_URL', 'https://daisanstore.com/products'), '/');

        $productUrl = $productBase . '/' . $slug;

        // ---------- Thuộc tính sản phẩm ----------
        $attributes = [
            'kich-thuoc'  => '',
            'mau-sac'     => '',
            'thuong-hieu' => $supplier,
            'xuat-xu'     => '',
            'xac-minh'    => ($manageStock === 'true') ? '1' : '0',
        ];

        // ---------- Thông tin page ----------
        $page = [
            'phone' => '',
            'name'  => $supplier ?: 'daisanstore.com',
            'icon'  => 'https://daisanstore.com/cdn/shop/files/800x800_1.png',
            'logo'  => 'https://daisanstore.com/cdn/shop/files/final_15.png',
            'key'   => (string) $p->id,
            'url'   => env('DEFAULT_WEBSITE', 'https://daisanstore.com'),
        ];

        $from = 'daisanstore'; // bạn đang set field 'from' như vậy
        $docId = $this->makeDocId($p->id ?? null, $from);

        // ---------- Trả về item đúng schema ----------
        return [
            'display_url'        => config('services.defaults.display_url', 'https://daisanstore.com'),
            'description'        => $description,
            'review_count'       => 0,
            'created_at'         => $this->bkTime($p->created_at),
            'videos'             => [],
            'type'               => ['product'],
            'title'              => $title,
            'publish_at'         => null,
            'content'            => $content,
            'updated_at'         => $this->bkTime($p->updated_at),
            'dynamic_attributes' => [],
            'price'              => $price,
            'review_score'       => null,
            'from'               => 'daisanstore',
            'categories'         => [],
            'slug'               => $slug,
            'website'            => config('services.defaults.website', 'https://daisanstore.com'),
            'thumbnail'          => $thumbnail,
            'images'             => $images,
            'url'                => $productUrl,
            'tags'               => [],
            'is_ads'             => 0,
            'locations'          => [],
            'attributes'         => $attributes,
            'position'           => [],
            'page'               => $page,
            'category_labels'    => [],
            'price_max'          => $price,
            'key'                => $docId,
        ];
    }

    /**
     * Gửi 1 lô lên endpoint bulk-add
     * @return array [statusCode, body]
     */
    public function sendBulk(array $items): array
    {
        $payload = ['bulk_data' => $items];

        $req = Http::asJson()->timeout(30);
        if ($token = env('BULK_ADD_TOKEN')) {
            $req = $req->withToken($token);
        }

        $url = env('BULK_ADD_URL');
        info('POSTing to ' . $url . ' with ' . count($items) . ' items...');

        $res = $req->retry(3, 500)->post($url, $payload);

        info('BULK STATUS: ' . $res->status());
        info('BULK BODY  : ' . $res->body());

        if ($res->failed()) {
            throw new \RuntimeException('Bulk add failed: ' . $res->status() . ' - ' . $res->body());
        }

        return [$res->status(), $res->body()];
    }

    public function buildBulkItem(\App\Models\Product $p): array
    {
        // mapProductRow là hàm bạn đang dùng để build payload
        $item = $this->mapProductRow($p);

        return $item;
    }
}
