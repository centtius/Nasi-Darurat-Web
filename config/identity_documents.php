<?php

return [
    // Applies to new uploads only. Every existing document retains its own disk.
    'disk' => env('KTP_STORAGE_DISK', 'local'),
    'cloudinary' => [
        // Server-only JSON, outside the repository and public directory.
        'credentials' => env('CLOUDINARY_CREDENTIALS'),
        'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
        'api_key' => env('CLOUDINARY_API_KEY'),
        'api_secret' => env('CLOUDINARY_API_SECRET'),
        'ca_file' => env('CLOUDINARY_CA_FILE') ?: env('FIREBASE_CA_FILE'),
    ],
];
