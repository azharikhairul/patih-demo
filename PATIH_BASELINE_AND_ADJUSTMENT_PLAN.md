# PATIH A0 — Audit Baseline dan Rencana Penyesuaian

Laporan Analisis Arsitektur, Status Implementasi, Temuan Kesenjangan, dan Rencana Kerja Bertahap untuk Sistem Pemeriksaan Publikasi BPS (PATIH).

---

## 1. Identitas dan Kondisi Workspace PATIH

### 1.1 Verifikasi Identitas Workspace
Berdasarkan pemeriksaan struktur direktori, repositori git, berkas konfigurasi, basis data, dan dokumentasi:
* **Root Direktori Proyek**: `c:\laragon\www\otomasi-publikasi-bps`
* **Identitas Repositori**: `azharikhairul/PATIH-Pemeriksaan-publikasi` (Branch `main`, Commit awal `3aa1565`)
* **Nama Sistem**: **PATIH** (Sistem Otomasi Pemeriksaan Kepatuhan Publikasi BPS)
* **Kesesuaian Target**: **VALID & TERVERIFIKASI**. Proyek yang aktif di workspace ini adalah sistem PATIH yang berbasis Laravel + Vue Inertia, bukan repositori luar atau prototipe pihak ketiga.

### 1.2 Ringkasan Tumpukan Teknologi (Tech Stack) Aktual
Sistem PATIH diimplementasikan dengan tumpukan teknologi modern berarsitektur *hybrid*:

| Komponen | Teknologi Aktual | Peran dalam Sistem |
| :--- | :--- | :--- |
| **Backend Framework** | **Laravel 13.17** (PHP 8.3+) | Routing, API, State Management, ORM, Autentikasi (Fortify), Monitoring. |
| **Frontend Framework** | **Vue 3.5.13 + Inertia.js 3.0** | Single Page Experience tanpa pemisahan API SPA terpisah; stateful UI. |
| **Styling & Komponen** | **Tailwind CSS 4.1.1 + Reka UI** | Desain responsif BPS, modal interaktif, komponen tabel modern. |
| **PDF Rendering** | **PDF.js 6.3.289 + SVG Overlay** | Tampilan naskah PDF di sisi peramban dengan highlight koordinat eviden. |
| **Mesin Ekstraksi PDF** | **PyMuPDF 1.25+ (`scripts/pdf_extract.py`)** | CLI Python tool berkecepatan tinggi via Symfony Process untuk ekstraksi teks, hierarki, koordinat per blok/span, dan render halaman resolusi tinggi. |
| **Mesin Evaluasi AI** | **Hybrid AI Engine (`DynamicAiRuleEvaluator`)** | Penilaian aturan otomatis dinamis berbasis Gemini API (Flash/Pro) dan runtime Ollama lokal (Qwen 2.5:7b & Qwen 2.5-VL:7b). |
| **Queue & Concurrency** | **Laravel Queue (Driver: `database`)** | Pemrosesan asinkron dokumen via multi-worker (3–4 worker konkuren) dengan penyewaan kunci Gemini atomik (`lockForUpdate`). |
| **Basis Data** | **MySQL 8.0** (`otomasi_publikasi_bps`) | Menyimpan master dokumen, 170 aturan, snapshot versi aturan, hasil temuan, dan log pemeriksaan. |

---

## 2. Status Pengembangan Terakhir Berdasarkan Bukti Nyata

Audit membuktikan status implementasi sistem melalui pengujian kode dan verifikasi langsung, bukan sekadar klaim dokumentasi:

### 2.1 Bukti Pengujian Otomatis (Automated Test Verification)
1. **Pest / PHPUnit Test Suite**:
   * Perintah dijalankan: `php artisan test`
   * **Hasil Aktual**: **334 tests passed, 1.782 assertions, 0 failed** (Durasi: 52,08 detik).
   * Seluruh pengujian unit dan fitur mencakup autentikasi, manajemen aturan dinamis, isolasi pool API key Gemini, siklus hidup preprocessing PDF, persistensi temuan, dan mitigasi kegagalan kuota AI.
2. **Type Safety Frontend (`vue-tsc`)**:
   * Perintah dijalankan: `npm run types:check`
   * **Hasil Aktual**: **Exit Code 0, 0 type errors**. TypeScript pada layer antarmuka Vue terverifikasi valid.
3. **Bundle Produksi Frontend (`vite build`)**:
   * Perintah dijalankan: `npm run build`
   * **Hasil Aktual**: Berhasil dikompilasi dalam 3,41 detik menghasilkan aset teroptimasi di `public/build/assets/` (termasuk chunk Workspace 516 kB).

### 2.2 Inventarisasi Fitur yang Sudah Selesai (Completed Features)
* **Katalog Master 167 Aturan Publikasi BPS**: Telah di-seed secara lengkap ke basis data dari `database/seeders/data/inspection_catalog.json` (mencakup Bab IV Pedoman BPS 2023: Ukuran Halaman, Tata Letak, Tipografi, Tabel, Grafik, Gambar, dan Anatomi Buku).
* **Document Preprocessing Pipeline**: Skrip `pdf_extract.py` dan `DocumentPreprocessingService` mampu menghasilkan cache teks per halaman, metadata fisik, dan render PNG resolusi tinggi secara efisien sebelum pemeriksaan AI dimulai.
* **Manajemen Gemini Multi-Key & Quota Guard**: `GeminiKeyManager` dan `GeminiTokenRateLimiter` mampu merotasi API key, memisahkan pool `text` vs `visual`, menangani status error `429 RESOURCE_EXHAUSTED` secara elegan, dan mencegah kegagalan fatal pada proses antrean.
* **Reviewer Workspace Dual-Pane**: Antarmuka terpadu di `resources/js/pages/reviewer/Workspace.vue` dengan panel tabel temuan di sebelah kiri dan PDF viewer interaktif dengan navigasi zoom di sebelah kanan.
* **Manajemen Aturan Dinamis (Admin)**: Admin dapat membuat, mengubah kriteria instruksi prompt AI, mengarsipkan aturan, dan mengunci versi aturan melalui `InspectionRuleVersion`.

### 2.3 Status Git & Perubahan Lokal (Uncommitted Changes)
* **Staged Changes**: Terdapat ratusan berkas uji coba *scratch* lama yang terhapus dari working tree tetapi masih terdaftar di git index (`AD scratch/...`).
* **Unstaged Changes**: 6 berkas pengujian rute autentikasi (`tests/Feature/Auth/*` dan `tests/Feature/Settings/*`) telah disesuaikan agar cocok dengan rute aktual Laravel Fortify.
* **Untracked Files**: Seluruh berkas arsitektur Phase 4 (antara lain `DynamicAiRuleEvaluator.php`, `GeminiKeyManager.php`, `DocumentPreprocessingService.php`, 16 file migrasi basis data, dan modul modal Vue) berstatus *untracked* terhadap repositori git origin.

---

## 3. Temuan Kesenjangan (Gaps) yang Terbukti

Berdasarkan audit mendalam terhadap kode dan artefak `storage/fresh_inspection_summary.json`:

```mermaid
graph TD
    A[Dokumen PDF Diunggah] --> B[DocumentPreprocessingService]
    B --> C[DynamicAiRuleEvaluator Batch]
    C --> D[Respon JSON AI]
    D --> E{Validasi Integritas Eviden}
    E -->|Exact String Mismatch| F[BBox & Matched Text Dibuang / Null]
    E -->|Document-Wide Rule| G[Halaman = Null]
    F --> H[Tersimpan di inspection_results]
    G --> H
    H --> I[Reviewer Workspace UI]
    I -->|Fallback Hal = Null| J[Dipaksa Tampil Sebagai 'Hal. 1' ❌]
    I -->|BBox Null| K[Tidak Muncul Highlight Visual di PDF ❌]
```

### Kesenjangan 1: Hilangnya Bounding Box Eviden Akibat String Match yang Terlalu Kaku
* **Lokasi**: [DynamicAiRuleEvaluator.php](file:///c:/laragon/www/otomasi-publikasi-bps/app/Services/DynamicAiRuleEvaluator.php#L834-L848)
* **Perilaku Sekarang**: Fungsi `validateEvidence()` memeriksa apakah teks temuan AI (`matched_text`) ada dalam teks halaman menggunakan `!str_contains(strtolower($pageText), strtolower($cleanMatch))`. Jika LLM menghasilkan teks dengan perbedaan karakter spasi tipis, tanda baca, atau pemotongan baris (line wrap), sistem langsung membuang koordinat:
  ```php
  $finding['matched_text'] = null;
  $finding['bbox'] = null;
  $evidenceValid = false;
  ```
* **Bukti Terverifikasi**: Dari 159 temuan child pada inspeksi aktual, **hanya 3 temuan yang memiliki BBox valid** (tingkat kegagalan koordinat mencapai 98,1%).
* **Perilaku Diharapkan**: Sistem menerapkan normalisasi teks lentur (pembersihan whitespace, strip karakter khusus, fuzzy match) atau memanfaatkan pencarian substring PyMuPDF secara deterministik agar koordinat eviden tidak terhapus sia-sia.

### Kesenjangan 2: Temuan "Dokumen Utuh" Dipaksa Menjadi "Hal. 1" pada Workspace UI
* **Lokasi**: [Workspace.vue](file:///c:/laragon/www/otomasi-publikasi-bps/resources/js/pages/reviewer/Workspace.vue#L179-L181) & [WorkspaceFindingTable.vue](file:///c:/laragon/www/otomasi-publikasi-bps/resources/js/components/reviewer/workspace/WorkspaceFindingTable.vue#L395-L399)
* **Perilaku Sekarang**:
  ```ts
  const sorted = Array.from(pageSet).sort((a, b) => a - b);
  return sorted.length > 0 ? sorted : [1]; // Memaksa halaman 1 jika pageSet kosong
  ```
  Pada aturan-aturan berskala dokumen (`scope: document_wide`) seperti orientasi terbitan 10 tahun (`4.1.1.d`), penomoran bab (`4.1.5.a`), kerapian hanging indent (`4.1.6.c`), penyajian tunggal dwibahasa (`4.1.7.e`), dan angka negatif (`4.4.2.o`), nilai `halaman` bernilai `null`. Di UI, temuan ini dipaksa berlabel `Hal. 1`.
* **Kesenjangan Terbukti**: Saat pemeriksa mengklik tombol `Hal. 1` atau baris temuan tersebut, PDF viewer melompat ke halaman sampul (halaman 1) yang tidak relevan dengan esensi temuan.
* **Perilaku Diharapkan**: Temuan dengan `scope: document_wide` atau `halaman: null` ditampilkan dengan badge khusus `"Dokumen Utuh"` / `"Seluruh Halaman"`, tanpa tombol nomor halaman palsu.

### Kesenjangan 3: Dead Code Masif di `AiInspectionService.php`
* **Lokasi**: [AiInspectionService.php](file:///c:/laragon/www/otomasi-publikasi-bps/app/Services/AiInspectionService.php#L910-L6200)
* **Perilaku Sekarang**: Berkas `AiInspectionService.php` berukuran 391 kB (6.575 baris). Pemanggilan utama `inspect(DocumentVersion $version)` telah mendelegasikan 100% evaluasi aturan ke `DynamicAiRuleEvaluator::evaluateRulesInBatches`. Namun, baris 910 hingga 6.200+ masih memuat 5 metode lama:
  * `evaluateDocumentStructureRules` (1.980 baris)
  * `evaluateCoverAndLayoutRules` (877 baris)
  * `evaluateFrontMatterRules` (710 baris)
  * `evaluateContentPagesRules` (1.161 baris)
  * `evaluateBackMatterRules` (562 baris)
  Seluruh metode ini **tidak pernah dipanggil** oleh alur aplikasi mana pun.
* **Risiko**: Beban kognitif tinggi bagi pengembang, risiko ambigu saat menelusuri bug, dan beban memori pembacaan kode.

### Kesenjangan 4: Dependensi Koordinat Koordinat BBox pada Estimasi LLM
* **Lokasi**: [DynamicAiRuleEvaluator.php](file:///c:/laragon/www/otomasi-publikasi-bps/app/Services/DynamicAiRuleEvaluator.php#L364) & `pdf_extract.py`
* **Perilaku Sekarang**: Prompt AI meminta LLM menghasilkan koordinat pixel `[x, y, width, height]`. Model LLM teks/vision sering kali menebak koordinat atau mengembalikan koordinat default seperti `[100, 200, 300, 50]`.
* **Perilaku Diharapkan**: PyMuPDF telah menyediakan CLI `extract_page` yang menghasilkan teks lengkap beserta `bbox` deterministik per blok teks dan span. AI seharusnya hanya bertugas mengidentifikasi teks masalah (`matched_text`), sedangkan resolusi koordinat fisik diserahkan kepada parser PDF lokal (`pdf_extract.py`).

---

## 4. Ruang Lingkup Penyesuaian

Berdasarkan prinsip kehati-hatian dan menjaga arsitektur PATIH yang telah stabil:

### 4.1 Perbaikan yang Diperlukan (Must-Have Fixes) — Prioritas P1
1. **Normalisasi String Matching Eviden**: Perbaiki `DynamicAiRuleEvaluator::validateEvidence()` agar menerapkan pembersihan spasi ganda, penghapusan tanda baca tepi, dan perbandingan multibaris fleksibel sebelum memutuskan untuk membuang `bbox`.
2. **Koreksi Label Halaman Dokumen Utuh pada Workspace UI**:
   * Di [Workspace.vue](file:///c:/laragon/www/otomasi-publikasi-bps/resources/js/pages/reviewer/Workspace.vue), bedakan antara temuan berhalaman spesifik (`pages.length > 0`) dan temuan tingkat dokumen (`pages.length === 0`).
   * Di [WorkspaceFindingTable.vue](file:///c:/laragon/www/otomasi-publikasi-bps/resources/js/components/reviewer/workspace/WorkspaceFindingTable.vue), ganti tampilan `Hal. 1` menjadi badge `"Dokumen Utuh"` atau `"Menyeluruh"` jika `pages.length === 0`.
   * Nonaktifkan lompatan navigasi ke Halaman 1 jika temuan tidak terikat pada halaman tertentu.

### 4.2 Penyempurnaan yang Disarankan (Recommended Enhancements) — Prioritas P2
1. **Deterministic BBox Resolution via PyMuPDF**:
   * Jika AI menemukan pelanggaran teks dan menyertakan `matched_text` yang valid, buat mekanisme pencarian koordinat langsung ke blok teks PyMuPDF (`extracted_text_data` yang sudah tersimpan di cache preprocessing).
2. **Refaktorisasi Bersih `AiInspectionService.php`**:
   * Arsipkan atau hapus 5 metode statis legasi yang tidak terpakai (baris 910–6.200) tanpa mengubah tanda tangan kelas atau metode publik `inspect()`.

### 4.3 Fitur Tambahan Opsi (Nice-to-Have / Optional) — Prioritas P3
1. **Ekspor Ringkasan Laporan Verifikasi**: Tombol cetak/ekspor hasil verifikasi ke format PDF resmi BPS (Lembar Hasil Telaah) untuk ditandatangani pemeriksa.
2. **Mode Penyaringan Lanjutan Tabel Temuan**: Filter khusus untuk melihat temuan yang hanya membutuhkan verifikasi visual manual.

### 4.4 Perubahan yang Ditolak / Belum Memiliki Dasar Kebutuhan (Out of Scope)
* ❌ **Merombak Arsitektur ke Python Web Framework (FastAPI/Flask)**: PRD instansi menetapkan Laravel sebagai platform utama; 334 test suite dan antarmuka Vue sudah terintegrasi matang di Laravel.
* ❌ **Mengubah Skema Basis Data atau Mengganti Driver MySQL**: Skema basis data saat ini sudah mendukung snapshotting versi dan konkurensi kunci API.
* ❌ **Mengubah Desain Workspace yang Sudah Mengikuti Standar BPS**: Workspace telah disesuaikan dengan pola review dual-pane yang disetujui.

---

## 5. Rencana Implementasi Bertahap

```mermaid
gantt
    title Roadmap Penyesuaian PATIH
    dateFormat  YYYY-MM-DD
    section Fase A1: Perbaikan Eviden & UI
    Normalisasi String Matching Eviden       :a1_1, 2026-10-15, 1d
    Penyempurnaan Label Dokumen Utuh di UI  :a1_2, after a1_1, 1d
    Verifikasi Regresi Pest & Types          :a1_3, after a1_2, 1d
    section Fase A2: Resolusi Deterministik BBox
    Pencarian BBox via PyMuPDF Blocks       :a2_1, 2026-10-18, 2d
    Uji Verifikasi Koordinat Visual         :a2_2, after a2_1, 1d
    section Fase A3: Pembersihan Kode
    Pembersihan Dead Code AiInspectionService:a3_1, 2026-10-21, 1d
    Uji Regresi Penuh E2E                   :a3_2, after a3_1, 1d
```

### Tahap A1: Perbaikan Penanganan Temuan & Tampilan Halaman (P1)
* **Tujuan**: Memastikan temuan berskala dokumen utuh tidak membingungkan pemeriksa dengan label "Hal. 1", serta memulihkan highlight koordinat eviden yang valid.
* **Berkas Terdampak**:
  * `app/Services/DynamicAiRuleEvaluator.php` (`validateEvidence`, `normalizeMatchedText`)
  * `resources/js/pages/reviewer/Workspace.vue` (`extractPagesForFinding`, `allFindings`)
  * `resources/js/components/reviewer/workspace/WorkspaceFindingTable.vue`
* **Kriteria Penerimaan**:
  1. Aturan seperti `4.1.1.d`, `4.1.5.a`, `4.1.7.e` menampilkan badge `"Dokumen Utuh"` di kolom halaman temuan.
  2. Pengujian otomatis `ReviewerWorkspaceFunctionalAcceptanceTest` dan `DynamicAiRuleEvaluatorTest` tetap 100% lulus.
  3. `vue-tsc --noEmit` tetap bernilai 0 error.

### Tahap A2: Resolusi Koordinat BBox Deterministik (P2)
* **Tujuan**: Meningkatkan rasio temuan dengan bounding box visual yang akurat menggunakan koordinat PyMuPDF asli, bukan tebakan LLM.
* **Berkas Terdampak**:
  * `app/Services/DynamicAiRuleEvaluator.php`
  * `app/Services/DocumentPreprocessingService.php`
* **Kriteria Penerimaan**:
  1. Persentase temuan teks dengan highlight BBox meningkat secara signifikan pada naskah uji standar.
  2. Highlight di PDF viewer tepat melingkupi teks pelanggaran yang dimaksud.

### Tahap A3: Pembersihan Dead Code & Pengarsipan (P2)
* **Tujuan**: Merampingkan `AiInspectionService.php` dari 6.575 baris menjadi di bawah 800 baris kode bersih yang hanya berfokus pada orkestrasi pipeline.
* **Berkas Terdampak**:
  * `app/Services/AiInspectionService.php`
* **Kriteria Penerimaan**:
  1. Seluruh 334 automated test suite tetap lulus tanpa regresi (`php artisan test`).
  2. Ukuran berkas berkurang drastis tanpa mengubah API publik sistem.

---

## 6. Rencana Pengujian dan Kriteria Penerimaan

| Tahap | Jenis Pengujian | Alat / Perintah | Kriteria Kelulusan |
| :--- | :--- | :--- | :--- |
| **Backend Unit & Feature** | Regresi Komprehensif | `php artisan test` | 334 test lulus, 0 fail, 0 error. |
| **Frontend Type Safety** | Static Type Checking | `npm run types:check` | `vue-tsc --noEmit` sukses (0 error). |
| **Frontend Production Build** | Rollup/Vite Bundling | `npm run build` | Kompilasi tuntas tanpa kegagalan minifikasi. |
| **Visual Acceptance** | E2E Reviewer Navigation | Penelusuran Manual / Browser Subagent | Baris temuan dokumen utuh tidak memicu lompatan viewer ke Hal. 1. |

---

## 7. Pertanyaan Terbuka dan Risiko yang Memerlukan Konfirmasi

1. **Konfirmasi Pembersihan Dead Code**: Apakah 5 metode evaluasi lama di `AiInspectionService.php` (baris 910–6.200) disetujui untuk dihapus, atau perlu dipindahkan ke berkas arsip terpisah (`LegacyRuleEvaluator.php`) untuk alasan histori dokumentasi?
2. **Format Label UI untuk Temuan Dokumen Utuh**: Apakah label yang lebih disukai petugas BPS adalah `"Dokumen Utuh"`, `"Menyeluruh"`, atau `"Naskah"`?
3. **Penyimpanan Perubahan Git**: Apakah perubahan migrasi dan pengujian Phase 4 yang saat ini berstatus *untracked* di git perlu dibuatkan commit terpisah sebelum tahap penyesuaian dimulai?

---

> **Status Saat Ini**: Audit Baseline Selesai. **Tidak ada kode produksi yang diubah.** Menunggu konfirmasi dan persetujuan pengguna sebelum memulai pekerjaan implementasi Tahap A1.
