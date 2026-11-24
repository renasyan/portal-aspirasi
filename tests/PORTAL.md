# Konteks folder tests/

- Pest. Gunakan factory state per status (`->pending()`, `->approved()`, `->inProgress()`, `->resolved()`, `->rejected()`).
- Bind `SentimentClassifier` ke `FakeClassifier` di `tests/Pest.php`.
- Setiap Action wajib dites jalur sukses DAN jalur ditolak (transisi ilegal, peran salah, bukti tidak ada).
- Tes KPI memakai data terkontrol dengan tanggal tetap (`travelTo`) dan memeriksa angka persis.
