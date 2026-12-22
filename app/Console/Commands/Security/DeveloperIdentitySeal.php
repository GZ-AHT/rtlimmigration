<?php

namespace App\Console\Commands\Security;

use App\Support\Security\DeveloperIdentityService;
use Illuminate\Console\Command;

/**
 * Signs and AES-256-GCM encrypts a developer identity into the external keystore
 * (or private storage) without touching .env or Git.
 */
class DeveloperIdentitySeal extends Command
{
    protected $signature = 'developer-identity:seal
        {--name= : Developer name}
        {--id= : Developer ID}
        {--git= : Git username / GitHub ID (optional)}
        {--email= : Developer email (optional)}
        {--website= : Developer website URL (optional)}
        {--key-id=v1 : Key version identifier}
        {--private-key= : Offline Ed25519 private signing key (base64:...)}
        {--encryption-key= : Optional AES-256-GCM key override (base64:...)}
        {--bundle : Save the opaque encrypted blob to storage/app/manifest.dat for Git deployment}
        {--stdout : Print the encrypted payload instead of saving it}';

    protected $description = 'Sign and encrypt the private developer identity with AES-256-GCM';

    public function handle(DeveloperIdentityService $service): int
    {
        $name = (string) ($this->option('name') ?: $this->ask('Developer name'));
        $id = (string) ($this->option('id') ?: $this->ask('Developer ID'));
        $git = (string) ($this->option('git') ?? '');
        $email = (string) ($this->option('email') ?? '');
        $website = (string) ($this->option('website') ?? '');
        $keyId = (string) ($this->option('key-id') ?: 'v1');
        $privateKey = (string) ($this->option('private-key') ?: $this->secret('Offline Ed25519 private signing key (base64:...)'));

        $keystore = $service->readKeystore();
        $encryptionKey = $this->option('encryption-key')
            ? (string) $this->option('encryption-key')
            : (trim((string) config('developer_identity.encryption_key', '')) ?: ($keystore['encryption_key'] ?? null));

        if (! is_string($encryptionKey) || trim($encryptionKey) === '') {
            $this->error('No AES-256-GCM encryption key found. Run `php artisan developer-identity:keygen --save` first.');

            return self::FAILURE;
        }

        try {
            $signed = $service->signIdentity($name, $id, $privateKey, $keyId, null, $git, $email, $website);
            $encrypted = $service->encryptIdentity($signed, $encryptionKey);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($this->option('stdout')) {
            $this->line($encrypted);

            return self::SUCCESS;
        }

        if ($this->option('bundle')) {
            $bundlePath = $service->storeEncryptedPayload($encrypted, (string) config('developer_identity.bundle_path'));
            $this->info('Opaque encrypted bundle saved for Git deployment: '.$bundlePath);

            return self::SUCCESS;
        }

        if ($keystore !== []) {
            $path = $service->saveKeystore(['payload' => $encrypted]);
            $this->info('Encrypted developer identity saved to external keystore: '.$path);

            return self::SUCCESS;
        }

        $path = $service->storeEncryptedPayload($encrypted);
        $this->info('Encrypted developer identity saved to private storage: '.$path);

        return self::SUCCESS;
    }
}
