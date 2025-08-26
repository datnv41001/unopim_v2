<?php

return [
        // Base URL cho Apify
        'base_url' => env('APIFY_BASE_URL', 'https://api.apify.com/v2/acts/'),
        // Các mã act dùng cho Apify
        'acts' => [
                'alibaba' => env('APIFY_ALIBABA_ACT', 'mYHuPpPxtl0StcH9o'),
                'inax' => env('APIFY_INAX_ACT', 'n2w9LhCpHQBAkxWAE'),
        ],
        // Map actorId => service class để xử lý dữ liệu Apify trả về
        'actor_service_map' => [
                // Alibaba
                'mYHuPpPxtl0StcH9o' => \App\Services\ApifyServices\AlibabaService::class,
                'gCNsnFU0PGCnHKSTi' => \App\Services\ApifyServices\AlibabaService::class,
                // DynamicDomain
                'MC2I3B7Ypepecj2AQ' => \App\Services\ApifyServices\DynamicDomainService::class,
                '0WAoDauGEFTvjW6nO' => \App\Services\ApifyServices\DynamicDomainService::class,
                // Thêm các actorId khác nếu cần
        ],
        // Base URL lấy dataset Apify
        'base_url_dataset' => env('APIFY_DATASET_URL', 'https://api.apify.com/v2/datasets/'),
        // API dịch cho Alibaba
        'translate_api_url' => env('APIFY_TRANSLATE_API_URL', 'http://host.docker.internal:3000/api/translate'),  // 'http://host.docker.internal:3000/api/translate'
        // Có dịch qua API không (true: dịch, false: lấy thẳng dataset)
        'should_translate_alibaba' => env('APIFY_SHOULD_TRANSLATE_ALIBABA', true),
        // API dịch cho sản phẩm có sẵn
        'translate_available_products_api_url' => env('APIFY_TRANSLATE_AVAILABLE_PRODUCTS_API_URL', 'http://host.docker.internal:3000/api/unopim/available/translate'),
        // API key cho Apify
        'api_key' => env('APIFY_API_KEY'),
        // (Có thể mở rộng thêm các config khác cho Apify ở đây)
];
