<x-app-layout>
    <div class="space-y-5 pb-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-medium text-content-tertiary">
                    <a href="{{ route('admin.suppliers.index') }}" class="text-accent-700 hover:underline dark:text-accent-300">{{ __('Suppliers') }}</a>
                    <span aria-hidden="true">/</span>
                    {{ __('Edit Supplier') }}
                </p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-content-primary">{{ __('Edit Supplier') }}</h1>
            </div>
            <div class="shrink-0">
                <x-back-button href="{{ route('admin.suppliers.index') }}" />
            </div>
        </div>

        <form action="{{ route('admin.suppliers.update', $supplier) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700/60 dark:bg-slate-800/90 lg:col-span-2">
                    @include('suppliers._form', ['supplier' => $supplier])
                </section>

                <aside class="space-y-5">
                    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700/60 dark:bg-slate-800/90">
                        @include('suppliers._status', ['supplier' => $supplier])
                    </section>
                </aside>
            </div>

            <div class="sticky bottom-0 z-20 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-[var(--card-bg)] p-4 shadow-lg shadow-slate-900/10 dark:border-slate-700 dark:shadow-black/30 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-content-tertiary">{{ __('Fields marked with * are required.') }}</p>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center">
                    <x-secondary-button as="a" href="{{ route('admin.suppliers.index') }}">{{ __('Cancel') }}</x-secondary-button>
                    <x-primary-button type="submit">{{ __('Save') }}</x-primary-button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
