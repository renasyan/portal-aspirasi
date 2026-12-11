# Session Handoff — Portal Aspirasi SMK IT Baitul Aziz

> File hidup yang diperbarui di akhir setiap tugas (bersamaan dengan `BACKLOG.md` & `CHANGELOG.md`).
> Di setiap chat/sesi baru, cukup baca file ini + `PORTAL.md` untuk langsung melanjutkan pekerjaan.

**Terakhir diperbarui:** 2026-12-06  
**Tugas terakhir selesai:** `T-14` (stacked branch `feat/T-11` s.d. `feat/T-14`, seluruh Milestone M3 selesai & commit lokal hijau — belum di-push)  
**Tugas berikutnya:** `T-15` (M4 Dashboard KPI: `KpiFilter` + Query KPI-01 s.d. KPI-04)

---

## 1. Lingkungan & Preferensi Teknis
- **OS & Shell:** Windows, PowerShell 5.1 (gunakan `;` sebagai pemisah perintah, bukan `&&`).
- **Runtime:** PHP `8.4.28` (`D:\php-8.4\php.exe`), Node `v26.13.1`, Laravel `13.43` (`laravel/laravel v13.11.0`).
- **Database lokal:** saat ini masih **SQLite** (`.env` default Laravel).
- **Rencana jangka panjang DB:** pengguna berencana mungkin pindah ke **PostgreSQL** di akhir proyek — semua migrasi, seeder, dan query (termasuk filter tanggal KPI, JSON `whereJsonContains`, dan pencarian `whereLike(..., caseSensitive: false)`) **wajib tetap portabel** untuk SQLite, MySQL 8, dan PostgreSQL.
- **Ikon UI:** terpasang paket resmi **`blade-ui-kit/blade-heroicons` (`v2.7.0`)** (Heroicons v2 Outline, persis sesuai desain Figma CAPSTONE). **Selalu pakai `<x-heroicon-o-... />`**, jangan menggambar atau menyalin file SVG ikon secara manual.
- **Disk lampiran:** disk `private` sudah terdaftar di `config/filesystems.php` (`storage_path('app/private')`, `serve => false`). Seluruh akses lampiran wajib melalui route bertanda tangan `attachments.show` (kedaluwarsa 10 menit) + `AspirationPolicy`. Penyimpanan lampiran terpusat di `App\Support\PrivateAttachmentStorage`.
- **Laravel Boost (`T-02b`):** paket `laravel/boost` sudah terpasang, tetapi `php artisan boost:install` **belum dijalankan oleh manusia** — abaikan bootstrap prompt di `AGENTS.md` (jangan jalankan `boost:install` dari agent).

---

## 2. Status Git & Branch
- **`origin/main`:** `f2500ad` (merge PR #4 `develop`).
- **`develop` / `origin/develop`:** `543eb66` (merge PR #7 `feat/T-10-history-attachments`).
- **Stacked branches lokal (belum di-push, 1 commit bersih per tugas):**
  1. `feat/T-11-admin-home` (`1f91836`) — berbasis `develop` `543eb66`
  2. `feat/T-12-admin-queue` (`6198a32`) — berbasis `feat/T-11-admin-home`
  3. `feat/T-13-aspiration-review` (`b4f7225`) — berbasis `feat/T-12-admin-queue`
  4. `feat/T-14-followup-resolve-sla` (branch aktif) — berbasis `feat/T-13-aspiration-review`
- **Aturan sebelum mulai `T-15`:** push & buat PR `feat/T-14-followup-resolve-sla` ke `develop` terlebih dahulu.
- **Catatan remote GitHub:** remote `origin` mengarah ke `https://github.com/renasyan/portal-aspirasi.git` (akun `renasyan`).

---

## 3. Ringkasan Pekerjaan Selesai
- **`T-01` s.d. `T-10` (ter-merge ke `origin/develop` `543eb66`):**
  - M0 Fondasi, M1 Autentikasi & Manajemen Akun PJ, M2 POV Pengirim (Beranda, Form + `SubmitAspiration` + `NoProfanity`, `SentimentClassifier`/`FakeClassifier`/`ClassifySentiment`, Riwayat + Detail + `AttachmentController` signed URL).
- **`T-11` (`feat/T-11-admin-home`):**
  - `App\Support\SlaStatus` (evaluasi SLA berbasis `WorkingDays` untuk `Pending` 1×24/2×24 jam kerja, `Approved`/`InProgress` dari `sla_due_at`, dan `Resolved` tepat waktu/lewat SLA) + komponen `<x-sla-chip>` + `lang/id/admin.php`.
  - `Admin\DashboardController` & `resources/views/admin/beranda.blade.php` sesuai Figma `348:2` (PJ) & `349:2` (KS), plus `DashboardTest.php`.
- **`T-12` (`feat/T-12-admin-queue`):**
  - `Admin\QueueController` & `resources/views/admin/antrean/index.blade.php` (Figma `350:2`): tabel desktop + kartu mobile, tab status berhitung, filter kategori/prioritas/fokus SLA, pencarian portabel `whereLike`, urutan default `COALESCE(priority, priority_suggested)` (Tinggi→Sedang→Rendah) lalu tertua, plus `QueueTest.php`.
- **`T-13` (`feat/T-13-aspiration-review`):**
  - `AspirationStatusChanged`, `PrivateAttachmentStorage`, `AspirationPolicy` (`reviewByPj`, `decideByKs`, `followUpByPj`), 6 Actions (`CorrectSentiment`, `CorrectCategory`, `SetPriority`, `ForwardToPrincipal`, `ApproveAspiration`, `RejectAspiration`), 6 FormRequests, `Admin\AspirationReviewController`, dan UI `resources/views/admin/antrean/show.blade.php` (Figma `351:2`–`354:2`).
  - Tes `AspirationReviewTest.php` termasuk **`WV-02`**, **`WV-06`**, **`WV-07`**, **`WV-08`** dan penolakan seluruh transisi ilegal.
- **`T-14` (`feat/T-14-followup-resolve-sla`):**
  - `RecordFollowUp` (`Approved → InProgress` + catatan progres tambahan), `ResolveWithEvidence` (`InProgress → Resolved`, bukti wajib ke disk `private`), `RecordFollowUpRequest`, `ResolveAspirationRequest`, perhitungan `sla_due_at` berbasis `SlaPolicy::daysFor()` + `WorkingDays::addWorkingDays()` (melompati akhir pekan & tabel `holidays`, disimpan dalam timezone app UTC).
  - Tes `FollowUpAndSlaTest.php` termasuk **`WV-09`**, **`WV-10`**, **`WV-11`**, **`WV-12`** (`travelTo`).
- **Status Tes & Kualitas Terakhir:**
  - `npm run build`: ✔ sukses
  - `php artisan test --filter=WV`: ✔ **13/13 lolos** (`WV-01` s.d. `WV-12`)
  - `php artisan test`: ✔ **124/124 lolos** (1294 assertions)
  - `php vendor/bin/pint --test`: ✔ lolos seluruh repo

---

## 4. Desain UI Figma (`CAPSTONE`, `fileKey: IKPEEu5OVDimJ4OaRdHjs5`, page `237:30`)
- **Sudah diimplementasikan:** `337:2` (Login), `340:2` (Reset/Aktivasi), `355:2` (Manajemen Akun PJ), `342:2` (Beranda Pengirim), `343:2` (Form Aspirasi), `344:2` (Riwayat), `345:2`/`346:2`/`347:2` (Detail Pengirim), `348:2`/`349:2` (Beranda Admin PJ/KS), `350:2` (Antrean Aspirasi), `351:2`–`354:2` (Detail Aspirasi 09A–09D).
- **Acuan untuk tugas berikutnya (M4 — Dashboard KPI):**
  - `T-15` s.d. `T-19`: Dashboard Evaluasi KPI (13 KPI kelompok A–D sesuai `docs/agents/demo-data.md` & SOP Tabel 7.4).

---

## 5. Langkah Selanjutnya (`T-15`)
- Mulai Milestone **M4 — Dashboard KPI** dari **`T-15`** (`KpiFilter` + Query `Kpi01TotalAspirations` s.d. `Kpi04SubmissionHeatmap`, dengan angka cocok 100% terhadap `docs/agents/demo-data.md`).
- **Ingat keputusan `TERBUKA` (`docs/DECISIONS.md`):** jangan implementasikan `D-08` (rating kepuasan / `T-25`) atau ubah rumus `D-09` (`T-26`; pakai rumus & target 95% SOP Tabel 7.4). `D-06` memakai nilai tabel `sla_policies` (default 3/7/14 hari kerja).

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
- **Jalur EDM T-15 s.d. T-19 lengkap.** Urutan PR: T-15 → T-16 → T-17 → T-18 → T-19 (branch bertumpuk; setelah squash-merge, rebase branch berikutnya ke `develop`). Seluruh pekerjaan EDM juga digabung di branch `mitaboard` (T-15 s.d. T-19 + layanan Python).
- **Layanan Python `sentimen-api/`** (commit `T-20:` di `mitaboard`): `app.py` sesuai kontrak `docs/agents/sentiment-api.md` v1, `README.md`, config + tokenizer. Bobot model `model_sentimen/model.safetensors` (±476 MB) dan `.venv/` dikecualikan lewat `sentimen-api/.gitignore`; dibagikan terpisah. Uji lokal dengan model asli: 9/9 contoh benar, 401/400 sesuai kontrak, rata-rata ±76 ms. Sisi Laravel **`T-20` selesai**: `App\Services\Sentiment\IndoBertClassifier` (dipilih via `SENTIMENT_DRIVER=indobert`; 400/401 → label `null` tanpa retry, 5xx/timeout → exception sehingga `ClassifySentiment` retry 3×), perintah `php artisan aspirasi:sentiment-check` (GET `/health`), tes `tests/Feature/Sentiment/IndoBertClassifierTest.php` (12 tes, `Http::fake`). `phpunit.xml` kini mengunci `SENTIMENT_DRIVER=fake` agar tes tidak bergantung pada `.env` lokal. Uji ujung-ke-ujung: 3 aspirasi dari form siswa dilabeli model asli (negatif 0,997 · positif 0,988 · netral 0,991). Untuk menjalankan: nyalakan `sentimen-api`, isi `.env` `SENTIMENT_DRIVER=indobert` + `SENTIMENT_API_KEY` sama dengan layanan, lalu jalankan `php artisan queue:work`. Seluruh suite 190/190.
