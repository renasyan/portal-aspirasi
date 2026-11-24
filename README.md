# Portal Aspirasi SMK IT Baitul Aziz

Aplikasi web pengelolaan aspirasi (Laravel 13, Blade, Tailwind, Alpine.js) sesuai **SOP Pengelolaan Aspirasi (revisi)** dan **PRD v2.3**. Repo ini dikerjakan dengan agent coding (Gemini CLI, model Gemini 4).

> Folder ini awalnya hanya berisi *kit* (aturan agent + beberapa file inti). Setup di bawah akan memasang Laravel di folder yang sama **tanpa menimpa** file kit.

---

## 🚀 Setup

### Prasyarat
PHP 8.3+ (ekstensi `mbstring`, `pdo_mysql`, `gd`, `zip`) · Composer 2 · Node.js 20+ · Git · MySQL 8 · Gemini CLI (`npm install -g @google/gemini-cli`) · Google Chrome (untuk Dusk)

### Cara A — dengan agent (disarankan)
```bash
unzip portal-aspirasi-agent-kit.zip && cd portal-aspirasi
gemini
```
Lalu ketik di Gemini CLI:
```
/aspirasi:setup
```
atau cukup: **"Baca README.md lalu lakukan setup."**

### Cara B — manual
```bash
unzip portal-aspirasi-agent-kit.zip && cd portal-aspirasi
bash scripts/setup.sh            # opsi: --skip-dusk, --skip-git
```

### Yang dilakukan `scripts/setup.sh` (otomatis, aman diulang)
1. Cek prasyarat (versi PHP, Node, Composer, git, ekstensi PHP).
2. Pasang kerangka Laravel 13 di folder ini tanpa menimpa file kit.
3. Gabungkan `.gitignore.append`, buat `.env`, `APP_KEY`, zona waktu `Asia/Jakarta`, locale `id`, variabel sentimen.
4. Pasang paket PRD: Spatie Permission, Intervention Image, DomPDF, Laravel Excel, Breeze, Boost, Dusk.
5. `breeze:install blade --pest` (login, reset password, Pest).
6. Publish config Spatie Permission, `dusk:install`.
7. `npm install`, Chart.js, `npm run build`.
8. Migrasi awal + jalankan tes.
9. `git init` (main + develop), aktifkan `.githooks`, salin policy Gemini ke `~/.gemini/policies/`.

### Langkah manual setelah script (perlu manusia)
| # | Langkah | Perintah / tempat |
| --- | --- | --- |
| 1 | Ganti database ke MySQL | ubah `DB_CONNECTION=mysql`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` di `.env`, lalu `php artisan migrate` |
| 2 | Hubungkan Laravel Boost ke Gemini CLI | `php artisan boost:install` → pilih **Gemini CLI** (interaktif) |
| 3 | Repo GitHub | buat repo, `git remote add origin ...`, push `main` dan `develop` |
| 4 | Branch protection | ikuti `docs/agents/branch-protection.md` |
| 5 | Keputusan tim | baca `docs/DECISIONS.md`, ubah USULAN → FINAL, putuskan 4 hal TERBUKA |

### Cek setup berhasil
```bash
php artisan about          # Laravel 13.x, timezone Asia/Jakarta
php artisan test           # hijau
git config core.hooksPath  # .githooks
gemini                     # lalu ketik /mcp → laravel-boost terhubung
```

---

## 🤖 Untuk agent: instruksi setup

Jika diminta "setup" atau file `artisan` belum ada:
1. Jalankan `bash scripts/setup.sh`. Jangan menjalankan langkahnya satu per satu kecuali script gagal.
2. Jika script berhenti dengan ✖, laporkan pesan error dan langkah ke berapa, lalu **berhenti**. Jangan mengubah isi script.
3. Peringatan ⚠ (mis. migrasi gagal karena database) bukan kegagalan; catat dan teruskan.
4. Setelah selesai, tanyakan kredensial MySQL ke pengguna. Jika diberikan, ubah hanya baris `DB_*` di `.env` lalu jalankan `php artisan migrate`.
5. **Jangan** menjalankan `php artisan boost:install`, membuat remote GitHub, atau push. Itu langkah manual manusia.
6. Tutup dengan ringkasan: langkah yang sukses, peringatan, dan daftar langkah manual yang tersisa.

---

## 🧭 Kerja harian

```
gemini
/aspirasi:plan T-xx     → rencana, tunggu persetujuan
/aspirasi:build T-xx    → implementasi
/aspirasi:test T-xx     → tes sampai hijau
/aspirasi:review        → review (sebaiknya sesi/model lain)
/aspirasi:done T-xx     → centang backlog, changelog, commit (tanpa push)
```
Model yang disarankan per tugas: `docs/agents/workflow.md`. Daftar tugas: `docs/tasks/BACKLOG.md`.

## 📁 Struktur kit

```
├── PORTAL.md                    # Aturan emas agent (dibaca tiap sesi, tidak ditimpa Boost)
├── .gemini/                     # settings.json (konteks + MCP laravel-boost), commands/aspirasi/*
├── .githooks/                   # pre-commit, commit-msg, pre-push
├── .github/workflows/ci.yml     # Pint + Pest di setiap PR
├── scripts/setup.sh             # Setup otomatis
├── tools/gemini/policies/       # Policy deny/ask perintah berbahaya
├── docs/
│   ├── DECISIONS.md             # Beda/celah SOP vs PRD + keputusan (rujukan nomor 1)
│   ├── PRD.md                   # PRD v2.3
│   ├── agents/                  # architecture, domain, conventions, workflow, git,
│   │                            # branch-protection, sentiment-api, test-scenarios, demo-data
│   └── tasks/                   # BACKLOG.md (28 tugas), CHANGELOG.md
├── app/Enums/                   # AspirationStatus, Role, Priority, Sentiment, RejectionReason, ActivationStatus
├── config/aspirasi.php          # SLA, unggahan privat 3 MB, kode tiket, sentimen
└── resources/data/kata-terlarang.txt
```

## 🛡️ Tiga lapis pagar
| Lapis | Mencegah |
| --- | --- |
| Policy Gemini CLI | Agent menjalankan `git push`, `reset --hard`, `rm -rf`, `--no-verify` |
| Git hooks | Commit ke main/develop, commit `.env`/vendor/storage, pesan tanpa `T-xx:`, push dari sesi agent |
| GitHub | Merge tanpa review atau dengan tes gagal |
