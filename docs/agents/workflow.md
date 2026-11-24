# Alur Kerja Agent (Gemini 4 family)

## Pembagian model per jenis kerja

| Jenis kerja | Model yang disarankan | Alasan |
| --- | --- | --- |
| Rencana arsitektur, migrasi & relasi, state machine, query KPI | **Gemini 4 Carbon** | Kerja kode kompleks dan multi-file |
| Implementasi fitur sesuai rencana, review PR, menulis tes | **Gemini 4 Neon** | Penalaran kuat, lebih cepat dan murah |
| Blade view, terjemahan `lang/id`, seeder, dokumentasi | **Gemini 4 Hydrogen** | Tugas ringan dan berulang |

Gunakan level *thinking* tinggi hanya untuk tugas di kolom pertama.

## Siklus satu tugas

1. `/aspirasi:plan T-xx` → agent membaca tugas + domain, menulis rencana. **Manusia menyetujui.**
2. `/aspirasi:build T-xx` → agent mengimplementasi sesuai rencana yang disetujui.
3. `/aspirasi:test T-xx` → agent menulis/menjalankan tes sampai hijau.
4. `/aspirasi:review` → sesi baru (sebaiknya model berbeda) meninjau diff terhadap `domain.md` dan `conventions.md`.
5. `/aspirasi:done T-xx` → centang backlog, tulis changelog, siapkan pesan commit.

## Batasan untuk agent
- Jangan menjalankan perintah yang menghapus data di luar database lokal.
- Jangan memasang paket Composer/NPM baru tanpa menyebutkannya di rencana.
- Jika kriteria terima tidak bisa dipenuhi, berhenti dan laporkan; jangan mengubah tes agar lolos.
