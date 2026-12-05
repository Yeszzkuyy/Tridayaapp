---
name: 3DY UI Anti-Slop
description: "Filter anti-slop untuk pekerjaan UI 3DY App (Blade, Livewire, React, dashboard, form, modal, toast, dropdown, chart). Gunakan sebelum dan selama membangun atau mereview layar yang terlihat user, sebagai pendamping wajib DESIGN_SYSTEM.md. Menolak pola AI generik, data palsu, copy filler, dan dekorasi tanpa tujuan; arah visual tetap dari DESIGN_SYSTEM.md."
metadata:
  opencode/autoinvoke: true
  category: ui
  upstream: "https://github.com/miqdadbadjuber/anti-slop"
  upstream_commit: "6437589dbe16b664f2f4e09ec93d66ab3452b3b5"
  upstream_version: "4.0.1"
---

# 3DY UI Anti-Slop

Skill ini adalah **filter**, bukan style guide. Arah visual tetap dari
`DESIGN_SYSTEM.md`. Skill ini tidak boleh mengubah palette, font, radius,
komponen, atau layout yang sudah ditetapkan.

## Urutan aturan

1. `AGENTS.md` - cara kerja, commit, keamanan, test, dan review.
2. `DESIGN_SYSTEM.md` - arah visual, komponen, token, dan checklist.
3. Skill ini - filter, hard gate, dan cara review UI.
4. `references/antislop-core.md` dan `references/antislop-ui.md` - detail upstream.

Kalau aturannya berbeda, yang lebih atas menang. Jangan memakai aturan upstream
untuk membatalkan `DESIGN_SYSTEM.md`.

## Kapan dipakai

- Sebelum membuat atau mengubah dashboard, list, detail, form, modal, toast,
  dropdown, chart, sparkline, atau halaman user-facing lain.
- Saat mereview UI sebelum merge atau sebelum bilang "selesai".
- Saat menulis copy UI, empty state, error, atau label tombol.
- Saat memilih motion, ikon, chart, atau pola layout baru.

Tidak perlu dipakai untuk backend, query, migration, atau test non-UI.

## Mode

Selalu pakai mode **during**. Jangan bertanya "during atau after" karena
`AGENTS.md` sudah mengatur alur kerja.

Untuk audit UI yang sudah ada: baca dan laporkan temuan dulu, jangan ubah kode
tanpa persetujuan user. Format temuan mengikuti mode review di `AGENTS.md`:
tabel `severity | lokasi/file | deskripsi | rekomendasi fix`.

## Reading this as

Sebelum coding UI baru atau redesign, tulis satu baris di rencana:

> Reading this as: `<jenis layar>` untuk `<role>`, gaya Lynk 3DY yang bersih dan
> data-driven, dial ENERGY `<1-3>` / RHYTHM `<1-3>` / MOTION `<1-3>`.

Default 3DY: **ENERGY 1 / RHYTHM 1 / MOTION 1**. Naikkan hanya kalau halaman
memang membutuhkan, bukan karena "biar terlihat ramai".

Contoh:

> Reading this as: dashboard sales internal untuk lead marketing, gaya Lynk 3DY
> yang bersih dan data-driven, dial ENERGY 1 / RHYTHM 1 / MOTION 1.

## Filter inti

### 1. Purpose test

Sebelum memakai gradient, glassmorphism, shadow, glow, badge, animasi, kartu,
atau ikon dekoratif, jawab satu baris: **ini melayani apa?** Kalau jawabannya
hanya "biar terlihat AI", "biar modern", atau "biar aman", hapus.

### 2. Tiga dial

Tentukan dan pegangan sampai selesai:

| Dial | 1 - Calm | 2 - Balanced | 3 - Bold |
|---|---|---|---|
| ENERGY | Tenang, padat data | Seimbang | Ekspresif |
| RHYTHM | Grid konsisten | Beberapa variasi | Asimetris |
| MOTION | Hover/transition saja | Scroll reveal | Koreografi |

Untuk aplikasi internal 3DY, default-nya 1/1/1. Halaman publik atau campaign
boleh lebih tinggi, tetapi tetap dalam `DESIGN_SYSTEM.md`.

### 3. Liveliness

- Satu focal point per layar.
- Hierarki lewat weight, ukuran, dan warna, bukan dekorasi.
- Whitespace sebagai pemisah, bukan sisa ruang.
- Satu accent yang dipakai sengaja, bukan accent di semua elemen.
- Satu identity motif yang konsisten dengan Lynk 3DY.

### 4. Bukti, bukan klaim

- Angka harus dari data riil atau diberi label contoh.
- Dilarang testimoni, logo klien, atau statistik fiktif.
- Dilarang `99.99%`, "John Doe", "Acme", atau copy filler.
- Kalau data belum ada, tampilkan empty state yang jujur.

### 5. Functional completeness

- Setiap tombol, link, dropdown, dan form punya perilaku nyata.
- Tidak ada `href="#"` atau tombol yang tidak melakukan apa-apa.
- Wajib ada state loading, empty, error, dan success.

## Hard gate 3DY

Semua jawaban harus **tidak**:

1. Ada em-dash (`—`) atau en-dash (`–`) di teks UI. Pakai hyphen biasa.
2. Ada horizontal overflow di 320px, teks keluar container, atau layout rusak.
3. Ada angka, testimoni, logo, atau klaim palsu.
4. Ada link/button mati atau `href="#"`.
5. Tidak ada state loading, empty, error, atau success.
6. Tidak bisa dinavigasi keyboard (Tab, Enter, Esc) atau focus ring tidak terlihat.
7. Kontras di bawah WCAG AA (4.5:1 teks normal, 3:1 teks besar).
8. Light/dark mode atau mobile/desktop rusak di salah satu mode.
9. Memakai `window.confirm()`, `alert()`, atau dialog konfirmasi buatan sendiri.
10. Memakai `<select>` native baru atau dropdown `div absolute` buatan sendiri.
11. Menulis class tombol manual, bukan komponen `x-*`.
12. Menambah dependency UI/animasi baru tanpa persetujuan.
13. Mengabaikan `prefers-reduced-motion`.

## Peta arah 3DY

| Area | Acuan |
|---|---|
| Prinsip, Lynk, anti-slop, accent | `DESIGN_SYSTEM.md` §1 |
| Layout, header, kartu, list | `DESIGN_SYSTEM.md` §2 |
| Tombol, CTA, ikon, label | `DESIGN_SYSTEM.md` §3 |
| Dashboard, KPI, sparkline, donut, motion | `DESIGN_SYSTEM.md` §4 |
| Font, skala, token, dark mode, kontras | `DESIGN_SYSTEM.md` §5 |
| Form, state, toast, konfirmasi | `DESIGN_SYSTEM.md` §6 |
| Dropdown dan menu aksi | `DESIGN_SYSTEM.md` §7 |
| Copy dan data | `DESIGN_SYSTEM.md` §8 |
| Aksesibilitas dan motion | `DESIGN_SYSTEM.md` §9 |
| Pre-flight | `DESIGN_SYSTEM.md` §10 |
| Daftar komponen | `DESIGN_SYSTEM.md` Lampiran A |

## Konflik upstream yang sudah diputuskan

| Topik upstream | Keputusan 3DY |
|---|---|
| Radius (R-11): hindari pill/radius besar seragam | Tombol `rounded-xl`, kartu `rounded-2xl`, pill `rounded-full`. Ikuti `DESIGN_SYSTEM.md` §2.3 dan §3.2. |
| Warna (R-01, R-29): maksimal 2-3 warna + accent | Satu accent tema + status semantik. Ikuti §1.3 dan §5.4. |
| Font (R-06): hindari font default | Plus Jakarta Sans dan Outfit. Ikuti §5.1. |
| Dark mode (R-21): butuh alasan/toggle | 3DY memakai `.dark` dan token accent. Ikuti §5.5. |
| Kartu KPI (R-14): hindari kartu identik | KPI 3DY mengikuti §4.1, tetapi wajib data riil. |
| Motion (R-19): hindari animasi template | Ikuti motion Lynk §4.4 dan `prefers-reduced-motion`. |
| Ikon (R-04): hindari ikon generik/Lucide | Pakai `<x-icon>`/`<x-icon-button>` dan daftar ikon §3.4. |
| CTA (R-15): hindari CTA generik | Pakai hierarki CTA §3.3, satu CTA primer per halaman. |
| Layout (R-05): hindari template generik | Struktur dashboard/list 3DY mengikuti §2 dan §4. |
| Arah desain (R-37): butuh DESIGN.md | `DESIGN_SYSTEM.md` berperan sebagai DESIGN.md. |

Kalau ada aturan upstream yang tidak tercantum di tabel ini dan bertentangan
dengan `DESIGN_SYSTEM.md`, ikuti `DESIGN_SYSTEM.md` dan catat alasannya.

## Checklist sebelum selesai

1. Sudah menulis "Reading this as" dan dial yang dipakai.
2. Setiap keputusan visual besar punya alasan satu baris.
3. Tidak ada data palsu, copy filler, em-dash, atau nama generik.
4. Komponen memakai `x-*`; tidak ada tombol/dropdown/konfirmasi manual.
5. Satu CTA primer per halaman; aksi lain icon-only.
6. Light dan dark mode, desktop dan mobile sudah dicek.
7. Keyboard, focus ring, dan kontras AA sudah dicek.
8. Loading, empty, error, dan success state ada.
9. Motion menghormati `prefers-reduced-motion`.
10. `npm run build` dijalankan dari `/var/www/3dyapp` bila ada kelas Tailwind baru.
11. Test UI yang relevan lulus, minimal `UiFeedbackStandardTest`.
12. Laporan akhir memakai format Test & review di `AGENTS.md`, bukan PASS/FAIL mentah.

## Referensi

- `references/antislop-core.md` - core rules R-01 sampai R-40, tiers, liveliness, Delivery Gate.
- `references/antislop-ui.md` - anti-pattern UI: warna, layout, komponen, dekorasi, motion, performa.
- `docs/reference/anti-slop-upstream/` - salinan resmi lengkap tujuh skill upstream, commit `6437589dbe16b664f2f4e09ec93d66ab3452b3b5`, versi 4.0.1.
- `LICENSE-antislop` - lisensi MIT dari upstream.

## Atribusi

Diadaptasi dari [miqdadbadjuber/anti-slop](https://github.com/miqdadbadjuber/anti-slop),
commit `6437589dbe16b664f2f4e09ec93d66ab3452b3b5`, versi 4.0.1, lisensi MIT.
Bagian yang diubah: mode dihapus, arah desain dipetakan ke `DESIGN_SYSTEM.md`,
dan konflik komponen 3DY diselesaikan di tabel atas.
