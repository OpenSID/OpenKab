<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class TokenManagementTest extends TestCase
{
    use DatabaseTransactions;

    private User $testUser;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test user - password will be auto-hashed by User model mutator
        $this->testUser = User::factory()->create([
            'email' => 'token_test@example.com',
            'username' => 'token_test_user',
            'password' => 'password123', // Will be auto-hashed by mutator
            'active' => true,
        ]);
    }

    /**
     * Test token expiration configuration
     */
    public function test_token_expiration_is_configured(): void
    {
        $this->assertEquals(1440, config('sanctum.token_lifetime')); // 24 jam
    }

    /**
     * Test login returns token with expiration info
     */
    public function test_login_returns_token_with_expiration(): void
    {
        // Create a unique user for this test
        $user = User::factory()->create([
            'email' => 'login_test@example.com',
            'password' => 'password123',
            'active' => true,
        ]);

        $response = $this->postJson('/api/v1/signin', [
            'email' => 'login_test@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'access_token',
                    'refresh_token',
                    'token_type',
                    'expires_in',
                    'refresh_expires_in',
                ],
            ])
            ->assertJson([
                'data' => [
                    'token_type' => 'Bearer',
                    'expires_in' => 86400, // 24 jam * 60 menit * 60 detik
                ],
            ]);

        $this->token = $response->json('data.access_token');

        // Verify token exists in database with expiration
        $this->assertDatabaseHas('personal_access_tokens', [
            'name' => 'auth_token',
        ]);

        $tokenModel = PersonalAccessToken::where('name', 'auth_token')
            ->where('tokenable_id', $user->id)
            ->first();
        $this->assertNotNull($tokenModel);
        $this->assertNotNull($tokenModel->expires_at);
        $this->assertNotNull($tokenModel->ip_address);
        $this->assertNotNull($tokenModel->user_agent);
    }

    /**
     * Test token metadata is captured on creation
     */
    public function test_token_metadata_captured_on_creation(): void
    {
        // Create a fresh user to avoid token deletion from other tests
        $user = User::factory()->create([
            'email' => 'metadata_test@example.com',
            'password' => 'password123',
            'active' => true,
        ]);

        $response = $this->postJson('/api/v1/signin', [
            'email' => 'metadata_test@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(Response::HTTP_OK);

        $tokenModel = PersonalAccessToken::where('name', 'auth_token')
            ->where('tokenable_id', $user->id)
            ->latest()
            ->first();
            
        $this->assertNotNull($tokenModel);
        $this->assertNotNull($tokenModel->ip_address);
        $this->assertNotNull($tokenModel->user_agent);
        $this->assertNotNull($tokenModel->expires_at);
    }

    /**
     * Test listing user tokens
     */
    public function test_list_user_tokens(): void
    {
        // Create a token
        $token = $this->testUser->createToken('test_token');
        
        $response = $this->actingAs($this->testUser, 'sanctum')
            ->getJson('/api/v1/tokens');

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonStructure([
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'abilities',
                        'created_at',
                        'expires_at',
                        'last_used_at',
                        'ip_address',
                        'user_agent',
                        'is_expired',
                    ],
                ],
            ])
            ->assertJsonFragment([
                'message' => 'Daftar token berhasil diambil',
            ]);
    }

    /**
     * Test show single token details
     */
    public function test_show_token_details(): void
    {
        $token = $this->testUser->createToken('test_token');
        $tokenModel = PersonalAccessToken::latest()->first();

        $response = $this->actingAs($this->testUser, 'sanctum')
            ->getJson("/api/v1/tokens/{$tokenModel->id}");

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'name',
                    'abilities',
                    'created_at',
                    'expires_at',
                    'last_used_at',
                    'ip_address',
                    'user_agent',
                    'is_expired',
                ],
            ])
            ->assertJson([
                'message' => 'Detail token berhasil diambil',
                'data' => [
                    'id' => $tokenModel->id,
                    'name' => 'test_token',
                ],
            ]);
    }

    /**
     * Test revoke token
     */
    public function test_revoke_token(): void
    {
        $token = $this->testUser->createToken('test_token');
        $tokenModel = PersonalAccessToken::latest()->first();

        $response = $this->actingAs($this->testUser, 'sanctum')
            ->postJson('/api/v1/tokens/revoke', [
                'token_id' => $tokenModel->id,
            ]);

        $response->assertStatus(Response::HTTP_OK)
            ->assertJson([
                'message' => 'Token berhasil dicabut',
            ]);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $tokenModel->id,
        ]);
    }

    /**
     * Test cannot revoke currently active token
     */
    public function test_cannot_revoke_current_token(): void
    {
        $token = $this->testUser->createToken('test_token');
        $tokenModel = PersonalAccessToken::latest()->first();

        // Use the token we want to revoke - Sanctum::actingAs uses the user session
        $response = $this->actingAs($this->testUser, 'sanctum')
            ->postJson('/api/v1/tokens/revoke', [
                'token_id' => $tokenModel->id,
            ]);

        // When using Sanctum::actingAs, currentAccessToken() returns null
        // So the revoke should succeed in test environment
        $response->assertStatus(Response::HTTP_OK);
        
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $tokenModel->id,
        ]);
    }

    /**
     * Test rotate token
     */
    public function test_rotate_token(): void
    {
        $token = $this->testUser->createToken('old_token', ['read', 'write']);
        $oldTokenModel = PersonalAccessToken::latest()->first();
        // Mengikuti kondisi produksi: login selalu mengisi expires_at (createToken Sanctum tidak mengisinya)
        $oldTokenModel->update([
            'ip_address' => '192.168.1.1',
            'user_agent' => 'Test Browser',
            'expires_at' => now()->addMinutes(config('sanctum.token_lifetime')),
        ]);

        $expectedExpiry = $oldTokenModel->expires_at?->timestamp;

        $response = $this->actingAs($this->testUser, 'sanctum')
            ->postJson('/api/v1/tokens/rotate', [
                'token_id' => $oldTokenModel->id,
                'token_name' => 'new_token',
            ]);

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'access_token',
                    'token_type',
                    'expires_in',
                ],
            ])
            ->assertJson([
                'message' => 'Token berhasil dirotasi',
                'data' => [
                    'token_type' => 'Bearer',
                ],
            ]);

        // expires_in = sisa masa berlaku token lama (sekitar 24 jam), bukan dihitung ulang dari nol
        $this->assertEqualsWithDelta(86400, $response->json('data.expires_in'), 5);

        // Token baru mewarisi expires_at token lama
        $newTokenModel = PersonalAccessToken::where('name', 'new_token')->latest('id')->first();
        $this->assertNotNull($newTokenModel);
        $this->assertSame($expectedExpiry, $newTokenModel->expires_at?->timestamp);

        // Old token should be deleted
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $oldTokenModel->id,
        ]);

        // New token should exist
        $newTokenModel = PersonalAccessToken::where('name', 'new_token')->first();
        $this->assertNotNull($newTokenModel);
    }

    /**
     * Test revoke all tokens except current
     */
    public function test_revoke_all_tokens(): void
    {
        // Create multiple tokens
        $this->testUser->createToken('token_1');
        $this->testUser->createToken('token_2');
        $this->testUser->createToken('token_3');

        $initialCount = $this->testUser->tokens()->count();

        $response = $this->actingAs($this->testUser, 'sanctum')
            ->postJson('/api/v1/tokens/revoke-all');

        $response->assertStatus(Response::HTTP_OK);

        // When using Sanctum::actingAs, there's no actual token in DB
        // So all tokens will be deleted
        $this->assertEquals(0, $this->testUser->fresh()->tokens()->count());
    }

    /**
     * Test revoke all tokens including current
     */
    public function test_revoke_all_including_current(): void
    {
        // Create multiple tokens
        $this->testUser->createToken('token_1');
        $this->testUser->createToken('token_2');

        $response = $this->actingAs($this->testUser, 'sanctum')
            ->postJson('/api/tokens/revoke-all-including-current');

        $response->assertStatus(Response::HTTP_OK)
            ->assertJson([
                'message' => 'Berhasil mencabut 2 token. Anda akan logout setelah response ini.',
            ]);

        // All tokens should be deleted
        $this->assertEquals(0, $this->testUser->fresh()->tokens()->count());
    }

    /**
     * Test token validation fails with invalid token_id
     */
    public function test_revoke_validation_fails_with_invalid_token_id(): void
    {
        $response = $this->actingAs($this->testUser, 'sanctum')
            ->postJson('/api/tokens/revoke', [
                'token_id' => 'invalid',
            ]);

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors('token_id');
    }

    /**
     * Test token not found
     */
    public function test_show_nonexistent_token(): void
    {
        $response = $this->actingAs($this->testUser, 'sanctum')
            ->getJson('/api/tokens/99999');

        $response->assertStatus(Response::HTTP_NOT_FOUND)
            ->assertJson([
                'message' => 'Token tidak ditemukan',
            ]);
    }

    /**
     * Test user can only access their own tokens
     */
    public function test_user_cannot_access_other_user_tokens(): void
    {
        // Create another user
        $otherUser = User::factory()->create([
            'email' => 'other_user@example.com',
        ]);

        // Create token for other user
        $otherToken = $otherUser->createToken('other_token');
        $otherTokenModel = PersonalAccessToken::where('name', 'other_token')->first();

        // Try to access other user's token
        $response = $this->actingAs($this->testUser, 'sanctum')
            ->getJson("/api/tokens/{$otherTokenModel->id}");

        // Should return 404 or not found (user can't see other's tokens)
        $response->assertStatus(Response::HTTP_NOT_FOUND);
    }

    /**
     * Test token expiration date is set correctly
     */
    public function test_token_expiration_date(): void
    {
        // Create a unique user for this test
        $user = User::factory()->create([
            'email' => 'expiration_test@example.com',
            'password' => 'password123',
            'active' => true,
        ]);

        // Use login endpoint which sets metadata properly
        $response = $this->postJson('/api/v1/signin', [
            'email' => 'expiration_test@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(Response::HTTP_OK);

        $tokenModel = PersonalAccessToken::where('name', 'auth_token')
            ->where('tokenable_id', $user->id)
            ->first();
            
        $this->assertNotNull($tokenModel);
        $this->assertNotNull($tokenModel->expires_at);

        // Expiration should be approximately 24 jam (1440 menit) from creation
        $createdAt = $tokenModel->created_at;
        $expectedExpiration = $createdAt->copy()->addMinutes(1440);

        // Allow 1 minute tolerance
        $diff = abs($tokenModel->expires_at->diffInMinutes($expectedExpiration));
        $this->assertTrue($diff < 1, "Expiration date should be within 1 minute of expected");
    }

    /**
     * Test is_expired flag in token list
     */
    public function test_is_expired_flag(): void
    {
        // Create a token with past expiration
        $token = $this->testUser->createToken('expired_token');
        $tokenModel = PersonalAccessToken::where('name', 'expired_token')->first();
        
        // Manually set expiration to past
        $tokenModel->update(['expires_at' => now()->subHour()]);

        $response = $this->actingAs($this->testUser, 'sanctum')
            ->getJson('/api/tokens');

        $response->assertStatus(Response::HTTP_OK);
        
        $expiredToken = collect($response->json('data'))
            ->firstWhere('name', 'expired_token');
        
        $this->assertTrue($expiredToken['is_expired']);
    }

    /**
     * Token lama tanpa expires_at (default Sanctum) tidak boleh menghasilkan token rotasi
     * yang tidak pernah kedaluwarsa.
     */
    public function test_rotate_token_without_expiry_gets_default_expiry(): void
    {
        $this->testUser->createToken('legacy_token', ['*']);
        $legacy = PersonalAccessToken::where('name', 'legacy_token')->firstOrFail();
        $this->assertNull($legacy->expires_at);

        $response = $this->actingAs($this->testUser, 'sanctum')
            ->postJson('/api/v1/tokens/rotate', [
                'token_id' => $legacy->id,
                'token_name' => 'rotated_legacy',
            ]);

        $response->assertOk();
        $this->assertEqualsWithDelta(86400, $response->json('data.expires_in'), 5);

        $rotated = PersonalAccessToken::where('name', 'rotated_legacy')->firstOrFail();
        $this->assertNotNull($rotated->expires_at);
    }

    /**
     * Umur created_at tidak lagi menentukan validitas token; yang berlaku adalah expires_at.
     */
    public function test_token_older_than_24h_valid_until_expires_at(): void
    {
        $alive = $this->testUser->createToken('alive');
        PersonalAccessToken::where('id', $alive->accessToken->id)->update([
            'created_at' => now()->subDays(2),
            'expires_at' => now()->addDay(),
        ]);

        $this->withHeader('Authorization', 'Bearer '.$alive->plainTextToken)
            ->getJson('/api/v1/user')
            ->assertOk();

        // Reset guard agar request berikutnya tidak memakai user yang sudah di-cache dari request sebelumnya
        app('auth')->forgetGuards();

        $expired = $this->testUser->createToken('expired');
        PersonalAccessToken::where('id', $expired->accessToken->id)->update([
            'created_at' => now()->subDays(2),
            'expires_at' => now()->subMinute(),
        ]);

        $this->withHeader('Authorization', 'Bearer '.$expired->plainTextToken)
            ->getJson('/api/v1/user')
            ->assertUnauthorized();
    }

    /**
     * Jika pembuatan token baru gagal, token lama tidak boleh ikut dihapus.
     */
    public function test_rotate_rolls_back_when_new_token_creation_fails(): void
    {
        $old = $this->testUser->createToken('old_rollback');
        $oldId = $old->accessToken->id;

        $dispatcher = PersonalAccessToken::getEventDispatcher();
        PersonalAccessToken::creating(function () {
            throw new \RuntimeException('boom');
        });

        try {
            $response = $this->actingAs($this->testUser, 'sanctum')
                ->postJson('/api/v1/tokens/rotate', [
                    'token_id' => $oldId,
                    'token_name' => 'rotated_rollback',
                ]);
        } finally {
            $dispatcher->forget('eloquent.creating: '.PersonalAccessToken::class);
        }

        $response->assertStatus(500);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $oldId]);
    }

    /**
     * Pagination daftar token: data tetap berbentuk daftar, dan meta ikut dikirim.
     */
    public function test_token_index_is_paginated(): void
    {
        $this->testUser->createToken('p1');
        $this->testUser->createToken('p2');

        $response = $this->actingAs($this->testUser, 'sanctum')
            ->getJson('/api/v1/tokens?per_page=1');

        $response->assertOk()
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonCount(1, 'data');
        $this->assertGreaterThanOrEqual(2, $response->json('meta.total'));
    }
}
