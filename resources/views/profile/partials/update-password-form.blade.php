<section x-data="{ showCurrent: false, showNew: false, showConfirm: false }">
    <header class="flex items-start gap-3.5 pb-5 border-b border-slate-100">
        <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
        </div>
        <div>
            <h2 class="text-lg font-black text-slate-900 leading-tight">
                {{ __('Update Password') }}
            </h2>
            <p class="mt-0.5 text-xs text-slate-500">
                {{ __('Use a strong password of at least 8 characters to keep your account safe.') }}
            </p>
        </div>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-5 space-y-4">
        @csrf
        @method('put')

        <div>
            <label for="update_password_current_password" class="block text-xs font-black text-slate-700 mb-1.5">{{ __('Current Password') }}</label>
            <div class="relative">
                <input id="update_password_current_password" name="current_password" :type="showCurrent ? 'text' : 'password'" autocomplete="current-password"
                       class="block w-full pl-4 pr-12 py-3 text-base sm:text-sm font-semibold rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-500/30 transition" />
                <button type="button" @click="showCurrent = !showCurrent" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-500 hover:text-slate-800 cursor-pointer" x-text="showCurrent ? 'Hide' : 'Show'"></button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1.5" />
        </div>

        <div>
            <label for="update_password_password" class="block text-xs font-black text-slate-700 mb-1.5">{{ __('New Password') }}</label>
            <div class="relative">
                <input id="update_password_password" name="password" :type="showNew ? 'text' : 'password'" autocomplete="new-password"
                       class="block w-full pl-4 pr-12 py-3 text-base sm:text-sm font-semibold rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-500/30 transition" />
                <button type="button" @click="showNew = !showNew" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-500 hover:text-slate-800 cursor-pointer" x-text="showNew ? 'Hide' : 'Show'"></button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-1.5" />
        </div>

        <div>
            <label for="update_password_password_confirmation" class="block text-xs font-black text-slate-700 mb-1.5">{{ __('Confirm New Password') }}</label>
            <div class="relative">
                <input id="update_password_password_confirmation" name="password_confirmation" :type="showConfirm ? 'text' : 'password'" autocomplete="new-password"
                       class="block w-full pl-4 pr-12 py-3 text-base sm:text-sm font-semibold rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-500/30 transition" />
                <button type="button" @click="showConfirm = !showConfirm" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-500 hover:text-slate-800 cursor-pointer" x-text="showConfirm ? 'Hide' : 'Show'"></button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1.5" />
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center gap-3 pt-2">
            <button type="submit" class="w-full sm:w-auto px-7 py-3 rounded-2xl bg-slate-900 hover:bg-amber-600 active:scale-[0.98] text-white text-xs font-black shadow-md transition cursor-pointer">
                {{ __('Update Password') }}
            </button>

            @if (session('status') === 'password-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 3000)"
                   class="text-xs font-bold text-emerald-600 flex items-center justify-center sm:justify-start gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                    {{ __('Password updated.') }}
                </p>
            @endif
        </div>
    </form>
</section>
