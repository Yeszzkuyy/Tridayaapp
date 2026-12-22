<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\LeadTask;
use App\Models\ProductPriceLog;
use App\Models\Proposal;
use App\Notifications\QuotationGeneratedNotification;
use App\Services\QuotationNumberService;
use App\Services\QuotationPdfService;
use App\Services\QuotationRevisionService;
use App\Services\QuotationSheetSyncService;
use App\Services\QuotationVersionService;
use App\Support\QuotationCalculator;
use App\Support\QuotationHeader;
use App\Support\QuotationSheetPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class InsideSalesQuotationController extends Controller
{
    public function __construct(
        private QuotationNumberService $numbers,
        private QuotationVersionService $versions,
        private QuotationRevisionService $revisions,
    ) {}

    public function create(Request $request, LeadTask $leadTask)
    {
        $this->authorizeTask($leadTask);

        if ($leadTask->isDocumentRequest()) {
            return redirect()
                ->route('lead-tasks.show', $leadTask)
                ->with('error', __('This request is for a document, not a quotation.'));
        }

        if ($leadTask->proposal()->exists()) {
            return redirect()
                ->route('lead-tasks.show', $leadTask)
                ->with('success', __('This task already has a quotation.'));
        }

        // Satu komponen form yang sama dengan Sales: kirim task sebagai
        // konteks agar Customer, PIC, Sales Owner, dan item Estimator terisi.
        return app(ProposalController::class)->create($request->merge([
            'lead_id' => $leadTask->lead_id,
            'lead_task_id' => $leadTask->id,
        ]));
    }

    /** Tarik harga modal + stok + garansi terbaru dari price request ke item task. */
    public function pullPrices(LeadTask $leadTask)
    {
        $this->authorizeTask($leadTask);

        $leadTask->load(['lead.customer', 'items']);
        $customerId = $leadTask->lead?->customer_id;
        $updated = 0;
        $missing = 0;

        foreach ($leadTask->items as $item) {
            if (! $item->product_id) {
                $missing++;

                continue;
            }

            $query = ProductPriceLog::query()
                ->where('product_id', $item->product_id)
                ->where('price_type', 'cost');

            $log = $customerId
                ? (clone $query)
                    ->whereNotNull('estimator_request_item_id')
                    ->whereHas('estimatorRequestItem.estimatorRequest', fn ($request) => $request->where('customer_id', $customerId))
                    ->latest('created_at')
                    ->latest('id')
                    ->first()
                : null;

            $log ??= (clone $query)->whereNotNull('estimator_request_item_id')->latest('created_at')->latest('id')->first();
            $log ??= (clone $query)->latest('created_at')->latest('id')->first();

            if (! $log) {
                $missing++;

                continue;
            }

            $item->update([
                'product_price_log_id' => $log->id,
                'unit_cost' => $log->price,
                'stock_status' => $log->stock_status ?: $item->stock_status,
                'stock_eta' => $log->stock_eta ?: $item->stock_eta,
                'warranty_info' => $log->warranty_info ?: $item->warranty_info,
            ]);
            $updated++;
        }

        return back()->with(
            'success',
            __(':updated items updated from the latest price. :missing items have no price yet.', [
                'updated' => $updated,
                'missing' => $missing,
            ])
        )->with('success_card', true);
    }

    public function store(Request $request, LeadTask $leadTask, QuotationPdfService $pdfService)
    {
        $this->authorizeTask($leadTask);

        abort_if(
            $leadTask->isDocumentRequest(),
            422,
            __('This request is for a document, not a quotation.')
        );

        $companies = array_keys(config('companies'));

        $validated = $request->validate([
            'proposal_date' => 'required|date',
            'customer' => 'required|string|max:255',
            'customer_address' => 'nullable|string|max:2000',
            'contact_name' => 'nullable|string|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'project_description' => 'nullable|string|max:3000',
            'custom_file_name' => 'nullable|string|max:150',
            'google_sheet_tab_name' => 'nullable|string|max:150',
            'payment_terms_text' => 'nullable|string|max:255',
            'delivery_terms' => 'nullable|string|max:255',
            'warranty_terms' => 'nullable|string|max:255',
            'letterhead_pt' => 'required|in:'.implode(',', $companies),
            'is_retail' => 'nullable|boolean',
            'include_installation' => 'nullable|boolean',
            'shipping_cost' => 'nullable|numeric|min:0|max:999999999999',
            'global_discount_type' => 'nullable|in:percent,amount',
            'global_discount_value' => 'nullable|numeric|min:0|max:999999999999',
            'items' => 'nullable|array|max:80',
            'items.*.unit_price' => 'nullable|numeric|min:0|max:999999999999',
            'items.*.buying_price' => 'nullable|numeric|min:0|max:999999999999',
            'items.*.buying_price_tax_mode' => 'nullable|in:exclude,include',
            'items.*.margin_percent' => 'nullable|numeric|min:0|max:999',
            'items.*.roundup_step' => 'nullable|integer|in:-5,-4,-3,0',
            'items.*.option_group' => 'nullable|string|max:60',
            'items.*.item_category' => 'nullable|in:product,installation',
            'items.*.item_code' => 'nullable|string|max:100',
            'items.*.option_group' => 'nullable|string|max:60',
            'items.*.option_label' => 'nullable|string|max:255',
            'option_labels' => 'nullable|array',
            'option_labels.*' => 'nullable|string|max:255',
            'items.*.lead_time' => 'nullable|string|max:100',
            'items.*.service_duration_months' => 'nullable|integer|min:0|max:999',
            'items.*.discount_type' => 'nullable|in:percent,amount',
            'items.*.discount_value' => 'nullable|numeric|min:0|max:999999999999',
            'items.*.product_image' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:3072',
        ]);

        $items = $leadTask->items()->get();
        abort_if($items->isEmpty(), 422, __('Add at least one quotation item before creating a quotation.'));
        abort_if(
            $leadTask->proposal()->exists(),
            422,
            __('This task already has a quotation.')
        );
        abort_if(
            $leadTask->lead?->hasActiveProposal(),
            422,
            __('This lead already has a quotation. Revise the existing quotation instead of creating a new one.')
        );

        $deliveryTerms = $validated['delivery_terms'] ?? $this->stockSummary($items);
        $deliveryTerms = $validated['delivery_terms'] ?? $this->stockSummary($items);
        $warrantyTerms = $validated['warranty_terms'] ?? $this->warrantySummary($items);
        $salesOwner = $leadTask->lead?->assignee ?? $leadTask->creator ?? auth()->user();
        $number = $this->numbers->next($validated['letterhead_pt'], $salesOwner ?? auth()->user());
        $taxRate = AppSetting::vatRate();
        $defaultMargin = AppSetting::defaultMarginPercent();
        $postedItems = $request->input('items', []);
        $isRetail = array_key_exists('is_retail', $validated)
            ? (bool) $validated['is_retail']
            : ($leadTask->isRetail() || (bool) $leadTask->lead?->isRetailOpportunity());
        $includeInstallation = (bool) ($validated['include_installation'] ?? false);
        $shipping = round(max(0, (float) ($validated['shipping_cost'] ?? 0)), 2);
        $globalDiscountType = $validated['global_discount_type'] ?? null;
        $globalDiscountValue = (float) ($validated['global_discount_value'] ?? 0);

        $proposal = DB::transaction(function () use ($request, $leadTask, $items, $validated, $pdfService, $salesOwner, $number, $deliveryTerms, $warrantyTerms, $taxRate, $defaultMargin, $postedItems, $isRetail, $includeInstallation, $shipping, $globalDiscountType, $globalDiscountValue) {
            $proposal = Proposal::create([
                'lead_id' => $leadTask->lead_id,
                'lead_task_id' => $leadTask->id,
                'sales_owner_id' => $salesOwner?->id,
                ...$number,
                'created_by' => $salesOwner?->id ?? auth()->id(),
                'proposal_date' => $validated['proposal_date'],
                'customer' => $validated['customer'],
                'customer_address' => $validated['customer_address'] ?? null,
                'contact_name' => $validated['contact_name'] ?? null,
                'contact_email' => $validated['contact_email'] ?? null,
                'contact_phone' => $validated['contact_phone'] ?? \App\Support\QuotationContactPrefill::phone($leadTask->lead?->customer),
                'project_description' => $validated['project_description'] ?? null,
                'payment_terms_text' => QuotationHeader::PAYMENT,
                'delivery_terms' => $deliveryTerms,
                'warranty_terms' => $warrantyTerms,
                'letterhead_pt' => $validated['letterhead_pt'],
                'tax_rate' => $taxRate,
                'default_margin_percent' => $defaultMargin,
                'is_retail' => $isRetail,
                'include_installation' => $includeInstallation,
                'shipping_cost' => $shipping,
                'include_shipping' => $shipping > 0,
                'global_discount_type' => $globalDiscountType,
                'global_discount_value' => $globalDiscountValue,
                'status' => 'draft',
                'internal_notes' => __('Created from Inside Sales task #:task.', ['task' => $leadTask->id]),
            ]);

            $optionLabels = $request->input('option_labels', []);
            $optionLabels = is_array($optionLabels) ? $optionLabels : [];

            foreach ($items as $item) {
                $posted = $postedItems[$item->id] ?? [];
                $optionGroupValue = trim((string) ($posted['option_group'] ?? '')) ?: 'Opsi 1';
                $optionLabelValue = array_key_exists($optionGroupValue, $optionLabels)
                    ? trim((string) $optionLabels[$optionGroupValue])
                    : trim((string) ($posted['option_label'] ?? ''));
                $hasPostedPricing = $posted !== [];
                $margin = (float) ($posted['margin_percent'] ?? $item->target_margin_percent ?? $defaultMargin);
                $roundupStep = (int) ($posted['roundup_step'] ?? -5);
                if (! in_array($roundupStep, QuotationCalculator::ROUNDUP_STEPS, true)) {
                    $roundupStep = -5;
                }

                $buyingPrice = (float) ($posted['buying_price'] ?? $item->unit_cost ?? 0);
                $taxModeValue = $posted['buying_price_tax_mode'] ?? 'exclude';
                $taxMode = in_array($taxModeValue, ['exclude', 'include'], true)
                    ? $taxModeValue : 'exclude';
                $netCost = QuotationCalculator::netBuyingPrice($buyingPrice, $taxMode);

                if (array_key_exists('unit_price', $posted) && $posted['unit_price'] !== null && $posted['unit_price'] !== '') {
                    $unitPrice = (float) $posted['unit_price'];
                } elseif (! $hasPostedPricing) {
                    // Tombol Generate tanpa mengubah harga: pertahankan harga task.
                    $unitPrice = (float) $item->unit_price;
                } else {
                    $unitPrice = QuotationCalculator::suggestedUnitPrice($netCost, $margin, $roundupStep);
                }

                if (array_key_exists('discount_type', $posted)) {
                    $discountTypeValue = $posted['discount_type'];
                    $discountType = in_array($discountTypeValue, ['percent', 'amount'], true)
                        ? $discountTypeValue : 'percent';
                } else {
                    // Data lama dari task memakai nominal Rupiah.
                    $discountType = 'amount';
                }
                $discountValue = array_key_exists('discount_value', $posted)
                    ? (float) ($posted['discount_value'] ?? 0)
                    : (float) ($item->discount ?? 0);
                $discountAmount = QuotationCalculator::lineDiscountAmount(
                    (float) $item->quantity,
                    $unitPrice,
                    $discountType,
                    $discountValue,
                );

                $imagePath = null;
                if ($request->hasFile('items.'.$item->id.'.product_image')) {
                    $file = $request->file('items.'.$item->id.'.product_image');
                    $imagePath = $file->storeAs(
                        'proposals/'.$proposal->id.'/items',
                        Str::uuid().'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg'),
                        'private'
                    );
                }

                $serviceDurationMonths = null;
                if (strtoupper((string) $validated['letterhead_pt']) === 'NTI') {
                    $rawDuration = $posted['service_duration_months'] ?? null;
                    $serviceDurationMonths = ($rawDuration !== null && $rawDuration !== '' && (int) $rawDuration > 0)
                        ? (int) $rawDuration
                        : null;
                }

                $proposal->items()->create([
                    'product_id' => $item->product_id,
                    'product_price_log_id' => $item->product_price_log_id,
                    'item_code' => QuotationHeader::normalizeItemCode(
                        $posted['item_code'] ?? null,
                        $validated['letterhead_pt'],
                    ),
                    'description' => $item->description,
                    'service_duration_months' => $serviceDurationMonths,
                    'scope_of_supply' => filled($item->scope_of_supply) ? strtoupper(trim((string) $item->scope_of_supply)) : null,
                    'lead_time' => $posted['lead_time'] ?? $item->lead_time,
                    'stock_status' => $item->stock_status,
                    'stock_eta' => $item->stock_eta,
                    'warranty_info' => $item->warranty_info,
                    'section' => $item->section ?: 'MATERIAL',
                    'option_group' => $optionGroupValue,
                    'option_label' => $optionLabelValue !== '' ? $optionLabelValue : null,
                    'item_category' => in_array(($categoryValue = ($posted['item_category'] ?? 'product')), ['product', 'installation'], true)
                        ? $categoryValue : 'product',
                    'product_image_path' => $imagePath,
                    'quantity' => $item->quantity,
                    'unit' => $item->unit ?: 'PCS',
                    'unit_price' => $unitPrice,
                    'unit_cost' => $netCost,
                    'buying_price' => $buyingPrice,
                    'buying_price_tax_mode' => $taxMode,
                    'margin_percent' => $margin,
                    'roundup_step' => $roundupStep,
                    'target_margin_percent' => $margin,
                    'discount' => $discountAmount,
                    'discount_type' => $discountType,
                    'discount_value' => $discountValue,
                    'subtotal' => QuotationCalculator::lineTotal(
                        (float) $item->quantity,
                        $unitPrice,
                        $discountType,
                        $discountValue,
                    ),
                ]);
            }

            $proposal->recalculate();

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

            $customName = QuotationSheetPayload::sanitizeFileName(
                (string) ($validated['custom_file_name'] ?? $validated['google_sheet_tab_name'] ?? ''),
            );
            if ($customName === '') {
                $proposal->load(['items.product', 'lead.customer']);
                $customName = QuotationSheetPayload::defaultFileNameForProposal($proposal, 100);
            }
            if ($customName !== '' && $proposal->custom_file_name !== $customName) {
                $proposal->forceFill(['custom_file_name' => mb_substr($customName, 0, 150)])->save();
            }

            $pdfService->generate($proposal);

            $leadTask->update(['status' => 'quotation_ready']);

            return $proposal;
        });

        $this->versions->record($proposal, null, __('Initial quotation'), auth()->id());

        if ($salesOwner && (int) $salesOwner->id !== (int) auth()->id()) {
            try {
                $salesOwner->notify(new QuotationGeneratedNotification($proposal));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $redirect = redirect()
            ->route('lead-tasks.show', $leadTask)
            ->with('success', __('Quotation :number and PDF created successfully.', ['number' => $proposal->proposal_number]));

        $sync = app(QuotationSheetSyncService::class)->sync($proposal->refresh());
        if (! empty($sync['warning'])) {
            $redirect->with('warning', $sync['warning']);
        }

        return $redirect;
    }

    /**
     * Buat revisi quotation dari task Inside Sales: nomor baru (R1, R2, ...)
     * dengan isi + item disalin, lalu buka halaman edit revisi tersebut.
     */
    public function revise(LeadTask $leadTask)
    {
        $this->authorizeTask($leadTask);

        $proposal = $leadTask->proposal;
        abort_unless($proposal, 404, __('This task has no quotation yet.'));
        abort_unless($proposal->canBeRevised(), 422, __('This quotation cannot be revised in its current status.'));

        try {
            $revision = $this->revisions->revise($proposal);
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
            auth()->id(),
        );

        try {
            app(QuotationPdfService::class)->generate($revision);
        } catch (\Throwable $e) {
            report($e);
        }

        $redirect = redirect()
            ->route('inside-sales.quotations.edit', $revision)
            ->with('success', __('Revision :number created. The previous version is kept in history.', [
                'number' => $revision->proposal_number,
            ]));

        $sync = app(QuotationSheetSyncService::class)->sync($revision->refresh());
        if (! empty($sync['warning'])) {
            $redirect->with('warning', $sync['warning']);
        }

        return $redirect;
    }

    public function pdf(LeadTask $leadTask)
    {
        $this->authorizeTask($leadTask);

        $proposal = $leadTask->proposal;
        abort_unless($proposal, 404, __('Quotation PDF not found.'));

        try {
            $path = app(QuotationPdfService::class)->generate($proposal);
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

    private function stockSummary($items): ?string
    {
        $groups = $items
            ->filter(fn ($item) => filled($item->stock_status))
            ->groupBy('stock_status');

        if ($groups->isEmpty()) {
            return null;
        }

        return $groups->map(function ($group, $status): string {
            $label = $status === 'indent' ? __('Indent') : __('Ready Stock');
            $eta = $group->pluck('stock_eta')->filter()->unique()->implode(', ');

            return $eta !== '' ? $label.' '.$eta : $label;
        })->values()->implode('; ');
    }

    private function warrantySummary($items): ?string
    {
        $warranty = $items->pluck('warranty_info')->filter()->unique()->implode('; ');

        return $warranty !== '' ? $warranty : null;
    }

    private function authorizeTask(LeadTask $task): void
    {
        $user = auth()->user();

        abort_unless(
            $user && (
                $user->hasRole('super-admin')
                || $user->can('manage-inside-sales')
            ),
            403
        );
    }
}
