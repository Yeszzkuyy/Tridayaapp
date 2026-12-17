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
     * Boleh mengubah/menghapus sizing ini: engineer pemilik, support/PIC
     * project, Kepala Teknisi, atau Super Admin.
     */
    public function canBeManagedBy(?User $user): bool
    {
        if (! $user?->can('manage-technician')) {
            return false;
        }

        if ($user->hasAnyRole(['lead-technician', 'super-admin'])) {
            return true;
        }

        if ((int) $this->technician_user_id === (int) $user->id) {
            return true;
        }

        $project = $this->project;
        if ($project) {
            if ((int) $project->teknisi_user_id === (int) $user->id) {
                return true;
            }

            if ($project->supportUsers()->where('users.id', $user->id)->exists()) {
                return true;
            }
        }

        // Sizing lama tanpa PIC tetap boleh dirapikan engineer.
        return blank($this->technician_user_id);
    }

    /**
     * Baris dokumen untuk lampiran hasil sizing.
     */
    public function documents()
    {
        return $this->morphMany(ProjectDocument::class, 'documentable');
    }
}
