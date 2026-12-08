<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Customer;
use App\Support\CustomerAccess;
use App\Support\PtAccess;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['view-customer', 'view-sales', 'manage-sales']);
    }

    public function view(User $user, Customer $customer): bool
    {
        return $user->hasAnyPermission(['view-customer', 'view-sales', 'manage-sales'])
            && CustomerAccess::canView($user, $customer);
    }

    public function create(User $user): bool
    {
        return $user->can('manage-sales');
    }

    public function update(User $user, Customer $customer): bool
    {
        return ! $customer->isArchived() && $this->canManage($user, $customer);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return ! $customer->isArchived() && $this->canManage($user, $customer);
    }

    public function archive(User $user, Customer $customer): bool
    {
        return ! $customer->isArchived() && $this->canManage($user, $customer);
    }

    public function unarchive(User $user, Customer $customer): bool
    {
        return $customer->isArchived() && $this->canManage($user, $customer);
    }

    public function restore(User $user, Customer $customer): bool
    {
        return $this->ownsTrash($user, $customer);
    }

    public function forceDelete(User $user, Customer $customer): bool
    {
        return ! $customer->isArchived() && $this->ownsTrash($user, $customer);
    }

    private function canManage(User $user, Customer $customer): bool
    {
        return $user->can('manage-sales')
            && PtAccess::canWritePt($user, $customer->pt_group)
            // Hak ubah mengikuti kepemilikan, bukan cakupan baca satu PT.
            && CustomerAccess::ownsCustomer($user, $customer);
    }

    /**
     * Owner data ATAU super-admin. deleted_by tidak memberi hak.
     */
    private function ownsTrash(User $user, Customer $customer): bool
    {
        if ($user->hasRole('super-admin')) {
            return true;
        }

        $owner = $customer->trashOwnerId();

        if ($owner === null && $customer->created_by !== null) {
            $owner = (int) $customer->created_by;
        }

        return $owner !== null && (int) $owner === (int) $user->id
            && PtAccess::canWritePt($user, $customer->pt_group);
    }
}
