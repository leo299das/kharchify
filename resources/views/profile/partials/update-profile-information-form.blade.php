<section>
    <header class="flex items-start gap-3.5 pb-5 border-b border-slate-100">
        <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
        </div>
        <div>
            <h2 class="text-lg font-black text-slate-900 leading-tight">
                {{ __('Profile Information') }}
            </h2>
            <p class="mt-0.5 text-xs text-slate-500">
                {{ __('Update your display name and email address.') }}
            </p>
        </div>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-5 space-y-4">
        @csrf
        @method('patch')

        <div>
            <label for="name" class="block text-xs font-black text-slate-700 mb-1.5">{{ __('Full Name') }}</label>
            <input id="name" name="name" type="text"
                   value="{{ old('name', $user->name) }}" required autofocus autocomplete="name"
                   class="block w-full px-4 py-3 text-base sm:text-sm font-semibold rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition" />
            <x-input-error class="mt-1.5" :messages="$errors->get('name')" />
        </div>

        <div>
            <label for="email" class="block text-xs font-black text-slate-700 mb-1.5">{{ __('Email Address') }}</label>
            <input id="email" name="email" type="email"
                   value="{{ old('email', $user->email) }}" required autocomplete="username"
                   class="block w-full px-4 py-3 text-base sm:text-sm font-semibold rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition" />
            <x-input-error class="mt-1.5" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-3 p-4 bg-amber-50 rounded-2xl border border-amber-200 space-y-1.5">
                    <p class="text-xs font-bold text-amber-900">{{ __('Your email address is unverified.') }}</p>
                    <button form="send-verification" class="text-xs font-black text-amber-700 underline underline-offset-2 hover:text-amber-900 cursor-pointer">
                        {{ __('Re-send Verification Email') }}
                    </button>
                    @if (session('status') === 'verification-link-sent')
                        <p class="text-xs font-bold text-emerald-700">{{ __('✓ Verification link sent to your inbox.') }}</p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center gap-3 pt-2">
            <button type="submit" class="w-full sm:w-auto px-7 py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] text-white text-xs font-black shadow-md shadow-indigo-600/20 transition cursor-pointer">
                {{ __('Save Changes') }}
            </button>

            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 3000)"
                   class="text-xs font-bold text-emerald-600 flex items-center justify-center sm:justify-start gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                    {{ __('Profile updated successfully.') }}
                </p>
            @endif
        </div>
    </form>
</section>
