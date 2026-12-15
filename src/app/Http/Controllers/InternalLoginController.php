<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InternalLoginController extends Controller
{
    public function show(): View|RedirectResponse
    {
        return session('internal_authenticated')
            ? to_route('clients.index')
            : view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string', 'max:1024']]);
        $hash = config('internal_access.password_hash');

        if (! is_string($hash) || $hash === '' || ! password_verify($data['password'], $hash)) {
            return back()->withErrors(['password' => 'Password non valida.']);
        }

        $request->session()->regenerate();
        $request->session()->put('internal_authenticated', true);

        return to_route('clients.index');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
