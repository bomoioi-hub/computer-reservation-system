<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Support\AuditLogger;
use App\Domain\Support\SettingsService;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function __construct(private SettingsService $settings) {}

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            AuditLogger::log('auth.login_failed', null, [], ['email' => $credentials['email']]);

            return back()->withInput($request->only('email'))->withErrors(['email' => 'Email atau kata sandi salah, atau akun tidak aktif.']);
        }

        $request->session()->regenerate();
        $user = $request->user();
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
        AuditLogger::log('auth.login', $user);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        AuditLogger::log('auth.logout', $request->user());
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showRegister()
    {
        abort_unless($this->settings->bool('registration_enabled'), 404);

        return view('auth.register');
    }

    /** Registrasi mandiri selalu menghasilkan role Customer (tidak bisa memilih role). */
    public function register(Request $request)
    {
        abort_unless($this->settings->bool('registration_enabled'), 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(max(8, $this->settings->int('password_min_length', 8)))->letters()->numbers()],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::query()->create($data);
            $user->roles()->attach(Role::query()->where('slug', Role::CUSTOMER)->value('id'));
            Customer::query()->create([
                'code' => 'CUS-'.str_pad((string) $user->id, 6, '0', STR_PAD_LEFT),
                'user_id' => $user->id, 'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null,
            ]);

            return $user;
        });
        AuditLogger::log('auth.registered', $user, [], [], $user->id);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Selamat datang! Akun Anda berhasil dibuat.');
    }
}
