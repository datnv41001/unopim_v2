<?php

namespace App\Services\ApifyServices;

use Illuminate\Support\Facades\Log;

class DynamicDomainService
{
    public function saveProductFromApify(array $data, $datasetUrl = null)
    {
        // Lấy url sản phẩm đầu tiên để detect domain
        $url = null;
        if (isset($data['url'])) {
            $url = $data['url'];
        } elseif (is_array($data) && isset($data[0]['url'])) {
            $url = $data[0]['url'];
        }
        if (!$url && !$datasetUrl)
            return;

        $domain = parse_url($url, PHP_URL_HOST);
        if (!$domain)
            return;

        if (strpos($domain, 'alibaba.com') !== false) {
            $shouldTranslate = config('apify.should_translate_alibaba');
            if ($shouldTranslate) {
                $translateApi = config('apify.translate_api_url');
                if (!$datasetUrl) {
                    Log::error('Missing datasetUrl for Alibaba translation');
                    return;
                }
                $translateResponse = \Illuminate\Support\Facades\Http::timeout(240)->retry(3, 1000)->post($translateApi, [
                    'url' => $datasetUrl,
                    'isTranslate' => true
                ]);
                if (!$translateResponse->ok()) {
                    Log::error('Cannot fetch translated data from API');
                    return;
                }
                $body = $translateResponse->json();
                $products = $body['data'] ?? [];
                if (!is_array($products)) {
                    Log::error('Invalid translated data');
                    return;
                }
                app(AlibabaService::class)->saveProductFromApify($products);
            } else {
                // Không dịch, truyền thẳng dữ liệu dataset vào AlibabaService
                if (!$datasetUrl) {
                    Log::error('Missing datasetUrl for Alibaba import');
                    return;
                }
                $datasetContent = @file_get_contents($datasetUrl);
                if ($datasetContent === false) {
                    Log::error('Cannot fetch dataset from URL');
                    return;
                }
                $products = json_decode($datasetContent, true);
                if (!is_array($products)) {
                    Log::error('Invalid dataset data');
                    return;
                }
                app(AlibabaService::class)->saveProductFromApify($products);
            }
        } elseif (
            strpos($domain, 'tongkhokeodan.com') !== false
        ) {
            app(TongKhoKeoDanService::class)->saveProductFromApify($data);
        } elseif (
            strpos($domain, 'ecobiglaziotile.com') !== false ||
            strpos($domain, 'mosaichouse.vn') !== false ||
            strpos($domain, 'grandceramics.vn') !== false ||
            strpos($domain, 'newlando.vn') !== false ||
            strpos($domain, 'hgcstone.vn') !== false ||
            strpos($domain, 'taiceravn.com') !== false ||
            strpos($domain, 'stark.com.vn') !== false ||
            strpos($domain, 'inax.com') !== false ||
            strpos($domain, 'inax.co.jp') !== false ||
            strpos($domain, 'inax.com.vn') !== false ||
            strpos($domain, 'inax.com.hk') !== false ||
            strpos($domain, 'vn.toto.com') !== false ||
            strpos($domain, 'innomat.vn') !== false ||
            strpos($domain, 'gachcaocapkhanhhuyen.com') !== false
        ) {
            app(ProductDefaultService::class)->saveProductFromApify($data);
        } elseif (strpos($domain, 'daisanhouse.vn') !== false) {
            app(DaisanhouseService::class)->saveProductFromApify($data);
        } else {
            // Các domain không được cấu hình sẽ chạy vào ProductDefaultService
            app(ProductDefaultService::class)->saveProductFromApify($data);
        }
    }
}
