# Keputusan Final Proyek (Decision Log)

**Rujukan resmi hanya dua:** SOP Pengelolaan Aspirasi (revisi) dan PRD v2.3. **Proposal capstone sudah usang dan tidak dipakai sebagai rujukan kode.**
Urutan untuk agent: `docs/DECISIONS.md` → `docs/PRD.md` → `docs/agents/*`. Dokumen ini hanya mencatat hal yang **berbeda, tidak tertulis, atau ambigu** di SOP/PRD.

Status: **SELARAS** = SOP dan PRD sama, tidak perlu keputusan · **USULAN** = default yang dipakai agent sampai tim menyetujui · **FINAL** = sudah disepakati (isi riwayat) · **TERBUKA** = belum boleh diimplementasikan.

| ID | Topik | SOP | PRD | Status |
| --- | --- | --- | --- | --- |
| D-01 | Kategori per peran (6/4/2) | 4.1 | Bab 5 | SELARAS |
| D-02 | 5 status tiket | 7.1 | Bab 6 | SELARAS |
| D-03 | KS yang Setujui/Tolak, PJ cek ulang | 3, 5 | Bab 4, 7C | SELARAS |
| D-04 | Lampiran JPG/PNG/PDF ≤ 3 MB | 4.2, 6 | Bab 7 | SELARAS |
| D-05 | Waktu respons awal | 3×24 dan 7×24 (bertabrakan) | 3×24 jam kerja | USULAN |
| D-06 | Angka SLA penyelesaian per prioritas | tidak ada | tidak ada (diatur KS) | TERBUKA (pakai default sementara) |
| D-07 | Daftar KPI & target | 5 KPI | 13 KPI | USULAN |
| D-08 | Skor kepuasan | target ≥ 4.0/5 | tidak ada fitur | TERBUKA |
| D-09 | Makna KPI-13 | — | selalu 100% | TERBUKA |
| D-10 | Label status di sisi pengirim | label seragam | filter 3 grup | USULAN |
| D-11 | Aktivasi akun oleh PJ | langkah 4 | 3 status aktivasi | USULAN |
| D-12 | Urgensi/prioritas otomatis | langkah 7 | Bab 1, 7C | USULAN |
| D-13 | PJ mengoreksi kategori | langkah 8 | tidak disebut | USULAN |
| D-14 | Alasan penolakan: teks + unggah + kode alasan | langkah 10 | Bab 7C, KPI-12 | USULAN |
| D-15 | KPI dapat dilihat pengirim | Bab 3 | tidak disebut | TERBUKA |
| D-16 | Batas karakter memo | "batas minimal" tanpa angka | tanpa angka | USULAN |
| D-17 | Starter kit autentikasi | — | Breeze (Blade) | USULAN |

---

## D-05 · Waktu respons awal
SOP halaman identitas menulis 7 × 24 jam, sedangkan SOP prosedur no. 8–9 dan KPI-02 menulis 3 × 24 jam kerja (PJ ≤ 1×24, KS ≤ 2×24). PRD: 3 × 24 jam kerja.
**Keputusan:** 3 × 24 jam kerja (PJ ≤ 1 hari kerja, KS ≤ 2 hari kerja). **Perlu diperbarui:** halaman identitas SOP.

## D-06 · Angka SLA penyelesaian per prioritas (TERBUKA)
SOP no. 11 hanya menulis "Sesuai SLA Penanganan"; PRD menyerahkan ke KS lewat Pengaturan. Tidak ada angka resmi.
**Sementara:** seeder memakai Tinggi 3 / Sedang 7 / Rendah 14 hari kerja sejak Approved, **hanya sebagai nilai awal yang bisa diubah KS**. Angka final ditanyakan ke sekolah saat validasi SOP.

## D-07 · Daftar KPI & target
Dashboard memakai **13 KPI PRD v2.3**. 5 KPI SOP dipetakan sebagai berikut:

| KPI SOP | Rumus SOP | Dipenuhi oleh | Target default |
| --- | --- | --- | --- |
| KPI-01 Adopsi pengguna | akun aktif ÷ populasi × 100% | Kartu "Tingkat aktivasi" di Manajemen akun (bukan KPI dashboard) | ≥ 75% per semester |
| KPI-02 First Response Time | kirim → keputusan KS | **KPI-07** (rata-rata hari ke keputusan KS) | ≤ 3 hari kerja |
| KPI-03 Resolution Rate | Resolved berbukti dalam SLA ÷ Approved | **KPI-11** Ketercapaian SLA | ≥ 85% |
| KPI-04 Kepuasan | rata-rata skor | belum ada (D-08) | — |
| KPI-05 Distribusi kategori & sentimen | rekap bulanan | **KPI-02, KPI-03, KPI-05, KPI-06, KPI-08** | dipantau |

KPI PRD lain (KPI-01, 04, 09, 10, 12, 13) tanpa target, hanya pemantauan, sampai KS menetapkannya di Pengaturan.
Catatan: SOP KPI-03 membagi dengan **total Approved**, sedangkan KPI-11 PRD membagi dengan **total Resolved**. Kode mengikuti PRD; perbedaan ini dicatat di SOP saat revisi berikutnya.

## D-08 · Skor kepuasan (TERBUKA)
SOP menargetkan ≥ 4.0/5, PRD tidak punya fitur penilaian. Pilihan: (a) rating 1–5 di Detail riwayat setelah Resolved + KPI-14, atau (b) hapus dari SOP. **Agent tidak boleh membuat fitur rating sebelum FINAL.**

## D-09 · Makna KPI-13 (TERBUKA)
Sistem melarang Resolved tanpa bukti (SOP no. 12), jadi KPI-13 versi PRD selalu 100%. Pilihan: (a) biarkan sebagai cek integritas, (b) "bukti dikonfirmasi pengirim", (c) "bukti berupa foto lapangan". Sampai FINAL, implementasikan rumus PRD apa adanya.

## D-10 · Label status di sisi pengirim
SOP 7.1: status **seragam** di halaman pengirim dan admin. PRD: filter pengirim hanya 3 grup (Menunggu · Diproses · Selesai), Rejected masuk grup Selesai.
**Keputusan:** filter mengikuti PRD (3 grup + Semua). **Badge** di kartu & detail memakai label operasional SOP: Diterima, Disetujui, Ditolak, Sedang Diproses, Selesai Dieksekusi.

## D-11 · Aktivasi akun oleh PJ
SOP: pengirim reset password (no. 3) → **PJ memproses aktivasi** (no. 4) → login. PRD: status aktivasi Belum Aktif / Menunggu Aktivasi / Aktif.
**Keputusan:** `belum_aktif` (email didata, kode terkirim) → `menunggu_aktivasi` (pengguna sudah reset password) → `aktif` (PJ menekan "Aktifkan", bisa massal). Login ditolak sebelum `aktif` dengan pesan "Akun sedang diproses sekolah".

## D-12 · Urgensi/prioritas otomatis
SOP no. 7: sistem menentukan **label sentimen dan tingkat urgensi**, menjadi dasar urutan antrean; PJ mengecek ulang (no. 8). PRD: "analisis sentimen & prioritas otomatis", PJ "Tetapkan prioritas".
**Keputusan:** layanan sentimen mengembalikan `urgency` → disimpan sebagai `priority_suggested`. PJ mengonfirmasi/mengubah → `priority` (final, dasar SLA). Antrean diurutkan: prioritas (final, atau saran jika belum dicek) lalu tiket tertua.

## D-13 · PJ mengoreksi kategori
SOP no. 8: PJ "memastikan akurasi pemetaan kategori dan urgensi". PRD tidak menyebut koreksi kategori.
**Keputusan:** PJ boleh mengubah kategori di Detail aspirasi (hanya ke kategori yang berlaku untuk peran pengirim); kategori asli disimpan di log.

## D-14 · Alasan penolakan
SOP no. 10: "catatan alasan penolakan resmi" + "mengunggah alasan penolakan". PRD KPI-12 perlu "jumlah per alasan penolakan".
**Keputusan:** KS wajib memilih **kode alasan** + menulis catatan, dan boleh melampirkan surat (PDF/JPG/PNG ≤ 3 MB). Kode alasan diturunkan dari kriteria SOP 4.2:
`luar_wewenang` (di luar wewenang sekolah) · `tidak_relevan` (tidak terkait KBM/fasilitas/layanan) · `duplikat` (pengaduan berulang) · `tidak_jelas` (uraian tidak jelas) · `tidak_pantas` (spam/kata tidak pantas).

## D-15 · KPI untuk pengirim (TERBUKA)
SOP Bab 3: siswa "melihat ringkasan KPI publik", guru "melihat visualisasi KPI". PRD: halaman pengirim tidak memuat KPI.
Sampai FINAL, **tidak** ada halaman KPI untuk pengirim.

## D-16 · Batas karakter memo
SOP 4.2 hanya menyebut "batas karakter minimal". **Keputusan:** 20–2000 karakter (`config/aspirasi.php`).

## D-17 · Starter kit autentikasi
PRD memilih Laravel Breeze (Blade). Sejak Laravel 12, Breeze tidak lagi mendapat fitur baru, tetapi versi terbarunya masih mendukung Laravel 13 dan stack Blade-nya tetap berjalan (Tailwind 3).
**Keputusan:** tetap Breeze Blade sesuai PRD karena hanya dipakai sebagai kode awal login/reset password; login diubah ke `username` (T-01). Alternatif bila tim ingin starter kit resmi terbaru: Livewire starter kit (Blade + Livewire), dengan konsekuensi PRD Bab 8 perlu direvisi.

---

## Riwayat persetujuan
| Tanggal | ID | Disetujui oleh | Catatan |
| --- | --- | --- | --- |
