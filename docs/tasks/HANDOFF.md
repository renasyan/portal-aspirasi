# Session Handoff — Portal Aspirasi SMK IT Baitul Aziz

> File hidup yang diperbarui di akhir setiap tugas (bersamaan dengan `BACKLOG.md` & `CHANGELOG.md`).
> Di setiap chat/sesi baru, cukup baca file ini + `PORTAL.md` untuk langsung melanjutkan pekerjaan.

**Terakhir diperbarui:** 2026-12-02  
**Tugas terakhir selesai:** `T-04` (di branch `feat/T-04-layouts-components`, berbasis `fix/T-03-sync-sop-terbaru` `bd39532`, siap commit/PR)  
**Tugas berikutnya:** `T-05` (Reset password sebagai aktivasi akun: `belum_aktif` → `menunggu_aktivasi`, `DECISIONS D-11`, WV-01)

---

## 1. Lingkungan & Preferensi Teknis
- **OS & Shell:** Windows, PowerShell 5.1 (gunakan `;` sebagai pemisah perintah, bukan `&&`).
- **Runtime:** PHP `8.4.28` (`D:\php-8.4\php.exe`), Node `v26.13.1`, Laravel `13.43` (`laravel/laravel v13.11.0`).
- **Database lokal:** saat ini masih **SQLite** (`.env` default Laravel).
- **Rencana jangka panjang DB:** pengguna berencana mungkin pindah ke **PostgreSQL** di akhir proyek — semua migrasi, seeder, dan query (termasuk filter tanggal KPI, JSON `whereJsonContains`, dan pencarian `whereLike(..., caseSensitive: false)`) **wajib tetap portabel** untuk SQLite, MySQL 8, dan PostgreSQL.
- **Ikon UI:** terpasang paket resmi **`blade-ui-kit/blade-heroicons` (`v2.7.0`)** (Heroicons v2 Outline, persis sesuai desain Figma CAPSTONE). **Selalu pakai `<x-heroicon-o-... />`**, jangan menggambar atau menyalin file SVG ikon secara manual.
- **Laravel Boost (`T-02b`):** paket `laravel/boost` sudah terpasang, tetapi `php artisan boost:install` **belum dijalankan oleh manusia** — abaikan bootstrap prompt di `AGENTS.md` (jangan jalankan `boost:install` dari agent).

---

## 2. Status Git & Branch
- **`origin/main`:** `8aecc91` (merge PR #1 `feat/T-01-auth-username-roles`).
- **`origin/develop`:** `5d1ff0a` (merge PR #3 `feat/T-03-seeders-demo-data`).
- **Branch lokal sinkronisasi SOP:** `fix/T-03-sync-sop-terbaru` (`bd39532`, ahead 1 dari `origin/develop`, belum di-push).
- **Branch lokal aktif:** `feat/T-04-layouts-components` (berbasis `bd39532`; seluruh perubahan T-04 siap commit/PR).
- **Aturan sebelum mulai `T-05`:** pastikan `feat/T-04-layouts-components` (yang sudah mencakup commit `bd39532` sinkronisasi SOP Nov 2026) di-commit, push, dan merge ke `develop` sebelum membuat branch `feat/T-05-...`.
- **Catatan remote GitHub:** remote `origin` mengarah ke `https://github.com/renasyan/portal-aspirasi.git` (bila bentrok akun Windows Credential Manager, pengguna menggunakan akun `renasyan`, bukan `renasyach`).

---

## 3. Ringkasan Pekerjaan Selesai
- **`T-01` (ter-merge):** login pakai `username`, 5 peran Spatie Permission, redirect `/` vs `/admin`, UI login sesuai Figma node `337:2`.
- **`T-02` (ter-merge ke `develop`):** 7 migrasi inti, 7 model Eloquent, 7 factory, `TicketCode`, `WorkingDays`.
- **`T-03` + Sinkronisasi SOP Nov 2026 (`5d1ff0a` + `bd39532`):**
  - 5 master seeder idempoten (`RoleSeeder`, `CategorySeeder` 6/4/2, `SlaPolicySeeder` 3/7/14, `KpiTargetSeeder` 13 KPI: `KPI-07` = 3 hari kerja, `KPI-11` = 85%, `KPI-13` = 95%, 10 lainnya `null`, `HolidaySeeder` 25 tanggal 2026 SKB 3 Menteri) + `DemoSeeder` deterministik (`mt_srand(2026)`, 87 akun, 60 aspirasi).
  - Seluruh dokumen (`DECISIONS.md`, `PRD.md`, `domain.md`, `demo-data.md`, `BACKLOG.md`) dan `RejectionReason::label()` (5 label Tabel 4.2) diselaraskan dengan SOP terbaru Nov 2026 (`D-05`, `D-07`, `D-11`, `D-12`, `D-14`, `D-15` kini `SELARAS`; `T-27` ditutup; jenis grafik 13 KPI mengikuti SOP Tabel 7.4).
- **`T-04` (selesai di `feat/T-04-layouts-components`):**
  - Pasang `blade-ui-kit/blade-heroicons` (`v2.7.0`) untuk ikon Heroicons v2 Outline.
  - Layout pengirim (`app/View/Components/PengirimLayout.php` + `resources/views/layouts/pengirim.blade.php`) mobile-first `390px` + bottom nav 3 menu (`Beranda`, tombol mengambang oranye `Tambah +`, `Riwayat`) sesuai Figma `342:2`/`344:2`.
  - Layout admin (`app/View/Components/AdminLayout.php` + `resources/views/layouts/admin.blade.php`) desktop-first + sidebar responsif (Alpine.js) sesuai Figma `390:31`/`349:234`: **PJ** melihat grup `Pengelolaan` (`Manajemen akun`), **KS** melihat grup `Kebijakan` (`Pengaturan`), dilengkapi counter backlog `Antrean aspirasi`, identitas petugas, dan tombol `Keluar`.
  - Komponen reusable `<x-status-badge>` (palet warna Figma `344:2` + label operasional SOP 7.1 `AspirationStatus::label()`, D-10) dan `<x-ticket-card>` (kode tiket, tanggal Indonesia, badge status, cuplikan memo, kategori · lokasi, ringkasan log/status, mode tautan & statis).
  - Terjemahan UI `lang/id/portal.php`, pembaruan placeholder `pengirim/home.blade.php` & `admin/beranda.blade.php`, dan tes `tests/Feature/Ui/LayoutsAndComponentsTest.php`.
- **Status Tes & Kualitas Terakhir:**
  - `npm run build`: ✔ sukses
  - `php artisan test`: ✔ **73/73 lolos** (939 assertions)
  - `php vendor/bin/pint --test`: ✔ lolos seluruh repo

---

## 4. Desain UI Figma (`CAPSTONE`, `fileKey: IKPEEu5OVDimJ4OaRdHjs5`, page `237:30`)
- **Sudah diimplementasikan:**
  - `337:2` — `01. Masuk (Login Multi-Peran)` (T-01)
  - `342:2` / `344:2` — kerangka layout pengirim + bottom nav + `<x-ticket-card>` + `<x-status-badge>` (T-04)
  - `390:31` / `349:234` — kerangka layout admin + sidebar PJ/KS + topbar (T-04)
- **Acuan untuk tugas berikutnya (`T-05`):**
  - `340:2` — `02. Atur Ulang Sandi & Aktivasi` (`390×982`) — gunakan skill `figma-design-to-code` + `get_design_context` sebelum membangun UI reset password/aktivasi di T-05.

---

## 5. Langkah Selanjutnya (`T-05`)
- Buat **rencana implementasi (Plan)** terlebih dahulu (tanpa menulis kode, akhiri dengan *"Rencana disetujui?"*) untuk **`T-05`**:
  - Aktivasi akun via reset password: `belum_aktif` → `menunggu_aktivasi` saat pengguna mengatur ulang kata sandi (`DECISIONS D-11`, SOP langkah 3–4).
  - Tolak login bagi akun `belum_aktif` dan `menunggu_aktivasi` di `LoginRequest` dengan pesan `"Akun sedang diproses sekolah"` (hanya `ActivationStatus::Aktif` yang dapat login).
  - Sesuaikan tampilan reset password (`forgot-password` / `reset-password`) dengan Figma node `340:2` + terjemahan `lang/id/` + Heroicons (`<x-heroicon-o-... />`).
  - Tes Pest wajib mencakup kode **`WV-01`** (`docs/agents/test-scenarios.md`).
- **Ingat keputusan `TERBUKA` (`docs/DECISIONS.md`):** jangan implementasikan `D-08` (rating kepuasan / `T-25`) atau ubah rumus `D-09` (`T-26`; pakai rumus & target 95% SOP Tabel 7.4). Catatan: `D-15` (`T-27`) sudah **SELARAS/ditutup** berdasarkan SOP Nov 2026 Tabel 3.1, dan `D-06` tetap memakai default sementara 3/7/14 hari kerja sampai ditetapkan sekolah.
