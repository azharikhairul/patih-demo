# PATIH A1.5 — Post-Implementation Review dan Validasi Integrasi

Tanggal: 15 Oktober 2026  
Status: Selesai (Read-Only Review & Architecture Audit)  
Ref. Baseline: `PATIH_BASELINE_AND_ADJUSTMENT_PLAN.md`  
Ref. Pelaksanaan A1: `PATIH_A1_EVIDENCE_AND_NAVIGATION_REPORT.md`

---

## 1. Verifikasi Status Git dan Kesesuaian Ruang Lingkup

### 1.1 Status Repositori dan Pemeriksaan Perubahan Aktual
Pemeriksaan dilakukan secara *read-only* dengan perintah `git status --short`, `git diff --stat`, dan perbandingan terhadap cadangan sebelum A1 (`backup_a1/`):

| Berkas Terdampak A1 | Status Git | Peran Komponen | Kesesuaian Lingkup A1 |
|---|---|---|---|
| `app/Services/DynamicAiRuleEvaluator.php` | Untracked (Fase 4) | Evaluator AI Dinamis & Validasi Eviden | **Sesuai**. Perubahan terbatas pada fungsi `validateEvidence()`, penambahan `normalizeForMatching()`, dan helper `getPageDataFromContext()`. |
| `resources/js/pages/reviewer/Workspace.vue` | Modified (Tracked) | Halaman Utama Reviewer Workspace | **Sesuai**. Perubahan fokus pada eliminasi fallback `[1]` pada temuan dokumen utuh, pencegahan `jumpToPage` jika halaman `null`, dan penyambungan properti `isDocumentWide`. |
| `resources/js/components/reviewer/workspace/WorkspaceFindingTable.vue` | Untracked (Fase 4) | Komponen Tabel Temuan 6 Kolom | **Sesuai**. Menambahkan badge *"Seluruh Dokumen"*, menonaktifkan tombol *"Lihat"* dengan tooltip informatif, dan mempertahankan tombol *"Detail"*. |
| `resources/js/components/reviewer/workspace/WorkspaceFindingDetailModal.vue` | Untracked (Fase 4) | Modal Detail Temuan & Rekomendasi | **Sesuai**. Menampilkan konteks *"Seluruh Dokumen"* jika `halaman === null` pada header dan daftar temuan anak tanpa lompatan halaman paksa. |
| `tests/Unit/DynamicAiRuleEvaluatorTest.php` | Untracked (Fase 4) | Pengujian Unit Evaluator Eviden | **Sesuai**. Menambahkan 5 kasus uji validasi eviden (spasi ganda, newline, teks hilang, penolakan ambigu, teks asli utuh). |
| `tests/Feature/ReviewerWorkspaceFunctionalAcceptanceTest.php` | Untracked (Fase 4) | Pengujian Fitur Workspace | **Sesuai**. Menambahkan skenario uji ke-6 untuk memvalidasi temuan `document_wide` dengan `halaman: null` di Inertia props. |
| `PATIH_A1_EVIDENCE_AND_NAVIGATION_REPORT.md` | Untracked | Laporan Pelaksanaan A1 | **Sesuai**. Berkas dokumentasi penyelesaian tahap A1. |

### 1.2 Perlindungan Terhadap Perubahan Lokal yang Ada
Audit memastikan tidak ada perubahan lokal di luar lingkup A1 yang terganggu:
1. **Berkas Staged Deletion (`scratch/`)**: Ratusan berkas pengujian masa lalu berstatus staged deletion (`AD scratch/...`) tetap dibiarkan utuh di indeks git tanpa ada operasi `git commit`, `git reset`, atau `git stash`.
2. **Berkas Modifikasi Pengujian Autentikasi**: 6 berkas pengujian rute Fortify (`tests/Feature/Auth/*` dan `tests/Feature/Settings/*`) tetap pada status aslinya.
3. **Konfigurasi & Skema Basis Data**: Tidak ada migrasi baru, tidak ada kolom baru, dan berkas `.env` / `.env.testing` tidak disentuh.

---

## 2. Audit Jalur Eviden (Evidence Pipeline Audit)

Penelusuran dilakukan dari alur ekstraksi AI hingga tampilan di antarmuka reviewer:

```
[Respons AI JSON] 
       │
       ▼
[DynamicAiRuleEvaluator::validateEvidence]
       │
       ├─► 1. Normalisasi Perbandingan: normalizeForMatching($text) 
       │      (Hanya untuk str_contains; teks asli $finding['matched_text'] tetap utuh)
       │
       ├─► 2. Validasi Keberadaan Teks pada Artefak Halaman
       │      (Jika tidak ada: matched_text = null, bbox = null, evidence_valid = false)
       │
       ├─► 3. Pencocokan ke PyMuPDF text_blocks (getPageDataFromContext)
       │      ├─ Tepat 1 kandidat unik ──► bbox = block['bbox'], evidence_valid = true
       │      └─ > 1 kandidat (ambigu) ──► bbox = null, ambiguous_evidence = true, evidence_valid = false
       │
       ▼
[AiInspectionService::inspect] ──► Disimpan ke inspection_results.evidence_data
       │
       ▼
[Reviewer/DocumentController::workspace] ──► Dikirim via Inertia props
       │
       ▼
[useWorkspacePdf.ts & WorkspacePdfViewer.vue] ──► Overlay Highlight di PDF Viewer
```

### Temuan Audit Jalur Eviden:
1. **Integritas Teks Asli**:
   * Teks asli `$finding['matched_text']` dipertahankan persis sebagaimana diekstrak (`$rawClean = trim($matchedText)`).
   * Normalisasi (`str_replace` newline, tab, non-breaking space `\xc2\xa0`, dan collapse spasi ganda) **hanya digunakan sebagai variabel lokal** (`$normPage`, `$normMatch`) untuk pencocokan.
2. **Ketiadaan Bounding Box Sintetis / Palsu**:
   * Sistem tidak membuat BBox tebakan berbasis persentase halaman atau koordinat default.
   * Jika teks tidak ditemukan pada halaman artefak, `matched_text` dan `bbox` dipaksa bernilai `null`.
3. **Penolakan Deterministik atas Pencocokan Ambigu**:
   * Ketika kata yang dicari muncul di beberapa blok teks pada halaman yang sama (`count($candidateBlocks) > 1`), sistem secara eksplisit menolak memilih sembarangan:
     `$finding['bbox'] = null;`
     `$finding['ambiguous_evidence'] = true;`
     `$evidenceValid = false;`
   * Hal ini mencegah viewer menyorot kata yang salah pada dokumen.
4. **Kesenjangan Integrasi Data Koordinat ke Frontend (Observasi Kritis)**:
   * Di sisi frontend, `useWorkspacePdf.ts` (baris 88–94) memerlukan properti `page_width` dan `page_height` di dalam `item.evidenceData` untuk mengubah koordinat pt absolut PyMuPDF menjadi persentase koordinat viewer:
     ```ts
     if (item.evidenceData?.bbox && item.evidenceData?.page_width && item.evidenceData?.page_height) { ... }
     ```
   * Dalam implementasi `validateEvidence()` saat ini, koordinat `$uniqueBlock['bbox']` diikat dengan benar, tetapi `$pageData['width']` dan `$pageData['height']` dari PyMuPDF belum dipropagasikan secara eksplisit ke dalam `$finding['page_width']` dan `$finding['page_height']`.
   * **Dampak**: Jika `page_width` tidak tersedia di `evidenceData`, frontend secara otomatis jatuh ke metode kedua di `useWorkspacePdf.ts`, yaitu pencarian teks baris (`pageTextLines`) melalui PDF.js di peramban. Meskipun highlight tetap muncul melalui fallback PDF.js, resolusi koordinat PyMuPDF belum termanfaatkan 100% pada layer rendering PDF.

---

## 3. Audit Navigasi Temuan Dokumen Utuh (Document-Wide Navigation Audit)

### 3.1 Penelusuran Kondisi `page: null` dan `scope: document_wide`
1. **Data Backend**:
   * Aturan berskala dokumen utuh (misal: kelengkapan anatomi, konsistensi orientasi 10 tahun, penomoran bab) disimpan di tabel `inspection_results` dengan `halaman: null` dan `evidence_data.scope: 'document_wide'`.
   * Controller mengirimkan props Inertia dengan `halaman: null` tanpa manipulasi.
2. **Frontend `Workspace.vue`**:
   * Fungsi `extractPagesForFinding` telah diperbaiki:
     ```ts
     const isDocWide = ev && typeof ev === 'object' && ev.scope === 'document_wide';
     if (!isDocWide && item.temuanSistem) { ... }
     return sorted; // Tidak ada lagi fallback : [1]
     ```
   * Jika temuan bertipe dokumen utuh atau tidak memiliki halaman, `pages` bernilai `[]` dan `primaryPage: null`.
   * Logika inisialisasi `currentPage` hanya memilih temuan yang memiliki halaman valid:
     ```ts
     const firstWithPage = actionableFindings.value.find((g) => g.primaryPage !== null && g.primaryPage > 0);
     if (firstWithPage && firstWithPage.primaryPage) {
         currentPage.value = firstWithPage.primaryPage;
     }
     ```
   * Logika pemilihan temuan (`handleSelectFindingGroup`, `selectRuleAndFinding`, `toggleFindingPopover`) dipagari dengan proteksi:
     `if (group.primaryPage !== null && group.primaryPage > 0) { jumpToPage(group.primaryPage); }`
     sehingga **PDF viewer tidak pernah dipaksa melompat ke halaman 1**.
3. **Komponen `WorkspaceFindingTable.vue`**:
   * Kolom halaman menampilkan badge abu-abu:
     `[Ikon Dokumen] Seluruh Dokumen` (bukan `Hal. 1`).
   * Tombol *"Lihat"* memiliki atribut `:disabled="group.pages.length === 0 || group.primaryPage === null"` dengan tampilan cursor `not-allowed` dan tooltip:
     *"Temuan mencakup seluruh dokumen publikasi (tidak terikat pada halaman tertentu)"*.
   * Tombol *"Detail"* tetap aktif sepenuhnya sehingga reviewer tetap dapat membaca uraian temuan sistem, rekomendasi, dan status aturan.
4. **Komponen `WorkspaceFindingDetailModal.vue`**:
   * Header modal menampilkan teks `TEMUAN SISTEM (SELURUH DOKUMEN)` saat halaman bernilai `null`.
   * Badge lokasi menampilkan *"Seluruh Dokumen"*.

### 3.2 Pemisahan Pengujian Inertia Props vs Interaksi UI Sebenarnya
* **Terverifikasi Otomatis (Inertia Props)**: `ReviewerWorkspaceFunctionalAcceptanceTest::test_document_wide_finding_preserves_null_page_and_renders_in_workspace` membuktikan secara otomatis bahwa props yang disajikan ke Vue memuat `halaman: null` dan tidak ada BBox palsu.
* **Terverifikasi Statis (Type Safety & Template)**: `vue-tsc` (0 error) dan kode template memastikan tombol navigasi ter-disable dan event lompat dicegah saat `primaryPage === null`.
* **Keterbatasan**: Pengujian klik interaktif di peramban nyata (real browser DOM interaction) belum dilakukan melalui browser headless subagent.

---

## 4. Penilaian Kebutuhan A2 (Evaluation of Phase A2)

Berdasarkan dokumen `PATIH_BASELINE_AND_ADJUSTMENT_PLAN.md`, lingkup Tahap A2 dirancang sebagai berikut:
> **Tahap A2: Resolusi Koordinat BBox Deterministik (P2)**  
> *Tujuan*: Meningkatkan rasio temuan dengan bounding box visual yang akurat menggunakan koordinat PyMuPDF asli, bukan tebakan LLM.  
> *Aktivitas*: Pencarian BBox via PyMuPDF Blocks pada `DynamicAiRuleEvaluator.php` dan `DocumentPreprocessingService.php`.

### 4.1 Bagian A2 yang SUDAH Terpenuhi di A1
Sebagian besar esensi algoritma A2 **secara substantif telah diimplementasikan dalam A1** karena instruksi A1.1 secara tegas mewajibkan pengikatan koordinat ke blok PyMuPDF asli:
1. **Pengikatan ke PyMuPDF Blocks**: `DynamicAiRuleEvaluator::validateEvidence()` sudah membaca `text_blocks` dari cache PyMuPDF (`getPageDataFromContext()`) dan mengikatkan `bbox` blok secara deterministik ke temuan.
2. **Penolakan Koordinat Spekulatif LLM**: Sistem sudah memverifikasi keberadaan teks sebelum menerima koordinat, dan membuang koordinat jika teks tidak ada di halaman.
3. **Penanganan Ambiguitas**: Logika pencegahan tebakan acak pada multiple candidates telah aktif.

### 4.2 Kesenjangan yang Masih Tersisa dari Target A2
Meskipun algoritmanya sudah ada di `validateEvidence()`, Fase A2 **masih diperlukan secara substantif ringan (refined scope)** untuk menyelesaikan kesenjangan integrasi berikut:
1. **Propagasi Dimensi Halaman (`page_width` & `page_height`)**:
   Menyertakan nilai lebar dan tinggi halaman fisik dari `pageData` (`$pageData['width']` dan `$pageData['height']`) ke dalam array `evidence_data` temuan saat validasi eviden berhasil, sehingga `useWorkspacePdf.ts` di frontend dapat langsung menghitung persentase overlay SVG secara presisi tanpa bergantung pada PDF.js text layer.
2. **Resolusi Multi-Span / Pemenggalan Baris Koordinat**:
   Jika teks pelanggaran melintasi pergantian baris dalam satu blok teks atau antar-span, perluasan algoritma bounding box gabungan (union bbox) dapat mengoptimalkan akurasi sorotan visual.
3. **Pengujian Empiris pada Dokumen Nyata**:
   Melakukan uji coba inspeksi dokumen PDF publikasi utuh BPS untuk mengukur secara empiris peningkatan rasio temuan yang berhasil mendapatkan bounding box valid.

**Kesimpulan Kebutuhan A2**:
Fase A2 **TIDAK PERLU** merombak arsitektur dari awal (karena fondasi PyMuPDF block matching sudah terpasang di A1). A2 harus difokuskan secara terarah pada **penyempurnaan propagasi metadata koordinat (`page_width`, `page_height`) dan validasi empiris dokumen nyata**.

---

## 5. Validasi Data dan Bukti Pengujian

### 5.1 Bukti Pengujian Otomatis Saat Ini
Seluruh pengujian dijalankan pada lingkungan Laragon PHP 8.3 & Node.js aktual:

| Jenis Pengujian | Target / Perintah | Hasil Aktual | Keterangan |
|---|---|---|---|
| **Unit Test Eviden** | `php artisan test tests/Unit/DynamicAiRuleEvaluatorTest.php` | **25 Passed, 84 Assertions, 0 Failed** | Memvalidasi exact match, normalisasi spasi/newline, kandidat ambigu, dan integritas teks asli. |
| **Feature Acceptance Test** | `php artisan test tests/Feature/ReviewerWorkspaceFunctionalAcceptanceTest.php` | **6 Passed, 57 Assertions, 0 Failed** | Memvalidasi seluruh alur kerja reviewer, temuan tindakan, integritas dokumen utuh (`halaman: null`), dan tidak adanya BBox palsu. |
| **Pemeriksaan Tipe Frontend** | `npm run types:check` (`vue-tsc --noEmit`) | **0 Errors** | Seluruh kontrak tipe TypeScript (`LogicalFindingGroup`, props) valid dan konsisten. |
| **Frontend Production Build** | `npm run build` | **Sukses (2.44 detik)** | Seluruh bundle terkompilasi tanpa kegagalan minifikasi. |
| **Regresi Keseluruhan Sistem** | `php artisan test` | **340 Passed, 1.805 Assertions, 0 Failed** | 100% lulus tanpa regresi pada modul apa pun. |

### 5.2 Status Data Inspeksi Tersimpan di Penyimpanan
Pemeriksaan dilakukan terhadap berkas `storage/fresh_inspection_summary.json`:
* **Waktu Modifikasi Terakhir**: `2026-10-06 09:21:26`.
* **Analisis Asal Data**: Berkas tersebut berasal dari **inspeksi tanggal 6 Oktober 2026**, yaitu **sebelum pelaksanaan A1** (14 Oktober 2026).
* **Status Validasi Empiris**: Karena inspeksi dokumen nyata belum dijalankan ulang pasca-A1 (sesuai batasan keselamatan bahwa basis data produksi tidak boleh dimutasi tanpa izin), **peningkatan persentase BBox pada naskah publikasi BPS riil dinyatakan belum tervalidasi secara empiris pada dokumen produksi tersimpan**. Peningkatan kualitas saat ini baru terbukti pada tingkat unit test dan feature test deterministik.

---

## 6. Risiko atau Kekurangan yang Tersisa

1. **Koordinat Belum Termanfaatkan Optimal di SVG Overlay**:
   Karena `page_width` dan `page_height` belum disertakan di `evidence_data`, frontend saat ini mengandalkan fallback string matching PDF.js di peramban untuk menentukan kotak highlight visual, alih-alih menggunakan koordinat PyMuPDF yang sudah diekstrak backend.
2. **Karakter Khusus Ligatur PDF**:
   Normalisasi saat ini mencakup spasi, tab, newline, dan non-breaking space. Jika dokumen PDF menggunakan font khusus dengan karakter ligatur terkompresi (seperti `fi`, `fl`, `ffi`), perbedaan representasi glif antara PyMuPDF dan respons LLM dapat berpotensi menggagalkan pencocokan teks.
3. **Dead Code pada `AiInspectionService.php`**:
   Metode statis legasi (baris 910–6.200) masih berada di berkas servis dan perlu dibersihkan pada tahap A3 agar mempermudah pemeliharaan jangka panjang.

---

## 7. Rekomendasi Keputusan dan Rencana Tindak Lanjut

### Rekomendasi untuk Tahap A2
* **Keputusan**: Lanjutkan ke Tahap A2 dengan **lingkup yang disesuaikan (refined scope)**, bukan mengulang pekerjaan block matching yang sudah selesai di A1.
* **Fokus Kerja A2 yang Direkomendasikan**:
  1. **A2.1**: Tambahkan injeksi `page_width` dan `page_height` dari `pageData` ke dalam array temuan di `DynamicAiRuleEvaluator::validateEvidence()`.
  2. **A2.2**: Pastikan `useWorkspacePdf.ts` di frontend menerima dimensi tersebut sehingga langsung menggunakan jalur koordinat absolut PyMuPDF.
  3. **A2.3**: Jalankan inspeksi uji coba pada satu dokumen sampel publikasi BPS untuk memvalidasi peningkatan rasio eviden visual secara empiris dan mencatat statistiknya.

---

## Kesimpulan Akhir

1. **Implementasi A1 terbukti 100% disiplin ruang lingkup**, tidak merusak kode legasi, tidak mengubah skema basis data, dan menjaga integritas seluruh perubahan lokal lama.
2. **Navigasi dokumen utuh telah berfungsi dengan benar**, menampilkan label *"Seluruh Dokumen"*, menonaktifkan lompatan halaman palsu, dan mempertahankan akses detail temuan bagi pemeriksa.
3. **Fondasi utama A2 (PyMuPDF block matching) telah terpasang dengan kokoh di A1**. Fase A2 yang akan datang cukup berfokus pada penyambungan dimensi halaman (`page_width`/`page_height`) ke UI dan validasi empiris pada dokumen riil.
