# **Product Requirement Document (PRD): Portal Aspirasi SMK IT Baitul Aziz**

**Versi Dokumen:** 2.3 (KPI diperbarui menjadi 13 KPI; Diselaraskan dengan SOP Pengelolaan Aspirasi SMK IT Baitul Aziz & Diagram Arsitektur Informasi / *User Flow*)  
**Instansi:** SMK IT Baitul Aziz  
**Fokus Utama:** Aspirasi terkait Kegiatan Belajar Mengajar (KBM), sarana prasarana pembelajaran, serta layanan pendukung sekolah  
**Platform:** Responsive Web Application (*Mobile-First* untuk POV Pengirim, *Desktop-Optimized* untuk POV Admin)  
**Target Pengguna:** POV Pengirim (**Siswa, Orang Tua Siswa, Guru**) dan POV Admin (**Unit Penanggung Jawab [PJ] & Kepala Sekolah [KS]**)  

---

# **1. Ringkasan Eksekutif**

Portal Aspirasi SMK IT Baitul Aziz adalah aplikasi web terintegrasi yang menjadi implementasi teknis dari **Standar Operasional Prosedur (SOP) Pengelolaan Aspirasi SMK IT Baitul Aziz** dan rancangan arsitektur antarmuka dua sudut pandang (**POV Pengirim** dan **POV Admin**). Platform ini mendigitalisasi keseluruhan alur pengelolaan aspirasi — mulai dari pendataan/impor email dan pengiriman kode aktivasi oleh Unit Penanggung Jawab (`PJ`), aktivasi akun (*reset password*) & *login* menggunakan kode akun/NIP, pengajuan memo aspirasi cepat (*mobile-first*), pemrosesan analisis sentimen & prioritas otomatis, pengecekan ulang/koreksi label sentimen & penetapan prioritas oleh `PJ`, validasi persetujuan (*Setujui*) atau penolakan wajib alasan (*Tolak + alasan*) oleh Kepala Sekolah (`KS`), eksekusi tindak lanjut beserta unggah bukti penyelesaian oleh `PJ`, hingga pemantauan **Dashboard KPI Evaluasi** (13 KPI dalam 4 kelompok berbasis CIPO & siklus PDCA) dan ekspor laporan **PDF / CSV**.

---

# **2. Latar Belakang & Masalah**

* **Ketiadaan Saluran Terpusat:** Penyampaian aspirasi terkait KBM di SMK IT Baitul Aziz sebelumnya berlangsung secara lisan atau percakapan informal sehingga tidak terdokumentasi terpusat.
* **Risiko *Lost / Untracked Feedback*:** Keluhan sulit ditelusuri karena belum memiliki kode tiket, penetapan prioritas, maupun pemantauan batas waktu layanan (SLA).
* **Kurangnya Transparansi Status:** Siswa, orang tua siswa, dan guru tidak memiliki visibilitas mengenai status aspirasinya (*Menunggu, Diproses, Selesai,* atau *Ditolak* beserta alasannya).
* **Tindak Lanjut Tanpa Bukti Fisik:** Belum adanya kewajiban unggah bukti fisik penyelesaian membuat akuntabilitas tindak lanjut pihak sekolah sulit diverifikasi pengirim.
* **Evaluasi Mutu Belum Berbasis Data:** Pengelola dan Kepala Sekolah belum memiliki *dashboard* KPI terukur untuk memantau volume dan pola aspirasi, sentimen, *backlog*, rasio penyelesaian dan penolakan, ketercapaian SLA, serta penyelesaian berbukti dalam siklus PDCA.

---

# **3. Tujuan & Indikator Kinerja Utama (KPI)**

## **Tujuan Produk**
1. Menyediakan antarmuka *mobile-first* yang sangat ringkas bagi siswa, orang tua, dan guru untuk menuliskan memo kendala kelas/KBM serta memantau riwayat tiket dan bukti penyelesaiannya.
2. Menjamin setiap aspirasi tercatat terpusat dengan kode tiket, notifikasi penerimaan, dan analisis sentimen otomatis.
3. Mengoperasionalkan pembagian wewenang yang tegas antara **Unit Penanggung Jawab (`PJ`)** (manajemen akun, cek ulang & koreksi sentimen, penetapan prioritas, penerusan ke Kepsek, eksekusi tindak lanjut, unggah bukti) dan **Kepala Sekolah (`KS`)** (validasi persetujuan/penolakan wajib alasan, serta pengaturan kategori, kebijakan SLA per prioritas, dan target KPI).
4. Menyediakan **Dashboard KPI Evaluasi** terintegrasi (13 KPI dalam 4 kelompok berbasis CIPO & PDCA) lengkap dengan filter interaktif, pelacakan *backlog* tertua, serta ekspor laporan **PDF / CSV**.

## **Indikator Kinerja Utama (KPI Dashboard Evaluasi)**

*Dashboard* memuat **13 KPI** yang dikelompokkan ke dalam **4 kelompok**: Aspirasi masuk, Sentimen, Penanganan, dan Hasil penanganan. Setiap KPI dipetakan ke dimensi **CIPO** (*Context–Input–Process–Output*) dan tahap siklus **PDCA**.

| Kode | Nama KPI | Definisi dan Rumus | CIPO | PDCA | Visualisasi & Aksi pada *Dashboard* (Selaras SOP Tabel 7.4) |
| :---: | :--- | :--- | :---: | :---: | :--- |
| | **A. Aspirasi masuk** | | | | |
| **KPI-01** | **Total aspirasi masuk** | Jumlah aspirasi yang dikirim pada periode terpilih. | *Input* | *Plan* | Kartu angka vs target. |
| **KPI-02** | **Tren aspirasi masuk** | Jumlah aspirasi per jam, hari, minggu, atau bulan sesuai periode terpilih, ditambah garis rata-rata bergerak. | *Input* | *Plan* | Grafik batang dan garis rata-rata bergerak. |
| **KPI-03** | **Aspirasi per kategori** | Jumlah dan persentase aspirasi pada setiap kategori. | *Input* | *Plan* | Grafik donat per kategori (**interaktif: klik kategori untuk menyaring seluruh *dashboard***). |
| **KPI-04** | **Pola waktu pengiriman** | Jumlah aspirasi menurut hari dan jam pengiriman. | *Input* | *Do* | *Heatmap* (hari × jam). |
| | **B. Sentimen** | | | | |
| **KPI-05** | **Jumlah sentimen** | Jumlah dan persentase aspirasi berlabel Positif, Netral, dan Negatif. | *Context* | *Check* | Tiga kartu angka dan grafik donat. |
| **KPI-06** | **Tren sentimen negatif** | Jumlah aspirasi berlabel Negatif per satuan waktu sesuai periode terpilih. | *Context* | *Act* | Grafik area. |
| | **C. Penanganan** | | | | |
| **KPI-07** | **Menunggu verifikasi** | Jumlah aspirasi Diterima (`Pending`) yang belum diputuskan beserta rata-rata hari tunggunya, dan rata-rata waktu respons awal kirim → keputusan KS. | *Process* | *Do* | Kartu angka + rata-rata hari tunggu & respons awal vs target (*SOP: maks. $3 \times 24$ jam kerja*). |
| **KPI-08** | **Sebaran prioritas** | Jumlah dan persentase aspirasi prioritas Tinggi, Sedang, dan Rendah. | *Process* | *Do* | Grafik donat per prioritas. |
| **KPI-09** | **Backlog** | Jumlah aspirasi yang belum ditutup dengan bukti atau alasan (`Pending` + `Approved` + `In Progress`), per kategori. | *Process* | *Do / Act* | Kartu angka, grafik batang bertumpuk per kategori, dan daftar *Backlog tertua* (**interaktif: klik baris langsung membuka halaman `Detail aspirasi`**). |
| | **D. Hasil penanganan** | | | | |
| **KPI-10** | **Rasio penyelesaian** | Aspirasi Selesai ÷ aspirasi masuk × 100%, ditampilkan per tahap status: masuk, divalidasi, diproses, selesai. | *Output* | *Check* | Kartu persentase + grafik corong (*funnel*) per tahap status. |
| **KPI-11** | **Ketercapaian SLA (per kategori dan keseluruhan)** | Aspirasi Selesai dalam batas SLA ÷ seluruh aspirasi Selesai × 100%, dihitung untuk keseluruhan dan untuk setiap kategori, beserta daftar aspirasi yang memenuhi dan tidak memenuhi SLA. | *Output* | *Check / Act* | *Gauge*, grafik batang per kategori dengan garis target **85%**, dan tabel SLA / daftar tidak tepat SLA. |
| **KPI-12** | **Rasio penolakan** | Aspirasi Ditolak ÷ aspirasi masuk × 100%, beserta jumlah per alasan penolakan (5 alasan resmi Tabel 4.2 SOP). | *Output* | *Check* | Kartu angka/persentase dan grafik batang per alasan penolakan. |
| **KPI-13** | **Selesai berbukti** | Aspirasi Selesai yang memiliki bukti penyelesaian ÷ seluruh aspirasi Selesai × 100%. | *Output* | *Act* | Grafik donat, target **95%**. |

**Pemetaan status pada rumus KPI:** `Diterima` / `Menunggu Verifikasi` = status sistem `Pending`; `Sedang Ditindaklanjuti` = `Approved` + `In Progress`; `Selesai` = `Resolved`; `Ditolak` = `Rejected` (lihat Bab 6).
*(Catatan Penyelarasan Dokumen: SOP terbaru Bab 7.4 Tabel 7.4 sudah memuat seluruh 13 KPI Dashboard secara seragam dengan PRD v2.3, termasuk target KPI-07 maks. $3 \times 24$ jam kerja, KPI-11 $\ge 85\%$, dan KPI-13 $\ge 95\%$. Target Adopsi Pengguna $\ge 75\%$ pada Tabel 7.3 SOP dipantau melalui kartu `Tingkat aktivasi` di `Manajemen akun`, sedangkan Skor Kepuasan Pengirim $\ge 4{,}0/5{,}0$ masih berstatus terbuka karena cara pengukurannya ditetapkan bersama sekolah. Seluruh angka target dapat dikonfigurasi melalui menu **Pengaturan $\rightarrow$ Target KPI (`KS`)**.)*

---

# **4. Peran, Skema Akun, & Hak Akses (Mengacu SOP Bab 3 & Diagram)**

| Sudut Pandang (POV) | Peran (*Role*) | Skema `Username` | Hak Akses & Tanggung Jawab Utama |
| :--- | :--- | :--- | :--- |
| **POV Pengirim** | **Siswa** | `001` + NISN | Aktivasi akun (*reset password*) & *login*, mengakses *Homepage* (*Aspirasi Saya*), mengisi *Form aspirasi* (6 kategori siswa) + bukti fisik opsional (maks. 3 MB), memantau *Riwayat aspirasi* & *Detail riwayat* (kode tiket, status, alasan penolakan, bukti penyelesaian). |
| **POV Pengirim** | **Orang Tua Siswa** | `002` + NISN Siswa | Aktivasi akun (*reset password*) & *login*, mengakses *Homepage*, mengisi *Form aspirasi* (4 kategori orang tua) + bukti fisik opsional (maks. 3 MB), memantau *Riwayat aspirasi* & *Detail riwayat*. |
| **POV Pengirim** | **Guru** | NIP | Aktivasi akun (*reset password*) & *login*, mengakses *Homepage*, mengisi *Form aspirasi* (2 kategori guru) + bukti fisik opsional (maks. 3 MB), memantau *Riwayat aspirasi* & *Detail riwayat*. |
| **POV Admin** | **Unit Penanggung Jawab (`PJ`)** | Kredensial Admin / NIP Khusus | Mengelola **Manajemen akun** (daftar pengguna, tambah/impor email, kirim kode aktivasi, pantau status aktivasi), memantau *Beranda admin* & *Antrean aspirasi*, melakukan **koreksi label sentimen**, **penetapan prioritas**, **teruskan ke Kepsek**, mencatat **catatan tindak lanjut**, **unggah bukti & selesai** (maks. 3 MB), serta memantau **Dashboard KPI evaluasi**. |
| **POV Admin** | **Kepala Sekolah (`KS`)** | Kredensial Kepsek / NIP Khusus | Memantau *Beranda admin* (`Menunggu validasi`) & *Antrean aspirasi*, menetapkan keputusan **Setujui** atau **Tolak + alasan** pada *Detail aspirasi*, memantau **Dashboard KPI evaluasi** & ekspor PDF/CSV, serta mengelola menu **Pengaturan** (*Kategori aspirasi, Kebijakan SLA per prioritas, Target KPI*). |

---

# **5. Pembagian Kategori Formulir Dinamis (*Role-Based Dynamic Form* — Mengacu SOP 4.1)**

Pilihan pada kolom `Jenis kategori kendala` di halaman `Form aspirasi` disaring secara otomatis berdasarkan kode peran pengguna (dan dapat dikelola oleh `KS` pada menu **Pengaturan $\rightarrow$ Kategori aspirasi**):

| Profil Pengirim Aspirasi | Pilihan Kategori Aspirasi pada Formulir |
| :--- | :--- |
| **Siswa (`001 + NISN`)** | 1. Akademik dan Pembelajaran<br>2. Fasilitas dan Infrastruktur<br>3. Kesiswaan dan Kedisiplinan<br>4. Lingkungan dan Kebersihan<br>5. Keamanan dan Kenyamanan<br>6. Pelayanan dan Informasi Sekolah |
| **Orang Tua Siswa (`002 + NISN`)** | 1. Akademik dan Pembelajaran<br>2. Fasilitas dan Infrastruktur<br>3. Keamanan dan Kenyamanan<br>4. Pelayanan dan Informasi Sekolah |
| **Guru (`NIP`)** | 1. Akademik dan Pembelajaran<br>2. Fasilitas dan Infrastruktur |

---

# **6. Standar Status Tiket & Alur Proses Bisnis (Mengacu SOP Bab 5–7 & Diagram)**

## **A. Standar 5 Status Tiket (SOP 7.1) & Pemetaan Filter Pengirim (Diagram)**

| Status Sistem (SOP) | Label Operasional (SOP) | Grup Filter di POV Pengirim (Diagram) | Makna Operasional dan Aksi Pemicu |
| :--- | :--- | :---: | :--- |
| **`Pending`** | **Diterima** | `Menunggu` | Aspirasi masuk ke *Antrean aspirasi*, sentimen otomatis terproses; menunggu cek ulang/koreksi sentimen & penetapan prioritas oleh `PJ` (`Teruskan ke Kepsek`) serta validasi `KS`. |
| **`Approved`** | **Disetujui** | `Diproses` | Divalidasi layak oleh `KS` melalui tombol **`Setujui`**. |
| **`Rejected`** | **Ditolak** | `Selesai` / Riwayat Ditolak | Dinyatakan tidak layak oleh `KS` melalui tombol **`Tolak + alasan`** (wajib catatan alasan resmi); proses dihentikan dan alasan tampil pada `Detail riwayat` pengirim. |
| **`In Progress`** | **Sedang Diproses** | `Diproses` | `PJ` mengeksekusi solusi di lapangan, mengisi **`Catatan tindak lanjut`**, dan dipantau berdasarkan kebijakan SLA per prioritas (*mendekati / lewat SLA*). |
| **`Resolved`** | **Selesai Dieksekusi** | `Selesai` | `PJ` menekan **`Unggah bukti & selesai`** (wajib foto/dokumen maks. 3 MB); status, catatan, dan bukti tampil transparan pada `Detail riwayat` pengirim. |

## **B. Diagram Transisi Status Tiket (*State Machine*)**

```mermaid
stateDiagram-v2
    [*] --> Pending : Pengirim klik "Kirim aspirasi" (Auto-Sentiment berjalan -> masuk Antrean)
    Pending --> Pending : PJ koreksi label sentimen, tetapkan prioritas, & klik "Teruskan ke Kepsek" (<= 1x24 jam)
    Pending --> Rejected : KS klik "Tolak + alasan" (<= 2x24 jam; wajib isi alasan resmi)
    Pending --> Approved : KS klik "Setujui" (<= 2x24 jam; total First Response <= 3x24 jam)
    Approved --> In_Progress : PJ isi "Catatan tindak lanjut" & eksekusi lapangan (SLA per prioritas aktif)
    In_Progress --> Resolved : PJ klik "Unggah bukti & selesai" (wajib bukti fisik maks. 3 MB)
    Rejected --> [*]
    Resolved --> [*]
```

---

# **7. Rincian Arsitektur Halaman & Fitur Produk (Selaras 100% dengan Diagram & SOP)**

### **A. Gerbang Autentikasi (`Login` & `Reset password`)**
1. **Halaman `Login`:**
   * Input `Username (kode akun / NIP)` dan `Password`.
   * Tombol `Lupa password?` $\rightarrow$ mengarahkan ke halaman `Reset password`.
   * Tombol `Login` $\rightarrow$ memvalidasi kredensial dan mengarahkan otomatis sesuai peran (`peran Pengirim` $\rightarrow$ `Homepage`; `peran Unit PJ / Kepsek` $\rightarrow$ `Beranda admin`).
2. **Halaman `Reset password` (Aktivasi Akun & Pemulihan Sandi):**
   * Input `Kata sandi baru` (digunakan saat aktivasi akun pertama dari instruksi email maupun saat lupa sandi).
   * Tombol `Login ulang` $\rightarrow$ mengarahkan kembali ke halaman `Login`.

---

### **B. POV Pengirim — Siswa, Orang Tua, Guru (*Mobile-First*)**
1. **Halaman `Homepage`:**
   * **Header:** Judul `"Aspirasi Saya"`, identitas pengguna (`Nama, kelas, kode akun`), tombol `Search`, dan tombol `Notifikasi`.
   * **Blok `Memo kendala kelas`:**
     * Label jaminan layanan **`"Respon 3×24 jam"`**.
     * Panduan pengisian cepat berupa template **`"Mau ..., tapi ... bikin terganggu"`**.
     * Area interaksi *Ketuk untuk menulis memo* dan tombol **`Buka Form`** yang langsung membuka `Form aspirasi` dengan **fokus kursor otomatis diarahkan ke kolom `Catatan keluhan (memo)`**.
   * **Blok `Riwayat kendala`:**
     * Tombol `Lihat Semua (N)` $\rightarrow$ membuka halaman `Riwayat aspirasi`.
     * Filter cepat: `Semua · Selesai · Diproses · Menunggu`.
     * Daftar `Kartu riwayat` (menampilkan `Tanggal, judul, kode tiket, lokasi, status`) — mengetuk salah satu kartu langsung membuka `Detail riwayat`.
   * **Navigasi bawah (*Bottom Navigation Bar*):** `Beranda`, `Tambah (+)` (ke `Form aspirasi`), dan `Riwayat` (ke `Riwayat aspirasi`).
2. **Halaman `Form aspirasi`:**
   * Teks otomatis `Identitas user`.
   * Pilihan `Jenis kategori kendala` (tersaring otomatis sesuai peran Siswa/Ortu/Guru pada Bab 5).
   * Input utama `Catatan keluhan (memo)` dengan **fokus otomatis (*auto-focus*)** (validasi batas karakter minimal & filter kata tidak pantas).
   * Input `Bukti fisik (opsional)` (format JPG, PNG, PDF; maksimal **3 MB**).
   * Tombol **`Kirim aspirasi`** $\rightarrow$ menyimpan tiket berstatus `Pending`, memicu notifikasi terima & analisis sentimen otomatis, lalu mengalirkan tiket ke **`Antrean aspirasi`** pada POV Admin.
3. **Halaman `Riwayat aspirasi`:**
   * Filter status (`Semua · Selesai · Diproses · Menunggu`) dan `Daftar kartu riwayat` yang terhubung ke `Detail riwayat`.
4. **Sub-halaman `Detail riwayat`:**
   * Menampilkan `Kode tiket`, `Status`, `Riwayat proses` (*timeline*), `Detail aspirasi`, serta umpan balik dari admin (**alasan penolakan resmi** bila ditolak atau **catatan tindak lanjut & foto bukti penyelesaian** bila selesai).

---

### **C. POV Admin — Unit Penanggung Jawab (`PJ`) & Kepala Sekolah (`KS`)**
1. **Halaman `Beranda admin`:**
   * **Header:** `Nama & peran petugas`, tombol `Notifikasi`, dan tombol `Logout`.
   * **Blok `Ringkasan tugas`:**
     * Counter `Menunggu cek ulang` (**khusus `PJ`**).
     * Counter `Menunggu validasi` (**khusus `KS`**).
     * Counter `Mendekati / lewat SLA` (*aging alert*).
     * Tombol `Lihat antrean` $\rightarrow$ membuka halaman `Antrean aspirasi`.
   * **Menu navigasi:** `Antrean aspirasi`, `Dashboard evaluasi`, `Manajemen akun` (**`PJ`**), dan `Pengaturan` (**`KS`**).
2. **Halaman `Antrean aspirasi`:**
   * Input `Search ID / kata kunci` dan `Filter: status · kategori · prioritas`.
   * `Tabel antrean` dengan kolom utama: **`sentimen`**, **`prioritas`**, dan **`sisa SLA`**.
   * Mengetuk `Baris aspirasi` membuka sub-halaman `Detail aspirasi`.
3. **Sub-halaman `Detail aspirasi`:**
   * Menampilkan `Isi, lampiran, kategori` serta `Riwayat proses` (*audit trail*).
   * **Aksi Tahap Cek Ulang (`PJ`):**
     * Input `Koreksi label sentimen` (`PJ`) — memverifikasi atau memperbaiki label hasil analisis sentimen otomatis.
     * Input `Tetapkan prioritas` (`PJ`) — menetapkan tingkat urgensi/prioritas (yang menentukan batas SLA sesuai kebijakan).
     * Tombol **`Teruskan ke Kepsek`** (`PJ`).
   * **Aksi Tahap Validasi Kelayakan (`KS`):**
     * Tombol **`Setujui`** (`KS`) $\rightarrow$ mengubah status menjadi `Approved`.
     * Tombol **`Tolak + alasan`** (`KS`) $\rightarrow$ wajib menginput/mengunggah alasan penolakan resmi, mengubah status menjadi `Rejected`, dan menampilkannya ke `Detail riwayat` pengirim.
   * **Aksi Tahap Eksekusi & Penyelesaian (`PJ`):**
     * Input `Catatan tindak lanjut` (`PJ`) $\rightarrow$ mencatat progres penanganan lapangan (`In Progress`).
     * Tombol **`Unggah bukti & selesai`** (`PJ`) $\rightarrow$ mewajibkan unggahan berkas bukti fisik eksekusi (maks. **3 MB**), mengubah status menjadi `Resolved`, dan menampilkan bukti ke `Detail riwayat` pengirim.
4. **Halaman `Dashboard KPI evaluasi` (`PJ` & `KS`):**
   * `Judul & periode data`, `Filter periode & kategori`, serta `Memo ringkas` eksekutif.
   * **`A. Aspirasi masuk`:** Kartu `KPI-01 Total aspirasi masuk`, grafik batang & garis rata-rata `KPI-02 Tren aspirasi masuk`, grafik donat interaktif **`KPI-03 Aspirasi per kategori`** (*klik kategori menyaring seluruh dashboard*), dan *heatmap* `KPI-04 Pola waktu pengiriman`.
   * **`B. Sentimen`:** Tiga kartu angka & grafik donat `KPI-05 Jumlah sentimen` dan grafik area `KPI-06 Tren sentimen negatif`.
   * **`C. Penanganan`:** Kartu `KPI-07 Menunggu verifikasi` (+ rata-rata hari tunggu & respons awal vs target 3 hari kerja), grafik donat `KPI-08 Sebaran prioritas`, serta kartu angka, batang bertumpuk per kategori, dan daftar interaktif **`KPI-09 Backlog`** / *Backlog tertua* (*klik item langsung membuka `Detail aspirasi`*).
   * **`D. Hasil penanganan`:** Grafik corong (*funnel*) `KPI-10 Rasio penyelesaian` (per tahap status), *gauge*, batang per kategori (target 85%), dan tabel SLA `KPI-11 Ketercapaian SLA`, kartu angka & batang per alasan `KPI-12 Rasio penolakan`, serta grafik donat `KPI-13 Selesai berbukti` (target 95%).
   * Tombol **`Ekspor PDF / CSV`** untuk pelaporan rapat evaluasi siklus PDCA.
5. **Halaman `Manajemen akun` (Khusus `PJ`):**
   * `Daftar pengguna` (terintegrasi data induk NISN/NIP).
   * Tombol **`Tambah / impor email`** untuk mendata email aktif siswa, orang tua, dan guru.
   * Tombol **`Kirim kode aktivasi`** untuk mengirimkan kode akun (`001+NISN`, `002+NISN`, `NIP`) dan instruksi *reset password* via email.
   * Tampilan indikator **`Status aktivasi akun`** (*Belum Aktif / Menunggu Aktivasi / Aktif*).
6. **Halaman `Pengaturan` (Khusus `KS`):**
   * Pengelolaan **`Kategori aspirasi`** (pengaturan daftar kategori dinamis per peran).
   * Pengelolaan **`Kebijakan SLA per prioritas`** (menentukan batas waktu penanganan berdasarkan tingkat prioritas yang ditetapkan `PJ`).
   * Pengelolaan **`Target KPI`** (menentukan angka target pada 13 KPI *Dashboard Evaluasi*).

---

# **8. Spesifikasi Teknis & Integrasi Data**

| Komponen | Teknologi / *Package* | Fungsi Utama |
| :--- | :--- | :--- |
| **Framework Web & Backend** | **Laravel 13** (PHP 8.3+) | Logika bisnis inti, proteksi CSRF/XSS/SQL Injection bawaan, *routing*, dan manajemen sesi. |
| **Antarmuka (*Frontend*)** | **Blade + Tailwind CSS (*Mobile-First*) + Alpine.js** | Tampilan responsif (*bottom nav* & *auto-focus memo* pada HP pengirim; tabel & *dashboard* pada desktop admin) serta ringan untuk *hosting* sekolah. |
| **Autentikasi & RBAC** | **Laravel Breeze (Blade)** & **Spatie Laravel-Permission** | Login berbasis `username` (`001+NISN`, `002+NISN`, `NIP`, Kredensial PJ & KS), *reset password* aktivasi email, dan pemisahan hak akses 5 peran (`Siswa, Ortu, Guru, PJ, KS`). |
| **Validasi & Kompresi Berkas** | **Intervention Image** | Validasi format (JPG/PNG/PDF), batas ukuran maksimal **3 MB**, dan kompresi foto di sisi *server*. |
| **Visualisasi & Ekspor** | **Chart.js**, **DomPDF** (PDF), & **Laravel Excel / CSV Stream** | Merender grafik interaktif *Dashboard KPI* (`KPI-01` s.d. `KPI-13`, filter klik kategori, *heatmap* pola waktu) serta tombol **Ekspor PDF / CSV**. |
| **Basis Data & Pengujian** | **MySQL** & **Laravel Dusk** | Penyimpanan data relasional serta otomatisasi pengujian *Black-Box Testing* sesuai ISO/IEC 25010:2023. |

---

# **9. Ruang Lingkup (*Scope*)**

## **In-Scope (MVP)**
* Gerbang `Login` & `Reset password` berbasis `username` (kode akun/NIP) dan kata sandi.
* Seluruh halaman **POV Pengirim** (`Homepage`, `Form aspirasi`, `Riwayat aspirasi`, `Detail riwayat`) untuk 3 peran pengirim (**Siswa, Orang Tua Siswa, Guru**) dengan kategori dinamis per peran dan lampiran maks. **3 MB**.
* Seluruh halaman **POV Admin** (`Beranda admin`, `Antrean aspirasi`, `Detail aspirasi`, `Dashboard KPI evaluasi`, `Manajemen akun [PJ]`, `Pengaturan [KS]`) untuk 2 peran internal (**Unit Penanggung Jawab & Kepala Sekolah**).
* Pemrosesan analisis sentimen otomatis + koreksi sentimen & penetapan prioritas oleh `PJ`, validasi persetujuan/penolakan wajib alasan oleh `KS`, kebijakan SLA per prioritas, dan kewajiban unggah bukti fisik maks. 3 MB sebelum `Resolved`.
* **Dashboard KPI Evaluasi** (13 KPI dalam 4 kelompok, grafik interaktif kategori, pelacakan *backlog* tertua ke `Detail aspirasi`, dan **Ekspor PDF / CSV**).

## **Out-of-Scope**
* Peran **Karyawan** sebagai pengirim aspirasi.
* Pengiriman aspirasi secara anonim (seluruh aspirasi terikat identitas akun terverifikasi).
* Aplikasi *mobile native* terpisah (Android APK / iOS); akses seluler menggunakan *Mobile Web Responsive*.

---

# **10. Kendala & Mitigasi**

| Identifikasi Kendala | Dampak Potensial | Strategi Mitigasi |
| :--- | :--- | :--- |
| **Keterbatasan Literasi Digital Sebagian Orang Tua** | Kesulitan saat aktivasi akun atau mengisi form aspirasi di HP. | Antarmuka *mobile-first* dengan template memo (`"Mau ..., tapi ... bikin terganggu"`), *auto-focus* kursor ke kolom keluhan, dan navigasi bawah 3 menu utama. |
| **Lonjakan Aspirasi Tidak Konstruktif / Spam** | Beban cek ulang `PJ` dan validasi `KS` membengkak. | Aktivasi akun terbatas pada data induk NISN/NIP (`Manajemen akun`), validasi batas karakter minimal, dan penyaringan kata tidak pantas. |
| **Penumpukan Tiket / *Backlog* Melewati SLA** | Penurunan kepatuhan SLA (`KPI-11`) dan kepercayaan warga sekolah. | Ringkasan counter `Mendekati / lewat SLA` di `Beranda admin`, kolom `sisa SLA` di `Antrean aspirasi`, kebijakan SLA per prioritas (`Pengaturan`), dan tautan cepat **`KPI-09 Backlog`** (*Backlog tertua*) langsung ke `Detail aspirasi`. |
| **Kapasitas Penyimpanan Foto Bukti di Server Sekolah** | Ruang penyimpanan cepat penuh dan pemuatan halaman melambat. | Pembatasan ukuran unggah maksimal **3 MB** (JPG/PNG/PDF) dan kompresi gambar di sisi *server* menggunakan **Intervention Image**. |
