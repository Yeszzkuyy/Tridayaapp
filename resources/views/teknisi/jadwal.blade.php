<x-app-layout>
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

            {{-- Jadwal aplikasi: sumber data dashboard, pengingat, dan notifikasi teknisi --}}
            <div id="teknisi-local-schedules" data-date="{{ $initialDate }}" data-open-id="{{ $openScheduleId }}"
                 class="mb-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold text-slate-800 dark:text-slate-100">{{ __('Jadwal Aplikasi') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $initialDate }}</p>
                    </div>
                    @if ($canManage)
                        <x-icon-button variant="solid" reveal icon="add" label="{{ __('Add') }}" title="{{ __('Add Schedule') }}"
                                       onclick="window.teknisiSchedule?.openCreate('{{ $initialDate }}')" />
                    @endif
                </div>

                @forelse ($schedules as $schedule)
                    <button type="button" data-open-schedule-id="{{ $schedule['id'] }}"
                            onclick="window.teknisiSchedule?.openById({{ $schedule['id'] }})"
                            class="mb-2 flex w-full flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 px-3 py-2 text-left transition hover:border-accent-500 hover:bg-accent-500/5 dark:border-slate-600">
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $schedule['title'] }}</span>
                            <span class="block truncate text-xs text-slate-500 dark:text-slate-400">
                                {{ $schedule['time'] }}@if ($schedule['customer_name']) · {{ $schedule['customer_name'] }}@endif @if ($schedule['technician_name']) · {{ $schedule['technician_name'] }}@endif
                            </span>
                        </span>
                        <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600 dark:bg-slate-700 dark:text-slate-300">{{ $schedule['status_label'] }}</span>
                    </button>
                @empty
                    <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('No application schedules on this date.') }}</p>
                @endforelse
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
        </div>
    </div>

    <x-teknisi.schedule-modal :projects="$projects" :technicians="$technicians" :schedules="$schedules" :auto-open-id="$openScheduleId" :can-manage="$canManage" />
</x-app-layout>
