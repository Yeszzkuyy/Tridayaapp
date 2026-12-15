<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use App\Services\CustomerArchiveService;
use App\Services\CustomerContactService;
use App\Support\CustomerAccess;
use App\Support\PtAccess;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CustomerController extends Controller
{
    public function __construct(
        private CustomerContactService $contacts,
        private CustomerArchiveService $archiveService,
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Customer::class);

        $user = $request->user();
        $isInsideSales = $request->routeIs('inside-sales.customers.*') && $user->can('manage-inside-sales');
        $isRestricted = CustomerAccess::isRestricted($user);
        $statusFilter = $request->string('status')->toString();
        if (! in_array($statusFilter, ['all', 'retail', 'project', 'archived', 'lead'], true)) {
            $statusFilter = '';
        }

        // Tab kepemilikan hanya ada di menu Inside Sales.
        $activeTab = null;
        if ($isInsideSales) {
            $activeTab = $request->string('tab')->toString();
            if (! in_array($activeTab, ['mine', 'all'], true)) {
                $activeTab = 'mine';
            }
        }

        // Satu daftar per company (PT). Sales pemegang role PT hanya melihat
        // PT miliknya; Inside Sales membantu semua PT.
        $heldPts = PtAccess::userPts($user);
        $visiblePts = $isInsideSales ? Lead::PT_GROUPS : CustomerAccess::visiblePts($user);
        $showCompanyFilter = ! $isRestricted || $isInsideSales || count($heldPts) > 1;

        $ptFilter = $request->string('pt_group')->toString();
        if ($ptFilter !== '' && ! in_array($ptFilter, $visiblePts, true)) {
            $ptFilter = '';
        }

        $query = $isInsideSales
            ? ($activeTab === 'all'
                ? Customer::query()
                : CustomerAccess::queryOwnedByInsideSales($user))
            : CustomerAccess::queryFor($user);

        $query = $query
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');

                $query->where(function ($q) use ($search) {
                    $q->whereLike('name', $search)
                        ->orWhereLike('company', $search)
                        ->orWhereLike('email', $search)
                        ->orWhereHas('contacts', function ($contact) use ($search) {
                            $contact->whereLike('name', $search)
                                ->orWhereLike('phone', $search)
                                ->orWhereLike('whatsapp', $search)
                                ->orWhereLike('email', $search);
                        });
                });
            })
            ->when($request->filled('pic'), function ($query) use ($request) {
                if ($request->string('pic')->toString() === 'no') {
                    $query->whereDoesntHave('contacts');
                } else {
                    $query->whereHas('contacts');
                }
            })
            ->when(
                $ptFilter !== '',
                fn ($query) => $query->where('pt_group', $ptFilter)
            )
            // Filter jalur: All (default), Retail (Inside Sales),
            // Project (Sales), dan Archived. Data lama tanpa filter tetap
            // menyembunyikan prospek (status lead) seperti perilaku menu.
            ->when(
                $statusFilter === 'archived',
                fn ($query) => $query->whereNotNull('archived_at'),
                function ($query) use ($statusFilter) {
                    $query->whereNull('archived_at');

                    if ($statusFilter === 'retail') {
                        $query->where('opportunity_type', 'retail');
                    } elseif ($statusFilter === 'project') {
                        $query->where(function ($q) {
                            $q->where('opportunity_type', 'project')
                                ->orWhereNull('opportunity_type');
                        });
                    } elseif ($statusFilter === 'lead') {
                        $query->where('status', 'lead');
                    } elseif ($statusFilter === '') {
                        $query->where('status', '!=', 'lead');
                    }
                },
            );

        $customers = $query
            ->withCount('projects')
            ->with([
                'contacts' => function ($query) {
                    $query->orderByDesc('is_primary')->latest();
                },
                'salesOwner:id,name',
                'creator:id,name',
                'leads' => fn ($lead) => $lead->select('id', 'customer_id', 'assigned_to')
                    ->with('assignee:id,name'),
            ])
            // Urut per PT supaya baris satu company tetap bersebelahan.
            ->orderByRaw('CASE WHEN customers.pt_group IS NULL THEN 1 ELSE 0 END')
            ->orderBy('customers.pt_group')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $ptGroups = $visiblePts;
        $listRoute = $isInsideSales ? 'inside-sales.customers.index' : 'customers.index';
        $showRoute = $isInsideSales ? 'inside-sales.customers.show' : 'customers.show';

        $listData = [
            'customers' => $customers,
            'ptGroups' => $ptGroups,
            'isInsideSales' => $isInsideSales,
            'activeTab' => $activeTab,
            'listRoute' => $listRoute,
            'showRoute' => $showRoute,
            'showCompanyFilter' => $showCompanyFilter,
            'showSalesOwner' => true,
            'statusFilter' => $statusFilter,
        ];

        return $request->ajax()
            ? view('customers._list', $listData)->render()
            : view('customers.index', $listData)
                ->with('search', $request->string('search'))
                ->with('ptGroup', $ptFilter);
    }

    /**
     * PT yang boleh ditulis user ini. Kosong (tanpa role PT / management /
     * super-admin) berarti semua PT.
     */
    private function writablePtGroups(): array
    {
        return CustomerAccess::visiblePts(auth()->user());
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $this->authorize('create', Customer::class);

        $inside = $request->routeIs('inside-sales.customers.*');

        return view('customers.create', [
            'ptGroups' => $this->writablePtGroups(),
            'salesOwners' => $this->salesOwnerOptions(),
            'defaultOpportunityType' => $inside ? 'retail' : 'project',
            'defaultSalesOwnerId' => old('sales_owner_id', auth()->id()),
            'routePrefix' => $inside ? 'inside-sales.customers.' : 'customers.',
            'contactRoutePrefix' => $inside ? 'inside-sales.customer-contacts.' : 'customer-contacts.',
            'isInsideSales' => $inside,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->authorize('create', Customer::class);
        $this->normalizeJourneyInput($request);

        $validated = $request->validate(array_merge([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'contact_position' => 'nullable|string|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'contact_whatsapp' => 'nullable|string|max:50',
            'contact_email' => 'nullable|email|max:255',
            'company' => 'nullable|string|max:255',
            'pt_group' => 'required|in:'.implode(',', $this->writablePtGroups()),
            'opportunity_type' => 'nullable|in:'.implode(',', Customer::OPPORTUNITY_TYPES),
            'sales_owner_id' => 'nullable|exists:users,id',
            'address' => 'nullable|string|max:1000',
            'billing_address' => 'nullable|string|max:1000',
            'shipping_address' => 'nullable|string|max:1000',
            'finance_pic_name' => 'nullable|string|max:255',
            'finance_pic_phone' => 'nullable|string|max:50',
            'finance_pic_email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'npwp' => 'nullable|string|max:32',
            'npwp_document' => ['nullable', 'file', 'max:10240', \App\Rules\SecureFile::documents()],
            'notes' => 'nullable|string|max:5000',
            'status' => 'nullable|in:lead,deal,instalasi,selesai',
        ], $this->picValidationRules()));

        // Form customer hanya punya satu kolom nama. Kolom company hanya
        // diisi bila memang berbeda dari nama customer; jangan disalin dari
        // name supaya data tidak tampil dobel.
        $validated['company'] = Customer::normalizeCompany($validated['company'] ?? null, $validated['name']);

        // Customer yang dibuat manual dari menu Customer adalah customer
        // resmi. Lead dari Marketing tetap berstatus `lead` dan tidak
        // muncul di menu ini sampai menjadi deal.
        $validated['status'] = $validated['status'] ?? 'deal';
        $validated['opportunity_type'] = $validated['opportunity_type']
            ?? ($request->routeIs('inside-sales.customers.*') ? 'retail' : 'project');
        $validated['sales_owner_id'] = $validated['sales_owner_id'] ?? auth()->id();

        // PIC di form diterjemahkan menjadi kontak primary (input eksplisit
        // pengguna), bukan lagi kolom legacy yang berdiri sendiri.
        $contactPerson = $validated['contact_person'] ?? null;
        $contactPosition = $validated['contact_position'] ?? null;
        $contactPhone = $validated['contact_phone'] ?? null;
        $contactWhatsapp = $validated['contact_whatsapp'] ?? null;
        $contactEmail = $validated['contact_email'] ?? null;
        unset(
            $validated['contact_person'],
            $validated['contact_position'],
            $validated['contact_phone'],
            $validated['contact_whatsapp'],
            $validated['contact_email'],
        );

        $validated['created_by'] = auth()->id();

        $customer = Customer::create($validated);

        $picRows = $this->structuredPicRows($request);
        if ($picRows !== []) {
            $this->syncPicRows($customer, $picRows);
        } elseif (filled($contactPerson)) {
            $this->contacts->create($customer, [
                'name' => $contactPerson,
                'position' => $contactPosition,
                'phone' => $contactPhone,
                'whatsapp' => $contactWhatsapp,
                'email' => $contactEmail,
                'is_primary' => true,
            ]);
        }

        if ($request->hasFile('npwp_document')) {
            $file = $request->file('npwp_document');
            $customer->update([
                'npwp_document_path' => $this->storeNpwp($file, $customer),
                'npwp_document_name' => $file->getClientOriginalName(),
            ]);
        }

        $indexRoute = $request->routeIs('inside-sales.customers.*')
            ? 'inside-sales.customers.index'
            : 'customers.index';

        return redirect()
            ->route($indexRoute)
            ->with('success', __('Customer added successfully'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Customer $customer, Request $request, \App\Services\DocumentCenterService $documentCenter)
    {
        // Menu Inside Sales boleh membuka seluruh master customer (read-only)
        // untuk membantu Sales menyiapkan quotation. Halaman Customer biasa
        // tetap memakai policy scope agar Sales tidak membuka data rekan lain.
        $isInsideSales = $request->routeIs('inside-sales.customers.*')
            && $request->user()->can('manage-inside-sales');

        if ($isInsideSales) {
            abort_unless(
                $request->user()->hasAnyPermission(['view-customer', 'view-sales', 'manage-sales']),
                403
            );
        } else {
            $this->authorize('view', $customer);
        }

        // Load relasi projects dan contacts sekaligus.
        // Kontak diurutkan berdasarkan is_primary supaya PIC utama muncul di atas.
        // Kartu project butuh status, jenis pekerjaan, dan hitungan progres
        // kerja (task selesai/total + dokumen) — dimuat di sini supaya tidak
        // N+1 saat merender grid kartu.
        $customer->load([
            'archivedBy',
            'projects' => function ($query) {
                $query->with(['status', 'workType'])
                    ->withCount([
                        'tasks',
                        'tasks as tasks_done_count' => fn ($q) => $q->where('status', 'Done'),
                        'documents',
                    ]);
            },
            'contacts' => function ($query) {
                $query->orderBy('is_primary', 'desc')->latest();
            }
        ]);

        // Tab Dokumen: satu daftar terpadu khusus customer ini. Sumbernya
        // sama dengan menu Dokumen global, jadi file tidak disalin/diduplikasi.
        $documentFilters = [
            'q' => filled($request->query('documents_q')) ? trim((string) $request->query('documents_q')) : null,
            'category' => in_array($request->query('documents_category'), \App\Services\DocumentCenterService::CATEGORIES, true)
                ? $request->query('documents_category') : null,
            'subcategory' => in_array($request->query('documents_subcategory'), \App\Services\DocumentCenterService::SUBCATEGORIES, true)
                ? $request->query('documents_subcategory') : null,
            'customer_id' => $customer->id,
            'sort' => in_array($request->query('documents_sort'), \App\Services\DocumentCenterService::SORTS, true)
                ? $request->query('documents_sort') : 'newest',
        ];

        $custInvoices = $customer->invoices()->latest('issue_date')->get();
        $custPos = $customer->purchaseOrders()->latest('issue_date')->get();
        $custDeliveries = $customer->goodsDeliveries()->latest('delivery_date')->get();
        $custPayments = \App\Models\Payment::whereHas('invoice', fn ($q) => $q->where('customer_id', $customer->id))
            ->with('invoice')
            ->latest('payment_date')
            ->get();

        // Opsi transaksi untuk modal "Ubah jenis dokumen" (khusus manage-admin).
        $canReclassifyDocs = $request->user()->can('manage-admin');
        $documentLinkOptions = [];

        if ($canReclassifyDocs) {
            $documentLinkOptions[$customer->id] = [
                'invoice' => $custInvoices
                    ->where('status', '!=', 'cancelled')
                    ->map(fn ($invoice) => [
                        'id' => $invoice->id,
                        'label' => $invoice->invoice_number.' · '.$invoice->issue_date?->format('d M Y'),
                    ])
                    ->values()
                    ->all(),
                'po' => $custPos
                    ->where('status', '!=', 'dibatalkan')
                    ->map(fn ($order) => [
                        'id' => $order->id,
                        'label' => $order->po_number.' · '.$order->issue_date?->format('d M Y'),
                    ])
                    ->values()
                    ->all(),
                'payment' => $custPayments
                    ->map(fn ($payment) => [
                        'id' => $payment->id,
                        'label' => ($payment->invoice?->invoice_number ?? '-').' · '.$payment->payment_date?->format('d M Y'),
                    ])
                    ->values()
                    ->all(),
            ];
        }

        return view('customers.show', [
            'customer' => $customer,
            'timeline' => $this->buildTimeline($customer),
            'documents' => $this->generalDocuments($customer),
            'typedDocs' => $this->typedDocuments($customer),
            'custInvoices' => $custInvoices,
            'custPos' => $custPos,
            'custDeliveries' => $custDeliveries,
            'custPayments' => $custPayments,
            'customerDocuments' => $documentCenter->paginate($request->user(), $documentFilters, 'documents_page'),
            'customerDocumentFilters' => $documentFilters,
            'documentCategories' => \App\Models\DocumentCategory::orderBy('name')->pluck('name', 'id')->all(),
            'documentLinkOptions' => $documentLinkOptions,
            'canReclassifyDocs' => $canReclassifyDocs,
        ]);
    }

    /**
     * Endpoint poll tab Activity: hanya potongan timeline (tanpa layout),
     * dipakai halaman detail supaya aktivitas baru muncul tanpa reload.
     */
    public function timeline(Customer $customer, Request $request)
    {
        // Sama seperti detail: menu Inside Sales boleh membaca aktivitas
        // seluruh master customer untuk konteks quotation.
        $isInsideSales = $request->routeIs('inside-sales.customers.*')
            && $request->user()->can('manage-inside-sales');

        if ($isInsideSales) {
            abort_unless(
                $request->user()->hasAnyPermission(['view-customer', 'view-sales', 'manage-sales']),
                403
            );
        } else {
            $this->authorize('view', $customer);
        }

        return response()->view('customers.partials.timeline', [
            'timeline' => $this->buildTimeline($customer),
        ]);
    }

    /**
     * Dokumen tab "Documents": dokumen project-project customer + dokumen
     * umum (tanpa project). File invoice/PO/payment (doc_type) tidak ikut
     * di sini — mereka punya section sendiri.
     */
    private function generalDocuments(Customer $customer): \Illuminate\Support\Collection
    {
        $projectIds = $customer->projects->pluck('id')->toArray();

        return \App\Models\ProjectDocument::where(function ($query) use ($projectIds, $customer) {
                $query->whereIn('project_id', $projectIds)
                    ->orWhere('customer_id', $customer->id);
            })
            // Dokumen transaksi (invoice/po/payment) punya section sendiri di
            // bawah; dokumen hasil modul (survey/sizing/instalasi) ikut di sini
            // supaya semua menu dokumen menampilkan isi yang sama.
            ->where(function ($query) {
                $query->whereNull('doc_type')
                    ->orWhereNotIn('doc_type', \App\Models\ProjectDocument::DOC_TYPES);
            })
            ->with(['project', 'category', 'uploader'])
            ->whereNull('deleted_at')
            ->latest()
            ->get();
    }

    /**
     * File invoice/PO/payment per jenis — SATU query dikelompokkan per
     * doc_type (menggantikan 3 query terpisah yang dulu dijalankan dari
     * dalam view tiap kali halaman dirender).
     *
     * @return \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, \App\Models\ProjectDocument>>
     */
    private function typedDocuments(Customer $customer): \Illuminate\Support\Collection
    {
        return \App\Models\ProjectDocument::where('customer_id', $customer->id)
            ->whereIn('doc_type', ['invoice', 'po', 'payment'])
            ->whereNull('deleted_at')
            ->with(['uploader', 'project'])
            ->latest()
            ->get()
            ->groupBy('doc_type');
    }

    /**
     * Timeline gabungan urut waktu: aktivitas project (dibuat/ubah status/
     * support) + follow-up/catatan + meeting. Dibatasi 50 terbaru.
     * Sengaja TIDAK memuat PIC/dokumen/invoice — bukan bagian dari "activity".
     */
    private function buildTimeline(Customer $customer): \Illuminate\Support\Collection
    {
        $projectIds = $customer->projects->pluck('id');
        $leadIds = $customer->leads()->pluck('id');

        $items = collect();

        $projectActivities = \App\Models\ProjectActivity::whereIn('project_id', $projectIds)
            ->with(['project', 'user'])
            ->latest('activity_date')
            ->take(50)
            ->get()
            ->map(fn ($a) => [
                // logged_at = kapan dicatat (label "x menit lalu" + urutan),
                // event_at  = kapan kejadiannya (jadwal/aktivitas).
                'logged_at' => $a->created_at,
                'event_at' => $a->activity_date ?? $a->created_at,
                'date' => $a->activity_date ?? $a->created_at,
                'type' => 'project',
                'user' => $a->user,
                'title' => $a->title ?? __('Activity'),
                'detail' => $a->description,
                'context' => $a->project?->project_name,
            ]);

        $followUps = $customer->followUps()->with('creator')
            ->latest('follow_up_date')
            ->take(50)
            ->get()
            ->map(fn ($fu) => [
                'logged_at' => $fu->created_at,
                'event_at' => $this->followUpEventAt($fu),
                'date' => $this->followUpEventAt($fu),
                'type' => 'followup',
                'user' => $fu->creator,
                'title' => \App\Models\FollowUp::typeLabel($fu->type),
                'detail' => $fu->description,
                'context' => $fu->follow_up_date?->format('d M Y'),
            ]);

        $meetings = \App\Models\SalesSchedule::whereIn('lead_id', $leadIds)
            ->with('creator')
            ->latest('start_at')
            ->take(50)
            ->get()
            ->map(fn ($m) => [
                'logged_at' => $m->created_at,
                'event_at' => $m->start_at ?? $m->created_at,
                'date' => $m->start_at ?? $m->created_at,
                'type' => 'meeting',
                'user' => $m->creator,
                'title' => $m->title ?? __('Meeting'),
                'detail' => $m->location,
                'context' => $m->start_at?->format('d M Y H:i'),
            ]);

        // Urutkan dari yang paling baru dicatat, supaya aktivitas yang baru
        // diinput selalu di atas (jadwal yang masih jauh tidak loncat ke atas).
        return $items
            ->concat($projectActivities)
            ->concat($followUps)
            ->concat($meetings)
            ->sortByDesc(fn (array $item) => $item['logged_at']?->getTimestamp() ?? 0)
            ->values()
            ->take(50);
    }

    /**
     * Waktu kejadian follow-up: tanggal + jam aktivitas. Kolom follow_up_date
     * hanya menyimpan tanggal (jam 00:00), jadi jamnya ditempel dari
     * activity_time agar label waktu tidak salah hitung beberapa jam.
     */
    private function followUpEventAt(\App\Models\FollowUp $followUp): ?\Carbon\CarbonInterface
    {
        $date = $followUp->follow_up_date?->copy();

        if (! $date) {
            return $followUp->created_at;
        }

        $time = substr((string) $followUp->activity_time, 0, 5);

        if (substr_count($time, ':') === 1) {
            [$hour, $minute] = array_map('intval', explode(':', $time));
            $date->setTime($hour, $minute);
        }

        return $date;
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, Customer $customer)
    {
        $this->authorize('update', $customer);

        abort_if($customer->isArchived(), 403, __('Archived customers are read-only.'));

        $customer->load(['contacts' => fn ($query) => $query->orderByDesc('is_primary')->latest()]);

        $inside = $request->routeIs('inside-sales.customers.*');

        return view('customers.edit', [
            'customer' => $customer,
            'ptGroups' => $this->writablePtGroups(),
            'salesOwners' => $this->salesOwnerOptions(),
            'routePrefix' => $inside ? 'inside-sales.customers.' : 'customers.',
            'contactRoutePrefix' => $inside ? 'inside-sales.customer-contacts.' : 'customer-contacts.',
            'isInsideSales' => $inside,
        ]);
    }

    private function storeNpwp(UploadedFile $file, Customer $customer): string
    {
        return $file->storeAs(
            "customers/{$customer->id}/npwp",
            Str::uuid() . '.' . strtolower($file->getClientOriginalExtension()),
            'private'
        );
    }

    public function downloadNpwp(Customer $customer)
    {
        $this->authorize('view', $customer);
        abort_unless(auth()->user()?->can('view-customer-finance'), 403);
        abort_if(! $customer->npwp_document_path, 404);

        return \App\Rules\SecureFile::fileResponse(
            'private',
            $customer->npwp_document_path,
            $customer->npwpDisplayName() ?? basename($customer->npwp_document_path)
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Customer $customer)
    {
        $this->authorize('update', $customer);

        abort_if($customer->isArchived(), 403, __('Archived customers are read-only.'));

        $this->normalizeJourneyInput($request);

        $validated = $request->validate(array_merge([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'contact_position' => 'nullable|string|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'contact_whatsapp' => 'nullable|string|max:50',
            'contact_email' => 'nullable|email|max:255',
            'company' => 'nullable|string|max:255',
            'pt_group' => 'required|in:'.implode(',', $this->writablePtGroups()),
            'opportunity_type' => 'nullable|in:'.implode(',', Customer::OPPORTUNITY_TYPES),
            'sales_owner_id' => 'nullable|exists:users,id',
            'address' => 'nullable|string|max:1000',
            'billing_address' => 'nullable|string|max:1000',
            'shipping_address' => 'nullable|string|max:1000',
            'finance_pic_name' => 'nullable|string|max:255',
            'finance_pic_phone' => 'nullable|string|max:50',
            'finance_pic_email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'npwp' => 'nullable|string|max:32',
            'npwp_document' => ['nullable', 'file', 'max:10240', \App\Rules\SecureFile::documents()],
            'notes' => 'nullable|string|max:5000',
            'status' => 'nullable|in:lead,deal,instalasi,selesai',
        ], $this->picValidationRules()));

        if (array_key_exists('company', $validated)) {
            $validated['company'] = Customer::normalizeCompany($validated['company'], $validated['name']);
        }

        if (array_key_exists('sales_owner_id', $validated) && ! $validated['sales_owner_id']) {
            unset($validated['sales_owner_id']);
        }

        // `contact_person` bukan lagi sumber tulis independen: arahkan ke
        // kontak primary supaya halaman Lead/Manage Sales tidak basi.
        $contactPerson = $validated['contact_person'] ?? null;
        $contactPosition = $validated['contact_position'] ?? null;
        $contactPhone = $validated['contact_phone'] ?? null;
        $contactWhatsapp = $validated['contact_whatsapp'] ?? null;
        $contactEmail = $validated['contact_email'] ?? null;
        $hasPicPayload = $request->hasAny([
            'contact_person',
            'contact_position',
            'contact_phone',
            'contact_whatsapp',
            'contact_email',
        ]);
        unset(
            $validated['contact_person'],
            $validated['contact_position'],
            $validated['contact_phone'],
            $validated['contact_whatsapp'],
            $validated['contact_email'],
        );

        if ($request->hasFile('npwp_document')) {
            if ($customer->npwp_document_path) {
                Storage::disk('private')->delete($customer->npwp_document_path);
            }
            $file = $request->file('npwp_document');
            $validated['npwp_document_path'] = $this->storeNpwp($file, $customer);
            $validated['npwp_document_name'] = $file->getClientOriginalName();
        }

        $customer->update($validated);

        $picRows = $this->structuredPicRows($request);
        $deletedContactIds = array_map('intval', (array) $request->input('deleted_contact_ids', []));

        if ($picRows !== [] || $request->has('contacts') || $request->has('pics') || $deletedContactIds !== []) {
            $this->syncPicRows($customer, $picRows, $deletedContactIds);
        } else {
            $primary = $this->contacts->primary($customer);

            if ($primary && $hasPicPayload) {
                // PIC utama diubah eksplisit dari form customer -> ikut ubah kontak.
                $this->contacts->update($primary, [
                    'name' => filled($contactPerson) ? $contactPerson : $primary->name,
                    'position' => filled($contactPosition) ? $contactPosition : null,
                    'phone' => filled($contactPhone) ? $contactPhone : null,
                    'whatsapp' => filled($contactWhatsapp) ? $contactWhatsapp : null,
                    'email' => filled($contactEmail) ? $contactEmail : null,
                ]);
            } elseif (! $primary && filled($contactPerson)) {
                // Customer lama tanpa kontak: angkat PIC yang diisi menjadi primary.
                $this->contacts->create($customer, [
                    'name' => $contactPerson,
                    'position' => $contactPosition,
                    'whatsapp' => $contactWhatsapp,
                    'email' => $contactEmail,
                    'is_primary' => true,
                ]);
            } else {
                $this->contacts->syncPicCache($customer);
            }
        }

        $indexRoute = $request->routeIs('inside-sales.customers.*')
            ? 'inside-sales.customers.index'
            : 'customers.index';

        return redirect()
            ->route($indexRoute)
            ->with('success', __('Customer updated successfully'));
    }

    /** Terima alias input kategori/Sales Owner agar form lama tetap kompatibel. */
    private function normalizeJourneyInput(Request $request): void
    {
        if (! $request->filled('opportunity_type')) {
            foreach (['category', 'customer_type', 'customer_source', 'source'] as $key) {
                if ($request->filled($key)) {
                    $request->merge(['opportunity_type' => $request->input($key)]);
                    break;
                }
            }
        }

        if ($request->filled('opportunity_type')) {
            $value = strtolower(trim((string) $request->input('opportunity_type')));
            if (in_array($value, ['retail', 'inside-sales', 'inside_sales', 'retail (inside sales)'], true)) {
                $request->merge(['opportunity_type' => 'retail']);
            } elseif (in_array($value, ['project', 'sales', 'project (sales)'], true)) {
                $request->merge(['opportunity_type' => 'project']);
            }
        }

        if (! $request->filled('sales_owner_id')) {
            foreach (['sales_owner', 'owner_id'] as $key) {
                if ($request->filled($key)) {
                    $request->merge(['sales_owner_id' => $request->input($key)]);
                    break;
                }
            }
        }
    }

    /** Pilihan Sales Owner internal: sales lapangan maupun staf Inside Sales. */
    private function salesOwnerOptions()
    {
        return User::query()
            ->whereHas('roles', function ($query) {
                $query->whereIn('name', ['sales', 'inside-sales', 'super-admin'])
                    ->orWhere('name', 'like', 'sales-%');
            })
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /** @return array<string,string> */
    private function picValidationRules(): array
    {
        $rules = [];
        foreach (['contacts', 'pics'] as $key) {
            $rules[$key] = 'nullable|array';
            $rules[$key.'.*.id'] = 'nullable|integer';
            $rules[$key.'.*.name'] = 'nullable|string|max:255';
            $rules[$key.'.*.position'] = 'nullable|string|max:255';
            $rules[$key.'.*.phone'] = 'nullable|string|max:255';
            $rules[$key.'.*.whatsapp'] = 'nullable|string|max:255';
            $rules[$key.'.*.email'] = 'nullable|email|max:255';
            $rules[$key.'.*.is_primary'] = 'nullable|boolean';
            $rules[$key.'.*._delete'] = 'nullable|boolean';
        }
        $rules['deleted_contact_ids'] = 'nullable|array';
        $rules['deleted_contact_ids.*'] = 'integer';

        return $rules;
    }

    /**
     * Baris PIC terstruktur dari form create/edit (mendukung alias `contacts`
     * dan `pics`).
     *
     * @return list<array<string,mixed>>
     */
    private function structuredPicRows(Request $request): array
    {
        $source = $request->input('contacts');
        if (! is_array($source)) {
            $source = $request->input('pics');
        }

        if (! is_array($source)) {
            return [];
        }

        $rows = [];
        foreach ($source as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            $id = isset($row['id']) && $row['id'] !== '' ? (int) $row['id'] : null;
            $delete = filter_var($row['_delete'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($name === '' && ! $id && ! $delete) {
                continue;
            }

            $rows[] = [
                'id' => $id,
                'name' => $name,
                'position' => $this->nullableString($row['position'] ?? null),
                'phone' => $this->nullableString($row['phone'] ?? null),
                'whatsapp' => $this->nullableString($row['whatsapp'] ?? null),
                'email' => $this->nullableString($row['email'] ?? null),
                'is_primary' => filter_var($row['is_primary'] ?? false, FILTER_VALIDATE_BOOLEAN),
                '_delete' => $delete,
            ];
        }

        return $rows;
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @param  list<array<string,mixed>>  $rows
     * @param  list<int>  $deletedIds
     */
    private function syncPicRows(Customer $customer, array $rows, array $deletedIds = []): void
    {
        $existing = $customer->contacts()->get()->keyBy('id');
        $primaryContact = null;

        foreach (array_unique($deletedIds) as $deletedId) {
            $contact = $existing->get((int) $deletedId);
            if ($contact) {
                $this->contacts->delete($contact);
                $existing->forget($contact->id);
            }
        }

        foreach ($rows as $row) {
            if (! $row['id']) {
                continue;
            }

            $contact = $existing->get((int) $row['id']);
            if (! $contact) {
                continue;
            }

            if ($row['_delete']) {
                $this->contacts->delete($contact);
                $existing->forget($contact->id);

                continue;
            }

            if ($row['name'] === '') {
                continue;
            }

            $contact = $this->contacts->update($contact, [
                'name' => $row['name'],
                'position' => $row['position'],
                'phone' => $row['phone'],
                'whatsapp' => $row['whatsapp'],
                'email' => $row['email'],
            ]);

            if ($row['is_primary']) {
                $primaryContact = $contact;
            }
        }

        foreach ($rows as $row) {
            if ($row['id'] || $row['_delete'] || $row['name'] === '') {
                continue;
            }

            $contact = $this->contacts->create($customer, [
                'name' => $row['name'],
                'position' => $row['position'],
                'phone' => $row['phone'],
                'whatsapp' => $row['whatsapp'],
                'email' => $row['email'],
                'is_primary' => $row['is_primary'],
            ]);

            if ($row['is_primary']) {
                $primaryContact = $contact;
            }
        }

        if ($primaryContact && ! $primaryContact->is_primary) {
            $this->contacts->setPrimary($primaryContact);
        }

        $this->contacts->syncPicCache($customer->refresh());
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Customer $customer)
    {
        $this->authorize('delete', $customer);

        $result = $this->archiveService->delete($customer);

        if ($result['archived']) {
            return redirect()
                ->route('customers.index')
                ->with('error', __('Archived customers are read-only. Unarchive this customer before deleting it.'));
        }

        if ($result['blockers'] !== []) {
            return redirect()
                ->route('customers.index')
                ->with('error', __('This customer cannot be deleted because it still has transaction history: :relations. Archive it instead.', [
                    'relations' => implode(', ', $result['blockers']),
                ]));
        }

        return redirect()
            ->route('customers.index')
            ->with('success', __('Customer deleted successfully'));
    }

    public function archive(Customer $customer)
    {
        $this->authorize('archive', $customer);

        $this->archiveService->archive($customer, auth()->user());

        return redirect()
            ->route('customers.index')
            ->with('success', __('Customer archived successfully.'));
    }

    public function unarchive(Customer $customer)
    {
        $this->authorize('unarchive', $customer);

        $this->archiveService->unarchive($customer);

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', __('Customer unarchived successfully.'));
    }
}
