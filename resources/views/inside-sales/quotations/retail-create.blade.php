<x-app-layout>
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ __('Create Retail Quotation') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Direct order without a project lead task.') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-icon-button as="a" icon="search" href="{{ route('inside-sales.quotations.create-draft', ['mode' => 'project']) }}" label="{{ __('From Project Lead') }}" title="{{ __('Create from project lead') }}" />
            <x-back-button :href="route('inside-sales.quotations.index')" :label="__('Back')" />
        </div>
    </div>

    <div class="mb-5 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-200">
        {{ __('Retail quotations can be created without a project task. Pick an existing customer or type the name manually, then fill the items.') }}
        <a href="{{ route('inside-sales.quotations.create-draft', ['mode' => 'project']) }}"
           class="mt-1 block font-semibold underline">
            {{ __('Choose the lead you want to create a quotation for.') }}
        </a>
    </div>

    @if($errors->any())
        <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
            {{ __('Please check the quotation data below.') }}
        </div>
    @endif

    <form action="{{ route('inside-sales.quotations.retail.store') }}" method="POST" enctype="multipart/form-data"
          class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90 sm:p-6">
        @csrf
        @include('sales.proposals._form', [
            'lead' => null,
            'proposal' => null,
            'itemsRequired' => true,
            'retailMode' => true,
            'customers' => $customers ?? collect(),
            'salesOwners' => $salesOwners ?? collect(),
        ])

        <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-4 dark:border-slate-700/60">
            <x-secondary-button as="a" :href="route('inside-sales.quotations.index')">{{ __('Cancel') }}</x-secondary-button>
            <x-primary-button type="submit">{{ __('Save Quotation') }}</x-primary-button>
        </div>
    </form>
</x-app-layout>
