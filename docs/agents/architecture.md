# Arsitektur & Struktur Folder

Stack: Laravel 13 · Blade + Tailwind CSS + Alpine.js · Laravel Breeze (Blade) · Spatie Laravel-Permission · Intervention Image · Chart.js · DomPDF · Laravel Excel · MySQL · Pest + Laravel Dusk.

## Pola lapisan

```
Route → Controller (tipis) → FormRequest (validasi) → Policy (hak akses)
      → Action (satu kasus bisnis) → Model/Eloquent → Event → Listener (notifikasi, log)
Dashboard → Query class (app/Queries/Kpi/*) → View/Chart.js
```

- **Controller** hanya: otorisasi, panggil Action/Query, kembalikan view/redirect. Maks. ±30 baris per method.
- **Action** = satu kalimat kerja bisnis, satu method `handle()`. Contoh: `SubmitAspiration`, `ForwardToPrincipal`, `ApproveAspiration`, `RejectAspiration`, `RecordFollowUp`, `ResolveWithEvidence`.
- **Query KPI** = satu kelas per KPI (`Kpi01TotalAspirations` … `Kpi13ResolvedWithEvidence`), semua menerima `KpiFilter` (periode + kategori).
- **Sentimen** lewat kontrak `App\Contracts\SentimentClassifier`. Implementasi bisa ditukar via config (`aspirasi.sentiment.driver`): `indobert` (HTTP ke layanan Python) atau `fake` (tes).

## Struktur folder target

```
app/
├── Actions/
│   ├── Account/            # ImportUserEmails, SendActivationCode, ActivateAccounts
│   └── Aspiration/         # SubmitAspiration, CorrectSentiment, CorrectCategory, SetPriority,
│                           # ForwardToPrincipal, ApproveAspiration, RejectAspiration,
│                           # RecordFollowUp, ResolveWithEvidence
├── Contracts/
│   └── SentimentClassifier.php
├── Enums/                  # AspirationStatus, Role, Priority, Sentiment, RejectionReason, ActivationStatus (SUDAH ADA)
├── Events/                 # AspirationSubmitted, AspirationStatusChanged
├── Http/
│   ├── Controllers/
│   │   ├── Auth/           # dari Breeze, login pakai username
│   │   ├── Pengirim/       # HomeController, AspirationController, HistoryController
│   │   └── Admin/          # DashboardController (beranda), QueueController,
│   │                       # AspirationReviewController, KpiDashboardController,
│   │                       # AccountController, SettingsController
│   ├── Controllers/AttachmentController.php  # unduh lampiran via signed URL
│   ├── Middleware/
│   └── Requests/           # StoreAspirationRequest, RejectAspirationRequest, ...
├── Jobs/                   # ClassifySentiment (queue)
├── Listeners/              # SendSubmissionNotification, LogStatusChange
├── Models/                 # User, Aspiration, Category, AspirationLog,
│                           # Attachment, SlaPolicy, KpiTarget
├── Policies/               # AspirationPolicy
├── Queries/Kpi/            # 13 kelas KPI + KpiFilter
├── Rules/                  # NoProfanity
├── Services/Sentiment/     # IndoBertClassifier, FakeClassifier
└── Support/                # WorkingDays, TicketCode
config/aspirasi.php         # SLA default, batas unggah, driver sentimen (SUDAH ADA)
database/
├── migrations/
├── factories/
└── seeders/                # RoleSeeder, CategorySeeder, SlaPolicySeeder, DemoSeeder
resources/views/
├── layouts/                # pengirim.blade.php (mobile, bottom nav), admin.blade.php (desktop, sidebar)
├── pengirim/               # home, form, riwayat/index, riwayat/show
└── admin/                  # beranda, antrean/index, antrean/show, kpi, akun, pengaturan
routes/
├── web.php                 # auth + redirect sesuai peran
├── pengirim.php            # prefix /, middleware role:siswa|ortu|guru
└── admin.php               # prefix /admin, middleware role:pj|ks
tests/
├── Feature/Pengirim/
├── Feature/Admin/
├── Feature/Kpi/
└── Browser/                # Dusk, alur ujung ke ujung
```

## Tabel inti (ringkas)

| Tabel | Kolom penting |
| --- | --- |
| `users` | `username` (unik: 001+NISN / 002+NISN / NIP / admin), `name`, `email`, `class_name`, `activation_status`, `activated_at`, `activated_by` |
| `categories` | `name`, `roles` (json: siswa/ortu/guru), `is_active` |
| `aspirations` | `ticket_code`, `user_id`, `category_id`, `memo`, `location`, `status`, `sentiment`, `sentiment_confidence`, `sentiment_model`, `sentiment_corrected`, `priority_suggested`, `priority`, `forwarded_at`, `decided_at`, `decided_by`, `rejection_reason`, `rejection_note`, `sla_due_at`, `resolved_at` |
| `aspiration_logs` | `aspiration_id`, `from_status`, `to_status`, `actor_id`, `note`, `created_at` (audit trail = "Riwayat proses") |
| `attachments` | `aspiration_id`, `type` (`evidence_submitter` / `evidence_resolution` / `rejection_letter`), `disk` (= `private`), `path`, `original_name`, `mime`, `size` |
| `holidays` | `date`, `description` |
| `sla_policies` | `priority`, `days` |
| `kpi_targets` | `kpi_code`, `target_value`, `unit` |
