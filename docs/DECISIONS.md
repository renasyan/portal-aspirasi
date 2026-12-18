# Keputusan Final Proyek (Decision Log)

**Rujukan resmi hanya dua:** SOP Pengelolaan Aspirasi dan Umpan Balik Stakeholder (rancangan November 2026) dan PRD v2.3. **Proposal capstone sudah usang dan tidak dipakai sebagai rujukan kode.**
Urutan untuk agent: `docs/DECISIONS.md` → `docs/PRD.md` → `docs/agents/*`. Dokumen ini hanya mencatat hal yang **berbeda, tidak tertulis, atau ambigu** di SOP/PRD serta status penyelarasan terbarunya.

Status: **SELARAS** = SOP dan PRD sama, tidak perlu keputusan · **USULAN** = default yang dipakai agent sampai tim menyetujui · **FINAL** = sudah disepakati (isi riwayat) · **TERBUKA** = belum boleh diimplementasikan.

| ID | Topik | SOP (Nov 2026) | PRD v2.3 | Status |
| --- | --- | --- | --- | --- |
| D-01 | Kategori per peran (6/4/2) | 4.1 (Tabel 4.1) | Bab 5 | SELARAS |
| D-02 | 5 status tiket | 7.1 (Tabel 7.1) | Bab 6 | SELARAS |
| D-03 | KS yang Setujui/Tolak, PJ cek ulang | Bab 3, 5, 6.1 | Bab 4, 7C | SELARAS |
| D-04 | Lampiran JPG/PNG/PDF ≤ 3 MB | 4.2, 6.1 | Bab 7 | SELARAS |
| D-05 | Waktu respons awal | 3×24 jam kerja (1.1, 6.1–6.2, 7.3) | 3×24 jam kerja | SELARAS |
| D-06 | Angka SLA penyelesaian per prioritas | langkah 11 merujuk 6.2; Tabel 6.1 belum memuat angka per prioritas | tidak ada (diatur KS) | TERBUKA (pakai default sementara) |
| D-07 | Daftar KPI & target | 5 target kinerja (7.3) + 13 KPI Dashboard (7.4, termasuk KPI-13 target 95%) | 13 KPI | SELARAS |
| D-08 | Skor kepuasan | target min. 4,0/5,0* (*cara pengukuran ditetapkan bersama sekolah) | tidak ada fitur | TERBUKA |
| D-09 | Makna KPI-13 | target 95% (donat, Tabel 7.4), bukti wajib (langkah 12) | selalu 100% | TERBUKA (pakai rumus & target SOP 95%) |
| D-10 | Label status di sisi pengirim | label seragam (Tabel 7.1) | filter 3 grup | USULAN |
| D-11 | Aktivasi akun (registrasi mandiri) | Bab 5 no. 4 & 6.1 langkah 1–4 (masih aktivasi oleh PJ) | 2 status aktivasi, registrasi + tautan email | USULAN (perlu sinkron SOP) |
| D-12 | Urgensi/prioritas otomatis | 4.2 no. 3, Bab 5 no. 5–6, 6.1 langkah 7–8 | Bab 1, 7C | SELARAS |
| D-13 | PJ mengoreksi kategori | langkah 8 (cek ulang & tetapkan prioritas) | tidak disebut | USULAN |
| D-14 | Alasan penolakan: 5 kode alasan + catatan (+ surat opsional) | 4.3 Tabel 4.2 (5 alasan) + langkah 10 (alasan & catatan); BPMN 5.1 unggah surat | Bab 7C, KPI-12 | SELARAS |
| D-15 | KPI untuk pengirim | Bab 3 Tabel 3.1: pengirim tidak melihat KPI (hanya status, alasan, bukti) | halaman pengirim tidak memuat KPI | SELARAS |
| D-16 | Batas karakter memo | 4.2: "uraian yang jelas dan sopan" (tanpa angka) | tanpa angka | USULAN |
| D-17 | Starter kit autentikasi | — | Breeze (Blade) | USULAN |
| D-18 | Perlakuan aspirasi positif (apresiasi murni) | belum dibedakan (satu alur penuh) | belum dibedakan | FINAL (Opsi 2: Catat sebagai Apresiasi oleh PJ) |

---

## D-05 · Waktu respons awal (SELARAS)
SOP Subbab 1.1 (Identitas), Subbab 6.1 langkah 8–9 (PJ maks. 1×24 jam kerja, KS maks. 2×24 jam kerja), Subbab 6.2 (Tabel 6.1), dan Subbab 7.3 (Tabel 7.3) seluruhnya kini seragam menetapkan **maks. 3 × 24 jam kerja**, selaras dengan PRD.

## D-06 · Angka SLA penyelesaian per prioritas (TERBUKA)
SOP langkah 11 menulis `"Sesuai prioritas | Lihat Subbab 6.2"`, tetapi Tabel 6.1 Subbab 6.2 baru memuat batas waktu respons awal (`Maks. 3 × 24 jam kerja`) dan belum menetapkan jumlah hari per prioritas; PRD menyerahkan pengaturannya ke KS lewat menu Pengaturan.
**Sementara:** seeder memakai Tinggi 3 / Sedang 7 / Rendah 14 hari kerja sejak `Approved`, **hanya sebagai nilai awal yang bisa diubah KS**. Angka final ditanyakan ke sekolah saat pengesahan SOP.

## D-07 · Daftar KPI & target (SELARAS)
SOP Subbab 7.4 (Tabel 7.4) kini resmi memuat seluruh **13 KPI Dashboard** yang sama dengan PRD v2.3 (kelompok A–D, dimensi CIPO, siklus PDCA, dan jenis tampilan grafik). Pemetaan terhadap 5 target kinerja di Tabel 7.3 SOP:

| Target Kinerja SOP (Tabel 7.3) | Dipenuhi oleh | Target default |
| --- | --- | --- |
| Akun aktif dibanding total pengguna | Kartu "Tingkat aktivasi" di Manajemen akun (bukan KPI dashboard) | ≥ 75% per semester |
| Waktu respons awal | **KPI-07** Menunggu verifikasi (rata-rata hari tunggu & respons awal ke keputusan KS) | ≤ 3 hari kerja (`3.00`, `hari_kerja`) |
| Aspirasi disetujui yang selesai berbukti tepat waktu | **KPI-11** Ketercapaian SLA (Tabel 7.4 memakai penyebut *seluruh aspirasi Selesai*) | ≥ 85% (`85.00`, `persen`) |
| Skor kepuasan pengirim | belum ada (D-08 TERBUKA; cara pengukuran ditetapkan bersama sekolah) | Min. 4,0/5,0* |
| Sebaran kategori dan sentimen | **KPI-02, KPI-03, KPI-05, KPI-06, KPI-08** | dipantau tiap bulan |
| *(Baru di Tabel 7.4 SOP)* **KPI-13** Selesai berbukti | **KPI-13** Selesai berbukti (Grafik donat) | ≥ 95% (`95.00`, `persen`) |

- KPI dashboard lain (`KPI-01`, `02`, `03`, `04`, `05`, `06`, `08`, `09`, `10`, `12`) bernilai `target_value = null` (pemantauan) sampai KS menetapkannya di Pengaturan.
- **Catatan definisi KPI-07:** Tabel 7.4 SOP mendefinisikan KPI-07 sebagai *"Jumlah aspirasi Diterima yang belum diputuskan dan rata-rata hari tunggunya"*, sementara Tabel 7.3 & PRD membandingkan waktu respons awal (kirim → keputusan KS) terhadap target ≤ 3 hari kerja. Implementasi KPI-07 menampilkan jumlah `Pending`, rata-rata hari tunggu tiket `Pending`, serta rata-rata hari kerja respons awal (kirim → keputusan KS) terhadap target ≤ 3 hari kerja.
- **Catatan KPI-09 (Backlog):** Tabel 7.4 SOP mendefinisikan backlog sebagai *"Jumlah aspirasi yang belum ditutup dengan bukti atau alasan, per kategori"* (`Pending + Approved + InProgress`), ditampilkan sebagai kartu angka + grafik batang bertumpuk per kategori (+ daftar backlog tertua yang tertaut ke Detail aspirasi).
- **Catatan KPI-11:** Rumus Tabel 7.4 SOP (`Aspirasi Selesai dalam batas SLA ÷ seluruh aspirasi Selesai × 100%`) sudah selaras 100% dengan PRD (meskipun frasa ringkas di Tabel 7.3 masih menyebut "aspirasi disetujui"). Kode mengikuti rumus Tabel 7.4 SOP & PRD.
- **Tampilan grafik Dashboard KPI (Tabel 7.4 SOP):** KPI-01 kartu angka · KPI-02 grafik batang & garis rata-rata · KPI-03 grafik donat (interaktif filter) · KPI-04 heatmap (hari × jam) · KPI-05 tiga kartu angka & grafik donat · KPI-06 grafik area · KPI-07 kartu angka · KPI-08 grafik donat · KPI-09 kartu angka & batang bertumpuk per kategori (+ daftar backlog tertua) · KPI-10 grafik corong (funnel) · KPI-11 gauge, batang per kategori (target 85%), tabel SLA · KPI-12 kartu angka & batang per alasan · KPI-13 grafik donat (target 95%).

## D-08 · Skor kepuasan (TERBUKA)
SOP Tabel 7.3 menargetkan min. 4,0 dari 5,0 dengan catatan kaki *"*Cara pengukuran ditetapkan bersama sekolah."*; PRD tidak punya fitur penilaian. Pilihan: (a) rating 1–5 di Detail riwayat setelah `Resolved` + KPI-14, atau (b) survei terpisah di luar portal. **Agent tidak boleh membuat fitur rating sebelum FINAL.**

## D-09 · Makna KPI-13 (TERBUKA — pakai rumus & target SOP 95%)
SOP Tabel 7.4 menetapkan rumus KPI-13 (`Aspirasi Selesai yang memiliki bukti ÷ seluruh aspirasi Selesai × 100%`) dengan **tampilan grafik donat dan target 95%**. Karena sistem mewajibkan bukti saat menutup tiket (SOP langkah 12), nilai di sistem selalu 100% (memenuhi target ≥ 95%). Pilihan evaluasi: (a) biarkan sebagai cek integritas dengan target 95%, (b) "bukti dikonfirmasi pengirim", (c) "bukti berupa foto lapangan". Sampai FINAL, implementasikan rumus Tabel 7.4 SOP dengan target default `95%`.

## D-10 · Label status di sisi pengirim
SOP 7.1 (Tabel 7.1): status **seragam** di halaman pengirim dan admin. PRD: filter pengirim hanya 3 grup (Menunggu · Diproses · Selesai), Rejected masuk grup Selesai.
**Keputusan:** filter mengikuti PRD (3 grup + Semua). **Badge** di kartu & detail memakai label operasional SOP: `Diterima`, `Disetujui`, `Ditolak`, `Sedang Diproses`, `Selesai Dieksekusi`.

## D-11 · Aktivasi akun lewat registrasi mandiri (USULAN, revisi 2026-12-18)
**Sebelumnya (SELARAS SOP):** `belum_aktif` (email didata, PJ kirim kode) → `menunggu_aktivasi` (pengguna atur kata sandi) → `aktif` (PJ menekan "Aktifkan").
**Sekarang:** NISN/NIP dan email tetap berasal dari data induk sekolah (impor PJ). Pengguna (siswa, orang tua, guru) membuka **Registrasi** di halaman login, memilih peran dan memasukkan NISN/NIP, lalu sistem mengirim **tautan aktivasi sekali pakai (berlaku 60 menit)** ke email terdata. Saat pengguna membuka tautan dan menyimpan kata sandi, akun langsung `aktif` (`activated_by` = null). Status `menunggu_aktivasi` dan tombol "Kirim kode"/"Aktifkan" di Manajemen akun dihapus; PJ tetap mengelola data akun dan memperbaiki email yang salah ketik. Petugas (PJ/KS) tidak bisa registrasi. Login sebelum aktif ditolak dengan arahan registrasi.
**Alasan:** mengurangi beban PJ; kepemilikan email dibuktikan lewat tautan. **Perlu:** pembaruan SOP Bab 5 no. 4 & Bab 6.1 langkah 1–4.

## D-12 · Urgensi/prioritas otomatis (SELARAS)
SOP Subbab 4.2 no. 3, Bab 5 no. 5–6, dan Bab 6.1 langkah 7–8 secara eksplisit menetapkan bahwa sistem memberi **label sentimen dan saran urgensi** (`priority_suggested`), lalu PJ mengecek ulang dan menetapkan **prioritas final** (`priority`, dasar SLA). Antrean diurutkan berdasarkan prioritas (final, atau saran jika belum dicek) lalu tiket tertua.

## D-13 · PJ mengoreksi kategori
SOP langkah 8 menulis PJ *"mengecek ulang, menetapkan prioritas, meneruskan ke KS"*. PRD tidak menyebut koreksi kategori.
**Keputusan:** PJ tetap boleh mengubah kategori di Detail aspirasi saat pengecekan ulang (hanya ke kategori yang berlaku untuk peran pengirim); kategori asli disimpan di log.

## D-14 · Alasan penolakan (SELARAS)
SOP Subbab 4.3 (Tabel 4.2) dan Bab 6.1 langkah 10 secara eksplisit menetapkan **5 alasan penolakan** wajib pilih + catatan singkat wajib (lampiran surat penolakan opsional sesuai BPMN Gambar 5.1):
- `tidak_relevan` — Tidak relevan
- `tidak_jelas` — Uraian tidak jelas
- `tidak_pantas` — Tidak pantas atau spam
- `duplikat` — Duplikat
- `luar_wewenang` — Di luar wewenang sekolah

## D-15 · KPI untuk pengirim (SELARAS)
SOP Bab 3 (Tabel 3.1) sudah diperbarui sehingga Siswa, Orang Tua, dan Guru memiliki tanggung jawab seragam (*"Mengaktifkan akun, mengirim aspirasi, memantau status, alasan, dan bukti"*) tanpa akses halaman KPI. **Selaras dengan PRD: tidak ada halaman KPI untuk pengirim** (`T-27` ditutup).

## D-16 · Batas karakter memo
SOP 4.2 hanya menyebut *"uraian yang jelas dan sopan"* tanpa angka. **Keputusan:** 20–2000 karakter (`config/aspirasi.php`).

## D-17 · Starter kit autentikasi
PRD memilih Laravel Breeze (Blade). Sejak Laravel 12, Breeze tidak lagi mendapat fitur baru, tetapi versi terbarunya masih mendukung Laravel 13 dan stack Blade-nya tetap berjalan (Tailwind 3).
**Keputusan:** tetap Breeze Blade sesuai PRD karena hanya dipakai sebagai kode awal login/reset password; login diubah ke `username` (T-01).

## D-18 · Perlakuan aspirasi positif / apresiasi murni (FINAL)
SOP Subbab 6.1 dan PRD belum membedakan alur untuk aspirasi bersentimen **Positif** yang murni berupa apresiasi/ucapan terima kasih (tanpa keluhan atau usulan perbaikan). Memaksa tiket apresiasi melewati validasi KS dan wajib unggah bukti fisik penyelesaian (langkah 12) menimbulkan bukti artifisial dan *backlog* semu.
**Keputusan (Opsi 2 — diimplementasikan):**
1. Tiket `Positif` tetap masuk `Pending` agar PJ memverifikasi dulu (mengantisipasi salah klasifikasi IndoBERT, sarkasme, atau pujian yang menyelipkan saran/keluhan).
2. Jika PJ memastikan tiket adalah **apresiasi murni**, PJ menekan **"Catat sebagai Apresiasi"** disertai balasan ucapan terima kasih singkat ke pengirim → status menjadi `Resolved` dengan penanda `is_appreciation = true` tanpa diteruskan ke KS dan tanpa wajib unggah bukti fisik.
3. **Dampak KPI:** tetap dihitung di `KPI-01` s.d. `KPI-05` (volume, tren, kategori, pola waktu, dan jumlah sentimen Positif), tetapi dikecualikan dari `KPI-09` (Backlog), penyebut `KPI-11` (Ketercapaian SLA penyelesaian), dan `KPI-13` (Selesai berbukti).

---

## Riwayat persetujuan
| Tanggal | ID | Disetujui oleh | Catatan |
| --- | --- | --- | --- |
| 2026-12-18 | D-11 | Diusulkan tim EDM (menunggu persetujuan tim & sinkron SOP) | Registrasi mandiri + tautan aktivasi email menggantikan aktivasi oleh PJ |
| 2026-12-01 | D-05, D-07, D-09, D-11, D-12, D-14, D-15 | Pemilik proyek (sinkronisasi SOP Nov 2026) | Penyelarasan dokumen & target KPI-13 (95%), penutupan D-15/T-27, serta pembaruan tampilan grafik 13 KPI sesuai SOP Tabel 7.4 |
