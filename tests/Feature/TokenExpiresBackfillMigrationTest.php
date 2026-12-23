<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class TokenExpiresBackfillMigrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_backfill_sets_expiry_only_for_null_rows(): void
    {
        $user = User::factory()->create([
            'email' => 'backfill_'.uniqid().'@example.com',
            'username' => 'backfill_'.uniqid(),
            'active' => true,
        ]);

        $legacyOld = $user->createToken('legacy_old');
        PersonalAccessToken::where('id', $legacyOld->accessToken->id)->update([
            'created_at' => now()->subDays(2),
            'expires_at' => null,
        ]);

        $legacyRecent = $user->createToken('legacy_recent');
        PersonalAccessToken::where('id', $legacyRecent->accessToken->id)->update([
            'created_at' => now()->subHour(),
            'expires_at' => null,
        ]);

        $explicit = $user->createToken('explicit');
        $explicitExpiry = now()->addDays(7)->startOfSecond();
        PersonalAccessToken::where('id', $explicit->accessToken->id)->update([
            'created_at' => now()->subDays(2),
            'expires_at' => $explicitExpiry,
        ]);

        $migration = require database_path('migrations/2026_12_23_100000_backfill_expires_at_personal_access_tokens.php');
        $migration->up();

        $old = PersonalAccessToken::find($legacyOld->accessToken->id);
        $this->assertEqualsWithDelta(
            now()->subDays(2)->addMinutes(config('sanctum.token_lifetime'))->timestamp,
            $old->expires_at->timestamp,
            5
        );
        $this->assertTrue($old->expires_at->isPast());

        $recent = PersonalAccessToken::find($legacyRecent->accessToken->id);
        $this->assertEqualsWithDelta(
            now()->subHour()->addMinutes(config('sanctum.token_lifetime'))->timestamp,
            $recent->expires_at->timestamp,
            5
        );
        $this->assertTrue($recent->expires_at->isFuture());

        // Baris yang sudah punya expires_at tidak boleh berubah
        $this->assertSame(
            $explicitExpiry->timestamp,
            PersonalAccessToken::find($explicit->accessToken->id)->expires_at->timestamp
        );

        $this->assertSame(0, DB::table('personal_access_tokens')->whereNull('expires_at')
            ->where('tokenable_id', $user->id)->count());
    }
}
