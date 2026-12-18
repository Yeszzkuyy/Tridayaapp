<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Proposal extends Model
{
    use SoftDeletes;

    public const STATUSES = [
        'draft', 'pending_technical', 'ready', 'sent', 'viewed', 'revision', 'accepted', 'rejected', 'expired', 'cancelled',
    ];

    public const PAYMENT_SCHEMES = ['full', 'dp', 'tempo'];

    protected $fillable = [
        'lead_id',
        'lead_task_id',
        'parent_quotation_id',
        'is_latest',
        'proposal_number',
        'sequence_number',
        'revision_number',
        'company_code',
        'quotation_year',
        'user_initials',
        'created_by',
        'proposal_date',
        'valid_until',
        'customer',
        'customer_address',
        'contact_name',
        'contact_email',
        'contact_phone',
        'project_description',
        'payment_terms_text',
        'letterhead_pt',
        'pdf_path',
        'pdf_generated_at',
        'subtotal',
        'discount',
        'tax',
        'tax_rate',
        'default_margin_percent',
        'sales_owner_id',
        'shipping_cost',
        'include_shipping',
        'include_installation',
        'global_discount_type',
        'global_discount_value',
        'is_retail',
        'google_sheet_tab_name',
        'custom_file_name',
        'google_sheet_synced_at',
        'client_po_number',
        'stock_status',
        'delivery_receipt_number',
        'retail_completed_at',
        'grand_total',
        'notes',
        'internal_notes',
        'po_document_path',
        'po_number',
        'po_date',
        'delivery_deadline',
        'delivery_address',
        'payment_scheme',
        'dp_percent',
        'term_days',
        'payment_terms',
        'delivery_terms',
        'warranty_terms',
        'po_verified_at',
        'po_verified_by',
        'po_returned_at',
        'po_returned_by',
        'po_return_reason',
        'total_cost',
        'gross_profit',
        'gross_margin',
        'status',
        'sent_at',
        'sent_by',
        'sent_channel',
    ];

    protected $casts = [
        'is_latest' => 'boolean',
        'sequence_number' => 'integer',
        'revision_number' => 'integer',
        'quotation_year' => 'integer',
        'proposal_date' => 'date',
        'valid_until' => 'date',
        'po_date' => 'date',
        'delivery_deadline' => 'date',
        'po_verified_at' => 'datetime',
        'po_returned_at' => 'datetime',
        'dp_percent' => 'float',
        'term_days' => 'integer',
        'tax_rate' => 'float',
        'default_margin_percent' => 'float',
        'shipping_cost' => 'float',
        'include_shipping' => 'boolean',
        'include_installation' => 'boolean',
        'global_discount_value' => 'float',
        'is_retail' => 'boolean',
        'google_sheet_synced_at' => 'datetime',
        'retail_completed_at' => 'datetime',
        'gross_margin' => 'float',
        'sent_at' => 'datetime',
        'pdf_generated_at' => 'datetime',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function leadTask()
    {
        return $this->belongsTo(LeadTask::class);
    }

    /** Mapping Sales pemilik klien x PT untuk nomor & spreadsheet quotation. */
    public function quotationMapping(): ?SalesQuotationMapping
    {
        return SalesQuotationMapping::forProposal($this);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Sales pemilik penawaran (retail/direct order bisa berbeda dari pembuat). */
    public function salesOwner()
    {
        return $this->belongsTo(User::class, 'sales_owner_id');
    }

    public function ownerUser(): ?User
    {
        return $this->salesOwner
            ?: $this->lead?->assignee
            ?: $this->creator;
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    /** Label kanal pengiriman quotation (dipakai badge "Terkirim via …"). */
    public function sentChannelLabel(): ?string
    {
        return match ($this->sent_channel) {
            'whatsapp' => 'WhatsApp',
            'email' => __('Email'),
            'manual' => __('Manual'),
            default => null,
        };
    }

    public function items()
    {
        return $this->hasMany(ProposalItem::class);
    }

    /** Riwayat revisi quotation (versi per perubahan). */
    public function versions()
    {
        return $this->hasMany(ProposalVersion::class)->orderBy('version');
    }

    /** Dokumen induk (R0) untuk revisi; null bila ini dokumen awal. */
    public function parentQuotation()
    {
        return $this->belongsTo(Proposal::class, 'parent_quotation_id');
    }

    /** Seluruh revisi turunan dokumen ini (R1, R2, ...). */
    public function revisions()
    {
        return $this->hasMany(Proposal::class, 'parent_quotation_id')->orderBy('revision_number');
    }

    /** Id dokumen induk; dokumen awal memakai id sendiri. */
    public function quotationRootId(): int
    {
        return (int) ($this->parent_quotation_id ?: $this->getKey());
    }

    /**
     * Seluruh versi satu dokumen (R0 + revisi) berurutan.
     *
     * @return \Illuminate\Support\Collection<int, static>
     */
    public function revisionHistory()
    {
        $rootId = $this->quotationRootId();

        return static::query()
            ->where(fn ($query) => $query->whereKey($rootId)->orWhere('parent_quotation_id', $rootId))
            ->orderBy('revision_number')
            ->orderBy('id')
            ->get();
    }

    public function isLatest(): bool
    {
        // Baris baru dari database memakai default true; nilai null hanya
        // terjadi pada instance yang belum di-refresh setelah insert.
        return $this->is_latest === null ? true : (bool) $this->is_latest;
    }

    /** Label versi dokumen: R0 (awal), R1, R2, ... */
    public function revisionLabel(): string
    {
        return 'R'.(int) ($this->revision_number ?? 0);
    }

    /**
     * Revisi baru hanya untuk versi aktif yang belum final.
     * Accepted/rejected/cancelled/expired dikunci sebagai arsip.
     */
    public function canBeRevised(): bool
    {
        return $this->isLatest()
            && in_array($this->status, ['draft', 'revision', 'pending_technical', 'ready', 'sent', 'viewed'], true);
    }

    /** Hanya versi terbaru satu dokumen (dipakai daftar quotation). */
    public function scopeLatestOnly($query)
    {
        return $query->where('is_latest', true);
    }

    /**
     * File quotation dari Inside Sales yang di-accept menjadi quotation ini
     * (dipakai untuk menampilkan lampiran di halaman detail quotation).
     */
    public function attachments()
    {
        return $this->hasMany(ProposalAttachment::class)->orderBy('id');
    }

    public function project()
    {
        return $this->hasOne(Project::class);
    }

    /** Supplier PO (pesanan 3DY ke pemasok) — satu quotation boleh punya banyak. */
    public function supplierPurchaseOrders()
    {
        return $this->hasMany(SupplierPurchaseOrder::class);
    }

    public function priceRequest()
    {
        return $this->hasOne(PriceRequest::class);
    }

    public function poVerifiedBy()
    {
        return $this->belongsTo(User::class, 'po_verified_by');
    }

    public function poReturnedBy()
    {
        return $this->belongsTo(User::class, 'po_returned_by');
    }

    public function isPoVerified(): bool
    {
        return $this->po_verified_at !== null;
    }

    public function isPoReturned(): bool
    {
        return $this->po_returned_at !== null;
    }

    public function recalculate(): void
    {
        $items = $this->items()->get();

        // Subtotal memakai total baris setelah diskon per baris (persen/nominal).
        $subtotal = round((float) $items->sum(fn (ProposalItem $item) => $item->lineTotal()), 2);

        $discount = $this->globalDiscountAmount($subtotal);

        $shipping = $this->effectiveShippingCost();

        // PPN dihitung otomatis dari tarif bila diisi. Data historis yang
        // hanya punya nominal pajak tetap dipertahankan apa adanya.
        $tax = $this->tax_rate !== null
            ? round(max(0, $subtotal - $discount) * ((float) $this->tax_rate / 100), 2)
            : round(max(0, (float) ($this->tax ?? 0)), 2);

        // Penjualan bersih = subtotal setelah diskon, SEBELUM pajak & ongkir.
        $netSales = round($subtotal - $discount, 2);

        // Modal hanya dihitung bila SEMUA item punya harga modal.
        // Item tanpa harga modal / quotation lama = NULL (belum lengkap),
        // bukan 0 — jangan menampilkan margin palsu.
        $incomplete = $items->isEmpty()
            || $items->contains(fn (ProposalItem $item) => $item->netBuyingPrice() === null);

        $totalCost = null;
        $grossProfit = null;
        $grossMargin = null;

        if (! $incomplete) {
            $totalCost = round((float) $items->sum(
                fn (ProposalItem $item) => (float) $item->quantity * (float) $item->netBuyingPrice()
            ), 2);
            $grossProfit = round($netSales - $totalCost, 2);
            // Margin negatif dibiarkan apa adanya; penjualan bersih 0 = margin NULL.
            $grossMargin = $netSales == 0.0 ? null : round($grossProfit / $netSales * 100, 2);
        }

        $this->forceFill([
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,
            'grand_total' => round($subtotal - $discount + $tax + $shipping, 2),
            'total_cost' => $totalCost,
            'gross_profit' => $grossProfit,
            'gross_margin' => $grossMargin,
        ])->save();
    }

    /** Diskon global: tipe baru (persen/nominal) atau nominal lama. */
    public function globalDiscountAmount(?float $subtotal = null): float
    {
        $subtotal ??= round((float) $this->items()->get()->sum(fn (ProposalItem $item) => $item->lineTotal()), 2);

        if ($this->global_discount_type !== null || (float) ($this->global_discount_value ?? 0) > 0) {
            return \App\Support\QuotationCalculator::globalDiscountAmount(
                $subtotal,
                $this->global_discount_type,
                (float) ($this->global_discount_value ?? 0),
            );
        }

        // Kompatibilitas quotation lama yang hanya menyimpan nominal di `discount`.
        return round(min(max(0, (float) ($this->discount ?? 0)), $subtotal), 2);
    }

    /** Ongkir yang benar-benar ditagihkan. */
    public function effectiveShippingCost(): float
    {
        $shipping = max(0, (float) ($this->shipping_cost ?? 0));

        return ($this->include_shipping || $shipping > 0) ? round($shipping, 2) : 0.0;
    }

    public function hasInstallation(): bool
    {
        return (bool) $this->include_installation
            || $this->items()->where('item_category', 'installation')->exists();
    }

    public function isMultiOption(): bool
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        return $items->pluck('option_group')->filter()->unique()->count() > 1;
    }

    /**
     * Ringkasan per opsi penawaran. Diskon global, ongkir, dan PPN dibagi
     * proporsional ke setiap opsi sehingga total seluruh opsi tetap sama
     * dengan grand total quotation.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    public function optionTotals(): \Illuminate\Support\Collection
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();
        $groups = $items->groupBy(fn (ProposalItem $item) => $item->option_group ?: 'Opsi 1');

        $totalSubtotal = round((float) $groups->sum(
            fn ($group) => $group->sum(fn (ProposalItem $item) => $item->lineTotal())
        ), 2);

        $globalDiscount = $this->globalDiscountAmount($totalSubtotal);
        $shipping = $this->effectiveShippingCost();
        $rate = $this->tax_rate !== null
            ? (float) $this->tax_rate
            : ($totalSubtotal - $globalDiscount > 0
                ? round(((float) $this->tax / max(0.01, $totalSubtotal - $globalDiscount)) * 100, 4)
                : 0.0);

        return $groups->map(function ($group, string $name) use ($totalSubtotal, $globalDiscount, $shipping, $rate) {
            $subtotal = round((float) $group->sum(fn (ProposalItem $item) => $item->lineTotal()), 2);
            $share = $totalSubtotal > 0 ? $subtotal / $totalSubtotal : 0;
            $discount = round($globalDiscount * $share, 2);
            $net = round($subtotal - $discount, 2);
            $tax = round($net * ($rate / 100), 2);
            $optionShipping = round($shipping * $share, 2);
            $customLabel = trim((string) ($group->first(fn (ProposalItem $item) => filled($item->option_label))?->option_label ?? ''));
            $displayName = $customLabel !== '' ? $name.' - '.$customLabel : $name;

            return [
                'name' => $name,
                'label' => $customLabel !== '' ? $customLabel : null,
                'display_name' => $displayName,
                'localized_name' => \App\Support\QuotationOptionLabel::display($name, $customLabel),
                'english_name' => \App\Support\QuotationOptionLabel::englishDisplay($name, $customLabel),
                'items' => $group->values(),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'net_sales' => $net,
                'tax' => $tax,
                'shipping' => $optionShipping,
                'grand_total' => round($net + $tax + $optionShipping, 2),
            ];
        })->values();
    }

    public function typeLabel(): string
    {
        return $this->is_retail ? __('Retail') : __('Project');
    }

    /** Penjualan bersih = subtotal setelah diskon, sebelum pajak. */
    public function netSales(): float
    {
        return round((float) $this->subtotal - (float) $this->discount, 2);
    }

    /** false bila ada item tanpa harga modal atau data historis sebelum fitur ini. */
    public function hasCompleteCostData(): bool
    {
        return $this->total_cost !== null;
    }

    /** Jumlah item yang belum punya harga modal (untuk penanda UI). */
    public function missingCostItemsCount(): int
    {
        return $this->items()->whereNull('unit_cost')->count();
    }

    /**
     * Quotation siap diproses Purchasing = sudah accepted DAN customer PO
     * sudah diunggah. Antrean admin diturunkan dari kondisi ini (tanpa
     * membuat entri handoff baru) sehingga request berulang tidak
     * menggandakan data.
     */
    public function isReadyForPurchasing(): bool
    {
        return $this->status === 'accepted' && filled($this->po_document_path);
    }

    /**
     * PO customer sudah diverifikasi Admin dan tidak sedang dikembalikan.
     * Ini gate untuk membuat Supplier PO / convert project.
     */
    public function isReadyForSupplierPo(): bool
    {
        return $this->isReadyForPurchasing()
            && $this->isPoVerified()
            && ! $this->isPoReturned();
    }

    /** Daftar field PO customer yang masih kurang sebelum boleh diverifikasi. */
    public function poCompletenessErrors(): array
    {
        $errors = [];

        if (blank($this->po_document_path)) {
            $errors[] = __('Customer PO document is missing.');
        }
        if (blank($this->po_number)) {
            $errors[] = __('Customer PO number is missing.');
        }
        if (blank($this->po_date)) {
            $errors[] = __('Customer PO date is missing.');
        }
        if (blank($this->delivery_deadline)) {
            $errors[] = __('Delivery deadline is missing.');
        }
        if (blank($this->delivery_address)) {
            $errors[] = __('Delivery address is missing.');
        }
        if (blank($this->payment_scheme)) {
            $errors[] = __('Payment terms are missing.');
        }

        return $errors;
    }

    /**
     * Quotation yang siap ditarik ke Supplier PO (belum semua item selesai dipesan).
     *
     * Tetap muncul di antrean belanja bila ada rincian item yang jumlah ordered-nya
     * pada Supplier PO aktif masih kurang dari quantity quotation.
     */
    public function scopePendingSupplierPo($query)
    {
        return $query->where('status', 'accepted')
            ->whereNotNull('po_document_path')
            ->whereNotNull('po_verified_at')
            ->whereNull('po_returned_at')
            ->where(function ($q) {
                $q->whereHas('items', function ($itemQuery) {
                    $itemQuery->whereRaw(
                        'quantity > (SELECT COALESCE(SUM(spoi.quantity_ordered), 0) FROM supplier_purchase_order_items spoi JOIN supplier_purchase_orders spo ON spo.id = spoi.supplier_purchase_order_id WHERE spoi.proposal_item_id = proposal_items.id AND spo.status != ? AND spo.deleted_at IS NULL)',
                        ['cancelled']
                    );
                })->orWhere(function ($fallbackQuery) {
                    $fallbackQuery->whereDoesntHave('items')
                        ->whereDoesntHave('supplierPurchaseOrders', fn ($spo) => $spo->where('status', '!=', 'cancelled'));
                });
            });
    }

    /** Cek apakah seluruh item pada quotation sudah tuntas dipesan ke supplier. */
    public function isFullySourced(): bool
    {
        if ($this->items()->doesntExist()) {
            return $this->supplierPurchaseOrders()->where('status', '!=', 'cancelled')->exists();
        }

        return ! $this->items()
            ->whereRaw(
                'quantity > (SELECT COALESCE(SUM(spoi.quantity_ordered), 0) FROM supplier_purchase_order_items spoi JOIN supplier_purchase_orders spo ON spo.id = spoi.supplier_purchase_order_id WHERE spoi.proposal_item_id = proposal_items.id AND spo.status != ? AND spo.deleted_at IS NULL)',
                ['cancelled']
            )->exists();
    }

    /** Status customer PO untuk antrean Purchasing. */
    public function purchasingStatusLabel(): string
    {
        if ($this->status !== 'accepted') {
            return self::statusLabel($this->status);
        }

        if ($this->isPoReturned()) {
            return __('PO Returned (Revision Needed)');
        }

        if ($this->isPoVerified()) {
            return __('PO Verified');
        }

        return $this->isReadyForPurchasing()
            ? __('PO Received — Ready for Purchasing')
            : __('Waiting for Customer PO');
    }

    /**
     * Tahap handoff Sales → Admin, dipakai komponen `x-handoff-status` agar
     * Sales dan Admin membaca tahap yang sama.
     *
     * Null bila quotation belum accepted (belum masuk alur handoff).
     */
    public function handoffStage(): ?string
    {
        if ($this->status !== 'accepted') {
            return null;
        }

        $project = $this->project;

        if (! $project) {
            if (blank($this->po_document_path)) {
                return 'waiting_po';
            }

            // Supplier PO menandakan Admin/Purchasing sudah mulai bekerja.
            return $this->supplierPurchaseOrders()->exists() ? 'in_purchasing' : 'po_received';
        }

        if ($project->bast_signed_customer_at) {
            return 'closed';
        }

        if ($project->bast_ready_at) {
            return 'bast';
        }

        return 'project_created';
    }

    /** Urutan tahap handoff (key => label) untuk komponen status. */
    public static function handoffStages(): array
    {
        return [
            'waiting_po' => __('Waiting for Customer PO'),
            'po_received' => __('PO Received'),
            'in_purchasing' => __('In Purchasing'),
            'project_created' => __('Project Created'),
            'bast' => __('BAST'),
            'closed' => __('Closed'),
        ];
    }

    /** Label satu tahap handoff. */
    public static function handoffStageLabel(string $stage): string
    {
        return self::handoffStages()[$stage] ?? $stage;
    }

    /** Label skema pembayaran untuk form/daftar. */
    /**
     * Payment pada quotation dikunci ke TT in Advance. Nilai lama yang
     * tersimpan tetap tidak dipakai agar semua dokumen seragam.
     */
    public function paymentLabel(): string
    {
        return \App\Support\QuotationHeader::PAYMENT;
    }

    /** Label kolom kode produk sesuai PT quotation. */
    public function productColumnLabel(): string
    {
        return \App\Support\QuotationHeader::productColumnLabel(
            $this->letterhead_pt ?: $this->lead?->customer?->pt_group
        );
    }

    public static function paymentSchemeLabel(?string $scheme): string
    {
        return match ($scheme) {
            'full' => __('Full Payment 100%'),
            'dp' => __('Down Payment + Settlement'),
            'tempo' => __('Tempo / Net Days'),
            default => '-',
        };
    }

    /**
     * Ringkasan syarat bayar yang ditampilkan ke pelanggan & Admin.
     * `payment_terms` (teks bebas) selalu menang bila diisi Sales.
     */
    public function paymentTermsSummary(): string
    {
        if (filled($this->payment_terms)) {
            return $this->payment_terms;
        }

        return match ($this->payment_scheme) {
            'full' => __('Full payment 100%'),
            'dp' => $this->dp_percent !== null
                ? __('DP :dp% + settlement :rest%', [
                    'dp' => self::formatPercent((float) $this->dp_percent),
                    'rest' => self::formatPercent(100 - (float) $this->dp_percent),
                ])
                : __('Down payment + settlement'),
            'tempo' => $this->term_days
                ? __('Net :days days', ['days' => $this->term_days])
                : __('Tempo'),
            default => '-',
        };
    }

    /** Nominal DP yang diharapkan (null bila bukan skema DP). */
    public function expectedDpAmount(): ?float
    {
        if ($this->payment_scheme !== 'dp' || $this->dp_percent === null) {
            return null;
        }

        return round((float) $this->grand_total * (float) $this->dp_percent / 100, 2);
    }

    /** Field handoff yang masih kosong (untuk peringatan di UI Admin). */
    public function handoffWarnings(): array
    {
        $warnings = [];

        if ($this->isPoReturned()) {
            $warnings[] = __('Customer PO was returned by Admin: ') . $this->po_return_reason;
        }

        if (blank($this->po_number)) {
            $warnings[] = __('Customer PO number is missing.');
        }
        if (blank($this->po_date)) {
            $warnings[] = __('Customer PO date is missing.');
        }
        if (blank($this->delivery_deadline)) {
            $warnings[] = __('Delivery deadline is missing.');
        }
        if (blank($this->delivery_address)) {
            $warnings[] = __('Delivery address is missing.');
        }
        if (blank($this->payment_scheme)) {
            $warnings[] = __('Payment terms are missing.');
        }

        return $warnings;
    }

    private static function formatPercent(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'draft' => __('Draft'),
            'pending_technical' => __('Pending Technical'),
            'ready' => __('Ready'),
            'sent' => __('Sent'),
            'viewed' => __('Viewed'),
            'revision' => __('Revision Requested'),
            // Keputusan PRD: di UI/KPI, accepted tampil sebagai "WON".
            'accepted' => __('Won'),
            'rejected' => __('Rejected'),
            'expired' => __('Expired'),
            'cancelled' => __('Cancelled'),
            default => $status,
        };
    }

    /** Warna badge per status (satu sumber untuk index/show/lead). */
    public static function statusBadgeClasses(string $status): string
    {
        return match ($status) {
            'draft' => 'bg-slate-200 text-slate-700 dark:bg-slate-600 dark:text-slate-200',
            'pending_technical' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300',
            'ready' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
            'sent' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300',
            'viewed' => 'bg-cyan-100 text-cyan-800 dark:bg-cyan-900/40 dark:text-cyan-300',
            'revision' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300',
            'accepted' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
            'rejected' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
            'expired' => 'bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-300',
            'cancelled' => 'bg-slate-200 text-slate-700 dark:bg-slate-600 dark:text-slate-200',
            default => 'bg-slate-200 text-slate-700 dark:bg-slate-600 dark:text-slate-200',
        };
    }
}
