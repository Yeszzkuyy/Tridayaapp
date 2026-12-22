@php
    $pdfOptions = $proposal->optionTotals();
    $pdfMultiOption = $pdfOptions->count() > 1;
    $privateDisk = \Illuminate\Support\Facades\Storage::disk('private');
    $showServiceDuration = $showServiceDuration ?? false;
    $pdfItemColCount = $showServiceDuration ? 10 : 9;
@endphp
<table class="items">
    <thead>
        <tr>
            <th style="width: 4%;">No</th>
            <th style="width: 14%;">{{ $proposal->productColumnLabel() }}</th>
            <th style="width: {{ $showServiceDuration ? '29%' : '36%' }};">Description</th>
            @if($showServiceDuration)
                <th style="width: 7%;">Service Duration (Months)</th>
            @endif
            <th style="width: 8%;">Estimated<br>Lead Time</th>
            <th style="width: 5%;">Qty</th>
            <th style="width: 5%;">Unit</th>
            <th style="width: 10%;">Pricelist</th>
            <th style="width: 7%;">Disc</th>
            <th style="width: 11%;">Total Price</th>
        </tr>
    </thead>
    <tbody>
        @forelse($pdfOptions as $option)
            @php $optionDisplayName = $option['english_name'] ?? $option['display_name'] ?? $option['name']; @endphp
            @if($pdfMultiOption)
                <tr>
                    <td colspan="{{ $pdfItemColCount }}" class="center" style="background: #f3f4f6; font-weight: bold; text-align: left;">
                        {{ strtoupper($optionDisplayName) }}
                    </td>
                </tr>
            @endif
            @foreach($option['items'] as $index => $item)
                @php
                    $lines = preg_split('/\r\n|\r|\n/', (string) $item->description) ?: [];
                    $title = trim((string) array_shift($lines));
                    $leadTime = $item->lead_time ?: ($item->stock_status
                        ? ($item->stock_status === 'indent' ? 'Indent'.($item->stock_eta ? ' '.$item->stock_eta : '') : ($item->stock_status === 'limited' ? 'Ready Limited' : 'Ready Stock'))
                        : '-');
                    $productName = strtoupper((string) ($item->item_code ?: ($item->scope_of_supply ?: ($item->product?->sku ?: ($item->product?->part_number ?: '-')))));
                    $imagePath = $item->hasProductImage() ? $privateDisk->path($item->product_image_path) : null;
                    $imageExists = $imagePath && file_exists($imagePath);
                    $discountLabel = $item->discount_type === 'percent'
                        ? rtrim(rtrim(number_format((float) $item->discount_value, 2, ',', '.'), '0'), ',').'%'
                        : $money($item->discount_value);
                @endphp
                <tr>
                    <td class="no">{{ $index + 1 }}</td>
                    <td class="product">{{ $productName }}</td>
                    <td>
                        @if($imageExists)
                            <img src="{{ $imagePath }}" style="max-height: 30pt; max-width: 45pt; margin: 0 4pt 2pt 0; float: left;" alt="">
                        @endif
                        @if($title !== '')
                            <div class="desc-title">{{ $title }}</div>
                        @endif
                        @if($lines !== [])
                            <div class="desc-spec">
                                @foreach($lines as $line)
                                    {{ $line }}<br>
                                @endforeach
                            </div>
                        @endif
                        @if($item->isInstallation())
                            <div style="font-weight: bold; margin-top: 2pt;">INSTALLATION / SERVICES</div>
                        @endif
                    </td>
                    @if($showServiceDuration)
                        <td class="center">{{ (int) ($item->service_duration_months ?? 0) > 0 ? (int) $item->service_duration_months : '-' }}</td>
                    @endif
                    <td>{{ $leadTime }}</td>
                    <td class="center">{{ $qtyText($item->quantity) }}</td>
                    <td class="center">{{ strtoupper((string) ($item->unit ?: '-')) }}</td>
                    <td class="num">{{ $money($item->unit_price) }}</td>
                    <td class="center">{{ (float) $item->discount_value > 0 ? $discountLabel : '-' }}</td>
                    <td class="num">{{ $money($item->lineTotal()) }}</td>
                </tr>
            @endforeach
            @if($pdfMultiOption)
                <tr>
                    <td colspan="{{ $pdfItemColCount - 1 }}" style="text-align: right; font-weight: bold;">Subtotal {{ $optionDisplayName }}</td>
                    <td class="num" style="font-weight: bold;">{{ $money($option['subtotal']) }}</td>
                </tr>
                @if($option['discount'] > 0)
                    <tr>
                        <td colspan="{{ $pdfItemColCount - 1 }}" style="text-align: right;">Discount {{ $optionDisplayName }}</td>
                        <td class="num">{{ $money($option['discount']) }}</td>
                    </tr>
                @endif
                <tr>
                    <td colspan="{{ $pdfItemColCount - 1 }}" style="text-align: right;">VAT {{ $optionDisplayName }}</td>
                    <td class="num">{{ $money($option['tax']) }}</td>
                </tr>
                @if($option['shipping'] > 0)
                    <tr>
                        <td colspan="{{ $pdfItemColCount - 1 }}" style="text-align: right;">Shipping {{ $optionDisplayName }}</td>
                        <td class="num">{{ $money($option['shipping']) }}</td>
                    </tr>
                @endif
                <tr>
                    <td colspan="{{ $pdfItemColCount - 1 }}" style="text-align: right; font-weight: bold;">Grand Total {{ $optionDisplayName }}</td>
                    <td class="num" style="font-weight: bold;">{{ $money($option['grand_total']) }}</td>
                </tr>
            @endif
        @empty
            <tr><td colspan="{{ $pdfItemColCount }}" class="center">-</td></tr>
        @endforelse
    </tbody>
</table>
