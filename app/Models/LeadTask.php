<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeadTask extends Model
{
    use SoftDeletes;

    public const STATUSES = [
        'todo',
        'waiting_inside_sales',
        'in_progress',
        'quotation_ready',
        'review',
        'done',
        'cancelled',
    ];

    /** Status task yang masih dianggap berjalan (belum selesai/dibatalkan). */
    public const OPEN_STATUSES = [
        'todo',
        'waiting_inside_sales',
        'in_progress',
        'quotation_ready',
        'review',
    ];

    public const PRIORITIES = ['low', 'medium', 'high'];

    /** Kategori peluang yang diwarisi dari lead saat task dibuat. */
    public const OPPORTUNITY_TYPES = ['retail', 'project'];

    /** Jenis request dari Sales: minta quotation atau minta dokumen. */
    public const REQUEST_TYPE_QUOTATION = 'quotation';
    public const REQUEST_TYPE_DOCUMENT = 'document';
    public const REQUEST_TYPES = [self::REQUEST_TYPE_QUOTATION, self::REQUEST_TYPE_DOCUMENT];

    /** Jenis dokumen yang sudah dikenal. Hanya yang aktif boleh dipilih. */
    public const DOCUMENT_TYPES = ['tender', 'vendor', 'spk'];
    public const ENABLED_DOCUMENT_TYPES = ['tender'];

    protected $fillable = [
        'lead_id',
        'estimator_request_id',
        'title',
        'description',
        'opportunity_type',
        'request_type',
        'document_type',
        'reference_link',
        'assigned_to',
        'due_date',
        'priority',
        'status',
        'cancel_reason',
        'cancelled_at',
        'created_by',
    ];

    protected $casts = [
        'due_date' => 'date',
        'cancelled_at' => 'datetime',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function estimatorRequest()
    {
        return $this->belongsTo(EstimatorRequest::class);
    }

    /**
     * Sumber harga modal untuk request ini: tautan estimator yang dipilih
     * Sales, lalu lead yang sama, lalu customer yang sama (khusus yang sudah
     * di-accept) agar request estimator tanpa lead_id tetap terbaca.
     */
    public function resolvedEstimatorRequest(): ?EstimatorRequest
    {
        if ($this->estimator_request_id) {
            $linked = EstimatorRequest::query()
                ->whereKey($this->estimator_request_id)
                ->whereIn('status', ['answered', 'completed'])
                ->first();

            if ($linked) {
                return $linked;
            }
        }

        if ($this->lead_id) {
            $byLead = EstimatorRequest::query()
                ->where('lead_id', $this->lead_id)
                ->whereIn('status', ['answered', 'completed'])
                ->latest('id')
                ->first();

            if ($byLead) {
                return $byLead;
            }
        }

        $customerId = $this->lead?->customer_id;
        if (! $customerId) {
            return null;
        }

        return EstimatorRequest::query()
            ->where('customer_id', $customerId)
            ->where('status', 'completed')
            ->latest('id')
            ->first();
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** Alias relasi assigned_to agar pemanggil baru bisa memakai nama assignedTo. */
    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function comments()
    {
        return $this->hasMany(LeadTaskComment::class)->orderBy('id', 'asc');
    }

    /** Riwayat file quotation (versi terbaru di atas). */
    public function attachments()
    {
        return $this->hasMany(LeadTaskAttachment::class)->latest('id');
    }

    /** Lampiran pendukung dari Sales (brief/requirement), bukan quotation. */
    public function requestFiles()
    {
        return $this->hasMany(LeadTaskRequestFile::class)->latest('id');
    }

    public function items()
    {
        return $this->hasMany(LeadTaskItem::class);
    }

    public function proposal()
    {
        // Satu task bisa punya beberapa revisi; yang dipakai selalu versi
        // dengan revision_number tertinggi (R0, R1, R2, ...).
        return $this->hasOne(Proposal::class)->latestOfMany('revision_number');
    }

    public static function statusLabel(?string $status): string
    {
        return match ($status) {
            'waiting_inside_sales' => __('Menunggu Inside Sales'),
            'in_progress' => __('In Progress'),
            'quotation_ready' => __('Quotation Siap'),
            'review' => __('Review / Cek Sales'),
            'done' => __('Done'),
            'cancelled' => __('Cancelled'),
            default => __('Todo'),
        };
    }

    public static function requestTypeLabel(?string $type): string
    {
        return match ($type) {
            self::REQUEST_TYPE_DOCUMENT => __('Dokumen'),
            default => __('Quotation'),
        };
    }

    public static function documentTypeLabel(?string $type): string
    {
        return match ($type) {
            'tender' => __('Dokumen Tender'),
            'vendor' => __('Supplier / Vendor'),
            'spk' => __('SPK'),
            default => __('Dokumen'),
        };
    }

    /** Label gabungan untuk badge: "Dokumen Tender" / "Quotation". */
    public function requestTypeBadge(): string
    {
        if (! $this->isDocumentRequest()) {
            return self::requestTypeLabel($this->request_type);
        }

        return self::documentTypeLabel($this->document_type);
    }

    public function isDocumentRequest(): bool
    {
        return $this->request_type === self::REQUEST_TYPE_DOCUMENT;
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isRetail(): bool
    {
        return $this->opportunity_type === 'retail';
    }

    public static function opportunityTypeLabel(?string $type): string
    {
        return Lead::opportunityTypeLabel($type);
    }

    /**
     * Kategori request dengan fallback ke lead: task retail berasal dari
     * follow-up Marketing, task project dikirim Sales lapangan.
     */
    public function isRetailRequest(): bool
    {
        return ($this->opportunity_type ?: $this->lead?->opportunity_type) === 'retail';
    }

    /** Nama pengirim request sesuai asal divisinya. */
    public function senderLabel(): string
    {
        $name = $this->creator?->name ?? '-';

        return $this->isRetailRequest()
            ? __('Dari Marketing: :name', ['name' => $name])
            : __('Request dari Sales: :name', ['name' => $name]);
    }

    /**
     * Penanggung jawab komersial:
     * - RETAIL: Inside Sales pemegang task (Aldy/Dini).
     * - PROJEK: Sales lapangan pemegang lead.
     */
    public function salesOwner(): ?User
    {
        return $this->isRetailRequest()
            ? ($this->assignee ?? $this->lead?->assignee)
            : ($this->lead?->assignee ?? $this->assignee);
    }

    /**
     * Nama utama kolom Sales di Request Queue:
     * - Retail dari Marketing: PIC Inside Sales (assigned_to), bukan pembuat Marketing.
     * - Request Sales lapangan: Sales pengirim (created_by).
     */
    public function salesColumnUser(): ?User
    {
        if (! $this->isRetailRequest()) {
            return $this->creator ?? $this->lead?->assignee ?? $this->assignedTo;
        }

        if ($this->assignedTo) {
            return $this->assignedTo;
        }

        $leadOwner = $this->lead?->assignee;

        // Jangan pernah menampilkan pembuat task (Marketing) sebagai nama Sales.
        if ($leadOwner && (int) $leadOwner->id === (int) $this->created_by) {
            return null;
        }

        return $leadOwner;
    }

    /** Subteks kecil di bawah nama Sales pada Request Queue. */
    public function salesColumnSubtitle(): string
    {
        if ($this->isRetailRequest()) {
            return __('Marketing: :name', ['name' => $this->creator?->name ?? '-']);
        }

        return __('Request Sales');
    }

    /** Task dari follow-up Marketing (RETAIL). */
    public function scopeRetailRequests($query)
    {
        return $query->where('opportunity_type', 'retail');
    }

    /** Request quotation dari Sales lapangan (PROJEK atau data lama). */
    public function scopeSalesRequests($query)
    {
        return $query->where(function ($query) {
            $query->whereNull('opportunity_type')
                ->orWhere('opportunity_type', '!=', 'retail');
        });
    }
}
