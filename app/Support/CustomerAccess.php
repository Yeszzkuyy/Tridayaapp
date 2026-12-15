<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Batas data Customer.
 *
 * Model kepemilikan: customer adalah milik COMPANY (PT), bukan milik satu
 * sales. Karena itu:
 *
 * - Sales pemegang role `sales-<pt>` melihat SELURUH customer pada PT yang
 *   dipegangnya (ditambah customer lama yang belum punya PT).
 * - Sales polos tanpa role PT tetap memakai batas kepemilikan lama agar akun
 *   lama tidak kehilangan data: hanya customer yang ia buat, lead yang
 *   di-assign kepadanya, quotation yang ia buat, project dengan dirinya
 *   sebagai sales, task/follow-up/POC miliknya, serta customer lama tanpa
 *   pemilik.
 * - Management, Admin, Marketing, Teknisi, CEO, dan Super Admin melihat semua.
 *
 * Hak UBAH tidak ikut melebar. Policy tetap memakai {@see queryOwnedFor()}
 * supaya sales hanya bisa mengubah customer miliknya, bukan seluruh customer
 * satu PT.
 */
final class CustomerAccess
{
    public static function canViewAll(User $user): bool
    {
        return $user->hasRole('super-admin')
            || $user->can('manage-sales-leads')
            || $user->can('manage-admin')
            || $user->can('view-admin')
            || $user->can('manage-marketing')
            || $user->can('view-marketing')
            || $user->can('manage-technician')
            || $user->can('view-technician')
            || $user->hasRole('ceo');
    }

    public static function isRestricted(User $user): bool
    {
        if (self::canViewAll($user)) {
            return false;
        }

        return $user->hasRole('sales')
            || PtAccess::userPts($user) !== []
            || $user->can('manage-inside-sales');
    }

    /**
     * PT (company) yang boleh dilihat user. Sales pemegang role PT hanya
     * melihat PT miliknya; user lain melihat semua PT.
     */
    public static function visiblePts(User $user): array
    {
        return PtAccess::userPts($user) ?: Lead::PT_GROUPS;
    }

    /**
     * Pilihan customer untuk transaksi baru: hanya customer aktif.
     * Record yang sedang dipakai transaksi lama boleh disertakan agar
     * form edit tidak kehilangan relasinya.
     *
     * @return Builder<Customer>
     */
    public static function activeQueryFor(User $user, ?int $includeArchivedId = null): Builder
    {
        return self::queryFor($user)->selectable($includeArchivedId);
    }

    /**
     * Scope baca customer: satu daftar per company (PT).
     *
     * @return Builder<Customer>
     */
    public static function queryFor(User $user): Builder
    {
        $query = Customer::query();

        if (! self::isRestricted($user)) {
            return $query;
        }

        $pts = PtAccess::userPts($user);

        if ($pts !== []) {
            // Customer milik company: seluruh PT yang dipegang. Customer lama
            // yang pt_group-nya masih kosong tetap ditampilkan agar tidak
            // "hilang" sebelum PT-nya dirapikan Admin.
            return $query->where(function (Builder $q) use ($pts) {
                $q->whereIn('customers.pt_group', $pts)
                    ->orWhereNull('customers.pt_group');
            });
        }

        // Sales polos / Inside Sales tanpa role PT: batas kepemilikan lama.
        return self::queryOwnedFor($user);
    }

    /**
     * Scope kepemilikan lama: hanya customer yang terhubung ke user.
     * Dipakai untuk hak ubah (policy) dan untuk akun tanpa role PT.
     *
     * @return Builder<Customer>
     */
    public static function queryOwnedFor(User $user): Builder
    {
        $query = Customer::query();

        if (! self::isRestricted($user)) {
            return $query;
        }

        $userId = (int) $user->id;
        $pts = PtAccess::userPts($user);
        $allowUnowned = $user->hasRole('sales') || $pts !== [];

        return $query->where(function (Builder $q) use ($userId, $allowUnowned, $pts) {
            $q->where('customers.created_by', $userId)
                ->orWhere('customers.sales_owner_id', $userId)
                ->orWhereHas('leads', fn ($lead) => $lead->where('assigned_to', $userId))
                ->orWhereHas('leads.proposals', fn ($proposal) => $proposal->where('created_by', $userId))
                ->orWhereHas('projects', fn ($project) => $project->where('sales_user_id', $userId))
                ->orWhereHas('leads.tasks', fn ($task) => $task->where('assigned_to', $userId))
                ->orWhereHas('followUps', fn ($followUp) => $followUp->where('created_by', $userId))
                ->orWhereHas('pocs', fn ($poc) => $poc->where('created_by', $userId));

            // Data lama tanpa pemilik tetap bisa dilihat Sales sampai diklaim
            // (lead/project/follow-up/POC pertama menjadi penanda pemiliknya).
            if ($allowUnowned) {
                $q->orWhere(function (Builder $orphan) use ($pts) {
                    $orphan->whereNull('customers.created_by')
                        ->whereDoesntHave('leads')
                        ->whereDoesntHave('projects')
                        ->whereDoesntHave('followUps')
                        ->whereDoesntHave('pocs');

                    if ($pts !== []) {
                        $orphan->where(fn ($w) => $w->whereIn('customers.pt_group', $pts)
                            ->orWhereNull('customers.pt_group'));
                    }
                });
            }
        });
    }

    /**
     * Scope tab "Klien Saya" di menu Inside Sales.
     *
     * Customer dianggap milik Inside Sales bila:
     * - ia membuat customer langsung, atau
     * - ada request (LeadTask) yang ditugaskan kepadanya, atau
     * - ada quotation yang ia buat.
     *
     * Quotation yang dibuat dari request Inside Sales selalu terhubung ke
     * LeadTask tersebut, jadi request yang sama tidak perlu dihitung dua kali.
     *
     * @return Builder<Customer>
     */
    public static function queryOwnedByInsideSales(User $user): Builder
    {
        $userId = (int) $user->id;

        return Customer::query()->where(function (Builder $q) use ($userId) {
            $q->where('customers.created_by', $userId)
                ->orWhere('customers.sales_owner_id', $userId)
                ->orWhereHas('leads.tasks', fn ($task) => $task->where('assigned_to', $userId))
                ->orWhereHas('leads.proposals', fn ($proposal) => $proposal->where('created_by', $userId));
        });
    }

    public static function canView(User $user, Customer $customer): bool
    {
        if (! self::isRestricted($user)) {
            return true;
        }

        return self::queryFor($user)->whereKey($customer->getKey())->exists();
    }

    /**
     * Apakah customer ini milik user (dasar hak ubah). Hanya kepemilikan;
     * izin tulis (manage-sales) dan batas PT tetap dicek CustomerPolicy.
     */
    public static function ownsCustomer(User $user, Customer $customer): bool
    {
        if (! self::isRestricted($user)) {
            return true;
        }

        return self::queryOwnedFor($user)->whereKey($customer->getKey())->exists();
    }
}
