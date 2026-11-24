# Checklist Branch Protection (GitHub, dilakukan ketua tim sekali)

Settings → Branches → Add rule, untuk **`main`** dan **`develop`**:

- [x] Require a pull request before merging
  - [x] Require approvals: **1**
  - [x] Dismiss stale approvals when new commits are pushed
- [x] Require status checks to pass before merging → pilih job **`test`** (dari `.github/workflows/ci.yml`)
- [x] Require branches to be up to date before merging
- [x] Do not allow bypassing the above settings
- [ ] Allow force pushes (biarkan **mati**)
- [ ] Allow deletions (biarkan **mati**)

Settings → General → Pull Requests: aktifkan **Allow squash merging** saja.

## Tiga lapis pagar

| Lapis | Mencegah | File |
| --- | --- | --- |
| Policy Gemini CLI | Agent menjalankan push, reset, rm -rf | `tools/gemini/policies/portal-aspirasi.toml` → `~/.gemini/policies/` |
| Git hooks lokal | Commit ke main/develop, file terlarang, format pesan, push dari agent | `.githooks/*` (aktifkan `git config core.hooksPath .githooks`) |
| GitHub | Merge tanpa review atau dengan tes gagal | branch protection + `.github/workflows/ci.yml` |
