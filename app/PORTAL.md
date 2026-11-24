# Konteks folder app/

- Logika bisnis ada di `Actions/`, bukan di Controller atau Model.
- Setiap Action yang mengubah status: cek `AspirationStatus::canTransitionTo()`, bungkus `DB::transaction`, tulis `aspiration_logs`, lalu dispatch `AspirationStatusChanged`.
- Query KPI ada di `Queries/Kpi/`, satu kelas per KPI, wajib menerima `KpiFilter`.
- Jangan memanggil HTTP layanan sentimen langsung; selalu lewat kontrak `Contracts\SentimentClassifier`.
