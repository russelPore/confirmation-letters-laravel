<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Image Processing Settings
    |--------------------------------------------------------------------------
    */

    'image_processing' => [
        'enabled' => true,
        'auto_crop' => true,
        'compression_level' => 9, // PNG compression (0-9)

        'max_dimensions' => [
            'logo' => [
                'width' => 200,
                'height' => 80,
            ],
            'header' => [
                'width' => 800,
                'height' => 200,
            ],
            'signature' => [
                'width' => 200,
                'height' => 60,
            ],
        ],
    ],

    'signature_precedence' => [
        'use_generator_signature' => true,
        'fallback_to_company' => true,
    ],
];
