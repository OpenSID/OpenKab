<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Token\RevokeTokenRequest;
use App\Http\Requests\Token\RotateTokenRequest;
use App\Models\RefreshToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class TokenController extends Controller
{
    /**
     * Display a listing of user's tokens.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(max((int) $request->query('per_page', 50), 1), 100);
        $tokens = $user->tokens()->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'message' => 'Daftar token berhasil diambil',
            'meta' => [
                'current_page' => $tokens->currentPage(),
                'last_page' => $tokens->lastPage(),
                'per_page' => $tokens->perPage(),
                'total' => $tokens->total(),
            ],
            'data' => $tokens->getCollection()->map(function ($token) {
                return [
                    'id' => $token->id,
                    'name' => $token->name,
                    'abilities' => $token->abilities,
                    'created_at' => $token->created_at,
                    'expires_at' => $token->expires_at,
                    'last_used_at' => $token->last_used_at,
                    'ip_address' => $token->ip_address,
                    'user_agent' => $token->user_agent,
                    'is_expired' => $token->expires_at && $token->expires_at->isPast(),
                ];
            }),
        ]);
    }

    /**
     * Display the specified token details.
     */
    public function show(Request $request, int $tokenId): JsonResponse
    {
        $user = $request->user();
        $token = $user->tokens()->find($tokenId);

        if (! $token) {
            return response()->json([
                'message' => 'Token tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'message' => 'Detail token berhasil diambil',
            'data' => [
                'id' => $token->id,
                'name' => $token->name,
                'abilities' => $token->abilities,
                'created_at' => $token->created_at,
                'expires_at' => $token->expires_at,
                'last_used_at' => $token->last_used_at,
                'ip_address' => $token->ip_address,
                'user_agent' => $token->user_agent,
                'is_expired' => $token->expires_at && $token->expires_at->isPast(),
            ],
        ]);
    }

    /**
     * Revoke the specified token.
     */
    public function revoke(RevokeTokenRequest $request): JsonResponse
    {
        $user = $request->user();
        $tokenId = $request->validated('token_id');
        $token = $user->tokens()->find($tokenId);

        if (! $token) {
            return response()->json([
                'message' => 'Token tidak ditemukan',
            ], 404);
        }

        // Prevent revoking the token currently being used
        $currentToken = $user->currentAccessToken();
        if ($currentToken instanceof PersonalAccessToken && $currentToken->id === $tokenId) {
            return response()->json([
                'message' => 'Tidak dapat mencabut token yang sedang aktif. Gunakan endpoint rotate untuk membuat token baru.',
            ], 400);
        }

        RefreshToken::revokeByAccessTokenIds([$token->id], 'token_revoked');
        $token->delete();

        activity('token')
            ->causedBy($user)
            ->withProperties([
                'token_id' => $tokenId,
                'token_name' => $token->name,
                'action' => 'revoke',
            ])
            ->log('Token API dicabut');

        return response()->json([
            'message' => 'Token berhasil dicabut',
        ]);
    }

    /**
     * Rotate the specified token (revoke and create new one).
     */
    public function rotate(RotateTokenRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $tokenId = $validated['token_id'];
        $tokenName = $validated['token_name'] ?? 'rotated_token';

        $oldToken = $user->tokens()->find($tokenId);

        if (! $oldToken) {
            return response()->json([
                'message' => 'Token tidak ditemukan',
            ], 404);
        }

        // Get old token abilities
        $abilities = $oldToken->abilities ?? ['*'];

        // Token hasil rotasi mewarisi masa berlaku token lama, agar rotasi berulang
        // tidak memperpanjang umur token yang bocor. Token lama tanpa expires_at
        // (default Sanctum, mis. token yang dibuat sebelum fitur ini) diberi masa berlaku
        // default, supaya rotasi tidak menghasilkan token yang tidak pernah kedaluwarsa.
        $expiresAt = $oldToken->expires_at ?? now()->addMinutes(config('sanctum.token_lifetime'));

        // Pembuatan token baru dan penghapusan token lama harus berhasil bersama-sama.
        // Jika salah satu gagal, keduanya dibatalkan agar user tidak kehilangan token lama
        // tanpa mendapat pengganti.
        $newToken = DB::transaction(function () use ($user, $oldToken, $tokenName, $abilities, $expiresAt, $request) {
            // Create new token with same abilities
            $newToken = $user->createToken($tokenName, $abilities);

            // Update metadata for new token using forceFill since ip_address and user_agent are not fillable
            $newTokenModel = PersonalAccessToken::find($newToken->accessToken->id);
            $newTokenModel->forceFill([
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'expires_at' => $expiresAt,
            ]);
            $newTokenModel->save();

            // Revoke old token beserta refresh token yang terikat padanya
            RefreshToken::revokeByAccessTokenIds([$oldToken->id], 'token_rotated');
            $oldToken->delete();

            return $newToken;
        });

        activity('token')
            ->causedBy($user)
            ->withProperties([
                'old_token_id' => $tokenId,
                'old_token_name' => $oldToken->name,
                'new_token_name' => $tokenName,
                'action' => 'rotate',
            ])
            ->log('Token API dirotasi');

        return response()->json([
            'message' => 'Token berhasil dirotasi',
            'data' => [
                'access_token' => $newToken->plainTextToken,
                'token_type' => 'Bearer',
                // Sisa masa berlaku dalam detik; null jika token lama tidak punya masa berlaku.
                'expires_in' => $expiresAt ? max(0, $expiresAt->getTimestamp() - now()->getTimestamp()) : null,
            ],
        ]);
    }

    /**
     * Revoke all user's tokens except current one.
     */
    public function revokeAll(Request $request): JsonResponse
    {
        $user = $request->user();
        $currentToken = $user->currentAccessToken();

        // Delete all tokens except current
        $tokensToDelete = $user->tokens()
            ->when($currentToken instanceof PersonalAccessToken, function ($query) use ($currentToken) {
                return $query->where('id', '!=', $currentToken->id);
            });

        RefreshToken::revokeByAccessTokenIds((clone $tokensToDelete)->pluck('id')->all(), 'token_revoke_all');
        $deletedCount = $tokensToDelete->delete();

        activity('token')
            ->causedBy($user)
            ->withProperties([
                'deleted_count' => $deletedCount,
                'action' => 'revoke_all',
            ])
            ->log('Semua token API dicabut');

        return response()->json([
            'message' => "Berhasil mencabut {$deletedCount} token",
        ]);
    }

    /**
     * Revoke all tokens including current one (logout from all devices).
     */
    public function revokeAllIncludingCurrent(Request $request): JsonResponse
    {
        $user = $request->user();
        $tokenIds = $user->tokens()->pluck('id')->all();
        RefreshToken::revokeByAccessTokenIds($tokenIds, 'token_revoke_all_including_current');
        $deletedCount = $user->tokens()->delete();

        activity('token')
            ->causedBy($user)
            ->withProperties([
                'deleted_count' => $deletedCount,
                'action' => 'revoke_all_including_current',
            ])
            ->log('Semua token API dicabut termasuk token saat ini');

        return response()->json([
            'message' => "Berhasil mencabut {$deletedCount} token. Anda akan logout setelah response ini.",
        ]);
    }
}
