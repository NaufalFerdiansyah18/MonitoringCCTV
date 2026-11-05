<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'login' => ['required_without:email', 'string'],
            'email' => ['required_without:login', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required_without' => 'Email atau username wajib diisi.',
            'email.required_without' => 'Email atau username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $loginInput = trim((string) ($request->input('login') ?? $request->input('email')));
        $password = (string) $request->input('password');
        $remember = $request->boolean('remember');

        // Coba autentikasi menggunakan email, username, atau name
        $authenticated = Auth::attempt(['email' => $loginInput, 'password' => $password], $remember)
            || Auth::attempt(['username' => $loginInput, 'password' => $password], $remember)
            || Auth::attempt(['name' => $loginInput, 'password' => $password], $remember);

        if ($authenticated) {
            $request->session()->regenerate();
            $request->session()->put('just_logged_in', true);

            return redirect()->intended(route('dashboard'));
        }

        return back()
            ->withErrors([
                'email' => 'Email/Username atau password salah.',
                'login' => 'Email/Username atau password salah.',
            ])
            ->onlyInput('email', 'login');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
