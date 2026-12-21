{{-- Skeleton placeholder Dashboard Inside Sales: 5 kartu statistik, strip
     Daily Reminders, dan 4 baris tabel Request Queue yang responsif. --}}
<div data-page-skeleton class="pointer-events-none absolute inset-0 z-20 overflow-hidden" style="background: var(--bg);" aria-hidden="true">
    <div class="mb-4 grid w-full grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-5">
        @for ($i = 0; $i < 5; $i++)
            <div class="min-w-0 rounded-2xl border border-line bg-surface p-4 shadow-sm">
                <div class="flex items-center gap-3.5">
                    <div class="h-11 w-11 shrink-0 rounded-xl bg-surface-elevated animate-pulse"></div>
                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="h-3 w-2/3 rounded-md bg-surface-elevated animate-pulse"></div>
                        <div class="h-7 w-1/2 rounded-md bg-surface-elevated animate-pulse"></div>
                    </div>
                </div>
                <div class="mt-4 h-11 w-full rounded-xl bg-surface-elevated animate-pulse"></div>
            </div>
        @endfor
    </div>

    <div class="mb-4 flex min-w-0 flex-col gap-3 rounded-2xl border border-line bg-surface px-4 py-4 shadow-sm sm:flex-row sm:items-center sm:px-5">
        <div class="h-4 w-32 shrink-0 rounded-md bg-surface-elevated animate-pulse"></div>
        <div class="h-4 w-20 shrink-0 rounded-md bg-surface-elevated animate-pulse"></div>
        <div class="h-10 min-w-0 flex-1 rounded-xl bg-surface-elevated animate-pulse"></div>
        <div class="h-10 w-full shrink-0 rounded-xl bg-surface-elevated animate-pulse sm:w-44"></div>
        <div class="h-10 w-10 shrink-0 rounded-xl bg-surface-elevated animate-pulse"></div>
    </div>

    <div class="max-h-[360px] w-full overflow-y-auto overflow-x-hidden rounded-2xl border border-line bg-surface shadow-sm">
        <div class="flex items-center justify-between border-b border-line px-4 py-3 sm:px-5 sm:py-4">
            <div class="h-4 w-28 rounded-md bg-surface-elevated animate-pulse"></div>
            <div class="h-8 w-36 rounded-md bg-surface-elevated animate-pulse"></div>
        </div>
        <div class="hidden grid-cols-7 gap-4 border-b border-line bg-surface-elevated px-3 py-3 lg:grid lg:px-4">
            @for ($c = 0; $c < 7; $c++)
                <div class="h-3 rounded-md bg-slate-200 dark:bg-slate-700 animate-pulse"></div>
            @endfor
        </div>
        @for ($r = 0; $r < 4; $r++)
            <div data-skeleton-row class="grid grid-cols-1 gap-3 border-b border-line px-3 py-3 last:border-b-0 sm:grid-cols-2 sm:px-4 sm:py-4 lg:grid-cols-7 lg:items-start">
                <div class="space-y-2 sm:col-span-2">
                    <div class="h-4 w-3/4 rounded-md bg-surface-elevated animate-pulse"></div>
                    <div class="h-3 w-1/2 rounded-md bg-surface-elevated animate-pulse"></div>
                </div>
                <div class="h-4 w-2/3 rounded-md bg-surface-elevated animate-pulse"></div>
                <div class="space-y-2">
                    <div class="h-4 w-2/3 rounded-md bg-surface-elevated animate-pulse"></div>
                    <div class="h-3 w-1/2 rounded-md bg-surface-elevated animate-pulse"></div>
                </div>
                <div class="h-4 w-2/3 rounded-md bg-surface-elevated animate-pulse"></div>
                <div class="h-6 w-24 rounded-full bg-surface-elevated animate-pulse"></div>
                <div class="flex items-center justify-end gap-2">
                    <div class="h-10 w-10 rounded-xl bg-surface-elevated animate-pulse"></div>
                    <div class="h-10 w-10 rounded-xl bg-surface-elevated animate-pulse"></div>
                </div>
            </div>
        @endfor
    </div>
</div>
