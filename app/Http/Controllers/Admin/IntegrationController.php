<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Payment\PaymentGatewayManager;
use App\Domain\Support\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

/** API Integration: status adapter (jujur: sandbox/planned) dan manajemen token API. */
class IntegrationController extends Controller
{
    public function index(PaymentGatewayManager $gateways)
    {
        return view('admin.integrations', [
            'integrations' => config('crs.integrations'),
            'adapters' => collect(PaymentGatewayManager::METHODS)->map(fn ($label, $m) => $gateways->for($m)),
            'tokens' => PersonalAccessToken::query()->with('tokenable')->latest('id')->get(),
            'users' => User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function createToken(Request $request)
    {
        $data = $request->validate(['user_id' => ['required', 'exists:users,id'], 'name' => ['required', 'string', 'max:60']]);
        $user = User::query()->findOrFail($data['user_id']);
        abort_if($user->isSuperAdmin() && ! $request->user()->isSuperAdmin(), 403);
        $token = $user->createToken($data['name'], ['*'], now()->addYear());
        AuditLogger::log('api.token_created', $user, [], ['name' => $data['name']]);

        return back()->with('token', $token->plainTextToken)->with('success', 'Token dibuat. Salin sekarang — token tidak akan ditampilkan lagi.');
    }

    public function revokeToken(PersonalAccessToken $token)
    {
        AuditLogger::log('api.token_revoked', null, ['name' => $token->name, 'user_id' => $token->tokenable_id]);
        $token->delete();

        return back()->with('success', 'Token dicabut.');
    }
}
