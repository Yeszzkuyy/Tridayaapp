# saran_2 — Bahan Pertimbangan: Halaman Login (Tampilan HP)

> Dokumen ini bukan instruksi final untuk agent. Ini **bahan pertimbangan** untuk memilih opsi terbaik pada halaman login 3DY App di ukuran HP.
> Setelah opsi dipilih, dokumen ini bisa dijadikan dasar untuk membuat plan implementasi (format sama seperti plan sebelumnya).
> Dasar analisis: screenshot halaman login pada viewport responsif **442 × 875** (Firefox responsive mode).

---

## 1. Ringkasan Temuan

| Aspek | Penilaian | Catatan singkat |
|---|---|---|
| Tampilan visual keseluruhan | Baik | Rapi, profesional, konsisten dengan brand biru |
| Ukuran tiap form | **Tidak terlalu besar** | Input ±54px, tombol ±52px: nyaman untuk jempol, bisa sedikit dirapatkan |
| Porsi ilustrasi | **Terlalu besar** | Area biru (logo + tagline + ilustrasi) ±350px ≈ **40% tinggi layar** |
| Total tinggi susunan halaman | **Masalah utama** | Saat keyboard HP muncul (±300–350px), password & tombol Masuk berisiko tertutup |
| Teks sekunder | Terlalu kecil/redup | "Masuk ke akun 3DY Anda", "atau lanjutkan dengan" |
| Relevansi ilustrasi | Generik | Gaya "tim bekerja + jendela kode", kurang menggambarkan Sales/Quotation/Project |

**Kesimpulan:** bukan form yang perlu dikecilkan drastis, melainkan **tinggi hero (ilustrasi) yang perlu dikendalikan**, terutama saat keyboard aktif.

---

## 2. Masalah Objektif pada Ilustrasi

1. **Memakan ±40% tinggi layar** untuk halaman yang tugas utamanya hanya mengisi dua field.
2. **Keyboard**: di HP sungguhan tinggi efektif lebih kecil dari 875px (address bar), dan keyboard menghabiskan ±300–350px lagi, tersisa ±450–500px. Ilustrasi + field email bisa menghabiskan hampir semuanya.
3. **Dua headline bersaing**: tagline "Menghubungkan orang, project, dan operasional." vs judul "Selamat datang kembali".
4. **Gaya generik**: ilustrasi orang/tim bekerja bisa dipakai produk apa saja; elemen `</>` kurang relevan untuk aplikasi bisnis.
5. **Detail kecil**: tanda `+` dekoratif hampir menempel di kata "operasional."; ada garis vertikal kecil di dasar ilustrasi (kemungkinan artefak gambar).

---

## 3. Opsi untuk Ilustrasi (Pilih Satu)

### Opsi A — Ilustrasi Mengecil Saat Mengetik (rekomendasi)

**Konsep:** Tampil ringkas saat awal (±160–180px). Saat user fokus ke field, area biru menciut menjadi header ringkas (hanya logo, ±48–56px) dengan transisi halus.

| Pro | Kontra |
|---|---|
| Tetap menarik di kesan pertama | Perlu logika tambahan (deteksi fokus/keyboard) |
| Form selalu terlihat saat keyboard muncul | Perlu pengujian di beberapa perangkat |
| Aset ilustrasi lama tetap bisa dipakai | Transisi harus halus agar tidak "melompat" |

**Spesifikasi:**
- Tinggi hero awal: `clamp(140px, 22dvh, 200px)` (maks ±25% tinggi layar).
- Gunakan unit `dvh` (bukan `vh`) agar aman terhadap address bar mobile.
- Saat input fokus: hero menyusut ke ±48–56px (logo saja), ilustrasi dan tagline disembunyikan.
- Format ilustrasi: SVG atau WebP, target < 30 KB.
- Hormati `prefers-reduced-motion` (tanpa animasi menyusut jika diminta).

---

### Opsi B — Tanpa Ilustrasi di Mobile

**Konsep:** Di layar HP hanya logo + satu baris tagline pendek di atas latar gradasi biru. Ilustrasi hanya tampil di tablet/desktop.

| Pro | Kontra |
|---|---|
| Paling cepat dimuat dan paling sederhana | Kesan visual kurang "hidup" |
| Form selalu muat, tanpa logika tambahan | Aset ilustrasi tidak termanfaatkan di mobile |
| Paling stabil di semua perangkat | Beda tampilan mobile vs desktop |

---

### Opsi C — Ganti Gaya Ilustrasi (Kartu UI Mengambang)

**Konsep:** Ganti ilustrasi orang dengan komposisi kartu UI mengambang (mini grafik, notifikasi, kartu quotation) berwarna brand, lebih relevan dengan produk.

| Pro | Kontra |
|---|---|
| Lebih relevan dan terasa modern | Butuh desain aset baru |
| Bisa dibuat ringan (SVG/CSS) | Tetap perlu ditangani tingginya (digabung dengan Opsi A/B) |
| Memperkuat identitas produk | Waktu pengerjaan paling lama |

> Opsi C sebaiknya **dikombinasikan** dengan A atau B (mengatasi tinggi), bukan berdiri sendiri.

---

## 4. Perbandingan Opsi

Skor 1–5 (5 = terbaik).

| Kriteria | A. Mengecil saat mengetik | B. Tanpa ilustrasi | C. Gaya baru (saja) |
|---|---|---|---|
| Form tidak tertutup keyboard | 5 | 5 | 2 |
| Kesan visual / branding | 4 | 2 | 5 |
| Kemudahan implementasi | 3 | 5 | 2 |
| Kecepatan muat | 4 | 5 | 4 |
| Risiko bug lintas perangkat | 3 | 5 | 4 |
| Relevansi terhadap produk | 3 | 2 | 5 |
| **Total (dari 30)** | **22** | **24** | **22** |

**Cara membaca:**
- Mau **paling aman & cepat** → **B**.
- Mau **seimbang antara tampilan & fungsi** → **A** (rekomendasi saya karena visual tetap dipertahankan).
- Mau **identitas visual paling kuat** dan siap investasi desain → **A + C** (gaya baru dengan perilaku mengecil).

Rekomendasi bertahap: **A sekarang**, lalu evaluasi **C** untuk iterasi berikutnya.

---

## 5. Ukuran Form (Berlaku untuk Semua Opsi)

| Elemen | Saat ini | Penilaian | Saran |
|---|---|---|---|
| Tinggi input | ±54px | Sedikit besar | **48px** (minimum aman 44px) |
| Tombol "Masuk" | ±52px | Baik | 48–52px |
| Tombol "Masuk dengan Google" | ±48px | Baik | 48px, selaras dengan tombol Masuk |
| Margin kiri-kanan | ±21px | Baik | 20–24px |
| Jarak antar field | ±46px | Agak longgar | ±16–20px |
| Font di dalam input | ±16px | Benar | **Jangan < 16px** (cegah zoom otomatis iOS) |

### Estimasi tinggi susunan (layar 360×740, tanpa keyboard, Opsi A)

| Bagian | Tinggi (px) |
|---|---|
| Header logo | 56 |
| Ilustrasi | 160–180 |
| Judul + subjudul | 64 |
| 2 field (label + input + jarak) | ±168 |
| "Ingat saya" / "Lupa password?" | 32 |
| Tombol Masuk | 48 |
| Divider "atau lanjutkan dengan" | 32 |
| Tombol Google | 48 |
| Padding total | ±60 |
| **Total** | **±690** (muat di 740) |

**Saat keyboard terbuka** (ilustrasi tersembunyi): header 48 + judul 56 + field 168 + baris Ingat saya 32 + tombol Masuk 48 ≈ **350px**, masuk dalam sisa layar.

---

## 6. Perbaikan Kecil Lain (Independen dari Opsi)

| # | Perbaikan | Alasan |
|---|---|---|
| 1 | Naikkan ukuran & kontras teks sekunder ("Masuk ke akun 3DY Anda", "atau lanjutkan dengan") ke ≥ 12–13px dan warna sekunder/tersier dari token | Terlalu samar |
| 2 | Perbesar area sentuh checkbox "Ingat saya" (≥ 44px, klik label juga mencentang) dan perjelas border | Area kecil, border samar |
| 3 | Beri tinggi sentuh cukup pada tautan "Lupa password?" | Sulit diketuk |
| 4 | Kembalikan letter-spacing judul ke normal (0) | Kata terlihat menempel |
| 5 | Atribut input: `type="email"`, `inputmode="email"`, `autocomplete="username"` / `"current-password"`, `autocapitalize="none"` | Pengisian otomatis & password manager bekerja |
| 6 | Error tampil dekat field + auto-scroll ke field bermasalah | Bukan hanya toast |
| 7 | State loading pada tombol Masuk (spinner, disabled) | Cegah klik ganda |
| 8 | Rapikan elemen dekoratif (`+` yang menempel teks, garis vertikal kecil di ilustrasi) | Kebersihan visual |
| 9 | Kurangi persaingan headline: tagline satu baris, lebih kecil dari judul form (≈16px), atau hilangkan di mobile | Fokus visual |
| 10 | Hormati `prefers-reduced-motion` | Aksesibilitas |

---

## 7. Prioritas Keseluruhan

| Prioritas | Perbaikan | Dampak |
|---|---|---|
| Tinggi | Kendalikan tinggi hero (Opsi A/B), pakai `dvh` | Form tidak tertutup keyboard |
| Tinggi | Input 48px + rapatkan jarak antar field | Semua muat di layar kecil |
| Sedang | Atasi dua headline yang bersaing | Fokus visual |
| Sedang | Kontras/ukuran teks sekunder, area sentuh checkbox & link | Keterbacaan & aksesibilitas |
| Rendah | Ganti gaya ilustrasi (Opsi C), atribut input, state loading, rapikan dekorasi | Polish |

---

## 8. Cara Memutuskan (Panduan Cepat)

1. **Uji kondisi nyata dulu**: buka halaman login di HP sungguhan (atau emulator dengan keyboard), fokus ke field Password. Jika tombol "Masuk" tertutup, perbaikan tinggi hero **wajib**.
2. Tentukan **sumber daya**:
   - Sedikit waktu → Opsi **B**.
   - Waktu cukup, ingin visual tetap → Opsi **A**.
   - Ada desainer dan ingin branding lebih kuat → **A + C**.
3. Putuskan **perilaku tablet/desktop**: ilustrasi tetap tampil penuh atau mengikuti mobile.
4. Setelah memilih, minta dibuatkan **plan implementasi** (format agent) berdasarkan opsi terpilih.

---

## 9. Checklist Pengujian (Berlaku untuk Semua Opsi)

- [ ] Layar 360×640, 360×740, 390×844, 412×915 (Android/iOS umum).
- [ ] Keyboard terbuka: field Password dan tombol Masuk tetap terlihat tanpa scroll berlebihan.
- [ ] Rotasi landscape: halaman tetap bisa digunakan (scroll boleh, tidak terpotong).
- [ ] Teks input ≥ 16px; tidak ada zoom otomatis di iOS saat fokus.
- [ ] Password manager mengisi email & password dengan benar.
- [ ] Kontras teks sekunder ≥ 4,5:1.
- [ ] Area sentuh elemen interaktif ≥ 44×44px.
- [ ] Tombol Masuk menampilkan loading dan tidak bisa diklik ganda.
- [ ] Pesan error terlihat dekat field.
- [ ] Animasi mengecil mati jika `prefers-reduced-motion` aktif.
- [ ] Tidak ada scroll horizontal.

---

## 10. Catatan

- Semua ukuran adalah **perkiraan dari screenshot** (viewport 442×875) dan perlu diverifikasi pada perangkat nyata.
- Warna dan tipografi mengikuti token pada `PLAN_global_typography_and_color_tokens.md` (font Plus Jakarta Sans/Outfit, ukuran minimum 12px, tanpa opacity pada teks).
- Tidak ada perubahan pada logika autentikasi (login, Google OAuth, lupa password, ingat saya); semua saran hanya menyangkut tampilan dan interaksi.
