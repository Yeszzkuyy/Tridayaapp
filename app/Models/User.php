<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable; // ← Tambahkan ini
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Concerns\HasConversations;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasConversations, HasFactory, HasPushSubscriptions, HasRoles, Notifiable, SoftDeletes; // ← Tambahkan SoftDeletes

    /**
     * Role yang dianggap teknisi untuk penugasan jadwal dan penerima
     * notifikasi jadwal. Role marketing/admin tidak termasuk.
     */
    public const TECHNICIAN_ROLES = ['technician', 'lead-technician', 'prakerin-technician'];

    protected $fillable = [
        'name',
        'initials',
        'email',
        'password',
        'password_changed_at',
        'avatar',
        'phone',
        'signature_path',
        'google_id',
        'google_avatar',
        'cover',
        'preferences',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'password_changed_at' => 'datetime',
            'preferences' => 'array',
        ];
    }

    public function preference(string $key, mixed $default = null): mixed
    {
        return data_get($this->preferences, $key, $default);
    }

    /**
     * Inisial untuk nomor quotation: pakai field `initials` bila sudah diisi,
     * kalau belum turunkan otomatis dari nama (huruf pertama 2 kata pertama).
     * Nama method sengaja bukan `initials()` agar tidak bentrok dengan kolom.
     */
    public function quotationInitials(): string
    {
        if (filled($this->getAttribute('initials'))) {
            return strtoupper(trim((string) $this->getAttribute('initials')));
        }

        $parts = preg_split('/\s+/u', trim((string) $this->name)) ?: [];
        $letters = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $letters .= mb_substr($part, 0, 1);
        }

        return strtoupper($letters) ?: 'X';
    }

    /**
     * Path absolut TTD digital untuk Dompdf; null bila belum diunggah.
     */
    public function signatureFilePath(): ?string
    {
        if (! filled($this->signature_path)) {
            return null;
        }

        $path = Storage::disk('public')->path($this->signature_path);

        return is_file($path) ? $path : null;
    }

    /**
     * TTD digital sebagai data URI Base64 supaya Dompdf selalu menampilkan
     * gambar tanpa bergantung pada path storage atau URL publik.
     */
    public function signatureDataUri(): ?string
    {
        $path = $this->signatureFilePath();

        if (! $path) {
            return null;
        }

        $contents = @file_get_contents($path);

        if ($contents === false || $contents === '') {
            return null;
        }

        $mime = @mime_content_type($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }

    /** True bila user memegang salah satu role teknisi. */
    public function isTechnician(): bool
    {
        return $this->hasAnyRole(self::TECHNICIAN_ROLES);
    }

    /** True bila user memegang role sales atau sales-{PT}. */
    public function isSales(): bool
    {
        return $this->roles()
            ->where('name', 'sales')
            ->orWhere('name', 'like', 'sales-%')
            ->exists();
    }

    /**
     * Penerima notifikasi jadwal teknisi: teknisi pelaksana dan super-admin
     * (pemilik sistem). Marketing/Admin biasa tidak termasuk.
     */
    public function canReceiveScheduleNotification(): bool
    {
        return $this->isTechnician() || $this->hasRole('super-admin');
    }

    /**
     * Notifikasi database memakai model app (App\Models\DatabaseNotification)
     * yang mem-broadcast realtime NotificationCreated saat baris dibuat.
     */
    public function notifications()
    {
        return $this->morphMany(DatabaseNotification::class, 'notifiable')->latest();
    }

    /**
     * true bila user sudah pernah mengganti password bawaannya sendiri
     * (via form password / reset). null = masih password awal → belum aman.
     */
    /**
     * URL foto avatar (mengutamakan upload lokal, fallback ke foto Google).
     */
    public function getAvatarUrlAttribute(): ?string
    {
        if ($this->avatar) {
            return asset('storage/'.$this->avatar);
        }

        if ($this->google_avatar) {
            return $this->google_avatar;
        }

        return null;
    }

    public function hasSecurePassword(): bool
    {
        return $this->password_changed_at !== null;
    }

    /**
     * true bila avatar user memakai border animasi (khusus founder).
     */
    public function hasAnimatedAvatarBorder(): bool
    {
        return $this->email === 'yehezkielmayogi.ptnti@gmail.com';
    }

    /**
     * Alasan akun ini TIDAK boleh dihapus (null = boleh).
     * Melindungi dari lockout & penghapusan massal tidak sengaja.
     * Alur hapus akun karyawan yang benar: keluarkan dari
     * CompanyUserSeeder, baru hapus.
     */
    public function deletionBlockReason(): ?string
    {
        $superAdminExists = Role::where('name', 'super-admin')->exists();

        if ($superAdminExists && $this->hasRole('super-admin') && static::role('super-admin')->count() <= 1) {
            return __('This is the only Super Admin. Promote another Super Admin before deleting this account.');
        }

        if (str_ends_with((string) $this->email, '@tridayaapp.com')) {
            Log::info('Penghapusan akun karyawan diblokir; keluarkan dulu dari CompanyUserSeeder.', [
                'user_id' => $this->getKey(),
            ]);

            return __('Employee accounts cannot be deleted here because they are linked to work records. If the employee is no longer active, remove their roles in Edit User to stop their access.');
        }

        return null;
    }
}
