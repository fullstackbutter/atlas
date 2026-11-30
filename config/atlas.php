<?php

return [

    // An API Butter key (abk_live_… or abk_test_…). The Data API is free during preview and accepts test keys only.
    'key' => env('APIBUTTER_KEY'),

    // The API host, without /v1. Same env name and default as API Butter's own config.
    'url' => env('APIBUTTER_API_URL', 'https://api.butter.pub'),

    // Seconds before a request gives up.
    'timeout' => (int) env('APIBUTTER_TIMEOUT', 30),

];
