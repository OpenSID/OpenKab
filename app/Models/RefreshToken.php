<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RefreshToken extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'refresh_token',
        'access_token_id',
        'ip_address',
        'user_agent',
        'expires_at',
        'is_revoked',
        'revoked_at',
        'revoked_reason',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
        'is_revoked' => 'boolean',
    ];

    /**
     * Get the user that owns the refresh token.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if the refresh token is expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * Check if the refresh token is valid (not expired and not revoked).
     */
    public function isValid(): bool
    {
        return ! $this->is_revoked && ! $this->isExpired();
    }

    /**
     * Revoke the refresh token.
     */
    public function revoke(string $reason = null): void
    {
        $this->update([
            'is_revoked' => true,
            'revoked_at' => now(),
            'revoked_reason' => $reason,
        ]);
    }

    /**
     * Refresh token disimpan dalam bentuk hash SHA-256. Nilai plaintext hanya ada di
     * respons ke klien dan tidak pernah ditulis ke database.
     */
    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    /**
     * Terbitkan refresh token baru untuk user dan kembalikan nilai plaintext-nya.
     */
    public static function issue(User $user, int|string $accessTokenId, Request $request): string
    {
        $plainToken = Str::random(100);

        static::create([
            'user_id' => $user->id,
            'refresh_token' => static::hashToken($plainToken),
            'access_token_id' => $accessTokenId,
            'ip_address' => $request->ip() ?? '0.0.0.0',
            'user_agent' => $request->userAgent() ?? 'Unknown',
            'expires_at' => now()->addDays(config('auth.refresh_token_lifetime_days', 30)),
            'is_revoked' => false,
        ]);

        return $plainToken;
    }

    /**
     * Cabut semua refresh token aktif yang terikat ke access token tertentu.
     * Dipanggil sebelum access token dihapus agar refresh token tidak bisa
     * dipakai lagi untuk menerbitkan access token baru.
     *
     * @param  array<int, int|string>  $accessTokenIds
     */
    public static function revokeByAccessTokenIds(array $accessTokenIds, string $reason): int
    {
        if (empty($accessTokenIds)) {
            return 0;
        }

        return static::whereIn('access_token_id', $accessTokenIds)
            ->where('is_revoked', false)
            ->update([
                'is_revoked' => true,
                'revoked_at' => now(),
                'revoked_reason' => $reason,
            ]);
    }
}
