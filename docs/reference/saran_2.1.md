# saran_2.1 — Evaluasi Hasil Revisi & Saran Lanjutan: Halaman Login (Tampilan HP)

> Lanjutan dari `saran_2.md`. Dokumen ini mengevaluasi hasil revisi terbaru dan memberi saran perbaikan yang tersisa sebagai **bahan pertimbangan**.
> Dasar analisis: screenshot viewport responsif **374 × 842** (Firefox responsive mode), kursor aktif di field Email.
> Semua ukuran adalah **perkiraan dari screenshot** dan perlu diverifikasi di perangkat nyata.

---

## 1. Ringkasan Evaluasi

| Aspek | saran_2 (sebelum) | saran_2.1 (sekarang) |
|---|---|---|
| Penilaian keseluruhan | ±7/10 | **±8/10** |
| Tinggi hero (header biru) | ±350px (≈40% layar) | **±85px (≈10% layar)** |
| Form muat tanpa scroll | Berisiko (tertutup keyboard) | **Ya**, semua elemen terlihat |
| Tinggi input | ±54px | ±48–50px (sesuai target) |
| Jarak antar field | Longgar (±46px) | Rapat dan proporsional |
| Headline bersaing | Ya (tagline vs judul) | **Tidak**, judul jadi fokus |
| Ruang kosong di bawah | Tidak ada | **±260px (≈30% layar)** |
| Teks sekunder | Kecil & redup | **Belum berubah** |

**Kesimpulan:** masalah utama pada saran_2 (form tertutup keyboard, hero terlalu besar) **sudah teratasi**. Yang tersisa adalah keseimbangan layout pada kondisi awal dan beberapa detail polish.

---

## 2. Yang Sudah Berhasil (Pertahankan)

- Header ringkas (±85px) dengan logo + nama aplikasi; lengkungan bawah header mempertahankan karakter brand.
- Semua elemen terlihat tanpa scroll: Email, Password, Ingat saya, Masuk, Google.
- Judul "Selamat datang kembali" menjadi titik fokus utama.
- Fokus ring pada field Email jelas.
- Margin kiri-kanan (±21px) dan proporsi tombol sudah baik.

---

## 3. Temuan yang Masih Perlu Ditangani

### 3.1 Ruang kosong ±260px di bagian bawah (prioritas tinggi, bergantung kondisi)

Pertanyaan penentu: **screenshot ini kondisi awal atau kondisi saat mengetik?** (Ada kursor di field Email, jadi kemungkinan saat mengetik.)

| Skenario | Penilaian | Tindakan |
|---|---|---|
| **Kondisi saat mengetik** (ilustrasi sengaja mengecil, Opsi A di saran_2) | Wajar. Ruang kosong akan terisi keyboard HP (±300–350px) | Tidak ada, cukup verifikasi di perangkat nyata |
| **Kondisi awal / default** | Layout terasa menumpuk di atas dan timpang | Pilih salah satu dari opsi 3.1.1 |

#### 3.1.1 Opsi mengatasi ruang kosong pada kondisi awal

| Opsi | Deskripsi | Pro | Kontra |
|---|---|---|---|
| **1. Ilustrasi kecil di kondisi awal, menciut saat fokus** (disarankan) | Hero ±160–180px saat awal, menyusut ke ±85px saat field difokuskan | Memakai ruang kosong dengan tepat; kesan visual kembali; konsisten dengan Opsi A | Perlu logika fokus/keyboard |
| 2. Pusatkan form secara vertikal | Blok form diposisikan di tengah area tersedia (`justify-content: center`) | Sederhana, tanpa aset baru | Saat keyboard muncul, form bisa bergeser; perlu dinonaktifkan saat fokus |
| 3. Footer penyeimbang | Teks kecil di dasar halaman (mis. "Butuh bantuan? Hubungi admin" atau versi aplikasi) | Fungsional, mudah | Tidak menyelesaikan timpang visual sepenuhnya |
| 4. Kombinasi 2 + 3 | Form agak ke tengah, footer menempel di dasar | Seimbang tanpa aset baru | Dua pengaturan yang harus dijaga bersamaan |

Spesifikasi untuk Opsi 1:
- Tinggi hero awal: `clamp(140px, 22dvh, 200px)`; ketika input fokus, menyusut ke ±48–85px dengan transisi ≤ 200ms.
- Gunakan `dvh` (bukan `vh`).
- Hormati `prefers-reduced-motion`.
- Ilustrasi SVG/WebP < 30 KB.

### 3.2 Teks sekunder masih kecil dan redup (prioritas sedang)

| Teks | Masalah | Saran |
|---|---|---|
| "Masuk ke akun 3DY Anda" | Kecil, kontras rendah | 13–14px, `--text-secondary` |
| "atau lanjutkan dengan" | Kecil, kontras rendah | 12–13px, `--text-tertiary` atau lebih terang bila gagal kontras |
| "Ingat saya" | Cukup kecil | 14px, `--text-secondary` |

Kontras minimum 4,5:1 (lihat `PLAN_global_typography_and_color_tokens.md`).

### 3.3 Spasi antar kata terlihat rapat (prioritas sedang)

Pada teks kecil seperti "Masuk ke akun…" dan "atau lanjutkan dengan", kata-kata terlihat menempel.
- Periksa `letter-spacing` dan `word-spacing`; kembalikan ke nilai normal (0).
- Periksa apakah ada `tracking-tight`/letter-spacing negatif yang diwarisi dari judul.
- Pastikan font Plus Jakarta Sans termuat benar (fallback font bisa mengubah kerning).

### 3.4 Checkbox "Ingat saya" (prioritas sedang)

- Ukuran ±18px dengan border redup; area sentuh kecil.
- Saran: ikon 20px, border jelas (`--border` yang lolos kontras 3:1), **area sentuh ≥ 44px tinggi**, klik pada label ikut mencentang, fokus ring terlihat.
- Tautan "Lupa password?" juga diberi tinggi sentuh ≥ 44px (padding vertikal, tanpa menambah ukuran teks).

### 3.5 Efek kilau pada field Email yang fokus (prioritas rendah)

Ada titik terang di tengah sisi atas dan bawah field saat fokus.
- Jika disengaja sebagai efek brand: pertahankan, pastikan konsisten pada semua field.
- Jika tidak disengaja: ganti dengan ring fokus solid 2px (`--accent-text`) agar bersih dan terbaca jelas.

### 3.6 Latar gradasi bergaris gelap vertikal (prioritas rendah)

Garis-garis gelap di area form membuat latar terkesan "kotor", dan tampak ada kesan batas samar di bawah tombol Google (sekitar tengah-bawah layar).
- Verifikasi di layar langsung: apakah gradasi berhenti di satu titik?
- Haluskan: pastikan latar menutupi seluruh tinggi halaman (`min-height: 100dvh`) dan kurangi kontras garis gelap, atau ganti dengan gradasi lembut satu arah.

---

## 4. Ringkasan Spesifikasi Target (Setelah Perbaikan)

| Elemen | Target |
|---|---|
| Hero kondisi awal | ±160–180px (Opsi 1) atau ±85px (jika tanpa ilustrasi) |
| Hero saat fokus | ±48–85px (logo saja) |
| Judul "Selamat datang kembali" | 24px, weight 700, letter-spacing normal |
| Subjudul | 13–14px, `--text-secondary` |
| Label field | 13–14px, weight 500, `--text-secondary` |
| Input | tinggi 48px, font 16px, ring fokus solid |
| Baris Ingat saya / Lupa password | area sentuh ≥ 44px |
| Tombol Masuk & Google | tinggi 48–52px |
| Teks divider | 12–13px, kontras ≥ 4,5:1 |
| Ruang di bawah tombol Google | terisi oleh ilustrasi/footer/penyeimbang (kondisi awal) |

---

## 5. Prioritas

| Prioritas | Perbaikan | Dampak |
|---|---|---|
| Tinggi | Tentukan dan atasi keseimbangan layout kondisi awal (3.1) | Tampilan tidak timpang |
| Sedang | Ukuran & kontras teks sekunder (3.2) | Keterbacaan, aksesibilitas |
| Sedang | Spasi antar kata (3.3) | Kerapian teks |
| Sedang | Checkbox & tautan: area sentuh (3.4) | Kemudahan sentuh di HP |
| Rendah | Efek kilau field fokus (3.5) | Kebersihan visual |
| Rendah | Gradasi latar & seam (3.6) | Polish |

---

## 6. Checklist Pengujian Lanjutan

- [ ] Bandingkan **kondisi awal vs kondisi fokus** pada layar 360×640, 360×740, 374×842, 390×844, 412×915.
- [ ] Keyboard terbuka: Password dan tombol Masuk tetap terlihat tanpa scroll berlebihan.
- [ ] Kondisi awal: tidak ada ruang kosong > ±15% tinggi layar di bawah tombol Google (atau terisi elemen penyeimbang).
- [ ] Teks sekunder ≥ 12px dan kontras ≥ 4,5:1.
- [ ] Spasi antar kata normal pada semua teks kecil.
- [ ] Area sentuh checkbox dan "Lupa password?" ≥ 44px.
- [ ] Ring fokus jelas dan konsisten pada Email & Password.
- [ ] Latar gradasi menutupi seluruh tinggi halaman tanpa seam.
- [ ] Landscape: halaman tetap dapat digunakan.
- [ ] Animasi menyusut mati jika `prefers-reduced-motion` aktif.

---

## 7. Langkah Selanjutnya

1. Jawab pertanyaan penentu di 3.1 (kondisi awal vs mengetik) dengan membuka halaman di HP sungguhan.
2. Pilih opsi di 3.1.1 jika kondisi awal timpang.
3. Terapkan poin 3.2–3.4 (perbaikan cepat, hampir tanpa risiko).
4. Minta dibuatkan **plan implementasi untuk AI Agent** dari `saran_2.md` + `saran_2.1.md` setelah keputusan final.

---

## 8. Catatan

- Warna dan tipografi mengikuti token pada `PLAN_global_typography_and_color_tokens.md` (Plus Jakarta Sans/Outfit, ukuran minimum 12px, tanpa opacity pada teks).
- Tidak ada perubahan pada logika autentikasi (login, Google OAuth, lupa password, ingat saya); semua saran hanya menyangkut tampilan dan interaksi.
