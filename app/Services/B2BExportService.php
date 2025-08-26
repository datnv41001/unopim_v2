<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\Response;

class B2BExportService
{
    protected string $url;
    protected ?string $db;
    protected ?string $username;
    protected ?string $password;
    protected bool $verify;

    public function __construct()
    {
        // Đọc cấu hình từ .env (hoặc config)
        $this->url      = rtrim(env('B2B_URL', ''), '/');
        $this->db       = env('B2B_DB', null);
        $this->username = env('B2B_USERNAME', null);
        $this->password = env('B2B_PASSWORD', null);
        $this->verify   = filter_var(env('B2B_VERIFY', true), FILTER_VALIDATE_BOOLEAN);

        Log::info('B2BExportService init', [
            'url'      => $this->url,
            'db'       => $this->db,
            'username' => $this->username ? '[provided]' : '[null]',
            'password' => $this->password ? '[provided]' : '[null]',
            'verify'   => $this->verify,
        ]);

        // Kiểm tra cấu hình
        if (empty($this->url)) {
            Log::error('B2BExportService: B2B_URL không được cấu hình!');
        }
        if (empty($this->username) || empty($this->password)) {
            Log::warning('B2BExportService: B2B_USERNAME hoặc B2B_PASSWORD không được cấu hình - sẽ gọi API không có authentication');
        }
    }

    protected function client()
    {
        $client = Http::withHeaders([
            'Accept'       => 'application/json',
            'Content-Type' => 'application/json',
        ])->withOptions([
            'verify'          => $this->verify,
            'allow_redirects' => true,   // bắt redirect để không coi là thành công giả
            'http_errors'     => false,   // tự kiểm tra lỗi
            'timeout'         => 30,
        ]);

        if ($this->username && $this->password) {
            $client = $client->withBasicAuth($this->username, $this->password);
        }

        return $client;
    }

    /** 
     * Kiểm tra response JSON success: Content-Type là JSON & code==1 hoặc success==true
     * Xử lý cả trường hợp response có HTML warnings + JSON
     */
    protected function isJsonSuccess(Response $response, ?array &$payload = null): bool
{
    $body = (string) $response->body();

    // Nếu body chứa JSON ở cuối → lấy JSON từ ký tự { đầu tiên
    if (preg_match('/\{.*\}$/s', $body, $matches)) {
        $body = $matches[0];
    }

    $payload = json_decode($body, true);
    if (!is_array($payload)) {
        return false;
    }

    if (isset($payload['code']) && (int)$payload['code'] === 1) {
        return true;
    }
    if (isset($payload['success']) && (bool)$payload['success'] === true) {
        return true;
    }

    return false;
}


    /**
     * Gửi product sang B2B để tạo/cập nhật theo SKU.
     * Trả TRUE khi server trả JSON hợp lệ & thành công; ngược lại FALSE.
     */
    public function createOrUpdateProduct(array $productData): bool
    {
        $sku = (string)($productData['sku'] ?? '');
        if ($sku === '') {
            Log::error('B2B createOrUpdateProduct: thiếu SKU trong payload.', [
                'productData' => $productData,
            ]);
            return false;
        }

        // Validate và xử lý ảnh
        if (isset($productData['image'])) {
            $image = $productData['image'];
            
            // Log thông tin ảnh để debug
            Log::info('B2B image validation', [
                'sku' => $sku,
                'image' => $image,
                'image_type' => gettype($image),
                'image_length' => is_string($image) ? strlen($image) : null,
            ]);

            // Nếu ảnh là URL hợp lệ, giữ nguyên
            if (is_string($image) && filter_var($image, FILTER_VALIDATE_URL)) {
                Log::info('B2B image is valid URL', ['sku' => $sku, 'image' => $image]);
            }
            // Nếu ảnh là đường dẫn tương đối hoặc null, bỏ qua
            elseif (empty($image) || !is_string($image)) {
                Log::warning('B2B image is empty or invalid, removing from payload', [
                    'sku' => $sku,
                    'image' => $image,
                ]);
                unset($productData['image']);
            }
        }

        // Payload JSON gửi sang API import
        $payload = [
            'product' => $productData,
        ];
        // nếu muốn gửi kèm db (server có thể bỏ qua)
        if (!empty($this->db)) {
            $payload['db'] = $this->db;
        }

        try {
            // POST JSON
            Log::info('B2B create request', [
                'url'     => $this->url,
                'sku'     => $sku,
                'payload' => $payload,
                'headers' => [
                    'Accept'       => 'application/json',
                    'Content-Type' => 'application/json',
                ],
            ]);

            $response = $this->client()->post($this->url, $payload);

            $body = (string)$response->body();
            $status = $response->status();
            
            Log::info('B2B create response', [
                'status'  => $status,
                'headers' => $response->headers(),
                'body'    => $body, // Log toàn bộ body để debug
                'body_length' => strlen($body),
            ]);

            // Bắt các lỗi HTTP status
            if ($status >= 400) {
                Log::error('B2B HTTP error response', [
                    'status'  => $status,
                    'body'    => $body,
                    'headers' => $response->headers(),
                    'sku'     => $sku,
                ]);
                return false;
            }

            // Bắt các lỗi redirect
            if ($status >= 300 && $status < 400) {
                Log::error('B2B response is redirect (30x) -> fail.', [
                    'status'   => $status,
                    'location' => $response->header('Location'),
                    'body'     => $body,
                    'sku'      => $sku,
                ]);
                return false;
            }

            // Kiểm tra PHP errors nghiêm trọng (chỉ Fatal error và Parse error)
            if (stripos($body, 'Fatal error') !== false || 
                stripos($body, 'Parse error') !== false) {
                Log::error('B2B body chứa PHP fatal error -> fail.', [
                    'body' => $body,
                    'sku'  => $sku,
                ]);
                return false;
            }

            // Log warning về deprecated nhưng không fail
            if (stripos($body, 'Deprecated') !== false || 
                stripos($body, 'Warning') !== false) {
                Log::warning('B2B body chứa PHP warnings/deprecated (nhưng vẫn tiếp tục xử lý)', [
                    'body' => $body,
                    'sku'  => $sku,
                ]);
            }

            // Kiểm tra Content-Type
            $contentType = $response->header('Content-Type', '');
            Log::info('B2B response Content-Type', [
                'content_type' => $contentType,
                'is_json'      => stripos($contentType, 'json') !== false,
            ]);

            // Chỉ coi là thành công khi JSON hợp lệ & code==1/success==true
            $json = null;
            if ($this->isJsonSuccess($response, $json)) {
                Log::info('B2B createOrUpdateProduct success', [
                    'sku'    => $sku,
                    'status' => $status,
                    'json'   => $json,
                ]);
                return true;
            }

            Log::error('B2B JSON không báo success.', [
                'status'   => $status,
                'payload'  => $json,
                'body'     => $body,
                'sku'      => $sku,
                'content_type' => $contentType,
            ]);
            return false;
        } catch (\Throwable $e) {
            Log::error('Exception khi gọi API B2B: ' . $e->getMessage(), [
                'sku'      => $sku,
                'url'      => $this->url,
                'payload'  => $payload,
                'file'     => $e->getFile(),
                'line'     => $e->getLine(),
                'trace'    => $e->getTraceAsString(),
            ]);
            return false;
        }
    }
}
