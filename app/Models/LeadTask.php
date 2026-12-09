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

    protected $fillable = [
        'lead_id',
        'title',
        'description',
        'opportunity_type',
        'assigned_to',
        'due_date',
        'priority',
        'status',
        'created_by',
    ];

    protected $casts = [
        'due_date' => 'date',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function assignee()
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
            'review' => __('Review'),
            'done' => __('Done'),
            default => __('Todo'),
        };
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
