# Session Handoff — Portal Aspirasi SMK IT Baitul Aziz

> File hidup yang diperbarui di akhir setiap tugas (bersamaan dengan `BACKLOG.md` & `CHANGELOG.md`).
> Di setiap chat/sesi baru, cukup baca file ini + `PORTAL.md` untuk langsung melanjutkan pekerjaan.

**Terakhir diperbarui:** 2026-12-02  
**Tugas terakhir selesai:** `T-05` (di branch `feat/T-05-account-activation-reset`, berbasis `develop` `cd4c25d`, siap commit/PR)  
**Tugas berikutnya:** `T-06` (Manajemen akun khusus PJ: daftar pengguna, impor email CSV, kirim kode aktivasi via Mail, tombol Aktifkan satuan & massal, 3 status aktivasi, kartu Tingkat aktivasi vs target 75%)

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
- **`origin/main`:** `f2500ad` (merge PR #4 `develop`).
- **`origin/develop`:** `cd4c25d` (merge PR #5 `feat/T-04-layouts-components` + SOP sync `bd39532`).
- **Branch lokal aktif:** `feat/T-05-account-activation-reset` (berbasis `cd4c25d`; seluruh perubahan T-05 siap commit/PR).
- **Aturan sebelum mulai `T-06`:** pastikan `feat/T-05-account-activation-reset` di-commit, push, dan merge ke `develop` sebelum membuat branch `feat/T-06-...`.
- **Catatan remote GitHub:** remote `origin` mengarah ke `https://github.com/renasyan/portal-aspirasi.git` (bila bentrok akun Windows Credential Manager, pengguna menggunakan akun `renasyan`, bukan `renasyach`).

---

## 3. Ringkasan Pekerjaan Selesai
- **`T-01` s.d. `T-04` + Sinkronisasi SOP Nov 2026 (seluruhnya ter-merge ke `origin/develop` `cd4c25d`):**
  - Autentikasi berbasis `username`, 5 peran Spatie Permission, UI login Figma `337:2`.
  - 7 migrasi inti, 7 model Eloquent, 7 factory, `TicketCode`, `WorkingDays`.
  - 5 master seeder idempoten (`RoleSeeder`, `CategorySeeder` 6/4/2, `SlaPolicySeeder` 3/7/14, `KpiTargetSeeder` 13 KPI: `KPI-07` = 3 hari kerja, `KPI-11` = 85%, `KPI-13` = 95%, 10 lainnya `null`, `HolidaySeeder` 25 tanggal 2026 SKB 3 Menteri) + `DemoSeeder` deterministik (87 akun, 60 aspirasi).
  - Sinkronisasi SOP Nov 2026 (`D-05/07/11/12/14/15` `SELARAS`, `T-27` ditutup, 5 label `RejectionReason` sesuai Tabel 4.2, tampilan 13 KPI sesuai Tabel 7.4).
  - `blade-ui-kit/blade-heroicons` (`v2.7.0`), layout `<x-pengirim-layout>` (mobile + bottom nav), layout `<x-admin-layout>` (desktop + sidebar PJ/KS), komponen `<x-status-badge>` (label SOP 7.1), `<x-ticket-card>`, dan `lang/id/portal.php`.
- **`T-05` (selesai di `feat/T-05-account-activation-reset`):**
  - `LoginRequest`: menolak login akun `belum_aktif` dan `menunggu_aktivasi` dengan pesan `"Akun sedang diproses sekolah"` (hanya `ActivationStatus::Aktif` yang diizinkan masuk).
  - `NewPasswordController`: mengubah status `belum_aktif` → `menunggu_aktivasi` saat reset sandi berhasil (tanpa mengubah akun `aktif` yang lupa sandi), mengembalikan pesan status bahasa Indonesia (`lang/id/passwords.php`).
  - UI `reset-password.blade.php` (sesuai Figma `340:2`: header, ikon kunci bertumpuk, indikator live Alpine.js `Min. 8 karakter` & `Ada angka`, toggle visibilitas sandi, tombol `Masuk ulang` & `Simpan`) dan `forgot-password.blade.php` dengan `<x-auth-layout>` + Heroicons.
  - Tes `AccountActivationTest.php` (termasuk **`WV-01`**) dan pembaruan `PasswordResetTest.php`.
- **Status Tes & Kualitas Terakhir:**
  - `npm run build`: ✔ sukses
  - `php artisan test --filter=WV`: ✔ **2/2 lolos** (`WV-01`)
  - `php artisan test`: ✔ **78/78 lolos** (985 assertions)
  - `php vendor/bin/pint --test`: ✔ lolos seluruh repo

---

## 4. Desain UI Figma (`CAPSTONE`, `fileKey: IKPEEu5OVDimJ4OaRdHjs5`, page `237:30`)
- **Sudah diimplementasikan:**
  - `337:2` — `01. Masuk (Login Multi-Peran)` (T-01)
  - `340:2` — `02. Atur Ulang Sandi & Aktivasi` (T-05)
  - `342:2` / `344:2` — kerangka layout pengirim + bottom nav + `<x-ticket-card>` + `<x-status-badge>` (T-04)
  - `390:31` / `349:234` — kerangka layout admin + sidebar PJ/KS + topbar (T-04)
- **Acuan untuk tugas berikutnya (`T-06`):**
  - `355:2` — `10. Manajemen Akun [Khusus PJ] (Target Adopsi 75% + Direktori)` — gunakan skill `figma-design-to-code` + `get_design_context` sebelum membangun UI Manajemen Akun di T-06.

---

## 5. Langkah Selanjutnya (`T-06`)
- Buat **rencana implementasi (Plan)** terlebih dahulu (tanpa menulis kode, akhiri dengan *"Rencana disetujui?"*) untuk **`T-06`**:
  - Route & `Admin\AccountController` (hanya `role:pj` — KS mendapat 403) + Actions di `app/Actions/Account/` (`ImportUserEmails`, `SendActivationCode`, `ActivateAccounts`) sesuai `docs/agents/architecture.md`.
  - Fitur: daftar pengguna + filter peran/status aktivasi + pencarian portabel (`whereLike(..., caseSensitive: false)`), impor email (CSV), kirim kode aktivasi via `Mail`/`Notification` (berisi username `001+NISN`/`002+NISN`/`NIP` + tautan reset password), tombol **Aktifkan** (satuan & massal) yang mengisi `activation_status = aktif`, `activated_at`, `activated_by`, serta kartu **Tingkat aktivasi** vs target 75%.
  - UI sesuai Figma node `355:2` menggunakan `<x-admin-layout active-nav="akun">` dan Heroicons (`<x-heroicon-o-... />`).
- **Ingat keputusan `TERBUKA` (`docs/DECISIONS.md`):** jangan implementasikan `D-08` (rating kepuasan / `T-25`) atau ubah rumus `D-09` (`T-26`; pakai rumus & target 95% SOP Tabel 7.4). Catatan: `D-15` (`T-27`) sudah **SELARAS/ditutup**, dan `D-06` tetap memakai default sementara 3/7/14 hari kerja sampai ditetapkan sekolah.

---

## 6. Jalur EDM — Dashboard KPI (paralel dengan T-06 dst.)
- **Branch:** `feat/T-15-kpi-filter-input` (berbasis `develop` `8ae2f2e`). Pemilik jalur: tim EDM (T-15 s.d. T-19 + layanan Python `sentimen-api/`).
- **`T-15` selesai:** `app/Queries/Kpi/` berisi `KpiFilter` (periode, kategori, + sentimen/prioritas/status sesuai filter Figma `404:582`), `TrendGranularity` (jam ≤ 1 hari, hari ≤ 31, minggu ≤ 92, lainnya bulan), `KpiQuery` (helper target, persen, waktu wall-clock), dan `Kpi01TotalAspirations`, `Kpi02SubmissionTrend` (+ rata-rata bergerak 3 titik), `Kpi03ByCategory`, `Kpi04SubmissionHeatmap` (hari ISO × jam). Tes `tests/Feature/Kpi/InputKpiTest.php` 15 tes; seluruh suite 93/93, Pint lolos.
- **Pola query:** setiap kelas `KpiXX…` punya `get(KpiFilter $filter): array`. Pengelompokan waktu dilakukan di PHP dari nilai `created_at` mentah (portabel SQLite/MySQL/PostgreSQL). Filter sentimen memakai label efektif (`sentiment_corrected` ?? `sentiment`), filter prioritas memakai prioritas efektif (`priority` ?? `priority_suggested`).
- **Catatan zona waktu (perlu keputusan tim):** `config/app.php` `timezone` = `UTC`, sedangkan seeder menulis jam WIB apa adanya. KPI membaca jam tersimpan sebagai jam WIB (wall-clock). Begitu `SubmitAspiration` (T-08) memakai `now()`, jam tersimpan akan UTC (selisih 7 jam di heatmap KPI-04) kecuali `APP_TIMEZONE`/`config('app.timezone')` diubah ke `Asia/Jakarta`.
- **`T-16` selesai** (branch `feat/T-16-kpi-sentiment-handling`, ditumpuk di atas T-15): `Kpi05SentimentCount` (label efektif + "belum terklasifikasi"), `Kpi06NegativeTrend` (+ perubahan titik pertama→terakhir), `Kpi07AwaitingVerification` (Pending 12 = 8 diteruskan + 4 belum, rata-rata hari tunggu, respons awal 2,31 hari kerja vs target 3), `Kpi08PriorityDistribution` (hanya prioritas final PJ: 56 + 4 belum), `Kpi09Backlog` (22 per status & per kategori, 3 lewat SLA, 10 tertua tanpa identitas pengirim). `KpiQuery::workingDaysBetween()` = hasil `WorkingDays` tetapi memuat tabel libur sekali (tanpa N+1); dites setara. Tes `SentimentHandlingKpiTest.php` 13 tes; seluruh suite 106/106.
- **`T-17` selesai** (branch `feat/T-17-kpi-output`, ditumpuk di atas T-16): `Kpi10ResolutionRate` (50,0% + corong masuk 60 → divalidasi 40 → diproses 36 → selesai 30; "divalidasi" = disetujui KS, aspirasi ditolak keluar corong dan dihitung KPI-12), `Kpi11SlaAchievement` (80,0% vs target 85%, per kategori, tabel SLA terlambat di atas + hari kerja keterlambatan; Selesai tanpa `sla_due_at` = tidak tepat waktu), `Kpi12RejectionRate` (13,3% per 5 alasan resmi), `Kpi13ResolvedWithEvidence` (100% vs target 95%). Tes `OutputKpiTest.php` 9 tes; seluruh suite 115/115.
- **`T-18` selesai** (branch `feat/T-18-kpi-dashboard-page`, ditumpuk di atas T-17): route `admin.kpi.index` (`/admin/kpi`, PJ & KS) → `Admin\KpiDashboardController` → `KpiFilterRequest` (preset Hari ini/Minggu ini/Bulan ini/Tahun ajaran, Pilih bulan, Semester, Rentang tanggal, + kategori/sentimen/prioritas/status; preset tidak melewati hari ini) → `KpiDashboard` (13 query + kalimat ringkasan + insight + data grafik; dipakai ulang ekspor T-19). View `admin/kpi/index.blade.php` + `<x-kpi.card>` / `<x-kpi.panel>` (gaya Figma `404:582`), `resources/js/kpi-dashboard.js` (Chart.js, entri Vite baru), teks di `lang/id/kpi.php`. `Kpi09Backlog` kini juga mengembalikan `sla_remaining_working_days` dan `is_near_due`. Tautan backlog/tabel SLA ke Detail aspirasi otomatis aktif bila route `admin.aspirations.show` (T-12/T-13) sudah ada. Tes `tests/Feature/Admin/KpiDashboardTest.php` (26 tes, termasuk WV-12 & WV-14); seluruh suite 141/141.
- **Catatan locale:** `.env.example` (dipakai CI) berisi `APP_LOCALE=en`, padahal semua teks ada di `lang/id`. Tes dashboard memanggil `app()->setLocale('id')`. Usul: ubah `.env.example` ke `APP_LOCALE=id` (keputusan tim).
- **`T-19` selesai** (branch `feat/T-19-kpi-export`, ditumpuk di atas T-18): route `admin.kpi.export.pdf` & `admin.kpi.export.csv` (filter sama dengan dashboard via `KpiFilterRequest`), `KpiDashboard::indicators()` (14 baris ringkasan 13 KPI vs target, dipakai PDF & CSV), view `admin/kpi/pdf.blade.php` (DomPDF A4, 4 halaman untuk data demo), `app/Exports/KpiDashboardExport.php` (format panjang Bagian/Kode/Indikator/Rincian/Jumlah/Persen/Nilai/Satuan/Target/Status, pemisah `;`, desimal koma, BOM). Nama file `dashboard-kpi_{dari}_{sampai}.pdf|csv`. Tes `tests/Feature/Admin/KpiExportTest.php` (12 tes, termasuk WV-14 untuk CSV & PDF); seluruh suite 153/153.
- **Jalur EDM T-15 s.d. T-19 lengkap.** Urutan PR: T-15 → T-16 → T-17 → T-18 → T-19 (branch bertumpuk; setelah squash-merge, rebase branch berikutnya ke `develop`). Sisa jalur EDM di luar backlog Laravel: layanan Python `sentimen-api/` (kontrak `docs/agents/sentiment-api.md`, belum di-commit karena model ±500 MB). (UI Figma `404:582`; jenis grafik mengikuti SOP Tabel 7.4 di DECISIONS D-07), `T-19`.
