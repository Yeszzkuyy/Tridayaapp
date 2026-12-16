<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes; // Pastikan ini ada

class Customer extends Model
{
    use SoftDeletes; // Pastikan ini ada

    /** Jalur customer: retail masuk Inside Sales, project milik Sales lapangan. */
    public const OPPORTUNITY_TYPES = ['retail', 'project'];

    protected $fillable = [
        'created_by',
        'sales_owner_id',
        'opportunity_type',
        'name',
        'contact_person',
        'company',
        'pt_group',
        'address',
        'billing_address',
        'shipping_address',
        'finance_pic_name',
        'finance_pic_phone',
        'finance_pic_email',
        'phone',
        'whatsapp',
        'email',
        'npwp',
        'npwp_document_path',
        'npwp_document_name',
        'notes',
        'status',
        'deleted_by',
        'archived_at',
        'archived_by',
        'whatsapp_account_id',
    ];

    protected $casts = [
        'status' => 'string',
        'opportunity_type' => 'string',
        'archived_at' => 'datetime',
    ];

    public static function opportunityTypeLabel(?string $type): string
    {
        return $type === 'retail'
            ? __('Retail (Inside Sales)')
            : __('Project (Sales)');
    }

    public function isRetailCustomer(): bool
    {
        return $this->opportunity_type === 'retail';
    }

    public function journeyLabel(): string
    {
        return self::opportunityTypeLabel($this->opportunity_type);
    }

    /** Arsip terpisah dari Trash (`deleted_at`). */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /**
     * Kolom company hanya dipakai bila memang berbeda dari nama customer.
     * Nilai kosong atau sama dengan name disimpan sebagai null supaya data
     * tidak tampil dobel di daftar, detail, dan Monitoring.
     */
    public static function normalizeCompany(?string $company, ?string $name): ?string
    {
        $company = trim((string) $company);
        $name = trim((string) $name);

        if ($company === '') {
            return null;
        }

        return mb_strtolower($company) === mb_strtolower($name) ? null : $company;
    }

    /**
     * Pilihan record untuk form: hanya customer aktif, tetapi record yang
     * sedang dipakai sebuah transaksi lama tetap boleh tampil walau sudah
     * diarsipkan agar transaksi lama tidak kehilangan relasinya.
     */
    public function scopeSelectable(Builder $query, ?int $includeArchivedId = null): Builder
    {
        return $query->where(function (Builder $query) use ($includeArchivedId) {
            $query->whereNull('archived_at');

            if ($includeArchivedId !== null) {
                $query->orWhereKey($includeArchivedId);
            }
        });
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function contacts()
    {
        return $this->hasMany(CustomerContact::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function salesOwner()
    {
        return $this->belongsTo(User::class, 'sales_owner_id');
    }

    /**
     * Sales pemilik customer untuk badge daftar Customer/Inside Sales.
     *
     * Prioritas: Sales Owner yang tersimpan di customer. Bila belum diisi
     * (data lama), sales yang memegang lead dipakai, lalu pembuat data
     * sebagai fallback agar kolom tidak kosong.
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    public function salesOwners()
    {
        if ($this->sales_owner_id) {
            $owner = $this->relationLoaded('salesOwner')
                ? $this->salesOwner
                : $this->salesOwner()->first();

            if ($owner) {
                return collect([$owner]);
            }
        }

        $leads = $this->relationLoaded('leads')
            ? $this->leads
            : $this->leads()->with('assignee')->get();

        $owners = $leads
            ->map(fn ($lead) => $lead->assignee)
            ->filter()
            ->unique('id')
            ->values();

        if ($owners->isEmpty()) {
            $creator = $this->relationLoaded('creator')
                ? $this->creator
                : $this->creator()->first();

            if ($creator) {
                $owners->push($creator);
            }
        }

        return $owners;
    }

    /** Kontak primary aktif; null bila customer belum punya kontak utama. */
    public function primaryContact(): ?CustomerContact
    {
        if ($this->relationLoaded('contacts')) {
            return $this->contacts->firstWhere('is_primary', true);
        }

        return $this->contacts()->where('is_primary', true)->orderByDesc('id')->first();
    }

    /** Sudah punya data kontak orang (bukan cuma kolom legacy)? */
    public function hasContacts(): bool
    {
        return $this->relationLoaded('contacts')
            ? $this->contacts->isNotEmpty()
            : $this->contacts()->exists();
    }

    /**
     * Kontak default untuk tampilan PIC: primary, atau kontak pertama
     * bila belum ada yang ditandai primary. Ini mencegah "No PIC yet"
     * padahal customer sudah punya data kontak.
     */
    public function preferredContact(): ?CustomerContact
    {
        $primary = $this->primaryContact();

        if ($primary) {
            return $primary;
        }

        if ($this->relationLoaded('contacts')) {
            return $this->contacts->first();
        }

        return $this->contacts()->orderByDesc('is_primary')->orderBy('id')->first();
    }

    /**
     * Nama PIC default.
     *
     * Sumber utama tabel `customer_contacts`; kolom legacy hanya dipakai
     * bila customer memang belum punya kontak sama sekali.
     */
    public function picName(): ?string
    {
        $preferred = $this->preferredContact();

        return $preferred?->name ?: $this->contact_person;
    }

    /** WhatsApp PIC default (bukan nomor perusahaan). */
    public function picWhatsapp(): ?string
    {
        $preferred = $this->preferredContact();

        // Kontak dulu; kalau kontak belum punya nomor, pakai nomor customer
        // supaya kartu PIC tidak kosong padahal nomornya ada.
        return $preferred?->whatsapp ?: ($preferred?->phone ?: $this->whatsapp);
    }

    /** Telepon PIC default (bukan nomor perusahaan). */
    public function picPhone(): ?string
    {
        return $this->preferredContact()?->phone ?: $this->phone;
    }

    /**
     * Nomor Phone untuk prefill Create Quotation dengan prioritas:
     * WhatsApp PIC → Telepon kantor Customer, default "-".
     */
    public function quotationPhone(?CustomerContact $contact = null): string
    {
        return \App\Support\QuotationContactPrefill::phone($this, $contact);
    }

    /** Email PIC default (bukan email perusahaan). */
    public function picEmail(): ?string
    {
        return $this->preferredContact()?->email ?: $this->email;
    }

    /** Jabatan PIC default, bila diisi. */
    public function picPosition(): ?string
    {
        return $this->preferredContact()?->position;
    }

    /**
     * Alamat tagihan Invoice. Bila belum diisi, pakai alamat utama supaya
     * invoice lama/cepat tetap punya alamat.
     */
    public function billingAddress(): ?string
    {
        return $this->billing_address ?: $this->address;
    }

    /**
     * Alamat pengiriman barang. Fallback ke alamat utama.
     */
    public function shippingAddress(): ?string
    {
        return $this->shipping_address ?: $this->address;
    }

    /**
     * Kontak finance yang ditampilkan Admin saat menagih.
     */
    public function financeContact(): ?string
    {
        $parts = array_filter([
            $this->finance_pic_name,
            $this->finance_pic_phone,
            $this->finance_pic_email,
        ]);

        return $parts ? implode(' · ', $parts) : null;
    }

    public function documents()
    {
        return $this->hasMany(ProjectDocument::class);
    }

    public function deleter()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function archivedBy()
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    /**
     * Owner bisnis untuk Trash: sales yang memegang lead customer ini.
     * Tepat 1 sales -> owner. Tanpa lead -> pembuat customer. Lebih dari
     * 1 sales -> tak tentu (super-admin only). deleted_by TIDAK dipakai di
     * sini (murni audit trail).
     */
    public function trashOwnerId(): ?int
    {
        $ids = $this->leads()->withTrashed()->whereNotNull('assigned_to')
            ->distinct()->pluck('assigned_to');

        if ($ids->count() === 1) {
            return (int) $ids->first();
        }

        if ($ids->isEmpty() && $this->created_by !== null) {
            return (int) $this->created_by;
        }

        return null;
    }

    public function projects()
    {
        return $this->hasMany(Project::class);
    }

    public function followUps()
    {
        return $this->hasMany(FollowUp::class);
    }

    public function pocs()
    {
        return $this->hasMany(Poc::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function goodsDeliveries()
    {
        return $this->hasMany(GoodsDelivery::class);
    }

    public function leads()
    {
        return $this->hasMany(Lead::class);
    }

    public function priceRequests()
    {
        return $this->hasMany(PriceRequest::class);
    }

    public function estimatorRequests()
    {
        return $this->hasMany(EstimatorRequest::class);
    }

    public function surveys()
    {
        return $this->hasMany(Survey::class);
    }

    public function instalasis()
    {
        return $this->hasMany(Instalasi::class);
    }

    public function technicianSchedules()
    {
        return $this->hasMany(TechnicianSchedule::class);
    }

    public function whatsappAccount()
    {
        return $this->belongsTo(WhatsappAccount::class);
    }

    public function waLink(string $text = ''): ?string
    {
        $digits = self::waNumber($this->whatsapp ?: $this->phone);

        if (! $digits) {
            return null;
        }

        return 'https://wa.me/' . $digits . ($text ? '?text=' . rawurlencode($text) : '');
    }

    /** Tautan WhatsApp untuk PIC default (bukan nomor perusahaan). */
    public function picWhatsappLink(): ?string
    {
        $digits = self::waNumber($this->picWhatsapp());

        return $digits ? 'https://wa.me/' . $digits : null;
    }

    /** Normalisasi nomor WA ke format internasional tanpa simbol. */
    public static function waNumber(?string $number): ?string
    {
        $digits = preg_replace('/\D/', '', $number ?? '');

        if (! $digits) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /**
     * Nama file NPWP untuk tampil & download: nama asli upload,
     * fallback ke nama lama untuk data sebelum kolom ini ada.
     */
    public function npwpDisplayName(): ?string
    {
        if (! $this->npwp_document_path) {
            return null;
        }

        if (! empty($this->npwp_document_name)) {
            return \App\Rules\SecureFile::sanitizeName($this->npwp_document_name);
        }

        $ext = pathinfo($this->npwp_document_path, PATHINFO_EXTENSION);

        return 'NPWP-' . \Illuminate\Support\Str::slug($this->name) . ($ext ? '.' . $ext : '');
    }
}
