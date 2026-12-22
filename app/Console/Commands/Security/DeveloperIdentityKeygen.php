<?php

namespace App\Console\Commands\Security;

use App\Support\Security\DeveloperIdentityService;
use Illuminate\Console\Command;

/**
 * Generates an AES-256-GCM encryption key and an Ed25519 signing keypair.
 * Saves verification keys to the external keystore (outside .env and Git)
 * when --save is passed, keeping the private signing key strictly offline.
 */
class DeveloperIdentityKeygen extends Command
{
    protected $signature = 'developer-identity:keygen
        {--save : Save encryption_key and public_key to the external keystore outside .env and Git}';

    protected $description = 'Generate AES-256-GCM and Ed25519 keys for the private developer identity system';

    public function handle(DeveloperIdentityService $service): int
    {
        $keys = $service->generateKeys();

        if ($this->option('save')) {
            $path = $service->saveKeystore([
                'encryption_key' => $keys['encryption_key'],
                'public_key' => $keys['public_key'],
            ]);

            $this->info('Saved encryption key and public verification key to external keystore (mode 0600):');
            $this->line($path);
            $this->newLine();
        } else {
            $this->info('Generated new Developer Identity keys (store outside Git):');
            $this->newLine();
            $this->line('DEVELOPER_IDENTITY_KEY='.$keys['encryption_key']);
            $this->line('DEVELOPER_SIGNING_PUBLIC_KEY='.$keys['public_key']);
            $this->newLine();
            $this->line('Tip: Run with --save to store these in the external keystore instead of .env.');
            $this->newLine();
        }

        $this->warn('OFFLINE PRIVATE SIGNING KEY (keep strictly offline in your password manager / HSM; do NOT store on the server):');
        $this->line($keys['private_key']);

        return self::SUCCESS;
    }
}
