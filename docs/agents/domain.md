# Aturan Domain (ringkasan SOP Nov 2026 + PRD v2.3 + docs/DECISIONS.md)

Proposal capstone sudah usang; jangan dipakai. Nomor "SOP no. x" merujuk tabel prosedur mutu baku SOP Subbab 6.1.

## Peran (SOP Bab 3 Tabel 3.1)

| Role (Spatie) | POV | Username | Catatan |
| --- | --- | --- | --- |
| `siswa` | Pengirim | `001` + NISN | 6 kategori |
| `ortu` | Pengirim | `002` + NISN siswa | 4 kategori |
| `guru` | Pengirim | NIP | 2 kategori |
| `pj` | Admin | kredensial admin | Unit Penanggung Jawab |
| `ks` | Admin | kredensial kepsek | Kepala Sekolah |

Setelah login: `siswa|ortu|guru` → `/` (Homepage). `pj|ks` → `/admin` (Beranda admin). Pengirim **tidak** punya halaman KPI (D-15 **SELARAS** dengan SOP Tabel 3.1: seluruh pengirim hanya mengaktifkan akun, mengirim aspirasi, dan memantau status, alasan, serta bukti).

## Aktivasi akun (SOP Bab 5 no. 4 & 6.1 langkah 1–4, D-11 SELARAS) — `app/Enums/ActivationStatus.php`

1. Pengguna mengirimkan alamat email aktif / PJ mendata atau mengimpor email pengguna → status `belum_aktif`.
2. PJ menekan "Kirim kode aktivasi" → email berisi kode akun (`001+NISN` / `002+NISN` / `NIP`) + tautan atur ulang kata sandi.
3. Pengguna mengatur ulang kata sandi → `menunggu_aktivasi` (permintaan aktivasi masuk).
4. PJ menekan "Aktifkan" (bisa massal) → `aktif`. Hanya `aktif` yang bisa login; lainnya mendapat pesan `"Akun sedang diproses sekolah"`.
5. Manajemen akun menampilkan **Tingkat aktivasi** = akun aktif ÷ seluruh akun pengirim × 100% (target SOP Tabel 7.3: **min. 75% per semester**).

## Kategori per peran (SOP Subbab 4.1 Tabel 4.1, dikelola KS di Pengaturan, seed awal)

- **Siswa:** Akademik dan Pembelajaran · Fasilitas dan Infrastruktur · Kesiswaan dan Kedisiplinan · Lingkungan dan Kebersihan · Keamanan dan Kenyamanan · Pelayanan dan Informasi Sekolah
- **Orang tua:** Akademik dan Pembelajaran · Fasilitas dan Infrastruktur · Keamanan dan Kenyamanan · Pelayanan dan Informasi Sekolah
- **Guru:** Akademik dan Pembelajaran · Fasilitas dan Infrastruktur

## Status tiket (state machine) — sumber: `app/Enums/AspirationStatus.php` (SOP Tabel 7.1)

```
[kirim] → Pending ─(sistem: sentimen + saran urgensi)─> Pending (sentiment, priority_suggested)
Pending ──(PJ: koreksi sentimen/kategori, tetapkan prioritas, Teruskan ke Kepsek)──> Pending (forwarded_at terisi)
Pending ──(KS: Setujui)──> Approved      (SLA mulai dihitung → sla_due_at)
Pending ──(KS: Tolak + kode alasan + catatan wajib, surat opsional)──> Rejected  [akhir]
Approved ──(PJ: Catatan tindak lanjut)──> InProgress
InProgress ──(PJ: Unggah bukti & selesai, bukti wajib)──> Resolved  [akhir]
```

- KS hanya boleh Setujui/Tolak jika `forwarded_at` terisi.
- **Urgensi (D-12 SELARAS):** layanan sentimen mengisi `priority_suggested` (SOP 4.2 no. 3 & langkah 7). PJ wajib mengecek ulang dan menetapkan `priority` (prioritas final, dasar SLA) sebelum meneruskan (langkah 8). SLA hanya memakai `priority`.
- **Koreksi oleh PJ (D-13):** label sentimen → `sentiment_corrected` (asli tetap disimpan); kategori boleh diganti ke kategori yang berlaku untuk peran pengirim, nilai lama dicatat di log.
- **Penolakan (D-14 SELARAS, SOP Subbab 4.3 Tabel 4.2 & langkah 10):** `rejection_reason` (enum `RejectionReason`: `tidak_relevan`, `tidak_jelas`, `tidak_pantas`, `duplikat`, `luar_wewenang`) + `rejection_note` wajib; lampiran `rejection_letter` opsional (BPMN Gambar 5.1). Alasan dan catatan tampil di Detail riwayat pengirim.
- `Resolved` **tidak boleh** tanpa minimal satu attachment `evidence_resolution` (SOP langkah 12).
- Setiap transisi wajib membuat baris `aspiration_logs`.

Label status (SOP Tabel 7.1) **sama** di pengirim dan admin: `Diterima` (Pending) · `Disetujui` (Approved) · `Ditolak` (Rejected) · `Sedang Diproses` (InProgress) · `Selesai Dieksekusi` (Resolved).
Grup filter di POV Pengirim (PRD, D-10): `Menunggu` = Pending · `Diproses` = Approved + InProgress · `Selesai` = Resolved + Rejected.
Istilah KPI: `Menunggu Verifikasi` / `Diterima` = Pending · `Sedang Ditindaklanjuti` = Approved + InProgress · `Backlog` = aspirasi yang belum ditutup dengan bukti atau alasan (`Pending + Approved + InProgress`).

## SLA (SOP Subbab 1.1, 6.1–6.2, 7.3)

- Respons awal (D-05 **SELARAS**): PJ teruskan ≤ 1×24 jam kerja (langkah 8), KS putuskan ≤ 2×24 jam kerja (langkah 9) → **total maks. 3×24 jam kerja** (Tabel 6.1 & 7.3).
- Penyelesaian per prioritas: **angka per prioritas belum dimuat di Tabel 6.1 SOP (D-06 TERBUKA)**. Nilai awal seeder Tinggi 3, Sedang 7, Rendah 14 hari kerja sejak `Approved`, selalu dibaca dari tabel `sla_policies` (diubah KS), jangan di-hardcode.
- Antrean admin diurutkan: prioritas (final, atau saran jika belum dicek) lalu tiket tertua (SOP langkah 7–8).
- "Mendekati SLA" = sisa ≤ 1 hari kerja. Hari kerja = Senin–Jumat dikurangi tabel `holidays`.

## Kode tiket

Format `ASP-{tahun}-{urut 5 digit}`, contoh `ASP-2026-00042`. Nomor urut reset tiap tahun, dibuat di dalam transaksi dengan `lockForUpdate` agar tidak dobel.

## Hari kerja & libur (SOP Subbab 1.2)

Hari kerja = Senin–Jumat (hari operasional sekolah) dikurangi tanggal di tabel `holidays` (libur nasional & cuti bersama dari SKB 3 Menteri, plus libur sekolah). Diisi KS/PJ lewat seeder atau Pengaturan. Semua perhitungan SLA memakai `App\Support\WorkingDays`.

## Berkas & privasi

- JPG/PNG/PDF, maks. 3 MB, foto dikompres di server (Intervention Image). Bukti pengirim opsional; bukti penyelesaian wajib (SOP 4.2 & langkah 12).
- Semua lampiran disimpan di disk **`private`** (`storage/app/private/aspirasi/{tahun}/{ticket}`), **tidak** di `public`.
- Akses lampiran hanya lewat route ber-Policy yang menghasilkan **signed URL** berlaku 10 menit. Pengirim hanya bisa membuka lampiran tiketnya sendiri.
- Nama file diganti UUID; nama asli disimpan di kolom `original_name`.
- Dashboard dan ekspor tidak menampilkan nama/username pengirim (WV-14).

## Filter memo

- Panjang memo 20–2000 karakter (`config/aspirasi.php`, D-16; SOP 4.2 mewajibkan uraian yang jelas dan sopan).
- Kata tidak pantas dicek terhadap `resources/data/kata-terlarang.txt` (satu kata/frasa per baris, huruf kecil). Pencocokan per kata utuh, tidak peka huruf besar, abaikan angka pengganti huruf sederhana (`4`→`a`, `1`→`i`, `0`→`o`, `3`→`e`).
- Jika terdeteksi: tolak pengiriman dengan pesan sopan, jangan menampilkan kata yang terdeteksi.

## KPI Dashboard (13 KPI — Selaras SOP Subbab 7.4 Tabel 7.4 & PRD v2.3)

| Kode | Nama | Rumus | CIPO | PDCA | Tampilan (SOP Tabel 7.4) |
| --- | --- | --- | --- | --- | --- |
| KPI-01 | Total aspirasi masuk | count(aspirasi dalam periode) | Input | Plan | Kartu angka |
| KPI-02 | Tren aspirasi masuk | count per jam/hari/minggu/bulan + rata-rata bergerak | Input | Plan | Grafik batang dan garis rata-rata |
| KPI-03 | Aspirasi per kategori | count & % per kategori (klik = filter seluruh dashboard) | Input | Plan | Grafik donat |
| KPI-04 | Pola waktu pengiriman | count per hari × jam | Input | Do | Heatmap (hari × jam) |
| KPI-05 | Jumlah sentimen | count & % Positif/Netral/Negatif | Context | Check | Tiga kartu angka dan grafik donat |
| KPI-06 | Tren sentimen negatif | count Negatif per satuan waktu | Context | Act | Grafik area |
| KPI-07 | Menunggu verifikasi | count Pending yang belum diputuskan + rata-rata hari tunggunya & rata-rata hari kerja respons awal kirim→keputusan KS (target ≤ 3 hari kerja) | Process | Do | Kartu angka |
| KPI-08 | Sebaran prioritas | count & % Tinggi/Sedang/Rendah | Process | Do | Grafik donat |
| KPI-09 | Backlog | count aspirasi belum ditutup bukti/alasan (`Pending + Approved + InProgress`), per kategori + daftar tertua → Detail aspirasi | Process | Do/Act | Kartu angka dan batang bertumpuk per kategori |
| KPI-10 | Rasio penyelesaian | Resolved ÷ masuk × 100%, per tahap: masuk, divalidasi, diproses, selesai | Output | Check | Grafik corong (funnel) |
| KPI-11 | Ketercapaian SLA | Resolved ≤ sla_due_at ÷ seluruh Resolved × 100%, keseluruhan & per kategori (target ≥ 85%) | Output | Check/Act | Gauge, batang per kategori (target 85%), tabel SLA |
| KPI-12 | Rasio penolakan | Rejected ÷ masuk × 100%, + jumlah per `RejectionReason` | Output | Check | Kartu angka dan batang per alasan |
| KPI-13 | Selesai berbukti | Resolved dengan bukti ÷ seluruh Resolved × 100% (target ≥ 95%) | Output | Act | Grafik donat, target 95% |

Semua KPI memakai `KpiFilter` (periode, kategori). Target diambil dari tabel `kpi_targets` (nilai default: `KPI-07` ≤ 3 hari kerja, `KPI-11` ≥ 85%, `KPI-13` ≥ 95%; lainnya `null` / pemantauan, DECISIONS D-07).
Jangan membuat KPI rating/kepuasan (D-08 masih TERBUKA — cara pengukuran ditetapkan bersama sekolah).
