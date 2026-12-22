<?php

$defaultKeystore = (function (): string {
    if (is_file('/etc/rtl-identity/keystore.json')) {
        return '/etc/rtl-identity/keystore.json';
    }

    $home = $_SERVER['HOME'] ?? getenv('HOME') ?: '';
    if ($home !== '') {
        return rtrim($home, '/').'/.config/rtl-identity/keystore.json';
    }

    return storage_path('app/private/keystore.json');
})();

return [

    /*
    |--------------------------------------------------------------------------
    | Developer Identity Encryption & Signing Configuration
    |--------------------------------------------------------------------------
    |
    | Keys and encrypted payloads are loaded from OS-level environment
    | variables or an external keystore file outside the project & .env.
    | The Ed25519 private signing key must remain strictly offline.
    |
    */

    'cipher' => 'AES-256-GCM',

    'keystore_path' => env('DEVELOPER_IDENTITY_KEYSTORE', $defaultKeystore),

    'encryption_key' => env('DEVELOPER_IDENTITY_KEY'),

    'previous_keys' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('DEVELOPER_IDENTITY_PREVIOUS_KEYS', '')),
    ))),

    'public_key' => env('DEVELOPER_SIGNING_PUBLIC_KEY'),

    'payload' => env('DEVELOPER_IDENTITY_PAYLOAD'),

    'storage_path' => env(
        'DEVELOPER_IDENTITY_PATH',
        storage_path('app/private/developer-identity.enc'),
    ),

    'bundle_path' => storage_path('app/manifest.dat'),

];
