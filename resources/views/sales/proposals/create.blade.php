<x-app-layout>
    @php
        $retailMode = $retailMode ?? false;
        $lead = $lead ?? null;
        $leadTask = $leadTask ?? null;
        $isRetailForm = old('is_retail', $retailMode || ($lead?->opportunity_type === 'retail')) === '1'
            || old('is_retail') === 1
            || ($retailMode && old('is_retail') === null);
        $action = $formAction ?? route('sales.proposals.store');
        $cancelTo = $cancelUrl ?? ($lead ? route('leads.show', $lead) : route('sales.proposals.index'));
        $heading = $retailMode ? __('Create Retail Quotation') : __('Create Quotation');
        $subheading = $lead
            ? ($lead->customer?->name ?? 'Lead #'.$lead->id)
            : __('Direct order for a walk-in / retail customer.');
    @endphp
    <div>
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-800 dark:text-slate-100">{{ $heading }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $subheading }}</p>
                @if($leadTask)
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Request') }} #{{ $leadTask->id }} · {{ $leadTask->title }}
                    </p>
                @endif
            </div>
            <x-back-button :href="$cancelTo" />
        </div>

        @if($completedTech ?? null)
            <div class="mb-4 rounded-2xl border border-green-200 bg-green-50 p-4 dark:border-green-800 dark:bg-green-900/20">
                <p class="text-xs font-semibold uppercase text-green-700 dark:text-green-300">{{ __('Technical Results Reference') }}</p>
                <p class="mt-1 whitespace-pre-wrap text-sm">{{ $completedTech->technical_result }}</p>
            </div>
        @endif

        @if(!empty($quantityWarnings))
            <div class="mb-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-200">
                <p class="font-semibold">{{ __('Check item quantities') }}</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-5">
                    @foreach($quantityWarnings as $warning)
                        <li>{{ $warning }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-600 dark:bg-slate-800">
            @if($priceRequest ?? null)
                <div class="mb-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-200">
                    {{ __('This quotation will be linked to Price Request #:id.', ['id' => $priceRequest->id]) }}
                    <a href="{{ route('sales.price-requests.show', $priceRequest) }}" class="font-semibold underline">{{ __('Open price request') }}</a>
                </div>
            @endif

            <form action="{{ $action }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @if($leadTask)
                    <input type="hidden" name="lead_task_id" value="{{ $leadTask->id }}">
                @endif
                @if($priceRequest ?? null)
                    <input type="hidden" name="price_request_id" value="{{ $priceRequest->id }}">
                @endif

                @include('sales.proposals._form', [
                    'lead' => $lead,
                    'proposal' => null,
                    'retailMode' => $retailMode,
                    'customers' => $customers ?? collect(),
                    'prefillItems' => $prefillItems ?? [],
                    'prefillDescription' => $prefillDescription ?? '',
                    'prefillNotes' => $prefillNotes ?? '',
                    'salesOwners' => $salesOwners ?? null,
                    'itemsRequired' => true,
                ])

                <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-600">
                    <label for="quotation_file" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                        {{ __('Quotation File') }}
                        <span class="text-xs font-normal text-slate-400">({{ __('optional if items are filled') }})</span>
                    </label>
                    <input id="quotation_file" type="file" name="quotation_file"
                           accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv"
                           class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/60 dark:text-slate-200">
                    <p class="mt-1 text-xs text-slate-400">{{ __('Upload the official quotation file (PDF/Word/Excel/image, max 10MB).') }}</p>
                    @error('quotation_file') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <x-secondary-button as="a" :href="$cancelTo">{{ __('Cancel') }}</x-secondary-button>
                    <x-primary-button>{{ __('Save') }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
