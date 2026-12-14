<x-app-layout>
    @php
        $user = auth()->user();
        $isWorker = $user && (int) $task->assigned_to === (int) $user->id;
        $canSeeInside = $user?->can('manage-inside-sales');
        $canGenerateQuotation = $user && (
            $canSeeInside
            || $user->hasRole('super-admin')
        );
        $proposal = $task->proposal;
        $backUrl = $isWorker && $canSeeInside
            ? route('inside-sales.requests.index')
            : (($user?->can('view-sales') || $user?->can('manage-sales-leads'))
                ? route('sales.requests.index', ['tab' => 'inside-sales'])
                : route('lead-tasks.index'));
        $canManageTask = $user && (
            $isWorker
            || (int) $task->created_by === (int) $user->id
            || $user->can('manage-sales-leads')
        );
        $canCancelRequest = $user
            && ! in_array($task->status, ['done', 'cancelled'], true)
            && ! $task->proposal
            && (
                (int) $task->created_by === (int) $user->id
                || $user->can('manage-sales-leads')
            );
        $stepTone = fn (bool $done, bool $active) => $done
            ? 'bg-emerald-500/10 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
            : ($active
                ? 'bg-amber-500/10 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300'
                : 'bg-slate-100 text-slate-500 dark:bg-slate-700/60 dark:text-slate-300');
        $sheetMapping = $proposal?->quotationMapping();
        $sheetUrl = $sheetMapping && filled($sheetMapping->spreadsheet_id)
            ? 'https://docs.google.com/spreadsheets/d/'.$sheetMapping->spreadsheet_id.'/edit'
            : null;
        $waNumber = preg_replace('/\D+/', '', (string) ($task->lead?->customer?->whatsapp ?: $task->lead?->customer?->phone));
        if (str_starts_with($waNumber, '0')) {
            $waNumber = '62'.substr($waNumber, 1);
        }
        $waMessage = $proposal
            ? __('Halo, berikut penawaran :number untuk :customer sebesar Rp :total. Silakan lihat detailnya di :link', [
                'number' => $proposal->proposal_number,
                'customer' => $proposal->customer,
                'total' => number_format((float) $proposal->grand_total, 0, ',', '.'),
                'link' => route('sales.proposals.preview', $proposal),
            ])
            : __('Halo, kami ingin mengirimkan penawaran untuk kebutuhan Anda.');
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-3xl font-bold text-slate-800 dark:text-slate-100">{{ $task->title }}</h1>
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $task->isDocumentRequest() ? 'bg-violet-50 text-violet-700 border border-violet-200 dark:bg-violet-950/40 dark:text-violet-300 dark:border-violet-800/60' : 'bg-accent-500/10 text-accent-700 dark:bg-accent-500/15 dark:text-accent-300' }}">
                    {{ $task->requestTypeBadge() }}
                </span>
            </div>
            <p class="mt-1 text-slate-500 dark:text-slate-400">
                {{ $task->lead?->customer?->name ?? '-' }}
                · {{ \App\Models\Lead::opportunityTypeLabel($task->opportunity_type ?: $task->lead?->opportunity_type) }}
                · {{ $task->senderLabel() }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($task->isDocumentRequest() && $task->status === 'review' && (int) $task->created_by === (int) auth()->id())
                <form action="{{ route('lead-tasks.complete', $task) }}" method="POST"
                      data-confirm="{{ __('The request will be closed as Done and Inside Sales is notified.') }}"
                      data-confirm-title="{{ __('Accept this document?') }}"
                      data-confirm-tone="success"
                      data-confirm-label="{{ __('Yes, accept document') }}">
                    @csrf
                    @method('PATCH')
                    <x-icon-button type="submit" icon="folder-check" label="{{ __('Accept Document') }}" title="{{ __('Accept Document') }}" />
                </form>
            @endif
            <x-task-complete-button :task="$task" />
            @if($canManageTask)
                <x-icon-button as="a" icon="edit" href="{{ route('lead-tasks.edit', $task) }}" title="{{ __('Edit') }}" />
            @endif
            <x-back-button :href="$backUrl" />
        </div>
    </div>

    @if($task->status === 'cancelled')
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 shadow-sm dark:border-red-800/60 dark:bg-red-950/40">
            <p class="text-sm font-semibold text-red-700 dark:text-red-300">{{ __('This request has been cancelled.') }}</p>
            @if($task->cancel_reason)
                <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $task->cancel_reason }}</p>
            @endif
            @if($task->cancelled_at)
                <p class="mt-1 text-xs text-red-700 dark:text-red-300">{{ $task->cancelled_at->format('d M Y H:i') }}</p>
            @endif
        </div>
    @elseif($canCancelRequest)
        <section id="cancel-request" class="mb-6 rounded-2xl border border-red-200 bg-white p-5 shadow-sm dark:border-red-800/60 dark:bg-slate-800">
            <h2 class="text-base font-semibold text-red-700 dark:text-red-300">{{ __('Cancel Request') }}</h2>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ __('The request stays in the list with Cancelled status. Discussion and files are kept.') }}
            </p>
            <form action="{{ route('lead-tasks.cancel', $task) }}" method="POST" class="mt-4"
                  data-confirm="{{ __('The request will be moved to Cancelled and removed from the active queue. Discussion and files stay saved.') }}"
                  data-confirm-title="{{ __('Cancel this request?') }}"
                  data-confirm-tone="danger"
                  data-confirm-label="{{ __('Yes, cancel request') }}"
                  data-confirm-details="{{ json_encode([
                      ['label' => __('Request'), 'value' => $task->title],
                      ['label' => __('Customer'), 'value' => $task->lead?->customer?->name ?? '-'],
                  ], JSON_HEX_QUOT | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE) }}">
                @csrf
                <label for="cancel-reason" class="block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Type Cancel to confirm') }} <span class="text-red-500">*</span></label>
                <input id="cancel-reason" name="reason" type="text" required autocomplete="off" placeholder="Cancel"
                       class="mt-1 w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                @error('reason') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror

                <div class="mt-4">
                    <x-danger-button type="submit">{{ __('Yes, cancel request') }}</x-danger-button>
                </div>
            </form>
        </section>
    @endif

    @php
        $hasProposal = (bool) $proposal;
        $isReady = $hasProposal;
        $isClosed = in_array($task->status, ['done'], true);
        $isDocument = $task->isDocumentRequest();
        $hasDocumentResult = $task->attachments->isNotEmpty();
        $documentReviewed = in_array($task->status, ['review', 'done'], true);
    @endphp
    <div class="mb-6 rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
            <span class="rounded-full px-3 py-1.5 {{ $stepTone(true, false) }}">1. {{ __('Brief from Sales') }}</span>
            @if($isDocument)
                <span class="rounded-full px-3 py-1.5 {{ $stepTone($hasDocumentResult, ! $hasDocumentResult) }}">2. {{ __('Proses Dokumen') }}</span>
                <span class="rounded-full px-3 py-1.5 {{ $stepTone($documentReviewed, $documentReviewed && ! $isClosed) }}">3. {{ __('Review / Cek Sales') }}</span>
            @else
                <span class="rounded-full px-3 py-1.5 {{ $stepTone($hasProposal, ! $hasProposal) }}">2. {{ __('Buat Quotation') }}</span>
                <span class="rounded-full px-3 py-1.5 {{ $stepTone($isReady, $isReady && ! $isClosed) }}">3. {{ __('Quotation Siap') }}</span>
            @endif
        </div>
    </div>

    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-600 dark:bg-slate-800">
        <dl class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <dt class="text-xs text-slate-400">{{ __('Status') }}</dt>
                <dd class="font-medium text-slate-800 dark:text-slate-100">{{ \App\Models\LeadTask::statusLabel($task->status) }}</dd>
            </div>
            <div>
                <dt class="text-xs text-slate-400">{{ __('Priority') }}</dt>
                <dd class="font-medium text-slate-800 dark:text-slate-100">{{ $task->priority ? ucfirst($task->priority) : '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-slate-400">{{ __('Request From') }}</dt>
                <dd class="font-medium text-slate-800 dark:text-slate-100">{{ $task->senderLabel() }}</dd>
            </div>
            <div>
                <dt class="text-xs text-slate-400">{{ __('PIC Inside Sales') }}</dt>
                <dd class="font-medium text-slate-800 dark:text-slate-100">{{ $task->assignee?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-slate-400">{{ __('Sales Owner') }}</dt>
                <dd class="font-medium text-slate-800 dark:text-slate-100">{{ $task->salesOwner()?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-slate-400">{{ __('Due Date') }}</dt>
                <dd class="font-medium text-slate-800 dark:text-slate-100">{{ $task->due_date ? $task->due_date->format('d M Y') : '-' }}</dd>
            </div>
        </dl>

        <h3 class="mb-2 text-sm font-semibold uppercase tracking-wider text-slate-500">{{ __('Brief / Requirement') }}</h3>
        <p class="whitespace-pre-wrap text-slate-700 dark:text-slate-200">{{ $task->description ?: '-' }}</p>

        @if($task->reference_link)
            <div class="mt-4">
                <p class="text-xs text-slate-400">{{ __('Reference Link') }}</p>
                <a href="{{ $task->reference_link }}" target="_blank" rel="noopener noreferrer"
                   class="mt-0.5 inline-flex items-center gap-1.5 break-all text-sm font-medium text-accent-600 hover:text-accent-700 dark:text-accent-400 dark:hover:text-accent-300">
                    <x-icon name="folder" class="h-4 w-4 shrink-0" />
                    {{ $task->reference_link }}
                </a>
            </div>
        @endif

        @if($canManageTask)
            <div class="mt-6 border-t border-slate-100 pt-4 dark:border-slate-700">
                <form action="{{ route('lead-tasks.update', $task) }}" method="POST" class="flex flex-wrap items-end gap-3">
                    @csrf @method('PUT')
                    <input type="hidden" name="title" value="{{ $task->title }}">
                    <input type="hidden" name="assigned_to" value="{{ $task->assigned_to }}">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">{{ __('Change Status') }}</label>
                        <select name="status" class="rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                            @foreach(array_filter(\App\Models\LeadTask::STATUSES, fn ($status) => $status !== 'cancelled' || $task->status === 'cancelled') as $status)
                                <option value="{{ $status }}" @selected($task->status === $status)>
                                    {{ \App\Models\LeadTask::statusLabel($status) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <x-primary-button>{{ __('Save Status') }}</x-primary-button>
                </form>
            </div>
        @endif
    </div>

    {{-- Estimator items: referensi harga, tidak lagi menjadi tabel input dobel. --}}
    @if($estimatorRequest && $estimatorRequest->items->isNotEmpty())
        <div class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4 dark:border-slate-700/60">
                <div class="min-w-0">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-700 dark:text-slate-100">{{ __('Estimator Items') }}</h3>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Request') }} #{{ $estimatorRequest->id }}
                        · {{ \App\Models\EstimatorRequest::statusLabel($estimatorRequest->status) }}
                        · {{ $estimatorRequest->requester?->name ?? '-' }}
                    </p>
                </div>
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-500 dark:bg-slate-700 dark:text-slate-300">
                    {{ $estimatorRequest->items->count() }} {{ __('item(s)') }}
                </span>
            </div>
            <ul class="divide-y divide-slate-100 dark:divide-slate-700/60">
                @foreach($estimatorRequest->items as $estimatorItem)
                    @php
                        $priceLog = $estimatorItem->priceLog;
                        $netCost = $priceLog?->price ?? $estimatorItem->price_before_tax ?? $estimatorItem->price;
                    @endphp
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-slate-800 dark:text-slate-100">{{ $estimatorItem->description }}</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                {{ rtrim(rtrim(number_format((float) $estimatorItem->quantity, 2, ',', '.'), '0'), ',') }} {{ $estimatorItem->unit }}
                                · {{ __('Cost') }}:
                                <span class="font-medium text-slate-800 dark:text-slate-200">{{ $netCost !== null ? 'Rp '.number_format((float) $netCost, 0, ',', '.') : __('Price not available yet') }}</span>
                            </p>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-500 dark:bg-slate-700 dark:text-slate-300">{{ __('Auto-prefilled') }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Hasil quotation: satu kartu, aksi utama lengkap. --}}
    @unless($isDocument)
    <div class="mb-6 overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800/60">
            <div class="flex min-w-0 items-center gap-3.5">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $proposal ? 'bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-accent-500/10 text-accent-600 dark:bg-accent-500/15 dark:text-accent-300' }}">
                    <x-icon name="receipt" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Quotation') }}</h3>
                    @if($proposal)
                        <p class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">
                            <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $proposal->proposal_number }}</span>
                            · {{ \App\Models\Proposal::statusLabel($proposal->status) }}
                            · Rp {{ number_format((float) $proposal->grand_total, 0, ',', '.') }}
                        </p>
                    @else
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ __('Brief and Estimator items are ready. Create the quotation in one form.') }}</p>
                    @endif
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if($proposal)
                    <x-icon-button as="a" icon="download" label="{{ __('Preview / Download PDF') }}"
                                   href="{{ route('sales.proposals.pdf', $proposal) }}" title="{{ __('Preview / Download PDF') }}" />
                    <x-icon-button as="a" icon="view" label="{{ __('Buka Spreadsheet') }}"
                                   href="{{ $sheetUrl ?: route('sales.proposals.show', $proposal) }}"
                                   target="{{ $sheetUrl ? '_blank' : '_self' }}" rel="noopener" title="{{ __('Buka Spreadsheet') }}" />
                    <x-icon-button as="a" icon="mail" label="{{ __('Kirim Email') }}"
                                   href="{{ route('sales.proposals.email-draft', $proposal) }}" title="{{ __('Kirim Email') }}" />
                    @if($waNumber !== '')
                        <x-icon-button as="a" icon="whatsapp" label="{{ __('Kirim WhatsApp') }}"
                                       href="https://wa.me/{{ $waNumber }}?text={{ urlencode($waMessage) }}"
                                       target="_blank" rel="noopener" title="{{ __('Kirim WhatsApp') }}" />
                    @endif
                    @if($proposal->canBeRevised() && $canSeeInside)
                        <form action="{{ route('inside-sales.quotations.revise', $task) }}" method="POST" class="inline"
                              data-confirm="{{ __('A new revision number is created with a copy of these items. The current version is kept as history.') }}"
                              data-confirm-title="{{ __('Create a new revision?') }}"
                              data-confirm-tone="warning"
                              data-confirm-label="{{ __('Yes, create revision') }}">
                            @csrf
                            <x-icon-button type="submit" icon="edit" label="{{ __('New Revision') }}" title="{{ __('New Revision') }}" />
                        </form>
                    @endif
                @elseif($canGenerateQuotation)
                    <x-icon-button as="a" variant="solid" icon="sparkles" label="{{ __('Buat Quotation') }}"
                                   href="{{ route('inside-sales.quotations.create', $task) }}"
                                   title="{{ __('Buat Quotation') }}" />
                @endif
            </div>
        </div>

        @if($task->attachments->isNotEmpty())
            <ul class="divide-y divide-slate-100 border-b border-slate-100 dark:divide-slate-800/60 dark:border-slate-800/60">
                @foreach($task->attachments as $attachment)
                    <li class="flex flex-wrap items-center gap-3 px-5 py-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 dark:bg-slate-700/60 dark:text-slate-300">
                            <x-icon name="file-text" class="h-4 w-4" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-slate-800 dark:text-slate-100">{{ $attachment->original_name }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $attachment->humanSize() }} · {{ $attachment->created_at?->format('d M Y H:i') }}</p>
                        </div>
                        <x-icon-button as="a" icon="download" href="{{ route('lead-tasks.attachments.download', [$task, $attachment]) }}" title="{{ __('Download') }}" />
                    </li>
                @endforeach
            </ul>
        @endif

        @if($proposal)
            <div class="grid grid-cols-1 gap-4 px-5 py-4 sm:grid-cols-3">
                <div class="rounded-xl bg-emerald-500/10 px-4 py-3">
                    <p class="text-xs font-medium text-emerald-700 dark:text-emerald-300">{{ __('Jadi PO') }}</p>
                    <p class="mt-0.5 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ \App\Models\Proposal::statusLabel($proposal->status) }}</p>
                </div>
                <div class="rounded-xl bg-slate-100 px-4 py-3 dark:bg-slate-700/40">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-300">{{ __('Tidak Jadi PO') }}</p>
                    <p class="mt-0.5 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ in_array($proposal->status, ['rejected', 'cancelled', 'expired'], true) ? __('Lost / Cancel') : '-' }}</p>
                </div>
                <div class="flex items-center justify-end">
                    <x-icon-button as="a" icon="view" label="{{ __('Buka Quotation') }}"
                                   href="{{ route('sales.proposals.show', $proposal) }}" title="{{ __('Buka Quotation') }}" />
                </div>
            </div>
        @else
            <p class="px-5 py-4 text-sm text-slate-500 dark:text-slate-400">{{ __('No quotation yet. Inside Sales opens the unified form and saves it here.') }}</p>
        @endif
    </div>
    @endunless

    {{-- Hasil dokumen: file jadi dari Inside Sales, tanpa membuat quotation. --}}
    @if($isDocument)
        <div class="mb-6 overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800/60">
                <div class="flex min-w-0 items-center gap-3.5">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $hasDocumentResult ? 'bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-accent-500/10 text-accent-600 dark:bg-accent-500/15 dark:text-accent-300' }}">
                        <x-icon name="file-text" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Document Result') }}</h3>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            {{ \App\Models\LeadTask::documentTypeLabel($task->document_type) }}
                            @if($hasDocumentResult)
                                &middot; {{ $task->attachments->count() }} {{ __('file(s)') }}
                            @endif
                        </p>
                    </div>
                </div>
                @if($hasDocumentResult)
                    <span class="rounded-full border border-slate-200 px-2.5 py-0.5 text-[11px] font-semibold text-slate-500 dark:border-slate-700 dark:text-slate-400">{{ \App\Models\LeadTask::statusLabel($task->status) }}</span>
                @endif
            </div>

            @if($canGenerateQuotation && ! in_array($task->status, ['done', 'cancelled'], true))
                <form action="{{ route('lead-tasks.attachments.store', $task) }}" method="POST" enctype="multipart/form-data"
                      class="border-b border-slate-100 px-5 py-4 dark:border-slate-800/60">
                    @csrf
                    <x-file-drop id="document-result-{{ $task->id }}" name="attachment" :max="1" :multiple="false" />
                    @error('attachment') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    <div class="mt-3 flex justify-end">
                        <x-icon-button type="submit" icon="upload" label="{{ __('Upload Result') }}" title="{{ __('Upload Result') }}" />
                    </div>
                </form>
            @endif

            @if($hasDocumentResult)
                <ul class="divide-y divide-slate-100 dark:divide-slate-800/60">
                    @foreach($task->attachments as $attachment)
                        <li class="flex flex-wrap items-center gap-3 px-5 py-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 dark:bg-slate-700/60 dark:text-slate-300">
                                <x-icon name="file-text" class="h-4 w-4" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-slate-800 dark:text-slate-100">{{ $attachment->original_name }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ $attachment->humanSize() }} &middot; {{ $attachment->uploader?->name ?? '-' }} &middot; {{ $attachment->created_at?->format('d M Y H:i') }}
                                </p>
                            </div>
                            <x-icon-button as="a" icon="download" href="{{ route('lead-tasks.attachments.download', [$task, $attachment]) }}" title="{{ __('Download') }}" />
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="px-5 py-4 text-sm text-slate-500 dark:text-slate-400">{{ __('No document yet. Inside Sales uploads the finished document here.') }}</p>
            @endif
        </div>
    @endif

    @include('lead-tasks.partials.sales-attachments')

    <livewire:lead-task-chat :task="$task" />
</x-app-layout>
