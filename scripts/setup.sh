#!/usr/bin/env bash
# =============================================================================
# Portal Aspirasi — setup otomatis
# Jalankan dari folder hasil ekstrak kit:   bash scripts/setup.sh
# Aman dijalankan ulang (idempoten): langkah yang sudah selesai dilewati.
# Opsi:
#   --skip-dusk     lewati instalasi Laravel Dusk / ChromeDriver
#   --skip-git      jangan inisialisasi git
# =============================================================================
set -euo pipefail

SKIP_DUSK=0; SKIP_GIT=0
for arg in "$@"; do
  case "$arg" in
    --skip-dusk) SKIP_DUSK=1 ;;
    --skip-git)  SKIP_GIT=1 ;;
    *) echo "Opsi tidak dikenal: $arg" >&2; exit 2 ;;
  esac
done

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

step() { printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }
ok()   { printf '\033[0;32m✔ %s\033[0m\n' "$*"; }
warn() { printf '\033[0;33m⚠ %s\033[0m\n' "$*"; }
die()  { printf '\033[0;31m✖ %s\033[0m\n' "$*" >&2; exit 1; }

# -----------------------------------------------------------------------------
step "1/9 Cek prasyarat"
command -v php >/dev/null      || die "PHP belum terpasang (butuh 8.3+)."
php -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' || die "PHP minimal 8.3 (sekarang $(php -r 'echo PHP_VERSION;'))."
command -v composer >/dev/null || die "Composer belum terpasang."
command -v node >/dev/null     || die "Node.js belum terpasang (butuh 20+)."
node -e 'process.exit(parseInt(process.versions.node) >= 20 ? 0 : 1)' || die "Node.js minimal 20."
command -v npm >/dev/null      || die "npm belum terpasang."
command -v git >/dev/null      || die "git belum terpasang."
for ext in mbstring pdo_mysql gd zip; do
  php -m | grep -qi "^$ext$" || warn "Ekstensi PHP '$ext' tidak ditemukan (dibutuhkan nanti)."
done
ok "Prasyarat terpenuhi"

# -----------------------------------------------------------------------------
step "2/9 Kerangka Laravel 13"
if [[ -f artisan ]]; then
  ok "Laravel sudah ada, dilewati"
else
  rm -rf .laravel-tmp
  composer create-project laravel/laravel:^13.0 .laravel-tmp --no-interaction --prefer-dist
  # Salin tanpa menimpa file kit (README.md, config/aspirasi.php, dll.)
  cp -rn .laravel-tmp/. .
  rm -rf .laravel-tmp
  ok "Laravel terpasang, file kit tidak ditimpa"
fi

# -----------------------------------------------------------------------------
step "3/9 .gitignore & .env"
if [[ -f .gitignore.append ]]; then
  cat .gitignore.append >> .gitignore && rm .gitignore.append
  ok ".gitignore digabung"
fi
if ! grep -q '^SENTIMENT_DRIVER=' .env.example; then
  printf '\nSENTIMENT_DRIVER=fake\nSENTIMENT_INDOBERT_URL=http://127.0.0.1:8001/predict\nSENTIMENT_API_KEY=\n' >> .env.example
fi
[[ -f .env ]] || cp .env.example .env
grep -q '^APP_KEY=base64' .env || php artisan key:generate --no-interaction
sed -i.bak 's/^APP_TIMEZONE=.*/APP_TIMEZONE=Asia\/Jakarta/; s/^APP_LOCALE=.*/APP_LOCALE=id/' .env && rm -f .env.bak
ok ".env siap (DB default bawaan Laravel; ganti ke MySQL lihat README)"

# -----------------------------------------------------------------------------
step "4/9 Paket Composer sesuai PRD"
need_pkg() { ! composer show "$1" >/dev/null 2>&1; }
pkgs=(); for p in spatie/laravel-permission intervention/image barryvdh/laravel-dompdf maatwebsite/excel; do need_pkg "$p" && pkgs+=("$p"); done
((${#pkgs[@]})) && composer require "${pkgs[@]}" --no-interaction
dev=(); for p in laravel/breeze laravel/boost; do need_pkg "$p" && dev+=("$p"); done
((SKIP_DUSK==0)) && need_pkg laravel/dusk && dev+=("laravel/dusk")
((${#dev[@]})) && composer require --dev "${dev[@]}" --no-interaction
ok "Paket Composer terpasang"

# -----------------------------------------------------------------------------
step "5/9 Breeze (Blade) + Pest"
if [[ -f resources/views/auth/login.blade.php ]]; then
  ok "Breeze sudah terpasang, dilewati"
else
  php artisan breeze:install blade --pest --no-interaction
  ok "Breeze Blade + Pest terpasang"
fi

# -----------------------------------------------------------------------------
step "6/9 Spatie Permission & Dusk"
[[ -f config/permission.php ]] || php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider" --no-interaction
if ((SKIP_DUSK==0)) && [[ ! -d tests/Browser ]]; then
  php artisan dusk:install --no-interaction || warn "dusk:install gagal (biasanya karena Chrome). Jalankan ulang nanti: php artisan dusk:install"
fi
ok "Selesai"

# -----------------------------------------------------------------------------
step "7/9 NPM"
npm install --no-fund --no-audit
npm ls chart.js >/dev/null 2>&1 || npm install chart.js --no-fund --no-audit
npm run build
ok "Aset terbangun"

# -----------------------------------------------------------------------------
step "8/9 Migrasi awal & tes"
php artisan migrate --graceful --no-interaction || warn "Migrasi gagal. Cek koneksi database di .env lalu jalankan: php artisan migrate"
php artisan test --compact || warn "Ada tes yang gagal; cek sebelum mulai T-01."

# -----------------------------------------------------------------------------
step "9/9 Git, hooks, dan policy Gemini"
if ((SKIP_GIT==0)); then
  if [[ ! -d .git ]]; then
    git init -q -b main
    git add -A
    git -c core.hooksPath=/dev/null commit -q -m "T-00: inisialisasi project dan kit agent"
    git branch develop
    ok "Repo git dibuat (main + develop)"
  fi
  git config core.hooksPath .githooks
  chmod +x .githooks/* scripts/*.sh 2>/dev/null || true
  current="$(git symbolic-ref --short HEAD)"
  [[ "$current" == "main" ]] && git switch -q develop
  ok "Hooks aktif, branch sekarang: $(git symbolic-ref --short HEAD)"
fi
mkdir -p "$HOME/.gemini/policies"
if [[ ! -f "$HOME/.gemini/policies/portal-aspirasi.toml" ]]; then
  cp tools/gemini/policies/portal-aspirasi.toml "$HOME/.gemini/policies/"
  ok "Policy Gemini disalin ke ~/.gemini/policies/"
else
  ok "Policy Gemini sudah ada"
fi

# -----------------------------------------------------------------------------
cat <<'EOF'

==============================================================
 Setup otomatis selesai. Sisa langkah MANUAL (lihat README):
  1. Ubah DB di .env ke MySQL, lalu: php artisan migrate
  2. php artisan boost:install   → pilih Gemini CLI
  3. Buat repo GitHub, push main & develop, atur branch protection
     (docs/agents/branch-protection.md)
  4. Tim membaca docs/DECISIONS.md (4 keputusan TERBUKA)
  5. Mulai: gemini  →  /aspirasi:plan T-01
==============================================================
EOF
