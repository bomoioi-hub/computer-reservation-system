<?php

namespace App\Http\Controllers;

use App\Domain\Support\AuditLogger;
use App\Domain\Support\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request, SettingsService $settings)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(max(8, $settings->int('password_min_length', 8)))->letters()->numbers()],
        ]);
        $user->fill(['name' => $data['name'], 'phone' => $data['phone'] ?? null]);
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
            AuditLogger::log('user.password_changed', $user);
        }
        $user->save();

        return back()->with('success', 'Profil diperbarui.');
    }
}
