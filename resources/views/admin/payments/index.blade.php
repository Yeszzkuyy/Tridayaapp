<x-app-layout>
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-content-primary dark:text-white">{{ __('Payment Management') }}</h1>
        </div>
        @can('manage-admin')
            <x-icon-button as="a" variant="solid" reveal icon="add" href="{{ route('admin.payments.create') }}" label="{{ __('Record Payment') }}" title="{{ __('Record Payment') }}" />
        @endcan
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-600 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-600">
                <thead class="bg-slate-50 dark:bg-slate-700">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-content-secondary uppercase">{{ __('Related Invoice') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-content-secondary uppercase">{{ __('Customer') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-content-secondary uppercase">{{ __('Tgl Bayar') }}</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-content-secondary uppercase">{{ __('Amount') }}</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-content-secondary uppercase">{{ __('Proof') }}</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-content-secondary uppercase">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-600">
                    @forelse($payments as $pm)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/40 transition group">
                            <td class="px-4 py-3 font-mono text-sm font-semibold text-content-primary">{{ $pm->invoice->invoice_number }}</td>
                            <td class="px-4 py-3 text-content-secondary">{{ $pm->invoice->customer->name }}</td>
                            <td class="px-4 py-3 text-content-secondary">{{ $pm->payment_date->format('d M Y') }}</td>
                            <td class="px-4 py-3 text-right font-mono text-content-primary">Rp {{ number_format($pm->amount, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-center">
                                @if($pm->proof_file)
                                    @can('view-payment-proofs')
                                        <x-icon-button as="a" icon="download" href="{{ route('admin.payments.proof', $pm) }}" target="_blank" title="{{ __('View') }}" />
                                    @else
                                        <span class="text-content-tertiary text-xs">{{ __('Proof available') }}</span>
                                    @endcan
                                @else
                                    <span class="text-content-tertiary text-xs">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2 opacity-60 group-hover:opacity-100 transition-opacity">
                                    <x-icon-button as="a" icon="view" href="{{ route('admin.payments.show', $pm) }}" title="{{ __('Payment detail') }}" />
                                    @can('manage-admin')
                                        <form action="{{ route('admin.payments.destroy', $pm) }}" method="POST" data-confirm="{{ __('Delete this payment?') }}" data-confirm-tone="danger" class="inline">
                                            @csrf @method('DELETE')
                                            <x-icon-button icon="delete" type="submit" title="{{ __('Delete payment') }}" />
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-content-tertiary">{{ __('No payments yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($payments->hasPages())<div class="p-4 border-t">{{ $payments->links() }}</div>@endif
    </div>
</x-app-layout>