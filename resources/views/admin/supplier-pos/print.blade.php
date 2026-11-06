<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $supplierPurchaseOrder->po_number }}</title>
    <style>
        body { font-family: sans-serif; color: #111; margin: 2rem; font-size: 13px; }
        h1 { font-size: 1.4rem; margin: 0; }
        .letterhead { border-bottom: 3px solid #0f766e; padding-bottom: .8rem; margin-bottom: 1.2rem; display: flex; justify-content: space-between; gap: 1rem; }
        .letterhead h2 { margin: 0; font-size: 1.25rem; letter-spacing: .04em; }
        .muted { color: #64748b; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem; }
        table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
        th, td { border: 1px solid #cbd5e1; padding: .45rem .6rem; text-align: left; }
        th { background: #f1f5f9; }
        .num { text-align: right; }
        .totals { width: 18rem; margin-left: auto; }
        .totals p { display: flex; justify-content: space-between; margin: .2rem 0; }
        .signatures { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 2rem; margin-top: 3rem; text-align: center; }
        .signatures .box { border-top: 1px solid #94a3b8; padding-top: .4rem; }
        .print-actions { text-align: right; margin-bottom: 1rem; }
        .print-actions button { background: #0f766e; color: #fff; border: 0; border-radius: .5rem; padding: .55rem .9rem; cursor: pointer; }
        @media print { body { margin: 0; } .print-actions { display: none; } }
    </style>
</head>
<body>
    <div class="print-actions">
        <button type="button" onclick="window.print()">{{ __('Print / Save as PDF') }}</button>
    </div>

    <div class="letterhead">
        <div>
            <h2>3DY GROUP</h2>
            <p class="muted">{{ __('Supplier Purchase Order') }}</p>
        </div>
        <div style="text-align:right">
            <h1>{{ $supplierPurchaseOrder->po_number }}</h1>
            <p class="muted">{{ $supplierPurchaseOrder->issue_date?->format('d M Y') }}</p>
            <p class="muted">{{ \App\Models\SupplierPurchaseOrder::statusLabel($supplierPurchaseOrder->status) }}</p>
        </div>
    </div>

    <div class="grid">
        <div>
            <p class="muted">{{ __('Supplier') }}</p>
            <p><strong>{{ $supplierPurchaseOrder->supplier?->name ?? '-' }}</strong></p>
            @if($supplierPurchaseOrder->supplier?->code)
                <p>{{ __('Code') }}: {{ $supplierPurchaseOrder->supplier->code }}</p>
            @endif
            @if($supplierPurchaseOrder->supplier?->contact_person)
                <p>{{ __('Contact') }}: {{ $supplierPurchaseOrder->supplier->contact_person }}</p>
            @endif
            @if($supplierPurchaseOrder->supplier?->phone)
                <p>{{ __('Phone') }}: {{ $supplierPurchaseOrder->supplier->phone }}</p>
            @endif
            @if($supplierPurchaseOrder->supplier?->email)
                <p>{{ __('Email') }}: {{ $supplierPurchaseOrder->supplier->email }}</p>
            @endif
            @if($supplierPurchaseOrder->supplier?->address)
                <p>{!! nl2br(e($supplierPurchaseOrder->supplier->address)) !!}</p>
            @endif
        </div>
        <div>
            <p><span class="muted">{{ __('Expected Delivery') }}:</span> {{ $supplierPurchaseOrder->expected_delivery_date?->format('d M Y') ?? '-' }}</p>
            <p><span class="muted">{{ __('Quotation') }}:</span> {{ $supplierPurchaseOrder->proposal?->proposal_number ?? '-' }}</p>
            <p><span class="muted">{{ __('Project') }}:</span> {{ $supplierPurchaseOrder->project?->project_name ?? '-' }}</p>
            <p><span class="muted">{{ __('Created By') }}:</span> {{ $supplierPurchaseOrder->creator?->name ?? '-' }}</p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>{{ __('Item') }}</th>
                <th>{{ __('Part Number') }}</th>
                <th class="num">{{ __('Qty') }}</th>
                <th>{{ __('Unit') }}</th>
                <th class="num">{{ __('Unit Price') }}</th>
                <th class="num">{{ __('Subtotal') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($supplierPurchaseOrder->items as $item)
                <tr>
                    <td>
                        {{ $item->item_name }}
                        @if($item->description && $item->description !== $item->item_name)
                            <br><span class="muted">{{ $item->description }}</span>
                        @endif
                    </td>
                    <td>{{ $item->part_number ?: '-' }}</td>
                    <td class="num">{{ number_format($item->quantity_ordered, 2, ',', '.') }}</td>
                    <td>{{ $item->unit }}</td>
                    <td class="num">{{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="num">{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <p><span>{{ __('Subtotal') }}</span><span>{{ number_format($supplierPurchaseOrder->subtotal, 0, ',', '.') }}</span></p>
        <p><span>{{ __('Discount') }}</span><span>{{ number_format($supplierPurchaseOrder->discount, 0, ',', '.') }}</span></p>
        <p><span>{{ __('Tax') }}</span><span>{{ number_format($supplierPurchaseOrder->tax, 0, ',', '.') }}</span></p>
        <p><strong>{{ __('Grand Total') }}</strong><strong>Rp {{ number_format($supplierPurchaseOrder->grand_total, 0, ',', '.') }}</strong></p>
    </div>

    @if($supplierPurchaseOrder->notes)
        <p style="margin-top:1.5rem"><strong>{{ __('Notes') }}:</strong> {!! nl2br(e($supplierPurchaseOrder->notes)) !!}</p>
    @endif

    <div class="signatures">
        <div class="box">{{ __('Prepared By') }}</div>
        <div class="box">{{ __('Approved By') }}</div>
        <div class="box">{{ __('Supplier Acknowledgement') }}</div>
    </div>
</body>
</html>
