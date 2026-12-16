# DESIGN SYSTEM - 3DY App

**Status:** aturan resmi desain UI/UX seluruh halaman website.
**Pemutus akhir:** Yeski. Perubahan standar desain wajib seizin user dulu.
**Relasi:** `AGENTS.md` §3 menunjuk ke file ini. Urusan desain, file ini
sumbernya; aturan kerja tim tetap di `AGENTS.md`, standar backend di
`CODE_STANDARDS.md`, dan gambaran produk di
`docs/reference/TENTANG-WEBSITE.md`.

Cara pakai untuk AI/developer:

1. Baca **Bab 1** (larangan mutlak & tabel kondisi) sebelum membuka file view.
2. Ikuti **Bab 2** untuk komponen standar (tombol, dropdown, toast, konfirmasi).
3. Ikuti **Bab 3** untuk tata letak Lynk Dashboard Style, tipografi, warna, dan aturan anti-slop.
4. Sebelum menambah animasi apa pun, buka **Bab 4.1** (skala waktu + preset).
   Jangan mengarang durasi atau kurva baru.
5. Sebelum menyentuh bayangan, garis tepi, radius bersarang, atau hover,
   buka **Bab 4.2** (polish detail).
6. Sebelum bilang selesai, jalankan **Pre-Flight Check** di **Bab 4.3**.

---

## 1. Hard Guardrails & Kondisi Kapan Pakai Apa

### 1.1 Larangan Mutlak (Wajib Dipatuhi Sebelum Coding View)

- **Radius wajib seragam:** Seluruh tombol wajib `rounded-xl` (12px) dan kartu wajib `rounded-2xl` (16px). **Dilarang keras** mencampur `rounded-lg` atau `rounded-md`. Radius internal komponen bawaan (mis. baris menu `GlideSelect`) dan bentuk pill `<x-flow-button>` mengikuti komponennya.
- **Tinggi kontrol seragam:** Tombol teks (`primary`, `secondary`, `danger`) dan field input form (termasuk `<x-glide-select size="field">`) sejajar di `h-10` (~40px). Kontrol ringkas di toolbar, filter, atau tabel boleh memakai `<x-glide-select size="md">` (32px) dan `<x-icon-button size="lg">` (44px).
- **Dilarang elemen HTML mentah:** Dilarang memakai `<select>` native (wajib `<x-glide-select>`), `window.confirm()` / `confirm()` / `alert()` (wajib `<x-confirm-dialog>` & Toast), atau tombol teks di luar komponen standar.
- **Dilarang warna mentah & transparan pada tombol:** Untuk tombol yang ditulis manual di view, jangan pakai `bg-slate-*`, `bg-gray-*`, atau `bg-white` sebagai background (CSS dark-mode global mengoverride kelas tersebut sehingga tombol menyatu dengan background); komponen standar seperti `<x-icon-button>` dan `<x-primary-button>` sudah mengurus warnanya sendiri. Semua warna tombol wajib solid — dilarang warna transparan (`/15`, `/25`, `bg-white/50`) di light maupun dark mode. Pengecualian: `<x-flow-button>` (template 21st.dev) memakai border dan lingkaran transparan sesuai komponennya.
- **Dilarang hex acak & opacity pada teks:** Jangan gunakan `dark:bg-[#232b3e]` atau `dark:border-[#334070]` (pakai token Tailwind slate konsisten). Dilarang `opacity`/`alpha` pada teks (`text-white/60`, `text-slate-500`, `text-gray-400`).
- **Dilarang teks di bawah 12px:** Ukuran teks minimum **12px** (`text-xs`). Dilarang `text-[10px]`, `text-[11px]`, `font-size: 10px`, atau `font-size: 11px`.
- **Dilarang filler text & em-dash:** Dilarang sub-judul basa-basi di bawah judul (*"Latest figures from..."*, *"Monitor project status..."*, *"4 indicators"*), kata klise AI (*"Elevate"*, *"Seamless"*, *"Unleash"*, *"Next-Gen"*, *"Revolutionize"*), data palsu (`John Doe`, `Acme`, `99.99%`), maupun karakter em-dash (`—`) dan en-dash (`–`) di teks yang dilihat user (pakai hyphen biasa).
- **Dilarang mengarang animasi:** Durasi dan kurva wajib memakai token `--motion-*` di Bab 4.1.
- **Pengecualian halaman cetak/PDF proposal:** tampilan cetak tidak memakai dark mode, hover, animasi, atau aturan ukuran teks layar (Bab 3.2). Aturan Bab 1 dan Bab 2 tetap berlaku untuk halaman web.

### 1.2 Tabel Keputusan Cepat ("Kapan Pakai Apa")

Tabel ini ringkasan; aturan lengkap tiap komponen ada di bab masing-masing.
**Berlaku untuk seluruh halaman**, light dan dark mode.

| Keadaan | Wajib pakai |
|---|---|
| Navigasi kembali (Back) di halaman apa pun | `<x-back-button>` — standar + animasi panel accent meluncur dari kiri (Bab 2.1) |
| CTA Add/New satu-satunya di header halaman | `<x-icon-button variant="solid" reveal>` — label meluncur keluar saat hover (Bab 2.1) |
| Tombol utama berdampingan (2 atau 3) | `<x-flow-button>` (maksimal 2 bersebelahan, pengecualian template) atau `<x-icon-button variant="solid">` tanpa `reveal` (Bab 2.1) |
| Tombol berdampingan / di toolbar | `<x-icon-button>` varian statis — **jangan** pakai `reveal` karena labelnya melebar saat hover dan menumpuk tombol sebelahnya |
| Simpan / submit utama form | `<x-primary-button>` |
| Batal di form/modal | `<x-secondary-button>` |
| Hapus baris (icon-only) | `<x-icon-button icon="delete">` |
| Konfirmasi teks berbahaya di modal | `<x-danger-button>` |
| Aksi baris tabel, filter, sort, navigasi kecil | `<x-icon-button>` (icon-only) |
| Pilih satu nilai di form/filter/sort | `<x-glide-select>` — smooth slider (Bab 2.2) |
| Pilih data saat input dan opsinya banyak (± lebih dari 8) | wajib versi ber-pencarian: `<x-glide-select searchable ...>` atau `<x-searchable-select>` |
| Menu aksi baris (tiga titik) | `<x-dropdown>` + `<x-dropdown-link>` |
| Input harga / nominal Rupiah | `<x-rupiah-input>` — langsung format `Rp`, angka bulat, **tanpa desimal** |
| Menampilkan harga di halaman | `Rp` + pemisah ribuan `id-ID`, tanpa desimal (`window.formatRupiah` / `number_format($n, 0, ',', '.')`) |
| Memberitahukan hasil aksi (sukses/gagal/peringatan) | Toast via `toast-store` — 3 detik (Bab 2.3) |
| Notifikasi baru & pengingat | Toast — 8 detik (Bab 2.3) |
| Aksi berisiko (hapus, tolak, terima, kirim, ubah status) | `<x-confirm-dialog>` (Bab 2.3) |
| Kartu KPI, donut status, list bersih | Anatomi Lynk Dashboard Style (Bab 3.1) |
| 2+ bagian/halaman sejajar dalam satu konteks (tab) | Bar slider `RubberSegment` (`data-rubber-segment`) |
| Animasi buka/tutup, tukar teks atau ikon, angka berubah | Preset resmi **Bab 4.1** — durasi dan kurva wajib dari tabel Bab 4.1, dilarang mengarang nilai baru |
| Baris daftar muncul pertama kali saat halaman dibuka | Masuk bertahap 40ms per baris, maksimal 8 baris (Bab 4.1) |
| Bayangan, garis tepi, radius bersarang, dan hover | Aturan polish **Bab 4.2** — hover hanya untuk perangkat ber-mouse |

**Contoh resmi bar slider (sudah terpasang, JANGAN diubah — jadi rujukan):**

- Dashboard Admin: tab **Purchasing, Finance, Documents, Procurement & AP**
  (`resources/views/admin/hub.blade.php`).
- Jadwal teknisi dan dropdown template BAST (`resources/views/teknisi/`).

Halaman lain yang butuh tab geser wajib meniru cara pakai rujukan di atas:
`data-rubber-segment` + `data-items` + `data-active` + `data-event-name`,
ukuran `md`, radius `12`.

---

## 2. Standar Komponen Blade

### 2.1 Tombol (Konvensi UI)

Semua tombol di aplikasi ini wajib konsisten dalam bentuk, sudut lengkung (**wajib `rounded-xl`**),
ukuran, feedback interaktif, dan warna agar tidak ada tombol yang terasa belang.

#### Peta Aksi Standar:

| Aksi | Pola standar / Komponen | Detail Style |
|---|---|---|
| Simpan / Submit utama (Save) | `<x-primary-button>` | `group relative overflow-hidden rounded-xl bg-accent-600 hover:bg-accent-700 text-white px-6 py-2.5 text-sm font-medium` + shine + `hover:shadow-xl hover:shadow-accent-500/50 hover:brightness-110 active:scale-95` |
| Batal (Cancel, di form/modal) | `<x-secondary-button>` | `group relative overflow-hidden rounded-xl bg-accent-500 hover:bg-accent-600 text-white px-6 py-2.5 text-sm font-medium text-center active:scale-95` + shine |
| Aksi tabel/baris/filter/navigasi | `<x-icon-button>` | `rounded-xl` — idle putih + border tipis + **ikon berwarna per aksi**, hover fill warna aksi solid + ikon putih + shine + `hover:scale-110 active:scale-95` |
| **CTA utama tunggal per halaman** (New Request, Add Meeting, Add Follow Up, Add Survey, dst.) | `<x-icon-button variant="solid">` | `rounded-xl h-10 bg-accent-600 text-white` + `shadow-accent-500/20` + shine + `active:scale-95`. Ikon `h-4 w-4` stroke 3.5. Animasi `reveal` **standar** (lihat bawah). |
| **CTA utama dengan efek "flow"** (pill→kotak + lingkaran membesar, mis. Field Work → Add Survey / Add Installation) | `<x-flow-button>` | Port template 21st.dev `flow-button` dengan warna `accent` (varian `neutral` tersedia) + ikon kontekstual (`icon="clipboard-check"`). `h-10 px-8`, `rounded-[100px] hover:rounded-xl`, `border-[1.5px] accent-600/40`, lingkaran `group-hover:w-[220px]` accent, panah keluar kanan. **Maksimal 2 aksi berdampingan**. |
| **Navigasi kembali (Back)** — **STANDAR** | `<x-back-button>` | `rounded-xl`. Idle: surface `bg-[var(--card-bg)]` (JANGAN `bg-white` — override dark-mode `!important` mematikan hover), panah accent. Hover: **panel accent-600 meluncur dari kiri** (`-translate-x-full → 0`, 500ms), teks/panah jadi putih, panah geser kiri dengan bayangan panah tertinggal (delay 100ms). `h-10 pr-4 text-sm font-semibold`, `active:scale-95`, `motion-reduce` dihormati. |
| Hapus / destructive (icon-only) | `<x-icon-button icon="delete">` | `rounded-xl` — idle putih + ikon merah, hover background merah solid + ikon putih |
| Konfirmasi hapus (tombol teks modal) | `<x-danger-button>` | `rounded-xl border border-red-200 text-red-600`, hover background merah solid + teks putih + shine + `active:scale-95` |

#### Aturan Bentuk, Radius & Ukuran (Wajib Seragam):

- **Sudut Lengkung Wajib `rounded-xl`:** Seluruh tombol (`primary-button`, `secondary-button`, `danger-button`, `icon-button`, `add-button`) wajib menggunakan `rounded-xl` (12px). Dilarang keras mencampur `rounded-lg` atau `rounded-md`.
- **Tinggi Elemen:** Tombol teks standar (`primary`, `secondary`, `danger`) memakai `px-6 py-2.5 text-sm font-medium` (tinggi ~40px). Tombol icon-only standar (`<x-icon-button>`) memakai `h-10 w-10` (`size="md"`), dan tombol icon dengan teks (`label="..."`) memakai `h-10 px-4 text-sm font-medium gap-2`. Seluruhnya sejajar 1:1 dengan tinggi field input form (`h-10`).
- **Ukuran ikon tombol berlabel (WAJIB):** ikon memakai **`h-4 w-4` (16px) + `stroke-width="3.5"`** agar sejajar dengan teks `text-sm` (14px) dan terasa tegas. **Dilarang** memakai ikon `h-5 w-5` di tombol berlabel karena membuat ikon terlihat lebih besar dari teksnya. Icon-only tetap `h-5 w-5` + stroke 2.
  - **Rumus ketebalan tampil:** `stroke-width × (ukuran ikon / 24)`. Contoh: 3.5 pada 16px ≈ **2.33px** (tegas); 2.5 pada 20px ≈ 2.08px; 2 pada 20px ≈ 1.67px (terlalu tipis). Saat mengecilkan ikon, naikkan `stroke-width` agar ketebalan tampil tidak ikut menipis.
  - Varian label di `<x-add-button>` wajib ikut aturan ini (`h-4 w-4` + stroke 3.5).
- **Animasi `reveal` (standar untuk CTA Add berdiri sendiri):** `<x-icon-button variant="solid" reveal>` meringkas tombol jadi icon-only (`px-2.5`) lalu melebarkan label saat hover (`max-w-0 → max-w-44`, ikon `rotate-90`, 500ms). Tombol Add/New yang berdiri sendiri di header halaman **wajib** memakai `reveal` (keputusan user, Des 2026) agar tetap stylist namun hemat tempat. Wajib tetap isi `title`/`aria-label` supaya terbaca saat collapsed, dan `motion-reduce:transition-none` sudah otomatis. **Dilarang** memakai `reveal` pada tombol yang berdampingan dengan tombol lain atau di toolbar: label yang melebar saat hover akan menumpuk atau mendorong tombol sebelahnya. Untuk deretan tombol pakai varian statis (`reveal` tidak diisi) atau `<x-flow-button>`.
- **Hierarki CTA (WAJIB):** **satu CTA primer per halaman** (`variant="solid"` atau `<x-flow-button>`). Aksi sekunder, baris tabel, filter, dan navigasi wajib icon-only. Jangan menaruh dua CTA primer yang bersaing di header yang sama.
- **Sumber ikon (WAJIB):** nama ikon harus ada di `<x-icon>`. `<x-icon-button>` otomatis fallback ke `<x-icon>` bila nama tidak ada di peta lokalnya, sehingga tombol tidak pernah tampil kosong — tetap cek `title`/`aria-label` tetap terisi.
- **Tombol Back (WAJIB):** semua navigasi kembali memakai **`<x-back-button>`** (label default "Back"), **bukan** `<x-icon-button icon="back" />` atau tombol teks buatan sendiri. Bila satu baris punya CTA + Back (mis. `Edit Customer` + `Back`), pasangkan `<x-flow-button>`/`<x-icon-button variant="solid">` untuk CTA dan `<x-back-button>` untuk Back.
- **Flow button:** `<x-flow-button>` (pill → kotak + lingkaran membesar) maksimal **2 tombol berdampingan**; warna mengikuti `variant` (`accent` default, `neutral` opsional) dan ikon aksi masuk dari kiri saat hover. Ikon `h-4 w-4` stroke 2.5. Untuk 3 tombol berdampingan, sisanya memakai `<x-icon-button variant="solid">` tanpa `reveal`.
- **Pengecualian template `<x-flow-button>`:** komponen ini mengikuti desain 21st.dev apa adanya — bentuk pill `rounded-[100px]` → `rounded-xl`, border/lingkaran transparan, dan durasi 600–800ms. Aturan radius, warna solid, dan batas durasi 500ms di Bab 1/Bab 4.1 tidak berlaku untuk komponen ini; gayanya jangan ditiru elemen lain.
- **Feedback Interaktif:** Seluruh tombol wajib memiliki respon sentuhan instan `active:scale-95` dan transisi halus `transition-all duration-300` ditambah efek kilau (*shine effect*):
  `group relative overflow-hidden` + span shine (`pointer-events-none absolute inset-0 -translate-x-full -skew-x-12 bg-gradient-to-r from-transparent via-white/60 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full`) + `transition-all duration-300 hover:shadow-xl hover:shadow-accent-500/50 hover:brightness-110 active:scale-95`.
  Untuk tombol baru, ganti `transition-all` dengan properti eksplisit (`transition-[transform,box-shadow,filter]`); `transition-all` hanya dipertahankan untuk tombol lama agar perilakunya tidak berubah (Bab 4.1 D2).

#### Warna per Ikon (`<x-icon-button>`):

Tiap ikon punya identitas warna sendiri agar tombol berjajar tidak menyatu/monoton (otomatis dari `icon=` di `x-icon-button`):

| Ikon | Idle | Hover |
|---|---|---|
| `view` | ikon indigo-600 | bg indigo-600 + ikon putih |
| `customer` | ikon sky-600 | bg sky-600 + ikon putih |
| `project` | ikon violet-600 | bg violet-600 + ikon putih |
| `edit` | ikon amber-600 | bg amber-600 + ikon putih |
| `delete` | ikon red-600 | bg red-600 + ikon putih |
| `add`, `sparkles` (positif) | ikon green-600 | bg green-600 + ikon putih |
| `whatsapp` | ikon emerald-600 | bg emerald-600 + ikon putih |
| `mail` | ikon cyan-600 | bg cyan-600 + ikon putih |
| `download`, `upload`, `import`, `print` | ikon teal-600 | bg teal-600 + ikon putih |
| `reset`, `more` | ikon slate-500 | bg slate-600 + ikon putih |
| lainnya (filter/back/search/...) | ikon accent theme | bg accent + ikon putih |

- Varian dark mode sudah otomatis di komponen (`dark:bg-slate-800`, `dark:border-slate-700`, hover warna solid) — jangan tulis ulang di view.
- **Semua warna tombol wajib solid** — dilarang warna transparan (`/15`, `/25`, `bg-white/50`) di light maupun dark mode.
- Tooltip pill gelap hanya muncul bila prop `tooltip` diisi eksplisit (tanpa itu cukup `title` bawaan browser — jangan pasang tooltip di semua tombol baris tabel, nanti menyala bareng saat satu tombol di-hover).

#### Bentuk Tombol & Contoh Pemakaian:

Hanya **Save** (submit utama) dan **Cancel** (batal di form) yang boleh berupa tombol teks. Semua aksi lain **wajib icon-only** via `<x-icon-button>` (pakai `label` bila teksnya perlu tetap terlihat) — jangan tulis ulang, cukup `as`/`icon`/`title` (`href` bila link, `type="submit"` bila submit):

```blade
<x-icon-button icon="filter" type="submit" title="Filter" />
<x-icon-button as="a" icon="reset" href="..." title="Reset" />
<x-icon-button as="a" icon="view" href="..." title="View" />
<x-icon-button as="a" icon="edit" href="..." title="Edit" />
<x-icon-button icon="delete" type="submit" title="Delete" />
<x-icon-button as="a" icon="add" href="..." label="Add Schedule" title="Add Schedule" />
```

- **Ikon bawaan komponen:** `filter reset leads add import back sparkles view edit customer project delete search download upload print mail whatsapp more` — ikon lain pakai slot SVG sendiri.
- **Aksi baris tabel** (view/edit/delete/WA) juga icon-only: `<x-icon-button>` + `title` (contoh: `title="View details"`). Dilarang tombol teks macam "Cari", "Lihat", "+ Catat ..." — ganti icon-only.
- **Bahasa tombol (wajib):** default **Inggris** via `__('...')` (`title="Filter"` bukan "Saring", `title="Reset"` bukan "Atur Ulang", `title="Back"` bukan "Kembali"). Teks Indonesia hanya lewat file terjemahan, jangan hardcode di view. View lama yang masih Indonesia dirapikan bertahap setiap menyentuh file itu.
- **Larangan:** jangan pakai `bg-slate-*`, `bg-gray-*`, atau `bg-white` sebagai background tombol yang ditulis manual di view — CSS dark-mode global mengoverride kelas tersebut sehingga tombol menyatu dengan background. Komponen standar sudah mengurus warnanya sendiri.
- Setiap menambah **kelas Tailwind baru**: jalankan ulang `npm run build` dari `/var/www/3dyapp` setelah merge ke `main`, kalau tidak kelasnya tidak akan ter-compile.

---

### 2.2 Standar Dropdown & Menu Aksi (WAJIB)

Berlaku untuk semua dropdown pilihan (form, filter, sort) dan menu aksi
(tombol tiga titik). Gaya baku ini sudah disetujui user; jangan mengubah
warna, ukuran, atau animasinya per halaman.

#### A. Komponen wajib

| Kebutuhan | Komponen |
|---|---|
| Pilih satu nilai di form, filter, atau sort | `<x-glide-select>` |
| Menu aksi baris (View/Edit/Hapus/dll) | `<x-dropdown>` + `<x-dropdown-link>` |
| Menu aksi beranimasi khusus (mis. template BAST) | `<x-dropdown>` + pill accent yang sudah ada |

Dilarang membuat dropdown baru dari `div absolute` + `x-show`. Dilarang
memakai `<select>` native untuk dropdown baru; pilihan native lama dimigrasi
bertahap setiap file itu disentuh.

#### B. Spesifikasi visual baku

| Bagian | Token | Light | Dark |
|---|---|---|---|
| Trigger normal | `--input-bg` | `#f1f5f9` | `#1e2640` |
| Trigger hover/terbuka | `--input-bg-hover` | `#e2e8f0` | `#2a3350` |
| Permukaan menu | `--card-bg` | `#ffffff` | `#232b3e` |
| Garis menu | `--card-border` | `#e2e8f0` | `#334070` |
| Sorotan baris | `--menu-hover-bg` | `#eef2f7` | `#2f3a58` |
| Teks utama | `--text-primary` | `#0f172a` | `#f1f5f9` |
| Item terpilih | `--accent-*` | accent tema | accent tema |

- Tinggi trigger mengikuti size komponen: `md` 32px (bawaan) dan `field` 40px
  agar sejajar input `h-10`.
- Menu radius 10px, padding 4px, lebar bawaan 176px (`menuWidth` bisa diubah),
  jarak antar baris 1px.
- Baris opsi: tinggi 30px (`md`), font 13px, radius 6px, padding kiri-kanan.
- Sorotan baris **wajib** memakai `--menu-hover-bg`. Dilarang `#f8fafc`,
  `--card-bg-hover`, `hover:bg-gray-100`, atau `hover:bg-slate-50` karena
  menyatu dengan kartu putih.
- Item terpilih memakai latar accent lembut + ikon centang accent; sorotan
  hover hanya menandai posisi kursor/keyboard.

#### C. Perilaku & aksesibilitas

1. Klik trigger membuka menu; klik luar, Esc, scroll, atau resize menutup.
2. Panel di-teleport ke `body` dan diposisikan `fixed` supaya tidak terpotong
   tabel/overflow; posisi digeser agar tidak keluar viewport (jarak 8px).
3. Keyboard `<x-glide-select>`: panah atas/bawah, Home/End, Enter/Space
   memilih, Esc/Tab menutup, dan huruf pertama untuk lompat (type-ahead).
4. Focus ring wajib terlihat. Trigger memakai `<button type="button">`, bukan
   `div` yang bisa diklik.
5. Hormati `prefers-reduced-motion`: animasi pill/panel dimatikan.
6. Aksi destruktif di menu memakai warna merah dan wajib lewat
   `<x-confirm-dialog>` (Bab 2.3), bukan langsung dijalankan.

#### D. Contoh pemakaian

```blade
{{-- Dropdown pilihan --}}
<x-glide-select name="status" :options="$statuses" :value="request('status')"
    :empty-label="__('All Stages')" autosubmit />

{{-- Menu aksi --}}
<x-dropdown align="right" width="w-60">
    <x-slot name="trigger">
        <x-icon-button icon="more" title="{{ __('More actions') }}" />
    </x-slot>
    <x-slot name="content">
        <x-dropdown-link :href="route('sales.follow-ups.show', $fu)">{{ __('View') }}</x-dropdown-link>
    </x-slot>
</x-dropdown>
```

#### E. Checklist sebelum merge

1. Light & dark: baris hover terlihat, tidak menyatu; trigger terasa aktif.
2. Keyboard dan Esc jalan; klik luar menutup.
3. Tidak ada `<select>` native baru atau dropdown buatan sendiri.
4. `php artisan test --filter=UiFeedbackStandardTest` lulus.
5. `npm run build` dari `/var/www/3dyapp` setelah merge ke `main`.

---

### 2.3 Standar Feedback Aksi: Toast & Kartu Konfirmasi

Satu sistem feedback untuk seluruh aplikasi. Tujuannya: setiap aksi user
langsung terlihat hasilnya, dan setiap aksi berisiko selalu minta persetujuan
dengan tampilan yang sama.

#### A. Toast (pop up pojok kanan bawah)

1. **Satu antrean, satu tampilan.** Semua pesan aksi memakai
   `resources/js/toast-store.js` + `ToastViewport` + `NotificationToast`
   (dipasang lewat Notification Center di header). Dilarang membuat pop up
   sendiri, `alert()`, atau kotak pesan hijau/merah di atas halaman untuk
   konfirmasi aksi.
2. **Sumber pesan yang sah:**
   - `session('success' | 'warning' | 'error')` dari controller.
   - Middleware `FlashActionToast` untuk aksi mutasi yang belum punya pesan
     (otomatis: "Saved successfully.", "Deleted successfully.", dst.).
   - `window.toast(message, ok, action)` untuk respons AJAX.
   - Notifikasi baru & pengingat dari server (kartu yang sama, ikon berwarna
     sesuai jenis, klik membuka halaman terkait).
3. **Isi kartu:** ikon dalam kotak `h-10 w-10 rounded-xl` berwarna lembut,
   judul tebal per jenis (Berhasil / Gagal / Peringatan / Informasi),
   keterangan maksimal 3 baris, tombol aksi opsional, tombol silang.
4. **Perilaku & durasi:** maksimal 3 kartu menumpuk ala Sonner, hover
   mengembang dan menghentikan hitungan hilang. Toast hasil aksi
   (simpan/konfirmasi berhasil dan gagal/error) tampil **3 detik**. Toast
   notifikasi baru dan pengingat tampil **8 detik**. Hormati
   `prefers-reduced-motion`.
5. **Gaya kartu wajib selaras panel lonceng:** `rounded-2xl`, border slate,
   `shadow-2xl`, mode gelap `zinc-900`. Jangan memakai warna border tebal
   berbeda-beda per jenis; warna cukup pada ikon/judul.

#### B. Kartu konfirmasi (pengganti `confirm()`)

1. Semua aksi yang butuh persetujuan (hapus, batal, tolak, terima, kirim,
   arsip, pindah ke Trash, ubah status) **wajib** memakai
   `<x-confirm-dialog>` yang dipasang sekali di `layouts/app.blade.php`.
2. **Dilarang** memakai `window.confirm()`, `confirm()`, atau
   `onclick="return confirm(...)"` di view mana pun. Interceptor global ada di
   `resources/js/confirm-dialog.js`.
3. **Cara pakai:** beri atribut pada `<form>`, `<a>`, atau tombol ber-aksi:

   ```blade
   <form action="..." method="POST"
         data-confirm="{{ __('The accepted price is locked and will be used in the quotation.') }}"
         data-confirm-title="{{ __('Accept this price as final?') }}"
         data-confirm-tone="success"
         data-confirm-label="{{ __('Yes, accept price') }}"
         data-confirm-details="{{ json_encode([
             ['label' => __('Customer'), 'value' => $customer->name],
             ['label' => __('Request'), 'value' => '#'.$request->id],
         ], JSON_HEX_QUOT | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE) }}">
   ```

   | Atribut | Isi |
   |---|---|
   | `data-confirm` | penjelasan akibat aksi (wajib) |
   | `data-confirm-title` | judul singkat, biasanya pertanyaan |
   | `data-confirm-tone` | `success` (terima), `danger` (hapus/batal/tolak), `warning` (arsip/pindah), `info` |
   | `data-confirm-label` | label tombol aksi, mis. "Yes, accept price" |
   | `data-confirm-cancel` | label tombol batal (opsional) |
   | `data-confirm-details` | JSON baris rincian data penting |

4. **Isi wajib:** judul singkat, penjelasan akibat, rincian data penting
   (customer, nomor request, nominal) bila ada, dan label tombol yang
   menyebut aksinya, bukan "OK".
5. **Perilaku wajib:** fokus awal di tombol batal, Esc & klik latar = batal,
   Tab terkunci di dua tombol, anti dobel-submit, dan setelah disetujui aksi
   berjalan seperti biasa (submit loader tetap tampil).
6. **Verifikasi:** `php artisan test --filter=UiFeedbackStandardTest` menolak
   view yang masih memakai `confirm()` atau `x-status-card`.

---

## 3. Standar Desain "Lynk Dashboard Style", Tipografi, Warna & Anti-Slop

### 3.1 Lynk Dashboard Style & Aturan Anti-Filler

Seluruh halaman (terutama Dashboard, Monitoring, KPI, dan List/Detail) wajib mengikuti standar bahasa desain **"Lynk Dashboard Style"** agar tampilan aplikasi konsisten, modern, luwes, kaya grafis fungsional, dan bebas dari teks sampah (*filler text*):

1. **Aturan Global "No Filler Text" & Open Header Style:**
   - **DILARANG** menulis sub-judul dekoratif/basa-basi di bawah judul halaman atau di bawah judul kartu (seperti *"Latest figures from..."*, *"Monitor project status..."*, *"4 indicators"*, *"Summary of your agenda"*).
   - **Open Header Style:** Jangan membungkus sapaan halaman (`"Welcome back, [Name] 👋"`) atau judul utama halaman di dalam kotak/card ber-border. Biarkan menyatu langsung dengan background halaman di sisi kiri, dan letakkan pill tanggal (`rounded-full border px-4 py-2 text-xs font-semibold`) serta tombol aksi utama di sisi kanan sejajar dengan judul.
   - **Topbar Breadcrumb:** Dilarang menduplikasi nama grup/halaman di topbar (gunakan format ringkas `[Icon Grup] / Sub-menu`, dan jangan tampilkan tanggal ganda di topbar kanan).

2. **Anatomi Standar Kartu KPI (Lynk KPI Card):**
   - **Bagian Atas:** Letakkan **Icon Box** (`h-11 w-11 rounded-xl` dengan warna translucent lembut) di **sebelah kiri**, berdampingan langsung (`flex items-center gap-3.5`) dengan Label (`text-[12px] font-medium text-content-secondary`) di atas dan Angka Utama (`text-2xl sm:text-3xl font-extrabold tabular-nums`) di bawahnya.
   - **Bagian Tengah (Trend Text):** **DILARANG** memasang garis pembatas horizontal (`border-t`/`hr`) di tengah kartu KPI dan dilarang memasang ikon chevron `>`. Tampilkan sub-metrik sebagai teks bersih dengan panah tren (`↗ +X new this month` atau rincian ringkas `X Open · Y On Progress`).
   - **Ambient Corner Light:** Tambahkan pendaran cahaya lembut (*ambient glow*) di pojok kanan atas kartu (`pointer-events-none absolute -right-10 -top-10 h-28 w-28 rounded-full bg-<color>-500/15 blur-2xl dark:bg-<color>-500/20`) sesuai warna aksen kartu.
   - **Bagian Bawah (Data-Driven SVG Sparkline — Wajib Berbasis Data Riil):**
     - Gunakan helper `App\Support\SparklineBuilder::fromSeries($monthlySeries, $currentValue)` yang menarik data agregat historis 6 bulan ke belakang dari database (`SparklineBuilder::monthlyCounts(...)`).
     - **Aturan Kejujuran Data (Zero/Flat Rule):** Jika nilai metrik saat ini `0` atau seluruh data historis bernilai `0`/datar, `SparklineBuilder` **wajib** merender **garis lurus mendatar (`M0,43 L240,43`)** — dilarang keras merender kurva naik palsu pada metrik bernilai `0`. Jika tren riil naik/turun, kurva Cubic Bezier otomatis mengikuti titik data riil tersebut.

3. **Distribusi Status (Side-by-Side Donut Chart & 100% Complete Legend):**
   - Untuk widget distribusi status (seperti *Project Status Breakdown*, *Work Progress*, *Lead Pipeline*), gunakan layout **2 kolom berdampingan di dalam kartu** (`flex flex-col sm:flex-row items-center justify-between gap-6`):
     - **Kiri:** `<x-donut-chart :size="176" :strokeWidth="24">` dengan angka total di tengah lubang cincin.
     - **Kanan:** Daftar Legend vertikal yang menampilkan **seluruh status aktif (`count > 0`)** lengkap dengan dot warna, nama status, dan `jumlah (persentase%)` sehingga total segmen Donut dan Legend selalu genap **100%** tanpa celah.

4. **Clean Lists (No Nested Card Borders), Date Block & System Avatar:**
   - **DILARANG** membungkus setiap baris item di dalam kartu list (*Agenda*, *Recent Activity*, *Latest Projects*, *Company Board*) dengan border kotak bersarang (*nested boxes*). Gunakan baris list bersih dengan hover halus (`rounded-xl p-2.5 transition-colors hover:bg-slate-50/90 dark:hover:bg-slate-700/35`).
   - Gunakan **Date Block Box** bergaya kalender (`h-11 w-11 rounded-xl` berisi tanggal besar `03` di atas dan bulan 3 huruf `NOV` di bawah) atau **Soft Colored Icon Box** di sisi kiri item, serta **mini progress bar** (`w-16 h-1.5 rounded-full`) + pill status di sisi kanan.
   - Untuk aktivitas yang dilakukan oleh `System` (`user === null`), `<x-user-avatar>` wajib merender **ikon SVG Sparkles** di dalam lingkaran indigo lembut, bukan tanda tanya `?`.

5. **Standar Animasi & Interaktivitas (`partials/lynk-dashboard-motion.blade.php`):**
   - **Staggered Fade-In Up (`.lynk-enter`):** Durasi `650ms` dengan easing `cubic-bezier(0.22, 1, 0.36, 1)` dan delay berurutan (`0ms` header, `100ms–340ms` kartu KPI, `420ms–500ms` baris tengah, `580ms–660ms` baris bawah).
   - **Smooth Count-Up (`data-countup`):** Durasi **`1800ms` (1.8 detik)** dengan *easeOutExpo* (`1 - Math.pow(2, -10 * p)`) agar pergerakan angka dari `0` menuju nilai akhir terlihat jelas dan halus.
   - **SVG Line Draw & Progress Fill:** Garis sparkline menggambar dari kiri ke kanan (`.lynk-spark-line` dengan `pathLength="100"`, durasi `1400ms`), area fill muncul halus (`.lynk-spark-area`, delay `300ms`, durasi `1000ms`), cincin Donut Chart berputar (`1200ms`), dan mini progress bar memanjang (`.lynk-progress-bar`, durasi `1000ms`). Seluruh animasi wajib menghormati `prefers-reduced-motion: reduce`.
   - **Card Container Styling:** Gunakan `rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90` dengan hover `-translate-y-1 transition-all duration-300 hover:shadow-lg` pada kartu KPI. Kartu baru pakai `transition-[transform,box-shadow]`; `transition-all` hanya untuk kartu yang sudah berjalan (Bab 4.1 D2).
   - **Larangan Warna HEX Acak Dark Mode:** Jangan gunakan `dark:bg-[#232b3e]` atau `dark:border-[#334070]`; gunakan token Tailwind slate konsisten (`dark:bg-slate-800/90`, `dark:border-slate-800/60`, `dark:text-slate-100`).

---

### 3.2 Standar Tipografi & Warna (WAJIB)

Sumber lengkap: `docs/reference/TYPOGRAPHY-COLOR-STANDARD.md`.
Status: **aturan resmi**. Pilot tiga halaman sudah selesai; halaman lain
menyusul bertahap. Aturan ini wajib dipakai untuk file baru atau file yang
sedang disentuh.

#### A. Tipografi

1. Ukuran teks minimum **12px**. Dilarang `text-[10px]`, `text-[11px]`,
   `font-size: 10px`, atau `font-size: 11px`.
2. Skala Tailwind `xs` sudah di-set 12px (px, bukan rem), jadi `text-xs`
   tetap 12px meski root 90%. Ukuran lain mengikuti skala pilot di poin 5.
   Jangan mengecilkan teks agar muat; perbaiki layout.
3. Font hanya **Plus Jakarta Sans** dan **Outfit**. Outfit hanya untuk judul
   atau penegas. `Exo 2` dan `Urbanist` adalah warisan dan tidak boleh dipakai
   untuk komponen baru.
4. Label form dan metadata memakai weight **500**. Body 400/500. Judul kartu
   600. Angka KPI weight **800**. Angka uang dan metrik wajib
   `tabular-nums`.
5. Skala pilot yang dipakai: 12, 13, 14, 16, 18, 22, dan 27px untuk KPI.
   Target body 14px ditunda agar teks tidak terlalu besar. Tidak ada ukuran
   lain tanpa persetujuan.

#### B. Warna Teks

1. Tiga tingkat teks: `--text-primary`, `--text-secondary`,
   `--text-tertiary`. Token lama `--text-muted` dipetakan ke tertiary.
2. Label form memakai secondary, bukan tertiary. Metadata dan hint memakai
   tertiary. Informasi kritis tidak boleh memakai tertiary/disabled.
3. Dilarang memakai `opacity` atau alpha pada teks untuk membuatnya redup.
   Dilarang `text-white/60`, `text-slate-500`, `text-gray-400`, atau warna
   mentah sejenis pada pekerjaan baru. Gunakan token.
4. Warna status wajib memakai token `--success`, `--warning`, `--danger`,
   atau `--info` dan disertai ikon atau teks. Jangan mengandalkan warna saja.
5. Nilai target token light/dark, tema aksen, dan pemetaan token lama ada di
   dokumen rujukan. Jangan mengganti token massal tanpa pekerjaan terpisah.

#### C. Kontras & Verifikasi

1. Semua pasangan teks/latar wajib lolos WCAG AA: 4,5:1 untuk teks biasa,
   3:1 untuk teks besar dan border/focus ring penting.
2. Setiap perubahan yang menyentuh token atau komponen wajib memeriksa light
   dan dark mode, serta tema aksen yang terdampak.
3. Jalankan audit Bagian 8 pada dokumen rujukan sebelum menyatakan selesai.
4. Jangan menurunkan ambang kontras untuk meloloskan token. Sesuaikan token
   atau layout.

---

### 3.3 Aturan Anti-Slop

Prinsipnya diadaptasi dari pendekatan Anti-Slop `design-taste-frontend` (tasteskill,
untuk landing page/portfolio). Skill aslinya **tidak dipakai lagi** di repo ini, jadi
file ini yang jadi rujukan resminya. Yang dipakai di sini hanya prinsip yang relevan
untuk aplikasi internal (dashboard, list, detail, form, modal). Aturan hero, logo
wall, bento, scroll-stacking, dan scroll cue **tidak berlaku** di repo ini.
Bab 2.1 (Tombol) dan Bab 3.1 (Lynk Dashboard Style) di file ini tetap menang bila
terjadi benturan.

#### A. Baca konteks sebelum menulis UI

1. Tentukan jenis layar (dashboard / list / detail / form / modal) dan role pemakainya.
2. Cek komponen & token yang sudah ada: `x-icon-button`, `x-flow-button`,
   `x-back-button`, `x-donut-chart`, `SparklineBuilder`, `lynk-*`. Jangan bikin pola
   baru bila komponen yang ada sudah cukup.
3. Untuk pekerjaan UI baru atau redesign, tulis satu baris **"Reading this as: ..."**
   di rencana sebelum coding. Kalau brief benar-benar ambigu, tanya **satu**
   pertanyaan; jangan mengarang arah desain.
4. Redesign: audit layar lama dulu, pertahankan yang sudah sesuai Bab 2.1/Bab 3.1, ubah
   hanya bagian yang diminta.

#### B. Anti-Default (DILARANG sebagai default)

- Gradient ungu/biru ala "AI", neon glow, dan glassmorphism generik.
- Tiga kartu fitur identik berjajar sebagai pengganti struktur konten. Kartu KPI
  dashboard tetap mengikuti Bab 3.1.
- Animasi infinite di semua elemen, atau motion tanpa alasan yang jelas.
- Font Inter sebagai default (repo memakai Plus Jakarta Sans + Outfit).
- Emoji sebagai ikon; ikon dekoratif yang tidak menyampaikan makna.
- Data palsu yang terlihat rapi: `99.99%`, `1234567`, nama "John Doe"/"Acme",
  "Lorem ipsum", testimoni atau logo klien fiktif.
- Label mikro-meta: `01 / 04`, `Stage 1`, `v1.4.2`, `last sync 4s ago`,
  `Scroll to explore`.
- Em-dash (`—`) dan en-dash (`–`) di teks yang dilihat user; pakai hyphen biasa.
  Teks lama dirapikan bertahap saat file itu disentuh.
- Teks dekoratif di bawah judul ("Latest figures from...", "4 indicators") —
  sudah dilarang di Bab 3.1.

#### C. Layout & material

- Kartu hanya bila elevation menyampaikan hierarki; selain itu pakai `divide-y`,
  border tipis, atau whitespace.
- Radius konsisten: tombol `rounded-xl`, kartu `rounded-2xl`. Jangan campur
  `rounded-md`/`rounded-lg` (Bab 2.1).
- Dilarang kartu bersarang di dalam kartu list (Bab 3.1).
- Shadow diberi tint warna background, bukan hitam pekat.
- Setiap grid multi-kolom wajib punya perilaku mobile eksplisit
  (`grid-cols-1 sm:grid-cols-2 ...`), bukan asumsi "Tailwind sudah urus".
- Satu tema per halaman: jangan menyisipkan section terang di halaman gelap
  (atau sebaliknya).
- Jangan menaruh paragraf penjelas kecil melayang di pojok kanan header section;
  taruh di bawah judul atau susun 2 kolom yang sejajar.
- Standar rinci tipografi dan warna ada di Bab 3.2 dan
  `docs/reference/TYPOGRAPHY-COLOR-STANDARD.md`. Aturan Bab 3.2 menang bila
  contoh ukuran atau warna berbeda. Penerapan massal belum dilakukan; aturan
  ini wajib dipakai untuk file baru atau file yang sedang disentuh.

#### D. State & interaksi

- Wajib ada state: loading, empty, error, success.
- Utamakan skeleton yang mengikuti bentuk konten; spinner generik hanya untuk aksi
  singkat.
- Empty state menjelaskan cara mengisi data, bukan sekadar "No data".
- Form: label di atas input, helper opsional, error di bawah input. Placeholder
  bukan pengganti label.
- Tombol wajib punya `active:scale-95`, focus ring, dan teks yang tidak wrap di
  desktop.
- Satu intent = satu label CTA. Jangan "Simpan" + "Submit" untuk aksi yang sama di
  satu halaman.

#### E. Copy & data

- Semua teks UI lewat `__('...')`; default Inggris, Indonesia lewat `lang/id.json`
  (Bab 2.1).
- Dilarang filler/AI-copy: "Elevate", "Seamless", "Unleash", "Next-Gen",
  "Revolutionize", atau kalimat mock-puitis.
- Angka harus berasal dari data riil atau diberi label contoh. Dilarang angka
  presisi palsu.
- Data demo/test memakai nama & konteks Indonesia yang wajar, bukan "John Doe".
- Baca ulang semua string sebelum selesai: judul, label, tombol, error, alt text.
  Ganti kalimat yang ambigu atau terasa seperti terjemahan mesin.

#### F. Aksesibilitas & performa

- Fokus keyboard terlihat di semua elemen interaktif; jangan `outline-none` tanpa
  pengganti.
- Ikon-only wajib punya `title`/`aria-label` (Bab 2.1).
- Hormati `prefers-reduced-motion`; animasi hanya untuk hierarki, feedback, atau
  transisi state.
- Jangan menambah dependency UI/animasi baru tanpa persetujuan; satu sistem desain
  per proyek.

---

## 4. Motion (Skala Waktu & Preset), Polish Detail & Verifikasi

### 4.1 Motion: Skala Waktu, Kurva, dan Preset Animasi (WAJIB)

Sumber: skala waktu dan kurva dari **transitions.dev** (lisensi boleh dipakai
komersial), disesuaikan dengan nilai yang sudah berjalan di repo ini. Bab ini
adalah rujukan resmi. Jangan mengarang durasi atau kurva baru di view.

**Satu animasi satu cara:** pakai CSS/Tailwind **atau** library `motion`
(sudah terpasang untuk React). Dilarang mencampur keduanya di satu elemen.

Seluruh token di bab ini **sudah terpasang** di `resources/css/app.css` pada
blok `:root`, jadi cukup dipakai lewat `var(--motion-...)`. Dilarang menulis
angka mentah baru di view.

#### A. Skala waktu resmi

| Token | Nilai | Dipakai untuk |
|---|---|---|
| `--motion-instant` | `100ms` | umpan tekan (`active:scale-95`), ganti warna ikon kecil |
| `--motion-quick` | `150ms` | tutup dropdown/modal, tukar teks, tooltip muncul |
| `--motion-fast` | `200ms` | tutup panel/toast, hover kecil, tukar ikon |
| `--motion-base` | `300ms` | transisi umum, hover kartu/tombol (**standar saat ini**) |
| `--motion-slow` | `400ms` | buka panel, skeleton ke konten, centang sukses, getar error |
| `--motion-emphasis` | `500ms` | Back panel, Add reveal, badge muncul, angka berubah |
| `--motion-shine` | `700ms` | **khusus** efek kilau tombol, jangan dipakai untuk hal lain |

**Angka `300ms` dipertahankan** karena sudah dipakai di 187 tempat. Jangan
mengubahnya massal; migrasi dilakukan bertahap saat file disentuh.

**Durasi khusus data dashboard (sudah berjalan, JANGAN diubah):** stagger
`650ms`, area/progress `1000ms`, donut `1200ms`, sparkline `1400ms`, count-up
angka `1800ms` (Bab 3.1 poin 5).

**Siklus khusus skeleton:** denyut `1.4 detik` (preset 4) adalah siklus CSS
keyframes, bukan kelas `duration-*`, jadi tidak masuk skala durasi Tailwind
dan tidak diperiksa penjaga durasi.

#### B. Kurva resmi

| Token | Nilai | Dipakai untuk |
|---|---|---|
| `--motion-ease-ui` | `cubic-bezier(0.22, 1, 0.36, 1)` | buka/tutup, geser, resize (kurva utama aplikasi) |
| `--motion-ease-inout` | `ease-in-out` | tukar teks/ikon, skeleton ke konten |
| `--motion-ease-out` | `ease-out` | tooltip |
| `--motion-ease-bounce` | `cubic-bezier(0.34, 1.36, 0.64, 1)` | badge dan centang sukses (memantul halus) |
| `--motion-ease-linear` | `linear` | shimmer dan denyut skeleton |

Kurva `--motion-ease-ui` sudah dipakai toast dan dashboard Lynk, jadi jangan
diganti. Dilarang memakai `ease` bawaan atau `cubic-bezier` buatan sendiri
untuk pekerjaan baru.

Catatan: di `app.css` sudah ada `--ease-out` bernilai
`cubic-bezier(0.16, 1, 0.3, 1)` yang dipakai kurva lama sidebar. Biarkan apa
adanya dan **jangan dipakai untuk komponen baru**; komponen baru memakai
`--motion-ease-ui`.

#### C. Preset resmi

Dua belas preset berikut adalah satu-satunya pola animasi yang diizinkan.
Pakai nilai di tabel apa adanya.

| # | Preset | Kapan dipakai | Nilai wajib |
|---|---|---|---|
| 1 | **Modal buka/tutup** | Modal, dialog, konfirmasi | opacity `0 → 1` + scale `0.96 → 1`; buka `--motion-base`, tutup `--motion-quick`; `--motion-ease-ui`; titik tumbuh di tengah |
| 2 | **Dropdown/menu tumbuh** | Menu aksi, filter, pilihan | opacity + scale `0.97 → 1`; `--motion-quick`; `--motion-ease-ui`; titik tumbuh dari sisi tombol pemicu |
| 3 | **Toast masuk/keluar** | Semua toast | geser `8px` + opacity; masuk `--motion-slow`, keluar `--motion-fast`; `--motion-ease-ui`; kartu di belakang turun `8px` per tumpukan |
| 4 | **Skeleton ke konten** | Daftar/kartu yang masih memuat | denyut `linear` **1.4 detik** berulang; saat data siap ganti silang `--motion-slow` |
| 5 | **Centang sukses** | Aksi berhasil di toast/dialog | gambar garis centang **400ms** + pop scale `0.8 → 1` dengan `--motion-ease-bounce` |
| 6 | **Getar error form** | Isian ditolak, aksi gagal | geser `0 → 6px → -6px → 6px → 0` dalam **400ms**; maksimal 3 ayunan; garis merah muncul `--motion-quick` |
| 7 | **Tukar ikon** | Ikon berubah per state (buka/tutup, suka) | redup + blur `2px` + scale `0.98 → 1`; `--motion-fast`; `--motion-ease-inout` |
| 8 | **Angka berubah** | Angka berubah **setelah** halaman tampil | angka lama naik `4px` + hilang `--motion-quick`; angka baru dari bawah `4px` + muncul `--motion-quick` |
| 9 | **Tab/segmen geser** | 2+ bagian sejajar | **WAJIB** `RubberSegment` yang sudah ada (Bab 1.2). Dilarang membuat sendiri |
| 10 | **Tooltip** | Keterangan singkat saat arahkan | muncul `--motion-quick` `--motion-ease-out` setelah jeda **300ms**; hilang instan `--motion-instant` |
| 11 | **Baris daftar masuk** | Daftar/kartu pertama kali tampil | geser `8px` + opacity `--motion-slow`; jeda **40ms** per baris, **maksimal 8 baris** |
| 12 | **Panel geser** | Drawer/panel samping | masuk `--motion-slow`, keluar `--motion-fast`; `--motion-ease-ui`; geser penuh dari sisi masuk |

**Catatan preset 8:** count-up `1800ms` di dashboard (Bab 3.1) tetap dipakai
untuk **pemuatan pertama**. Preset 8 hanya untuk angka yang berubah karena
aksi user atau data masuk, supaya tidak terasa lambat.

#### D. Aturan pakai

1. **Hanya `transform` dan `opacity`.** Dilarang menganimasikan `width`,
   `height`, `top`, `left`, `margin`. Pengecualian: buka-tutup akordeon boleh
   memakai trik `grid-template-rows`, dan `<x-flow-button>` mengikuti template
   21st.dev (lingkaran dan lebarnya ikut beranimasi).
2. **Dilarang `transition: all`** pada animasi baru; sebutkan propertinya.
   Boleh tetap untuk komponen yang sudah ada agar tidak mengubah perilaku.
3. **Masuk hanya sekali.** Animasi masuk hanya saat halaman/tab pertama
   dibuka, bukan diulang setiap kali menggulir.
4. **Animasi berulang hanya untuk** skeleton dan shimmer. Selain itu dilarang.
5. **Tidak ada interaksi lebih dari `500ms`.** Bila terasa perlu lebih lama,
   itu tanda animasinya salah, bukan durasinya yang kurang. Pengecualian:
   `<x-flow-button>` (600–800ms, bagian dari template) dan efek kilau tombol
   (`--motion-shine`, 700ms).
6. **Hormati pengaturan "kurangi gerakan" perangkat.** Semua preset wajib
   berhenti otomatis; animasi dashboard tidak boleh menghalangi pembacaan angka.
7. **Satu animasi per elemen.** Jangan menumpuk dua efek pada elemen yang sama.
8. **Jangan mengubah yang sudah mapan:** tombol Back (panel meluncur
   `500ms`), Add reveal (`500ms`), `<x-flow-button>`, `RubberSegment`,
   `GlideSelect`, dan animasi dashboard Lynk. Preset di atas hanya untuk yang
   belum ada.
9. **Pengecualian ambient dekoratif halaman auth.** Efek latar dekoratif di
   halaman login/auth (aurora, kilau panel, sparkle, ring) boleh berulang
   maksimal 15 elemen karena bukan animasi interaksi. Wajib hanya memakai
   `transform`/`opacity`, berhenti saat tab tidak aktif, dan mati pada
   `prefers-reduced-motion`.

#### E. Cara menulis

- CSS: `transition: transform var(--motion-base) var(--motion-ease-ui);`
  Tambahkan `@media (prefers-reduced-motion: reduce) { transition: none; }`.
- Tailwind (bila tidak memakai variabel): `transition-transform duration-300`
  + `motion-reduce:transition-none`. Durasi wajib dari tabel bagian A.
- React (`motion`): `transition={{ duration: 0.3, ease: [0.22, 1, 0.36, 1] }}`
  dan hentikan bila `useReducedMotion()` bernilai benar. Angka `0.3` mengikuti
  `--motion-base` dalam satuan detik.
- Blade/Alpine: `x-transition:enter` dan `x-transition:leave` dengan durasi
  dari tabel, bukan angka tebakan.

#### F. Checklist sebelum merge

1. Durasi dan kurva diambil dari tabel Bab 4.1, bukan dikarang.
2. Hanya `transform`/`opacity` yang dianimasikan.
3. Preset yang sudah ada tidak ditimpa (Back, Add reveal, `RubberSegment`,
   `GlideSelect`, dashboard).
4. Light & dark, desktop & HP: animasi sama, tidak ada yang "nyangkut".
5. "Kurangi gerakan" aktif: animasi berhenti, isi tetap terbaca.
6. Bila menambah kelas Tailwind baru: `npm run build` dari `/var/www/3dyapp`.

---

### 4.2 Polish Detail: Bayangan, Garis, Radius & Ikon (WAJIB)

Sumber: ringkasan aturan **Better UI** (`jakubkrehel/better-ui`). Skill-nya
**tidak dipasang** di repo ini; isi yang relevan dicatat di sini agar tidak
ada sumber aturan ganda. Prinsipnya: **nilai yang pasti**, bukan kira-kira.

**Batas kewenangan:** kalau `DESIGN_SYSTEM.md` sudah menentukan sesuatu
(mis. tombol wajib `rounded-xl`), aturan di sini **tidak boleh mengubahnya**.
Pilihan yang sengaja konsisten di repo ini bukan temuan, bukan pelanggaran.

#### A. Radius bersarang

1. Bila dua permukaan bertumpuk dengan jarak dalam yang terlihat, **radius
   luar = radius dalam + jarak dalam + tebal garis**.
2. Contoh: kartu `rounded-2xl` berisi kotak `rounded-xl` dengan jarak `4px`
   → radius dalam `12px`, radius luar `16px`. Cocok.
3. Kalau jarak dalam **lebih dari 24px** atau jarak sengaja tidak rata,
   perlakukan sebagai **dua permukaan terpisah** dan pakai token masing-masing.
4. Dilarang memberi radius sama pada induk dan anak yang diberi jarak dalam;
   hasilnya terlihat "nyempil".
5. Kotak ikon, kotak tanggal, badge, dan avatar di dalam kartu bukan permukaan
   bersarang. Pakai token masing-masing (`rounded-xl`/`rounded-full`) tanpa
   wajib mengikuti rumus di atas.

#### B. Bayangan untuk kedalaman, garis untuk struktur

1. **Garis** dipakai untuk pemisah baris, sel tabel, kolom input, dan status
   terpilih.
2. **Bayangan** dipakai untuk kedalaman/kartu mengambang, bukan garis tebal.
3. Bila memakai cincin `box-shadow: 0 0 0 1px` tanpa garis, sertakan juga
   `border: 1px solid transparent` agar mode kontras paksa tetap menggambar
   tepi.
4. Bayangan wajib diberi tint warna latar, bukan hitam pekat (Bab 3.3 bagian C).

#### C. Garis tepi gambar

1. Gambar konten diberi garis dalam `1px` dengan jarak `1px`.
2. Warna: `oklch(0 0 0 / 0.1)` di terang dan `oklch(1 0 0 / 0.1)` di gelap.
3. Dilarang memakai warna aksen atau hitam pekat; tint-nya akan muncul sebagai
   garis berwarna di tepi gambar.
4. Logo dan ilustrasi transparan tidak perlu garis.

#### D. Hover hanya untuk perangkat ber-mouse

1. Gaya hover-only wajib dibungkus `@media (hover: hover)`.
2. **Tailwind 3 (versi repo ini) belum otomatis** membungkusnya; Tailwind 4
   sudah. Jadi untuk komponen baru yang memakai `hover:` murni, bungkus
   dengan media query atau tambahkan varian `pointer-fine`.
3. Pada layar sentuh, `:hover` bisa "nyangkut" setelah disentuh dan terlihat
   seperti status terpilih yang macet.
4. Bila kontrol punya efek tekan sendiri, setel
   `-webkit-tap-highlight-color: transparent` agar tidak muncul kilatan abu.

#### E. Scroll di dalam lapisan mengambang

1. Modal, drawer, menu, dan panel samping yang bisa digulir wajib memakai
   `overscroll-behavior: contain`.
2. Tanpa itu, menggeser sampai ujung ikut menggeser halaman di belakangnya.

#### F. Ikon

1. **Ketebalan ikon mengikuti berat teks** di sebelahnya: `1.5px` untuk teks
   biasa sampai `2.5px` untuk teks tebal. Aturan rumus di Bab 2.1 tetap dipakai
   (`stroke-width × ukuran ikon / 24`). Untuk ikon di dalam tombol berlabel,
   aturan Bab 2.1 menang (`h-4 w-4` + `stroke-width="3.5"`).
2. **Satu keluarga ikon per permukaan.** Repo ini memakai `<x-icon>`; jangan
   mencampur ikon dari sumber lain di satu halaman.
3. **Satu SVG, warna per state.** Ikon memakai `currentColor` dan mengambil
   warna dari CSS, bukan file terpisah per state. Bentuk garis (outline)
   adalah bawaan; bentuk penuh (fill) menandai aktif.
4. Ikon yang maknanya mengikuti arah baca boleh dicerminkan saat bahasa
   kanan-ke-kiri; ikon lain tidak.

#### G. Daftar periksa cepat

| Terdeteksi | Perbaikan |
|---|---|
| Induk dan anak memakai radius sama padahal ada jarak dalam | Tambahkan jarak dalam ke radius luar |
| `box-shadow: 0 0 0 1px` tanpa garis | Tambahkan `border: 1px solid transparent` |
| Garis tepi gambar berwarna aksen atau hitam pekat | `outline-black/10` + `dark:outline-white/10` |
| `fill="#..."` atau `stroke="#..."` di dalam ikon | Ganti ke `currentColor` |
| `hover:` di luar `@media (hover: hover)` | Bungkus dengan media query |
| `overflow-y-auto` di modal/menu tanpa `overscroll-behavior` | Tambahkan `overscroll-behavior: contain` |

#### H. Pelaporan

1. Tanpa browser, periksa setiap state dari kode: normal, hover, tekan,
   terpilih, memuat, dan kosong.
2. Dengan browser, jalankan tiap state di mode terang dan gelap.
3. State yang tidak bisa diperiksa ditulis **"belum diverifikasi"**, bukan
   dianggap lulus.

---

### 4.3 Pre-Flight Check, Verifikasi Penjaga & Rujukan

#### A. Pre-Flight Check (sebelum bilang "selesai")

1. Buka halaman di light & dark mode, desktop & mobile.
2. Cek kontras teks, tombol, placeholder, dan focus ring.
3. Cek state: loading, empty, error, sukses.
4. Cek keyboard: Tab, Enter, Esc, dan focus ring.
5. Cek tidak ada teks filler, em-dash, angka palsu, atau nama generik.
6. Cek tombol mengikuti Bab 2.1 (radius, ikon, hierarki CTA).
7. Cek tidak ada kartu bersarang, 3 kartu identik, atau section theme flip.
8. Jalankan `npm run build` dari `/var/www/3dyapp` bila ada kelas Tailwind baru.

#### B. Verifikasi & penjaga

1. `php artisan test --filter=UiFeedbackStandardTest` — menolak view yang
   masih memakai `confirm()` atau komponen feedback lama.
2. `php artisan test --filter=DesignSystemGuardTest` — menolak dropdown
   bawaan browser, teks di bawah 12px, dan durasi animasi di luar skala resmi.
3. Bila menambah kelas Tailwind baru: `npm run build` dari `/var/www/3dyapp`
   (folder utama) setelah merge — jangan dari folder divisi.
4. Jalankan Pre-Flight Check (bagian A) sebelum menyatakan selesai.
5. File view yang sedang disentuh dimigrasi bertahap: **yang wajib patuh
   adalah bagian yang diubah atau ditambah** (baris, komponen, atau blok yang
   disentuh). Pelanggaran lama di bagian lain file itu dicatat sebagai temuan,
   tidak wajib diperbaiki dalam paket yang sama; jangan merapikan massal tanpa
   paket terpisah.
6. Animasi baru wajib lolos checklist Bab 4.1 bagian F.
7. Elemen yang menyentuh bayangan, garis tepi, radius bersarang, atau hover
   wajib lolos daftar periksa Bab 4.2 bagian G.
8. Setelah mengubah file ini: `php artisan view:clear` dan
   `sudo systemctl reload php8.3-fpm` di folder utama (lihat `AGENTS.md` §2.3).

**Batas minimum penjaga otomatis:** `DesignSystemGuardTest` hanya memeriksa
baris yang baru ditambah. Lolos penjaga bukan berarti seluruh file sudah
patuh; Pre-Flight Check (bagian A) tetap dijalankan untuk bagian yang
disentuh.

#### C. Rujukan lain

- `docs/reference/TYPOGRAPHY-COLOR-STANDARD.md` — sumber lengkap tipografi &
  warna (Bab 3.2 merangkum aturan wajibnya).
- `docs/reference/DESIGN.md` — design token, layout, daftar komponen Blade.
- `docs/reference/DARK-MODE-SYSTEM.md` — sistem dark mode & tema aksen.
- Pekerjaan UI otomatis memuat aturan file ini (peta skill `AGENTS.md` §8.1).

**Sumber luar (hanya bahan, bukan aturan tambahan).** Isinya sudah diringkas
ke Bab 4.1 dan Bab 4.2; yang dipakai tetap aturan di file ini.

- **transitions.dev** — skala waktu, kurva, dan preset animasi (Bab 4.1).
  Boleh dipakai komersial; hanya dilarang dijual ulang sebagai library tandingan.
- **Better UI** (`jakubkrehel/better-ui`) — aturan polish permukaan dan ikon
  (Bab 4.2). Skill-nya tidak dipasang sebagai skill AI.
- **UI Skills** (`ibelick/ui-skills`) — katalog untuk mencari skill desain,
  bukan kumpulan aturan. Tidak dipasang.

Dilarang menyalin aturan dari sumber luar langsung ke view tanpa mencatatnya
di Bab 4.1 atau Bab 4.2 lebih dulu.
