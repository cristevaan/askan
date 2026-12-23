<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');
        $normalizedEmail = mb_strtolower(trim($credentials['email']));

        if (! Auth::attempt($credentials, $remember)) {
            $isAdminEmail = User::query()
                ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
                ->where('role', UserRole::Admin)
                ->exists();

            if ($isAdminEmail) {
                Log::warning('admin.login.failed', [
                    'email' => $normalizedEmail,
                    'ip' => $request->ip(),
                ]);
            }

            return back()
                ->withErrors([
                    'email' => 'Email atau kata sandi yang Anda masukkan tidak sesuai.',
                ])
                ->onlyInput('email');
        }

        $user = $request->user();

        if ($user->is_suspended) {
            if ($user->isAdmin()) {
                Log::warning('admin.login.failed', [
                    'email' => $user->email,
                    'ip' => $request->ip(),
                    'reason' => 'suspended',
                ]);
            }

            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors([
                    'email' => 'Akun Anda sedang ditangguhkan. Silakan hubungi Admin untuk informasi lebih lanjut.',
                ])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        if ($user->isAdmin()) {
            Log::info('admin.login.succeeded', [
                'admin_id' => $user->id,
                'email' => $user->email,
                'ip' => $request->ip(),
            ]);
        }

        return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'tickets.index');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
