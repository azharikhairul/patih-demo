# PATIH — Sistem Pemeriksaan Publikasi BPS

Sistem otomasi pemeriksaan kepatuhan publikasi BPS berbasis aturan dan kecerdasan buatan (Gemini AI & Vision AI).

---

## 🚀 Alur Kerja Pengembangan (Development Workflow & Concurrency)

Sistem PATIH menggunakan **background queue asynchronous** (`QUEUE_CONNECTION=database`) untuk menjalankan pemeriksaan dokumen publikasi secara paralel.

### Konkurensi Pekerja (Multi-Worker Concurrency)
- Setiap instance `php artisan queue:work` menangani 1 pekerjaan (job) pada satu waktu.
- Untuk menjalankan **hingga 3 atau 4 pemeriksaan dokumen secara bersamaan**, aktifkan **3 atau 4 queue worker** paralel.
- Setiap worker yang sedang memproses evaluasi AI akan mengambil Gemini API Key yang berbeda secara otomatis melalui mekanisme *Atomic Lease & Rotation Cycle* (`lockForUpdate` + `lock_token`), sehingga tidak terjadi benturan key antar-request.

### Menjalankan Lingkungan Lokal di Windows

Pilih salah satu cara berikut untuk menjalankan server, vite, dan multi-worker:

#### Opsi 1: Menjalankan Sekaligus (All-in-One — Direkomendasikan)
Jalankan di terminal:
```bash
composer dev
# atau
npm run dev:all
```
Perintah ini akan menjalankan 5 proses secara bersamaan melalui `concurrently`:
1. `server` : `php artisan serve` (Web HTTP)
2. `vite`   : `npm run dev` (Frontend Hot Reload)
3. `worker-1`: `php artisan queue:work --tries=1`
4. `worker-2`: `php artisan queue:work --tries=1`
5. `worker-3`: `php artisan queue:work --tries=1`

#### Opsi 2: Menjalankan Worker di Terminal Terpisah
Jika `php artisan serve` dan `npm run dev` sudah berjalan di terminal lain, jalankan 3 worker dengan:
```bash
composer workers
# atau
npm run dev:workers
# atau klik ganda (double-click) file di Windows:
start-workers.bat
```
Untuk menjalankan 4 worker:
```bash
composer workers:4
# atau
npm run dev:workers:4
```

> [!IMPORTANT]
> **Queue Worker Wajib Aktif:**
> Jika tidak ada worker yang berjalan, status pemeriksaan akan tetap `queued` dengan progres `0%` ("Menunggu worker memproses pemeriksaan."). Jangan menjalankan queue worker dari dalam controller HTTP web request, karena hal itu akan memblokir worker HTTP web server.

---

## ⚙️ Driver & Arsitektur Antrean

- **Queue Driver**: `database` (tabel `jobs`). Jangan mengubah driver ke `sync` pada production maupun staging, karena evaluasi 167 aturan dan Vision AI membutuhkan pemrosesan background.
- **Model Eksekusi**:
  - `DocumentController::runAiInspection()` → Buat `InspectionRun` (`status=queued`, `progress=0`) → Dispatch `RunPublicationInspectionJob` → Return status payload.
  - Multi-Worker (`3 x php artisan queue:work`) → Mengambil 3 job secara simultan → Status masing-masing berubah menjadi `processing`.
  - Gemini Key Rotation: Worker 1 menggunakan KEY_1, Worker 2 menggunakan KEY_2, Worker 3 menggunakan KEY_3, Worker 4 menggunakan KEY_4. Jika jumlah worker melebihi key yang tersedia, worker ke-5 akan menunggu slot key (`STATUS_WAITING_FOR_KEY`) tanpa menabrak key yang sedang BUSY.

---

## 🛠️ Perintah Berguna Lainnya

- Build frontend untuk production:
  ```bash
  npm run build
  ```
- Menjalankan automated test suite:
  ```bash
  php artisan test
  ```
- Membersihkan cache aplikasi:
  ```bash
  php artisan optimize:clear
  ```
