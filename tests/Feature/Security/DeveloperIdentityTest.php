<?php

namespace Tests\Feature\Security;

use App\Support\Security\DeveloperIdentityService;
use Database\Seeders\WebsiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeveloperIdentityTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_routes_and_inertia_props_never_disclose_developer_identity_or_keys(): void
    {
        Storage::fake('public');
        $this->seed(WebsiteContentSeeder::class);

        $service = app(DeveloperIdentityService::class);
        $keys = $service->generateKeys();
        $secretName = 'CANARY_PRIVATE_DEV_NAME';
        $secretId = 'CANARY_PRIVATE_DEV_ID';

        $signed = $service->signIdentity($secretName, $secretId, $keys['private_key'], 'v1');
        $encrypted = $service->encryptIdentity($signed, $keys['encryption_key']);

        config([
            'developer_identity.encryption_key' => $keys['encryption_key'],
            'developer_identity.public_key' => $keys['public_key'],
            'developer_identity.payload' => $encrypted,
        ]);

        foreach (['/', '/blogs', '/contact', '/login'] as $uri) {
            $response = $this->get($uri);
            $response->assertOk();

            $body = (string) $response->getContent();
            $this->assertStringNotContainsString($secretName, $body);
            $this->assertStringNotContainsString($secretId, $body);
            $this->assertStringNotContainsString($signed['ownership_signature'], $body);
            $this->assertStringNotContainsString($keys['encryption_key'], $body);
            $this->assertStringNotContainsString($keys['public_key'], $body);
            $this->assertStringNotContainsString($encrypted, $body);
            $this->assertStringNotContainsString('developer_identity', $body);
        }
    }
}
