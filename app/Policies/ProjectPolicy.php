<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use App\Support\PtAccess;

class ProjectPolicy
{
    /**
     * Semua user dengan akses ke divisi teknisi/sales boleh melihat daftar & detail project
     * (sesama teknisi boleh melihat project yang bukan miliknya, sesuai keputusan bisnis).
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['view-technician', 'manage-technician', 'view-sales']);
    }

    public function view(User $user, Project $project): bool
    {
        // Tim teknisi, Management, Admin, Finance, dan CEO melihat semua.
        if ($user->hasAnyPermission([
            'manage-technician', 'view-technician',
            'manage-sales-leads',
            'manage-admin', 'view-admin',
        ]) || $user->hasRole('ceo')) {
            return true;
        }

        // Sales hanya membuka project miliknya sendiri.
        if ($user->can('view-sales') || $user->can('manage-sales')) {
            return (int) $project->sales_user_id === (int) $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        // Project hanya dibuat Sales atau Lead Engineer. Management/Admin/
        // Teknisi read-only; teknisi biasa tidak boleh membuat project.
        return $user->hasRole('super-admin')
            || $user->hasRole('lead-technician')
            || $user->can('manage-sales');
    }

    public function update(User $user, Project $project): bool
    {
        // Project dikelola tim teknisi/management. Sales read-only
        // (PRD project workflow & document segregation).
        return $user->can('manage-technician') || $user->can('manage-sales-leads');
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->can('manage-technician') || $user->can('manage-sales-leads');
    }

    public function restore(User $user, Project $project): bool
    {
        return $this->ownsTrash($user, $project);
    }

    public function forceDelete(User $user, Project $project): bool
    {
        return $this->ownsTrash($user, $project);
    }

    /**
     * Owner data (ikut owner customer) ATAU super-admin.
     */
    private function ownsTrash(User $user, Project $project): bool
    {
        if ($user->hasRole('super-admin')) {
            return true;
        }

        $owner = $project->trashOwnerId();
        $ptGroup = $project->customer()->withTrashed()->first()?->pt_group;

        return $owner !== null && (int) $owner === (int) $user->id
            && PtAccess::canWritePt($user, $ptGroup);
    }
}
