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
        return $user->can('manage-sales') || $user->can('manage-inside-sales');
    }

    public function update(User $user, Customer $customer): bool
    {
        return ! $customer->isArchived() && $this->canManage($user, $customer, true);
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

    private function canManage(User $user, Customer $customer, bool $allowInsideSalesUpdate = false): bool
    {
        $canManageSales = $user->can('manage-sales');
        $canManageInsideSales = $allowInsideSalesUpdate && $user->can('manage-inside-sales');

        if (! $canManageSales && ! $canManageInsideSales) {
            return false;
        }

        if (! PtAccess::canWritePt($user, $customer->pt_group)) {
            return false;
        }

        // Hak ubah mengikuti kepemilikan, bukan cakupan baca satu PT.
        if ($canManageSales && CustomerAccess::ownsCustomer($user, $customer)) {
            return true;
        }

        if ($canManageInsideSales) {
            return CustomerAccess::queryOwnedByInsideSales($user)
                ->whereKey($customer->getKey())
                ->exists();
        }

        return false;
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
