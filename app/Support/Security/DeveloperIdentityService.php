<?php

namespace App\Support\Security;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;

/**
 * Manages a private, Ed25519-signed developer identity encrypted with
 * AES-256-GCM via Laravel's Encrypter. Keys and payloads live outside Git.
 */
class DeveloperIdentityService
{
    public const CIPHER = 'AES-256-GCM';

    /**
     * Generate a fresh 32-byte AES-256-GCM key and an Ed25519 signing keypair.
     *
     * @return array{encryption_key: string, public_key: string, private_key: string}
     */
    public function generateKeys(): array
    {
        $encKey = random_bytes(32);
        $keypair = sodium_crypto_sign_keypair();
        $publicKey = sodium_crypto_sign_publickey($keypair);
        $secretKey = sodium_crypto_sign_secretkey($keypair);

        $result = [
            'encryption_key' => 'base64:'.base64_encode($encKey),
            'public_key' => 'base64:'.base64_encode($publicKey),
            'private_key' => 'base64:'.base64_encode($secretKey),
        ];

        sodium_memzero($encKey);
        sodium_memzero($keypair);
        sodium_memzero($secretKey);

        return $result;
    }

    /**
     * Build and Ed25519-sign a canonical developer identity payload.
     *
     * @return array{
     *   developer_name: string,
     *   developer_id: string,
     *   git_id: string,
     *   email: string,
     *   website: string,
     *   issued_at: string,
     *   key_id: string,
     *   ownership_signature: string
     * }
     */
    public function signIdentity(
        string $developerName,
        string $developerId,
        string $privateKeyEncoded,
        string $keyId = 'v1',
        ?string $issuedAt = null,
        ?string $gitId = null,
        ?string $email = null,
        ?string $website = null,
    ): array {
        $name = trim($developerName);
        $id = trim($developerId);
        $kid = trim($keyId) ?: 'v1';
        $git = trim((string) $gitId);
        $mail = trim((string) $email);
        $site = trim((string) $website);

        if ($name === '' || $id === '') {
            throw new RuntimeException('Developer name and developer ID are required.');
        }

        $secretKey = $this->decodeKey($privateKeyEncoded, SODIUM_CRYPTO_SIGN_SECRETKEYBYTES, 'Ed25519 private signing key');
        $timestamp = $issuedAt ?? now()->toIso8601String();

        $canonical = $this->canonicalMessage($name, $id, $timestamp, $kid, $git, $mail, $site);
        $signature = sodium_crypto_sign_detached($canonical, $secretKey);
        sodium_memzero($secretKey);

        return [
            'developer_name' => $name,
            'developer_id' => $id,
            'git_id' => $git,
            'email' => $mail,
            'website' => $site,
            'issued_at' => $timestamp,
            'key_id' => $kid,
            'ownership_signature' => base64_encode($signature),
        ];
    }

    /**
     * Encrypt a signed identity payload with AES-256-GCM using Laravel's Encrypter.
     *
     * @param  array{
     *   developer_name: string,
     *   developer_id: string,
     *   git_id?: string,
     *   email?: string,
     *   website?: string,
     *   issued_at: string,
     *   key_id: string,
     *   ownership_signature: string
     * }  $signedPayload
     */
    public function encryptIdentity(array $signedPayload, ?string $encryptionKeyEncoded = null): string
    {
        $encrypter = $this->makeEncrypter($encryptionKeyEncoded ?? (string) config('developer_identity.encryption_key', ''));

        try {
            $json = json_encode($signedPayload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (JsonException $e) {
            throw new RuntimeException('Failed to encode developer identity payload.', 0, $e);
        }

        return $encrypter->encryptString($json);
    }

    /**
     * Persist an encrypted identity envelope to private storage (mode 0600).
     */
    public function storeEncryptedPayload(string $encryptedPayload, ?string $path = null): string
    {
        $target = $path ?? (string) config('developer_identity.storage_path');
        $dir = dirname($target);

        File::ensureDirectoryExists($dir, 0700);
        File::put($target, $encryptedPayload);
        @chmod($target, 0600);

        return $target;
    }

    /**
     * Persist keys and/or encrypted payload into an external keystore file outside .env and Git.
     *
     * @param  array<string, mixed>  $updates
     */
    public function saveKeystore(array $updates, ?string $path = null): string
    {
        $target = $path ?? (string) config('developer_identity.keystore_path');
        $dir = dirname($target);
        $current = $this->readKeystore($target);

        $merged = array_merge($current, $updates);

        File::ensureDirectoryExists($dir, 0700);
        @chmod($dir, 0700);
        File::put($target, json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        @chmod($target, 0600);

        return $target;
    }

    /**
     * Decrypt and verify the developer identity signature.
     * Never returns identifying fields unless $revealIdentity is explicitly true.
     *
     * @return array{
     *   verified: bool,
     *   key_id: string|null,
     *   issued_at: string|null,
     *   rotated_key_used: bool,
     *   error: string|null,
     *   identity?: array{developer_name: string, developer_id: string, git_id: string, email: string, website: string, ownership_signature: string}
     * }
     */
    public function verify(
        bool $revealIdentity = false,
        ?string $encryptedOverride = null,
        ?string $encryptionKeyOverride = null,
    ): array {
        $encrypted = $encryptedOverride ?? $this->resolveEncryptedPayload();

        if ($encrypted === null || $encrypted === '') {
            return $this->failure('No encrypted developer identity payload is configured.');
        }

        $publicKeyEncoded = $this->resolvePublicKey();
        if ($publicKeyEncoded === '') {
            return $this->failure('Developer signing public key is not configured.');
        }

        try {
            $publicKey = $this->decodeKey($publicKeyEncoded, SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES, 'Ed25519 public key');
            [$json, $rotatedKeyUsed] = $this->decryptWithConfiguredKeys($encrypted, $encryptionKeyOverride);
            $data = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (\Throwable $e) {
            return $this->failure($e->getMessage());
        }

        if (! is_array($data)) {
            return $this->failure('Decrypted identity payload is malformed.');
        }

        $name = (string) ($data['developer_name'] ?? '');
        $id = (string) ($data['developer_id'] ?? '');
        $git = (string) ($data['git_id'] ?? '');
        $mail = (string) ($data['email'] ?? '');
        $site = (string) ($data['website'] ?? '');
        $issuedAt = (string) ($data['issued_at'] ?? '');
        $keyId = (string) ($data['key_id'] ?? '');
        $sigEncoded = (string) ($data['ownership_signature'] ?? '');

        if ($name === '' || $id === '' || $issuedAt === '' || $keyId === '' || $sigEncoded === '') {
            return $this->failure('Decrypted identity payload is missing required fields.');
        }

        $signature = base64_decode($sigEncoded, true);
        if ($signature === false || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return $this->failure('Invalid ownership signature encoding.');
        }

        $canonical = $this->canonicalMessage($name, $id, $issuedAt, $keyId, $git, $mail, $site);
        $valid = sodium_crypto_sign_verify_detached($signature, $canonical, $publicKey);
        sodium_memzero($publicKey);

        if (! $valid) {
            return $this->failure('Ownership signature verification failed.');
        }

        $result = [
            'verified' => true,
            'key_id' => $keyId,
            'issued_at' => $issuedAt,
            'rotated_key_used' => $rotatedKeyUsed,
            'error' => null,
        ];

        if ($revealIdentity) {
            $result['identity'] = [
                'developer_name' => $name,
                'developer_id' => $id,
                'git_id' => $git,
                'email' => $mail,
                'website' => $site,
                'ownership_signature' => $sigEncoded,
            ];
        }

        return $result;
    }

    /**
     * Re-encrypt an existing valid identity envelope under a new AES-256-GCM key
     * without altering the underlying Ed25519 signature.
     */
    public function rotateEncryptionKey(string $newEncryptionKeyEncoded, ?string $encryptedOverride = null): string
    {
        $verification = $this->verify(revealIdentity: true, encryptedOverride: $encryptedOverride);

        if (! $verification['verified'] || ! isset($verification['identity'])) {
            throw new RuntimeException('Cannot rotate key: '.($verification['error'] ?? 'verification failed.'));
        }

        $payload = [
            'developer_name' => $verification['identity']['developer_name'],
            'developer_id' => $verification['identity']['developer_id'],
            'git_id' => $verification['identity']['git_id'],
            'email' => $verification['identity']['email'],
            'website' => $verification['identity']['website'],
            'issued_at' => (string) $verification['issued_at'],
            'key_id' => (string) $verification['key_id'],
            'ownership_signature' => $verification['identity']['ownership_signature'],
        ];

        return $this->encryptIdentity($payload, $newEncryptionKeyEncoded);
    }

    private function resolvePublicKey(): string
    {
        $envKey = trim((string) config('developer_identity.public_key', ''));
        if ($envKey !== '') {
            return $envKey;
        }

        $keystore = $this->readKeystore();

        return trim((string) ($keystore['public_key'] ?? ''));
    }

    /**
     * @return array{0: string, 1: bool}
     */
    private function decryptWithConfiguredKeys(string $encrypted, ?string $encryptionKeyOverride = null): array
    {
        $keystore = $this->readKeystore();
        $primary = trim((string) ($encryptionKeyOverride ?? ''))
            ?: trim((string) config('developer_identity.encryption_key', ''))
            ?: trim((string) ($keystore['encryption_key'] ?? ''));
        $previous = array_values(array_filter(array_map('strval', (array) config('developer_identity.previous_keys', []))));
        if ($previous === [] && isset($keystore['previous_keys']) && is_array($keystore['previous_keys'])) {
            $previous = array_values(array_filter(array_map('strval', $keystore['previous_keys'])));
        }
        $candidates = array_values(array_filter([$primary, ...$previous], fn (string $k) => $k !== ''));

        if ($candidates === []) {
            throw new RuntimeException('Developer identity encryption key is not configured.');
        }

        foreach ($candidates as $index => $candidate) {
            try {
                $encrypter = $this->makeEncrypter($candidate);
                $decrypted = $encrypter->decryptString($encrypted);

                return [$decrypted, $index > 0];
            } catch (DecryptException) {
                continue;
            }
        }

        throw new RuntimeException('Failed to decrypt developer identity with configured AES-256-GCM keys.');
    }

    private function resolveEncryptedPayload(): ?string
    {
        $inline = trim((string) config('developer_identity.payload', ''));
        if ($inline !== '') {
            return $inline;
        }

        $keystore = $this->readKeystore();
        $ksPayload = trim((string) ($keystore['payload'] ?? ''));
        if ($ksPayload !== '') {
            return $ksPayload;
        }

        $path = (string) config('developer_identity.storage_path', '');
        if ($path !== '' && File::isFile($path)) {
            $contents = trim((string) File::get($path));

            return $contents !== '' ? $contents : null;
        }

        $bundlePath = (string) config('developer_identity.bundle_path', '');
        if ($bundlePath !== '' && File::isFile($bundlePath)) {
            $contents = trim((string) File::get($bundlePath));

            return $contents !== '' ? $contents : null;
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function readKeystore(?string $path = null): array
    {
        $target = $path ?? (string) config('developer_identity.keystore_path', '');
        if ($target === '' || ! File::isFile($target)) {
            return [];
        }

        try {
            $decoded = json_decode((string) File::get($target), true, 8, JSON_THROW_ON_ERROR);

            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable) {
            return [];
        }
    }

    private function makeEncrypter(string $encodedKey): Encrypter
    {
        $key = $this->decodeKey($encodedKey, 32, 'AES-256-GCM encryption key');

        try {
            return new Encrypter($key, self::CIPHER);
        } finally {
            sodium_memzero($key);
        }
    }

    /**
     * @param  positive-int  $expectedBytes
     * @return non-empty-string
     */
    private function decodeKey(string $encoded, int $expectedBytes, string $label): string
    {
        $trimmed = trim($encoded);
        if ($trimmed === '') {
            throw new RuntimeException("{$label} is missing.");
        }

        if (str_starts_with($trimmed, 'base64:')) {
            $raw = base64_decode(substr($trimmed, 7), true);
        } else {
            $raw = $trimmed;
        }

        if ($raw === false || strlen($raw) !== $expectedBytes || $raw === '') {
            throw new RuntimeException("{$label} must be exactly {$expectedBytes} bytes.");
        }

        return $raw;
    }

    private function canonicalMessage(
        string $name,
        string $id,
        string $issuedAt,
        string $keyId,
        string $gitId = '',
        string $email = '',
        string $website = '',
    ): string {
        $fields = [
            'developer_id' => $id,
            'developer_name' => $name,
            'issued_at' => $issuedAt,
            'key_id' => $keyId,
        ];

        if ($gitId !== '') {
            $fields['git_id'] = $gitId;
        }
        if ($email !== '') {
            $fields['email'] = $email;
        }
        if ($website !== '') {
            $fields['website'] = $website;
        }

        ksort($fields);

        try {
            return json_encode($fields, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (JsonException $e) {
            throw new RuntimeException('Failed to build canonical signing message.', 0, $e);
        }
    }

    /**
     * @return array{verified: false, key_id: null, issued_at: null, rotated_key_used: false, error: string}
     */
    private function failure(string $message): array
    {
        return [
            'verified' => false,
            'key_id' => null,
            'issued_at' => null,
            'rotated_key_used' => false,
            'error' => $message,
        ];
    }
}
