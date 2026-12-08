<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SizingProject extends Model
{
    use SoftDeletes;

    public const SIZING_TYPES = [
        'electric' => 'Electric',
        'video_conference' => 'Video Conference',
    ];

    protected $fillable = [
        'project_id', 'technician_user_id', 'sales_pic', 'customer_needs', 'recommendation',
        'specifications', 'quantity', 'topology', 'technical_notes',
        'attachments', 'status', 'sizing_type', 'simulation_type', 'simulation_data',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'attachments' => 'array',
        'simulation_data' => 'array',
    ];

    public static function sizingTypeLabel(?string $type): string
    {
        return __(self::SIZING_TYPES[$type] ?? self::SIZING_TYPES['electric']);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'technician_user_id');
    }

    /**
     * Baris dokumen untuk lampiran hasil sizing.
     */
    public function documents()
    {
        return $this->morphMany(ProjectDocument::class, 'documentable');
    }
}
