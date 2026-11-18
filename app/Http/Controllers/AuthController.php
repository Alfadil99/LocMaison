<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function create() { return view('auth.register'); }
    public function loginForm() { return view('auth.login'); }
    public function forgotForm() { return view('auth.forgot-password'); }
    public function resetForm(Request $request, string $token) { return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]); }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        $status = Password::sendResetLink($request->only('email'));
        return back()->with($status === Password::RESET_LINK_SENT ? 'status' : 'error', __($status));
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate(['token' => ['required'], 'email' => ['required', 'email'], 'password' => ['required', 'confirmed', 'min:8']]);
        $status = Password::reset($data, function ($user, $password) {
            $user->forceFill(['password' => Hash::make($password)])->save();
            $user->setRememberToken(Str::random(60));
            $user->save();
        });
        return $status === Password::PASSWORD_RESET ? redirect()->route('login')->with('status', __($status)) : back()->withErrors(['email' => __($status)]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', 'min:8'], 'role' => ['required', Rule::in(['tenant', 'landlord', 'agency'])],
        ]);
        $user = \App\Models\User::create($data + ['status' => 'active']);
        if ($user->role === 'agency') {
            Agency::create(['user_id' => $user->id, 'name' => $user->name, 'slug' => Str::slug($user->name).'-'.Str::lower(Str::random(5)), 'email' => $user->email, 'status' => 'pending']);
        }
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('dashboard')->with('status', $user->role === 'agency' ? 'Compte créé. Votre agence sera visible après validation.' : 'Bienvenue sur LocMaison.');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        if (! Auth::attempt($credentials, $request->boolean('remember'))) return back()->withErrors(['email' => 'Identifiants incorrects.'])->onlyInput('email');
        if (auth()->user()->status !== 'active') { Auth::logout(); return back()->withErrors(['email' => 'Ce compte est suspendu ou en attente de validation.']); }
        $request->session()->regenerate();
        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect()->route('home');
    }
}
