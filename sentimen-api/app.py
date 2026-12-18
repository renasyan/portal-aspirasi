"""API Sentimen Aspirasi - SMK IT Baitul Aziz.

Mengikuti kontrak docs/agents/sentiment-api.md (version "1").

Jalankan:
    set SENTIMENT_API_KEY=rahasia-yang-sama-dengan-.env-laravel   (PowerShell: $env:SENTIMENT_API_KEY="...")
    uvicorn app:app --host 127.0.0.1 --port 8001
Dokumentasi & uji coba: http://127.0.0.1:8001/docs

Variabel lingkungan:
    SENTIMENT_API_KEY     wajib di produksi; harus sama dengan SENTIMENT_API_KEY di .env Laravel.
                          Jika kosong, cek API key dimatikan (mode pengembangan) dan muncul peringatan.
    SENTIMENT_MODEL_NAME  nama/versi model yang dikirim di field "model".
                          Ganti setiap kali model dilatih ulang.
"""
import logging
import os
import re
import secrets
from pathlib import Path
from typing import Optional

import torch
from fastapi import FastAPI, Header, HTTPException, Request
from fastapi.exceptions import RequestValidationError
from fastapi.responses import JSONResponse
from pydantic import BaseModel
from transformers import AutoModelForSequenceClassification, AutoTokenizer

log = logging.getLogger("sentimen-api")

CONTRACT_VERSION = "1"
MIN_CHARS = 20
MAX_CHARS = 2000
LABELS = ("positif", "netral", "negatif")

API_KEY = os.getenv("SENTIMENT_API_KEY", "")
MODEL_NAME = os.getenv("SENTIMENT_MODEL_NAME", "indobert-base-finetuned-aspirasi-v1")

# Folder model selalu dicari di sebelah file app.py ini
FOLDER_MODEL = Path(__file__).resolve().parent / "model_sentimen"
if not (FOLDER_MODEL / "config.json").exists():
    raise RuntimeError(f"Model tidak ditemukan di {FOLDER_MODEL}. Ekstrak model_sentimen.zip ke folder itu.")

# Model di-load SEKALI saat server start, supaya tiap request jauh di bawah batas timeout 5 detik.
tokenizer = AutoTokenizer.from_pretrained(str(FOLDER_MODEL))
model = AutoModelForSequenceClassification.from_pretrained(str(FOLDER_MODEL))
model.eval()
ID2LABEL = {int(i): str(lbl).lower() for i, lbl in model.config.id2label.items()}
if set(ID2LABEL.values()) != set(LABELS):
    raise RuntimeError(f"Label model {sorted(ID2LABEL.values())} tidak sama dengan kontrak {list(LABELS)}.")

if not API_KEY:
    log.warning("SENTIMENT_API_KEY kosong: cek X-Api-Key DIMATIKAN. Jangan dipakai di produksi.")

app = FastAPI(title="API Sentimen Aspirasi", version=CONTRACT_VERSION)

# HARUS sama dengan fungsi bersihkan() di notebook pelatihan
KAMUS = {"gk": "tidak", "ga": "tidak", "nggak": "tidak", "ngga": "tidak", "tdk": "tidak", "yg": "yang",
         "sdh": "sudah", "udah": "sudah", "dah": "sudah", "makasih": "terima kasih", "bgt": "banget",
         "lemot": "lambat", "jelasinnya": "menjelaskannya", "dijelasin": "dijelaskan", "nyala": "menyala",
         "pas": "saat", "kayaknya": "sepertinya", "cepet": "cepat", "tau": "tahu", "bikin": "membuat"}


def bersihkan(t: str) -> str:
    t = re.sub(r"<[^>]+>", " ", str(t))
    t = re.sub(r"https?://\S+|www\.\S+", "[link]", t)
    t = re.sub(r"\S+@\S+\.\S+", "[email]", t)
    t = re.sub(r"(\+62|62|0)8\d{7,11}", "[nohp]", t)
    t = t.lower()
    t = re.sub(r"[^\w\s.,?!/\[\]-]", " ", t)
    t = " ".join(KAMUS.get(w, w) for w in t.split())
    return re.sub(r"\s+", " ", t).strip()


def klasifikasi(teks: str) -> dict:
    """Kembalikan probabilitas ketiga label (hasil softmax, total ±1.0)."""
    enc = tokenizer(teks, truncation=True, max_length=128, return_tensors="pt")
    with torch.no_grad():
        probs = torch.softmax(model(**enc).logits, dim=-1)[0].tolist()
    return {ID2LABEL[i]: p for i, p in enumerate(probs)}


class PredictRequest(BaseModel):
    version: str
    id: str
    text: str


class PredictResponse(BaseModel):
    version: str
    id: str
    label: str
    scores: dict[str, float]
    urgency: Optional[str]
    model: str


# Kontrak: input tidak valid = 400 (bawaan FastAPI 422).
@app.exception_handler(RequestValidationError)
async def input_tidak_valid(request: Request, exc: RequestValidationError):
    return JSONResponse(status_code=400, content={"detail": "Input tidak valid: butuh field version, id, text."})


def cek_api_key(x_api_key: Optional[str]) -> None:
    if API_KEY and not secrets.compare_digest(x_api_key or "", API_KEY):
        raise HTTPException(status_code=401, detail="API key salah.")


@app.get("/health")
def health():
    """Dipakai `php artisan aspirasi:sentiment-check`."""
    return {"status": "ok", "model": MODEL_NAME}


@app.post("/predict", response_model=PredictResponse)
def predict(req: PredictRequest, x_api_key: Optional[str] = Header(default=None)):
    cek_api_key(x_api_key)

    if req.version != CONTRACT_VERSION:
        raise HTTPException(status_code=400, detail=f"Versi kontrak tidak didukung: {req.version!r}.")
    panjang = len(req.text.strip())
    if not MIN_CHARS <= panjang <= MAX_CHARS:
        raise HTTPException(status_code=400, detail=f"Panjang text harus {MIN_CHARS}-{MAX_CHARS} karakter.")

    teks = bersihkan(req.text)
    if not teks:
        raise HTTPException(status_code=400, detail="Text kosong setelah dibersihkan.")

    probs = klasifikasi(teks)
    label = max(probs, key=probs.get)

    return PredictResponse(
        version=CONTRACT_VERSION,
        id=req.id,
        label=label,
        scores={lbl: round(probs[lbl], 4) for lbl in LABELS},
        # Model ini hanya dilatih untuk sentimen; urgensi belum bisa ditentukan (kontrak membolehkan null).
        urgency=None,
        model=MODEL_NAME,
    )
