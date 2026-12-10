# Saran 1 --- Evaluasi dan Rekomendasi UI/UX Login Mobile 3DY App

> Dokumen ini berisi alternatif rekomendasi awal untuk perbaikan halaman
> login 3DY App pada perangkat mobile. Dokumen digunakan sebagai bahan
> pertimbangan dan perbandingan dengan opsi desain lainnya, bukan
> sebagai keputusan desain final.

## 1. Latar Belakang

Tampilan login 3DY App saat ini sudah memiliki identitas visual yang
cukup jelas melalui penggunaan warna biru pada area hero, latar gelap
pada form, logo, headline, serta tombol login yang konsisten.

Namun, pada ukuran layar mobile, area ilustrasi di bagian atas mengambil
ruang vertikal yang cukup besar. Akibatnya, ruang untuk form menjadi
lebih terbatas. Permasalahan utamanya bukan ukuran setiap komponen form
secara individual, melainkan pembagian ruang antara area branding dan
area login.

## 2. Tujuan Perubahan

Perubahan desain diarahkan untuk:

-   Memprioritaskan fungsi login sebagai tujuan utama halaman.
-   Mempertahankan identitas visual dan branding 3DY App.
-   Mengurangi ruang dekoratif yang tidak memberikan nilai fungsional
    langsung.
-   Membuat form lebih efisien tanpa mengorbankan kenyamanan interaksi.
-   Menjaga tampilan tetap proporsional pada berbagai ukuran layar HP.

## 3. Evaluasi Tampilan Saat Ini

  -----------------------------------------------------------------------
  Elemen                  Penilaian               Catatan
  ----------------------- ----------------------- -----------------------
  Logo dan branding       Baik                    Identitas aplikasi
                                                  sudah terlihat jelas.

  Headline                Baik                    Pesan sesuai dengan
                                                  identitas aplikasi.

  Ilustrasi               Perlu revisi            Area hero terlalu
                                                  dominan secara vertikal
                                                  dan detail ilustrasi
                                                  relatif kecil pada
                                                  layar HP.

  Judul login             Baik                    Hierarki visual sudah
                                                  cukup jelas.

  Input email dan         Cukup baik              Ukuran dasarnya nyaman,
  password                                        tetapi jarak
                                                  antarkomponen dapat
                                                  dirapikan.

  Checkbox dan lupa       Baik                    Sudah cukup
  password                                        proporsional.

  Tombol Masuk            Baik                    Ukuran dan penekanannya
                                                  sudah sesuai.

  Google Login            Cukup baik              Dapat dibuat sedikit
                                                  lebih ringkas.

  Background form         Baik                    Pertahankan kontras
                                                  agar teks dan kontrol
                                                  mudah dibaca.
  -----------------------------------------------------------------------

## 4. Rekomendasi Area Ilustrasi

### 4.1 Masalah pada desain saat ini

Area ilustrasi diperkirakan memiliki tinggi sekitar 300 px pada
screenshot yang diberikan. Pada perangkat mobile, proporsi ini cukup
besar karena mengurangi ruang yang tersedia untuk form.

Selain itu, ilustrasi memiliki beberapa detail kecil. Ketika ditampilkan
pada layar HP, detail tersebut berpotensi tidak terbaca dengan baik dan
hanya menjadi elemen dekoratif.

### 4.2 Konsep ilustrasi yang disarankan

Ilustrasi sebaiknya merepresentasikan konsep **Digital Workspace &
Connected Operations**. 3DY App menghubungkan pengguna, project, dan
operasional, sehingga visual sebaiknya tidak terlalu berfokus pada
aktivitas coding atau pekerjaan teknis saja.

Alternatif konsep:

1.  **Team & Digital Workspace**
    -   Menggambarkan tim yang berkolaborasi melalui satu ruang kerja
        digital.
    -   Memperlihatkan dashboard atau panel project secara sederhana.
    -   Cocok untuk menampilkan sisi kolaborasi dan penggunaan aplikasi
        oleh banyak pengguna.
2.  **Connected Operations**
    -   Menggambarkan hubungan antara data, project, dan aktivitas
        operasional.
    -   Menggunakan elemen dashboard, kartu informasi, dan koneksi
        visual.
    -   Cocok untuk menekankan fungsi aplikasi sebagai penghubung proses
        kerja.
3.  **People & Project**
    -   Menampilkan beberapa orang yang bekerja bersama pada satu
        project.
    -   Lebih humanis dan mudah dipahami.
    -   Cocok jika ingin menonjolkan aspek pengguna dan kolaborasi.
4.  **Abstract Technology**
    -   Menggunakan bentuk abstrak, node, garis koneksi, atau elemen
        digital.
    -   Lebih minimalis dan tidak terlalu ramai.
    -   Cocok jika ingin mengurangi dominasi ilustrasi karakter.

**Rekomendasi awal:** pilih konsep Team & Digital Workspace atau
Connected Operations. Keduanya paling dekat dengan pesan utama 3DY App.

### 4.3 Ukuran dan komposisi ilustrasi

  Properti             Kondisi saat ini (perkiraan)                        Rekomendasi
  ------------------ ------------------------------ ----------------------------------
  Tinggi area hero                          ±300 px                        190--220 px
  Lebar ilustrasi          Hampir selebar container                       ±220--260 px
  Posisi ilustrasi                           Tengah                    Tetap di tengah
  Background                   Biru dengan dekorasi   Tetap biru, tetapi lebih minimal
  Komposisi                     Banyak detail kecil             Satu focal point utama

Ukuran di atas merupakan titik awal desain, bukan nilai yang harus
dipaksakan pada semua perangkat. Implementasi sebaiknya menggunakan
ukuran responsif dan mempertimbangkan tinggi viewport.

## 5. Rekomendasi Ukuran dan Spacing Form

Ukuran input yang sekarang tidak perlu diperkecil secara drastis. Input
yang terlalu pendek justru dapat mengurangi kenyamanan penggunaan
melalui layar sentuh.

Fokus perbaikan adalah konsistensi tinggi komponen dan jarak vertikal.

  Komponen                          Rekomendasi
  ---------------------------- ----------------
  Judul login                         23--25 px
  Subtitle                               ±13 px
  Label form                     ±13 px, medium
  Tinggi input email                  46--48 px
  Tinggi input password               46--48 px
  Radius input                         9--11 px
  Jarak label ke input                  7--8 px
  Jarak antarkelompok input           14--16 px
  Tinggi tombol Masuk                    ±48 px
  Tinggi tombol Google Login          44--46 px
  Padding horizontal form             18--20 px

Catatan implementasi:

-   Pertahankan area sentuh tombol dan input agar nyaman digunakan.
-   Jangan mengecilkan input menjadi 36--40 px hanya untuk menghemat
    ruang.
-   Gunakan jarak yang konsisten antara label, input, tombol, dan
    separator.
-   Pastikan kontras teks, placeholder, border, dan ikon tetap memadai.
-   Pertahankan posisi checkbox Ingat saya dan tautan Lupa password?
    dalam satu baris selama ruang layar mencukupi.

## 6. Susunan Layout yang Disarankan

Urutan elemen dari atas ke bawah:

1.  **Hero / Branding**
    -   Logo dan nama 3DY App.
    -   Headline: "Menghubungkan orang, project, dan operasional."
    -   Ilustrasi dengan tinggi lebih ringkas.
    -   Background biru sebagai identitas visual.
2.  **Login Form**
    -   Judul "Selamat datang kembali".
    -   Subtitle "Masuk ke akun 3DY Anda".
    -   Label dan input Email.
    -   Label dan input Password.
    -   Checkbox Ingat saya dan tautan Lupa password?.
    -   Tombol Masuk.
3.  **Google Login**
    -   Separator "atau lanjutkan dengan".
    -   Tombol Masuk dengan Google.

Tidak perlu menambahkan card baru di dalam form. Pertahankan pendekatan
form yang menyatu dengan background gelap agar desain tidak menjadi
terlalu bertumpuk.

## 7. Prinsip Visual yang Harus Dipertahankan

-   Warna biru tetap menjadi identitas utama pada area branding.
-   Background gelap pada area form tetap dipertahankan.
-   Logo, headline, dan pesan utama 3DY App tetap digunakan.
-   Bentuk input dan tombol yang sudah konsisten tidak perlu dirombak
    tanpa alasan.
-   Ilustrasi tetap menjadi elemen pendukung, bukan fokus utama halaman.
-   Hindari dekorasi berlebihan yang mengurangi keterbacaan atau
    menambah tinggi halaman.

## 8. Responsivitas dan Pengujian

Jangan hanya menguji desain pada ukuran screenshot awal, yaitu sekitar
442 × 875 px.

Uji setidaknya pada viewport berikut:

  -----------------------------------------------------------------------
  Viewport                            Tujuan pengujian
  ----------------------------------- -----------------------------------
  360 × 640 px                        Memastikan layout tetap muat pada
                                      layar kecil dan pendek.

  375 × 667 px                        Memeriksa proporsi pada ukuran
                                      mobile yang umum.

  390 × 844 px                        Memeriksa keseimbangan ruang pada
                                      layar lebih tinggi.

  442 × 875 px                        Membandingkan dengan screenshot
                                      awal.
  -----------------------------------------------------------------------

Kriteria keberhasilan:

-   Form utama dapat diakses tanpa scroll yang tidak perlu pada
    perangkat dengan tinggi layar terbatas, jika memungkinkan.
-   Tidak ada elemen yang terpotong atau saling bertumpuk.
-   Input dan tombol tetap nyaman disentuh.
-   Ilustrasi tidak mendominasi area login.
-   Teks tetap terbaca dan memiliki kontras yang memadai.
-   Layout tetap seimbang ketika keyboard virtual muncul.

## 9. Prioritas Pengerjaan

  -----------------------------------------------------------------------
  Prioritas               Perubahan               Dampak yang diharapkan
  ----------------------- ----------------------- -----------------------
  1                       Mengurangi tinggi hero  Memberikan lebih banyak
                          illustration            ruang untuk form.

  2                       Mengganti ilustrasi     Memperkuat pesan dan
                          dengan konsep yang      identitas aplikasi.
                          lebih relevan           

  3                       Merapikan spacing form  Membuat tampilan lebih
                                                  rapi dan efisien.

  4                       Menyesuaikan tipografi  Memperjelas hierarki
                                                  informasi.

  5                       Merapikan separator dan Menyempurnakan detail
                          Google Login            visual.
  -----------------------------------------------------------------------

## 10. Kesimpulan

Rekomendasi Saran 1 bukan redesign total. Struktur dan identitas visual
yang sudah ada tetap dipertahankan, sementara proporsi area hero dan
efisiensi ruang form diperbaiki.

Arah desain yang disarankan:

-   Hero lebih pendek, sekitar 190--220 px sebagai titik awal.
-   Ilustrasi minimalis dengan konsep Team & Digital Workspace atau
    Connected Operations.
-   Input tetap nyaman pada tinggi 46--48 px.
-   Tombol Masuk tetap menjadi aksi paling menonjol.
-   Spacing dibuat lebih konsisten.
-   Desain diuji pada beberapa ukuran viewport mobile.

**Inti rekomendasi:** halaman login harus terasa seperti antarmuka
aplikasi kerja yang profesional dan efisien, bukan seperti landing page
yang kebetulan memiliki form login.

------------------------------------------------------------------------

## 11. Status Dokumen

Dokumen ini merupakan **alternatif rekomendasi pertama (Saran 1)**.
Gunakan sebagai bahan pembanding dengan alternatif desain berikutnya
sebelum menentukan arah implementasi final.
