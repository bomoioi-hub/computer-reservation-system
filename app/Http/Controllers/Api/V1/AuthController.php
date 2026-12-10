<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Support\AuditLogger;
use App\Domain\Support\SettingsService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /** POST /api/v1/auth/token — tukar email+password dengan Bearer token. */
    public function token(Request $request, SettingsService $settings)
    {
        abort_unless($settings->bool('api_enabled'), 503, 'API dinonaktifkan.');
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string'], 'device_name' => ['required', 'string', 'max:60']]);
        $user = User::query()->where('email', $data['email'])->first();

        if (! $user || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            AuditLogger::log('api.login_failed', null, [], ['email' => $data['email']]);

            return response()->json(['error' => ['code' => 'invalid_credentials', 'message' => 'Kredensial tidak valid.']], 401);
        }
        $token = $user->createToken($data['device_name'], ['*'], now()->addDays(30));
        AuditLogger::log('api.token_issued', $user, [], ['device' => $data['device_name']], $user->id);

        return response()->json(['data' => ['token' => $token->plainTextToken, 'type' => 'Bearer', 'expires_at' => $token->accessToken->expires_at?->toIso8601String()]], 201);
    }

    public function me(Request $request)
    {
        $user = $request->user()->load('roles');

        return response()->json(['data' => [
            'id' => $user->id, 'name' => $user->name, 'email' => $user->email,
            'roles' => $user->roles->pluck('slug'), 'permissions' => $user->isSuperAdmin() ? ['*'] : $user->permissionSlugs(),
        ]]);
    }

    public function revoke(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['data' => ['revoked' => true]]);
    }
}
