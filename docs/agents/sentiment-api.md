# Kontrak API Layanan Sentimen (IndoBERT)

Kontrak antara Laravel (`IndoBertClassifier`) dan layanan Python milik tim EDM. Kedua tim boleh bekerja paralel selama kontrak ini dipatuhi. Perubahan kontrak = naikkan `version` dan catat di `docs/DECISIONS.md`.

## Endpoint

`POST {SENTIMENT_INDOBERT_URL}` (default `http://127.0.0.1:8001/predict`)
Header: `Content-Type: application/json`, `X-Api-Key: {SENTIMENT_API_KEY}`

### Request
```json
{
  "version": "1",
  "id": "ASP-2026-00042",
  "text": "Mau belajar praktik jaringan, tapi switch di Lab RPL 2 mati bikin terganggu."
}
```
- `text`: memo asli, 20–2000 karakter, tanpa data pribadi tambahan (jangan kirim nama/NISN).

### Response 200
```json
{
  "version": "1",
  "id": "ASP-2026-00042",
  "label": "negatif",
  "scores": { "positif": 0.04, "netral": 0.11, "negatif": 0.85 },
  "urgency": "tinggi",
  "model": "indobert-base-p2-finetuned-aspirasi-v1"
}
```
- `label` ∈ `positif` | `netral` | `negatif` (huruf kecil, sama dengan `App\Enums\Sentiment`).
- `scores` berjumlah ±1.0. Laravel menyimpan `label`, skor tertinggi sebagai `sentiment_confidence`, dan `model`.
- `urgency` ∈ `tinggi` | `sedang` | `rendah` (sama dengan `App\Enums\Priority`) → disimpan sebagai `priority_suggested` (SOP no. 7, DECISIONS D-12). Field ini **saran**; prioritas final ditetapkan PJ. Jika layanan belum mampu menentukan urgensi, kirim `null`.

### Response error
| Kode | Arti | Perilaku Laravel |
| --- | --- | --- |
| 400 | Input tidak valid | Simpan `sentiment = null`, log warning, tidak di-retry |
| 401 | API key salah | Simpan `null`, log error |
| 5xx / timeout > 5 dtk | Layanan bermasalah | Job `ClassifySentiment` di-retry 3× (backoff 30 dtk, 2 mnt, 10 mnt), lalu `null` |

## Aturan di sisi Laravel
- Dipanggil **asinkron** lewat job `ClassifySentiment` setelah `AspirationSubmitted`; pengiriman aspirasi tidak boleh gagal karena layanan sentimen mati.
- Jika `sentiment`/`priority_suggested` = null, Antrean admin menampilkan "Belum terklasifikasi" dan PJ wajib mengisi label & prioritas manual saat cek ulang.
- Koreksi PJ disimpan di `sentiment_corrected` (label akhir) tanpa menimpa `sentiment` asli, supaya akurasi model bisa dievaluasi (data untuk Bab IV.2).
- Tes memakai `FakeClassifier` (deterministik: memo berisi kata "rusak", "mati", "terganggu" → negatif + urgensi tinggi; "terima kasih", "bagus" → positif + rendah; lainnya netral + sedang).

## Endpoint kesehatan
`GET {base}/health` → `{"status":"ok","model":"..."}`. Dipakai `php artisan aspirasi:sentiment-check`.
