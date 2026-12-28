<?php

namespace Tests\Feature;

use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/**
 * Refresh Token Feature Tests.
 */
class RefreshTokenTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'email' => 'refresh_'.uniqid().'@example.com',
            'username' => 'refresh_'.uniqid(),
            'password' => 'password123',
            'active' => true,
        ]);
    }

    /**
     * Login mengembalikan access token dan refresh token.
     */
    public function test_login_returns_refresh_token(): void
    {
        $response = $this->postJson('/api/v1/signin', [
            'email' => $this->user->email,
            'password' => 'password123',
        ]);

        $response->assertStatus(Response::HTTP_OK)
            ->assertJson(['message' => 'Login Success']);

        $this->assertArrayHasKey('refresh_token', $response->json('data'));
        $this->assertArrayHasKey('access_token', $response->json('data'));
        $this->assertArrayHasKey('expires_in', $response->json('data'));
        $this->assertArrayHasKey('refresh_expires_in', $response->json('data'));
        $this->assertSame(30 * 86400, $response->json('data.refresh_expires_in'));
    }

    /**
     * Refresh token tidak pernah disimpan dalam bentuk plaintext.
     */
    public function test_refresh_token_is_stored_hashed(): void
    {
        $response = $this->postJson('/api/v1/signin', [
            'email' => $this->user->email,
            'password' => 'password123',
        ]);
        $plain = $response->json('data.refresh_token');

        $this->assertDatabaseMissing('refresh_tokens', ['refresh_token' => $plain]);
        $this->assertDatabaseHas('refresh_tokens', [
            'user_id' => $this->user->id,
            'refresh_token' => hash('sha256', $plain),
        ]);
    }

    /**
     * Refresh token tidak dikenal ditolak dengan validasi (422).
     */
    public function test_refresh_token_unknown_is_rejected(): void
    {
        $response = $this->postJson('/api/v1/refresh-token/refresh', [
            'refresh_token' => 'invalid_token',
        ]);

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors('refresh_token');
    }

    public function test_refresh_token_validation(): void
    {
        $response = $this->postJson('/api/v1/refresh-token/refresh', [
            'refresh_token' => '',
        ]);

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors('refresh_token');
    }

    /**
     * Refresh menerbitkan token baru, dan refresh token lama tidak bisa dipakai lagi (single use).
     */
    public function test_refresh_rotates_tokens_and_old_one_is_single_use(): void
    {
        $login = $this->postJson('/api/v1/signin', [
            'email' => $this->user->email,
            'password' => 'password123',
        ])->json();
        $oldRefresh = $login['data']['refresh_token'];

        $first = $this->postJson('/api/v1/refresh-token/refresh', ['refresh_token' => $oldRefresh]);
        $first->assertOk();
        $newRefresh = $first->json('data.refresh_token');
        $this->assertNotSame($oldRefresh, $newRefresh);
        $this->assertNotEmpty($first->json('data.access_token'));

        $replay = $this->postJson('/api/v1/refresh-token/refresh', ['refresh_token' => $oldRefresh]);
        $replay->assertStatus(Response::HTTP_FORBIDDEN);

        $this->postJson('/api/v1/refresh-token/refresh', ['refresh_token' => $newRefresh])
            ->assertOk();
    }

    /**
     * Refresh token yang sudah dicabut lewat endpoint revoke tidak bisa dipakai refresh.
     */
    public function test_revoked_refresh_token_cannot_refresh(): void
    {
        $login = $this->postJson('/api/v1/signin', [
            'email' => $this->user->email,
            'password' => 'password123',
        ])->json();

        $this->postJson('/api/v1/refresh-token/revoke', ['refresh_token' => $login['data']['refresh_token']])
            ->assertOk();

        $this->postJson('/api/v1/refresh-token/refresh', ['refresh_token' => $login['data']['refresh_token']])
            ->assertStatus(Response::HTTP_FORBIDDEN);
    }

    /**
     * Jika penerbitan token baru gagal, refresh token lama tidak boleh ikut hangus
     * (seluruh proses berada dalam satu transaksi), dan pesan error tidak membocorkan detail.
     */
    public function test_failed_refresh_rolls_back_revocation_and_hides_details(): void
    {
        $login = $this->postJson('/api/v1/signin', [
            'email' => $this->user->email,
            'password' => 'password123',
        ])->json();
        $plain = $login['data']['refresh_token'];

        $dispatcher = PersonalAccessToken::getEventDispatcher();
        PersonalAccessToken::creating(function () {
            throw new \RuntimeException('boom-internal-detail');
        });

        try {
            $response = $this->postJson('/api/v1/refresh-token/refresh', ['refresh_token' => $plain]);
        } finally {
            $dispatcher->forget('eloquent.creating: '.PersonalAccessToken::class);
        }

        $response->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR);
        $this->assertStringNotContainsString('boom-internal-detail', $response->getContent());
        $this->assertArrayNotHasKey('file', $response->json());
        $this->assertArrayNotHasKey('line', $response->json());

        $stored = RefreshToken::where('refresh_token', hash('sha256', $plain))->firstOrFail();
        $this->assertFalse($stored->is_revoked);

        // Setelah rollback, refresh token lama masih bisa dipakai
        $this->postJson('/api/v1/refresh-token/refresh', ['refresh_token' => $plain])
            ->assertOk();
    }

    /**
     * Migrasi hash mengubah refresh token plaintext lama menjadi SHA-256, dan aman dijalankan ulang.
     */
    public function test_hash_migration_converts_legacy_plaintext_rows(): void
    {
        $plain = str_repeat('a', 100);
        $id = DB::table('refresh_tokens')->insertGetId([
            'user_id' => $this->user->id,
            'refresh_token' => $plain,
            'expires_at' => now()->addDay(),
            'is_revoked' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_23_110000_hash_existing_refresh_tokens.php');
        $migration->up();
        $migration->up(); // idempotent

        $this->assertSame(
            hash('sha256', $plain),
            DB::table('refresh_tokens')->where('id', $id)->value('refresh_token')
        );
    }
}
