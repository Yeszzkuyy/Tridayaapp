<x-app-layout>
    @php
        $statusLabels = [
            'not_connected' => __('Not Connected'),
            'connected' => __('Connected'),
            'needs_reauth' => __('Needs Reconnect'),
            'error' => __('Sync Error'),
        ];
        $statusLabel = $statusLabels[$connection['status'] ?? 'not_connected'] ?? __('Not Connected');
    @endphp

    <div class="px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl">
            {{-- Top bar --}}
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <x-back-button href="{{ $backToTasks ? route('teknisi.work.index') : route('teknisi.dashboard') }}" />
                    <div class="min-w-0">
                        <h1 class="text-2xl font-bold tracking-tight text-slate-800 dark:text-slate-100 sm:text-3xl">
                            {{ __('Technician Schedule') }}
                        </h1>
                        <p class="truncate text-sm text-slate-500 dark:text-slate-400">
                            {{ __('Read-only calendar. Schedule changes are made in Google Calendar.') }}
                        </p>
                    </div>
                </div>

                <x-flow-button
                    as="a"
                    href="https://calendar.google.com/"
                    target="_blank"
                    rel="noopener"
                    icon="calendar"
                    label="{{ __('Open Google Calendar') }}"
                    title="{{ __('Open Google Calendar') }}"
                />
            </div>

            {{-- Calendar embed --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-700 dark:bg-slate-800 sm:p-4">
                @if (filled($embedUrl))
                    <iframe
                        id="google-calendar-embed"
                        data-google-calendar
                        src="{{ $embedUrl }}"
                        title="{{ __('Google Calendar') }}"
                        class="w-full rounded-xl border-0"
                        style="height: calc(100vh - 240px); min-height: 600px;"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                    ></iframe>
                @else
                    <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 px-6 py-12 text-center dark:border-slate-600" style="min-height:420px">
                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-slate-700 dark:text-slate-300">
                            <x-icon name="calendar" class="h-6 w-6" />
                        </span>
                        <p class="mt-3 text-sm font-semibold text-slate-700 dark:text-slate-200">
                            {{ __('Google Calendar embed is not configured yet.') }}
                        </p>
                        <p class="mt-1 max-w-md text-sm text-slate-500 dark:text-slate-400">
                            {{ __('Add the public calendar embed link in GOOGLE_CALENDAR_EMBED_URL, then reload this page.') }}
                        </p>
                    </div>
                @endif
            </div>

            <p class="mt-3 text-xs font-medium text-slate-500 dark:text-slate-400">
                {{ __('This page only displays the calendar. To add or change a schedule, edit it in Google Calendar.') }}
            </p>

            {{-- Admin: koneksi Google tetap diperlukan agar jadwal dari aplikasi
                 ikut dikirim ke Google Calendar. --}}
            @if (auth()->user()?->hasAnyRole(['super-admin', 'lead-technician']))
                <details class="group mt-5 rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
                    <summary class="flex cursor-pointer select-none list-none items-center justify-between gap-3 px-4 py-3 text-sm font-semibold text-slate-800 [&::-webkit-details-marker]:hidden dark:text-slate-100">
                        <span>{{ __('Google Calendar API') }}</span>
                        <svg class="h-4 w-4 shrink-0 text-slate-400 transition group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                        </svg>
                    </summary>

                    <div class="border-t border-slate-200 px-4 py-4 dark:border-slate-700">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-200">
                                {{ $statusLabel }}
                            </span>
                            @if (filled($connection['last_sync_at'] ?? null))
                                <span class="text-slate-500 dark:text-slate-400">
                                    {{ __('Last sync') }}: {{ \Illuminate\Support\Carbon::parse($connection['last_sync_at'])->format('d M Y H:i') }}
                                    @if (filled($connection['last_sync_summary'] ?? null))
                                        — {{ $connection['last_sync_summary'] }}
                                    @endif
                                </span>
                            @endif
                        </div>

                        @if (filled($connection['last_sync_error'] ?? null))
                            <p class="mt-2 rounded-xl bg-red-50 px-3 py-2 text-xs text-red-700 dark:bg-red-500/10 dark:text-red-300">
                                {{ $connection['last_sync_error'] }}
                            </p>
                        @endif

                        <form method="POST" action="{{ route('teknisi.kalender.sync') }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @csrf
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-300" for="gcal-client-id">{{ __('Client ID') }}</label>
                                <input id="gcal-client-id" type="text" name="client_id" value="{{ $credential?->client_id }}" autocomplete="off"
                                       class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-700">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-300" for="gcal-client-secret">{{ __('Client Secret') }}</label>
                                <input id="gcal-client-secret" type="password" name="client_secret" value="" autocomplete="off"
                                       placeholder="{{ $credential?->hasSecret() ? __('stored') : '' }}"
                                       class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-700">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-300" for="gcal-calendar-id">{{ __('Calendar ID') }}</label>
                                <input id="gcal-calendar-id" type="text" name="calendar_id" value="{{ $credential?->calendar_id }}" autocomplete="off"
                                       class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-700">
                                <p class="mt-1 text-xs text-slate-400">{{ __('Leave blank to keep the stored value.') }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 sm:col-span-2">
                                <button type="submit" class="inline-flex h-10 items-center justify-center rounded-xl bg-accent-600 px-5 text-sm font-semibold text-white transition hover:bg-accent-700 active:scale-95">
                                    {{ __('Sync Now') }}
                                </button>
                                <a href="{{ route('teknisi.kalender.connect') }}"
                                   class="inline-flex h-10 items-center justify-center rounded-xl border border-slate-200 px-5 text-sm font-semibold text-slate-700 transition hover:border-accent-500 hover:text-accent-600 dark:border-slate-600 dark:text-slate-200">
                                    {{ __('Connect Google') }}
                                </a>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('teknisi.kalender.disconnect') }}" class="mt-3">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex h-10 items-center justify-center rounded-xl border border-red-200 px-5 text-sm font-semibold text-red-600 transition hover:border-red-600 hover:bg-red-600 hover:text-white dark:border-red-500/40 dark:text-red-300">
                                {{ __('Disconnect') }}
                            </button>
                        </form>
                    </div>
                </details>
            @endif
        </div>
    </div>
</x-app-layout>
