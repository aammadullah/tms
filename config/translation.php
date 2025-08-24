<?php

return [
    'api_tokens' => [
        env('TRANSLATION_API_TOKEN', 'change-me'),
    ],
    'export_cache_minutes' => env('TRANSLATION_EXPORT_CACHE_MINUTES', 10),
];
