<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminPanelController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BastController;
use App\Http\Controllers\CustomerContactController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevWorkLogController;
use App\Http\Controllers\DocumentCategoryController;
use App\Http\Controllers\DocumentCenterController;
use App\Http\Controllers\DocumentRepositoryController;
use App\Http\Controllers\EngineerWorkController;
use App\Http\Controllers\EstimatorRequestController;
use App\Http\Controllers\EstimatorSupplierController;
use App\Http\Controllers\FieldWorkController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\GoodsDeliveryController;
use App\Http\Controllers\GoodsReceiptController;
use App\Http\Controllers\InsideSalesArchiveController;
use App\Http\Controllers\InsideSalesController;
use App\Http\Controllers\InsideSalesProjectController;
use App\Http\Controllers\InsideSalesQuotationController;
use App\Http\Controllers\InsideSalesRecapController;
use App\Http\Controllers\InsideSalesRequestController;
use App\Http\Controllers\InsideSalesSpreadsheetSettingsController;
use App\Http\Controllers\InsideSalesTodoController;
use App\Http\Controllers\InstalasiController;
use App\Http\Controllers\KnowledgeBaseController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadTaskController;
use App\Http\Controllers\ManageSalesController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfficeAssistantController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\PocController;
use App\Http\Controllers\PriceRequestController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductKnowledgeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectDocumentController;
use App\Http\Controllers\ProjectStatusController;
use App\Http\Controllers\ProjectSupportController;
use App\Http\Controllers\ProjectTaskController;
use App\Http\Controllers\ProposalController;
use App\Http\Controllers\PurchasingHandoffController;
use App\Http\Controllers\PurchasingReportController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\RequestHargaController;
use App\Http\Controllers\SalesDarController;
use App\Http\Controllers\SalesFinanceController;
use App\Http\Controllers\SalesMeetingController;
use App\Http\Controllers\SalesRequestHubController;
use App\Http\Controllers\SalesScheduleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SizingProjectController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SupplierInvoiceController;
use App\Http\Controllers\SupplierPaymentController;
use App\Http\Controllers\SupplierPurchaseOrderController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\TechnicalRequestController;
use App\Http\Controllers\TechnicianDashboardController;
use App\Http\Controllers\TechnicianScheduleController;
use App\Http\Controllers\TechnicianTaskController;
use App\Http\Controllers\TeknisiRequestController;
use App\Http\Controllers\TrashController;
use App\Http\Controllers\WhatsAppCenterController;
use App\Http\Controllers\WorkResultController;
use App\Http\Controllers\WorkTypeController;
use App\Livewire\ProjectStatusList;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : view('auth.login');
});

Route::view('/privacy-policy', 'legal.privacy')->name('privacy.policy');
Route::view('/terms-of-service', 'legal.terms')->name('terms.service');

Route::get('/dashboard',
    [DashboardController::class, 'index']
)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar'])->name('profile.avatar.remove');
    Route::post('/profile/cover', [ProfileController::class, 'updateCover'])->name('profile.cover.update');
    Route::delete('/profile/cover', [ProfileController::class, 'removeCover'])->name('profile.cover.remove');

    // Settings (preferensi aplikasi)
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/appearance', [SettingsController::class, 'appearance'])->name('settings.appearance');
    Route::get('/settings/advanced', [SettingsController::class, 'advanced'])
        ->name('settings.advanced');
    Route::post('/settings/advanced/confirm', [SettingsController::class, 'confirmAdvanced'])
        ->middleware('throttle:10,1')
        ->name('settings.advanced.confirm');

    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifications/status', [NotificationController::class, 'status'])->name('notifications.status');
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::delete('/notifications', [NotificationController::class, 'destroyAll'])->name('notifications.destroy-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    // Web Push (VAPID) — simpan/hapus subscription browser per user.
    Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store'])->name('push-subscriptions.store');
    Route::delete('/push-subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push-subscriptions.destroy');

    // ============================================
    // AI ASSISTANT (OfficeAssistant)
    // ============================================
    Route::get('/ai/assistant', [OfficeAssistantController::class, 'index'])->name('ai.assistant.index');
    // LLM berbayar + upload 30MB: throttle agar tidak di-spam.
    Route::post('/ai/assistant', [OfficeAssistantController::class, 'send'])
        ->middleware('throttle:30,1')
        ->name('ai.assistant.send');
    Route::get('/ai/assistant/conversations/{conversation}', [OfficeAssistantController::class, 'showConversation'])->name('ai.assistant.conversations.show');
    Route::patch('/ai/assistant/conversations/{conversation}', [OfficeAssistantController::class, 'renameConversation'])->name('ai.assistant.conversations.rename');
    Route::delete('/ai/assistant/conversations/{conversation}', [OfficeAssistantController::class, 'destroyConversation'])->name('ai.assistant.conversations.destroy');

    // ============================================
    // KNOWLEDGE BASE (AI / RAG) — Admin only
    // ============================================
    Route::middleware('permission:manage-admin')->prefix('knowledge-base')->name('knowledge-base.')->group(function () {
        Route::get('/', [KnowledgeBaseController::class, 'index'])->name('index');
        Route::post('/', [KnowledgeBaseController::class, 'store'])->name('store');
        Route::post('/sync', [KnowledgeBaseController::class, 'sync'])->name('sync');
        Route::delete('/{document}', [KnowledgeBaseController::class, 'destroy'])->name('destroy');
    });

    // ============================================
    // PRODUCT KNOWLEDGE BASE (AI / RAG) — Admin only
    // ============================================
    Route::middleware('permission:manage-admin')->prefix('product-knowledge')->name('product-knowledge.')->group(function () {
        Route::get('/', [ProductKnowledgeController::class, 'index'])->name('index');
        Route::post('/import', [ProductKnowledgeController::class, 'import'])->name('import');
        Route::delete('/products/bulk', [ProductKnowledgeController::class, 'bulkDestroy'])->name('bulk-destroy');
        Route::get('/products/{product}', [ProductKnowledgeController::class, 'show'])->name('show');
        Route::patch('/products/{product}', [ProductKnowledgeController::class, 'update'])->name('update');
        Route::patch('/products/{product}/publish', [ProductKnowledgeController::class, 'publish'])->name('publish');
        Route::delete('/sources/{source}', [ProductKnowledgeController::class, 'destroySource'])->name('sources.destroy');
        Route::patch('/products/{product}/reject', [ProductKnowledgeController::class, 'reject'])->name('reject');
        Route::post('/sources/{source}/refetch', [ProductKnowledgeController::class, 'refetch'])->name('refetch');
    });

    // ============================================
    // SALES — manage
    // ============================================
    Route::middleware('permission:manage-sales|manage-inside-sales')->group(function () {
        Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
        Route::patch('/customers/{customer}/archive', [CustomerController::class, 'archive'])->name('customers.archive');
        Route::patch('/customers/{customer}/unarchive', [CustomerController::class, 'unarchive'])->name('customers.unarchive');

        Route::get('/customers/{customer}/contacts/create', [CustomerContactController::class, 'create'])->name('customer-contacts.create');
        Route::post('/customers/{customer}/contacts', [CustomerContactController::class, 'store'])->name('customer-contacts.store');
        Route::get('/customer-contacts/{customerContact}/edit', [CustomerContactController::class, 'edit'])->name('customer-contacts.edit');
        Route::put('/customer-contacts/{customerContact}', [CustomerContactController::class, 'update'])->name('customer-contacts.update');
        Route::delete('/customer-contacts/{customerContact}', [CustomerContactController::class, 'destroy'])->name('customer-contacts.destroy');
        Route::patch('/customer-contacts/{customerContact}/primary', [CustomerContactController::class, 'togglePrimary'])->name('customer-contacts.primary');
    });

    // Upload file langsung ke customer (boleh tanpa project).
    // Izin rinci dicek di controller: teknisi ATAU pengedit customer.
    Route::middleware('permission:manage-technician|manage-sales|manage-admin')->group(function () {
        Route::post('/customers/{customer}/documents', [ProjectDocumentController::class, 'storeForCustomer'])->name('customer-documents.store');
    });

    Route::middleware('permission:view-sales|manage-sales|view-customer')->group(function () {
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        Route::get('/customers/{customer}/timeline', [CustomerController::class, 'timeline'])->name('customers.timeline');
        Route::get('/customers/{customer}/npwp', [CustomerController::class, 'downloadNpwp'])->name('customers.npwp');
    });

    // Document Center lintas modul. Semua role punya view-customer, tetapi
    // isi hasil dibatasi per sumber sesuai izin endpoint aslinya.
    Route::middleware('permission:view-customer')->group(function () {
        Route::get('/documents', [DocumentCenterController::class, 'index'])->name('documents.index');

        // Ubah label kategori (metadata) — tetap dijaga policy update dokumen.
        Route::patch('/documents/{document}/category', [DocumentCenterController::class, 'updateCategory'])
            ->name('documents.update-category');

        // Ubah jenis dokumen (general/invoice/PO) — menentukan batas akses,
        // jadi hanya manage-admin.
        Route::patch('/documents/{document}/type', [DocumentCenterController::class, 'updateType'])
            ->middleware('permission:manage-admin')
            ->name('documents.update-type');
    });

    // ============================================
    // SALES — Meeting (dipisah dari Follow Up)
    // ============================================
    Route::middleware('permission:manage-sales|manage-inside-sales')->prefix('sales')->name('sales.')->group(function () {
        Route::get('meetings/create', [SalesMeetingController::class, 'create'])->name('meetings.create');
        Route::post('meetings', [SalesMeetingController::class, 'store'])->name('meetings.store');
        Route::get('meetings/{followUp}/report', [SalesMeetingController::class, 'report'])->name('meetings.report');
        Route::post('meetings/{followUp}/report', [SalesMeetingController::class, 'reportStore'])->name('meetings.report.store');
    });

    Route::middleware('permission:view-sales|manage-sales|manage-sales-leads')->prefix('sales')->name('sales.')->group(function () {
        Route::get('meetings', [SalesMeetingController::class, 'index'])->name('meetings.index');
        Route::get('meetings/{followUp}', [SalesMeetingController::class, 'show'])->name('meetings.show');
    });

    // ============================================
    // SALES — Follow Up
    // ============================================
    Route::middleware('permission:manage-sales')->prefix('sales')->name('sales.')->group(function () {
        Route::resource('follow-ups', FollowUpController::class)->except(['show']);
        Route::get('follow-ups/{followUp}', [FollowUpController::class, 'show'])->name('follow-ups.show');

        Route::resource('pocs', PocController::class)->except(['show']);
        Route::get('pocs/{poc}', [PocController::class, 'show'])->name('pocs.show');
        Route::post('follow-ups/{followUp}/complete', [FollowUpController::class, 'complete'])->name('follow-ups.complete');
        Route::post('follow-ups/{followUp}/reopen', [FollowUpController::class, 'reopen'])->name('follow-ups.reopen');
        Route::post('follow-ups/{followUp}/snooze', [FollowUpController::class, 'snooze'])->name('follow-ups.snooze');

        // Follow Up create with optional pre-selected customer
        Route::get('follow-ups/create/{customer?}', [FollowUpController::class, 'create'])->name('follow-ups.create-with-customer');
    });

    // ============================================
    // SALES FLOW — Jadwal Sales, Technical Request, Proposal
    // Tulis: sales & inside-sales. Aksi teknisi di blok manage-technician.
    // ============================================
    Route::middleware('permission:manage-sales|manage-inside-sales')->prefix('sales')->name('sales.')->group(function () {
        Route::get('schedules/create', [SalesScheduleController::class, 'create'])->name('schedules.create');
        Route::post('schedules', [SalesScheduleController::class, 'store'])->name('schedules.store');
        Route::get('schedules/{schedule}/edit', [SalesScheduleController::class, 'edit'])->name('schedules.edit');
        Route::put('schedules/{schedule}', [SalesScheduleController::class, 'update'])->name('schedules.update');
        Route::post('schedules/{schedule}/complete', [SalesScheduleController::class, 'complete'])->name('schedules.complete');
        Route::post('schedules/{schedule}/cancel', [SalesScheduleController::class, 'cancel'])->name('schedules.cancel');

        Route::get('technical-requests/create', [TechnicalRequestController::class, 'create'])->name('technical-requests.create');
        Route::post('technical-requests', [TechnicalRequestController::class, 'store'])->name('technical-requests.store');
        Route::post('technical-requests/{technicalRequest}/cancel', [TechnicalRequestController::class, 'cancel'])->name('technical-requests.cancel');

        Route::get('proposals/{proposal}/edit', [ProposalController::class, 'edit'])->name('proposals.edit');
        Route::put('proposals/{proposal}', [ProposalController::class, 'update'])->name('proposals.update');
        Route::post('proposals/{proposal}/ready', [ProposalController::class, 'markReady'])->name('proposals.ready');
        Route::post('proposals/{proposal}/send', [ProposalController::class, 'send'])->name('proposals.send');
        Route::post('proposals/{proposal}/send-email', [ProposalController::class, 'sendEmail'])->name('proposals.send-email');
        Route::post('proposals/{proposal}/sent-via/{channel}', [ProposalController::class, 'markSentVia'])->name('proposals.sent-via');
        Route::post('proposals/{proposal}/viewed', [ProposalController::class, 'markViewed'])->name('proposals.viewed');
        Route::post('proposals/{proposal}/revise', [ProposalController::class, 'revise'])->name('proposals.revise');
        Route::post('proposals/{proposal}/new-revision', [ProposalController::class, 'newRevision'])->name('proposals.new-revision');
        Route::post('proposals/{proposal}/clone', [ProposalController::class, 'cloneQuotation'])->name('proposals.clone');
        Route::post('proposals/{proposal}/respond', [ProposalController::class, 'respond'])->name('proposals.respond');
        Route::post('proposals/{proposal}/cancel', [ProposalController::class, 'cancel'])->name('proposals.cancel');
        Route::post('proposals/{proposal}/submit-technical', [ProposalController::class, 'submitTechnical'])->name('proposals.submit-technical');
        Route::post('proposals/{proposal}/po', [ProposalController::class, 'uploadPo'])->name('proposals.upload-po');
        Route::get('proposals/{proposal}/email-draft', [ProposalController::class, 'emailDraft'])->name('proposals.email-draft');
    });

    // Draf quotation: Sales lapangan, Inside Sales lewat task, dan Management
    // sebagai jalur darurat. Sales dapat membuat quotation dari lead miliknya
    // sendiri; penjagaan kepemilikan tetap lewat LeadPolicy/ProposalPolicy.
    Route::middleware('permission:manage-inside-sales|manage-sales|manage-sales-leads')->prefix('sales')->name('sales.')->group(function () {
        Route::get('proposals/create', [ProposalController::class, 'create'])->name('proposals.create');
        Route::post('proposals', [ProposalController::class, 'store'])->name('proposals.store');
    });

    // Konversi quotation accepted menjadi Project: hanya Sales pemilik
    // quotation dan Lead Engineer. Admin/Management/CEO read-only.
    Route::post('sales/proposals/{proposal}/convert', [ProposalController::class, 'convertToProject'])->name('sales.proposals.convert');

    Route::middleware('permission:manage-technician|manage-admin')->prefix('sales')->name('sales.')->group(function () {
        Route::post('proposals/{proposal}/return-technical', [ProposalController::class, 'returnTechnical'])->name('proposals.return-technical');
        Route::post('proposals/{proposal}/complete-technical', [ProposalController::class, 'completeTechnical'])->name('proposals.complete-technical');
    });

    // Price Request dipakai bersama sales + teknisi (satu tabel, terhubung):
    // form & file sama persis, teknisi juga bisa membuat.
    Route::middleware('permission:manage-sales|manage-inside-sales|manage-technician')->prefix('sales')->name('sales.')->group(function () {
        Route::get('price-requests/create', [PriceRequestController::class, 'create'])->name('price-requests.create');
        Route::post('price-requests', [PriceRequestController::class, 'store'])->name('price-requests.store');
        Route::post('price-requests/{priceRequest}/cancel', [PriceRequestController::class, 'cancel'])->name('price-requests.cancel');
    });

    Route::middleware('permission:manage-sales|manage-inside-sales|manage-sales-leads')->prefix('sales')->name('sales.')->group(function () {
        Route::post('price-requests/{priceRequest}/accept', [PriceRequestController::class, 'acceptReply'])->name('price-requests.accept');
        Route::post('price-requests/{priceRequest}/revision', [PriceRequestController::class, 'requestRevision'])->name('price-requests.revision');
    });

    // ============================================
    // ESTIMATOR — permintaan harga modal produk (terpisah dari Price Request instalasi)
    // ============================================
    Route::middleware('permission:manage-sales|manage-sales-leads|manage-inside-sales')
        ->prefix('estimator')->name('estimator.')
        ->group(function () {
            Route::get('requests/create', [EstimatorRequestController::class, 'create'])->name('requests.create');
            Route::post('requests', [EstimatorRequestController::class, 'store'])->name('requests.store');
        });

    Route::middleware('permission:manage-sales|view-sales|manage-sales-leads|manage-price-requests|manage-admin')
        ->prefix('estimator')->name('estimator.')
        ->group(function () {
            Route::get('/', [EstimatorRequestController::class, 'index'])->name('dashboard');
            Route::get('requests', [EstimatorRequestController::class, 'index'])->name('requests.index');
            Route::get('price-history', [EstimatorRequestController::class, 'priceHistory'])->name('price-history');
            Route::get('suppliers', [EstimatorRequestController::class, 'suppliers'])->name('suppliers');
            Route::get('requests/export-excel', [EstimatorRequestController::class, 'exportExcel'])->name('requests.export-excel');
            Route::get('requests/{estimatorRequest}', [EstimatorRequestController::class, 'show'])->name('requests.show');
            Route::get('requests/{estimatorRequest}/attachment', [EstimatorRequestController::class, 'downloadAttachment'])->name('requests.attachment');
        });

    Route::middleware('permission:manage-price-requests')
        ->prefix('estimator')->name('estimator.')
        ->group(function () {
            Route::post('requests/{estimatorRequest}/answer', [EstimatorRequestController::class, 'answer'])->name('requests.answer');
        });

    // Estimator mengelola master supplier sendiri (tambah/ubah/nonaktifkan)
    // tanpa menunggu Admin. Modul procurement supplier tetap di menu Admin.
    Route::middleware('permission:manage-suppliers|manage-admin')
        ->prefix('estimator')->name('estimator.')
        ->group(function () {
            Route::get('suppliers/create', [EstimatorSupplierController::class, 'create'])->name('suppliers.create');
            Route::post('suppliers', [EstimatorSupplierController::class, 'store'])->name('suppliers.store');
            Route::get('suppliers/{supplier}/edit', [EstimatorSupplierController::class, 'edit'])->name('suppliers.edit');
            Route::put('suppliers/{supplier}', [EstimatorSupplierController::class, 'update'])->name('suppliers.update');
            Route::delete('suppliers/{supplier}', [EstimatorSupplierController::class, 'destroy'])->name('suppliers.destroy');
        });

    Route::middleware('permission:manage-sales|manage-sales-leads')
        ->prefix('estimator')->name('estimator.')
        ->group(function () {
            Route::post('requests/{estimatorRequest}/accept', [EstimatorRequestController::class, 'accept'])->name('requests.accept');
            Route::post('requests/{estimatorRequest}/revision', [EstimatorRequestController::class, 'revision'])->name('requests.revision');
            Route::post('requests/{estimatorRequest}/cancel', [EstimatorRequestController::class, 'cancel'])->name('requests.cancel');
            Route::post('requests/{estimatorRequest}/restore', [EstimatorRequestController::class, 'restore'])->name('requests.restore');
        });

    // ============================================
    // MASTER PRODUK (katalog BOQ proposal)
    // ============================================
    Route::middleware('permission:manage-sales|manage-admin|manage-products')->group(function () {
        Route::get('products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('products', [ProductController::class, 'store'])->name('products.store');
        Route::get('products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    });

    // Update harga modal langsung dari Pricelist (Estimator/Purchasing).
    Route::middleware('permission:manage-price-requests|manage-admin')->group(function () {
        Route::get('products/bulk-price', [ProductController::class, 'bulkPriceEdit'])
            ->name('products.bulk-price');
        Route::post('products/bulk-price', [ProductController::class, 'bulkPriceUpdate'])
            ->name('products.bulk-price.update');
        Route::get('products/{product}/price', [ProductController::class, 'editPrice'])->name('products.price.edit');
        Route::post('products/{product}/price', [ProductController::class, 'updatePrice'])->name('products.price.update');
    });

    Route::middleware('permission:view-sales|manage-sales|view-admin|manage-admin|view-products')->group(function () {
        Route::get('products', [ProductController::class, 'index'])->name('products.index');
        Route::get('products/picker', [ProductController::class, 'picker'])->name('products.picker');
        Route::get('products/{product}/cost-logs', [ProductController::class, 'costLogs'])
            ->middleware('permission:manage-inside-sales|manage-sales|manage-admin|manage-sales-leads|view-customer-finance')
            ->name('products.cost-logs');
    });

    Route::middleware('permission:view-sales|manage-sales|manage-inside-sales|manage-technician')->prefix('sales')->name('sales.')->group(function () {
        Route::get('requests', [SalesRequestHubController::class, 'index'])->name('requests.index');
        Route::get('schedules', [SalesScheduleController::class, 'index'])->name('schedules.index');
        Route::get('schedules/api', [SalesScheduleController::class, 'getSchedulesApi'])->name('schedules.api');
        Route::get('schedules/{schedule}', [SalesScheduleController::class, 'show'])->name('schedules.show');
        Route::get('technical-requests/{technicalRequest}', [TechnicalRequestController::class, 'show'])->name('technical-requests.show');
        Route::get('technical-requests/{technicalRequest}/attachment', [TechnicalRequestController::class, 'downloadAttachment'])->name('technical-requests.attachment');
        Route::get('technical-requests/{technicalRequest}/attachment/preview', [TechnicalRequestController::class, 'previewAttachment'])->name('technical-requests.attachment.preview');
        Route::get('technical-requests/{technicalRequest}/progress/{progressFile}', [TechnicalRequestController::class, 'downloadProgressFile'])->name('technical-requests.progress-file');
        Route::get('technical-requests/{technicalRequest}/progress/{progressFile}/preview', [TechnicalRequestController::class, 'previewProgressFile'])->name('technical-requests.progress-file.preview');
        Route::get('installations/{instalasi}', [InstalasiController::class, 'show'])->name('installations.show');
        Route::get('installations/{instalasi}/report', [InstalasiController::class, 'viewReport'])->name('installations.report.view');
        Route::get('installations/{instalasi}/report/download', [InstalasiController::class, 'downloadReport'])->name('installations.report.download');
        Route::get('price-requests', [PriceRequestController::class, 'index'])->name('price-requests.index');
        Route::get('price-requests/export-excel', [PriceRequestController::class, 'exportExcel'])->name('price-requests.export-excel');
        Route::get('price-requests/{priceRequest}', [PriceRequestController::class, 'show'])->name('price-requests.show');
        Route::get('price-requests/{priceRequest}/quotation', [PriceRequestController::class, 'downloadQuotation'])->name('price-requests.quotation');
        Route::get('price-requests/{priceRequest}/quotation/preview', [PriceRequestController::class, 'previewQuotation'])->name('price-requests.quotation.preview');
        Route::get('price-requests/{priceRequest}/reply', [PriceRequestController::class, 'downloadReply'])->name('price-requests.reply');
        Route::get('price-requests/{priceRequest}/reply/preview', [PriceRequestController::class, 'previewReply'])->name('price-requests.reply.preview');
        Route::get('price-requests/{priceRequest}/replies/{reply}', [PriceRequestController::class, 'downloadReplyVersion'])->name('price-requests.replies.download');
        Route::get('price-requests/{priceRequest}/replies/{reply}/preview', [PriceRequestController::class, 'previewReplyVersion'])->name('price-requests.replies.preview');
        Route::get('proposals', [ProposalController::class, 'index'])->name('proposals.index');
        Route::get('proposals/{proposal}', [ProposalController::class, 'show'])->name('proposals.show');
        Route::get('proposals/{proposal}/preview', [ProposalController::class, 'preview'])->name('proposals.preview');
        Route::get('proposals/{proposal}/pdf', [ProposalController::class, 'downloadPdf'])->name('proposals.pdf');
        Route::get('proposals/{proposal}/attachments/{attachment}', [ProposalController::class, 'downloadAttachment'])->name('proposals.attachments.download');
        Route::get('proposals/{proposal}/attachments/{attachment}/preview', [ProposalController::class, 'previewAttachment'])->name('proposals.attachments.preview');
        Route::get('proposals/{proposal}/po', [ProposalController::class, 'downloadPo'])->name('proposals.download-po');
        Route::get('invoices/{invoice}', [SalesFinanceController::class, 'show'])->name('invoices.show');
    });

    Route::middleware('permission:manage-technician')->prefix('sales')->name('sales.')->group(function () {
        Route::post('technical-requests/{technicalRequest}/review', [TechnicalRequestController::class, 'review'])->name('technical-requests.review');
        Route::post('technical-requests/{technicalRequest}/assign', [TechnicalRequestController::class, 'assign'])->name('technical-requests.assign');
        Route::post('technical-requests/{technicalRequest}/progress', [TechnicalRequestController::class, 'progress'])->name('technical-requests.progress');
        Route::post('technical-requests/{technicalRequest}/result', [TechnicalRequestController::class, 'result'])->name('technical-requests.result');
        Route::patch('technical-requests/{technicalRequest}/notes/{note}', [TechnicalRequestController::class, 'updateNote'])->name('technical-requests.notes.update');
        Route::delete('technical-requests/{technicalRequest}/notes/{note}', [TechnicalRequestController::class, 'destroyNote'])->name('technical-requests.notes.destroy');
        Route::post('technical-requests/{technicalRequest}/complete', [TechnicalRequestController::class, 'complete'])->name('technical-requests.complete');

        Route::post('price-requests/{priceRequest}/take', [PriceRequestController::class, 'take'])->name('price-requests.take');
        Route::post('price-requests/{priceRequest}/reject', [PriceRequestController::class, 'reject'])->name('price-requests.reject');
        Route::post('price-requests/{priceRequest}/review', [PriceRequestController::class, 'review'])->name('price-requests.review');
        Route::post('price-requests/{priceRequest}/assign', [PriceRequestController::class, 'assign'])->name('price-requests.assign');
        Route::post('price-requests/{priceRequest}/reply', [PriceRequestController::class, 'reply'])->name('price-requests.reply.store');
    });

    Route::middleware('permission:view-sales|manage-sales')->prefix('sales')->name('sales.')->group(function () {
        Route::get('follow-ups', [FollowUpController::class, 'index'])->name('follow-ups.index');
        Route::get('pocs', [PocController::class, 'index'])->name('pocs.index');
    });

    // Membuat project: Sales (setelah PO verified) atau Lead Engineer (draft).
    // Ubah/hapus project tetap teknisi/management lewat ProjectPolicy.
    Route::middleware('permission:manage-technician|manage-sales|manage-sales-leads')->group(function () {
        Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
        Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
        Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
        Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
        Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
    });

    // ============================================
    // TEKNISI — manage
    // ============================================
    Route::middleware('permission:manage-technician')->group(function () {
        Route::get('/projects/{project}/supports/create', [ProjectSupportController::class, 'create'])->name('project-supports.create');
        Route::post('/projects/{project}/supports', [ProjectSupportController::class, 'store'])->name('project-supports.store');
        Route::delete('/project-supports/{projectSupport}', [ProjectSupportController::class, 'destroy'])->name('project-supports.destroy');

        Route::get('/projects/{project}/tasks/create', [ProjectTaskController::class, 'create'])->name('project-tasks.create');
        Route::post('/projects/{project}/tasks', [ProjectTaskController::class, 'store'])->name('project-tasks.store');
        Route::delete('/project-tasks/{projectTask}', [ProjectTaskController::class, 'destroy'])->name('project-tasks.destroy');
    });

    // Mutasi dokumen: teknisi, sales, dan management. Izin rinci per dokumen
    // tetap dicek policy di controller (sales hanya dokumen umum PT-nya,
    // dokumen proyek tetap khusus teknisi/management).
    Route::middleware('permission:manage-technician|manage-sales|manage-sales-leads')->group(function () {
        Route::delete('/project-documents/{document}', [ProjectDocumentController::class, 'destroy'])->name('project-documents.destroy');
        Route::patch('/project-documents/{document}/rename', [ProjectDocumentController::class, 'rename'])->name('project-documents.rename');
        Route::patch('/project-documents/{document}', [ProjectDocumentController::class, 'update'])->name('project-documents.update');
        Route::post('/project-documents/{document}/archive', [ProjectDocumentController::class, 'archive'])->name('project-documents.archive');
        Route::post('/project-documents/{document}/restore', [ProjectDocumentController::class, 'restore'])->withTrashed()->name('project-documents.restore');
        Route::post('/project-documents/{document}/version', [ProjectDocumentController::class, 'storeVersion'])->name('project-documents.store-version');
        Route::get('/project-documents/{document}/versions', [ProjectDocumentController::class, 'versionHistory'])->name('project-documents.version-history');
    });

    // Arsip dokumen customer-level — read-only untuk divisi yang boleh
    // melihat halaman dokumen proyek.
    Route::middleware('permission:view-technician|manage-technician|view-sales|manage-sales|manage-sales-leads')->group(function () {
        Route::get('/customers/{customer}/documents/archive', [ProjectDocumentController::class, 'archiveIndex'])->name('customer-documents.archive');
    });

    // Upload dokumen proyek: teknisi, atau sales (khusus kategori Survey
    // awal — dicek di controller). Rename/hapus tetap khusus teknisi.
    Route::middleware('permission:manage-technician|manage-sales')->group(function () {
        Route::post('/projects/{project}/documents', [ProjectDocumentController::class, 'store'])->name('project-documents.store');
    });

    Route::middleware('permission:view-technician|manage-technician|view-sales|manage-sales|view-admin|manage-admin')->group(function () {
        Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
        Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
        Route::get('/projects/{project}/documents', [ProjectDocumentController::class, 'index'])->name('project-documents.index');
        Route::get('/project-documents/{document}/download', [ProjectDocumentController::class, 'download'])->withTrashed()->name('project-documents.download');
        Route::get('/project-documents/{document}/preview', [ProjectDocumentController::class, 'preview'])->withTrashed()->name('project-documents.preview');
    });

    // ============================================
    // TEKNISI — Kalender & Jadwal (Google Calendar)
    // ============================================
    Route::middleware('permission:view-technician|manage-technician')->prefix('teknisi')->name('teknisi.')->group(function () {
        Route::get('/dashboard', [TechnicianDashboardController::class, 'index'])->name('dashboard');
        Route::get('/kalender/events', [TechnicianScheduleController::class, 'events'])->name('kalender.events');
        Route::get('/schedules/api', [TechnicianScheduleController::class, 'getSchedulesApi'])->name('schedules.api');
        Route::get('/jadwal', [TechnicianScheduleController::class, 'jadwal'])->name('jadwal');
    });

    Route::middleware('permission:manage-technician')->prefix('teknisi')->name('teknisi.')->group(function () {
        Route::post('/schedules', [TechnicianScheduleController::class, 'store'])->name('schedules.store');
        Route::put('/schedules/{schedule}', [TechnicianScheduleController::class, 'update'])->name('schedules.update');
        Route::delete('/schedules/{schedule}', [TechnicianScheduleController::class, 'destroy'])->name('schedules.destroy');
    });

    // ============================================
    // TEKNISI — Technical Workflow (Survey, Sizing, Request Harga, Instalasi, Document)
    // ============================================
    Route::middleware('permission:view-technician|manage-technician')->prefix('teknisi')->name('teknisi.')->group(function () {
        // Papan kerja engineer: satu daftar untuk semua pekerjaan lapangan.
        Route::get('/work', [EngineerWorkController::class, 'index'])->name('work.index');
        // Inbox permintaan masuk dari sales (Request Harga + Request Tim Engineer).
        Route::get('/requests', [TeknisiRequestController::class, 'index'])->name('requests.index');
        // Tugas Saya: hanya request yang ditugaskan ke teknisi yang login.
        Route::get('/tugas-saya', [TechnicianTaskController::class, 'index'])->name('tasks.index');
        Route::get('/tugas-saya/{technicalRequest}', [TechnicianTaskController::class, 'show'])->name('tasks.show');
        // Field Work: satu daftar untuk Instalasi + Survey, terlihat semua role teknisi.
        Route::get('/field-work', [FieldWorkController::class, 'index'])->name('field-work.index');
        // Detail request dalam konteks Teknisi: notifikasi sales→teknisi mendarat
        // di menu Teknisi (sidebar Teknisi aktif), bukan di menu Sales.
        Route::get('/price-requests/{priceRequest}', [PriceRequestController::class, 'show'])->name('price-requests.show');
        Route::get('/technical-requests/{technicalRequest}', [TechnicalRequestController::class, 'show'])->name('technical-requests.show');
        Route::get('/technical-requests/{technicalRequest}/attachment', [TechnicalRequestController::class, 'downloadAttachment'])->name('technical-requests.attachment');
        Route::get('/technical-requests/{technicalRequest}/attachment/preview', [TechnicalRequestController::class, 'previewAttachment'])->name('technical-requests.attachment.preview');
        Route::get('/technical-requests/{technicalRequest}/progress/{progressFile}', [TechnicalRequestController::class, 'downloadProgressFile'])->name('technical-requests.progress-file');
        Route::get('/technical-requests/{technicalRequest}/progress/{progressFile}/preview', [TechnicalRequestController::class, 'previewProgressFile'])->name('technical-requests.progress-file.preview');
        Route::get('/surveys/create', [SurveyController::class, 'create'])->name('surveys.create');
        Route::get('/sizing-projects', [SizingProjectController::class, 'index'])->name('sizing-projects.index');
        Route::get('/sizing-projects/create', [SizingProjectController::class, 'create'])->name('sizing-projects.create');
        Route::get('/sizing-projects/simulasi', [SizingProjectController::class, 'simulation'])->name('sizing-projects.simulasi');
        Route::get('/sizing-projects/vicon', [SizingProjectController::class, 'vicon'])->name('sizing-projects.vicon');
        Route::post('/sizing-projects/vicon/preview', [SizingProjectController::class, 'viconPreview'])->name('sizing-projects.vicon.preview');
        Route::get('/sizing-projects/{sizingProject}', [SizingProjectController::class, 'show'])->name('sizing-projects.show');
        Route::get('/request-hargas', [RequestHargaController::class, 'index'])->name('request-hargas.index');
        Route::get('/request-hargas/create', [RequestHargaController::class, 'create'])->name('request-hargas.create');
        Route::get('/request-hargas/{requestHarga}', [RequestHargaController::class, 'show'])->name('request-hargas.show');
        Route::get('/instalasis', [InstalasiController::class, 'index'])->name('instalasis.index');
        Route::get('/instalasis/create', [InstalasiController::class, 'create'])->name('instalasis.create');
        Route::get('/instalasis/{instalasi}', [InstalasiController::class, 'show'])->name('instalasis.show');
        Route::get('/instalasis/{instalasi}/report', [InstalasiController::class, 'viewReport'])->name('instalasis.report.view');
        Route::get('/instalasis/{instalasi}/report/download', [InstalasiController::class, 'downloadReport'])->name('instalasis.report.download');
        Route::get('/documents', [DocumentRepositoryController::class, 'index'])->name('documents.index');
    });

    // Baca Survey dibuka untuk Sales (dan sales-pt) yang memegang project tsb
    // (read-only; kepemilikan dijaga di controller). Tulis tetap manage-technician.
    Route::middleware('permission:view-technician|manage-technician|view-sales')->prefix('teknisi')->name('teknisi.')->group(function () {
        Route::get('/surveys', [SurveyController::class, 'index'])->name('surveys.index');
        Route::get('/surveys/{survey}', [SurveyController::class, 'show'])->name('surveys.show');
        Route::get('/surveys/{survey}/report', [SurveyController::class, 'viewReport'])->name('surveys.report.view');
        Route::get('/surveys/{survey}/report/download', [SurveyController::class, 'downloadReport'])->name('surveys.report.download');
    });

    // Hasil pekerjaan lintas role (read-only): survey + instalasi.
    Route::middleware('permission:view-technician|manage-technician|view-sales|view-admin|manage-admin')
        ->prefix('teknisi')->name('teknisi.')
        ->group(function () {
            Route::get('/work-results', [WorkResultController::class, 'index'])->name('work-results.index');
        });

    Route::middleware('permission:manage-technician')->prefix('teknisi')->name('teknisi.')->group(function () {
        Route::post('/surveys', [SurveyController::class, 'store'])->name('surveys.store');
        Route::post('/surveys/{survey}/report', [SurveyController::class, 'uploadReport'])->name('surveys.report.upload');
        Route::put('/surveys/{survey}', [SurveyController::class, 'update'])->name('surveys.update');
        Route::delete('/surveys/{survey}', [SurveyController::class, 'destroy'])->name('surveys.destroy');
        Route::get('/surveys/{survey}/edit', [SurveyController::class, 'edit'])->name('surveys.edit');
        Route::post('/sizing-projects', [SizingProjectController::class, 'store'])->name('sizing-projects.store');
        Route::post('/sizing-projects/simulasi', [SizingProjectController::class, 'storeSimulation'])->name('sizing-projects.simulasi.store');
        Route::post('/sizing-projects/vicon', [SizingProjectController::class, 'storeVicon'])->name('sizing-projects.vicon.store');
        Route::put('/sizing-projects/{sizingProject}', [SizingProjectController::class, 'update'])->name('sizing-projects.update');
        Route::delete('/sizing-projects/{sizingProject}', [SizingProjectController::class, 'destroy'])->name('sizing-projects.destroy');
        Route::get('/sizing-projects/{sizingProject}/edit', [SizingProjectController::class, 'edit'])->name('sizing-projects.edit');
        Route::post('/request-hargas', [RequestHargaController::class, 'store'])->name('request-hargas.store');
        Route::put('/request-hargas/{requestHarga}', [RequestHargaController::class, 'update'])->name('request-hargas.update');
        Route::delete('/request-hargas/{requestHarga}', [RequestHargaController::class, 'destroy'])->name('request-hargas.destroy');
        Route::get('/request-hargas/{requestHarga}/edit', [RequestHargaController::class, 'edit'])->name('request-hargas.edit');
        Route::post('/instalasis', [InstalasiController::class, 'store'])->name('instalasis.store');
        Route::put('/instalasis/{instalasi}', [InstalasiController::class, 'update'])->name('instalasis.update');
        Route::delete('/instalasis/{instalasi}', [InstalasiController::class, 'destroy'])->name('instalasis.destroy');
        Route::get('/instalasis/{instalasi}/edit', [InstalasiController::class, 'edit'])->name('instalasis.edit');
    });

    // BAST instalasi (project & non-project) — hanya Admin yang mengunggah file.
    Route::middleware('permission:manage-admin')->prefix('teknisi')->name('teknisi.')->group(function () {
        Route::put('/instalasis/{instalasi}/bast', [InstalasiController::class, 'updateBast'])->name('instalasis.bast');
    });

    // ============================================
    // ADMIN — Trash
    // ============================================
    // Modul Trash: gate view-trash, kepemilikan dijaga Policy di backend.
    Route::middleware('permission:view-trash')->group(function () {
        Route::get('/trash', [TrashController::class, 'index'])->name('trash.index');
        Route::patch('/trash/customers/{id}/restore', [TrashController::class, 'restoreCustomer'])->name('trash.restore-customer');
        Route::patch('/trash/projects/{id}/restore', [TrashController::class, 'restoreProject'])->name('trash.restore-project');
        Route::patch('/trash/documents/{id}/restore', [TrashController::class, 'restoreDocument'])->name('trash.restore-document');
        Route::delete('/trash/customers/{id}/delete', [TrashController::class, 'destroyCustomer'])->name('trash.destroy-customer');
        Route::delete('/trash/projects/{id}/delete', [TrashController::class, 'destroyProject'])->name('trash.destroy-project');
        Route::delete('/trash/documents/{id}/delete', [TrashController::class, 'destroyDocument'])->name('trash.destroy-document');
        Route::delete('/trash/clear', [TrashController::class, 'clear'])->name('trash.clear');
    });

    // ============================================
    // ADMIN — Invoice, PO, Payment
    // ============================================
    Route::middleware('permission:manage-admin')->prefix('admin')->name('admin.')->group(function () {
        // Invoice — nomor dibuat otomatis; file opsional ikut ke tab Documents customer.
        Route::get('/invoices/create', [AdminController::class, 'invoicesCreate'])->name('invoices.create');
        Route::post('/invoices', [AdminController::class, 'invoicesStore'])->name('invoices.store');
        Route::get('/invoices/{invoice}/edit', [AdminController::class, 'invoicesEdit'])->name('invoices.edit');
        Route::put('/invoices/{invoice}', [AdminController::class, 'invoicesUpdate'])->name('invoices.update');
        Route::delete('/invoices/{invoice}', [AdminController::class, 'invoicesDestroy'])->name('invoices.destroy');

        // PO — nomor dibuat otomatis; file opsional ikut ke tab Documents customer.
        Route::get('/pos/create', [AdminController::class, 'posCreate'])->name('pos.create');
        Route::post('/pos', [AdminController::class, 'posStore'])->name('pos.store');
        Route::get('/pos/{purchaseOrder}/edit', [AdminController::class, 'posEdit'])->name('pos.edit');
        Route::put('/pos/{purchaseOrder}', [AdminController::class, 'posUpdate'])->name('pos.update');
        Route::delete('/pos/{purchaseOrder}', [AdminController::class, 'posDestroy'])->name('pos.destroy');

        // Payment — boleh dicicil; status invoice mengikuti total pembayaran.
        // Bukti transfer memuat nomor rekening — hanya manage-admin (bukan view-only).
        Route::get('/payments/create', [AdminController::class, 'paymentsCreate'])->name('payments.create');
        Route::post('/payments', [AdminController::class, 'paymentsStore'])->name('payments.store');
        Route::delete('/payments/{payment}', [AdminController::class, 'paymentsDestroy'])->name('payments.destroy');

        // Master pemasok pengadaan (BUKAN partners/marketing).
        Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');

        // Supplier PO (pesanan 3DY ke pemasok) — TERPISAH dari customer PO.
        // /create didaftarkan sebelum /{supplierPurchaseOrder} agar tidak tertukar.
        Route::get('/supplier-pos/create', [SupplierPurchaseOrderController::class, 'create'])->name('supplier-pos.create');
        Route::post('/supplier-pos', [SupplierPurchaseOrderController::class, 'store'])->name('supplier-pos.store');
        Route::post('/supplier-pos/{supplierPurchaseOrder}/issue', [SupplierPurchaseOrderController::class, 'issue'])->name('supplier-pos.issue');
        Route::post('/supplier-pos/{supplierPurchaseOrder}/cancel', [SupplierPurchaseOrderController::class, 'cancel'])->name('supplier-pos.cancel');

        // Tahap 3 — Terima Barang dari Supplier & Surat Jalan ke pelanggan.
        Route::get('/goods-receipts/create', [GoodsReceiptController::class, 'create'])->name('goods-receipts.create');
        Route::post('/goods-receipts', [GoodsReceiptController::class, 'store'])->name('goods-receipts.store');
        Route::post('/goods-receipts/{goodsReceipt}/verify', [GoodsReceiptController::class, 'verify'])->name('goods-receipts.verify');
        Route::get('/goods-deliveries/create', [GoodsDeliveryController::class, 'create'])->name('goods-deliveries.create');
        Route::post('/goods-deliveries', [GoodsDeliveryController::class, 'store'])->name('goods-deliveries.store');
        Route::post('/goods-deliveries/{goodsDelivery}/status', [GoodsDeliveryController::class, 'updateStatus'])->name('goods-deliveries.status');

        // Tahap 4 — Invoice Supplier (AP) & pembayaran ke supplier.
        Route::get('/supplier-invoices/create', [SupplierInvoiceController::class, 'create'])->name('supplier-invoices.create');
        Route::post('/supplier-invoices', [SupplierInvoiceController::class, 'store'])->name('supplier-invoices.store');
        Route::post('/supplier-invoices/{supplierInvoice}/cancel', [SupplierInvoiceController::class, 'cancel'])->name('supplier-invoices.cancel');
        Route::post('/supplier-invoices/{supplierInvoice}/payments', [SupplierPaymentController::class, 'store'])->name('supplier-invoices.payments.store');
        Route::delete('/supplier-payments/{supplierPayment}', [SupplierPaymentController::class, 'destroy'])->name('supplier-payments.destroy');

        // Tahap 5 — BAST & closing komersial.
        Route::get('/bast/{project}/edit', [BastController::class, 'edit'])->name('bast.edit');
        Route::put('/bast/{project}', [BastController::class, 'update'])->name('bast.update');

        // Verifikasi & Return Customer PO pada Handoff
        Route::post('/purchasing/{proposal}/verify-po', [PurchasingHandoffController::class, 'verifyPo'])->name('purchasing.verify-po');
        Route::post('/purchasing/{proposal}/return-po', [PurchasingHandoffController::class, 'returnPo'])->name('purchasing.return-po');
    });

    Route::middleware('permission:view-admin|manage-admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/hub', [AdminController::class, 'hub'])
            ->middleware('permission:view-admin-hub|manage-admin')
            ->name('hub');
        Route::get('/invoices', [AdminController::class, 'invoicesIndex'])->name('invoices.index');
        Route::get('/invoices/{invoice}/print', [AdminController::class, 'invoicesPrint'])->name('invoices.print');
        Route::get('/invoices/{invoice}', [AdminController::class, 'invoicesShow'])->name('invoices.show');
        Route::get('/pos', [AdminController::class, 'posIndex'])->name('pos.index');
        Route::get('/pos/{purchaseOrder}', [AdminController::class, 'posShow'])->name('pos.show');
        Route::get('/payments/{payment}/proof', [AdminController::class, 'paymentsProof'])
            ->middleware('permission:view-payment-proofs')
            ->name('payments.proof');
        Route::get('/payments', [AdminController::class, 'paymentsIndex'])->name('payments.index');
        Route::get('/payments/{payment}', [AdminController::class, 'paymentsShow'])->name('payments.show');

        // Tahap 4 — laporan pengadaan (unbilled receipt, PO pending, AP).
        Route::get('/purchasing/reports', [PurchasingReportController::class, 'index'])->name('purchasing.reports');

        // Handoff Sales → Purchasing (read-only). Syarat antrean: quotation
        // accepted + customer PO terunggah. Tidak ada tulis/duplikasi data.
        Route::get('/purchasing', [PurchasingHandoffController::class, 'index'])->name('purchasing.index');
        Route::get('/purchasing/{proposal}', [PurchasingHandoffController::class, 'show'])->name('purchasing.show');

        // Master pemasok + Supplier PO — baca saja untuk view-only.
        // Master pemasok berisi kontak/termin pemasok, jadi ikut izin
        // Supplier PO (bukan view-admin umum yang juga dipegang Sales).
        Route::get('/suppliers', [SupplierController::class, 'index'])
            ->middleware('permission:view-supplier-pos|manage-admin')
            ->name('suppliers.index');
        Route::get('/supplier-pos', [SupplierPurchaseOrderController::class, 'index'])
            ->middleware('permission:view-supplier-pos|manage-admin')
            ->name('supplier-pos.index');
        Route::get('/supplier-pos/{supplierPurchaseOrder}', [SupplierPurchaseOrderController::class, 'show'])
            ->middleware('permission:view-supplier-pos|manage-admin')
            ->name('supplier-pos.show');

        // Tahap 3 — baca dokumen terima barang & surat jalan.
        Route::get('/goods-receipts', [GoodsReceiptController::class, 'index'])
            ->middleware('permission:view-goods-receipts|manage-admin')
            ->name('goods-receipts.index');
        Route::get('/goods-receipts/{goodsReceipt}', [GoodsReceiptController::class, 'show'])
            ->middleware('permission:view-goods-receipts|manage-admin')
            ->name('goods-receipts.show');
        Route::get('/goods-receipts/{goodsReceipt}/attachment', [GoodsReceiptController::class, 'attachment'])
            ->middleware('permission:view-goods-receipts|manage-admin')
            ->name('goods-receipts.attachment');
        Route::get('/goods-deliveries', [GoodsDeliveryController::class, 'index'])->name('goods-deliveries.index');
        Route::get('/goods-deliveries/{goodsDelivery}', [GoodsDeliveryController::class, 'show'])->name('goods-deliveries.show');

        // Tahap 4 — baca invoice supplier & bukti pembayaran.
        Route::get('/supplier-invoices', [SupplierInvoiceController::class, 'index'])
            ->middleware('permission:view-supplier-invoices|manage-admin')
            ->name('supplier-invoices.index');
        Route::get('/supplier-invoices/{supplierInvoice}', [SupplierInvoiceController::class, 'show'])
            ->middleware('permission:view-supplier-invoices|manage-admin')
            ->name('supplier-invoices.show');
        Route::get('/supplier-invoices/{supplierInvoice}/file', [SupplierInvoiceController::class, 'file'])
            ->middleware('permission:view-supplier-invoices|manage-admin')
            ->name('supplier-invoices.file');
        Route::get('/supplier-payments/{supplierPayment}/proof', [SupplierPaymentController::class, 'proof'])
            ->middleware('permission:view-supplier-invoices|manage-admin')
            ->name('supplier-payments.proof');

        // Tahap 5 — daftar BAST & closing.
        Route::get('/bast', [BastController::class, 'index'])->name('bast.index');
        Route::get('/bast/{project}/document', [BastController::class, 'document'])->name('bast.document');
        Route::get('/instalasi-bast/{instalasi}', [InstalasiController::class, 'show'])->name('instalasi-bast.show');
        Route::get('/instalasi-bast/{instalasi}/report', [InstalasiController::class, 'viewReport'])->name('instalasi-bast.report');
        Route::get('/instalasi-bast/{instalasi}/report/download', [InstalasiController::class, 'downloadReport'])->name('instalasi-bast.report.download');
    });

    // ============================================
    // MARKETING — manage
    // ============================================
    // Sales boleh membuat & mengubah lead miliknya sendiri (prospek lapangan).
    Route::middleware('permission:manage-marketing|manage-sales')->group(function () {
        Route::get('/leads/create', [LeadController::class, 'create'])->name('leads.create');
        Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
        Route::get('/leads/{lead}/edit', [LeadController::class, 'edit'])->name('leads.edit');
        Route::put('/leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
    });

    Route::middleware('permission:manage-marketing')->group(function () {
        Route::delete('/leads/{lead}', [LeadController::class, 'destroy'])->name('leads.destroy');
        Route::get('/leads/import', [LeadController::class, 'importForm'])->name('leads.import');
        // Parse xlsx di memori: throttle agar tidak di-DoS.
        Route::post('/leads/import', [LeadController::class, 'import'])
            ->middleware('throttle:6,1')
            ->name('leads.import.execute');

        // Data Partner (supplier, vendor, kontraktor, partner, distributor)
        Route::get('/partners/create', [PartnerController::class, 'create'])->name('partners.create');
        Route::post('/partners', [PartnerController::class, 'store'])->name('partners.store');
        Route::get('/partners/{partner}/edit', [PartnerController::class, 'edit'])->name('partners.edit');
        Route::put('/partners/{partner}', [PartnerController::class, 'update'])->name('partners.update');
        Route::delete('/partners/{partner}', [PartnerController::class, 'destroy'])->name('partners.destroy');
    });

    // Convert & status lead — dipakai Sales (own lead) + fallback Teknisi/Admin,
    // otorisasi detail (owner vs semua) dicek di controller.
    Route::middleware('permission:manage-marketing|manage-sales|manage-technician|manage-admin')->group(function () {
        Route::patch('/leads/{lead}/convert', [LeadController::class, 'convert'])->name('leads.convert');
        Route::patch('/leads/{lead}/status', [LeadController::class, 'updateStatus'])->name('leads.update-status');
        Route::patch('/leads/batch-status', [LeadController::class, 'batchUpdateStatus'])->name('leads.batch-status');
        Route::patch('/leads/{lead}/outcome', [LeadController::class, 'saveOutcome'])->name('leads.outcome');
    });

    // Lead -> Customer resmi (Sales/Management). Lead baru tetap berstatus
    // `lead` dan tidak muncul di menu Customer sampai diangkat di sini.
    Route::middleware('permission:manage-sales|manage-sales-leads')->group(function () {
        Route::post('/leads/{lead}/promote-customer', [LeadController::class, 'promoteCustomer'])
            ->name('leads.promote-customer');
    });

    // Monitoring tim marketing — khusus lead divisi (sebelum /leads/{lead})
    Route::get('/leads/monitoring', [LeadController::class, 'monitoring'])
        ->middleware('permission:monitor-marketing')
        ->name('leads.monitoring');

    // Pipeline khusus Sales, selalu terkunci ke lead milik viewer (1 sales = 1 tampilan).
    Route::middleware('permission:view-sales|manage-sales')->group(function () {
        Route::get('/leads/pipeline', [LeadController::class, 'pipeline'])->name('leads.pipeline');
    });

    Route::middleware('permission:view-marketing|manage-marketing')->group(function () {
        Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
        Route::get('/marketing/dashboard', [LeadController::class, 'dashboard'])->name('marketing.dashboard');
        Route::get('/leads/activities', [LeadController::class, 'activities'])->name('leads.activities');
        Route::get('/partners', [PartnerController::class, 'index'])->name('partners.index');
    });

    // Dokumen & lampiran lead: Marketing dan Sales pemilik lead (dicek di controller).
    Route::middleware('permission:view-marketing|manage-marketing|view-sales|manage-sales')->group(function () {
        Route::get('/leads/{lead}/documents/{document}/preview', [LeadController::class, 'previewDocument'])->name('leads.documents.preview');
        Route::get('/leads/{lead}/documents/{document}/download', [LeadController::class, 'downloadDocument'])->name('leads.documents.download');

        // Lampiran lead (BOQ awal / kebutuhan user)
        Route::get('/leads/{lead}/attachments/{document}', [LeadController::class, 'showAttachment'])->name('leads.attachments.show');
        Route::get('/leads/{lead}/attachments/{document}/download', [LeadController::class, 'downloadAttachment'])->name('leads.attachments.download');
        Route::delete('/leads/{lead}/attachments/{document}', [LeadController::class, 'destroyAttachment'])
            ->middleware('permission:manage-marketing')
            ->name('leads.attachments.destroy');
        Route::patch('/leads/{lead}/attachments/{document}/category', [LeadController::class, 'categorizeAttachment'])
            ->middleware('permission:manage-marketing')
            ->name('leads.attachments.category');
    });

    // Detail lead — HARUS di bawah semua /leads/* spesifik agar tidak memangsa
    // /leads/activities dkk (route {lead} menelan segmen apa pun). Akses luas:
    // Marketing & Sales (+ teknisi/admin), sales di-scope ke own lead di policy.
    Route::get('/leads/{lead}', [LeadController::class, 'show'])
        ->middleware('permission:view-marketing|manage-marketing|view-sales|manage-sales|manage-technician|manage-admin|manage-inside-sales')
        ->name('leads.show');

    // Endpoint poll daftar Log Follow Up (tanpa layout) untuk halaman detail lead.
    Route::get('/leads/{lead}/timeline', [LeadController::class, 'timeline'])
        ->middleware('permission:view-marketing|manage-marketing|view-sales|manage-sales|manage-technician|manage-admin|manage-inside-sales')
        ->name('leads.timeline');

    // ============================================
    // WHATSAPP CENTER MARKETING (inbox 4 WA Company)
    // ============================================
    Route::middleware('permission:view-marketing|manage-marketing')->prefix('whatsapp-center')->name('whatsapp-center.')->group(function () {
        Route::get('/', [WhatsAppCenterController::class, 'index'])->name('index');
        Route::get('/status', [WhatsAppCenterController::class, 'status'])->name('status');
        Route::get('/{account}/conversations', [WhatsAppCenterController::class, 'conversations'])->name('conversations');
        Route::get('/{account}/contacts', [WhatsAppCenterController::class, 'contacts'])->name('contacts');
        Route::get('/{account}/messages/{sender}', [WhatsAppCenterController::class, 'messages'])->name('messages');
        Route::get('/{account}/check-status', [WhatsAppCenterController::class, 'checkStatus'])->name('check-status');
        Route::post('/{account}/messages/{sender}/read', [WhatsAppCenterController::class, 'markRead'])->name('mark-read');
        Route::post('/{account}/conversations/{sender}/preference', [WhatsAppCenterController::class, 'preference'])->name('preference');

        Route::middleware('permission:manage-marketing')->group(function () {
            Route::post('/{account}/messages/{sender}', [WhatsAppCenterController::class, 'store'])->name('reply');
            Route::post('/{account}/conversations/{sender}/takeover', [WhatsAppCenterController::class, 'takeover'])->name('takeover');
            Route::post('/{account}/conversations/{sender}/release', [WhatsAppCenterController::class, 'release'])->name('release');
            Route::post('/{account}/convert/{sender}', [WhatsAppCenterController::class, 'convert'])->name('convert');
            Route::post('/{account}/contacts', [WhatsAppCenterController::class, 'saveContact'])->name('contact-save');
            Route::post('/{account}/simulate', [WhatsAppCenterController::class, 'simulate'])->name('simulate');
            Route::put('/{account}/credentials', [WhatsAppCenterController::class, 'updateCredentials'])->name('credentials');
            Route::put('/{account}/bot-settings', [WhatsAppCenterController::class, 'updateBotSettings'])->name('bot-settings');
        });
    });

    // ============================================
    // MANAGE SALES — Management (assign lead ke sales)
    // Baca boleh untuk CEO (view-management); aksi tulis tetap manage-sales-leads.
    // ============================================
    Route::middleware('permission:manage-sales-leads|view-management')->prefix('manage-sales')->name('manage-sales.')->group(function () {
        Route::get('/', [ManageSalesController::class, 'index'])->name('index');
        Route::get('/kpi', [ManageSalesController::class, 'kpi'])->name('kpi');
        Route::get('/activity-log', [ManageSalesController::class, 'activityLog'])->name('activity-log');
        Route::get('/activity-log/feed', [ManageSalesController::class, 'activityLogFeed'])->name('activity-log.feed');
        Route::get('/team-activity', [ManageSalesController::class, 'teamActivity'])->name('team-activity');
        // Drill-down supervisi: snapshot dashboard + customer milik satu sales.
        Route::get('/sales-rep/{user}', [ManageSalesController::class, 'showSalesRep'])->name('sales-rep');
    });

    Route::middleware('permission:manage-sales-leads')->prefix('manage-sales')->name('manage-sales.')->group(function () {
        Route::post('/targets', [ManageSalesController::class, 'updateTarget'])->name('targets.update');
        Route::get('/{lead}/edit', [ManageSalesController::class, 'edit'])->name('edit');
        Route::put('/{lead}', [ManageSalesController::class, 'update'])->name('update');
        Route::post('/{lead}/assign', [ManageSalesController::class, 'assign'])->name('assign');
    });

    // ============================================
    // MANAGEMENT — sub-modul baru & Admin Hub
    // ============================================
    Route::middleware('permission:view-admin|manage-admin|manage-sales-leads|view-management')->prefix('manage')->name('manage.')->group(function () {
        Route::get('admin', [AdminController::class, 'hub'])
            ->middleware('permission:view-admin-hub|manage-admin|manage-sales-leads|view-management')
            ->name('admin.index');
    });

    Route::middleware('permission:manage-sales-leads|view-management')->prefix('manage')->name('manage.')->group(function () {
        Route::view('marketing', 'manage.placeholder', ['title' => 'Manage Marketing'])->name('marketing.index');
        Route::view('technical', 'manage.placeholder', ['title' => 'Manage Technical'])->name('technical.index');
    });

    // Lead milik sales (muncul di menu Sales)
    Route::middleware('permission:view-sales|manage-sales')->get('/sales/dashboard', [ManageSalesController::class, 'dashboard'])->name('sales.dashboard');
    Route::middleware('permission:view-sales|manage-sales')->get('/sales/my-leads/export', [ManageSalesController::class, 'exportMyLeads'])->name('sales.my-leads.export');
    Route::middleware('permission:view-sales|manage-sales')->get('/sales/my-leads', [ManageSalesController::class, 'myLeads'])->name('sales.my-leads');

    // Aksi cepat My Leads: catatan inline, jadwal berikutnya, dan klik kontak.
    Route::middleware('permission:view-sales|manage-sales')->prefix('sales/my-leads/{lead}')->name('sales.my-leads.')->group(function () {
        Route::patch('note', [ManageSalesController::class, 'updateLeadNote'])
            ->middleware('throttle:30,1')->name('note');
        Route::patch('color', [ManageSalesController::class, 'updateLeadColor'])
            ->middleware('throttle:60,1')->name('color');
        Route::patch('next-follow-up', [ManageSalesController::class, 'updateLeadNextFollowUp'])
            ->middleware('throttle:30,1')->name('next-follow-up');
        Route::post('contact', [ManageSalesController::class, 'logLeadContact'])
            ->middleware('throttle:60,1')->name('contact');
    });

    // ============================================
    // SALES — DAR (Daily Activity Report)
    // ============================================
    Route::middleware('permission:view-sales|manage-sales|manage-sales-leads')
        ->prefix('sales')->name('sales.')->group(function () {
            Route::get('dar', [SalesDarController::class, 'index'])->name('dar.index');
            Route::post('dar', [SalesDarController::class, 'store'])
                ->middleware('permission:manage-sales')->name('dar.store');
        });

    // ============================================
    // INSIDE SALES TASK — request bantuan untuk lead
    // ============================================
    Route::middleware('permission:view-sales|manage-sales|manage-sales-leads|manage-inside-sales|manage-marketing')
        ->prefix('lead-tasks')->name('lead-tasks.')->group(function () {
            Route::get('/', [LeadTaskController::class, 'index'])->name('index');
            Route::get('/create', [LeadTaskController::class, 'create'])->name('create');
            Route::post('/', [LeadTaskController::class, 'store'])->name('store');
            Route::get('/{leadTask}', [LeadTaskController::class, 'show'])->name('show');
            Route::get('/{leadTask}/edit', [LeadTaskController::class, 'edit'])->name('edit');
            Route::put('/{leadTask}', [LeadTaskController::class, 'update'])->name('update');
            Route::patch('/{leadTask}/complete', [LeadTaskController::class, 'complete'])->name('complete');
            Route::post('/{leadTask}/cancel', [LeadTaskController::class, 'cancel'])->name('cancel');
            Route::delete('/{leadTask}', [LeadTaskController::class, 'destroy'])->name('destroy');
            Route::post('/{leadTask}/comments', [LeadTaskController::class, 'storeComment'])->name('comments.store');

            // Item quotation yang diisi Inside Sales sebelum file diterima.
            Route::post('/{leadTask}/items', [LeadTaskController::class, 'storeItem'])->name('items.store');
            Route::put('/{leadTask}/items/batch', [LeadTaskController::class, 'syncItems'])->name('items.batch');
            Route::delete('/{leadTask}/items/{item}', [LeadTaskController::class, 'destroyItem'])->name('items.destroy');

            // Lampiran quotation (riwayat versi, disimpan di disk privat).
            Route::post('/{leadTask}/attachments', [LeadTaskController::class, 'storeAttachment'])->name('attachments.store');
            Route::get('/{leadTask}/attachments/{attachment}', [LeadTaskController::class, 'downloadAttachment'])->name('attachments.download');
            Route::get('/{leadTask}/attachments/{attachment}/preview', [LeadTaskController::class, 'previewAttachment'])->name('attachments.preview');
            Route::delete('/{leadTask}/attachments/{attachment}', [LeadTaskController::class, 'destroyAttachment'])->name('attachments.destroy');
            Route::post('/{leadTask}/attachments/{attachment}/accept', [LeadTaskController::class, 'acceptAttachment'])->name('attachments.accept');

            // Lampiran pendukung dari Sales (brief/requirement).
            Route::post('/{leadTask}/request-files', [LeadTaskController::class, 'storeRequestFile'])->name('request-files.store');
            Route::get('/{leadTask}/request-files/{requestFile}', [LeadTaskController::class, 'downloadRequestFile'])->name('request-files.download');
            Route::delete('/{leadTask}/request-files/{requestFile}', [LeadTaskController::class, 'destroyRequestFile'])->name('request-files.destroy');
        });

    // ============================================
    // INSIDE SALES — divisi mandiri (dashboard, antrean, klien, quotation,
    // to do list, rekap dokumen proyek, dan arsip surat per PT)
    // ============================================
    Route::middleware('permission:manage-inside-sales')
        ->prefix('inside-sales')->name('inside-sales.')->group(function () {
            Route::get('/', fn () => redirect()->route('inside-sales.dashboard'));
            Route::get('/dashboard', [InsideSalesController::class, 'dashboard'])->name('dashboard');

            Route::get('/requests', [InsideSalesRequestController::class, 'index'])->name('requests.index');
            Route::get('/requests/{leadTask}', [InsideSalesRequestController::class, 'show'])->name('requests.show');

            Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
            Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
            Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
            Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
            Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
            Route::get('/customers/{customer}/contacts/create', [CustomerContactController::class, 'create'])->name('customer-contacts.create');
            Route::post('/customers/{customer}/contacts', [CustomerContactController::class, 'store'])->name('customer-contacts.store');
            Route::get('/customer-contacts/{customerContact}/edit', [CustomerContactController::class, 'edit'])->name('customer-contacts.edit');
            Route::put('/customer-contacts/{customerContact}', [CustomerContactController::class, 'update'])->name('customer-contacts.update');
            Route::delete('/customer-contacts/{customerContact}', [CustomerContactController::class, 'destroy'])->name('customer-contacts.destroy');
            Route::patch('/customer-contacts/{customerContact}/primary', [CustomerContactController::class, 'togglePrimary'])->name('customer-contacts.primary');
            Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
            Route::get('/customers/{customer}/timeline', [CustomerController::class, 'timeline'])->name('customers.timeline');

            Route::get('/todos', [InsideSalesTodoController::class, 'index'])->name('todos.index');
            Route::post('/todos', [InsideSalesTodoController::class, 'store'])->name('todos.store');
            Route::patch('/todos/{todo}/toggle', [InsideSalesTodoController::class, 'toggle'])->name('todos.toggle');
            Route::delete('/todos/{todo}', [InsideSalesTodoController::class, 'destroy'])->name('todos.destroy');

            Route::get('/quotations', [ProposalController::class, 'index'])->name('quotations.index');
            Route::get('/quotations/export-excel', [ProposalController::class, 'exportQuotationExcel'])->name('quotations.export-excel');
            Route::get('/quotations/create', [ProposalController::class, 'create'])->name('quotations.create-draft');
            Route::post('/quotations/retail', [ProposalController::class, 'storeRetail'])->name('quotations.retail.store');
            Route::get('/quotations/recap', [InsideSalesRecapController::class, 'quotations'])->name('quotations.recap');
            Route::get('/quotations/{proposal}', [ProposalController::class, 'show'])->name('quotations.show');
            Route::get('/quotations/{proposal}/edit', [ProposalController::class, 'edit'])->name('quotations.edit');
            Route::post('/quotations/{proposal}/clone', [ProposalController::class, 'cloneQuotation'])->name('quotations.clone');

            Route::get('/projects/documents', [InsideSalesProjectController::class, 'documents'])->name('projects.documents');
            Route::post('/projects/retail/{proposal}/tracking', [ProposalController::class, 'updateRetailTracking'])->name('projects.retail-tracking.update');
            Route::get('/projects/archives', [InsideSalesArchiveController::class, 'index'])->name('projects.archives');
            Route::post('/projects/archives/folders', [InsideSalesArchiveController::class, 'storeFolder'])->name('projects.archives.folders.store');
            Route::put('/projects/archives/folders/{folder}', [InsideSalesArchiveController::class, 'updateFolder'])->name('projects.archives.folders.update');
            Route::delete('/projects/archives/folders/{folder}', [InsideSalesArchiveController::class, 'destroyFolder'])->name('projects.archives.folders.destroy');
            Route::post('/projects/archives/folders/{folder}/files', [InsideSalesArchiveController::class, 'storeFile'])->name('projects.archives.files.store');
            Route::get('/projects/archives/files/{file}/download', [InsideSalesArchiveController::class, 'downloadFile'])->name('projects.archives.files.download');
            Route::delete('/projects/archives/files/{file}', [InsideSalesArchiveController::class, 'destroyFile'])->name('projects.archives.files.destroy');

            Route::get('/tasks/{leadTask}/quotation', [InsideSalesQuotationController::class, 'create'])->name('quotations.create');
            Route::post('/tasks/{leadTask}/quotation/pull-prices', [InsideSalesQuotationController::class, 'pullPrices'])->name('quotations.pull-prices');
            Route::post('/tasks/{leadTask}/quotation', [InsideSalesQuotationController::class, 'store'])->name('quotations.store');
            Route::post('/tasks/{leadTask}/quotation/revise', [InsideSalesQuotationController::class, 'revise'])->name('quotations.revise');
            Route::get('/tasks/{leadTask}/quotation/pdf', [InsideSalesQuotationController::class, 'pdf'])->name('quotations.pdf');

            // Pengaturan koneksi Google Sheets + mapping Sales x PT.
            // Konfigurasi global: hanya Super Admin yang boleh membuka,
            // mengubah, atau menghubungkan akun Google.
            Route::middleware('role:super-admin')->group(function () {
                Route::get('/settings/spreadsheets', [InsideSalesSpreadsheetSettingsController::class, 'index'])
                    ->name('settings.spreadsheets.index');
                Route::post('/settings/spreadsheets', [InsideSalesSpreadsheetSettingsController::class, 'update'])
                    ->name('settings.spreadsheets.update');
                Route::post('/settings/spreadsheets/{mapping}/test', [InsideSalesSpreadsheetSettingsController::class, 'test'])
                    ->name('settings.spreadsheets.test');
                Route::get('/settings/spreadsheets/connect', [InsideSalesSpreadsheetSettingsController::class, 'connect'])
                    ->name('settings.spreadsheets.connect');
                Route::get('/settings/spreadsheets/callback', [InsideSalesSpreadsheetSettingsController::class, 'callback'])
                    ->name('settings.spreadsheets.callback');
                Route::post('/settings/spreadsheets/disconnect', [InsideSalesSpreadsheetSettingsController::class, 'disconnect'])
                    ->name('settings.spreadsheets.disconnect');
            });
        });

    // ============================================
    // MONITORING — Manager & Super Admin
    // ============================================
    Route::get('/monitoring',
        [MonitoringController::class, 'index']
    )->middleware(['auth', 'verified', 'permission:view-monitoring|manage-monitoring'])->name('monitoring.index');

    // Audit Log read-only: Super Admin, Management, dan CEO.
    Route::get('/admin-panel/audit-log', [AuditLogController::class, 'index'])
        ->middleware(['auth', 'verified', 'permission:view-monitoring|manage-monitoring'])
        ->name('admin-panel.audit-log');

    // ============================================
    // ADMIN PANEL — Super Admin only (settings, config)
    // ============================================
    Route::middleware('permission:manage-monitoring')->prefix('admin-panel')->name('admin-panel.')->group(function () {
        Route::get('/', [AdminPanelController::class, 'index'])->name('index');

        // Pricing (PPN & default margin)
        Route::get('/pricing', [AdminPanelController::class, 'pricingSettings'])->name('pricing.edit');
        Route::put('/pricing', [AdminPanelController::class, 'updatePricingSettings'])->name('pricing.update');

        // Users
        Route::get('/users/create', [AdminPanelController::class, 'createUser'])->name('users.create');
        Route::post('/users', [AdminPanelController::class, 'storeUser'])->name('users.store');
        Route::get('/users/{user}/edit', [AdminPanelController::class, 'editUser'])->name('users.edit');
        Route::put('/users/{user}', [AdminPanelController::class, 'updateUser'])->name('users.update');
        Route::delete('/users/{user}', [AdminPanelController::class, 'destroyUser'])->name('users.destroy');

        // Roles
        Route::get('/roles/create', [AdminPanelController::class, 'createRole'])->name('roles.create');
        Route::post('/roles', [AdminPanelController::class, 'storeRole'])->name('roles.store');
        Route::get('/roles/{role}/edit', [AdminPanelController::class, 'editRole'])->name('roles.edit');
        Route::put('/roles/{role}', [AdminPanelController::class, 'updateRole'])->name('roles.update');
        Route::delete('/roles/{role}', [AdminPanelController::class, 'destroyRole'])->name('roles.destroy');

        // Work Type
        Route::get('/work-types', [WorkTypeController::class, 'index'])->name('work-types.index');
        Route::resource('work-types', WorkTypeController::class)->except(['index']);
        Route::patch('/work-types/{workType}/toggle-active', [WorkTypeController::class, 'toggleActive'])->name('work-types.toggle-active');

        // Document Categories
        Route::get('/document-categories', [DocumentCategoryController::class, 'index'])->name('document-categories.index');
        Route::get('/document-categories/create', [DocumentCategoryController::class, 'create'])->name('document-categories.create');
        Route::post('/document-categories', [DocumentCategoryController::class, 'store'])->name('document-categories.store');
        Route::get('/document-categories/{documentCategory}/edit', [DocumentCategoryController::class, 'edit'])->name('document-categories.edit');
        Route::put('/document-categories/{documentCategory}', [DocumentCategoryController::class, 'update'])->name('document-categories.update');
        Route::delete('/document-categories/{documentCategory}', [DocumentCategoryController::class, 'destroy'])->name('document-categories.destroy');
        Route::patch('/document-categories/{id}/restore', [DocumentCategoryController::class, 'restore'])->name('document-categories.restore');

        // Project Statuses
        Route::get('/project-statuses', ProjectStatusList::class)->name('project-statuses.index');
        Route::get('/project-statuses/create', [ProjectStatusController::class, 'create'])->name('project-statuses.create');
        Route::post('/project-statuses', [ProjectStatusController::class, 'store'])->name('project-statuses.store');
        Route::get('/project-statuses/{projectStatus}/edit', [ProjectStatusController::class, 'edit'])->name('project-statuses.edit');
        Route::put('/project-statuses/{projectStatus}', [ProjectStatusController::class, 'update'])->name('project-statuses.update');
        Route::delete('/project-statuses/{projectStatus}', [ProjectStatusController::class, 'destroy'])->name('project-statuses.destroy');
    });

    // ============================================
    // WORK LOG & WHATSAPP RECAP (Yeski & Raafi)
    // Hanya Super Admin (manage-monitoring) — alat developer.
    // ============================================
    Route::middleware('permission:manage-monitoring')->group(function () {
        Route::get('/dev-worklog', [DevWorkLogController::class, 'index'])->name('dev.worklog.index');
        Route::post('/dev-worklog/generate', [DevWorkLogController::class, 'generate'])->name('dev.worklog.generate');
    });
});
require __DIR__.'/auth.php';

// Webhook gateway WhatsApp (dipanggil provider/gateway). CSRF dikecualikan
// di bootstrap/app.php lewat validateCsrfTokens(except: ['api/whatsapp/webhook']).
Route::get('/api/whatsapp/webhook', [WhatsAppCenterController::class, 'verifyWebhook']);
Route::post('/api/whatsapp/webhook', [WhatsAppCenterController::class, 'webhook'])
    ->middleware('throttle:60,1');

// Gambar item quotation untuk PDF/Google Sheets. URL wajib bertanda tangan
// dan kedaluwarsa (7 hari) agar file privat tidak bisa diakses bebas.
Route::get('/quotations/items/{proposal}/{item}/image', [ProposalController::class, 'itemImage'])
    ->middleware('signed')
    ->name('quotations.item-image');
