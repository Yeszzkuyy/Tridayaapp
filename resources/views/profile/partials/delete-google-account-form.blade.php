<section class="rounded-2xl border border-red-200 bg-white p-6 shadow-sm dark:border-red-900/50 dark:bg-slate-800">
    <header>
        <h2 class="text-lg font-bold text-slate-800 dark:text-white">
            {{ __('Delete Account') }}
        </h2>

        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
            {{ __('You signed in with Google. To delete your account, confirm your email address below. An administrator can restore it from Trash if needed.') }}
        </p>
    </header>

    @if($user->deletionBlockReason())
        <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            {{ __('This account is protected and cannot be deleted from this page. Please contact an administrator.') }}
        </p>
    @else
        <x-danger-button
            class="mt-4"
            x-data=""
            x-on:click.prevent="$dispatch('open-modal', 'confirm-google-user-deletion')"
        >{{ __('Delete Account') }}</x-danger-button>

        <x-modal name="confirm-google-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
            <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
                @csrf
                @method('delete')

                <h2 class="text-lg font-bold text-slate-800 dark:text-white">
                    {{ __('Are you sure you want to delete your account?') }}
                </h2>

                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('This will delete your account and sign you out. Type your email address to confirm.') }}
                </p>

                <div class="mt-6">
                    <x-input-label for="confirm_email" :value="__('Email')" class="sr-only" />

                    <x-text-input
                        id="confirm_email"
                        name="confirm_email"
                        type="email"
                        class="mt-1 block w-3/4"
                        :placeholder="__('Type your email address to confirm')"
                        autocomplete="email"
                    />

                    <x-input-error :messages="$errors->userDeletion->get('confirm_email')" class="mt-2" />
                </div>

                <div class="mt-6 flex justify-end">
                    <x-secondary-button x-on:click="$dispatch('close')">
                        {{ __('Cancel') }}
                    </x-secondary-button>

                    <x-danger-button class="ms-3">
                        {{ __('Delete Account') }}
                    </x-danger-button>
                </div>
            </form>
        </x-modal>
    @endif
</section>
