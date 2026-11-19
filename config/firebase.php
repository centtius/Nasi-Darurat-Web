<?php

return [
    'enabled' => env('FIREBASE_ENABLED', false),
    'deliver_immediately' => env('FIREBASE_DELIVER_IMMEDIATELY', true),
    'project_id' => env('FIREBASE_PROJECT_ID', 'nasi-darurat-25479'),
    'credentials' => env('FIREBASE_CREDENTIALS'),
    'ca_file' => env('FIREBASE_CA_FILE'),
    'vapid_key' => env('FIREBASE_VAPID_KEY', 'BMCB6SfADhOtJBMoMD1LqCXw3pECae177sKefoxJlLG-MFWDu1Wq-EX-O_Hnn4ywuLuEejmf8D7vh3b2fxq1L-U'),
    'web' => [
        'apiKey' => 'AIzaSyALP8sy7UV1VQZoVlLNGYZ6WckpTPbuyoI',
        'authDomain' => 'nasi-darurat-25479.firebaseapp.com',
        'projectId' => 'nasi-darurat-25479',
        'storageBucket' => 'nasi-darurat-25479.firebasestorage.app',
        'messagingSenderId' => '883492808124',
        'appId' => '1:883492808124:web:3a2376ad8021e969fdb7b9',
    ],
];
