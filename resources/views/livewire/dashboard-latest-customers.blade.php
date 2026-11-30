<section style="--d: 660ms"
         wire:poll.60s.visible
         class="lynk-enter flex h-full flex-col justify-between rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-6 lg:col-span-6 dark:border-slate-800/60 dark:bg-slate-800/90"
         aria-labelledby="latest-customers-heading">
    <div x-data="{
            channel: null,
            handler: null,
            attempts: 0,
            destroyed: false,
            connect() {
                if (this.destroyed || this.channel) return;

                if (! window.Echo) {
                    if (this.attempts++ < 50) setTimeout(() => this.connect(), 400);
                    return;
                }

                this.channel = window.Echo.private('dashboard');
                this.handler = () => {
                    if (! this.destroyed && this.$el.isConnected) this.$wire.$refresh();
                };
                this.channel.listen('.customer.changed', this.handler);
            },
            destroy() {
                this.destroyed = true;

                if (this.channel && this.handler) {
                    this.channel.stopListening('.customer.changed', this.handler);
                }
                this.channel = null;
                this.handler = null;
            }
         }"
         x-init="connect()">
        <div class="flex items-center justify-between gap-3 pb-3">
            <div class="flex min-w-0 items-center gap-2.5">
                <h2 id="latest-customers-heading" class="truncate text-base font-semibold text-content-primary sm:text-lg">
                    {{ __('Newest Customers') }}
                </h2>
                @if(($latestCustomers ?? collect())->isNotEmpty())
                    <span class="shrink-0 rounded-full bg-accent-500/10 px-2.5 py-0.5 text-xs font-semibold text-accent-700 tabular-nums dark:bg-accent-400/15 dark:text-accent-300">
                        {{ $latestCustomers->count() }}
                    </span>
                @endif
            </div>

            <a wire:navigate.hover href="{{ route('customers.index') }}"
               class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-accent-600 transition hover:text-accent-700 dark:text-accent-400 dark:hover:text-accent-300">
                <span>{{ __('All Customers') }}</span>
                <x-icon name="chevron-right" class="h-3.5 w-3.5" />
            </a>
        </div>

        <div class="mt-1 space-y-1.5">
            @forelse(($latestCustomers ?? collect()) as $customer)
                <a wire:navigate.hover href="{{ route('customers.show', $customer) }}"
                   class="group flex items-center justify-between gap-3.5 rounded-xl p-2.5 transition-colors hover:bg-slate-50/90 active:scale-[0.99] dark:hover:bg-slate-700/35">
                    <div class="flex min-w-0 items-center gap-3.5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                            <x-icon name="building" class="h-4 w-4" />
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-content-primary transition-colors group-hover:text-accent-600 dark:group-hover:text-accent-400">
                                {{ $customer->name }}
                            </p>
                            <p class="mt-0.5 truncate text-xs text-content-tertiary">
                                {{ $customer->pt_group ?: __('Direct customer') }}
                                <span>·</span>
                                <span class="tabular-nums">{{ $customer->created_at?->setTimezone('Asia/Jakarta')->format('d M Y') }}</span>
                            </p>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 tabular-nums dark:bg-indigo-500/15 dark:text-indigo-300">
                        {{ ($customer->projects_count ?? 0) > 0
                            ? trans_choice(':value active project|:value active projects', (int) $customer->projects_count, ['value' => (int) $customer->projects_count])
                            : __('No active project') }}
                    </span>
                </a>
            @empty
                <div class="rounded-xl bg-slate-50/70 px-5 py-10 text-center dark:bg-slate-900/30">
                    <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-white text-content-tertiary shadow-sm dark:bg-slate-800">
                        <x-icon name="building" class="h-5 w-5" />
                    </span>
                    <p class="mt-3 text-sm font-semibold text-content-primary">{{ __('No customers yet') }}</p>
                    <p class="mt-1 text-xs text-content-tertiary">{{ __('New customers appear here once a deal is confirmed.') }}</p>
                </div>
            @endforelse
        </div>
    </div>
</section>
