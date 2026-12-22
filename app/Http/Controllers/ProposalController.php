<?php

namespace App\Http\Controllers;

use App\Mail\QuotationMail;
use App\Models\AppSetting;
use App\Models\Customer;
use App\Models\GoodsReceipt;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadTask;
use App\Models\PriceRequest;
use App\Models\Product;
use App\Models\ProductPriceLog;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\Proposal;
use App\Models\ProposalAttachment;
use App\Models\ProposalItem;
use App\Models\SalesQuotationMapping;
use App\Models\SupplierInvoice;
use App\Models\SupplierPurchaseOrder;
use App\Models\User;
use App\Models\WorkType;
use App\Notifications\ProjectConvertedNotification;
use App\Notifications\ProposalStatusNotification;
use App\Notifications\PurchasingHandoffNotification;
use App\Rules\ActiveWorkType;
use App\Rules\SecureFile;
use App\Services\CustomerLifecycleService;
use App\Services\Project\ProjectWorkflowService;
use App\Services\QuotationEmailDraftService;
use App\Services\QuotationNumberService;
use App\Services\QuotationPdfService;
use App\Services\QuotationRevisionService;
use App\Services\QuotationSheetSyncService;
use App\Services\QuotationVersionService;
use App\Support\QuotationCalculator;
use App\Support\QuotationHeader;
use App\Support\QuotationSheetPayload;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ProposalController extends Controller
{
    public function __construct(
        private QuotationNumberService $numbers,
        private QuotationVersionService $versions,
        private QuotationPdfService $pdfService,
        private QuotationRevisionService $revisionService,
        private QuotationEmailDraftService $emailDrafts,
    ) {}

    private function log(Lead $lead, string $action, array $changes = []): void
    {
        LeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => auth()->id(),
            'action' => $action,
            'changes' => $changes,
        ]);
    }

    /**
     * Quotation tanpa item/nilai tidak boleh masuk tahap siap kirim atau
     * diterima customer. Ini menjaga agar Admin tidak menerima deal Rp 0.
     */
    private function assertQuotationHasBillableContent(Proposal $proposal): void
    {
        $proposal->loadMissing('items');

        if ($proposal->items->isEmpty() || (float) $proposal->grand_total <= 0) {
            throw ValidationException::withMessages([
                'quotation' => __('Quotation must have at least one item and a total greater than 0 before it can be sent or accepted.'),
            ]);
        }
    }

    /**
     * Buang baris item kosong dari form. Baris kosong tetap dikirim browser
     * saat Sales hanya melampirkan file, jadi jangan sampai dianggap item.
     */
    private function normalizedItems(mixed $items, mixed $optionLabels = null): array
    {
        $normalized = collect(is_array($items) ? $items : [])
            ->filter(function ($item) {
                if (! is_array($item)) {
                    return false;
                }

                return filled($item['description'] ?? null)
                    || (float) ($item['unit_price'] ?? 0) > 0;
            })
            // Pertahankan key asli agar upload gambar per baris tetap cocok
            // dengan nama input `items[<key>][product_image]`.
            ->all();

        if (! is_array($optionLabels)) {
            return $normalized;
        }

        foreach ($normalized as $key => $item) {
            $group = trim((string) ($item['option_group'] ?? '')) ?: 'Opsi 1';
            if (array_key_exists($group, $optionLabels)) {
                $label = trim((string) $optionLabels[$group]);
                $normalized[$key]['option_label'] = $label !== '' ? $label : null;
            }
        }

        return $normalized;
    }

    private function isSuperAdmin(): bool
    {
        return (bool) auth()->user()?->hasRole('super-admin');
    }

    private function isOwner(Proposal $proposal): bool
    {
        return in_array(auth()->id(), array_filter([
            $proposal->created_by,
            $proposal->sales_owner_id,
            $proposal->lead?->assigned_to,
        ]), true);
    }

    /**
     * Inside Sales yang ditugaskan pada task quotation ini boleh melihat dan
     * mengubah draf revisi, tetapi TIDAK memperoleh hak kirim/terima.
     */
    private function isInsideSalesAssignee(Proposal $proposal): bool
    {
        $user = auth()->user();

        return $user
            && $user->can('manage-inside-sales')
            && (int) ($proposal->leadTask?->assigned_to ?? 0) === (int) $user->id;
    }

    /**
     * Baca quotation:
     * - pemilik (Sales Owner / Quotation Maker),
     * - Management (manage-sales-leads) — read-only hub,
     * - Admin & Purchasing (manage-admin) — keperluan handoff,
     * - CEO — read-only sesuai matriks (role aktual, bukan view-admin agar
     *   tidak membuka quotation ke semua role yang punya view-admin).
     * Marketing, teknisi, inside sales/sales non-pemilik: 403.
     */
    /**
     * Unduh file quotation yang di-accept dari Inside Sales (lampiran proposal).
     */
    /** Simpan file quotation yang diunggah ke lampiran proposal. */
    private function storeQuotationFile(Request $request, Proposal $proposal): void
    {
        if (! $request->hasFile('quotation_file')) {
            return;
        }

        $file = $request->file('quotation_file');
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
        $path = $file->storeAs(
            'quotations/'.$proposal->id,
            Str::uuid().'_'.$safeName,
            'private'
        );

        $proposal->attachments()->create([
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
            'uploaded_by' => auth()->id(),
        ]);
    }

    public function downloadAttachment(Proposal $proposal, ProposalAttachment $attachment)
    {
        $this->authorizeView($proposal);

        abort_unless((int) $attachment->proposal_id === (int) $proposal->id, 404);
        abort_unless(Storage::disk('private')->exists($attachment->file_path), 404, __('File not found.'));

        return Storage::disk('private')
            ->download($attachment->file_path, $attachment->original_name);
    }

    /**
     * Sajikan lampiran quotation inline (PDF/gambar/teks tampil di browser);
     * format lain dipaksa unduh oleh SecureFile.
     */
    public function previewAttachment(Proposal $proposal, ProposalAttachment $attachment)
    {
        $this->authorizeView($proposal);

        abort_unless((int) $attachment->proposal_id === (int) $proposal->id, 404);

        return SecureFile::fileResponse(
            'private',
            $attachment->file_path,
            $attachment->original_name
        );
    }

    private function authorizeView(Proposal $proposal): void
    {
        $user = auth()->user();

        abort_unless(
            $this->isSuperAdmin()
            || $this->isOwner($proposal)
            || $this->isInsideSalesAssignee($proposal)
            || $user->can('manage-sales-leads')
            || $user->can('manage-admin')
            || $user->can('manage-technician')
            || $user->hasRole('ceo'),
            403
        );
    }

    /**
     * Lead/customer dianggap sudah "hidup" bila minimal ada satu catatan
     * follow-up (DAR). Dipakai sebagai gerbang anti-ghosting.
     */
    private function hasFollowUpNotes(?Lead $lead): bool
    {
        if (! $lead) {
            return false;
        }

        return $lead->followUps()->exists()
            || ($lead->customer?->followUps()->exists() ?? false);
    }

    /**
     * Tulis quotation (ready/send/respond/PO/convert): HANYA pemilik.
     * Management & CEO hanya baca — tidak memperoleh hak ubah karena
     * punya akses baca (matriks Role & Permission).
     */
    private function authorizeManage(Proposal $proposal): void
    {
        $this->authorizeView($proposal);

        abort_unless($this->isOwner($proposal), 403);
    }

    private function authorizeEdit(Proposal $proposal): void
    {
        // Super Admin boleh menyunting draft/final quotation mana pun;
        // hak kirim/terima tetap lewat authorizeManage.
        // Inside Sales pemilik task boleh menyunting draf revisi tanpa
        // mendapat hak kirim/terima (authorizeManage tetap milik Sales).
        if (! $this->isSuperAdmin() && ! $this->isInsideSalesAssignee($proposal)) {
            $this->authorizeManage($proposal);
        }

        // Selama pending_technical, BOQ dikunci dari sales; hanya tim teknis/admin yang boleh ubah.
        if ($proposal->status === 'pending_technical') {
            abort_unless(auth()->user()->can('manage-technician') || auth()->user()->can('manage-admin'), 422);

            return;
        }

        $canFixZeroReady = $proposal->status === 'ready' && (float) $proposal->grand_total <= 0;

        abort_unless(in_array($proposal->status, ['draft', 'revision'], true) || $canFixZeroReady, 422);
    }

    /** Buat revisi immutable: pemilik quotation atau Inside Sales pemilik task. */
    private function authorizeRevision(Proposal $proposal): void
    {
        $this->authorizeView($proposal);

        abort_unless(
            $this->isSuperAdmin()
            || $this->isOwner($proposal)
            || $this->isInsideSalesAssignee($proposal),
            403
        );
    }

    /** Aksi tim teknis/admin: owner tidak wajib, cukup permission teknis. */
    private function authorizeTechnical(Proposal $proposal): void
    {
        $user = auth()->user();

        // Tim teknis/admin kerja lintas divisi by design: cukup viewAny.
        // (LeadPolicy::view menjebak admin di cabang sales karena ia juga
        // pegang view-sales, jadi authorize penuh tidak dipakai di sini.)
        if ($user->can('manage-technician') || $user->can('manage-admin')) {
            $this->authorize('viewAny', Lead::class);

            return;
        }

        $this->authorizeManage($proposal);
    }

    /**
     * Metadata nomor quotation baru untuk lead ini.
     *
     * @return array{proposal_number:string,sequence_number:int,revision_number:int,company_code:string,quotation_year:int,user_initials:string}
     */
    private function quotationNumberData(Lead $lead, ?User $owner = null, ?string $ptOverride = null): array
    {
        $pt = $ptOverride ?: ($lead->pt_group ?: $lead->customer?->pt_group ?: 'WANI');

        // Inisial pada nomor quotation milik Sales pemilik lead, bukan
        // pembuat draf (Inside Sales / Management). Sales Owner yang dipilih
        // manual di form menang agar nomor mengikuti mapping Sales x PT.
        return $this->numbers->next($pt, $owner ?? $lead->assignee ?? auth()->user());
    }

    /**
     * Sales lapangan tidak lagi membuat quotation langsung. Draf disusun
     * Inside Sales lewat task; Management tetap punya jalur darurat.
     */
    private function authorizeQuotationDraft(Request $request): void
    {
        abort_unless(
            $request->user()?->hasRole('super-admin')
            || $request->user()?->can('manage-inside-sales')
            || $request->user()?->can('manage-sales')
            || $request->user()?->can('manage-sales-leads'),
            403
        );
    }

    private function itemRules(): array
    {
        return [
            'items' => 'nullable|array|max:80',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.item_code' => 'nullable|string|max:100',
            'items.*.description' => 'required|string|max:255',
            'items.*.quantity' => 'required|numeric|min:0.01|max:999999',
            'items.*.unit' => 'nullable|string|max:16',
            'items.*.unit_price' => 'nullable|numeric|min:0|max:999999999999',
            'items.*.unit_cost' => 'nullable|numeric|min:0|max:999999999999',
            'items.*.buying_price' => 'nullable|numeric|min:0|max:999999999999',
            'items.*.buying_price_tax_mode' => 'nullable|in:exclude,include',
            'items.*.margin_percent' => 'nullable|numeric|min:0|max:999',
            'items.*.roundup_step' => 'nullable|integer|in:-5,-4,-3,0',
            'items.*.option_group' => 'nullable|string|max:60',
            'items.*.option_label' => 'nullable|string|max:255',
            'option_labels' => 'nullable|array',
            'option_labels.*' => 'nullable|string|max:255',
            'items.*.item_category' => 'nullable|in:product,installation',
            'items.*.product_image' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:3072',
            'items.*.discount_type' => 'nullable|in:percent,amount',
            'items.*.discount_value' => 'nullable|numeric|min:0|max:999999999999',
            'items.*.target_margin_percent' => 'nullable|numeric|min:0|max:999',
            'items.*.product_price_log_id' => 'nullable|integer|exists:product_price_logs,id',
            'items.*.scope_of_supply' => 'nullable|string|max:100',
            'items.*.lead_time' => 'nullable|string|max:100',
            'items.*.section' => 'nullable|string|max:100',
            'items.*.stock_status' => 'nullable|in:ready,indent',
            'items.*.stock_eta' => 'nullable|string|max:100',
            'items.*.warranty_info' => 'nullable|string|max:255',
            'items.*.service_duration_months' => 'nullable|integer|min:0|max:999',
            'items.*.discount' => 'nullable|numeric|min:0|max:999999999999',
        ];
    }

    /** Aturan header quotation fleksibel (ongkir, instalasi, diskon global, retail). */
    private function quotationFlexRules(): array
    {
        return [
            'sales_owner_id' => 'nullable|exists:users,id',
            'shipping_cost' => 'nullable|numeric|min:0|max:999999999999',
            'include_shipping' => 'nullable|boolean',
            'include_installation' => 'nullable|boolean',
            'global_discount_type' => 'nullable|in:percent,amount',
            'global_discount_value' => 'nullable|numeric|min:0|max:999999999999',
            'is_retail' => 'nullable|boolean',
            'client_po_number' => 'nullable|string|max:100',
            'stock_status' => 'nullable|in:ready,indent',
            'delivery_receipt_number' => 'nullable|string|max:100',
        ];
    }

    /** Payment dikunci TT in Advance; field lama tetap diterima agar kompatibel. */
    private function paymentRules(bool $required = false): array
    {
        return [
            'payment_scheme' => 'nullable|string|max:20',
            'dp_percent' => 'nullable|numeric|min:0|max:99',
            'term_days' => 'nullable|integer|min:1|max:365',
            'payment_terms_text' => 'nullable|string|max:255',
            'payment_terms' => 'nullable|string|max:255',
            'delivery_terms' => 'nullable|string|max:255',
            'warranty_terms' => 'nullable|string|max:255',
        ];
    }

    private function normalizeCustomFileName(mixed $value): ?string
    {
        $name = QuotationSheetPayload::sanitizeFileName(is_string($value) ? $value : '');

        return $name !== '' ? mb_substr($name, 0, 150) : null;
    }

    /**
     * Simpan nama file/tab final dari form; bila kosong, susun default
     * `{urut 3 digit} - {produk utama} - {customer}` dari data quotation.
     */
    private function applyCustomFileName(Proposal $proposal, mixed $submitted, bool $regenerateWhenBlank = true): void
    {
        $name = $this->normalizeCustomFileName($submitted);

        if ($name === null && $regenerateWhenBlank) {
            $proposal->load(['items.product', 'lead.customer']);
            $name = $this->normalizeCustomFileName(
                QuotationSheetPayload::defaultFileNameForProposal($proposal, 100),
            );
        }

        if ($name !== null && $proposal->custom_file_name !== $name) {
            $proposal->forceFill(['custom_file_name' => $name])->save();
        }
    }

    /**
     * Terapkan header quotation yang dikunci/dihitung otomatis setelah item
     * tersimpan: Payment TT in Advance dan Delivery Time dari lead time item.
     */
    private function applyQuotationHeader(Proposal $proposal): void
    {
        $proposal->load('items');

        $proposal->forceFill([
            'payment_scheme' => 'full',
            'dp_percent' => null,
            'term_days' => null,
            'payment_terms_text' => QuotationHeader::PAYMENT,
            'payment_terms' => QuotationHeader::PAYMENT,
            'delivery_terms' => QuotationHeader::deliveryTime($proposal->items),
            'include_installation' => (bool) $proposal->include_installation
                || $proposal->items->contains(fn ($item) => $item->isInstallation()),
        ])->save();
    }

    /**
     * Tolak perubahan harga modal dari pengguna tanpa kewenangan (anti-tamper).
     */
    private function assertNoCostTampering(array $items, bool $canManageCost): void
    {
        if ($canManageCost) {
            return;
        }

        foreach ($items as $item) {
            if (array_key_exists('unit_cost', $item)
                && $item['unit_cost'] !== null && $item['unit_cost'] !== '') {
                abort(403, __('You are not allowed to modify cost prices.'));
            }
        }
    }

    /**
     * Simpan item + snapshot harga modal.
     *
     * - Pengguna berwenang (manage-admin): nilai eksplisit dipakai; kolom
     *   kosong = pertahankan snapshot lama / default produk.
     * - Pengguna lain: unit_cost tidak boleh dikirim; nilai lama DIPERTAHANKAN
     *   (snapshot historis tidak berubah), item baru = snapshot produk saat
     *   dibuat. Data historis tidak pernah diisi angka perkiraan.
     */
    private function persistItems(Proposal $proposal, array $items, bool $canManageCost, ?Request $request = null): void
    {
        $existing = [];
        foreach ($proposal->items()->get() as $old) {
            $key = $this->itemIdentityKey(
                $old->option_group ?: 'Opsi 1',
                $old->product_id,
                $old->description,
            );
            $existing[$key] ??= $old;
        }

        $proposal->items()->delete();

        foreach ($items as $index => $item) {
            $qty = (float) $item['quantity'];
            $optionGroup = trim((string) ($item['option_group'] ?? '')) ?: 'Opsi 1';
            $categoryValue = $item['item_category'] ?? 'product';
            $category = in_array($categoryValue, ['product', 'installation'], true)
                ? $categoryValue
                : 'product';
            $key = $this->itemIdentityKey($optionGroup, $item['product_id'] ?? null, $item['description']);
            $previous = $existing[$key] ?? null;
            $optionLabel = array_key_exists('option_label', $item)
                ? (trim((string) ($item['option_label'] ?? '')) ?: null)
                : $previous?->option_label;

            $priceLog = null;
            if (! empty($item['product_price_log_id'])) {
                $priceLog = ProductPriceLog::query()
                    ->whereKey($item['product_price_log_id'])
                    ->where('price_type', 'cost')
                    ->when(! empty($item['product_id']), fn ($query) => $query
                        ->where('product_id', $item['product_id']))
                    ->first();
            }

            $taxMode = in_array(($item['buying_price_tax_mode'] ?? null), ['exclude', 'include'], true)
                ? $item['buying_price_tax_mode']
                : ($previous?->buying_price_tax_mode ?: 'exclude');

            $hasBuyingPrice = array_key_exists('buying_price', $item)
                && $item['buying_price'] !== null && $item['buying_price'] !== '';

            if ($hasBuyingPrice) {
                $buyingPrice = round((float) $item['buying_price'], 2);
                $netCost = QuotationCalculator::netBuyingPrice($buyingPrice, $taxMode);
            } elseif ($canManageCost
                && array_key_exists('unit_cost', $item)
                && $item['unit_cost'] !== null && $item['unit_cost'] !== '') {
                // Form lama hanya mengirim harga modal bersih.
                $netCost = round((float) $item['unit_cost'], 2);
                $buyingPrice = $netCost;
                $taxMode = 'exclude';
            } elseif ($priceLog) {
                $buyingPrice = round((float) ($priceLog->price_entered ?? $priceLog->price), 2);
                $netCost = QuotationCalculator::netBuyingPrice(
                    $buyingPrice,
                    ($priceLog->price_includes_tax ?? false) ? 'include' : 'exclude',
                );
            } elseif ($previous) {
                $buyingPrice = (float) ($previous->buying_price ?: $previous->unit_cost ?: 0);
                $netCost = $previous->unit_cost === null ? null : (float) $previous->unit_cost;
                $taxMode = $previous->buying_price_tax_mode ?: 'exclude';
            } elseif (! empty($item['product_id'])) {
                $product = Product::find($item['product_id']);
                $buyingPrice = (float) ($product?->cost_price ?? 0);
                $netCost = $product?->cost_price === null ? null : (float) $product->cost_price;
            } else {
                $buyingPrice = 0.0;
                $netCost = null;
            }

            $margin = array_key_exists('margin_percent', $item) && $item['margin_percent'] !== null && $item['margin_percent'] !== ''
                ? (float) $item['margin_percent']
                : (float) ($item['target_margin_percent'] ?? $previous?->margin_percent ?? $proposal->default_margin_percent ?? 0);

            $roundupStep = (int) ($item['roundup_step'] ?? $previous?->roundup_step ?? -5);
            if (! in_array($roundupStep, QuotationCalculator::ROUNDUP_STEPS, true)) {
                $roundupStep = -5;
            }

            $priceMissing = ! array_key_exists('unit_price', $item)
                || $item['unit_price'] === null || $item['unit_price'] === '';
            $price = $priceMissing
                ? QuotationCalculator::suggestedUnitPrice((float) ($netCost ?? 0), $margin, $roundupStep)
                : (float) $item['unit_price'];

            // Dukungan form lama: `discount` nominal tanpa `discount_type`.
            $discountType = in_array(($item['discount_type'] ?? null), ['percent', 'amount'], true)
                ? $item['discount_type']
                : (array_key_exists('discount', $item) && ! array_key_exists('discount_type', $item) ? 'amount' : 'percent');
            $discountValue = array_key_exists('discount_value', $item) && $item['discount_value'] !== null && $item['discount_value'] !== ''
                ? (float) $item['discount_value']
                : (float) ($item['discount'] ?? 0);

            $discountAmount = QuotationCalculator::lineDiscountAmount($qty, $price, $discountType, $discountValue);
            $subtotal = QuotationCalculator::lineTotal($qty, $price, $discountType, $discountValue);

            $stockStatus = filled($item['stock_status'] ?? null)
                ? $item['stock_status']
                : ($priceLog?->stock_status ?? $previous?->stock_status);
            $stockEta = filled($item['stock_eta'] ?? null)
                ? $item['stock_eta']
                : ($priceLog?->stock_eta ?? $previous?->stock_eta);
            $warrantyInfo = filled($item['warranty_info'] ?? null)
                ? $item['warranty_info']
                : ($priceLog?->warranty_info ?? $previous?->warranty_info);
            $serviceDurationMonths = null;
            if ($this->isNtiProposal($proposal)) {
                if (array_key_exists('service_duration_months', $item)) {
                    $rawDuration = $item['service_duration_months'];
                    $serviceDurationMonths = ($rawDuration !== null && $rawDuration !== '' && (int) $rawDuration > 0)
                        ? (int) $rawDuration
                        : null;
                } else {
                    $serviceDurationMonths = $previous?->service_duration_months ?: null;
                }
            }

            // Upload gambar opsional; baris lama mempertahankan gambar bila
            // user tidak mengunggah ulang.
            $imagePath = $previous?->product_image_path;
            if ($request && $request->hasFile('items.'.$index.'.product_image')) {
                $file = $request->file('items.'.$index.'.product_image');
                $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
                $imagePath = $file->storeAs(
                    'proposals/'.$proposal->id.'/items',
                    Str::uuid().'.'.$extension,
                    'private'
                );

                if ($previous?->product_image_path) {
                    // Gambar bisa dipakai bersama oleh quotation hasil clone;
                    // jangan hapus file yang masih direferensikan baris lain.
                    $stillUsed = ProposalItem::query()
                        ->where('product_image_path', $previous->product_image_path)
                        ->where('id', '!=', $previous->id)
                        ->exists();

                    if (! $stillUsed) {
                        Storage::disk('private')->delete($previous->product_image_path);
                    }
                }
            }

            $proposal->items()->create([
                'product_id' => $item['product_id'] ?? null,
                'product_price_log_id' => $priceLog?->id ?? $previous?->product_price_log_id,
                'item_code' => QuotationHeader::normalizeItemCode(
                    $item['item_code'] ?? $previous?->item_code,
                    $proposal->letterhead_pt ?: $proposal->lead?->customer?->pt_group,
                ),
                'description' => $item['description'],
                'service_duration_months' => $serviceDurationMonths,
                'scope_of_supply' => filled($item['scope_of_supply'] ?? null)
                    ? strtoupper(trim((string) $item['scope_of_supply']))
                    : $previous?->scope_of_supply,
                'lead_time' => filled($item['lead_time'] ?? null)
                    ? $item['lead_time']
                    : $previous?->lead_time,
                'section' => filled($item['section'] ?? null)
                    ? $item['section']
                    : ($previous?->section ?? 'MATERIAL'),
                'option_group' => $optionGroup,
                'option_label' => $optionLabel,
                'item_category' => $category,
                'product_image_path' => $imagePath,
                'quantity' => $qty,
                'unit' => $item['unit'] ?? 'PCS',
                'unit_price' => $price,
                'unit_cost' => $netCost,
                'buying_price' => $buyingPrice,
                'buying_price_tax_mode' => $taxMode,
                'margin_percent' => $margin,
                'roundup_step' => $roundupStep,
                'target_margin_percent' => $margin,
                'stock_status' => $stockStatus,
                'stock_eta' => $stockStatus === 'indent' ? $stockEta : null,
                'warranty_info' => $warrantyInfo,
                'discount' => $discountAmount,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'subtotal' => $subtotal,
            ]);
        }

        $proposal->recalculate();
    }

    private function itemIdentityKey(string $optionGroup, mixed $productId, mixed $description): string
    {
        $identity = ! empty($productId)
            ? 'p'.$productId
            : 'd'.mb_strtolower(trim((string) $description));

        return mb_strtolower($optionGroup).'|'.$identity;
    }

    private function isNtiProposal(Proposal $proposal): bool
    {
        $company = strtoupper(trim((string) (
            $proposal->letterhead_pt
            ?: $proposal->company_code
            ?: $proposal->lead?->customer?->pt_group
            ?: $proposal->lead?->pt_group
            ?: ''
        )));

        return $company === 'NTI';
    }

    /** Nilai header fleksibel dari request (ongkir, diskon global, retail). */
    private function flexibleHeaderPayload(array $validated, ?Proposal $proposal = null): array
    {
        $shipping = round(max(0, (float) ($validated['shipping_cost'] ?? 0)), 2);
        $globalType = $validated['global_discount_type'] ?? null;
        $globalValue = (float) ($validated['global_discount_value'] ?? 0);

        // Kompatibilitas form lama yang hanya mengirim field `discount`.
        if ($globalType === null && array_key_exists('discount', $validated)) {
            $globalType = 'amount';
            $globalValue = (float) ($validated['discount'] ?? 0);
        }

        return [
            'sales_owner_id' => $validated['sales_owner_id'] ?? $proposal?->sales_owner_id,
            'shipping_cost' => $shipping,
            'include_shipping' => (bool) ($validated['include_shipping'] ?? ($shipping > 0)),
            'include_installation' => (bool) ($validated['include_installation'] ?? false),
            'global_discount_type' => $globalType,
            'global_discount_value' => $globalValue,
            'is_retail' => (bool) ($validated['is_retail'] ?? $proposal?->is_retail ?? false),
            'client_po_number' => $validated['client_po_number'] ?? $proposal?->client_po_number,
            'stock_status' => $validated['stock_status'] ?? $proposal?->stock_status,
            'delivery_receipt_number' => $validated['delivery_receipt_number'] ?? $proposal?->delivery_receipt_number,
        ];
    }

    private function syncQuotationSheet(Proposal $proposal, string $redirectMessage, ?string $redirectTo = null): RedirectResponse
    {
        $result = app(QuotationSheetSyncService::class)->sync($proposal->refresh());
        $redirect = redirect()->to($redirectTo ?? route('sales.proposals.show', $proposal))
            ->with('success', $redirectMessage);

        if ($result['status'] === 'synced') {
            $redirect->with('success', $redirectMessage.' '.__('Google Sheets tab :tab is ready.', ['tab' => $result['tab']]));
        } elseif (! empty($result['warning'])) {
            $redirect->with('warning', $result['warning']);
        }

        return $redirect;
    }

    public function index(Request $request)
    {
        $base = $this->scopedQuery();

        $kpi = [
            'draft' => (clone $base)->where('status', 'draft')->count(),
            'pending_technical' => (clone $base)->where('status', 'pending_technical')->count(),
            'sent' => (clone $base)->where('status', 'sent')->count(),
            'viewed' => (clone $base)->where('status', 'viewed')->count(),
            'expiring' => (clone $base)->whereIn('status', ['ready', 'sent', 'viewed'])
                ->whereNotNull('valid_until')
                ->whereDate('valid_until', '>=', today())
                ->whereDate('valid_until', '<=', today()->addDays(7))->count(),
            'won_month' => (clone $base)->where('status', 'accepted')
                ->whereMonth('updated_at', now()->month)
                ->whereYear('updated_at', now()->year)->count(),
        ];

        $query = (clone $base)->with(['lead.customer', 'lead.assignee', 'leadTask', 'creator', 'salesOwner']);

        $filters = $this->applyQuotationFilters($query, $request);
        $recap = $this->quotationRecapSummary($query);

        // Sorting memakai nilai mentah (angka/tanggal), bukan teks yang tampil.
        $sortable = [
            'number' => 'proposal_number',
            'customer' => 'customer',
            'amount' => 'grand_total',
            'status' => 'status',
            'valid_until' => 'valid_until',
            'created_at' => 'created_at',
        ];
        $sort = (string) $request->get('sort', '');
        $direction = strtolower((string) $request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        if (isset($sortable[$sort])) {
            $query->orderBy($sortable[$sort], $direction);
        } else {
            $query->orderByDesc('created_at');
        }

        $perPage = (int) $request->get('per_page', 10);
        if (! in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $proposals = $query->paginate($perPage)->withQueryString();
        $statuses = Proposal::STATUSES;
        $salesOwners = $this->salesOwnerOptions();

        return view('sales.proposals.index', compact('proposals', 'kpi', 'statuses', 'filters', 'recap', 'salesOwners'));
    }

    /**
     * Terapkan seluruh filter daftar/rekap quotation. Dipakai bersama oleh
     * halaman daftar dan export Excel agar angka serta isi file selalu sama.
     */
    private function applyQuotationFilters($query, Request $request): array
    {
        $filters = [
            'date_from' => trim((string) $request->get('date_from', '')),
            'date_to' => trim((string) $request->get('date_to', '')),
            'month' => trim((string) $request->get('month', '')),
            'company_code' => strtoupper(trim((string) $request->get('company_code', ''))),
            'sales_owner' => trim((string) ($request->get('sales_owner_id') ?: $request->get('sales_owner', ''))),
            'category' => trim((string) $request->get('category', '')),
            'status' => trim((string) $request->get('status', '')),
            'search' => trim((string) $request->get('search', '')),
            'filter' => trim((string) $request->get('filter', '')),
        ];

        if ($filters['date_from'] !== '' && strtotime($filters['date_from']) !== false) {
            $query->whereDate('proposal_date', '>=', $filters['date_from']);
        } else {
            $filters['date_from'] = '';
        }

        if ($filters['date_to'] !== '' && strtotime($filters['date_to']) !== false) {
            $query->whereDate('proposal_date', '<=', $filters['date_to']);
        } else {
            $filters['date_to'] = '';
        }

        if (preg_match('/^\d{4}-\d{2}$/', $filters['month']) === 1) {
            [$year, $month] = explode('-', $filters['month']);
            $query->whereYear('proposal_date', (int) $year)->whereMonth('proposal_date', (int) $month);
        } else {
            $filters['month'] = '';
        }

        if (in_array($filters['company_code'], Lead::PT_GROUPS, true)) {
            $query->where(function ($q) use ($filters) {
                $q->where('company_code', $filters['company_code'])
                    ->orWhere('letterhead_pt', $filters['company_code']);
            });
        } else {
            $filters['company_code'] = '';
        }

        if ($filters['sales_owner'] !== '' && ctype_digit($filters['sales_owner'])) {
            $ownerId = (int) $filters['sales_owner'];
            $query->where(function ($q) use ($ownerId) {
                $q->where('sales_owner_id', $ownerId)
                    ->orWhereHas('lead', fn ($lead) => $lead->where('assigned_to', $ownerId));
            });
        } else {
            $filters['sales_owner'] = '';
        }

        if ($filters['category'] === 'retail') {
            $query->where('is_retail', true);
        } elseif ($filters['category'] === 'project') {
            $query->where(function ($q) {
                $q->where('is_retail', false)->orWhereNull('is_retail');
            });
        } else {
            $filters['category'] = '';
        }

        if ($filters['status'] !== '' && in_array($filters['status'], Proposal::STATUSES, true)) {
            $query->where('status', $filters['status']);
        } else {
            $filters['status'] = '';
        }

        // Filter turunan mengikuti definisi KPI supaya jumlah kartu selalu
        // sama dengan jumlah baris hasil filter.
        if ($filters['filter'] === 'expiring') {
            $query->whereIn('status', ['ready', 'sent', 'viewed'])
                ->whereNotNull('valid_until')
                ->whereDate('valid_until', '>=', today())
                ->whereDate('valid_until', '<=', today()->addDays(7));
        } elseif ($filters['filter'] === 'won_month') {
            $query->where('status', 'accepted')
                ->whereMonth('updated_at', now()->month)
                ->whereYear('updated_at', now()->year);
        } else {
            $filters['filter'] = '';
        }

        if ($filters['search'] !== '') {
            $query->where(fn ($q) => $q->whereLike('proposal_number', "%{$filters['search']}%")
                ->orWhereLike('customer', "%{$filters['search']}%"));
        }

        return $filters;
    }

    /** Ringkasan angka rekap yang otomatis mengikuti filter aktif. */
    private function quotationRecapSummary($query): array
    {
        $draftSent = ['draft', 'pending_technical', 'ready', 'sent', 'viewed', 'revision'];
        $won = ['accepted'];
        $lost = ['rejected', 'expired', 'cancelled'];

        return [
            'total_count' => (clone $query)->count(),
            'total_value' => (float) (clone $query)->sum('grand_total'),
            'draft_sent_count' => (clone $query)->whereIn('status', $draftSent)->count(),
            'draft_sent_value' => (float) (clone $query)->whereIn('status', $draftSent)->sum('grand_total'),
            'won_count' => (clone $query)->whereIn('status', $won)->count(),
            'won_value' => (float) (clone $query)->whereIn('status', $won)->sum('grand_total'),
            'lost_count' => (clone $query)->whereIn('status', $lost)->count(),
            'lost_value' => (float) (clone $query)->whereIn('status', $lost)->sum('grand_total'),
        ];
    }

    /** Export Excel daftar/rekap quotation sesuai filter aktif di layar. */
    public function exportQuotationExcel(Request $request)
    {
        $query = $this->scopedQuery()->with(['lead.customer', 'lead.assignee', 'leadTask', 'creator', 'salesOwner']);
        $filters = $this->applyQuotationFilters($query, $request);
        $recap = $this->quotationRecapSummary($query);

        $proposals = $query->orderByDesc('proposal_date')->orderByDesc('id')->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(__('Quotation Recap'));

        $sheet->fromArray([__('Quotation List & Rekap')], null, 'A1');
        $sheet->mergeCells('A1:I1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $sheet->fromArray([
            [__('Total Quotation'), $recap['total_count'], __('Total Nominal'), 'Rp '.number_format($recap['total_value'], 0, ',', '.')],
            [__('Draft / Sent'), $recap['draft_sent_count'], 'Rp '.number_format($recap['draft_sent_value'], 0, ',', '.')],
            [__('Won / Jadi PO'), $recap['won_count'], 'Rp '.number_format($recap['won_value'], 0, ',', '.')],
            [__('Lost / Tidak Jadi PO'), $recap['lost_count'], 'Rp '.number_format($recap['lost_value'], 0, ',', '.')],
        ], null, 'A2');

        $headers = [
            __('No'),
            __('Quotation No.'),
            __('Quotation Date'),
            __('Customer'),
            __('Company'),
            __('Sales Owner'),
            __('Category'),
            __('Status'),
            __('Grand Total'),
        ];

        $sheet->fromArray($headers, null, 'A7');
        $sheet->getStyle('A7:I7')->getFont()->setBold(true);
        $sheet->freezePane('A8');

        $row = 8;
        foreach ($proposals as $index => $proposal) {
            $owner = $proposal->ownerUser()?->name ?? '-';
            $category = $proposal->is_retail ? __('Retail') : __('Project');

            $sheet->fromArray([
                $index + 1,
                $proposal->proposal_number,
                $proposal->proposal_date?->format('d/m/Y') ?? '-',
                $proposal->customer ?: ($proposal->lead?->customer?->name ?? '-'),
                $proposal->company_code ?: ($proposal->letterhead_pt ?: '-'),
                $owner,
                $category,
                Proposal::statusLabel($proposal->status),
                (float) $proposal->grand_total,
            ], null, 'A'.$row);

            $sheet->getStyle('I'.$row)->getNumberFormat()->setFormatCode('#,##0');
            $row++;
        }

        foreach (range('A', 'I') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'quotation-recap-'.now()->format('Ymd-His').'.xlsx';

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Scope proposal milik user (sales biasa hanya buatannya / lead-nya). */
    private function scopedQuery()
    {
        $user = auth()->user();

        $query = Proposal::query()->where('is_latest', true);

        if (! $user->can('manage-sales-leads') && ! $user->can('manage-admin')) {
            $query->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                    ->orWhere('sales_owner_id', $user->id)
                    ->orWhereHas('lead', fn ($l) => $l->where('assigned_to', $user->id))
                    // Inside Sales melihat quotation dari task yang di-assign
                    // kepadanya, walau pembuat quotation adalah sales lain.
                    ->orWhereHas('leadTask', fn ($task) => $task->where('assigned_to', $user->id));
            });
        }

        return $query;
    }

    public function create(Request $request)
    {
        $this->authorizeQuotationDraft($request);

        // Menu Inside Sales → Buat Quotation: default langsung mode retail.
        // Pilih `?mode=project` untuk membuat quotation dari lead/task proyek.
        if ($request->routeIs('inside-sales.*')
            && ! $request->filled('lead_id')
            && $request->query('mode') !== 'project') {
            return $this->createRetail($request);
        }

        $leadTask = null;
        if ($request->filled('lead_task_id')) {
            $leadTask = LeadTask::with(['lead.customer.contacts', 'lead.assignee', 'items.product', 'proposal'])
                ->findOrFail($request->integer('lead_task_id'));
            abort_if(
                $leadTask->isDocumentRequest(),
                422,
                __('This request is for a document, not a quotation.')
            );
            $request->merge(['lead_id' => $leadTask->lead_id]);
        }

        $priceRequest = null;
        if ($request->filled('price_request_id')) {
            $priceRequest = PriceRequest::with('customer')->findOrFail($request->integer('price_request_id'));
            $this->authorize('view', $priceRequest);
            abort_if($priceRequest->proposal_id, 422, __('This price request already has a quotation.'));
        }

        // Tanpa lead: tampilkan pemilih lead dulu (mis. dari tombol + di
        // daftar proposal), bukan 404.
        if (! $request->filled('lead_id')) {
            $user = $request->user();
            $query = Lead::with('customer')->latest();

            if ($priceRequest) {
                $query->where('customer_id', $priceRequest->customer_id);
            }

            if (! $this->isSuperAdmin() && $user->can('manage-inside-sales')) {
                // Inside Sales memilih lead dari task yang di-assign kepadanya.
                // Super Admin tetap melihat seluruh lead agar bisa membuat
                // quotation dari antrean mana pun.
                $query->whereHas('tasks', fn ($task) => $task->where('assigned_to', $user->id));
            } elseif (! $user->can('manage-sales-leads') && ! $user->can('manage-marketing')) {
                $query->where('assigned_to', $user->id);
            }

            $q = trim((string) $request->get('q'));
            if ($q !== '') {
                $query->where(function ($w) use ($q) {
                    if (ctype_digit($q)) {
                        $w->orWhere('id', (int) $q);
                    }
                    $w->orWhereHas('customer', fn ($c) => $c->whereLike('name', $q));
                });
            }

            $leads = $query->limit(100)->get();

            return view('sales.proposals.select-lead', compact('leads', 'q', 'priceRequest'));
        }

        $lead = Lead::with('customer.contacts')->findOrFail($request->get('lead_id'));
        $this->authorize('view', $lead);

        if ($priceRequest) {
            abort_unless((int) $priceRequest->customer_id === (int) $lead->customer_id, 422, __('The selected lead does not match the price request customer.'));
        }

        if ($leadTask) {
            abort_unless((int) $leadTask->lead_id === (int) $lead->id, 422, __('The task does not belong to the selected lead.'));
            $user = $request->user();
            $isTaskWorker = (int) $leadTask->assigned_to === (int) $user->id;
            abort_unless(
                $this->isSuperAdmin()
                || $isTaskWorker
                || $user->can('manage-inside-sales')
                || $user->can('manage-sales-leads')
                || $user->can('manage-sales'),
                403
            );
        }

        $completedTech = $lead->technicalRequests()->where('status', 'completed')->latest()->first();
        $prefillNotes = $lead->kebutuhan;
        $prefillItems = $this->prefillQuotationItems($lead, $leadTask);
        $quantityWarnings = $this->estimatorQuantityWarnings($leadTask);
        $prefillDescription = \App\Support\QuotationProjectDescriptionPrefill::forLead($lead, $leadTask);

        return view('sales.proposals.create', [
            'lead' => $lead,
            'leadTask' => $leadTask,
            'completedTech' => $completedTech,
            'prefillNotes' => $prefillNotes,
            'prefillItems' => $prefillItems,
            'prefillDescription' => $prefillDescription,
            'quantityWarnings' => $quantityWarnings,
            'priceRequest' => $priceRequest,
            'salesOwners' => $this->salesOwnerOptions(),
            'formAction' => $leadTask ? route('sales.proposals.store') : null,
            'cancelUrl' => $leadTask ? route('lead-tasks.show', $leadTask) : null,
        ]);
    }

    /**
     * Baris awal form quotation: item task Inside Sales bila ada, atau item
     * Estimator yang sudah dijawab agar Inside Sales tinggal menyesuaikan.
     *
     * @return array<int, array<string, mixed>>
     */
    private function prefillQuotationItems(Lead $lead, ?LeadTask $leadTask): array
    {
        if (! $leadTask) {
            return [];
        }

        if ($leadTask->items->isNotEmpty()) {
            return $leadTask->items->values()->map(fn ($item, int $index) => [
                'product_id' => $item->product_id,
                'product_price_log_id' => $item->product_price_log_id,
                'item_code' => $item->scope_of_supply,
                'description' => $item->description,
                'service_duration_months' => null,
                'scope_of_supply' => $item->scope_of_supply,
                'lead_time' => $item->lead_time,
                'section' => $item->section ?: 'MATERIAL',
                'option_group' => 'Opsi 1',
                'item_category' => 'product',
                'product_image_path' => null,
                'quantity' => (float) $item->quantity,
                'unit' => $item->unit ?: 'pcs',
                'unit_price' => (float) $item->unit_price,
                'unit_cost' => $item->unit_cost !== null ? (float) $item->unit_cost : null,
                'buying_price' => (float) ($item->unit_cost ?? 0),
                'buying_price_tax_mode' => 'exclude',
                'margin_percent' => (float) ($item->target_margin_percent ?? AppSetting::defaultMarginPercent()),
                'roundup_step' => -5,
                'stock_status' => $item->stock_status,
                'stock_eta' => $item->stock_eta,
                'warranty_info' => $item->warranty_info,
                'discount_type' => 'amount',
                'discount_value' => (float) ($item->discount ?? 0),
            ])->all();
        }

        $estimatorRequest = $leadTask->resolvedEstimatorRequest();
        $estimatorRequest?->load(['items' => fn ($query) => $query
            ->whereIn('status', ['answered', 'accepted'])
            ->with(['product', 'priceLog'])
            ->orderBy('id')]);

        if (! $estimatorRequest) {
            return [];
        }

        return $estimatorRequest->items->values()->map(function ($item, int $index) {
            $priceLog = $item->priceLog;
            $cost = $priceLog?->price ?? $item->price_before_tax ?? $item->price;

            return [
                'product_id' => $item->product_id,
                'product_price_log_id' => $priceLog?->id,
                'item_code' => $item->product?->sku,
                'description' => $item->description,
                'service_duration_months' => null,
                'scope_of_supply' => $item->product?->sku,
                'lead_time' => null,
                'section' => 'MATERIAL',
                'option_group' => 'Opsi 1',
                'item_category' => 'product',
                'product_image_path' => null,
                'quantity' => (float) $item->quantity,
                'unit' => $item->unit ?: 'pcs',
                'unit_price' => 0,
                'unit_cost' => $cost !== null ? (float) $cost : null,
                'buying_price' => $cost !== null ? (float) $cost : 0,
                'buying_price_tax_mode' => 'exclude',
                'margin_percent' => (float) AppSetting::defaultMarginPercent(),
                'roundup_step' => -5,
                'stock_status' => $priceLog?->stock_status,
                'stock_eta' => $priceLog?->stock_eta,
                'warranty_info' => $priceLog?->warranty_info,
                'discount_type' => 'amount',
                'discount_value' => 0,
            ];
        })->all();
    }

    /**
     * Peringatan bila kuantitas item Estimator berbeda dari item task.
     *
     * @return array<int, string>
     */
    private function estimatorQuantityWarnings(?LeadTask $leadTask): array
    {
        if (! $leadTask) {
            return [];
        }

        $estimatorRequest = $leadTask->resolvedEstimatorRequest();
        $estimatorRequest?->load(['items' => fn ($query) => $query->whereIn('status', ['answered', 'accepted'])]);

        $warnings = [];
        foreach ($estimatorRequest?->items ?? [] as $estimatorItem) {
            if (! $estimatorItem->product_id) {
                continue;
            }

            $taskItem = $leadTask->items->firstWhere('product_id', $estimatorItem->product_id);
            if (! $taskItem) {
                $warnings[] = __(':item from Estimator is not in the task items.', ['item' => $estimatorItem->description]);

                continue;
            }

            if (abs((float) $taskItem->quantity - (float) $estimatorItem->quantity) > 0.0001) {
                $warnings[] = __(':item quantity differs: Estimator :estimator, task :task.', [
                    'item' => $estimatorItem->description,
                    'estimator' => rtrim(rtrim(number_format((float) $estimatorItem->quantity, 2, ',', '.'), '0'), ','),
                    'task' => rtrim(rtrim(number_format((float) $taskItem->quantity, 2, ',', '.'), '0'), ','),
                ]);
            }
        }

        return $warnings;
    }

    public function store(Request $request)
    {
        $this->authorizeQuotationDraft($request);

        $request->merge(['items' => $this->normalizedItems($request->input('items'), $request->input('option_labels'))]);

        $validated = $request->validate(array_merge([
            'lead_id' => 'required|exists:leads,id',
            'lead_task_id' => 'nullable|exists:lead_tasks,id',
            'proposal_date' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:proposal_date',
            'customer_address' => 'nullable|string|max:2000',
            'contact_name' => 'nullable|string|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:50',
            // Form mewajibkan isi; server tetap menerima kosong agar API lama
            // dan data lead lama tidak pecah, lalu memakai judul proyek lead.
            'project_description' => 'nullable|string|max:3000',
            'letterhead_pt' => 'nullable|in:'.implode(',', array_keys(config('companies'))),
            'discount' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'default_margin_percent' => 'nullable|numeric|min:0|max:999',
            'notes' => 'nullable|string',
            'internal_notes' => 'nullable|string',
            'custom_file_name' => 'nullable|string|max:150',
            'google_sheet_tab_name' => 'nullable|string|max:150',
            'price_request_id' => 'nullable|exists:price_requests,id',
            'quotation_file' => ['nullable', 'file', 'max:10240', SecureFile::documents()],
        ], $this->paymentRules(), $this->itemRules(), $this->quotationFlexRules()));

        $items = $validated['items'] ?? [];

        abort_if(empty($items) && ! $request->hasFile('quotation_file'), 422,
            __('Please upload the quotation file or fill at least one item.'));

        $canManageCost = Gate::allows('updateCost', Proposal::class);
        $this->assertNoCostTampering($items, $canManageCost);

        $lead = Lead::with('customer.contacts')->findOrFail($validated['lead_id']);
        $this->authorize('view', $lead);

        $leadTask = null;
        if (! empty($validated['lead_task_id'])) {
            $leadTask = LeadTask::with('assignee')->findOrFail($validated['lead_task_id']);
            abort_unless((int) $leadTask->lead_id === (int) $lead->id, 422, __('The task does not belong to the selected lead.'));
            abort_if($leadTask->isDocumentRequest(), 422, __('This request is for a document, not a quotation.'));
            $user = $request->user();
            abort_unless(
                $this->isSuperAdmin()
                || (int) $leadTask->assigned_to === (int) $user->id
                || $user->can('manage-inside-sales')
                || $user->can('manage-sales-leads')
                || $user->can('manage-sales'),
                403
            );
        }

        // Sales Owner otomatis mengikuti aturan peluang:
        // - RETAIL: PIC Inside Sales pemegang task (Aldy/Dini).
        // - PROJEK: Sales pemegang klien, walau quotation dibuat Inside Sales.
        // Nilai manual di form tetap menang; nomor & target Sheets mengikuti
        // pasangan Sales Owner x PT.
        $salesOwner = ! empty($validated['sales_owner_id'])
            ? User::find($validated['sales_owner_id'])
            : (($validated['is_retail'] ?? $lead->opportunity_type === 'retail')
                ? ($leadTask?->assignee ?? $lead->assignee ?? $request->user())
                : ($lead->assignee ?? $request->user()));
        $validated['sales_owner_id'] ??= $salesOwner?->id;

        // Tipe penawaran mewarisi kategori peluang lead. Quotation yang dibuat
        // langsung tanpa task Marketing default Retail.
        $validated['is_retail'] ??= $lead->opportunity_type === 'retail'
            || ! $lead->tasks()->exists();
        $validated['payment_terms_text'] = $validated['payment_terms_text'] ?? 'TT in Advance';

        // Anti-ghosting: jangan buat penawaran untuk lead yang belum pernah
        // dicatat update/follow-up-nya. RETAIL dari Marketing dan request
        // Inside Sales dikecualikan karena brief sudah ada di task/lead.
        if (! $leadTask && ! $lead->isRetailOpportunity() && ! $this->hasFollowUpNotes($lead)) {
            return back()->withInput()->withErrors([
                'lead_id' => __('Record at least one follow-up update before creating a quotation.'),
            ]);
        }

        // Satu lead = satu quotation. Revisi memakai nomor yang sama.
        if ($lead->hasActiveProposal()) {
            return back()->withInput()->withErrors([
                'lead_id' => __('This lead already has a quotation. Revise the existing quotation instead of creating a new one.'),
            ]);
        }

        $priceRequest = null;
        if (! empty($validated['price_request_id'])) {
            $priceRequest = PriceRequest::findOrFail($validated['price_request_id']);
            $this->authorize('view', $priceRequest);
            abort_if($priceRequest->proposal_id, 422, __('This price request already has a quotation.'));
            abort_unless(
                (int) $priceRequest->customer_id === (int) $lead->customer_id,
                422,
                __('The selected lead does not match the price request customer.')
            );
        }

        try {
            $proposal = DB::transaction(function () use ($validated, $lead, $leadTask, $canManageCost, $priceRequest, $items, $request, $salesOwner) {
                $proposal = Proposal::create([
                    'lead_id' => $lead->id,
                    'lead_task_id' => $leadTask?->id,
                    'sales_owner_id' => $salesOwner?->id,
                    ...$this->quotationNumberData($lead, $salesOwner, $validated['letterhead_pt'] ?? null),
                    'created_by' => auth()->id(),
                    'proposal_date' => $validated['proposal_date'],
                    'valid_until' => $validated['valid_until'] ?? null,
                    'customer' => $lead->customer?->name ?? '-',
                    'customer_address' => $validated['customer_address'] ?? $lead->customer?->billingAddress(),
                    'contact_name' => $validated['contact_name'] ?? $lead->customer?->picName(),
                    'contact_email' => $validated['contact_email'] ?? $lead->customer?->picEmail(),
                    'contact_phone' => $validated['contact_phone'] ?? \App\Support\QuotationContactPrefill::phone($lead->customer),
                    'project_description' => $validated['project_description']
                        ?? (\App\Support\QuotationProjectDescriptionPrefill::forLead($lead, $leadTask) ?: null),
                    'letterhead_pt' => $validated['letterhead_pt'] ?? ($lead->pt_group ?: $lead->customer?->pt_group),
                    'discount' => $validated['discount'] ?? 0,
                    'tax' => $validated['tax'] ?? 0,
                    'tax_rate' => $validated['tax_rate'] ?? null,
                    'default_margin_percent' => $validated['default_margin_percent'] ?? AppSetting::defaultMarginPercent(),
                    'status' => 'draft',
                    ...$this->flexibleHeaderPayload($validated),
                ]);

                $proposal->update([
                    'notes' => $validated['notes'] ?? null,
                    'internal_notes' => $validated['internal_notes'] ?? null,
                    'payment_scheme' => 'full',
                    'dp_percent' => null,
                    'term_days' => null,
                    'payment_terms_text' => QuotationHeader::PAYMENT,
                    'payment_terms' => QuotationHeader::PAYMENT,
                    'warranty_terms' => $validated['warranty_terms'] ?? null,
                ]);

                if ($items !== []) {
                    $this->persistItems($proposal, $items, $canManageCost, $request);
                }

                $this->applyQuotationHeader($proposal);
                $this->applyCustomFileName(
                    $proposal,
                    $validated['custom_file_name'] ?? $validated['google_sheet_tab_name'] ?? null,
                );

                if (array_key_exists('tax_rate', $validated)
                    && $validated['tax_rate'] !== null && $validated['tax_rate'] !== '') {
                    $proposal->forceFill([
                        'tax' => round($proposal->netSales() * ((float) $validated['tax_rate'] / 100), 2),
                    ])->save();
                    $proposal->recalculate();
                }

                if ($priceRequest) {
                    $priceRequest->update(['proposal_id' => $proposal->id]);
                }

                return $proposal;
            });
        } catch (QueryException $e) {
            Log::error('Failed to save quotation / generate proposal number: '.$e->getMessage(), [
                'lead_id' => $lead->id,
                'lead_task_id' => $leadTask?->id,
                'sales_owner_id' => $salesOwner?->id,
                'company_code' => $validated['letterhead_pt'] ?? $lead->pt_group ?? $lead->customer?->pt_group,
                'quotation_year' => (int) now()->year,
                'exception' => $e,
            ]);

            return back()->withInput()->withErrors(['proposal_number' => __('Failed to generate the proposal number, please try again.')]);
        }

        $this->storeQuotationFile($request, $proposal);

        $this->versions->record($proposal, null, __('Initial quotation'));

        $this->log($lead, 'proposal_created', ['number' => $proposal->proposal_number]);

        if ($leadTask) {
            $oldStatus = $leadTask->status;
            $leadTask->update(['status' => 'quotation_ready']);

            LeadActivity::create([
                'lead_id' => $lead->id,
                'user_id' => auth()->id(),
                'action' => 'task_status_changed',
                'changes' => ['task_status' => ['old' => $oldStatus, 'new' => 'quotation_ready']],
            ]);

            // Sales peminta diberi tahu bahwa quotation sudah siap dilihat.
            if ($leadTask->creator && (int) $leadTask->creator->id !== (int) auth()->id()) {
                try {
                    $leadTask->creator->notify(new \App\Notifications\QuotationGeneratedNotification($proposal));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        try {
            $this->pdfService->generate($proposal->refresh());
        } catch (\Throwable $e) {
            report($e);
        }

        return $this->syncQuotationSheet(
            $proposal,
            __('Proposal draft :number created successfully.', ['number' => $proposal->proposal_number]),
            $leadTask ? route('lead-tasks.show', $leadTask) : null,
        );
    }

    public function show(Proposal $proposal)
    {
        $proposal->load(['lead.customer', 'lead.assignee', 'leadTask', 'items', 'creator', 'project', 'priceRequest', 'attachments', 'versions.changer']);
        $this->authorizeView($proposal);

        $revisionHistory = $proposal->revisionHistory();
        $canRevise = $proposal->canBeRevised()
            && ($this->isSuperAdmin() || $this->isOwner($proposal) || $this->isInsideSalesAssignee($proposal));

        $workTypes = $proposal->status === 'accepted' && ! $proposal->project
            ? WorkType::active()->stages()->orderBy('name')->get(['id', 'name'])
            : collect();

        $technicians = $proposal->status === 'accepted' && ! $proposal->project
            ? User::whereHas('roles', fn ($q) => $q->whereIn('name', ['technician', 'lead-technician', 'prakerin-technician']))
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        $emailDraft = $this->pdfService->emailDraft($proposal);
        $suggestedProjectName = $this->suggestedProjectName($proposal);

        return view('sales.proposals.show', compact('proposal', 'workTypes', 'technicians', 'revisionHistory', 'canRevise', 'emailDraft', 'suggestedProjectName'));
    }

    public function preview(Proposal $proposal)
    {
        $this->authorizeView($proposal);

        $exported = $this->pdfService->exportGooglePdf($proposal);
        if ($exported !== null) {
            return response($exported, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.QuotationSheetPayload::pdfFileName($proposal).'"',
            ]);
        }

        $data = $this->pdfService->viewData($proposal, false);
        $data['previewMode'] = true;

        return view($this->pdfService->viewName($proposal), $data);
    }

    public function downloadPdf(Proposal $proposal)
    {
        $this->authorizeView($proposal);

        try {
            $path = $this->pdfService->generate($proposal);
        } catch (\Throwable $e) {
            report($e);
            $path = $proposal->pdf_path;
        }

        abort_unless(
            $path && Storage::disk('private')->exists($path),
            404,
            __('Quotation PDF not found.')
        );

        return Storage::disk('private')->download(
            $path,
            QuotationSheetPayload::pdfFileName($proposal)
        );
    }

    /**
     * Draf email quotation (JSON) untuk modal di halaman detail.
     * Isinya hanya data yang memang dikirim ke customer.
     */
    public function emailDraft(Proposal $proposal)
    {
        $this->authorizeView($proposal);

        return response()->json($this->emailDrafts->build($proposal));
    }

    public function edit(Proposal $proposal)
    {
        $proposal->load('items');
        $this->authorizeEdit($proposal);

        return view('sales.proposals.edit', [
            'proposal' => $proposal,
            'retailMode' => (bool) $proposal->is_retail,
            'customers' => Customer::orderBy('name')->limit(500)->get(['id', 'name', 'address', 'billing_address', 'pt_group']),
            'salesOwners' => $this->salesOwnerOptions(),
        ]);
    }

    public function update(Request $request, Proposal $proposal)
    {
        $this->authorizeEdit($proposal);
        $request->merge(['items' => $this->normalizedItems($request->input('items'), $request->input('option_labels'))]);

        $validated = $request->validate(array_merge([
            'proposal_date' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:proposal_date',
            'discount' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'default_margin_percent' => 'nullable|numeric|min:0|max:999',
            'notes' => 'nullable|string',
            'internal_notes' => 'nullable|string',
            'custom_file_name' => 'nullable|string|max:150',
            'google_sheet_tab_name' => 'nullable|string|max:150',
            'customer' => 'nullable|string|max:255',
            'customer_address' => 'nullable|string|max:2000',
            'contact_name' => 'nullable|string|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'project_description' => 'nullable|string|max:3000',
            'quotation_file' => ['nullable', 'file', 'max:10240', SecureFile::documents()],
        ], $this->paymentRules(), $this->itemRules(), $this->quotationFlexRules()));

        $canManageCost = Gate::allows('updateCost', Proposal::class);
        $items = $validated['items'] ?? [];
        $this->assertNoCostTampering($items, $canManageCost);

        $totalBefore = (float) $proposal->grand_total;

        DB::transaction(function () use ($proposal, $validated, $canManageCost, $items, $request) {
            $updates = [
                'proposal_date' => $validated['proposal_date'],
                'valid_until' => $validated['valid_until'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'internal_notes' => $validated['internal_notes'] ?? null,
                'payment_scheme' => 'full',
                'dp_percent' => null,
                'term_days' => null,
                'payment_terms_text' => QuotationHeader::PAYMENT,
                'payment_terms' => QuotationHeader::PAYMENT,
                'warranty_terms' => $validated['warranty_terms'] ?? null,
            ];

            foreach (['customer', 'customer_address', 'contact_name', 'contact_email', 'contact_phone', 'project_description'] as $field) {
                if (array_key_exists($field, $validated) && $validated[$field] !== null) {
                    $updates[$field] = $validated[$field];
                }
            }

            if (array_key_exists('discount', $validated)) {
                $updates['discount'] = $validated['discount'] ?? 0;
            }
            if (array_key_exists('tax', $validated) && $validated['tax'] !== null) {
                $updates['tax'] = $validated['tax'];
            }
            if (array_key_exists('tax_rate', $validated)
                && $validated['tax_rate'] !== null && $validated['tax_rate'] !== '') {
                $updates['tax_rate'] = (float) $validated['tax_rate'];
            }
            if (array_key_exists('default_margin_percent', $validated)
                && $validated['default_margin_percent'] !== null && $validated['default_margin_percent'] !== '') {
                $updates['default_margin_percent'] = (float) $validated['default_margin_percent'];
            }

            $updates = array_merge($updates, $this->flexibleHeaderPayload($validated, $proposal));

            $proposal->update($updates);

            if ($items !== []) {
                $this->persistItems($proposal, $items, $canManageCost, $request);
            }

            $this->applyQuotationHeader($proposal);

            if (array_key_exists('custom_file_name', $validated)
                || array_key_exists('google_sheet_tab_name', $validated)) {
                $this->applyCustomFileName(
                    $proposal,
                    $validated['custom_file_name'] ?? $validated['google_sheet_tab_name'] ?? null,
                );
            }

            $proposal->recalculate();
        });

        $this->storeQuotationFile($request, $proposal);

        $proposal->refresh();
        $this->versions->record($proposal, $totalBefore, __('Quotation revised.'));

        try {
            $this->pdfService->generate($proposal);
        } catch (\Throwable $e) {
            report($e);
        }

        return $this->syncQuotationSheet($proposal, __('Proposal updated successfully.'));
    }

    public function markReady(Proposal $proposal)
    {
        $this->authorizeEdit($proposal);
        abort_unless($proposal->status === 'draft', 422);
        $this->assertQuotationHasBillableContent($proposal);

        $proposal->update(['status' => 'ready']);

        return back()->with('success', __('Proposal is ready to be sent.'));
    }

    /** Sales menyerahkan draft ke tim teknis untuk penyesuaian BOQ/harga. */
    public function submitTechnical(Proposal $proposal)
    {
        $this->authorizeManage($proposal);
        abort_unless($proposal->status === 'draft', 422);

        $proposal->update(['status' => 'pending_technical']);
        $this->log($proposal->lead, 'proposal_pending_technical', ['number' => $proposal->proposal_number]);

        User::role(['admin', 'lead-technician'])->get()
            ->each(fn ($u) => $u->notify(new ProposalStatusNotification($proposal, 'pending_technical')));

        return back()->with('success', __('Proposal submitted to the technical team.'));
    }

    /** Tim teknis/admin mengembalikan ke draft (butuh koreksi sales). */
    public function returnTechnical(Proposal $proposal)
    {
        $this->authorizeTechnical($proposal);
        abort_unless($proposal->status === 'pending_technical', 422);

        $proposal->update(['status' => 'draft']);
        $this->log($proposal->lead, 'proposal_revised', ['number' => $proposal->proposal_number]);

        $assignee = $proposal->lead->assignee;
        if ($assignee) {
            $assignee->notify(new ProposalStatusNotification($proposal, 'returned_to_draft'));
        }

        return back()->with('success', __('Proposal returned to draft.'));
    }

    /** Tim teknis/admin selesai menyesuaikan → siap dikirim sales. */
    public function completeTechnical(Proposal $proposal)
    {
        $this->authorizeTechnical($proposal);
        abort_unless($proposal->status === 'pending_technical', 422);
        $this->assertQuotationHasBillableContent($proposal);

        $proposal->update(['status' => 'ready']);
        $this->log($proposal->lead, 'proposal_ready', ['number' => $proposal->proposal_number]);

        $assignee = $proposal->lead->assignee;
        if ($assignee && (int) $assignee->id !== (int) auth()->id()) {
            $assignee->notify(new ProposalStatusNotification($proposal, 'ready'));
        }

        return back()->with('success', __('Technical adjustment done, proposal ready to send.'));
    }

    public function send(Proposal $proposal)
    {
        $this->authorizeManage($proposal);
        abort_unless($proposal->status === 'ready', 422);
        $this->assertQuotationHasBillableContent($proposal);

        $proposal->update([
            'status' => 'sent',
            'sent_at' => now(),
            'sent_by' => auth()->id(),
            'sent_channel' => 'manual',
        ]);

        $this->log($proposal->lead, 'proposal_sent', ['number' => $proposal->proposal_number]);

        $assignee = $proposal->lead->assignee;
        if ($assignee && (int) $assignee->id !== (int) auth()->id()) {
            $assignee->notify(new ProposalStatusNotification($proposal, 'sent'));
        }

        return back()->with('success', __('Proposal marked as sent.'));
    }

    /**
     * Kirim quotation lewat email dengan lampiran PDF resmi sesuai PT.
     * Subjek/body otomatis memakai nomor quotation + penanda revisi.
     */
    public function sendEmail(Request $request, Proposal $proposal)
    {
        $this->authorizeManage($proposal);

        $this->assertQuotationHasBillableContent($proposal);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:10000'],
        ]);

        $draft = $this->pdfService->emailDraft($proposal);
        $subject = trim((string) ($validated['subject'] ?? '')) ?: $draft['subject'];
        $body = trim((string) ($validated['message'] ?? '')) ?: $draft['body'];

        try {
            $pdfPath = $this->pdfService->generate($proposal);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', __('Failed to render the quotation PDF. Please try again.'));
        }

        try {
            Mail::to($validated['email'])->send(
                new QuotationMail($proposal, $subject, $body, $pdfPath)
            );
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', __('Failed to send the quotation email. Please check the mail configuration.'));
        }

        $updates = [
            'sent_at' => now(),
            'sent_by' => auth()->id(),
            'sent_channel' => 'email',
        ];
        if (in_array($proposal->status, ['draft', 'ready', 'revision'], true)) {
            $updates['status'] = 'sent';
        }
        $proposal->update($updates);

        $this->log($proposal->lead, 'proposal_sent', [
            'number' => $proposal->proposal_number,
            'channel' => 'email',
            'to' => $validated['email'],
        ]);

        $assignee = $proposal->lead?->assignee;
        if ($assignee && (int) $assignee->id !== (int) auth()->id()) {
            $assignee->notify(new ProposalStatusNotification($proposal->fresh(), 'sent'));
        }

        return back()->with('success', __('Quotation :number has been emailed to :email.', [
            'number' => $this->pdfService->numberWithRevision($proposal),
            'email' => $validated['email'],
        ]));
    }

    /**
     * Tandai quotation terkirim lewat kanal tertentu (WhatsApp/email).
     * Dipanggil lewat fetch dari tombol kanal, jadi pemilik quotation tidak
     * perlu klik "Mark as Sent" lagi setelah benar-benar mengirim.
     */
    public function markSentVia(Request $request, Proposal $proposal, string $channel)
    {
        $this->authorizeManage($proposal);

        abort_unless(in_array($channel, ['whatsapp', 'email'], true), 404);

        if ($proposal->status === 'ready') {
            $proposal->update([
                'status' => 'sent',
                'sent_at' => now(),
                'sent_by' => auth()->id(),
                'sent_channel' => $channel,
            ]);

            $this->log($proposal->lead, 'proposal_sent', [
                'number' => $proposal->proposal_number,
                'channel' => $channel,
            ]);

            $assignee = $proposal->lead?->assignee;
            if ($assignee && (int) $assignee->id !== (int) auth()->id()) {
                $assignee->notify(new ProposalStatusNotification($proposal->fresh(), 'sent'));
            }
        } elseif ($proposal->status === 'sent' && $proposal->sent_channel === null) {
            // Sudah ditandai manual sebelumnya: lengkapi kanalnya saja.
            $proposal->update(['sent_channel' => $channel]);
        }

        return response()->json([
            'ok' => true,
            'status' => $proposal->status,
            'channel' => $proposal->fresh()->sent_channel,
            'sent_at' => $proposal->fresh()->sent_at?->toIso8601String(),
        ]);
    }

    public function markViewed(Proposal $proposal)
    {
        $this->authorizeManage($proposal);
        abort_unless($proposal->status === 'sent', 422);

        $proposal->update(['status' => 'viewed']);

        return back()->with('success', __('Proposal marked as viewed by the customer.'));
    }

    public function revise(Proposal $proposal)
    {
        if (! $this->isSuperAdmin()) {
            $this->authorizeManage($proposal);
        }

        abort_unless(in_array($proposal->status, ['sent', 'viewed']), 422);

        $proposal->update(['status' => 'revision']);
        $this->log($proposal->lead, 'proposal_revised', ['number' => $proposal->proposal_number]);
        $this->versions->record($proposal, (float) $proposal->grand_total, __('Requested revision from customer.'));

        return back()->with('success', __('Proposal returned for revision.'));
    }

    /**
     * Buat revisi immutable: nomor baru (R1, R2, ...), baris quotation baru,
     * item disalin, versi lama tetap tersimpan sebagai arsip.
     */
    public function newRevision(Proposal $proposal)
    {
        $this->authorizeRevision($proposal);

        abort_unless($proposal->canBeRevised(), 422, __('This quotation cannot be revised in its current status.'));

        try {
            $revision = $this->revisionService->revise($proposal);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->versions->record(
            $revision,
            (float) $proposal->grand_total,
            __('Revision :revision created from :number.', [
                'revision' => $revision->revisionLabel(),
                'number' => $proposal->proposal_number,
            ]),
        );

        $this->log($proposal->lead, 'proposal_new_revision', [
            'from' => $proposal->proposal_number,
            'to' => $revision->proposal_number,
        ]);

        try {
            $this->pdfService->generate($revision);
        } catch (\Throwable $e) {
            report($e);
        }

        $redirect = redirect()
            ->route('sales.proposals.edit', $revision)
            ->with('success', __('Revision :number created. The previous version is kept in history.', [
                'number' => $revision->proposal_number,
            ]));

        $sync = app(QuotationSheetSyncService::class)->sync($revision->refresh());
        if (! empty($sync['warning'])) {
            $redirect->with('warning', $sync['warning']);
        }

        return $redirect;
    }

    public function respond(Request $request, Proposal $proposal)
    {
        $this->authorizeManage($proposal);
        abort_unless(in_array($proposal->status, ['sent', 'viewed', 'revision', 'ready']), 422);

        $validated = $request->validate(['decision' => 'required|in:accepted,rejected']);

        if ($validated['decision'] === 'accepted') {
            $this->assertQuotationHasBillableContent($proposal);
        }

        DB::transaction(function () use ($proposal, $validated) {
            $proposal->update(['status' => $validated['decision']]);
            $this->log($proposal->lead, 'proposal_'.$validated['decision'], ['number' => $proposal->proposal_number]);

            // Proposal diterima = lead WON (ikuti konvensi pipeline: closed_at + acknowledged).
            if ($validated['decision'] === 'accepted' && $proposal->lead && $proposal->lead->status !== 'won') {
                $leadPayload = ['status' => 'won', 'closed_at' => now()];
                if ($proposal->lead->acknowledged_at === null) {
                    $leadPayload['acknowledged_at'] = now();
                }
                $proposal->lead->update($leadPayload);
                $this->log($proposal->lead, 'status_changed', ['status' => 'won', 'via' => 'proposal_accepted']);
            }
        });

        if ($validated['decision'] === 'accepted' && $proposal->lead) {
            app(CustomerLifecycleService::class)->promoteFromLead($proposal->lead);
        }

        $assignee = $proposal->lead?->assignee;
        if ($assignee && (int) $assignee->id !== (int) auth()->id()) {
            $assignee->notify(new ProposalStatusNotification($proposal, $validated['decision']));
        }

        return back()->with('success', __('Proposal status recorded.'));
    }

    public function cancel(Proposal $proposal)
    {
        $this->authorizeManage($proposal);
        abort_unless(in_array($proposal->status, ['draft', 'ready']), 422);

        $proposal->update(['status' => 'cancelled']);

        return back()->with('success', __('Proposal canceled.'));
    }

    /** Upload dokumen PO klien (hanya saat proposal accepted/WON). */
    public function uploadPo(Request $request, Proposal $proposal)
    {
        $this->authorizeManage($proposal);
        abort_unless($proposal->status === 'accepted', 422);

        // Anti-ghosting: PO hanya boleh diunggah bila lead sudah punya
        // catatan follow-up/DAR.
        if (! $this->hasFollowUpNotes($proposal->lead)) {
            return back()->withErrors([
                'po_file' => __('Record at least one follow-up update before uploading the customer PO.'),
            ]);
        }

        $validated = $request->validate(array_merge([
            // File wajib bila belum ada PO tersimpan; bila sudah ada, boleh
            // hanya memperbarui nomor/tanggal PO & info pengiriman.
            'po_file' => [
                $proposal->po_document_path ? 'nullable' : 'required',
                'file',
                'max:10240',
                SecureFile::documents(),
            ],
            'po_number' => 'nullable|string|max:100',
            'po_date' => 'nullable|date',
            'delivery_deadline' => 'nullable|date',
            'delivery_address' => 'nullable|string|max:255',
        ], $this->paymentRules()));

        // Alamat pengiriman wajib sebelum PO masuk handoff (dipisah dari
        // alamat tagihan kantor, sesuai wawancara Sales).
        $effectiveAddress = trim((string) ($validated['delivery_address'] ?? $proposal->delivery_address ?? ''));
        if ($effectiveAddress === '') {
            return back()->withInput()->withErrors([
                'delivery_address' => __('Fill in the delivery address before uploading the customer PO.'),
            ]);
        }

        $payload = [
            'po_number' => $validated['po_number'] ?? $proposal->po_number,
            'po_date' => $validated['po_date'] ?? $proposal->po_date,
            'delivery_deadline' => $validated['delivery_deadline'] ?? $proposal->delivery_deadline,
            'delivery_address' => $validated['delivery_address'] ?? $proposal->delivery_address,
            'payment_scheme' => $validated['payment_scheme'] ?? $proposal->payment_scheme,
            'dp_percent' => $validated['dp_percent'] ?? $proposal->dp_percent,
            'term_days' => $validated['term_days'] ?? $proposal->term_days,
            'payment_terms' => $validated['payment_terms'] ?? $proposal->payment_terms,
            'delivery_terms' => $validated['delivery_terms'] ?? $proposal->delivery_terms,
            'warranty_terms' => $validated['warranty_terms'] ?? $proposal->warranty_terms,
        ];

        if ($request->hasFile('po_file')) {
            $file = $validated['po_file'];
            $path = $file->storeAs(
                "proposals/{$proposal->id}/po",
                Str::uuid().'.'.strtolower($file->getClientOriginalExtension()),
                'private'
            );

            if ($proposal->po_document_path) {
                Storage::disk('private')->delete($proposal->po_document_path);
            }
            $payload['po_document_path'] = $path;
        }

        if ($proposal->po_returned_at !== null) {
            $payload['po_returned_at'] = null;
            $payload['po_returned_by'] = null;
            $payload['po_return_reason'] = null;
        }

        $proposal->update($payload);

        if ($proposal->lead) {
            app(CustomerLifecycleService::class)->promoteFromLead($proposal->lead);
        }

        $this->notifyAdminHandoff($proposal->fresh(), PurchasingHandoffNotification::STAGE_PO_RECEIVED);

        return back()->with('success', __('PO document uploaded successfully.'));
    }

    /** Beri tahu Admin/Purchasing bahwa quotation sudah masuk alur handoff. */
    private function notifyAdminHandoff(Proposal $proposal, string $stage): void
    {
        $recipients = User::permission('view-admin-hub')
            ->where('id', '!=', auth()->id())
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new PurchasingHandoffNotification($proposal, $stage));
    }

    public function downloadPo(Proposal $proposal)
    {
        $this->authorizeView($proposal);
        abort_if(! $proposal->po_document_path, 404);

        return SecureFile::fileResponse(
            'private',
            $proposal->po_document_path,
            'PO-'.$proposal->proposal_number.'.'.pathinfo($proposal->po_document_path, PATHINFO_EXTENSION)
        );
    }

    /** Convert proposal WON menjadi Project untuk divisi Teknisi (sekali saja). */
    /**
     * Saran nama project dari customer + kebutuhan lead. Nomor quotation
     * tidak dipakai karena sudah tersimpan di kolomnya sendiri.
     */
    private function suggestedProjectName(Proposal $proposal, ?WorkType $workType = null): string
    {
        $customer = trim((string) ($proposal->lead?->customer?->name ?? $proposal->customer ?? ''));
        $scope = trim((string) ($proposal->lead?->kebutuhan ?? $proposal->project_description ?? ''));

        if ($scope === '') {
            $scope = trim((string) ($workType?->name ?? ''));
        }

        $base = $customer !== '' ? $customer : __('Project');

        return $scope !== '' ? $base.' — '.Str::limit($scope, 60) : $base;
    }

    public function convertToProject(Request $request, Proposal $proposal)
    {
        $user = auth()->user();
        // Hanya Sales pemilik quotation dan Lead Engineer yang boleh
        // membuat project. Admin, Management, dan CEO read-only.
        abort_unless(
            $this->isOwner($proposal)
            || $user->hasRole('lead-technician')
            || $user->hasRole('super-admin'),
            403
        );
        abort_unless($proposal->status === 'accepted', 422);
        abort_if($proposal->project()->exists(), 422, __('This proposal has already been converted.'));
        $this->assertQuotationHasBillableContent($proposal);

        // Handoff wajib lengkap: tanpa PO & cara bayar, Admin akan mengetik ulang.
        abort_unless(filled($proposal->po_document_path), 422, __('Upload the customer PO before converting to a project.'));
        abort_unless(filled($proposal->po_number), 422, __('Fill in the customer PO number before converting to a project.'));
        abort_unless(filled($proposal->payment_scheme), 422, __('Fill in the payment terms before converting to a project.'));
        abort_if($proposal->isPoReturned(), 422, __('This customer PO was returned to Sales. Wait for the revised PO before converting to a project.'));
        abort_unless($proposal->isPoVerified(), 422, __('Verify the customer PO before converting to a project.'));

        $validated = $request->validate([
            'project_name' => ['nullable', 'string', 'max:150'],
            'work_type_id' => ['required', new ActiveWorkType],
            'start_date' => 'nullable|date',
            'requires_delivery' => 'nullable|boolean',
            'requires_installation' => 'nullable|boolean',
            'teknisi_user_id' => 'nullable|exists:users,id',
            'support_user_ids' => 'nullable|array',
            'support_user_ids.*' => 'exists:users,id',
            'notes' => 'nullable|string|max:2000',
        ]);

        $picEngineer = filled($validated['teknisi_user_id'] ?? null)
            ? User::find($validated['teknisi_user_id'])
            : null;
        abort_unless(
            $picEngineer === null || $picEngineer->hasAnyRole(['technician', 'lead-technician', 'prakerin-technician']),
            422,
            __('The selected PIC is not an engineer.')
        );

        $supportUsers = collect($validated['support_user_ids'] ?? [])
            ->filter()
            ->unique()
            ->map(fn ($id) => User::find($id))
            ->filter(fn (?User $user) => $user?->hasAnyRole(['technician', 'lead-technician', 'prakerin-technician']))
            ->values();

        $lead = $proposal->lead;
        $customerName = $lead->customer?->name ?? $proposal->customer;
        $workType = WorkType::find($validated['work_type_id']);
        $projectName = trim((string) ($validated['project_name'] ?? ''))
            ?: $this->suggestedProjectName($proposal, $workType);

        $description = trim(
            ($lead->kebutuhan ? "Kebutuhan: {$lead->kebutuhan}\n" : '')
            .($proposal->notes ?? '')
            .(! empty($validated['notes']) ? "\nCatatan untuk Engineer: ".$validated['notes'] : '')
        );

        $project = DB::transaction(function () use ($proposal, $lead, $customerName, $projectName, $validated, $description, $request, $picEngineer, $supportUsers) {
            // Satu lead satu project. Kalau Lead Engineer sudah membuat draft
            // project untuk lead ini, quotation cukup ditempelkan ke project
            // yang sama, bukan membuat baris kedua.
            $existing = Project::withTrashed()
                ->where('lead_id', $lead->id)
                ->lockForUpdate()
                ->first();

            if ($existing?->trashed()) {
                abort(422, __('Project untuk lead ini ada di Trash. Pulihkan project tersebut, jangan membuat project baru.'));
            }

            if ($existing) {
                $existing->update([
                    'proposal_id' => $proposal->id,
                    'quotation_number' => $proposal->proposal_number,
                    'sales_user_id' => $existing->sales_user_id ?: ($lead->assigned_to ?? $proposal->created_by),
                    'work_type_id' => $existing->work_type_id ?: $validated['work_type_id'],
                    'teknisi_user_id' => $existing->teknisi_user_id ?: $picEngineer?->id,
                    'pic_engineer' => $existing->pic_engineer ?: $picEngineer?->name,
                    'delivery_deadline' => $existing->delivery_deadline ?: $proposal->delivery_deadline,
                    'description' => filled($existing->description) ? $existing->description : $description,
                ]);

                if (blank($existing->workflow_state)) {
                    $existing->update(['workflow_state' => ['request']]);
                }

                $project = $existing;
            } else {
            $project = Project::create([
                'customer_id' => $lead->customer_id,
                'lead_id' => $lead->id,
                'sales_user_id' => $lead->assigned_to ?? $proposal->created_by,
                'teknisi_user_id' => $picEngineer?->id,
                'work_type_id' => $validated['work_type_id'],
                'project_status_id' => ProjectStatus::default()->value('id'),
                'project_name' => $projectName,
                'quotation_number' => $proposal->proposal_number,
                'proposal_id' => $proposal->id,
                'pic_engineer' => $picEngineer?->name,
                'support_technicians' => $supportUsers->pluck('name')->implode(', '),
                'start_date' => $validated['start_date'] ?? null,
                'delivery_deadline' => $proposal->delivery_deadline,
                'requires_delivery' => $request->boolean('requires_delivery', true),
                'requires_installation' => $request->boolean('requires_installation', true),
                'description' => $description,
                'workflow_state' => ['request'],
                'progress' => 17,
                ]);
            }

            if ($supportUsers->isNotEmpty()) {
                $project->supportUsers()->sync($supportUsers->pluck('id')->all());
            }

            // Purchasing boleh membuat Supplier PO sebelum project lahir.
            // Saat project dibuat, tautkan dokumen procurement yang masih
            // yatim agar filter project/PT dan laporan tidak kehilangan data.
            SupplierPurchaseOrder::where('proposal_id', $proposal->id)
                ->whereNull('project_id')
                ->update(['project_id' => $project->id]);

            GoodsReceipt::whereNull('project_id')
                ->whereHas('purchaseOrder', fn ($q) => $q->where('proposal_id', $proposal->id))
                ->update(['project_id' => $project->id]);

            SupplierInvoice::whereNull('project_id')
                ->whereHas('purchaseOrder', fn ($q) => $q->where('proposal_id', $proposal->id))
                ->update(['project_id' => $project->id]);

            $this->log($lead, 'proposal_converted', [
                'number' => $proposal->proposal_number,
                'project_id' => $project->id,
            ]);

            return $project;
        });

        // Quotation accepted = lead won. Biasanya sudah diset saat quotation
        // di-accept; di sini dijaga untuk data lama yang belum tersinkron.
        if ($lead->status !== 'won') {
            $lead->update(['status' => 'won', 'closed_at' => now()]);
            $this->log($lead, 'status_changed', ['status' => 'won', 'via' => 'proposal_converted']);
        }

        // Beri tahu tim teknisi (jangan notifikasi diri sendiri bila yang
        // convert juga memegang role lead-technician).
        app(CustomerLifecycleService::class)->promoteFromLead($lead);

        // Samakan progress awal dengan langkah yang sudah selesai dari quotation.
        app(ProjectWorkflowService::class)->sync($project, false);

        Notification::send(
            User::role('lead-technician')->where('id', '!=', auth()->id())->get(),
            new ProjectConvertedNotification($project)
        );

        $this->notifyAdminHandoff(
            $proposal->fresh(),
            PurchasingHandoffNotification::STAGE_PROJECT_CREATED
        );

        $redirect = redirect()->route('projects.show', $project)
            ->with('success', __('Project created from proposal successfully.'));

        if (blank($proposal->delivery_deadline)) {
            $redirect->with(
                'warning',
                __('Project created, but the delivery deadline is still empty. Please complete it in the quotation.')
            );
        }

        return $redirect;
    }

    /**
     * Form retail / direct order: quotation tanpa lead task proyek.
     * Dipakai halaman Inside Sales → Buat Quotation.
     */
    public function createRetail(Request $request)
    {
        $this->authorizeQuotationDraft($request);

        $customers = Customer::query()
            ->with(['contacts' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('id')])
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'name', 'pt_group', 'address', 'billing_address', 'phone', 'whatsapp', 'email']);

        $salesOwners = $this->salesOwnerOptions();

        return view('sales.proposals.create', [
            'lead' => null,
            'leadTask' => null,
            'customers' => $customers,
            'retailMode' => true,
            'prefillItems' => [],
            'prefillDescription' => '',
            'quantityWarnings' => [],
            'salesOwners' => $salesOwners,
            'companies' => array_keys(config('companies')),
            'taxRate' => AppSetting::vatRate(),
            'defaultMargin' => AppSetting::defaultMarginPercent(),
            'selectedCustomerId' => $request->integer('customer_id') ?: null,
            'presetPt' => strtoupper((string) $request->get('pt', 'NTI')),
            'formAction' => route('inside-sales.quotations.retail.store'),
            'cancelUrl' => route('inside-sales.quotations.index'),
        ]);
    }

    public function storeRetail(Request $request)
    {
        $this->authorizeQuotationDraft($request);
        $request->merge(['items' => $this->normalizedItems($request->input('items'), $request->input('option_labels'))]);

        $companies = array_keys(config('companies'));

        $validated = $request->validate(array_merge([
            'customer_id' => 'nullable|exists:customers,id',
            'customer' => 'required|string|max:255',
            'customer_address' => 'nullable|string|max:2000',
            'contact_name' => 'nullable|string|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'project_description' => 'nullable|string|max:3000',
            'proposal_date' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:proposal_date',
            'letterhead_pt' => 'required|in:'.implode(',', $companies),
            'sales_owner_id' => 'required|exists:users,id',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'default_margin_percent' => 'nullable|numeric|min:0|max:999',
            'notes' => 'nullable|string',
            'internal_notes' => 'nullable|string',
            'custom_file_name' => 'nullable|string|max:150',
            'google_sheet_tab_name' => 'nullable|string|max:150',
        ], $this->paymentRules(), $this->itemRules(), $this->quotationFlexRules()));

        $items = $validated['items'] ?? [];
        abort_if(empty($items), 422, __('Please fill at least one item.'));

        $customer = ! empty($validated['customer_id'])
            ? Customer::find($validated['customer_id'])
            : null;
        $salesOwner = User::findOrFail($validated['sales_owner_id']);
        $canManageCost = Gate::allows('updateCost', Proposal::class);
        $this->assertNoCostTampering($items, $canManageCost);

        $pt = $validated['letterhead_pt'];
        $number = $this->numbers->next($pt, $salesOwner);
        $taxRate = $validated['tax_rate'] ?? AppSetting::vatRate();
        $proposal = DB::transaction(function () use ($customer, $salesOwner, $validated, $number, $items, $canManageCost, $taxRate, $request) {
            $proposal = Proposal::create([
                'lead_id' => null,
                'lead_task_id' => null,
                'sales_owner_id' => $salesOwner->id,
                ...$number,
                'created_by' => auth()->id(),
                'proposal_date' => $validated['proposal_date'],
                'valid_until' => $validated['valid_until'] ?? null,
                'customer' => $customer?->name ?? $validated['customer'],
                'customer_address' => $validated['customer_address'] ?? $customer?->billingAddress(),
                'contact_name' => $validated['contact_name'] ?? $customer?->picName(),
                'contact_email' => $validated['contact_email'] ?? $customer?->picEmail(),
                'contact_phone' => $validated['contact_phone'] ?? \App\Support\QuotationContactPrefill::phone($customer),
                'project_description' => $validated['project_description'] ?? null,
                'payment_terms_text' => $validated['payment_terms_text'] ?? 'TT in Advance',
                'delivery_terms' => $validated['delivery_terms'] ?? null,
                'warranty_terms' => $validated['warranty_terms'] ?? null,
                'letterhead_pt' => $validated['letterhead_pt'],
                'tax_rate' => $taxRate,
                'default_margin_percent' => $validated['default_margin_percent'] ?? AppSetting::defaultMarginPercent(),
                'notes' => $validated['notes'] ?? null,
                'internal_notes' => $validated['internal_notes'] ?? __('Direct retail quotation.'),
                'status' => 'draft',
                ...$this->flexibleHeaderPayload(array_merge($validated, ['is_retail' => $validated['is_retail'] ?? true])),
            ]);

            $proposal->update([
                'payment_scheme' => $validated['payment_scheme'] ?? null,
                'dp_percent' => $validated['dp_percent'] ?? null,
                'term_days' => $validated['term_days'] ?? null,
                'payment_terms_text' => $validated['payment_terms_text'] ?? 'TT in Advance',
                'payment_terms' => $validated['payment_terms'] ?? null,
            ]);

            $this->persistItems($proposal, $items, $canManageCost, $request);
            $proposal->recalculate();
            $this->applyCustomFileName(
                $proposal,
                $validated['custom_file_name'] ?? $validated['google_sheet_tab_name'] ?? null,
            );

            return $proposal;
        });

        $this->versions->record($proposal, null, __('Initial retail quotation'));

        try {
            $this->pdfService->generate($proposal->refresh());
        } catch (\Throwable $e) {
            report($e);
        }

        $redirect = redirect()
            ->route('inside-sales.quotations.show', $proposal)
            ->with('success', __('Retail quotation :number created successfully.', ['number' => $proposal->proposal_number]));

        $sync = app(QuotationSheetSyncService::class)->sync($proposal->refresh());
        if (! empty($sync['warning'])) {
            $redirect->with('warning', $sync['warning']);
        }

        return $redirect;
    }

    /** Duplikat seluruh quotation (header, item, margin, opsi, gambar) menjadi nomor baru. */
    public function cloneQuotation(Proposal $proposal)
    {
        $this->authorizeView($proposal);
        abort_unless(
            $this->isSuperAdmin()
            || $this->isOwner($proposal)
            || auth()->user()?->can('manage-inside-sales'),
            403
        );

        $proposal->load('items');
        $owner = $proposal->ownerUser();
        $pt = strtoupper((string) ($proposal->company_code ?: $proposal->letterhead_pt ?: 'WANI'));
        $number = $this->numbers->next($pt, $owner, null, $proposal->sales_owner_id ?: $owner?->id);

        $clone = DB::transaction(function () use ($proposal, $number, $owner) {
            $clone = Proposal::create([
                'lead_id' => $proposal->lead_id,
                'lead_task_id' => null,
                'sales_owner_id' => $proposal->sales_owner_id ?: $owner?->id,
                ...$number,
                'created_by' => auth()->id(),
                'proposal_date' => today(),
                'valid_until' => null,
                'customer' => $proposal->customer,
                'customer_address' => $proposal->customer_address,
                'contact_name' => $proposal->contact_name,
                'contact_email' => $proposal->contact_email,
                'contact_phone' => $proposal->contact_phone,
                'project_description' => $proposal->project_description,
                'payment_terms_text' => $proposal->payment_terms_text,
                'delivery_terms' => $proposal->delivery_terms,
                'warranty_terms' => $proposal->warranty_terms,
                'letterhead_pt' => $proposal->letterhead_pt,
                'payment_scheme' => $proposal->payment_scheme,
                'dp_percent' => $proposal->dp_percent,
                'term_days' => $proposal->term_days,
                'payment_terms' => $proposal->payment_terms,
                'tax_rate' => $proposal->tax_rate,
                'default_margin_percent' => $proposal->default_margin_percent,
                'shipping_cost' => $proposal->shipping_cost,
                'include_shipping' => $proposal->include_shipping,
                'include_installation' => $proposal->include_installation,
                'global_discount_type' => $proposal->global_discount_type,
                'global_discount_value' => $proposal->global_discount_value,
                'is_retail' => $proposal->is_retail,
                'stock_status' => $proposal->stock_status,
                'notes' => $proposal->notes,
                'internal_notes' => trim(__('Cloned from :number.', ['number' => $proposal->proposal_number]).' '.($proposal->internal_notes ?? '')),
                'status' => 'draft',
            ]);

            foreach ($proposal->items as $item) {
                $itemData = $item->only([
                    'product_id', 'product_price_log_id', 'item_code', 'description', 'service_duration_months',
                    'scope_of_supply', 'lead_time',
                    'stock_status', 'stock_eta', 'warranty_info', 'section', 'option_group', 'option_label', 'item_category',
                    'product_image_path', 'quantity', 'unit', 'unit_price', 'unit_cost', 'buying_price',
                    'buying_price_tax_mode', 'margin_percent', 'roundup_step', 'target_margin_percent',
                    'discount', 'discount_type', 'discount_value', 'subtotal',
                ]);

                // Salin file gambar agar clone tidak bergantung pada quotation asal.
                if (filled($item->product_image_path)
                    && Storage::disk('private')->exists($item->product_image_path)) {
                    $extension = pathinfo($item->product_image_path, PATHINFO_EXTENSION) ?: 'jpg';
                    $newPath = 'proposals/'.$clone->id.'/items/'.Str::uuid().'.'.$extension;
                    Storage::disk('private')->copy($item->product_image_path, $newPath);
                    $itemData['product_image_path'] = $newPath;
                }

                $clone->items()->create($itemData);
            }

            $clone->recalculate();

            return $clone;
        });

        $this->versions->record($clone, null, __('Cloned from quotation :number.', ['number' => $proposal->proposal_number]));

        try {
            $this->pdfService->generate($clone->refresh());
        } catch (\Throwable $e) {
            report($e);
        }

        $showRoute = request()->routeIs('inside-sales.*')
            ? route('inside-sales.quotations.edit', $clone)
            : route('sales.proposals.edit', $clone);

        $redirect = redirect()->to($showRoute)
            ->with('success', __('Quotation cloned as :number. Review the items before sending.', ['number' => $clone->proposal_number]));

        $sync = app(QuotationSheetSyncService::class)->sync($clone->refresh());
        if (! empty($sync['warning'])) {
            $redirect->with('warning', $sync['warning']);
        }

        return $redirect;
    }

    /** Update tracking pasca-PO retail dari halaman Rekap Dokumen Projek. */
    public function updateRetailTracking(Request $request, Proposal $proposal)
    {
        abort_unless($request->user()?->can('manage-inside-sales'), 403);
        abort_unless($proposal->is_retail, 404);

        $validated = $request->validate([
            'client_po_number' => 'nullable|string|max:100',
            'stock_status' => 'nullable|in:ready,indent',
            'delivery_receipt_number' => 'nullable|string|max:100',
            'retail_completed' => 'nullable|boolean',
        ]);

        $completed = (bool) ($validated['retail_completed'] ?? false);

        $proposal->update([
            'client_po_number' => $validated['client_po_number'] ?? null,
            'stock_status' => $validated['stock_status'] ?? null,
            'delivery_receipt_number' => $validated['delivery_receipt_number'] ?? null,
            'retail_completed_at' => $completed ? ($proposal->retail_completed_at ?: now()) : null,
        ]);

        return back()->with('success', __('Retail tracking updated.'));
    }

    /** Sajikan gambar item lewat URL bertanda tangan (dipakai PDF/Sheets). */
    public function itemImage(Proposal $proposal, ProposalItem $item)
    {
        abort_unless((int) $item->proposal_id === (int) $proposal->id, 404);
        abort_unless(filled($item->product_image_path), 404);
        abort_unless(Storage::disk('private')->exists($item->product_image_path), 404);

        return response()->file(
            Storage::disk('private')->path($item->product_image_path),
            ['Content-Disposition' => 'inline; filename="'.basename($item->product_image_path).'"']
        );
    }

    /** Pilihan Sales Owner untuk retail / direct order (urutan nama baku A–Z). */
    private const SALES_OWNER_NAMES = [
        'Adi',
        'Aldy',
        'Ardian Widhi P.',
        'Ayu',
        'Deby',
        'Dini',
        'Felicia',
        'Irfan',
        'Jeremi',
        'Tsamara',
        'Yanita',
        'Yoan',
    ];

    private function salesOwnerOptions()
    {
        $users = User::query()
            ->with('roles:id,name')
            ->orderBy('id')
            ->get(['id', 'name']);

        $used = [];
        $options = collect();

        foreach (self::SALES_OWNER_NAMES as $displayName) {
            $best = null;
            $bestScore = 0.0;
            $bestPreferred = false;

            foreach ($users as $user) {
                if (in_array((int) $user->id, $used, true)) {
                    continue;
                }

                $score = $this->salesOwnerNameScore($displayName, (string) $user->name);
                if ($score <= 0) {
                    continue;
                }

                // Utamakan akun dengan role Sales/Inside Sales bila ada kandidat bernama mirip.
                $preferred = $user->roles->contains(function ($role) {
                    $name = (string) $role->name;

                    return in_array($name, ['sales', 'inside-sales', 'super-admin', 'management'], true)
                        || str_starts_with($name, 'sales-');
                });

                if ($score > $bestScore || ($score === $bestScore && $preferred && ! $bestPreferred)) {
                    $best = $user;
                    $bestScore = $score;
                    $bestPreferred = $preferred;
                }
            }

            if ($best) {
                $used[] = (int) $best->id;
                // Tampilkan dan urutkan memakai nama baku, bukan gelar/nama belakang di DB.
                $best->setAttribute('name', $displayName);
                $options->push($best);
            }
        }

        return $options;
    }

    /** Skor kecocokan nama user aktif terhadap nama baku Sales Owner. */
    private function salesOwnerNameScore(string $alias, string $userName): float
    {
        $aliasNorm = SalesQuotationMapping::normalizeName($alias);
        $userNorm = SalesQuotationMapping::normalizeName($userName);

        if ($aliasNorm === '' || $userNorm === '') {
            return 0.0;
        }

        if ($userNorm === $aliasNorm) {
            return 100.0;
        }

        $aliasTokens = preg_split('/\s+/', $aliasNorm) ?: [];
        $userTokens = preg_split('/\s+/', $userNorm) ?: [];
        $aliasCount = count($aliasTokens);
        $userCount = count($userTokens);

        for ($start = 0; $start + $aliasCount <= $userCount; $start++) {
            $matches = true;
            foreach ($aliasTokens as $offset => $aliasToken) {
                $userToken = $userTokens[$start + $offset];
                if ($userToken === $aliasToken) {
                    continue;
                }
                // Inisial di nama baku (mis. "P.") boleh cocok dengan nama panjang (Prabowo).
                if ($offset > 0 && str_starts_with($userToken, $aliasToken)) {
                    continue;
                }
                $matches = false;
                break;
            }

            if ($matches) {
                return $start === 0 ? 98.0 : 93.0;
            }
        }

        // Toleransi ejaan mirip (mis. Felicia ↔ Felisia, Jeremi ↔ Jeremy).
        $bestSimilarity = 0.0;
        foreach ($userTokens as $userToken) {
            similar_text($aliasTokens[0] ?? $aliasNorm, $userToken, $percent);
            $bestSimilarity = max($bestSimilarity, $percent);
        }

        return $bestSimilarity >= 80.0 ? $bestSimilarity : 0.0;
    }
}
