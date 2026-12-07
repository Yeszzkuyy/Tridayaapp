<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\GoodsReceipt;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\Proposal;
use App\Models\PurchaseOrder;
use App\Models\RequestHarga;
use App\Models\SupplierInvoice;
use App\Models\SupplierPurchaseOrder;
use App\Models\SupplierPurchaseOrderItem;
use App\Rules\SecureFile;
use App\Support\SparklineBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminService
{
    public function generateInvoiceNumber(): string
    {
        $year = date('Y');
        $last = Invoice::withTrashed()->whereYear('created_at', $year)
            ->orderBy('id', 'desc')->value('invoice_number');
        $seq = $last ? (int) Str::afterLast($last, '-') + 1 : 1;
        return "INV-{$year}-" . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    public function generatePoNumber(): string
    {
        $year = date('Y');
        $last = PurchaseOrder::withTrashed()->whereYear('created_at', $year)
            ->orderBy('id', 'desc')->value('po_number');
        $seq = $last ? (int) Str::afterLast($last, '-') + 1 : 1;
        return "PO-{$year}-" . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    public function getInvoices(array $filters = [])
    {
        $query = Invoice::with(['customer', 'project', 'payments'])
            ->withSum('payments', 'amount');

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->whereLike('invoice_number', $filters['search'])
                  ->orWhereHas('customer', fn($c) => $c->whereLike('name', $filters['search']));
            });
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->latest('issue_date')->paginate(15);
    }

    public function createInvoice(array $data, ?UploadedFile $file = null): Invoice
    {
        $this->assertProjectBelongsToCustomer($data);
        $this->assertProposalBelongsToCustomer($data);
        $data = $this->withInvoiceSnapshot($data);

        $items = $this->normalizedInvoiceItems($data['items'] ?? []);
        unset($data['items']);

        if ($items !== []) {
            [$data['subtotal'], $data['discount'], $data['tax'], $data['amount']] = $this->invoiceTotals($items, $data);
        }

        $key = $data['idempotency_key'] ?? null;
        if ($key && ($existing = Invoice::where('idempotency_key', $key)->first())) {
            return $existing;
        }

        $status = $data['status'] ?? 'unpaid';
        if (! in_array($status, ['unpaid', 'cancelled'], true)) {
            throw ValidationException::withMessages([
                'status' => __('Invoice status is derived from recorded payments. Record a payment instead.'),
            ]);
        }

        $data['paid_amount'] = 0;

        try {
            return DB::transaction(function () use ($data, $file, $items) {
                $data['invoice_number'] = $this->generateInvoiceNumber();
                $data['created_by'] = auth()->id();
                $invoice = Invoice::create($data);

                foreach ($items as $item) {
                    $invoice->items()->create($item);
                }

                if ($file) {
                    $this->attachDocument($invoice, 'invoice', $file, $data['notes'] ?? null);
                }

                return $invoice;
            });
        } catch (\Illuminate\Database\QueryException $e) {
            if ($key && ($existing = Invoice::where('idempotency_key', $key)->first())) {
                return $existing;
            }

            throw $e;
        }
    }

    private function normalizedInvoiceItems(mixed $items): array
    {
        return collect(is_array($items) ? $items : [])
            ->filter(fn ($item) => is_array($item)
                && (filled($item['description'] ?? null) || (float) ($item['unit_price'] ?? 0) > 0))
            ->map(function ($item) {
                $quantity = round((float) ($item['quantity'] ?? 1), 2);
                $unitPrice = round((float) ($item['unit_price'] ?? 0), 2);
                $discount = round((float) ($item['discount'] ?? 0), 2);

                return [
                    'description' => trim((string) $item['description']),
                    'quantity' => $quantity,
                    'unit' => filled($item['unit'] ?? null) ? $item['unit'] : 'pcs',
                    'unit_price' => $unitPrice,
                    'discount' => $discount,
                    'subtotal' => InvoiceItem::subtotalFor($quantity, $unitPrice, $discount),
                ];
            })
            ->values()
            ->all();
    }

    private function invoiceTotals(array $items, array $data): array
    {
        $subtotal = round((float) collect($items)->sum('subtotal'), 2);
        $discount = round(min((float) ($data['discount'] ?? 0), $subtotal), 2);
        $tax = round(max(0, (float) ($data['tax'] ?? 0)), 2);

        return [$subtotal, $discount, $tax, round($subtotal - $discount + $tax, 2)];
    }

    /**
     * Salin billing address dan syarat bayar ke invoice pada saat terbit.
     * Snapshot ini yang dipakai cetak invoice, bukan data customer/quotation
     * yang bisa berubah belakangan.
     */
    private function withInvoiceSnapshot(array $data): array
    {
        // Guard sampai migration snapshot benar-benar dijalankan di server.
        if (Schema::hasColumn('invoices', 'billing_address')
            && blank($data['billing_address'] ?? null)
            && ! empty($data['customer_id'])) {
            $data['billing_address'] = Customer::find($data['customer_id'])?->billingAddress();
        }

        if (Schema::hasColumn('invoices', 'payment_terms')
            && blank($data['payment_terms'] ?? null)
            && ! empty($data['proposal_id'])) {
            $data['payment_terms'] = Proposal::find($data['proposal_id'])?->paymentTermsSummary();
        }

        return $data;
    }

    public function updateInvoice(Invoice $invoice, array $data, ?UploadedFile $file = null): Invoice
    {
        $this->assertTransactionAccess($invoice);
        $this->assertProjectBelongsToCustomer($data);
        $this->assertProposalBelongsToCustomer($data);

        $hasItemsInput = array_key_exists('items', $data);
        $items = $this->normalizedInvoiceItems($data['items'] ?? []);
        unset($data['items']);

        if ($hasItemsInput && $items !== []) {
            [$data['subtotal'], $data['discount'], $data['tax'], $data['amount']] = $this->invoiceTotals($items, $data);
        } elseif ($hasItemsInput) {
            $data['subtotal'] = null;
            $data['discount'] = 0;
            $data['tax'] = 0;
        }

        $paid = round((float) $invoice->payments()->sum('amount'), 2);
        $amount = round((float) ($data['amount'] ?? $invoice->amount), 2);

        if ($amount + 0.0001 < $paid) {
            throw ValidationException::withMessages([
                'amount' => __('Invoice amount cannot be lower than payments already recorded.'),
            ]);
        }

        if (array_key_exists('status', $data)) {
            $this->assertInvoiceStatusMatchesPayments((string) $data['status'], $paid, $amount);
        }

        return DB::transaction(function () use ($invoice, $data, $file, $hasItemsInput, $items) {
            $invoice->update($data);

            if ($hasItemsInput) {
                $invoice->items()->delete();
                foreach ($items as $item) {
                    $invoice->items()->create($item);
                }
            }

            if ($file) {
                $this->attachDocument($invoice, 'invoice', $file, $data['notes'] ?? null);
            }

            // Status/paid_amount selalu diturunkan dari payments, bukan input manual.
            $this->syncInvoiceStatus($invoice->fresh());

            return $invoice->fresh();
        });
    }

    public function deleteInvoice(Invoice $invoice): void
    {
        $this->assertTransactionAccess($invoice);

        if ($invoice->payments()->exists()) {
            throw ValidationException::withMessages([
                'invoice' => __('An invoice with recorded payments cannot be deleted. Cancel or reverse it without deleting payment history.'),
            ]);
        }

        DB::transaction(function () use ($invoice) {
            $project = $invoice->project;

            $this->deleteDocuments($invoice);
            $invoice->delete();

            // Invoice lunas yang dihapus bisa membatalkan syarat closing —
            // hitung ulang agar status closed tidak menggantung.
            $project?->evaluateCommercialClosing();
        });
    }

    public function getPurchaseOrders(array $filters = [])
    {
        $query = PurchaseOrder::with(['customer', 'project']);

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->whereLike('po_number', $filters['search'])
                  ->orWhereHas('customer', fn($c) => $c->whereLike('name', $filters['search']));
            });
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->latest('issue_date')->paginate(15);
    }

    public function createPurchaseOrder(array $data, ?UploadedFile $file = null): PurchaseOrder
    {
        $this->assertProjectBelongsToCustomer($data);

        return DB::transaction(function () use ($data, $file) {
            $data['po_number'] = $this->generatePoNumber();
            $data['created_by'] = auth()->id();
            $po = PurchaseOrder::create($data);

            if ($file) {
                $this->attachDocument($po, 'po', $file, $data['notes'] ?? null);
            }

            return $po;
        });
    }

    /**
     * Pastikan user yang login adalah pemilik dokumen transaksi (created_by).
     * Super Admin bypass via Gate::before.
     * Admin hanya boleh mengubah/hapus dokumen transaksi yang dibuatnya sendiri.
     */
    private function assertTransactionAccess(Model $document): void
    {
        $user = auth()->user();

        // Super Admin bypass.
        if ($user && $user->hasRole('super-admin')) {
            return;
        }

        // Admin dengan manage-admin boleh mengelola SEMUA transaksi (bukan hanya miliknya).
        abort_unless(
            $user && $user->can('manage-admin'),
            403
        );
    }

    public function updatePurchaseOrder(PurchaseOrder $po, array $data, ?UploadedFile $file = null): PurchaseOrder
    {
        $this->assertTransactionAccess($po);
        $this->assertProjectBelongsToCustomer($data);

        return DB::transaction(function () use ($po, $data, $file) {
            $po->update($data);

            if ($file) {
                $this->attachDocument($po, 'po', $file, $data['notes'] ?? null);
            }

            return $po;
        });
    }

    public function deletePurchaseOrder(PurchaseOrder $po): void
    {
        $this->assertTransactionAccess($po);
        DB::transaction(function () use ($po) {
            $this->deleteDocuments($po);
            $po->delete();
        });
    }

    public function getPayments(array $filters = [])
    {
        $query = Payment::with(['invoice.customer', 'creator']);

        if (!empty($filters['search'])) {
            $query->whereHas('invoice', function ($q) use ($filters) {
                $q->whereLike('invoice_number', $filters['search'])
                  ->orWhereHas('customer', fn($c) => $c->whereLike('name', $filters['search']));
            });
        }

        return $query->latest('payment_date')->paginate(15);
    }

    public function createPayment(array $data, ?UploadedFile $proof = null): Payment
    {
        $key = $data['idempotency_key'] ?? null;
        if ($key && ($existing = Payment::where('idempotency_key', $key)->first())) {
            return $existing;
        }

        $invoice = Invoice::find($data['invoice_id']);
        $wasPaid = $invoice?->status === 'paid';

        $payment = DB::transaction(function () use ($data, $proof) {
            $data['created_by'] = auth()->id();
            $payment = Payment::create($data);

            if ($proof) {
                // Satu file dipakai dua arah: sebagai bukti transfer di record
                // payment dan sebagai dokumen (doc_type=payment) di tab
                // Documents customer — tidak menduplikasi file di storage.
                $document = $this->attachDocument(
                    $payment,
                    'payment',
                    $proof,
                    $data['notes'] ?? null
                );

                $payment->update(['proof_file' => $document->file_path]);
            }

            $this->syncInvoiceStatus($payment->invoice);

            return $payment;
        });

        // Notifikasi hanya saat invoice berubah menjadi lunas, bukan setiap cicilan.
        if (! $wasPaid && $payment->invoice->fresh()?->status === 'paid') {
            $this->notifyInvoicePaid($payment->invoice->fresh());
        }

        return $payment;
    }

    /**
     * Kabari Sales pemilik proyek dan Management saat invoice lunas.
     * Persentase target dihitung dari uang masuk (payments), bukan nilai PO.
     */
    private function notifyInvoicePaid(Invoice $invoice): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        $owner = $this->resolveSalesOwner($invoice);

        $recipients = collect([$owner])
            ->filter()
            ->merge(\App\Models\User::role('management')->get())
            ->unique('id')
            ->values();

        if ($recipients->isEmpty()) {
            return;
        }

        $targetPct = null;

        if ($owner) {
            $targetPct = app(SalesKpiService::class)
                ->getUserKpi($owner, now()->month, now()->year)['revenue_pct'];
        }

        \Illuminate\Support\Facades\Notification::send(
            $recipients,
            new \App\Notifications\InvoicePaidSalesNotification($invoice, $targetPct)
        );
    }

    /** Sales pemilik proyek/proposal/customer pada invoice ini. */
    private function resolveSalesOwner(Invoice $invoice): ?\App\Models\User
    {
        $invoice->loadMissing(['proposal.lead', 'project', 'customer']);

        $proposal = $invoice->proposal;

        if ($proposal?->created_by) {
            return \App\Models\User::find($proposal->created_by);
        }

        if ($proposal?->lead?->assigned_to) {
            return \App\Models\User::find($proposal->lead->assigned_to);
        }

        if ($invoice->project?->sales_user_id) {
            return \App\Models\User::find($invoice->project->sales_user_id);
        }

        $lead = $invoice->customer?->leads()
            ->whereNotNull('assigned_to')
            ->orderByDesc('updated_at')
            ->first();

        return $lead?->assigned_to ? \App\Models\User::find($lead->assigned_to) : null;
    }

    public function deletePayment(Payment $payment): void
    {
        $this->assertTransactionAccess($payment);
        DB::transaction(function () use ($payment) {
            $invoice = $payment->invoice;

            $this->deleteDocuments($payment);
            $payment->delete();

            $this->syncInvoiceStatus($invoice);
        });
    }

    /**
     * Status invoice mengikuti total pembayaran: paid saat lunas (boleh
     * dicicil), kembali unpaid bila totalnya masih kurang. Invoice yang
     * dibatalkan tidak diubah otomatis.
     */
    public function syncInvoiceStatus(?Invoice $invoice): void
    {
        if (! $invoice) {
            return;
        }

        $paid = round((float) $invoice->payments()->sum('amount'), 2);

        if ($invoice->status === 'cancelled') {
            $invoice->update(['paid_amount' => $paid, 'paid_at' => null]);

            return;
        }

        $status = match (true) {
            $paid <= 0 => 'unpaid',
            $paid >= (float) $invoice->amount => 'paid',
            default => 'partial',
        };

        // paid_at = tanggal pembayaran terakhir saat invoice menjadi lunas.
        // Dipakai KPI closed agar periode closing mengikuti tanggal uang masuk.
        $paidAt = null;
        if ($status === 'paid') {
            $latestPaymentDate = $invoice->payments()->max('payment_date');
            $paidAt = $latestPaymentDate
                ? \Illuminate\Support\Carbon::parse($latestPaymentDate)
                : now();
        }

        $invoice->update([
            'status' => $status,
            'paid_amount' => $paid,
            'paid_at' => $paidAt,
        ]);

        // Tahap 5: pelunasan pelanggan bisa menjadi syarat terakhir closing.
        $invoice->project?->evaluateCommercialClosing();
    }

    /**
     * Simpan file ke disk private sekaligus catat sebagai dokumen customer
     * (doc_type) yang tertaut ke record invoice/PO/payment.
     */
    private function attachDocument(Model $owner, string $docType, UploadedFile $file, ?string $notes = null): ProjectDocument
    {
        $customer = $owner instanceof Payment
            ? $owner->invoice->customer
            : $owner->customer;

        $originalName = SecureFile::sanitizeName($file->getClientOriginalName());
        $path = $file->storeAs(
            'documents/customer-' . $customer->id,
            Str::uuid() . '.' . strtolower($file->getClientOriginalExtension()),
            'private'
        );

        return ProjectDocument::create([
            'project_id' => null,
            'customer_id' => $customer->id,
            'doc_type' => $docType,
            'documentable_type' => $owner::class,
            'documentable_id' => $owner->getKey(),
            'file_name' => $originalName,
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'notes' => $notes,
            'uploaded_by' => auth()->id(),
        ]);
    }

    private function deleteDocuments(Model $owner): void
    {
        // Soft delete — file storage TIDAK dihapus, bisa dipulihkan dari Trash.
        $owner->documents()->get()->each(function (ProjectDocument $document) {
            $document->delete();
        });
    }

    private function assertProjectBelongsToCustomer(array $data): void
    {
        if (empty($data['project_id'])) {
            return;
        }

        $project = Project::withTrashed()->find($data['project_id']);
        if (! $project || (int) $project->customer_id !== (int) ($data['customer_id'] ?? null)) {
            throw ValidationException::withMessages([
                'project_id' => 'Project yang dipilih tidak sesuai dengan customer.',
            ]);
        }
    }

    private function assertProposalBelongsToCustomer(array $data): void
    {
        if (empty($data['proposal_id'])) {
            return;
        }

        $proposal = Proposal::with('lead')->find($data['proposal_id']);
        $customerId = $data['customer_id'] ?? null;

        if (! $proposal || ! $customerId || (int) $proposal->lead?->customer_id !== (int) $customerId) {
            throw ValidationException::withMessages([
                'proposal_id' => __('The selected quotation does not belong to this customer.'),
            ]);
        }

        if (! empty($data['project_id'])) {
            $project = Project::withTrashed()->find($data['project_id']);
            if ($project?->proposal_id && (int) $project->proposal_id !== (int) $proposal->id) {
                throw ValidationException::withMessages([
                    'proposal_id' => __('The selected quotation does not match this project.'),
                ]);
            }
        }
    }

    private function assertInvoiceStatusMatchesPayments(string $status, float $paid, float $amount): void
    {
        if ($status === 'cancelled') {
            if ($paid > 0) {
                throw ValidationException::withMessages([
                    'status' => __('An invoice with recorded payments cannot be cancelled.'),
                ]);
            }

            return;
        }

        if ($status === 'paid' && $paid + 0.0001 < $amount) {
            throw ValidationException::withMessages([
                'status' => __('An invoice can only be marked paid after full payment is recorded.'),
            ]);
        }

        if ($status === 'partial' && ($paid <= 0 || $paid >= $amount)) {
            throw ValidationException::withMessages([
                'status' => __('Partial status requires a recorded partial payment.'),
            ]);
        }

        if ($status === 'unpaid' && $paid > 0) {
            throw ValidationException::withMessages([
                'status' => __('An invoice with payments cannot be marked unpaid.'),
            ]);
        }
    }

    public function getHubData(array $filters = []): array
    {
        $ptGroup = !empty($filters['pt_group']) ? $filters['pt_group'] : null;

        // 1. Ready to invoice projects (projects having proposal/proposal accepted but no invoices yet)
        $readyToInvoiceQuery = Project::with(['customer', 'proposal'])
            ->whereNotNull('proposal_id')
            ->doesntHave('invoices');

        if ($ptGroup) {
            $readyToInvoiceQuery->whereHas('customer', fn ($q) => $q->where('pt_group', $ptGroup));
        }

        $readyToInvoiceProjects = (clone $readyToInvoiceQuery)->latest()->limit(10)->get();
        $readyToInvoiceCount = (clone $readyToInvoiceQuery)->count();

        // 2. Invoices & Jatuh Tempo
        $invoicesQuery = Invoice::with(['customer', 'project', 'payments'])
            ->withSum('payments', 'amount');

        if ($ptGroup) {
            $invoicesQuery->whereHas('customer', fn ($q) => $q->where('pt_group', $ptGroup));
        }

        $unpaidQuery = (clone $invoicesQuery)->whereIn('status', ['unpaid', 'partial']);
        $unpaidCount = (clone $unpaidQuery)->count();
        $unpaidAmount = round(
            (float) (clone $unpaidQuery)->sum('amount') - (float) (clone $unpaidQuery)->sum('paid_amount'),
            2
        );

        $today = now()->toDateString();
        $overdueQuery = (clone $unpaidQuery)->whereNotNull('due_date')->where('due_date', '<', $today);
        $overdueCount = (clone $overdueQuery)->count();
        $overdueAmount = round(
            (float) (clone $overdueQuery)->sum('amount') - (float) (clone $overdueQuery)->sum('paid_amount'),
            2
        );

        $recentInvoices = (clone $invoicesQuery)->latest('issue_date')->limit(10)->get();

        // 3. Request Harga (Teknisi)
        $requestHargaQuery = RequestHarga::with(['project.customer']);
        if ($ptGroup) {
            $requestHargaQuery->whereHas('project.customer', fn ($q) => $q->where('pt_group', $ptGroup));
        }
        $queueRequestHargaQuery = (clone $requestHargaQuery)->whereNotIn('status', ['completed', 'rejected']);
        $requestHargaQueueCount = (clone $queueRequestHargaQuery)->count();
        $recentRequestHargas = (clone $requestHargaQuery)->latest()->limit(10)->get();

        // 4. Purchase Orders (PO)
        $poQuery = PurchaseOrder::with(['customer', 'project']);
        if ($ptGroup) {
            $poQuery->whereHas('customer', fn ($q) => $q->where('pt_group', $ptGroup));
        }
        $activePoCount = (clone $poQuery)->whereIn('status', ['draft', 'diproses'])->count();
        $recentPos = (clone $poQuery)->latest('issue_date')->limit(10)->get();

        // 5. Recent Payments
        $paymentQuery = Payment::with(['invoice.customer', 'invoice.project', 'creator']);
        if ($ptGroup) {
            $paymentQuery->whereHas('invoice.customer', fn ($q) => $q->where('pt_group', $ptGroup));
        }
        $recentPayments = (clone $paymentQuery)->latest('payment_date')->limit(10)->get();

        // 6. Documents Checklist Projects
        $documentProjectsQuery = Project::with([
            'customer',
            'proposal',
            'documents.category',
            'invoices',
        ]);
        if ($ptGroup) {
            $documentProjectsQuery->whereHas('customer', fn ($q) => $q->where('pt_group', $ptGroup));
        }
        $documentProjects = (clone $documentProjectsQuery)->latest()->limit(15)->get();

        // 7. Procurement & AP (Tahap 3–4): Supplier PO, terima barang belum
        // ditagih, invoice supplier outstanding, dan proyek menunggu BAST.
        $supplierPoQuery = SupplierPurchaseOrder::with(['supplier', 'project.customer'])->withCount('items');
        if ($ptGroup) {
            $supplierPoQuery->whereHas('project.customer', fn ($q) => $q->where('pt_group', $ptGroup));
        }

        $outstandingSupplierPoQuery = (clone $supplierPoQuery)
            ->whereIn('status', ['ordered', 'partially_received']);
        $outstandingSupplierPoCount = (clone $outstandingSupplierPoQuery)->count();
        $recentSupplierPos = (clone $outstandingSupplierPoQuery)->latest('issue_date')->limit(10)->get();
        $allRecentSupplierPos = (clone $supplierPoQuery)->latest('issue_date')->latest('id')->limit(10)->get();

        // Quotation deal accepted + Customer PO sudah diunggah, tetapi belum
        // semua item selesai dipesan ke supplier (mendukung parsial sourcing).
        $quotationDealQuery = Proposal::with(['lead.customer', 'project', 'items'])
            ->pendingSupplierPo();
        if ($ptGroup) {
            $quotationDealQuery->whereHas('lead', fn ($q) => $q->where('pt_group', $ptGroup));
        }
        $quotationDealCount = (clone $quotationDealQuery)->count();
        $quotationDeals = (clone $quotationDealQuery)
            ->orderByDesc('po_date')
            ->latest('id')
            ->limit(10)
            ->get();

        $unbilledReceiptQuery = GoodsReceipt::with(['purchaseOrder.supplier', 'project.customer'])
            ->where('status', 'verified')
            ->whereDoesntHave('supplierInvoices', fn ($q) => $q->where('status', '!=', 'cancelled'));
        if ($ptGroup) {
            $unbilledReceiptQuery->whereHas('project.customer', fn ($q) => $q->where('pt_group', $ptGroup));
        }
        $unbilledReceiptCount = (clone $unbilledReceiptQuery)->count();
        $unbilledReceipts = (clone $unbilledReceiptQuery)->latest('received_date')->limit(10)->get();

        $supplierInvoiceQuery = SupplierInvoice::with(['supplier', 'purchaseOrder', 'project.customer'])
            ->withSum('payments', 'amount')
            ->whereIn('status', ['unpaid', 'partial']);
        if ($ptGroup) {
            $supplierInvoiceQuery->whereHas('project.customer', fn ($q) => $q->where('pt_group', $ptGroup));
        }
        $outstandingSupplierInvoiceCount = (clone $supplierInvoiceQuery)->count();
        $outstandingSupplierInvoiceAmount = round(
            (float) (clone $supplierInvoiceQuery)->sum('amount')
            - (float) (clone $supplierInvoiceQuery)->sum('paid_amount'),
            2
        );
        $recentSupplierInvoices = (clone $supplierInvoiceQuery)->orderBy('due_date')->limit(10)->get();

        $bastQuery = Project::with(['customer', 'proposal'])
            ->whereNotNull('proposal_id')
            ->whereNull('commercial_closed_at')
            ->whereNull('bast_number')
            ->where('requires_installation', true);
        if ($ptGroup) {
            $bastQuery->whereHas('customer', fn ($q) => $q->where('pt_group', $ptGroup));
        }
        $bastPendingCount = (clone $bastQuery)->count();
        $bastPendingProjects = (clone $bastQuery)->latest()->limit(10)->get();

        $closedProjectQuery = Project::whereNotNull('commercial_closed_at');
        if ($ptGroup) {
            $closedProjectQuery->whereHas('customer', fn ($q) => $q->where('pt_group', $ptGroup));
        }
        $commercialClosedCount = (clone $closedProjectQuery)->count();

        // 8. Anti-denda: proyek dengan tenggat kirim <= 7 hari (atau sudah
        // lewat) dan barangnya belum seluruhnya berstatus delivered.
        $deadlineRiskQuery = Project::with(['customer', 'proposal'])
            ->whereNotNull('delivery_deadline')
            ->whereNull('commercial_closed_at')
            ->whereDate('delivery_deadline', '<', now()->addDays(7)->toDateString())
            ->where(function ($q) {
                $q->whereDoesntHave('goodsDeliveries')
                    ->orWhereHas('goodsDeliveries', fn ($d) => $d->where('status', '!=', 'delivered'));
            });
        if ($ptGroup) {
            $deadlineRiskQuery->whereHas('customer', fn ($q) => $q->where('pt_group', $ptGroup));
        }
        $deadlineRiskCount = (clone $deadlineRiskQuery)->count();
        $deadlineRiskProjects = (clone $deadlineRiskQuery)
            ->orderBy('delivery_deadline')
            ->limit(10)
            ->get();

        // 9. Receipt draft yang belum diverifikasi.
        $pendingReceiptQuery = GoodsReceipt::with(['purchaseOrder.supplier', 'project.customer'])
            ->where('status', 'draft');
        if ($ptGroup) {
            $pendingReceiptQuery->whereHas('project.customer', fn ($q) => $q->where('pt_group', $ptGroup));
        }
        $pendingReceiptCount = (clone $pendingReceiptQuery)->count();
        $pendingReceipts = (clone $pendingReceiptQuery)->latest('received_date')->limit(10)->get();

        // 10. Barang sudah diterima tetapi belum dialokasikan seluruhnya ke surat jalan.
        $outstandingDeliveryQuery = SupplierPurchaseOrderItem::with([
            'purchaseOrder.supplier',
            'purchaseOrder.project.customer',
        ])
            ->whereColumn('quantity_received', '>', 'quantity_delivered')
            ->whereHas('purchaseOrder', fn ($q) => $q->whereIn('status', ['ordered', 'partially_received', 'received']));
        if ($ptGroup) {
            $outstandingDeliveryQuery->whereHas('purchaseOrder.project.customer', fn ($q) => $q->where('pt_group', $ptGroup));
        }
        $outstandingDeliveryCount = (clone $outstandingDeliveryQuery)->count();
        $outstandingDeliveryItems = (clone $outstandingDeliveryQuery)->latest('id')->limit(10)->get();

        // 11. Project yang seluruh syarat closing-nya sudah terpenuhi tetapi
        // belum tercatat closed (mis. BAST/payment baru saja diubah).
        $readyToCloseQuery = Project::with(['customer', 'proposal'])
            ->whereNull('commercial_closed_at')
            ->whereHas('goodsDeliveries')
            ->whereDoesntHave('goodsDeliveries', fn ($q) => $q->where('status', '!=', 'delivered'))
            ->whereHas('invoices')
            ->whereDoesntHave('invoices', fn ($q) => $q->whereNotIn('status', ['paid', 'cancelled']))
            ->where(function ($q) {
                $q->where('requires_installation', false)
                    ->orWhere(function ($installed) {
                        $installed->whereNotNull('bast_number')
                            ->where(function ($progress) {
                                $progress->where('progress', '>=', 100)
                                    ->orWhereHas('status', fn ($s) => $s->where('name', 'Done'));
                            });
                    });
            });
        if ($ptGroup) {
            $readyToCloseQuery->whereHas('customer', fn ($q) => $q->where('pt_group', $ptGroup));
        }
        $readyToCloseCount = (clone $readyToCloseQuery)->count();
        $readyToCloseProjects = (clone $readyToCloseQuery)->latest()->limit(10)->get();

        // 12. Tren 6 bulan untuk grafik mini kartu ringkasan. Angka besar pada
        // kartu tetap snapshot antrean; grafik menunjukkan dokumen masuk per
        // bulan pada antrean yang sama.
        $spark = [
            'ready_to_invoice' => SparklineBuilder::monthlyCounts(
                (clone $readyToInvoiceQuery)->reorder(),
                'created_at'
            ),
            'unpaid_invoices' => SparklineBuilder::monthlyCounts(
                (clone $unpaidQuery)->reorder(),
                'issue_date'
            ),
            'request_harga' => SparklineBuilder::monthlyCounts(
                (clone $queueRequestHargaQuery)->reorder(),
                'created_at'
            ),
            'supplier_pos' => SparklineBuilder::monthlyCounts(
                (clone $outstandingSupplierPoQuery)->reorder(),
                'issue_date'
            ),
        ];

        return [
            'ptGroup' => $ptGroup,
            'spark' => $spark,
            'kpi' => [
                'ready_to_invoice_count' => $readyToInvoiceCount,
                'unpaid_invoices_count' => $unpaidCount,
                'unpaid_invoices_amount' => $unpaidAmount,
                'overdue_invoices_count' => $overdueCount,
                'overdue_invoices_amount' => $overdueAmount,
                'request_harga_count' => $requestHargaQueueCount,
                'active_pos_count' => $activePoCount,
                'quotation_deals_ready_count' => $quotationDealCount,
                'supplier_pos_outstanding_count' => $outstandingSupplierPoCount,
                'unbilled_receipts_count' => $unbilledReceiptCount,
                'supplier_invoices_outstanding_count' => $outstandingSupplierInvoiceCount,
                'supplier_invoices_outstanding_amount' => $outstandingSupplierInvoiceAmount,
                'bast_pending_count' => $bastPendingCount,
                'commercial_closed_count' => $commercialClosedCount,
                'deadline_risk_count' => $deadlineRiskCount,
                'pending_receipts_count' => $pendingReceiptCount,
                'outstanding_deliveries_count' => $outstandingDeliveryCount,
                'ready_to_close_count' => $readyToCloseCount,
            ],
            'purchasing' => [
                'request_hargas' => $recentRequestHargas,
                'supplier_pos' => $allRecentSupplierPos,
                'purchase_orders' => $recentPos,
            ],
            'finance' => [
                'ready_projects' => $readyToInvoiceProjects,
                'invoices' => $recentInvoices,
                'payments' => $recentPayments,
            ],
            'documents' => [
                'projects' => $documentProjects,
            ],
            'procurement' => [
                'quotation_deals' => $quotationDeals,
                'supplier_pos' => $recentSupplierPos,
                'unbilled_receipts' => $unbilledReceipts,
                'supplier_invoices' => $recentSupplierInvoices,
                'bast_projects' => $bastPendingProjects,
                'deadline_projects' => $deadlineRiskProjects,
                'pending_receipts' => $pendingReceipts,
                'outstanding_delivery_items' => $outstandingDeliveryItems,
                'ready_to_close_projects' => $readyToCloseProjects,
            ],
        ];
    }
}
