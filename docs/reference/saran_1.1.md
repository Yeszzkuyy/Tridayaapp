# Saran 1.1 — Evaluasi Hasil Implementasi Login Mobile 3DY App

> Dokumen ini merupakan evaluasi lanjutan dari Saran 1 setelah rekomendasi awal diterapkan. Fokusnya adalah menilai hasil implementasi terbaru dan menentukan penyempurnaan berikutnya, bukan melakukan redesign total.

## 1. Konteks dan Tujuan

Pada implementasi terbaru dengan viewport sekitar **374 × 842 px**, area hero telah dipersingkat. Headline dan ilustrasi besar tidak lagi terlihat; area branding kini lebih ringkas dan hanya menampilkan logo serta nama 3DY App.

Perubahan ini membuat form lebih cepat terlihat dan mengurangi dominasi dekorasi. Namun, komposisi baru masih menyisakan ruang kosong cukup besar di bagian bawah layar.

Tujuan penyempurnaan:

- Mempertahankan efisiensi layout terbaru.
- Mengembalikan sedikit karakter visual dan pesan branding 3DY App.
- Menyeimbangkan ruang vertikal.
- Menyempurnakan focus state input.
- Memastikan halaman nyaman digunakan ketika keyboard virtual muncul.

## 2. Evaluasi Implementasi Terbaru

Screenshot implementasi terbaru menggunakan viewport sekitar **374 × 842 px**.

| Elemen | Kondisi terbaru | Evaluasi |
|---|---|---|
| Header logo | Lebih ringkas dan sederhana | Baik, tetapi identitas visual terasa berkurang. |
| Headline branding | Tidak terlihat | Sebaiknya ditambahkan kembali secara singkat. |
| Ilustrasi besar | Tidak terlihat | Membuat halaman lebih efisien; tidak perlu dikembalikan. |
| Judul login | Jelas dan mudah ditemukan | Pertahankan. |
| Subtitle login | Ringkas | Pertahankan. |
| Input email | Proporsional | Pertahankan. |
| Input password | Proporsional | Pertahankan. |
| Focus state email | Glow biru cukup kuat | Kurangi intensitasnya. |
| Tombol Masuk | Jelas dan menonjol | Pertahankan. |
| Google Login | Rapi dan mudah dikenali | Pertahankan. |
| Ruang kosong bawah | Cukup luas | Evaluasi keseimbangan; jangan isi dengan elemen yang tidak diperlukan. |

## 3. Rekomendasi Header dan Branding

### 3.1 Pertahankan header ringkas

Jangan kembali ke hero awal yang tinggi dan menggunakan ilustrasi besar. Header pendek sudah membantu pengguna mencapai form dengan lebih cepat.

### 3.2 Tambahkan pesan branding singkat

Tambahkan headline di bawah identitas logo, misalnya:

**"Menghubungkan orang, project, dan operasional."**

Gunakan ukuran sekitar 13–14 px dengan kontras yang cukup. Headline dapat ditampilkan dalam satu atau dua baris sesuai lebar layar.

### 3.3 Gunakan dekorasi secara terbatas

Jika diperlukan, gunakan pola titik, garis koneksi, atau bentuk abstrak halus pada background biru. Hindari ilustrasi kompleks yang kembali mengambil banyak ruang.

**Rekomendasi:** prioritaskan headline singkat. Dekorasi hanya menjadi pendukung dan tidak boleh mengurangi keterbacaan.

## 4. Distribusi Ruang Vertikal

Pada screenshot terbaru, konten login terkumpul di bagian atas, sedangkan area setelah tombol Google Login terlihat kosong cukup luas.

Ruang kosong tidak harus dihilangkan seluruhnya. Namun, komposisi perlu terasa disengaja dan seimbang.

Rekomendasi:

- Pertahankan ukuran input dan tombol yang sudah nyaman.
- Jangan memperbesar form hanya untuk mengisi ruang kosong.
- Sesuaikan tinggi header dan jarak antara header dengan judul login.
- Pertahankan jarak antarkomponen form secara konsisten.
- Jangan menambahkan dekorasi atau informasi yang tidak memiliki fungsi jelas.
- Footer kecil seperti informasi versi aplikasi atau copyright hanya ditambahkan jika memang dibutuhkan.

Jangan mengunci posisi form dengan tinggi tetap yang dapat menyebabkan konten terpotong pada layar pendek. Layout harus mempertimbangkan tinggi viewport dan keyboard virtual.

## 5. Focus State Input

Pada screenshot, input email aktif memiliki efek glow biru yang cukup kuat.

Perbaikan:

- Pertahankan border biru sebagai indikator fokus.
- Kurangi blur, opacity, atau spread pada efek glow.
- Pastikan teks input tetap terbaca jelas.
- Gunakan transisi sekitar 150–200 ms jika sesuai dengan implementasi.
- Pastikan indikator fokus tetap terlihat bagi pengguna keyboard maupun layar sentuh.

Focus state harus tegas tetapi tidak mendominasi tampilan.

## 6. Ukuran Komponen yang Dipertahankan

Tidak diperlukan pengecilan form lebih lanjut. Ukuran pada implementasi terbaru sudah cukup proporsional.

| Komponen | Rekomendasi |
|---|---:|
| Judul login | 23–25 px |
| Subtitle | ±13 px |
| Label form | ±13 px, medium |
| Tinggi input email | 46–48 px |
| Tinggi input password | 46–48 px |
| Radius input | 9–11 px |
| Jarak label ke input | 7–8 px |
| Jarak antarkelompok input | 14–16 px |
| Tinggi tombol Masuk | ±48 px |
| Tinggi tombol Google Login | 44–46 px |
| Padding horizontal form | 18–20 px |

Nilai tersebut merupakan acuan awal. Sesuaikan dengan sistem spacing dan komponen yang sudah digunakan dalam aplikasi.

## 7. Susunan Layout yang Disarankan

1. **Header / Branding**
   - Logo dan nama 3DY App.
   - Headline singkat: "Menghubungkan orang, project, dan operasional."
   - Background biru dengan dekorasi abstrak minimal.

2. **Login Form**
   - Judul "Selamat datang kembali".
   - Subtitle "Masuk ke akun 3DY Anda".
   - Label dan input Email.
   - Label dan input Password.
   - Checkbox Ingat saya dan tautan Lupa password?.
   - Tombol Masuk.

3. **Google Login**
   - Separator "atau lanjutkan dengan".
   - Tombol Masuk dengan Google.

4. **Area bawah**
   - Tidak wajib diisi.
   - Jika diperlukan, gunakan footer informatif yang ringkas.
   - Jangan menambahkan elemen hanya untuk memenuhi ruang kosong.

## 8. Pengujian Responsivitas dan Keyboard

Uji setidaknya pada viewport berikut:

| Viewport | Fokus pengujian |
|---|---|
| 360 × 640 px | Form pada layar kecil dan pendek. |
| 375 × 667 px | Distribusi ruang pada ukuran mobile umum. |
| 390 × 844 px | Keseimbangan ruang pada layar lebih tinggi. |
| 442 × 875 px | Perbandingan dengan screenshot awal. |

Lakukan pengujian tambahan saat:

- Input email aktif.
- Input password aktif.
- Keyboard virtual terbuka.
- Password visibility toggle digunakan.
- Pesan validasi atau error login muncul.

Kriteria keberhasilan:

- Input yang sedang digunakan tetap terlihat ketika keyboard muncul.
- Tombol Masuk tidak tertutup keyboard tanpa mekanisme akses yang jelas.
- Pengguna dapat menggulir halaman jika tinggi layar tidak mencukupi.
- Tidak ada elemen bertumpuk atau terpotong.
- Focus state tidak terlalu mencolok.
- Ukuran input dan tombol tetap nyaman disentuh.

## 9. Prioritas Pengerjaan

| Prioritas | Tindakan | Hasil yang diharapkan |
|---|---|---|
| 1 | Tambahkan headline branding singkat pada header | Identitas 3DY kembali terasa tanpa memperbesar hero. |
| 2 | Seimbangkan tinggi header dan jarak menuju form | Distribusi ruang vertikal lebih baik. |
| 3 | Kurangi intensitas glow input aktif | Focus state lebih halus dan profesional. |
| 4 | Uji layout ketika keyboard virtual muncul | Form tetap dapat digunakan pada kondisi nyata. |
| 5 | Evaluasi kebutuhan footer | Area bawah tetap bersih dan fungsional. |

## 10. Hal yang Tidak Perlu Diubah

Untuk menghindari perubahan berlebihan, pertahankan:

- Struktur form login saat ini.
- Ukuran input email dan password.
- Ukuran tombol Masuk.
- Ukuran tombol Google Login.
- Posisi checkbox Ingat saya dan tautan Lupa password?.
- Warna biru sebagai identitas branding.
- Background gelap pada area form.
- Hierarki judul dan subtitle login.

Jangan melakukan redesign total atau mengembalikan ilustrasi besar hanya untuk mengisi ruang kosong.

## 11. Arah Desain

Arah desain yang direkomendasikan adalah **Minimal Corporate Login** dengan karakteristik:

- Branding tetap terlihat, tetapi tidak mendominasi.
- Form menjadi fokus utama.
- Ilustrasi besar tidak digunakan.
- Dekorasi visual dibuat minimal.
- Spacing konsisten dan efisien.
- Input dan tombol tetap nyaman digunakan.
- Layout adaptif terhadap ukuran layar dan keyboard virtual.

## 12. Kesimpulan

Implementasi terbaru lebih baik dari sisi efisiensi ruang dibandingkan desain awal. Ukuran form sudah cukup baik dan tidak perlu diperkecil lagi.

Penyempurnaan berikutnya berfokus pada:

1. Mengembalikan headline branding singkat pada header tanpa mengembalikan hero besar.
2. Menyeimbangkan distribusi ruang vertikal, khususnya area kosong di bawah form.
3. Menghaluskan focus state input dan memastikan pengalaman penggunaan saat keyboard virtual muncul.

**Keputusan rekomendasi:** lanjutkan dari implementasi terbaru, bukan kembali ke desain awal. Gunakan pendekatan Minimal Corporate Login sebagai arah penyempurnaan.

---

## 13. Status Dokumen

Dokumen ini merupakan **Saran 1.1**, yaitu evaluasi dan penyempurnaan setelah implementasi Saran 1.

Gunakan bersama dokumen `saran_1.md` sebagai riwayat rekomendasi dan bahan perbandingan sebelum menetapkan desain login final.