#!/usr/bin/env bash
# Buat folder kerja bersama untuk satu divisi (AGENTS.md §1).
#
# Pemakaian:
#   scripts/worktree-divisi.sh <divisi> [--ringan]
#
# Contoh:
#   scripts/worktree-divisi.sh sales
#   scripts/worktree-divisi.sh tek --ringan
#
# Hasil:
#   Folder : /var/www/3dyapp-<divisi>
#   Branch : feature/div-<divisi>
#   Database: SQLite di dalam folder (dipakai bersama divisi)
#
# --ringan: buat folder tanpa composer install/migrate (hemat disk).
#           Saat mulai kerja jalankan:
#             cd /var/www/3dyapp-<divisi>
#             composer install && php artisan key:generate && php artisan migrate --seed
#
# Sekali per divisi, folder di /var/www dibuat oleh root:
#   sudo mkdir -p /var/www/3dyapp-<divisi>
#   sudo chown <user>:www-data /var/www/3dyapp-<divisi>
#   sudo chmod 2775 /var/www/3dyapp-<divisi>
# Setelah folder ada, jalankan script ini.

set -euo pipefail
umask 002

die() { echo "✗ $1" >&2; exit 1; }

[ $# -ge 1 ] && [ $# -le 2 ] || die "pemakaian: scripts/worktree-divisi.sh <divisi> [--ringan]"

DIVISI="$1"
RINGAN=0

if [ "${2:-}" = "--ringan" ]; then
  RINGAN=1
elif [ -n "${2:-}" ]; then
  die "opsi tidak dikenal: ${2}"
fi

case "$DIVISI" in
  mkt|sales|inside|estimator|tek|admin|cus|mng|sys) ;;
  *) die "divisi tidak dikenal: $DIVISI (pilih: mkt sales inside estimator tek admin cus mng sys)" ;;
esac

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
MAIN="$(git -C "$SCRIPT_DIR/.." worktree list --porcelain | awk '/^worktree /{print $2; exit}')"

[ -n "${MAIN:-}" ] && [ -d "$MAIN/.git" ] || die "folder utama tidak ditemukan."

FOLDER="/var/www/3dyapp-$DIVISI"
BRANCH="feature/div-$DIVISI"

if [ -d "$FOLDER" ] && [ -n "$(ls -A "$FOLDER" 2>/dev/null)" ]; then
  die "folder sudah dipakai: $FOLDER. Selesaikan pekerjaan di sana dulu."
fi

if git -C "$MAIN" worktree list --porcelain | grep -q "^branch refs/heads/$BRANCH$"; then
  die "branch $BRANCH sedang dipakai di folder lain. Satu divisi satu folder."
fi

if [ ! -d "$FOLDER" ]; then
  mkdir "$FOLDER" 2>/dev/null || die "tidak bisa membuat $FOLDER. Buat sekali dengan root:
  sudo mkdir -p $FOLDER
  sudo chown $(id -un):www-data $FOLDER
  sudo chmod 2775 $FOLDER
lalu jalankan ulang script ini."
fi

echo "→ Menyiapkan folder $FOLDER"
git -C "$MAIN" fetch origin main --quiet

if git -C "$MAIN" show-ref --verify --quiet "refs/heads/$BRANCH"; then
  git -C "$MAIN" worktree add "$FOLDER" "$BRANCH"
elif git -C "$MAIN" show-ref --verify --quiet "refs/remotes/origin/$BRANCH"; then
  git -C "$MAIN" worktree add "$FOLDER" -b "$BRANCH" "origin/$BRANCH"
else
  git -C "$MAIN" worktree add --no-track "$FOLDER" -b "$BRANCH" origin/main
fi

cp "$MAIN/.env.example" "$FOLDER/.env"
: > "$FOLDER/database/database.sqlite"

if [ -d "$MAIN/public/build" ]; then
  ln -s "$MAIN/public/build" "$FOLDER/public/build"
else
  echo "! public/build di folder utama belum ada. Jalankan 'npm run build' di $MAIN."
fi

git -C "$FOLDER" config core.sharedRepository group

if [ "$RINGAN" -eq 1 ]; then
  echo "→ Mode ringan: vendor dan database belum disiapkan."
else
  echo "→ composer install"
  cd "$FOLDER"
  composer install --no-interaction --prefer-dist

  echo "→ key:generate + migrate + seed"
  php artisan key:generate --force
  php artisan migrate --seed --force
fi

chmod -R g+rwX "$FOLDER"

echo
echo "✓ Folder divisi siap"
echo "  Folder   : $FOLDER"
echo "  Branch   : $BRANCH"
echo "  Database : SQLite ($FOLDER/database/database.sqlite)"
echo
echo "Aturan serah terima:"
echo "  - Satu orang pada satu waktu."
echo "  - Sebelum ditinggalkan: commit + push."
echo "  - Yang lanjut: git pull dulu."
