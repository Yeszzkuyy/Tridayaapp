<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeadTask extends Model
{
    use SoftDeletes;

    public const STATUSES = ['todo', 'in_progress', 'review', 'done'];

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
            'in_progress' => __('In Progress'),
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
}
