<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ForcePasswordController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! (bool) $user->must_change_password) {
            return redirect()->route('dashboard');
        }

        return view('layouts.pages.auth.force-password', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $validated = $request->validate([
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (strtolower(trim((string) $value)) === 'password' || trim((string) $value) === '12345678') {
                        $fail('Password baru tidak boleh menggunakan password default yang terlalu lemah.');
                    }
                },
            ],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal 8 karakter.',
        ]);

        $user->forceFill([
            'password' => $validated['password'],
            'must_change_password' => false,
        ])->save();

        ActivityLog::record(
            $user,
            'security',
            'Mengganti password wajib saat login pertama',
            "Pengguna {$user->username} berhasil memperbarui password default.",
            'success',
        );

        return redirect()
            ->route('dashboard')
            ->with('success', 'Password baru Anda berhasil disimpan. Akun Anda kini lebih aman.');
    }
}
