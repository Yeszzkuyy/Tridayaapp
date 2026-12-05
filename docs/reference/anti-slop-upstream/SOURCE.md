# Anti-Slop Upstream

Salinan resmi repository [miqdadbadjuber/anti-slop](https://github.com/miqdadbadjuber/anti-slop)
untuk acuan dan audit. Folder ini **bukan skill aktif** dan tidak dibaca
otomatis oleh OpenCode.

## Sumber

| Field | Nilai |
|---|---|
| Repository | https://github.com/miqdadbadjuber/anti-slop |
| Commit | `6437589dbe16b664f2f4e09ec93d66ab3452b3b5` |
| Versi | `4.0.1` |
| Diunduh | 2026-12-04 |
| Lisensi | MIT, lihat `LICENSE` |

## Isi

Folder `skills/` berisi tujuh skill resmi:

- `antislop` - core rules R-01 sampai R-40, liveliness, Delivery Gate
- `antislop-ui` - anti-pattern UI dan visual
- `antislop-code` - higiene komentar kode
- `antislop-copywriting` - copywriting
- `antislop-human` - aksesibilitas dan kontras
- `antislop-layoutmobile` - layout mobile
- `antislop-pixel` - pemeriksaan visual

## Hubungan dengan skill 3DY

Skill aktif tetap satu: `.opencode/skills/3dy-ui-anti-slop/`.

- `references/antislop-core.md` dan `references/antislop-ui.md` adalah versi
  operasional yang sudah dipetakan ke `DESIGN_SYSTEM.md`.
- Folder ini menyimpan teks asli untuk membandingkan hasil adaptasi.
- Jika ada pembaruan upstream, perbarui salinan ini dan sesuaikan reference
  operasional. Jangan mengaktifkan ketujuh skill resmi secara terpisah karena
  aturannya bisa bertabrakan dengan `DESIGN_SYSTEM.md`.

## Verifikasi cepat

```bash
# Jumlah skill resmi
find docs/reference/anti-slop-upstream/skills -maxdepth 2 -name SKILL.md | wc -l

# Semua rule inti
grep -oE 'R-[0-9]{2}' \
  docs/reference/anti-slop-upstream/skills/antislop/SKILL.md \
  | sort -u | wc -l
```
