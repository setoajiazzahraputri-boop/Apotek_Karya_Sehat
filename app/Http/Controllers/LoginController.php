<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.masuk');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (! Auth::attempt($credentials)) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = Auth::user();
        $isAdmin = $user?->role === 'admin';
        $dashboardRoute = match ($user?->role) {
            'admin' => 'admin.dashboard',
            default => 'pelanggan.dashboard',
        };

        $fallbackUrl = Route::has($dashboardRoute) ? route($dashboardRoute) : route('home');
        $intendedPath = parse_url((string) $request->session()->get('url.intended'), PHP_URL_PATH);

        if (! $isAdmin && (
            $intendedPath === '/admin'
            || (is_string($intendedPath) && str_starts_with($intendedPath, '/admin/'))
        )) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended($fallbackUrl);
    }
}
