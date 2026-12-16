# Panduan Worktree, Branch & Kebersihan Storage

Rujukan lengkap pelaksana aturan `AGENTS.md` §1.2 (folder kerja divisi) dan
§1.4. Aturan pokok tetap di `AGENTS.md`; dokumen ini berisi perintah dan
langkah operasionalnya.

## 1. Membuat folder divisi

Sekali per divisi, buat foldernya di `/var/www` dengan akses root:

```bash
sudo mkdir -p /var/www/3dyapp-<divisi>
sudo chown <user>:www-data /var/www/3dyapp-<divisi>
sudo chmod 2775 /var/www/3dyapp-<divisi>
```

Lalu dari folder utama jalankan:

```bash
scripts/worktree-divisi.sh <divisi>
```

Script menyiapkan branch `feature/div-<divisi>`, `.env` lokal (SQLite),
database divisi, symlink build, `composer install`, dan seed awal. Tambahkan
`--ringan` bila ingin membuat folder tanpa `composer install` dan seed (hemat
disk). Saat divisi mulai kerja, lengkapi dengan:

```bash
cd /var/www/3dyapp-<divisi>
composer install
php artisan key:generate
php artisan migrate --seed
```

Langkah manualnya kalau tidak memakai script:

```bash
git worktree add /var/www/3dyapp-<divisi> -b feature/div-<divisi> origin/main
cp /var/www/3dyapp/.env.example /var/www/3dyapp-<divisi>/.env
touch /var/www/3dyapp-<divisi>/database/database.sqlite
ln -s /var/www/3dyapp/public/build /var/www/3dyapp-<divisi>/public/build
cd /var/www/3dyapp-<divisi>
composer install
php artisan key:generate
php artisan migrate --seed
```

**Penting:** folder divisi memakai **database lokal (SQLite) di dalam folder
itu**, bukan database production. Database ini dipakai bersama oleh semua
orang di divisi tersebut. Jangan pernah menyalin atau mengarahkan `.env`
production ke folder divisi.

## 2. Serah terima dan menutup folder

**Serah terima antar orang di divisi yang sama:**

1. Yang selesai bekerja: commit + push branch divisi. Saat pertama kali branch
   dibuat, pakai `git push -u origin feature/div-<divisi>`.
2. Yang lanjut: `git pull` di folder divisi, baru mulai kerja.
3. Jangan meninggalkan folder dalam keadaan berubah tetapi belum di-commit.

**Menutup folder setelah divisi selesai** (semua pekerjaan sudah merge dan
folder tidak dipakai lagi):

```bash
git worktree remove /var/www/3dyapp-<divisi>
git branch -d feature/div-<divisi>
git push origin --delete feature/div-<divisi>
git worktree prune
```

Folder yang masih dipakai untuk pekerjaan berikutnya **jangan dihapus**;
cukup tarik `main` terbaru ke branch divisi.

**DILARANG memakai folder milik divisi lain tanpa izin pemiliknya.**
Satu folder = satu divisi = satu branch sampai divisi itu selesai.

## 3. Kebersihan storage & worktree (anti-30GB)

Kenapa bengkak: tiap worktree menduplikat `vendor/` (~390MB) +
`node_modules/` (~620MB) ≈ 1GB. 30 worktree ≈ 30GB.

1. Maks **9 folder kerja divisi aktif**, belum termasuk folder utama
   `/var/www/3dyapp`. Lebih dari itu: hapus dulu sebelum bikin baru.
2. **Dilarang** folder `*.bak` di `/var/www/` — backup cukup via
   `git push`, bukan copy folder.
3. Worktree non-aktif > 7 hari: hapus `vendor/` + `node_modules/`-nya
   saja (hemat ~1GB/worktree, bisa `composer install` /
   `npm install` lagi). Jangan hapus branch-nya.
4. `laravel.log` > 10MB wajib truncate (`: > storage/logs/laravel.log`).
   Dilarang commit file log.
5. Setiap selesai hapus worktree: wajib `git worktree prune`.
6. Cek bulanan: `git worktree list` +
   `git branch --merged main` — yang sudah merge langsung hapus, termasuk
   branch di origin (`git push origin --delete <branch>`).

Cek cepat:

```bash
git worktree list --verbose
du -sh /var/www/3dyapp-*/vendor /var/www/3dyapp-*/node_modules 2>/dev/null | sort -rh | head
ls -lh storage/logs/laravel.log
```

## 4. Siklus hidup branch (kapan bikin, kapan hapus)

1. Bikin branch hanya dari `main` yang sudah `git pull` terbaru.
2. Branch eksperimen (login/sidebar/profile/notif): maksimal **1 aktif**,
   umur max **7 hari**.
3. Sudah merge ke `main` → hapus max 1 minggu:
   `git branch -d <branch> && git push origin --delete <branch>`.
4. Worktree `ahead` (punya commit belum di-merge): cek isi dulu
   (`git log main..<branch> --oneline`), merge yang relevan,
   discard sisanya — baru hapus worktree-nya.
5. Dilarang bikin worktree baru tanpa entry di tabel `AGENTS.md` §1.2.
