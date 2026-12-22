<?php

namespace App\Console\Commands\Security;

use App\Support\Security\DeveloperIdentityService;
use Illuminate\Console\Command;

/**
 * Private CLI verification of the encrypted developer identity signature.
 * Confirms signature validity without revealing identity fields by default.
 */
class DeveloperIdentityVerify extends Command
{
    protected $signature = 'developer-identity:verify
        {--key= : AES-256-GCM encryption key (base64:...) for zero-config server verification}
        {--reveal : Display the decrypted identity fields in this private terminal}';

    protected $description = 'Verify the encrypted developer identity signature without publicly revealing the identity';

    public function handle(DeveloperIdentityService $service): int
    {
        $reveal = (bool) $this->option('reveal');
        $key = $this->option('key') ? (string) $this->option('key') : null;
        $result = $service->verify(revealIdentity: $reveal, encryptionKeyOverride: $key);

        if (! $result['verified']) {
            $this->error('Developer identity verification FAILED: '.($result['error'] ?? 'Unknown error'));

            return self::FAILURE;
        }

        $this->info('Developer identity signature VERIFIED.');
        $this->line('Key ID: '.($result['key_id'] ?? 'n/a'));
        $this->line('Issued At: '.($result['issued_at'] ?? 'n/a'));

        if ($result['rotated_key_used']) {
            $this->warn('Decrypted using a previous encryption key. Run developer-identity:rotate to re-encrypt under the primary key.');
        }

        if ($reveal && isset($result['identity'])) {
            $this->newLine();
            $this->line('Developer Name: '.$result['identity']['developer_name']);
            $this->line('Developer ID: '.$result['identity']['developer_id']);
            if ($result['identity']['git_id'] !== '') {
                $this->line('Git ID: '.$result['identity']['git_id']);
            }
            if ($result['identity']['email'] !== '') {
                $this->line('Email: '.$result['identity']['email']);
            }
            if ($result['identity']['website'] !== '') {
                $this->line('Website: '.$result['identity']['website']);
            }
            $this->line('Ownership Signature: '.$result['identity']['ownership_signature']);
        }

        return self::SUCCESS;
    }
}
