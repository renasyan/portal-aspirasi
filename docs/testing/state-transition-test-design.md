# Desain Uji State & Transisi — Portal Aspirasi SMK IT Baitul Aziz

> Disusun dari pembacaan kode `develop` + `mitaboard` per 18 Des 2026 (setelah T-11/T-12 redesign dan T-28 apresiasi).
> Tujuan: **all-states coverage**, **all-transitions coverage**, dan **all-invalid-transitions coverage** untuk seluruh mesin status di aplikasi, termasuk wewenang peran dan *guard* tiap transisi.
> Sumber kebenaran: kode di `app/` (bukan dokumen). Bila kode berbeda dari `domain.md` / PRD, perbedaannya dicatat di **Bagian 9 (Temuan)**.

---

## 1. Ringkasan

| ID | Mesin status | State | Transisi sah | Pemicu |
| --- | --- | --- | --- | --- |
| **SM-1** | Siklus hidup aspirasi | 8 (termasuk awal) | 11 + 5 self-loop | pengirim, PJ, KS |
| **SM-2** | Pelabelan sentimen | 4 | 5 | sistem (job antrean), PJ |
| **SM-3** | Status SLA (turunan, dihitung dari waktu) | 6 | 7 | waktu, KS, PJ |
| **SM-4** | Aktivasi akun pengirim | 3 | 6 | PJ, pengguna |
| **SM-5** | Akses / sesi | 4 | 6 | pengguna |
| **SM-6** | Akses lampiran (signed URL) | 3 | 3 | sistem, waktu |

Status cakupan uji saat ini (setelah file `tests/Feature/StateMachine/AspirationTransitionMatrixTest.php` ditambahkan):

| Kriteria | SM-1 | SM-2 | SM-3 | SM-4 | SM-5 | SM-6 |
| --- | --- | --- | --- | --- | --- | --- |
| Semua state | ✅ | ✅ | ⚠️ | ✅ | ✅ | ✅ |
| Semua transisi sah | ✅ | ⚠️ | ⚠️ | ⚠️ | ✅ | ✅ |
| Semua transisi tidak sah | ✅ (63 sel) | ❌ | ❌ | ⚠️ | ⚠️ | ✅ |
| Wewenang peran per transisi | ✅ (36 sel) | – | – | ⚠️ | ✅ | ✅ |
| Jalur ujung-ke-ujung (1-switch) | ⚠️ | ⚠️ | ⚠️ | ✅ (E2E-01, E2E-08) | – | – |

✅ tercakup · ⚠️ sebagian · ❌ belum ada. Rincian kasus yang belum ada di **Bagian 8**.

---

## 2. SM-1 — Siklus hidup aspirasi

Kolom `status` (enum `App\Enums\AspirationStatus`) **tidak cukup** untuk membedakan state yang perilakunya berbeda. Dua kolom lain ikut menentukan state: `forwarded_at` (sudah diteruskan PJ atau belum) dan `is_appreciation` (jalur apresiasi T-28/D-18). Karena itu dipakai **state terperinci**:

| State | Definisi (kolom) | Label UI | Final? |
| --- | --- | --- | --- |
| **S0** | belum ada baris | – | – |
| **S1** | `pending`, `forwarded_at = null` | Diterima (menunggu cek ulang PJ) | tidak |
| **S2** | `pending`, `forwarded_at ≠ null` | Diterima (menunggu validasi KS) | tidak |
| **S3** | `approved` | Disetujui | tidak |
| **S4** | `in_progress` | Sedang Diproses | tidak |
| **S5** | `resolved`, `is_appreciation = false` | Selesai Dieksekusi | **ya** |
| **S6** | `resolved`, `is_appreciation = true` | Apresiasi diterima | **ya** |
| **S7** | `rejected` | Ditolak | **ya** |

### 2.1 Diagram

```mermaid
stateDiagram-v2
    [*] --> S1 : T1 kirim aspirasi (pengirim)
    S1 --> S1 : L1 koreksi sentimen · L2 koreksi kategori · L3 tetapkan prioritas (PJ)
    S1 --> S2 : T2 teruskan ke KS (PJ, prioritas wajib)
    S1 --> S6 : T3 catat sebagai apresiasi (PJ, sentimen positif)
    S2 --> S2 : L1 · L2 · L3 (PJ, masih boleh sebelum KS memutuskan)
    S2 --> S3 : T4 setujui (KS) → sla_due_at dihitung
    S2 --> S7 : T5 tolak + alasan (KS)
    S3 --> S4 : T6 catatan tindak lanjut pertama (PJ)
    S4 --> S4 : L4 catatan tindak lanjut berikutnya (PJ)
    S4 --> S5 : T7 unggah bukti & selesai (PJ, bukti wajib)
    S5 --> [*]
    S6 --> [*]
    S7 --> [*]
```

### 2.2 Tabel transisi sah

| ID | Dari → Ke | Event / Action | Aktor | Guard (semua harus benar) | Efek data | Log `aspiration_logs` | Event domain |
| --- | --- | --- | --- | --- | --- | --- | --- |
| T1 | S0 → S1 | `POST /aspirasi` · `SubmitAspiration` | siswa/ortu/guru (aktif) | kategori berlaku untuk peran & aktif; memo 20–2000 karakter, tanpa kata terlarang; lampiran opsional JPG/PNG/PDF ≤ 3 MB | `ticket_code` ASP-YYYY-NNNNN, `status=pending`, lampiran `evidence_submitter` di disk `private` | `null → pending` | `AspirationSubmitted` → job `ClassifySentiment` (SM-2) + notifikasi |
| T2 | S1 → S2 | `POST …/teruskan` · `ForwardToPrincipal` | PJ | status `pending`; belum diteruskan; prioritas final terisi (boleh dikirim bersama request) | `forwarded_at=now`; bila dikirim: koreksi sentimen/kategori/prioritas dulu (L1–L3) | `pending → pending` (+ log L1–L3) | – |
| T3 | S1 → S6 | `POST …/apresiasi` · `AcknowledgeAppreciation` | PJ | status `pending`; **belum diteruskan**; sentimen efektif = `positif`; catatan ≥ 5 karakter | `status=resolved`, `is_appreciation=true`, `decided_at=resolved_at=now`, `decided_by=PJ`, `sla_due_at=null` | `pending → resolved` | `AspirationStatusChanged` |
| T4 | S2 → S3 | `POST …/setujui` · `ApproveAspiration` | KS | `canTransitionTo(approved)`; sudah diteruskan; prioritas terisi; catatan opsional ≤ 1000 | `status=approved`, `decided_at/by`, `sla_due_at = addWorkingDays(now, sla_policies[prioritas])`, kosongkan alasan tolak | `pending → approved` | `AspirationStatusChanged` |
| T5 | S2 → S7 | `POST …/tolak` · `RejectAspiration` | KS | `canTransitionTo(rejected)`; sudah diteruskan; alasan ∈ 5 `RejectionReason`; catatan 10–2000; surat opsional ≤ 3 MB | `status=rejected`, `decided_at/by`, `rejection_reason/note`, `sla_due_at=null`, lampiran `rejection_letter` | `pending → rejected` | `AspirationStatusChanged` |
| T6 | S3 → S4 | `POST …/tindak-lanjut` · `RecordFollowUp` | PJ | `canTransitionTo(in_progress)`; catatan 5–2000 | `status=in_progress` | `approved → in_progress` | `AspirationStatusChanged` |
| T7 | S4 → S5 | `POST …/selesai` · `ResolveWithEvidence` | PJ | `canTransitionTo(resolved)`; **bukti wajib** JPG/PNG/PDF ≤ 3 MB; catatan opsional | lampiran `evidence_resolution`, `status=resolved`, `resolved_at=now` | `in_progress → resolved` | `AspirationStatusChanged` |

**Self-loop** (status tidak berubah, tetapi data dan log berubah):

| ID | Di state | Event / Action | Aktor | Guard | Efek | Log |
| --- | --- | --- | --- | --- | --- | --- |
| L1 | S1, S2 | `PATCH …/sentimen` · `CorrectSentiment` | PJ | status `pending` | `sentiment_corrected` (label asli tetap) | `pending → pending` |
| L2 | S1, S2 | `PATCH …/kategori` · `CorrectCategory` | PJ | status `pending`; kategori aktif & berlaku untuk peran pengirim | `category_id` | `pending → pending` |
| L3 | S1, S2 | `PATCH …/prioritas` · `SetPriority` (juga aksi massal) | PJ | status `pending` | `priority` | `pending → pending` |
| L4 | S4 | `POST …/tindak-lanjut` · `RecordFollowUp` | PJ | status `in_progress`; catatan 5–2000 | – | `in_progress → in_progress` |
| L5 | S1, S2 | `POST /antrean/aksi-massal` (`priority`) | PJ | sama dengan L3, per tiket | sama dengan L3 | sama dengan L3 |

Aksi massal `appreciate` = T3 untuk setiap tiket yang memenuhi guard T3. Tiket yang tidak memenuhi dilewati diam-diam.

### 2.3 Matriks state × event (transisi tidak sah)

`S` = self-loop sah · `→Sx` = transisi sah · **✗** = harus ditolak (error validasi, status & log tidak berubah). Semua sel diverifikasi oleh `AspirationTransitionMatrixTest` (63 kasus).

| Event \ State | S1 | S2 | S3 | S4 | S5 | S6 | S7 |
| --- | --- | --- | --- | --- | --- | --- | --- |
| E3 koreksi sentimen (L1) | S | S | ✗ | ✗ | ✗ | ✗ | ✗ |
| E4 koreksi kategori (L2) | S | S | ✗ | ✗ | ✗ | ✗ | ✗ |
| E5 tetapkan prioritas (L3) | S | S | ✗ | ✗ | ✗ | ✗ | ✗ |
| E6 teruskan (T2) | →S2 | ✗ sudah diteruskan | ✗ | ✗ | ✗ | ✗ | ✗ |
| E7 apresiasi (T3) | →S6 | ✗ sudah diteruskan | ✗ | ✗ | ✗ | ✗ | ✗ |
| E8 setujui (T4) | ✗ belum diteruskan | →S3 | ✗ | ✗ | ✗ | ✗ | ✗ |
| E9 tolak (T5) | ✗ belum diteruskan | →S7 | ✗ | ✗ | ✗ | ✗ | ✗ |
| E10 tindak lanjut (T6/L4) | ✗ | ✗ | →S4 | S | ✗ | ✗ | ✗ |
| E11 selesai (T7) | ✗ | ✗ | ✗ (harus lewat S4) | →S5 | ✗ | ✗ | ✗ |

### 2.4 Matriks wewenang

| Event | PJ | KS | siswa/ortu/guru | tamu |
| --- | --- | --- | --- | --- |
| T1 kirim | 403 | 403 | ✅ | → login |
| L1–L3, T2, T3, T6/L4, T7 | ✅ | **403** | 403 | → login |
| T4, T5 | **403** | ✅ | 403 | → login |
| Lihat detail admin | ✅ | ✅ | 403 | → login |
| Lihat riwayat sendiri | – | – | ✅ hanya miliknya | → login |

Diverifikasi oleh `AspirationTransitionMatrixTest` (36 kombinasi peran salah × event admin).

---

## 3. SM-2 — Pelabelan sentimen

Dimensi terpisah dari status. **Label efektif** = `sentiment_corrected ?? sentiment`.

| State | Definisi |
| --- | --- |
| **N0** Belum terklasifikasi | `sentiment = null`, `sentiment_corrected = null` |
| **N1** Dilabeli model | `sentiment ≠ null`, `sentiment_corrected = null` |
| **N2** Dikoreksi PJ | `sentiment_corrected ≠ null` (label asli tetap tersimpan) |
| **N3** Gagal diklasifikasi | sama dengan N0 setelah 3× percobaan gagal (`failed()` → `null`) |

| ID | Dari → Ke | Pemicu | Guard / kondisi |
| --- | --- | --- | --- |
| C1 | N0 → N1 | job `ClassifySentiment` berhasil | layanan menjawab 200 dengan label sah |
| C2 | N0 → N0 | layanan menjawab 400/401 | hasil kosong, **tidak diulang** |
| C3 | N0 → N0 → … → N3 | 5xx / timeout | diulang 3× (30 dtk, 2 mnt, 10 mnt), lalu `null` |
| C4 | N0/N1 → N2 | PJ koreksi sentimen (L1) | aspirasi masih `pending` |
| C5 | N2 → N2 | PJ koreksi lagi | aspirasi masih `pending` |

Driver: `fake` (tes) dan `indobert` (layanan Python, kontrak `docs/agents/sentiment-api.md`).

---

## 4. SM-3 — Status SLA (turunan)

Tidak disimpan sebagai kolom, tetapi dihitung dari `sla_due_at`, `resolved_at`, waktu sekarang, dan `aspirasi.sla.warning_days` (1 hari kerja).

| State | Definisi |
| --- | --- |
| **Q0** Belum berjalan | `sla_due_at = null` dan belum selesai (S1, S2) |
| **Q1** Berjalan | sisa hari kerja > 1 |
| **Q2** Mendekati SLA | 0 ≤ sisa hari kerja ≤ 1 |
| **Q3** Lewat SLA | `now > sla_due_at`, belum selesai |
| **Q4** Selesai tepat waktu | `resolved_at ≤ sla_due_at` |
| **Q5** Selesai terlambat / tanpa SLA | `resolved_at > sla_due_at`, atau `resolved` tanpa `sla_due_at` (dihitung terlambat di KPI-11), **kecuali apresiasi** (dikeluarkan dari KPI-11) |

Transisi: Q0 →(T4)→ Q1/Q2 · Q1 →(waktu)→ Q2 · Q2 →(waktu)→ Q3 · Q1/Q2 →(T7)→ Q4 · Q3 →(T7)→ Q5 · Q0 →(T5 tolak)→ tetap tanpa SLA · Q0 →(T3 apresiasi)→ tanpa SLA.

---

## 5. SM-4 — Aktivasi akun pengirim

Enum `App\Enums\ActivationStatus`. Hanya `aktif` yang bisa login (`canLogin()`). Revisi 2026-12-18 (D-11): registrasi mandiri, status `menunggu_aktivasi` dihapus (data lama dimigrasikan ke `aktif`).

| State | Definisi |
| --- | --- |
| **A0** | akun belum ada |
| **A1** `belum_aktif` | ditambah PJ lewat form "Tambah akun" atau impor CSV template (peran, NISN/NIP, nama, email dari data induk) |
| **A3** `aktif` | pengguna membuka tautan aktivasi dan menyimpan kata sandi (`activated_at`, `activated_by` = null) |

| ID | Dari → Ke | Pemicu | Aktor | Guard |
| --- | --- | --- | --- | --- |
| U1a | A0 → A1 | form Tambah akun (`CreateSubmitterAccount`) | PJ | peran siswa/ortu/guru, NISN 10 digit / NIP angka, email valid & unik, username (001/002 + NISN, atau NIP) belum ada |
| U1b | A0 → A1 | impor CSV (`ImportUserEmails`) | PJ | header template dikenali; per baris: peran valid, NISN/NIP dinormalisasi (nol depan dipulihkan, notasi E+ ditolak), email valid, tidak kembar di berkas maupun dengan akun lain. Baris salah dilaporkan, baris benar tetap diimpor |
| – | A1 → A1 (kirim tautan) | Registrasi (`RegisteredUserController`, `SendActivationLink`) | pengguna | peran siswa/ortu/guru cocok dengan username; belum aktif; email valid; tidak ada tautan < 60 detik; throttle 6/menit |
| U2 | A1 → A3 | simpan kata sandi lewat tautan (`NewPasswordController`) | pengguna | token valid, belum dipakai, ≤ 60 menit |
| U5 | A3 → A3 | atur ulang kata sandi (lupa sandi) | pengguna | status & `activated_at` tetap |
| – | A1/A3 → sama | ubah email (salah ketik) | PJ | email valid & unik; hanya akun pengirim. Tautan aktivasi yang terlanjur dikirim ke email lama tidak bisa dipakai lagi |

Tidak sah: login di A1 (pesan arahan registrasi), registrasi akun A3 ("sudah aktif"), registrasi akun petugas (PJ/KS) atau peran yang tidak cocok ("tidak ditemukan"), token salah/kedaluwarsa/dipakai ulang (tetap A1).

---

## 6. SM-5 — Akses / sesi

| State | Definisi |
| --- | --- |
| **G** | tamu |
| **P** | login sebagai pengirim → `/` |
| **AP** | login sebagai PJ → `/admin` |
| **AK** | login sebagai KS → `/admin` |

Transisi: G→P/AP/AK (login sesuai peran, hanya akun A3) · P/AP/AK→G (logout) · login gagal (kata sandi salah / akun belum aktif) tetap di G.
Tidak sah: pengirim membuka `/admin/*` (403), admin membuka halaman pengirim termasuk `/` (403; lihat F-9), KS membuka atau memakai Manajemen akun: tambah, impor, template, ubah email (403), tamu membuka halaman mana pun (→ login).

## 7. SM-6 — Akses lampiran

L0 tanpa tanda tangan → 403 · L1 signed URL valid (≤ 10 menit) dan `AspirationPolicy::view` lolos → 200 · L2 kedaluwarsa → 403 · milik pengirim lain → 403.

---

## 8. Desain kasus uji dan pemetaan ke tes yang ada

**Kriteria cakupan**
1. **All-states:** setiap state dicapai minimal sekali.
2. **All-transitions (0-switch):** setiap transisi sah dijalankan minimal sekali, dan efek data, log, serta event diperiksa.
3. **All-invalid-transitions:** setiap sel ✗ di matriks state × event dijalankan, lalu dipastikan status, flag, dan log tidak berubah.
4. **Guard coverage:** setiap guard diuji benar dan salah secara terpisah (boundary: 19/20 dan 2000/2001 karakter, 3 MB, catatan 4/5 dan 9/10 karakter).
5. **Role coverage:** setiap event × setiap peran yang tidak berwenang → 403.
6. **1-switch (jalur):** setiap pasangan transisi berurutan, termasuk semua jalur dari S0 ke ketiga state final.

### 8.1 SM-1 Siklus aspirasi

| TC | Kasus | Jenis | Tes yang ada | Status |
| --- | --- | --- | --- | --- |
| TC-M-01…63 | Matriks state × event (Bagian 2.3) | all-transitions + invalid | `StateMachine/AspirationTransitionMatrixTest` | ✅ |
| TC-R-01…36 | Matriks wewenang (Bagian 2.4) | role | `StateMachine/AspirationTransitionMatrixTest` | ✅ |
| TC-1.01 | T1 kirim: kode tiket, status, lampiran private, log `null→pending`, event | transisi | `Pengirim/SubmitAspirationTest` (WV-05) | ✅ |
| TC-1.02 | T1 guard: kategori kosong / di luar peran / memo 19 & 2001 karakter / kata terlarang / lampiran 3 MB+1 | guard | `SubmitAspirationTest` (WV-03, WV-04), `NoProfanityTest` | ⚠️ batas 19/20 dan 2000/2001 belum |
| TC-1.03 | T2 tanpa prioritas ditolak; dengan prioritas di request → L3 lalu T2, ada 2 log | guard + efek | `AspirationReviewTest` | ✅ |
| TC-1.04 | T2 sekaligus koreksi sentimen + kategori + prioritas dalam satu request → 4 log berurutan | efek | – | ❌ |
| TC-1.05 | T3 guard: sentimen negatif/netral/null ditolak; catatan kosong ditolak; sudah diteruskan ditolak | guard | `AppreciationFastTrackTest` (sebagian), matriks (diteruskan) | ⚠️ null & catatan kosong belum |
| TC-1.06 | T3 setelah L1 mengoreksi label ke positif → sah | 1-switch | – | ❌ |
| TC-1.07 | T4 `sla_due_at` = hari kerja sesuai prioritas, melompati akhir pekan & libur | efek | `FollowUpAndSlaTest` (WV-09) | ✅ |
| TC-1.08 | T4 setelah ditolak lalu dicoba lagi → ditolak (final) | invalid | `AspirationReviewTest` | ✅ |
| TC-1.09 | T5 guard: alasan di luar 5 enum, catatan 9 karakter, surat > 3 MB | guard | `AspirationReviewTest` (WV-07) | ⚠️ batas 9/10 & surat belum |
| TC-1.10 | T6 lalu L4 berkali-kali: status tetap S4, log bertambah | self-loop | `FollowUpAndSlaTest` | ✅ |
| TC-1.11 | T7 tanpa bukti ditolak (WV-10), dengan bukti sah (WV-11), PDF diterima, file .exe ditolak | guard | `FollowUpAndSlaTest` | ⚠️ tipe file belum |
| TC-1.12 | Jalur penuh S0→S1→S2→S3→S4→S5 lewat HTTP, riwayat proses pengirim menampilkan 5 log berurutan | path | – | ❌ |
| TC-1.13 | Jalur penuh S0→S1→S2→S7, alasan tampil di riwayat pengirim | path | `AspirationReviewTest` (WV-08) | ⚠️ tidak mulai dari form |
| TC-1.14 | Jalur penuh S0→S1→S6, pesan "Apresiasi diterima" di riwayat pengirim | path | – | ❌ |
| TC-1.15 | Aksi massal: campuran S1/S2/S3/S6 → hanya S1/S2 diubah, jumlah "diproses" benar; KS → tidak ada perubahan | guard | `QueueTest` (sebagian) | ⚠️ |
| TC-1.16 | Dua aksi bersamaan (PJ teruskan + PJ apresiasi) → hanya satu yang berhasil | race | – | ❌ (lihat F-5) |

### 8.2 SM-2 Pelabelan

| TC | Kasus | Tes yang ada | Status |
| --- | --- | --- | --- |
| TC-2.01 | C1 N0→N1 dengan driver fake & indobert | `ClassifySentimentTest`, `IndoBertClassifierTest` | ✅ |
| TC-2.02 | C2 400/401 → null tanpa retry | `IndoBertClassifierTest` | ✅ |
| TC-2.03 | C3 retry 3× lalu `failed()` → null | `ClassifySentimentTest` | ✅ |
| TC-2.04 | C4/C5 koreksi menyimpan `sentiment_corrected`, label asli tetap | `AspirationReviewTest` (WV-06) | ✅ |
| TC-2.05 | Job tertunda dijalankan **setelah** PJ mengoreksi / setelah S6/S7 → label asli boleh berubah, tetapi `sentiment_corrected` & status tidak boleh berubah | – | ❌ (lihat F-4) |
| TC-2.06 | Koreksi ditolak setelah S3 (bagian dari matriks E3) | matriks | ✅ |

### 8.3 SM-3 SLA

| TC | Kasus | Tes yang ada | Status |
| --- | --- | --- | --- |
| TC-3.01 | Q0 di S1/S2 tampil "Belum berjalan" | `KpiDashboardTest` | ✅ |
| TC-3.02 | Q1→Q2 tepat pada sisa 1 hari kerja; Q2→Q3 tepat lewat `sla_due_at` (`travelTo` ±1 menit) | `KpiDashboardTest`, `FollowUpAndSlaTest` (WV-12) | ⚠️ batas menit belum |
| TC-3.03 | Q4/Q5: selesai tepat pada `sla_due_at` = tepat waktu; +1 detik = terlambat | `OutputKpiTest` | ⚠️ batas detik belum |
| TC-3.04 | Apresiasi tidak pernah punya SLA dan tidak dihitung KPI-11/13 | `AppreciationFastTrackTest`, `KpiInvariantsTest` | ✅ |

### 8.4 SM-4 Aktivasi akun

| TC | Kasus | Tes yang ada | Status |
| --- | --- | --- | --- |
| TC-4.01 | U1a form dan U1b impor CSV membuat A1 (normalisasi NISN, NIP E+, kembar, sebagian berhasil, template) | `AccountManagementTest`, `AccountCreateAndImportTest` | ✅ |
| TC-4.02 | Registrasi mengirim tautan ke email terdata, status tetap A1; awalan username per peran | `RegistrationTest` | ✅ |
| TC-4.03 | U2 A1→A3 lewat tautan; halaman tampil versi aktivasi; bisa login | `AccountActivationTest` | ✅ |
| TC-4.04 | U5 A3 tetap A3 setelah reset, `activated_at` tidak berubah | `AccountActivationTest` | ✅ |
| TC-4.05 | Login di A1 ditolak (WV-01) | `AccountActivationTest` | ✅ |
| TC-4.06 | Registrasi ditolak: tidak ditemukan, peran salah, petugas, sudah aktif, email kosong/invalid, format NISN salah | `RegistrationTest` | ✅ |
| TC-4.07 | Token salah, kedaluwarsa (> 60 menit), dan dipakai ulang tidak mengaktifkan | `AccountActivationTest` | ✅ |
| TC-4.08 | Kirim ulang < 60 detik ditahan; SMTP gagal → pesan, bukan 500 | `RegistrationTest` | ✅ |
| TC-4.09 | PJ mengubah email akun aktif; route kirim kode/aktifkan sudah tidak ada | `AccountManagementTest` | ✅ |

### 8.5 SM-5 dan SM-6

| TC | Kasus | Tes yang ada | Status |
| --- | --- | --- | --- |
| TC-5.01 | Login per peran mengarah ke beranda yang benar | `AuthenticationTest` | ✅ |
| TC-5.02 | Logout pengirim dan admin | `AuthenticationTest`, `LayoutsAndComponentsTest` | ✅ |
| TC-5.03 | Matriks halaman × peran (semua route `admin.*` dan `pengirim.*`) | tersebar di banyak tes | ⚠️ belum satu matriks lengkap |
| TC-6.01 | Lampiran: pemilik & admin 200, tanpa tanda tangan / kedaluwarsa / bukan pemilik 403 | `AttachmentAccessTest` | ✅ |

### 8.6 Skenario end-to-end

File: `tests/Feature/EndToEnd/AspirationJourneyTest.php`. Semua langkah lewat request HTTP sungguhan. Waktu dikunci per langkah dengan `travelTo` (WIB), dan layanan IndoBERT dipalsukan dengan `Http::fake` sesuai kontrak.

| ID | Cerita | Jalur state | Yang diperiksa di akhir |
| --- | --- | --- | --- |
| **E2E-01** | Akun baru dengan email salah ketik sampai aspirasi pertama | A0→A1 (form)→(login ditolak)→registrasi (ke email salah)→PJ ubah email→registrasi ulang→A3→login→S0→S1 | kirim ulang < 60 detik ditahan, tautan ke email lama tidak bisa mengaktifkan, tautan baru → aktif (`activated_by` = null), akun aktif tidak bisa registrasi lagi, beranda PJ: "1 dari 1 akun aktif", "1 masuk hari ini", tiket tampil di Aspirasi terbaru |
| **E2E-02** | Keluhan siswa sampai selesai tepat waktu | S0→S1 (L2+L3)→S2→S3→S4→S5 | label IndoBERT otomatis, header API key, nama pengirim **tidak** dikirim ke layanan, koreksi kategori saat diteruskan, `sla_due_at` = +3 hari kerja (Jumat), 7 log, siswa melihat bukti dan membukanya lewat signed URL, dashboard PJ & KS: KPI-01/03/05/08/09/10/11/13 sesuai, nama pengirim tidak tampil (WV-14) |
| **E2E-03** | Keluhan orang tua ditolak | S0→S1→S2→(tolak gagal validasi)→S7 | catatan < 10 karakter ditolak dan status tetap, surat PDF tersimpan, tiket final menolak tindak lanjut, ortu membaca alasan resmi, KPI-12 dan corong KPI-10 |
| **E2E-04** | Apresiasi dari guru | S0→S1→S6 | label positif, tanpa diteruskan & tanpa SLA, KS tidak bisa memutuskan, guru melihat "Apresiasi diterima", apresiasi tidak dihitung di KPI-11/13 dan backlog |
| **E2E-05** | Layanan IndoBERT mati | S0→S1 (N0) → L1 (N2)→S2 | aspirasi tetap tersimpan meski layanan 503, KPI-05 "belum terklasifikasi" = 1, PJ melabeli manual, label model tetap kosong, dashboard memakai label PJ |
| **E2E-06** | Penanganan lewat SLA | S2→S3 (Q1)→S4→(Q2)→(Q3)→S5 (Q5) | batas SLA Kamis 11.00, Rabu = Mendekati SLA, Senin = Lewat SLA di dashboard & antrean, kolom Tanggal masuk (WIB) di antrean, beranda PJ & KS: tiket di "Prioritas lewat SLA", KPI-11 tidak memenuhi target |
| **E2E-07** | Pagar keamanan | S0→S1→S2 dengan upaya akses ilegal di setiap langkah | riwayat & lampiran milik orang lain 403, pengirim ke area admin 403, KS ke aksi PJ 403, PJ ke aksi KS 403, KS & pengirim ke Manajemen akun (lihat, tambah, impor, template, ubah email) 403, PJ ubah email akun petugas 404, tamu diarahkan ke login, registrasi dengan peran tidak cocok ditolak tanpa mengirim email |
| **E2E-08** | Impor massal dari template Excel | A0→A1 (CSV)→registrasi→A3 untuk siswa, ortu, dan guru | template berisi header yang dibaca importer, berkas titik koma + BOM, nol depan NISN dipulihkan, NIP E+ dan email kembar dilaporkan per baris sementara 3 baris lain diimpor, impor ulang tidak menggandakan akun, siswa & ortu satu NISN mendapat tautan ke email masing-masing, NISN siswa sebagai guru ditolak, ortu tidak melihat riwayat anaknya, beranda PJ "3 dari 3 akun aktif" |

Catatan E2E-05: di tes, antrean berjalan **sinkron**, sehingga kegagalan job muncul sebagai exception di request yang sama (ditangkap di tes). Yang dibuktikan adalah aspirasi sudah tersimpan sebelum pelabelan dicoba. Perilaku retry 3× dan `failed()` dibuktikan terpisah di `ClassifySentimentTest`/`IndoBertClassifierTest`. Dengan `queue:work` di produksi, siswa tidak melihat error sama sekali.


### 8.7 Skenario end-to-end semua state sah (happy path)

File: `tests/Feature/EndToEnd/ValidStateJourneyTest.php`. Skenario ini **hanya berisi langkah yang sah**: tidak ada percobaan error, input salah, atau akses ilegal (semua itu ada di 8.6 dan `AspirationTransitionMatrixTest`). Tujuannya membuktikan bahwa setiap state dan transisi sah di SM-1 sampai SM-6 bisa dilewati lewat request HTTP sungguhan, dengan peran yang benar dan urutan yang wajar. Pengaturannya sama dengan 8.6: `travelTo` per langkah (WIB) dan IndoBERT dipalsukan dengan `Http::fake`.

| ID | Cerita | Jalur state | Langkah utama (aktor) | Hasil yang diharapkan |
| --- | --- | --- | --- | --- |
| **VS-01** | Akun siswa, orang tua, dan guru sampai aktif | A0 →(U1a, U1b)→ A1 → A1 (ubah email) → registrasi → A3 →(U5)→ A3 · G→AP→G · G→P→G | PJ login, tambah siswa lewat form, unduh template, impor ortu + guru dari CSV, ubah email ortu, logout. Ketiga pengguna registrasi, buka tautan, atur sandi, login, logout. Siswa lupa sandi lalu atur ulang. | 3 akun `belum_aktif` lalu `aktif` (`activated_by` = null), impor tanpa baris salah, tautan ortu ke email baru, login mengarah ke beranda pengirim, `activated_at` tidak berubah setelah reset, beranda PJ "0 dari 3" → "3 dari 3 akun aktif" |
| **VS-02** | Keluhan siswa melewati seluruh siklus | S0→S1→S2→S3→S4→S4→S5 · N0→N1→N2→N2 · Q0→Q1→Q2→Q4 · SM-6 L1 · G→AP, G→AK | Siswa kirim dengan foto (antrean belum jalan), worker melabeli, PJ cek ulang (koreksi sentimen, kategori, prioritas), teruskan, naikkan prioritas & koreksi sentimen lagi di S2, KS setujui, PJ tindak lanjut 2×, PJ selesaikan dengan bukti, siswa membuka bukti | KPI-05 "belum terklasifikasi" 1 → 0, label asli `netral` tetap dan label PJ `negatif` dipakai dashboard, SLA Tinggi jatuh Jumat 09.00, status SLA `ok` → `warning` → `on_time`, label di riwayat pengirim Diterima → Disetujui → Sedang Diproses → Selesai Dieksekusi, lampiran bisa dibuka pemilik & PJ, KPI-11 & KPI-13 terpenuhi |
| **VS-03** | Usulan orang tua ditolak dengan penjelasan | S0→S1→S2→S7 · Q0 (tanpa SLA) | Ortu kirim, PJ teruskan (Rendah), KS tolak dengan alasan, catatan, dan surat PDF, ortu membaca dan membuka surat | `sla_due_at` = null, status SLA `none`, `decided_by` = KS, alasan dan catatan tampil di riwayat, KPI-12 = 1 |
| **VS-04** | Pujian guru dicatat sebagai apresiasi | S0→S1→S6 | Guru kirim pujian, IndoBERT positif, PJ catat apresiasi dengan balasan | `is_appreciation`, tanpa diteruskan & tanpa SLA, `decided_by` = PJ, guru melihat "Apresiasi diterima" dan balasan, tidak dihitung KPI-11/13 |
| **VS-05** | Aksi massal di antrean | S1/S2 →(L5)→ sama · S1 →(apresiasi massal)→ S6 | Dua pujian dan satu keluhan (sudah diteruskan). PJ ubah prioritas massal ketiganya, lalu apresiasi massal kedua pujian | ketiganya Rendah dan tetap `pending`, kedua pujian jadi S6, keluhan tetap S2 |
| **VS-06** | Penanganan melewati batas SLA | S2→S3→S4→S5 · Q1→Q2→Q3→Q5 | KS setujui Senin 11.00 (Tinggi), PJ tindak lanjut, waktu berjalan sampai Senin berikutnya, PJ selesaikan | batas Kamis 11.00, `ok` → `warning` (Rabu) → `overdue` (Senin, tampil di beranda "Prioritas lewat SLA" & antrean) → `late`, KPI-11 tepat waktu = 0 |

**Peta cakupan state dan transisi sah**

| Mesin | State / transisi sah | Skenario |
| --- | --- | --- |
| SM-1 | S0, S1, S2, S3, S4, S5 | VS-02, VS-06 |
| SM-1 | S6 (satuan / massal) | VS-04 / VS-05 |
| SM-1 | S7 | VS-03 |
| SM-1 | T1, T2, T4, T6, T7 | VS-02, VS-06 |
| SM-1 | T3 | VS-04, VS-05 |
| SM-1 | T5 | VS-03 |
| SM-1 | L1, L2, L3 di S1 · L1, L3 di S2 · L4 | VS-02 |
| SM-1 | L5 | VS-05 |
| SM-2 | N0 → N1 (C1), N1 → N2 (C4), N2 → N2 (C5) | VS-02 |
| SM-3 | Q0, Q1, Q2, Q4 | VS-02 |
| SM-3 | Q3, Q5 | VS-06 |
| SM-3 | Q0 → tanpa SLA (tolak / apresiasi) | VS-03, VS-04 |
| SM-4 | A0 → A1 (U1a form, U1b CSV), ubah email, kirim tautan, U2, U5 | VS-01 |
| SM-5 | G→P, G→AP, G→AK, P→G, AP→G | VS-01, VS-02 |
| SM-6 | L1 signed URL valid (pemilik & admin) | VS-02, VS-03 |

Tidak termasuk di sini karena merupakan jalur gagal (sudah ada di 8.6 dan tes unit): C2/C3/N3 (layanan IndoBERT menolak atau mati), SM-6 L0/L2 (tanpa tanda tangan, kedaluwarsa), dan semua sel ✗ di matriks 2.3/2.4.

---

## 9. Temuan dari eksplorasi

| ID | Temuan | Dampak | Saran |
| --- | --- | --- | --- |
| **F-1** | `AspirationStatus::allowedNext()` tidak memuat `pending → resolved`, padahal jalur apresiasi (T3, D-18 FINAL) melakukannya. `AcknowledgeAppreciation` mengecek `status === Pending` langsung, bukan `canTransitionTo()`. | Enum tidak lagi jadi sumber kebenaran mesin status (aturan emas PORTAL.md no. 4). Kode lain yang memakai `canTransitionTo()` bisa salah menganggap jalur ini mustahil. | Tambahkan `Resolved` ke `allowedNext()` untuk `Pending`, dengan guard tambahan di action; atau dokumentasikan jalur ini sebagai pengecualian di `domain.md`. |
| **F-2** | KPI-10 menghitung apresiasi (S6) di tahap corong "Disetujui KS" dan "Diproses", padahal KS tidak pernah menyetujuinya. KPI-11 & KPI-13 sudah mengecualikan apresiasi. | Corong penyelesaian sedikit menyesatkan bila apresiasi banyak. | Keputusan tim: keluarkan apresiasi dari corong, atau tampilkan sebagai cabang tersendiri. |
| **F-3** | Aksi massal `POST /admin/antrean/aksi-massal` tidak memakai Gate. KS mendapat pesan sukses "0 aspirasi berhasil diperbarui" alih-alih 403, dan tiket yang tidak memenuhi guard dilewati tanpa pemberitahuan. | Membingungkan pengguna, tidak merusak data. | `Gate::authorize` khusus PJ dan laporkan jumlah yang dilewati. |
| **F-4** | `ClassifySentiment` tidak memeriksa status. Job yang tertunda (mis. layanan mati, lalu retry 10 menit) dapat menimpa `sentiment` setelah tiket sudah diproses atau menjadi apresiasi. | Label asli berubah setelah keputusan dibuat. Label efektif aman bila PJ sudah mengoreksi. | Lewati pelabelan bila `sentiment` sudah terisi atau status bukan `pending`. |
| **F-5** | Transisi tidak memakai penguncian baris (`lockForUpdate`). Dua request bersamaan pada S1 (teruskan dan apresiasi) bisa sama-sama lolos guard. | Jarang terjadi (satu PJ), tetapi status akhir bisa tidak konsisten. | Kunci baris di dalam transaksi tiap action. |
| **F-6** | `ApproveAspiration` dan `SubmitAspiration` memakai `now()` dengan `APP_TIMEZONE=UTC` (sudah diketahui). | `created_at` dan `sla_due_at` tergeser 7 jam terhadap WIB. | `APP_TIMEZONE=Asia/Jakarta` (keputusan tim). Tes `KpiConsistencyTest` akan aktif otomatis. |
| **F-7** | `SetPriority` dan `CorrectCategory` masih boleh di S2 (sudah diteruskan, menunggu KS). | Sesuai kode dan PRD ("cek ulang"), tetapi KS bisa memutuskan berdasarkan data yang baru berubah. | Konfirmasi ke tim apakah perubahan setelah diteruskan diizinkan. |
| **F-8** | ~~U4 (`belum_aktif → aktif` langsung oleh PJ)~~ | Selesai 2026-12-18: aktivasi oleh PJ dihapus, aktif hanya lewat tautan email (D-11 revisi). | – |
| **F-9** | Petugas (PJ/KS) yang membuka `/` mendapat halaman 403, padahal berandanya `/admin`. Ditemukan saat uji manual 2026-12-18 (sesi PJ lama masih tersimpan di browser). | Tidak ada celah keamanan, tetapi membingungkan pengguna. | Arahkan petugas dari `/` ke `/admin` (keputusan tim). |

---

## 10. Cara menjalankan

```bash
php artisan test --filter=AspirationTransitionMatrixTest   # matriks SM-1 (99 kasus)
php artisan test tests/Feature/StateMachine
php artisan test tests/Feature/EndToEnd/ValidStateJourneyTest.php   # happy path semua state sah (VS-01..06)
php artisan test                                            # seluruh suite
```
