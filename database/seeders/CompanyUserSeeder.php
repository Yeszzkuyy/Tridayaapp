<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Akun karyawan riil (sumber kebenaran versi-git).
 *
 * Dijalankan TERAKHIR di DatabaseSeeder agar assignment role di sini
 * menang atas migrasi RoleAndPermissionSeeder. Idempoten: aman di-rerun,
 * me-restore user yang terhapus/ter-soft-delete secara tidak sengaja.
 * Password hanya diset saat pembuatan — rerun TIDAK me-reset password.
 */
class CompanyUserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            // [nama, email, [roles...]] — role pertama = kolom role legacy
            // Role sales-<PT> mengunci tulis customer/lead ke PT itu (lihat App\Support\PtAccess).
            // User management tetap tanpa batas walau punya role sales-*.
            ['Victor GM', 'victor@tridayaapp.com', ['ceo']],
            ['Ardian Widhi Prabowo', 'ardian@tridayaapp.com', ['management', 'lead-technician', 'sales', 'sales-nti']],
            ['Christina Yoan', 'christina@tridayaapp.com', ['management', 'sales', 'sales-mgk']],
            ['Yanita', 'yanita@tridayaapp.com', ['management', 'sales', 'sales-nti']],
            ['Ayu', 'ayu@tridayaapp.com', ['management', 'sales', 'sales-tps']],
            ['Syifa', 'syifa@tridayaapp.com', ['lead-marketing']],
            ['Amir', 'amir@tridayaapp.com', ['lead-technician']],
            ['Anggie', 'anggie@tridayaapp.com', ['marketing']],
            ['Khairil', 'khairil@tridayaapp.com', ['technician']],
            ['Gilar', 'gilar@tridayaapp.com', ['technician']],
            ['Ardi', 'ardi@tridayaapp.com', ['technician']],
            ['Fanuel', 'fanuel@tridayaapp.com', ['technician']],
            // Deka: technician yang sementara pegang super-admin
            ['Deka', 'deka@tridayaapp.com', ['technician', 'super-admin']],
            ['Zero', 'zero@tridayaapp.com', ['technician']],
            ['Naufal', 'naufal@tridayaapp.com', ['technician']],
            ['Hanifah', 'hanifah@tridayaapp.com', ['admin']],
            ['Vanesha', 'vanesha@tridayaapp.com', ['estimator']],
            ['Adi Santosa', 'adi.santosa@tridayaapp.com', ['sales', 'sales-mgk']],
            ['Hendry', 'hendry@tridayaapp.com', ['sales', 'sales-mgk']],
            ['Irfan', 'irfan@tridayaapp.com', ['sales', 'sales-nti']],
            ['Deby', 'deby@tridayaapp.com', ['sales', 'sales-tps']],
            ['April', 'april@tridayaapp.com', ['admin']],
            ['Audi', 'audi@tridayaapp.com', ['inside-sales', 'sales', 'sales-nti']],
            ['Dini', 'dini@tridayaapp.com', ['inside-sales', 'sales', 'sales-nti']],
            ['Felisia', 'felisia@tridayaapp.com', ['sales', 'sales-wani']],
            ['Jeremy', 'jeremy@tridayaapp.com', ['sales', 'sales-nti']],
            ['Tsamara', 'tsamara@tridayaapp.com', ['sales', 'sales-nti']],
            ['Ryan', 'ryan@tridayaapp.com', ['technician']],
        ];

        // Jangan pernah menyimpan password literal di source. Operator boleh
        // memberi SEED_EMPLOYEE_PASSWORD sekali pakai; kalau kosong, tiap akun
        // baru mendapat secret acak yang ditampilkan sekali di console.
        $configuredPassword = trim((string) env('SEED_EMPLOYEE_PASSWORD', ''));
        $generatedPassword = $configuredPassword === '' ? Str::password(32) : null;
        $created = 0;

        foreach ($users as [$name, $email, $roles]) {
            $user = User::withTrashed()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make($configuredPassword !== '' ? $configuredPassword : $generatedPassword),
                    'role' => $roles[0],
                    'email_verified_at' => now(),
                ]
            );

            if ($user->wasRecentlyCreated) {
                $created++;
            }

            if ($user->trashed()) {
                $user->restore();
            }

            $user->syncRoles($roles);

            if ($user->role !== $roles[0]) {
                $user->forceFill(['role' => $roles[0]])->save();
            }
        }

        if ($generatedPassword !== null && $created > 0) {
            $this->command?->warn(
                "{$created} akun karyawan dibuat dengan password acak sementara: {$generatedPassword}\n".
                'Bagikan lewat kanal aman dan minta setiap karyawan menggantinya. '.
                'Set SEED_EMPLOYEE_PASSWORD untuk memakai satu password awal yang Anda pilih.'
            );
        }
    }
}
