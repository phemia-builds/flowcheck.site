<?php

namespace App\Http\Controllers\Web;

use Illuminate\Http\RedirectResponse;
use App\Notifications\PlatformAlert;
use App\Support\PlatformAdmins;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('app.dashboard');
        }

        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();
            $user->forceFill(['last_login_at' => now()])->saveQuietly();
            if (!PlatformAdmins::is($user)) {
                PlatformAdmins::notify(new PlatformAlert(
                    'signed_in',
                    "{$user->name} from " . ($user->organisation?->name ?? 'no company') . ' signed in.',
                    route('app.site-activity'),
                    email: (bool) config('services.platform.email_sign_ins'),
                ));
            }

            return redirect()->intended(route('app.dashboard'));
        }

        return back()->withErrors([
            'email' => 'These credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
