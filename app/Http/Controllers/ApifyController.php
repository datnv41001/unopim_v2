<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ApifyController extends Controller
{
    /**
     * Nhận sự kiện từ Apify và xử lý lưu sản phẩm
     */
    public function handleEvent(Request $request)
    {
        $eventType = $request->input('eventType');
        $allowedEventTypes = [
            'ACTOR.RUN.SUCCEEDED',
            'ACTOR.RUN.ABORTED',
            'ACTOR.RUN.TIMED_OUT',
        ];
        if (!in_array($eventType, $allowedEventTypes, true)) {
            return response()->json(['status' => 'error', 'message' => 'Event type not allowed'], 403);
        }

        $actorId = $request->input('eventData.actorId');
        $datasetId = $request->input('resource.defaultDatasetId');
        if (!$datasetId) {
            return response()->json(['status' => 'error', 'message' => 'Missing dataset id'], 400);
        }

        // Map actorId => service class
        $actorServiceMap = config('apify.actor_service_map', []);

        if (!isset($actorServiceMap[$actorId])) {
            return response()->json(['status' => 'error', 'message' => 'Unknown actorId'], 400);
        }

        $serviceClass = $actorServiceMap[$actorId];
        $service = app($serviceClass);

        // Lấy config từ file config/apify.php
        $baseDatasetUrl = rtrim(config('apify.base_url_dataset'), '/');
        $translateApi = config('apify.translate_api_url');
        $apiKey = config('apify.api_key');

        $url = "$baseDatasetUrl/{$datasetId}/items?clean=true&format=json";

        if ($serviceClass === \App\Services\ApifyServices\AlibabaService::class) {
            $shouldTranslate = config('apify.should_translate_alibaba');
            if ($shouldTranslate) {
                // Gọi API dịch, truyền url dataset Apify vào
                $translateResponse = \Illuminate\Support\Facades\Http::post($translateApi, [
                    'url' => $url,
                    'isTranslate' => true
                ]);
                if (!$translateResponse->ok()) {
                    return response()->json(['status' => 'error', 'message' => 'Cannot fetch translated data'], 500);
                }
                $body = $translateResponse->json();
                $products = $body['data'] ?? [];
                if (!is_array($products)) {
                    return response()->json(['status' => 'error', 'message' => 'Invalid translated data'], 500);
                }
            } else {
                // Không dịch, lấy dữ liệu dataset và truyền thẳng vào service
                $datasetContent = @file_get_contents($url);
                if ($datasetContent === false) {
                    return response()->json(['status' => 'error', 'message' => 'Cannot fetch dataset from URL'], 500);
                }
                $products = json_decode($datasetContent, true);
                if (!is_array($products)) {
                    return response()->json(['status' => 'error', 'message' => 'Invalid dataset data'], 500);
                }
            }
        } else if ($serviceClass === \App\Services\ApifyServices\DynamicDomainService::class) {
            // Lấy data gốc từ Apify
            $response = \Illuminate\Support\Facades\Http::withToken($apiKey)->get($url);
            if (!$response->ok()) {
                return response()->json(['status' => 'error', 'message' => 'Cannot fetch Apify dataset'], 500);
            }
            $products = $response->json();
            if (!is_array($products)) {
                return response()->json(['status' => 'error', 'message' => 'Invalid Apify data'], 500);
            }
            $service->saveProductFromApify($products, $url);
            return response()->json(['status' => 'success']);
        } else {
            // Inax hoặc các service khác: lấy data gốc từ Apify
            $response = \Illuminate\Support\Facades\Http::withToken($apiKey)->get($url);
            if (!$response->ok()) {
                return response()->json(['status' => 'error', 'message' => 'Cannot fetch Apify dataset'], 500);
            }
            $products = $response->json();
            if (!is_array($products)) {
                return response()->json(['status' => 'error', 'message' => 'Invalid Apify data'], 500);
            }
        }

        $service->saveProductFromApify($products);

        return response()->json(['status' => 'success']);
    }
}
