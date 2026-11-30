<?php

namespace App\Livewire;

use App\Enums\ProjectStatus as ProjectStatusEnum;
use App\Models\Customer;
use App\Support\CustomerAccess;
use Illuminate\Support\Collection;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Kartu "Newest Customers" di general dashboard.
 *
 * Dua jalur pembaruan:
 * 1. Realtime — Reverb mengirim `customer.changed` ke channel privat
 *    `dashboard`; Alpine di view memanggil `$wire.$refresh()` sehingga daftar
 *    dirender ulang dengan batas akses user yang sedang login.
 * 2. Fallback — `wire:poll.60s.visible` menjaga kartu tetap segar bila
 *    websocket/Reverb sedang tidak tersedia.
 */
class DashboardLatestCustomers extends Component
{
    #[On('dashboard-latest-customers-refresh')]
    public function refreshCard(): void
    {
        // Render ulang otomatis dijalankan Livewire setelah method ini selesai.
    }

    public function render()
    {
        return view('livewire.dashboard-latest-customers', [
            'latestCustomers' => $this->latestCustomers(),
        ]);
    }

    /**
     * 4 customer non-prospek terakhir sesuai batas akses user.
     * Sales tetap hanya melihat customer miliknya.
     *
     * @return Collection<int, Customer>
     */
    private function latestCustomers(): Collection
    {
        $user = auth()->user();

        if (! $user) {
            return collect();
        }

        return CustomerAccess::queryFor($user)
            ->where('status', '!=', 'lead')
            ->withCount(['projects' => fn ($query) => $query->whereHas('status', fn ($status) => $status->whereIn('name', [
                ProjectStatusEnum::Open->value,
                ProjectStatusEnum::OnProgress->value,
            ]))])
            ->latest()
            ->take(4)
            ->get();
    }
}
