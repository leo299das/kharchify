<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(Request $request): View
    {
        if ($request->filled('ref')) {
            session(['referral_code' => strtoupper(trim($request->ref))]);
        }
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $refCode = strtoupper(trim((string) $request->input('referral_code', session('referral_code', ''))));
        $referrer = $refCode !== '' ? User::where('referral_code', $refCode)->first() : null;

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'plan' => User::PLAN_FREE,
            'referred_by' => $referrer?->id,
        ]);

        $user->ensureReferralCode();
        session()->forget('referral_code');

        \App\Models\UserNotification::send(
            $user->id,
            '🎉 Welcome to Kharchify 0.2!',
            'Log your first expense to start your 🔥 streak, or activate your free 7-day Pro trial on the Plans page.',
            'success',
            route('plans.show')
        );

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
