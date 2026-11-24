# Aturan Git untuk Agent

## Yang boleh dilakukan agent
- `git status`, `git diff`, `git log`, `git branch`, `git switch -c feat/T-xx-...`
- `git add` file yang memang diubah untuk tugas aktif (sebutkan satu per satu, jangan `git add .` tanpa cek `git status`).
- `git commit` **hanya setelah** `php artisan test` hijau dan manusia menyetujui (lewat `/aspirasi:done`).

## Yang DILARANG untuk agent
- `git push` (push dilakukan manusia).
- `git push --force`, `git reset --hard`, `git rebase` pada `main`/`develop`, `git clean -fd`.
- Commit langsung ke `main` atau `develop`.
- Mengubah riwayat commit yang sudah di-push (`--amend`, `rebase -i`).
- Meng-commit `.env`, `storage/`, `vendor/`, `node_modules/`, `public/build/`, berkas unggahan, atau dump database.

## Branch
| Branch | Fungsi |
| --- | --- |
| `main` | Versi stabil untuk demo/sidang. Hanya menerima merge dari `develop`. |
| `develop` | Integrasi semua fitur. Target semua PR. |
| `feat/T-xx-nama-singkat` | Satu tugas backlog. Contoh: `feat/T-13-detail-aspirasi`. |
| `fix/T-xx-nama-singkat` | Perbaikan bug dari tugas tertentu. |
| `docs/...` | Perubahan dokumentasi saja. |

Selalu buat branch dari `develop` terbaru: `git switch develop && git pull && git switch -c feat/T-xx-...` (pull dilakukan manusia jika perlu kredensial).

## Pesan commit
Format: `T-xx: <kata kerja> <apa>` dalam bahasa Indonesia, maks. 72 karakter di baris pertama.

```
T-13: tambah aksi teruskan ke Kepsek dan validasi KS

- ForwardToPrincipal, ApproveAspiration, RejectAspiration
- alasan penolakan wajib, transisi ilegal ditolak
- 9 tes Pest baru
```

Satu commit = satu perubahan logis. Migrasi, kode, dan tesnya boleh dalam satu commit selama untuk tugas yang sama.

## Pull Request (dibuat manusia, isi disiapkan agent)
Judul: `T-xx: <ringkasan>`. Isi:
1. Tugas & kriteria terima (salin dari BACKLOG).
2. Ringkasan perubahan (file utama).
3. Migrasi baru (ya/tidak).
4. Hasil `php artisan test`.
5. Tangkapan layar untuk perubahan UI.
6. Hasil `/aspirasi:review` (temuan WAJIB sudah diperbaiki).

Aturan merge: minimal 1 anggota tim lain menyetujui, tes hijau, tidak ada konflik. Gunakan **squash merge** ke `develop`.

## Pagar teknis
Aturan di atas juga dipaksa oleh git hooks (`.githooks/`), policy Gemini CLI (`tools/gemini/policies/`), dan branch protection + CI di GitHub. Lihat `docs/agents/branch-protection.md`. Agent dilarang mengubah atau menonaktifkan pagar ini (termasuk `--no-verify`).
