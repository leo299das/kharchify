<section>
    <header class="flex items-start gap-3.5 pb-5 border-b border-rose-100">
        <div class="w-10 h-10 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
        </div>
        <div>
            <h2 class="text-lg font-black text-slate-900 leading-tight">
                {{ __('Delete Account') }}
            </h2>
            <p class="mt-0.5 text-xs text-slate-500">
                {{ __('Permanently remove your account, expenses, goals, and all saved data.') }}
            </p>
        </div>
    </header>

    <div class="mt-5 p-4 rounded-2xl bg-rose-50/70 border border-rose-100 space-y-2 text-xs text-rose-900">
        <p class="font-black">Before you delete your account:</p>
        <ul class="list-disc list-inside space-y-1 text-rose-800/90">
            <li>Export any PDF statements or CSV backups you want to keep.</li>
            <li>This action cannot be undone once confirmed.</li>
        </ul>
    </div>

    <div class="mt-5">
        <button type="button"
                x-data=""
                x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
                class="w-full sm:w-auto px-6 py-3 rounded-2xl bg-rose-600 hover:bg-rose-700 active:scale-[0.98] text-white text-xs font-black shadow-md shadow-rose-600/20 transition cursor-pointer">
            {{ __('Delete Account Permanently') }}
        </button>
    </div>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 sm:p-7 bg-white rounded-3xl space-y-4">
            @csrf
            @method('delete')

            <div class="flex items-center gap-3 text-rose-600">
                <div class="w-10 h-10 rounded-2xl bg-rose-50 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-black text-slate-900">{{ __('Confirm Account Deletion') }}</h2>
                    <p class="text-xs text-slate-500">{{ __('Enter your password to permanently delete everything.') }}</p>
                </div>
            </div>

            <div>
                <label for="delete_account_password" class="sr-only">{{ __('Password') }}</label>
                <input id="delete_account_password" name="password" type="password"
                       placeholder="{{ __('Enter your password...') }}"
                       class="block w-full px-4 py-3 text-base sm:text-sm font-semibold rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-500/30 transition" />
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1.5" />
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
                <button type="button" x-on:click="$dispatch('close')"
                        class="w-full sm:w-auto px-5 py-3 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                    {{ __('Cancel') }}
                </button>
                <button type="submit"
                        class="w-full sm:w-auto px-6 py-3 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black shadow-md shadow-rose-600/20 transition cursor-pointer">
                    {{ __('Permanently Delete') }}
                </button>
            </div>
        </form>
    </x-modal>
</section>
