<?php

namespace Tests\Unit\Security;

use App\Support\Security\DeveloperIdentityService;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DeveloperIdentityServiceTest extends TestCase
{
    private string $tempIdentityPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempIdentityPath = storage_path('app/private/test-developer-identity.enc');
        File::delete($this->tempIdentityPath);
    }

    protected function tearDown(): void
    {
        File::delete($this->tempIdentityPath);
        parent::tearDown();
    }

    public function test_it_signs_encrypts_with_aes_256_gcm_and_verifies_without_revealing_identity(): void
    {
        $service = app(DeveloperIdentityService::class);
        $keys = $service->generateKeys();

        $signed = $service->signIdentity(
            'Test Owner',
            'DEV-TEST-001',
            $keys['private_key'],
            'v1',
            null,
            'abulhasnat96',
            'hasnat@example.com',
            'https://example.com',
        );
        $encrypted = $service->encryptIdentity($signed, $keys['encryption_key']);

        config([
            'developer_identity.encryption_key' => $keys['encryption_key'],
            'developer_identity.public_key' => $keys['public_key'],
            'developer_identity.payload' => $encrypted,
        ]);

        $privateResult = $service->verify(revealIdentity: false);

        $this->assertTrue($privateResult['verified']);
        $this->assertSame('v1', $privateResult['key_id']);
        $this->assertFalse($privateResult['rotated_key_used']);
        $this->assertArrayNotHasKey('identity', $privateResult);

        $revealed = $service->verify(revealIdentity: true);
        $this->assertTrue($revealed['verified']);
        $this->assertSame('Test Owner', $revealed['identity']['developer_name']);
        $this->assertSame('DEV-TEST-001', $revealed['identity']['developer_id']);
        $this->assertSame('abulhasnat96', $revealed['identity']['git_id']);
        $this->assertSame('hasnat@example.com', $revealed['identity']['email']);
        $this->assertSame('https://example.com', $revealed['identity']['website']);
        $this->assertSame($signed['ownership_signature'], $revealed['identity']['ownership_signature']);
    }

    public function test_it_rejects_tampered_ciphertext_and_tampered_payload_and_wrong_public_key(): void
    {
        $service = app(DeveloperIdentityService::class);
        $keys = $service->generateKeys();
        $otherKeys = $service->generateKeys();

        $signed = $service->signIdentity('Test Owner', 'DEV-TEST-001', $keys['private_key'], 'v1');
        $encrypted = $service->encryptIdentity($signed, $keys['encryption_key']);

        config([
            'developer_identity.encryption_key' => $keys['encryption_key'],
            'developer_identity.public_key' => $keys['public_key'],
        ]);

        $tamperedCiphertext = substr($encrypted, 0, -4).'AAAA';
        $badCipher = $service->verify(encryptedOverride: $tamperedCiphertext);
        $this->assertFalse($badCipher['verified']);

        $forged = $signed;
        $forged['developer_id'] = 'DEV-FORGED-999';
        $rawKey = base64_decode(substr($keys['encryption_key'], 7), true);
        $forgedCiphertext = (new Encrypter($rawKey, 'AES-256-GCM'))->encryptString(json_encode($forged, JSON_THROW_ON_ERROR));

        $badSig = $service->verify(encryptedOverride: $forgedCiphertext);
        $this->assertFalse($badSig['verified']);
        $this->assertSame('Ownership signature verification failed.', $badSig['error']);

        config(['developer_identity.public_key' => $otherKeys['public_key']]);
        $wrongKey = $service->verify(encryptedOverride: $encrypted);
        $this->assertFalse($wrongKey['verified']);
    }

    public function test_it_supports_aes_256_gcm_key_rotation_via_previous_keys(): void
    {
        $service = app(DeveloperIdentityService::class);
        $oldKeys = $service->generateKeys();
        $newKeys = $service->generateKeys();

        $signed = $service->signIdentity('Test Owner', 'DEV-ROTATE-01', $oldKeys['private_key'], 'v1');
        $encryptedOld = $service->encryptIdentity($signed, $oldKeys['encryption_key']);

        config([
            'developer_identity.encryption_key' => $newKeys['encryption_key'],
            'developer_identity.previous_keys' => [$oldKeys['encryption_key']],
            'developer_identity.public_key' => $oldKeys['public_key'],
            'developer_identity.payload' => $encryptedOld,
        ]);

        $fallbackResult = $service->verify();
        $this->assertTrue($fallbackResult['verified']);
        $this->assertTrue($fallbackResult['rotated_key_used']);

        $encryptedNew = $service->rotateEncryptionKey($newKeys['encryption_key']);

        config([
            'developer_identity.previous_keys' => [],
            'developer_identity.payload' => $encryptedNew,
        ]);

        $rotatedResult = $service->verify();
        $this->assertTrue($rotatedResult['verified']);
        $this->assertFalse($rotatedResult['rotated_key_used']);
    }

    public function test_cli_verify_confirms_signature_without_exposing_identity_by_default(): void
    {
        $service = app(DeveloperIdentityService::class);
        $keys = $service->generateKeys();

        $signed = $service->signIdentity('Secret Dev Name', 'SECRET-DEV-ID-99', $keys['private_key'], 'v2');
        $encrypted = $service->encryptIdentity($signed, $keys['encryption_key']);
        $service->storeEncryptedPayload($encrypted, $this->tempIdentityPath);

        config([
            'developer_identity.encryption_key' => $keys['encryption_key'],
            'developer_identity.public_key' => $keys['public_key'],
            'developer_identity.payload' => null,
            'developer_identity.storage_path' => $this->tempIdentityPath,
        ]);

        $this->artisan('developer-identity:verify')
            ->expectsOutputToContain('Developer identity signature VERIFIED.')
            ->doesntExpectOutputToContain('Secret Dev Name')
            ->doesntExpectOutputToContain('SECRET-DEV-ID-99')
            ->doesntExpectOutputToContain($signed['ownership_signature'])
            ->assertExitCode(0);
    }

    public function test_no_http_routes_expose_developer_identity_and_build_config_is_hardened(): void
    {
        foreach (Route::getRoutes() as $route) {
            $this->assertStringNotContainsString('developer-identity', $route->uri());
            $this->assertStringNotContainsString('developer_identity', $route->uri());
        }

        $gitignore = File::get(base_path('.gitignore'));
        $this->assertStringContainsString('.env', $gitignore);
        $this->assertStringContainsString('/storage/app/private/developer-identity.enc', $gitignore);
        $this->assertStringContainsString('/storage/app/private/*.key', $gitignore);
        $this->assertStringContainsString('*.pem', $gitignore);
        $this->assertStringContainsString('*.map', $gitignore);

        $viteConfig = File::get(base_path('vite.config.ts'));
        $this->assertStringContainsString('sourcemap: false', $viteConfig);
    }

    public function test_external_keystore_works_without_any_env_variables(): void
    {
        $service = app(DeveloperIdentityService::class);
        $keys = $service->generateKeys();
        $keystorePath = storage_path('app/private/test-external-keystore.json');

        try {
            $signed = $service->signIdentity('External Owner', 'EXT-001', $keys['private_key'], 'v1');
            $encrypted = $service->encryptIdentity($signed, $keys['encryption_key']);

            $service->saveKeystore([
                'encryption_key' => $keys['encryption_key'],
                'public_key' => $keys['public_key'],
                'payload' => $encrypted,
            ], $keystorePath);

            config([
                'developer_identity.keystore_path' => $keystorePath,
                'developer_identity.encryption_key' => null,
                'developer_identity.previous_keys' => [],
                'developer_identity.public_key' => null,
                'developer_identity.payload' => null,
            ]);

            $result = $service->verify(revealIdentity: false);
            $this->assertTrue($result['verified']);
            $this->assertArrayNotHasKey('identity', $result);
        } finally {
            File::delete($keystorePath);
        }
    }

    public function test_tracked_opaque_bundle_verifies_with_runtime_key_override(): void
    {
        $service = app(DeveloperIdentityService::class);
        $keys = $service->generateKeys();
        $bundlePath = storage_path('app/test-manifest.dat');

        try {
            $signed = $service->signIdentity('Bundle Owner', 'BND-001', $keys['private_key'], 'v1');
            $encrypted = $service->encryptIdentity($signed, $keys['encryption_key']);
            $service->storeEncryptedPayload($encrypted, $bundlePath);

            config([
                'developer_identity.keystore_path' => storage_path('app/private/nonexistent.json'),
                'developer_identity.bundle_path' => $bundlePath,
                'developer_identity.encryption_key' => null,
                'developer_identity.previous_keys' => [],
                'developer_identity.public_key' => $keys['public_key'],
                'developer_identity.payload' => null,
                'developer_identity.storage_path' => storage_path('app/private/nonexistent.enc'),
            ]);

            $result = $service->verify(revealIdentity: false, encryptionKeyOverride: $keys['encryption_key']);
            $this->assertTrue($result['verified']);
            $this->assertArrayNotHasKey('identity', $result);
        } finally {
            File::delete($bundlePath);
        }
    }
}
