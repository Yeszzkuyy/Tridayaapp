# CODE_STANDARDS.md

Dokumen ini merangkum standar kualitas kode backend 3DY App. Isinya sengaja
ringkas supaya bisa dipakai harian tanpa membaca seluruh kode.

## 1. Standar Kualitas Kode Backend (ringkas)

**Status:** Berlaku.
**Berlaku untuk:** `app/`, `routes/`, `database/`, `tests/`.
**Relasi:** `AGENTS.md` §4 (database) dan §5 (commit), `DESIGN_SYSTEM.md`
(UI/UX), `docs/reference/TENTANG-WEBSITE.md` (gambaran produk).

### 1.1 Empat kewajiban yang selalu berlaku

1. **Test lulus.** Jalankan `php artisan test` atau test terkait sebelum commit
   dan merge.
2. **Pint dianjurkan, tidak memblokir commit.** Rapikan file PHP yang berubah
   dengan `vendor/bin/pint --dirty` sebelum commit. Hook commit saat ini belum
   menjalankan Pint otomatis; kalau masih ada masalah gaya, commit tetap boleh
   jalan dan dirapikan di commit berikutnya.
3. **Struktur dan penamaan mengikuti modul Customer.** Ini contoh acuan yang
   sudah rapi di repo.
4. **AI dilarang menjalankan perintah destruktif tanpa bertanya dulu.** Contoh:
   `migrate:fresh`, `migrate:refresh`, `db:wipe`, `DROP DATABASE`, `DROP TABLE`,
   hapus data atau file massal, force push, dan `git reset --hard`.

Aturan tambahan: kalau butuh perintah di luar kebiasaan, jelaskan dulu apa yang
akan terhapus dan tunggu persetujuan.

---

### 1.2 Struktur dan penamaan: ikuti modul Customer

| Bagian | Tugas | Contoh |
|---|---|---|
| Route | Alamat halaman dan aksi | `routes/web.php`, nama `customers.*` |
| Controller | Terima request, cek hak akses, validasi, panggil service | `CustomerController` |
| Policy | Menentukan boleh atau tidak untuk objek tertentu | `CustomerPolicy` |
| Support | Batas data per Sales dan per PT | `CustomerAccess`, `PtAccess` |
| Service | Aturan bisnis, transaksi, operasi banyak tabel | `CustomerArchiveService`, `CustomerContactService` |
| Model | Relasi, scope, konstanta | `Customer` |
| Test | Bukti aturan berjalan | `CustomerSubmitTest`, `CustomerPtTest` |

Aturan singkat:

1. Aturan bisnis tidak ditulis panjang di controller. Pindahkan ke service.
2. Service tidak mengatur response halaman. Kalau aturan dilanggar, hasilnya
   pesan 422.
3. Policy tidak cukup hanya cek permission. Kepemilikan data dan PT tetap
   diperiksa.
4. Controller besar yang sudah ada adalah warisan, bukan contoh. Perbaiki
   bertahap saat file itu disentuh.

Penamaan:

| Jenis | Pola | Contoh |
|---|---|---|
| Controller | `<Objek>Controller` | `CustomerController` |
| Service | `<Objek><Kegiatan>Service` | `QuotationNumberService` |
| Policy | `<Objek>Policy` | `ProposalPolicy` |
| Test | `<Modul><Perilaku>Test` | `LeadPipelineTest` |
| Route | `<divisi>.<menu>.<aksi>` | `proposals.ready` |
| Permission | `manage-<area>` untuk tulis, `view-<area>` untuk baca | `manage-admin` |
| Database | `snake_case` plural, foreign key `_id` | `customer_contacts`, `customer_id` |

---

### 1.3 Kapan perlu review AI terpisah

Review oleh sesi AI lain hanya wajib untuk perubahan sensitif:

1. **Hak akses:** policy, permission, kepemilikan data, batas PT.
2. **Uang dan invoice:** nominal, pembayaran, status invoice, margin, PO.
3. **Migrasi database:** tabel, kolom, index, relasi.
4. **Status dan alur bisnis:** lead, quotation, PO, project, BAST, invoice.

Perubahan biasa cukup dengan test lulus. Contoh: perbaikan teks, tampilan,
filter daftar, atau query yang tidak menyentuh empat area di atas.

**Catatan review wajib.** Hasil review perubahan sensitif disimpan di body
commit atau `docs/reviews/<nama-paket>.md`. Isinya: keputusan (setuju, setuju
dengan catatan, atau minta perbaikan) dan temuan. Tanpa catatan itu, perubahan
sensitif dianggap belum direview. Reviewer hanya membaca dan menulis temuan,
tidak mengubah kode.

---

### 1.4 Checklist review untuk perubahan sensitif

**Hak akses**

- [ ] Setiap aksi ubah data memanggil pengecekan hak akses.
- [ ] Kepemilikan data dan PT diperiksa, bukan hanya nama role.
- [ ] Role yang tidak berhak mendapat 403, sudah ada test negatifnya.
- [ ] Menu baca dan menu tulis tidak tertukar.

**Uang dan invoice**

- [ ] Nominal, diskon, pajak, dan margin dihitung di satu tempat.
- [ ] Status invoice dan pembayaran mengikuti aturan yang ada.
- [ ] Operasi yang mengubah uang berjalan dalam transaksi.
- [ ] Ada test untuk nilai nol, sebagian, dan lunas.

**Migrasi database**

- [ ] File migrasi baru, bukan mengedit yang sudah merge.
- [ ] Perubahan hanya menambah, tidak menghapus tanpa persetujuan.
- [ ] Foreign key dan index ikut dipertimbangkan.
- [ ] Tidak ada perintah reset database.

**Alur bisnis**

- [ ] Status dan gate mengikuti `AGENTS.md` §7.
- [ ] Quotation accepted, PO verified, convert sekali, dan invoice tidak
      dilanggar.
- [ ] Pelanggaran aturan menghasilkan 422, bukan error 500.
- [ ] Perubahan status penting menulis aktivitas dan notifikasi.

**Test dan kebersihan**

- [ ] Aturan baru punya test berhasil, ditolak, dan batas.
- [ ] Test lulus bersama seluruh suite.
- [ ] Tidak ada `dd()`, `dump()`, `console.log`, atau kode mati.
- [ ] Commit kecil, satu divisi, dan ada kartu Plane.
- [ ] Catatan review tersimpan di body commit atau
      `docs/reviews/<nama-paket>.md`.

**Keputusan review:** setuju, setuju dengan catatan, atau minta perbaikan.
Temuan kritis wajib diperbaiki lalu direview ulang. Reviewer hanya membaca dan
menulis temuan, tidak mengubah kode.

---

### 1.5 Test wajib untuk aturan bisnis dan hak akses

1. Setiap aturan bisnis wajib punya test.
2. Setiap pengecekan hak akses wajib punya test positif dan negatif.
3. Perbaikan bug dimulai dari test yang gagal, lalu diperbaiki sampai lulus.
4. Test memeriksa status response, isi database, dan efek samping. Bukan hanya
   teks halaman.

Contoh acuan yang sudah ada:

| Aturan | Test |
|---|---|
| Lead hanya naik tahap setelah ada follow-up | `LeadPipelineTest` |
| Quotation hanya boleh dikonversi sekali | `ProposalConvertUniqueTest` |
| Invoice dan pembayaran | `InvoiceHandoffTest`, `AdminInvoicePaymentTest` |
| Admin Panel hanya Super Admin | `AdminPanelSecurityTest` |
| Batas customer per PT | `CustomerPtTest` |

---

### 1.6 Ditunda

Bagian ini dicatat, bukan dihapus. Dijalankan setelah disepakati waktunya.

| Bagian | Alasan ditunda |
|---|---|
| PHPStan/Larastan dan baseline | Repo belum punya config dan masih banyak temuan awal |
| CI otomatis untuk Pint, PHPStan, dan test | Belum ada workflow PHP, baru JS |
| Perapian Pint seluruh repo | Diff besar dan berisiko konflik dengan worktree lain |

Saat bagian ini dijalankan, aturannya mengikuti rencana awal: PHPStan mulai
level rendah dengan baseline, CI menahan merge, dan perapian repo jadi commit
terpisah setelah worktree lain merge.
