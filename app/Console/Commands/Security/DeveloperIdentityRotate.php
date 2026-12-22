<?php

namespace App\Console\Commands\Security;

use App\Support\Security\DeveloperIdentityService;
use Illuminate\Console\Command;

/**
 * Re-encrypts the stored developer identity envelope under a new AES-256-GCM key
 * while preserving the offline Ed25519 ownership signature.
 */
class DeveloperIdentityRotate extends Command
{
    protected $signature = 'developer-identity:rotate
        {--new-key= : New 32-byte AES-256-GCM key (base64:...); generated automatically if omitted}
        {--stdout : Print the rotated payload instead of saving it}';

    protected $description = 'Re-encrypt the developer identity payload with a new AES-256-GCM key';

    public function handle(DeveloperIdentityService $service): int
    {
        $newKey = (string) ($this->option('new-key') ?: $service->generateKeys()['encryption_key']);

        try {
            $rotated = $service->rotateEncryptionKey($newKey);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($this->option('stdout')) {
            $this->line('NEW_KEY='.$newKey);
            $this->line('NEW_PAYLOAD='.$rotated);

            return self::SUCCESS;
        }

        $keystore = $service->readKeystore();
        if ($keystore !== []) {
            $path = $service->saveKeystore([
                'encryption_key' => $newKey,
                'payload' => $rotated,
            ]);
            $this->info('Rotated encryption key and payload in external keystore: '.$path);

            return self::SUCCESS;
        }

        $path = $service->storeEncryptedPayload($rotated);
        $this->info('Rotated encrypted developer identity written to: '.$path);
        $this->line('Update DEVELOPER_IDENTITY_KEY to:');
        $this->line($newKey);

        return self::SUCCESS;
    }
}
