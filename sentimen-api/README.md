# Layanan Sentimen IndoBERT (tim EDM)

API Python yang memberi label sentimen (positif · netral · negatif) pada setiap aspirasi.
Kontraknya ada di [`docs/agents/sentiment-api.md`](../docs/agents/sentiment-api.md) (versi `"1"`).

## Isi folder

| File | Keterangan |
| --- | --- |
| `app.py` | FastAPI: `POST /predict` dan `GET /health` |
| `requirements.txt` | Paket Python yang dibutuhkan |
| `model_sentimen/config.json`, `tokenizer*.json` | Konfigurasi dan tokenizer IndoBERT hasil fine-tuning (3 label) |
| `model_sentimen/model.safetensors` | **Tidak ada di git** (±476 MB). Minta ke tim EDM, lalu letakkan di folder `model_sentimen/` |

## Menjalankan (Windows PowerShell)

```powershell
cd sentimen-api
python -m venv .venv
.\.venv\Scripts\python -m pip install torch --index-url https://download.pytorch.org/whl/cpu
.\.venv\Scripts\python -m pip install -r requirements.txt

$env:SENTIMENT_API_KEY = "isi-kunci-yang-sama-dengan-.env-laravel"
.\.venv\Scripts\python -m uvicorn app:app --host 127.0.0.1 --port 8001
```

Buka <http://127.0.0.1:8001/docs> untuk mencoba. Isi header `x-api-key` dengan kunci di atas.

Contoh body untuk `POST /predict`:

```json
{ "version": "1", "id": "ASP-2026-00001", "text": "Switch di Lab RPL 2 mati bikin praktik terganggu." }
```

## Variabel lingkungan

| Nama | Keterangan |
| --- | --- |
| `SENTIMENT_API_KEY` | Wajib di produksi, harus sama dengan `SENTIMENT_API_KEY` di `.env` Laravel. Kalau kosong, pengecekan key dimatikan (hanya untuk pengembangan). |
| `SENTIMENT_MODEL_NAME` | Nama/versi model yang dikirim di field `model` (default `indobert-base-finetuned-aspirasi-v1`). Ganti setiap kali model dilatih ulang. |

## Hasil uji lokal (5 Des 2026)

- 9 dari 9 contoh dilabeli benar, termasuk keluhan yang diakhiri "Terima kasih" (tetap negatif) dan bahasa gaul.
- Error sesuai kontrak: key salah atau kosong → 401, input tidak valid → 400.
- Waktu respons rata-rata ±76 ms (batas kontrak 5 detik).
- `urgency` selalu `null`, karena model hanya dilatih untuk sentimen (dibolehkan kontrak).

## Menyambungkan ke Laravel (T-20)

1. Nyalakan layanan ini (lihat di atas).
2. Di `.env` Laravel: `SENTIMENT_DRIVER=indobert` dan `SENTIMENT_API_KEY=` kunci yang sama.
3. Cek koneksi: `php artisan aspirasi:sentiment-check`.
4. Jalankan `php artisan queue:work`. Setiap aspirasi baru dari form akan dilabeli otomatis oleh model ini.

Kalau layanan mati, aspirasi tetap tersimpan. Job mencoba ulang 3× (30 detik, 2 menit, 10 menit), lalu label dibiarkan kosong ("Belum terklasifikasi") dan PJ melabeli manual.
