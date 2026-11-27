# PATIH A3.0.1 — Rekonsiliasi Matriks Dead Code dan Akuntansi Baris Kode

**Tanggal Rekonsiliasi:** 19 Oktober 2026  
**Status:** Selesai (Read-Only Validation & Reconciliation)  
**Target Analisis:** `app/Services/AiInspectionService.php` (Total 6.575 baris fisik, 29 metode)  
**Artefak Terkait:**
- [`PATIH_A3_0_DEAD_CODE_INVENTORY.md`](file:///c:/laragon/www/otomasi-publikasi-bps/PATIH_A3_0_DEAD_CODE_INVENTORY.md) (Versi Rekonsiliasi)
- [`PATIH_A3_0_METHOD_REFERENCE_MATRIX.csv`](file:///c:/laragon/www/otomasi-publikasi-bps/PATIH_A3_0_METHOD_REFERENCE_MATRIX.csv) (Versi Rekonsiliasi)
- Salinan cadangan (*backup*) A3.0 tersimpan di direktori artefak: `backup_a3_0/`

---

## 1. Latar Belakang dan Tujuan Rekonsiliasi

Validasi read-only A3.0.1 dilakukan untuk mengoreksi ketidakkonsistenan penghitungan pada audit awal A3.0:
1. **Pemisahan Metode yang Digabung:** Pada laporan naratif A3.0 sebelumnya, metode `buildTextPrompt` dan `buildVisionPrompt` sempat dirangkum dalam satu nomor butir sehingga jumlah `DEFINITELY_DEAD` tertulis 11 (padahal pada CSV terdapat 12 baris metode terpisah).
2. **Koreksi Jumlah Metode `ACTIVE`:** Pada ringkasan tabel A3.0 sebelumnya tertulis 11 metode aktif, padahal jumlah metode aktif riil adalah 10 metode.
3. **Akuntansi Baris Kode Presisi (*Strict Lines vs Non-Method Lines*):** Pada A3.0, persentase dihitung terhadap total baris berkas tanpa membedakan baris di dalam tubuh metode dengan baris di luar rentang metode (header, jeda/docblock antarmetode, dan footer penutup class).

Rekonsiliasi ini memberikan akuntansi matematis dengan toleransi selisih nol (*zero difference*).

---

## 2. Akuntansi Baris Kode dan Konvensi Penghitungan

### A. Konvensi Penghitungan Baris
1. **Strict Method Lines (Rentang Tubuh Metode):**
   - Dihitung dari baris deklarasi metode (`public/protected function ...`) hingga kurung kurawal penutup (`}`) inklusif: `EndLine - StartLine + 1`.
   - Mengikuti hasil inspeksi PHP Reflection `ReflectionMethod::getStartLine()` dan `ReflectionMethod::getEndLine()`.
2. **Expanded Method Lines (Termasuk PHPDoc):**
   - Dihitung dari baris awal blok komentar dokumentasi (`/**`) sebelum metode hingga kurung kurawal penutup (`}`).
3. **Non-Method Lines (Baris di Luar Definisi Metode):**
   - **Header Berkas (Baris 1–36):** Tag PHP, namespace, deklarasi import (`use`), deklarasi class, konstanta class, dan properti class (`$aiManager`, `$progressReporter`, `$cancellationChecker`, dll.) = **36 baris**.
   - **Jeda Antarmetode / Inter-Method Gaps (Baris 37–6574):** Blok komentar PHPDoc di atas metode dan baris kosong pemisah antar metode = **145 baris**.
   - **Footer Berkas (Baris 6575):** Kurung kurawal penutup class `AiInspectionService` (`}`) = **1 baris**.
   - **Subtotal Baris Non-Metode:** $36 + 145 + 1 =$ **182 baris**.

### B. Tabel Rekonsiliasi Distribusi Baris Kode

| Kategori | Definisi Status | Jml Metode | Strict Method Lines | % thd Baris Metode (Denom: 6.393) | % thd Total Berkas (Denom: 6.575) | Expanded Lines (inc. PHPDoc) |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: |
| **`DEFINITELY_DEAD`** | 0 pemanggil di aplikasi & test; 0 dynamic call | **12** | **5.596** | **87,53%** | **85,11%** | 5.665 |
| **`TEST_ONLY`** | Hanya dipanggil oleh test unit (via mock/reflection) | **3** | **382** | **5,98%** | **5,81%** | 390 |
| **`ACTIVE`** | Dipanggil langsung oleh job/controller aktif | **10** | **395** | **6,18%** | **6,01%** | 408 |
| **`PUBLIC_CONTRACT`** | Query method publik & konstanta domain | **4** | **20** | **0,31%** | **0,30%** | 20 |
| **`POSSIBLY_INDIRECT`** | - | **0** | **0** | **0,00%** | **0,00%** | 0 |
| **`UNRESOLVED`** | - | **0** | **0** | **0,00%** | **0,00%** | 0 |
| **SUBTOTAL METODE** | Seluruh 29 metode di class | **29** | **6.393** | **100,00%** | **97,23%** | 6.483 |
| **NON-METHOD LINES** | Header (36), Gaps (145), Footer (1) | - | **182** | - | **2,77%** | - |
| **TOTAL BERKAS** | `app/Services/AiInspectionService.php` | **29** | **6.575** | - | **100,00%** | **6.575** |

> [!NOTE]
> **Verifikasi Matematika:**  
> $\text{Strict Lines (6.393)} + \text{Non-Method Lines (182)} = \text{Total Baris Fisik Berkas (6.575)}$.  
> Selisih perhitungan = **0 baris** (100% konsisten).

---

## 3. Matriks Rekonsiliasi 29 Metode Lengkap

Seluruh 29 metode diurutkan secara kronologis berdasarkan urutan baris di dalam file [`app/Services/AiInspectionService.php`](file:///c:/laragon/www/otomasi-publikasi-bps/app/Services/AiInspectionService.php):

| No | Nama Metode | Rentang Baris (Strict) | Jml Baris (Strict) | Jml Baris (inc. Doc) | Visibility | Klasifikasi | Pemanggil Langsung | Pemanggilan Test | Status / Rekomendasi A3.1 |
|:---:|:---|:---:|:---:|:---:|:---:|:---:|:---|:---|:---|
| 1 | `isAiTextDependentRule` | 37–40 | 4 | 4 | public static | `PUBLIC_CONTRACT` | Tidak ada pemanggil langsung | Tidak ada di test | Pertahankan (Domain Helper) |
| 2 | `isAiTextAvailable` | 42–45 | 4 | 4 | public | `PUBLIC_CONTRACT` | Tidak ada pemanggil langsung | Tidak ada di test | Pertahankan (Query Method) |
| 3 | `isGeminiQuotaExhausted` | 47–54 | 8 | 8 | public | `PUBLIC_CONTRACT` | Tidak ada pemanggil langsung | Tidak ada di test | Pertahankan (Query Method) |
| 4 | `setProgressReporter` | 73–76 | 4 | 4 | public | `ACTIVE` | `RunPublicationInspectionJob.php` (L113, L208) | `RunPublicationInspectionJobTest.php` | **WAJIB DIPERTAHANKAN** |
| 5 | `setCancellationChecker` | 83–86 | 4 | 4 | public | `ACTIVE` | `RunPublicationInspectionJob.php` (L108, L209) | `RunPublicationInspectionJobTest.php` | **WAJIB DIPERTAHANKAN** |
| 6 | `checkCancellation` | 88–93 | 6 | 6 | public | `ACTIVE` | Checkpoints di batching/persisting | Diverifikasi di feature tests | **WAJIB DIPERTAHANKAN** |
| 7 | `reportProgress` | 95–100 | 6 | 6 | protected | `ACTIVE` | Reporter internal antar tahap | Diverifikasi di feature tests | **WAJIB DIPERTAHANKAN** |
| 8 | `__construct` | 102–118 | 17 | 17 | public | `ACTIVE` | Laravel Service Container / DI | Seluruh feature & unit tests | **WAJIB DIPERTAHANKAN** |
| 9 | `getDynamicRuleEvaluator` | 120–123 | 4 | 4 | public | `PUBLIC_CONTRACT` | Tidak ada pemanggil langsung | Tidak ada di test | Pertahankan (Accessor) |
| 10 | `setDynamicRuleEvaluator` | 125–129 | 5 | 5 | public | `TEST_ONLY` | Tidak ada pemanggil di app | `AiProviderConfigurationTest.php` (L38) | **PERTAHANKAN** (Mock Injector) |
| 11 | `getSettings` | 134–137 | 4 | 7 | public | `ACTIVE` | `AiSettingsController`, `DocumentController` | `AdminAiSettingsConfigurationTest` | **WAJIB DIPERTAHANKAN** |
| 12 | `saveSettings` | 142–145 | 4 | 7 | public | `ACTIVE` | `AiSettingsController` (POST `/admin/ai-settings`) | `AdminAiSettingsConfigurationTest` | **WAJIB DIPERTAHANKAN** |
| 13 | `testConnection` | 150–153 | 4 | 7 | public | `ACTIVE` | `AiSettingsController` (POST `/admin/ai-settings/test`) | `AiProviderConfigurationTest` | **WAJIB DIPERTAHANKAN** |
| 14 | `inspect` | 159–368 | 210 | 214 | public | `ACTIVE` | `RunPublicationInspectionJob.php` (L168) | >20 feature & unit test suite | **WAJIB DIPERTAHANKAN** (Core) |
| 15 | `inspectWithGemini` | 373–423 | 51 | 54 | protected | `DEFINITELY_DEAD` | **NIHIL (0)** | **NIHIL (0)** | **KANDIDAT PEMBERSIHAN A3.1** |
| 16 | `inspectWithLocalDualAi` | 435–589 | 155 | 160 | protected | `TEST_ONLY` | Hanya `inspectWithOllama` (L722) | `GeminiQuotaGuardInspectionTest.php` (L291 via Reflection) | **Refactor Test Dulu di A3.1** |
| 17 | `attachEvidence` | 596–715 | 120 | 125 | protected | `DEFINITELY_DEAD` | Hanya 4 evaluator statis legasi | **NIHIL (0)** | **KANDIDAT PEMBERSIHAN A3.1** |
| 18 | `inspectWithOllama` | 720–723 | 4 | 7 | protected | `DEFINITELY_DEAD` | **NIHIL (0)** | **NIHIL (0)** | **KANDIDAT PEMBERSIHAN A3.1** |
| 19 | `parseJsonSafe` | 728–741 | 14 | 17 | protected | `DEFINITELY_DEAD` | **NIHIL (0)** | **NIHIL (0)** | **KANDIDAT PEMBERSIHAN A3.1** |
| 20 | `buildTextPrompt` | 747–800 | 54 | 58 | protected | `DEFINITELY_DEAD` | **NIHIL (0)** | **NIHIL (0)** | **KANDIDAT PEMBERSIHAN A3.1** |
| 21 | `buildVisionPrompt` | 806–859 | 54 | 58 | protected | `DEFINITELY_DEAD` | **NIHIL (0)** | **NIHIL (0)** | **KANDIDAT PEMBERSIHAN A3.1** |
| 22 | `buildPrompt` | 865–898 | 34 | 38 | protected | `DEFINITELY_DEAD` | Hanya `inspectWithGemini` (L379) | **NIHIL (0)** | **KANDIDAT PEMBERSIHAN A3.1** |
| 23 | `evaluateDocumentStructureRules` | 910–2884 | 1.975 | 1.985 | protected | `DEFINITELY_DEAD` | **NIHIL (0)** | **NIHIL (0)** | **KANDIDAT PEMBERSIHAN A3.1** |
| 24 | `evaluateCoverAndLayoutRules` | 2890–3755 | 866 | 870 | protected | `DEFINITELY_DEAD` | **NIHIL (0)** | **NIHIL (0)** | **KANDIDAT PEMBERSIHAN A3.1** |
| 25 | `evaluateFrontMatterRules` | 3767–4464 | 698 | 708 | protected | `DEFINITELY_DEAD` | **NIHIL (0)** | **NIHIL (0)** | **KANDIDAT PEMBERSIHAN A3.1** |
| 26 | `evaluateContentPagesRules` | 4477–5628 | 1.152 | 1.163 | protected | `DEFINITELY_DEAD` | **NIHIL (0)** | **NIHIL (0)** | **KANDIDAT PEMBERSIHAN A3.1** |
| 27 | `evaluateBackMatterRules` | 5638–6211 | 574 | 582 | protected | `DEFINITELY_DEAD` | **NIHIL (0)** | **NIHIL (0)** | **KANDIDAT PEMBERSIHAN A3.1** |
| 28 | `mergeAndEnrichFindings` | 6216–6437 | 222 | 225 | protected | `TEST_ONLY` | **NIHIL di App Produksi** | `GeminiQuotaGuardInspectionTest.php` (L174, L233, L309, L377 via Reflection) | **Refactor Test Dulu di A3.1** |
| 29 | `saveFindings` | 6439–6574 | 136 | 136 | protected | `ACTIVE` | `inspect()` (L362) | `GeminiQuotaGuardInspectionTest.php` (L330 via Reflection) | **WAJIB DIPERTAHANKAN** |

---

## 4. Verifikasi Ulang Bukti Metode DEFINITELY_DEAD

Pemeriksaan komprehensif dilakukan pada seluruh 709 file kode dan dokumen dalam workspace PATIH (meliputi direktori `app/`, `tests/`, `routes/`, `config/`, `database/`, dan `resources/`):

1. **Nihil Pemanggil Statis / Teks Langsung:**
   - Tidak ada satu pun kemunculan nama dari 12 metode `DEFINITELY_DEAD` di seluruh file aplikasi produksi maupun file pengujian.
   - Satu-satunya kemunculan nama metode adalah di dalam berkas definisi aslinya (`AiInspectionService.php`) dan artefak laporan analisis A0/A3.
2. **Nihil Pemanggilan Dinamis / Reflection:**
   - Pencarian pola pemanggilan dinamis (`$this->{...}`, `$this->$var`, `call_user_func`, `ReflectionMethod`) di seluruh codebase membuktikan bahwa PHP Reflection terhadap `AiInspectionService` **hanya ada di satu file**: `tests/Unit/GeminiQuotaGuardInspectionTest.php`.
   - Metode yang dipanggil via Reflection di file test tersebut hanyalah:
     - `mergeAndEnrichFindings` (diklasifikasikan sebagai `TEST_ONLY`)
     - `inspectWithLocalDualAi` (diklasifikasikan sebagai `TEST_ONLY`)
     - `saveFindings` (diklasifikasikan sebagai `ACTIVE`)
   - Tidak ada satu pun dari 12 metode `DEFINITELY_DEAD` yang dipanggil melalui Reflection.
3. **Konfirmasi Cascading Dead Code:**
   - `attachEvidence` (120 baris) hanya dipanggil oleh baris 3750 (`evaluateCoverAndLayoutRules`), baris 4459 (`evaluateFrontMatterRules`), baris 5622 (`evaluateContentPagesRules`), dan baris 6205 (`evaluateBackMatterRules`).
   - `buildPrompt` (34 baris) hanya dipanggil oleh baris 379 (`inspectWithGemini`).
   - Karena seluruh pemanggilnya adalah dead code, maka kedua helper ini terkonfirmasi 100% sebagai cascading dead code.
4. **Verifikasi Tidak Ada State Mutation atau Efek Samping:**
   - Kelima metode evaluator statis (`evaluateDocumentStructureRules` s.d. `evaluateBackMatterRules`) beroperasi murni secara fungsional terhadap argumen `$pdf`, `$textBlocks`, dan `$metadata`.
   - Tidak ada modifikasi properti instance (`$this->...`).
   - Seluruh aturan yang sebelumnya dievaluasi secara statis pada kelima metode tersebut kini telah ditangani secara penuh oleh aturan dinamis di [`DynamicAiRuleEvaluator`](file:///c:/laragon/www/otomasi-publikasi-bps/app/Services/DynamicAiRuleEvaluator.php).

---

## 5. Keputusan Kesiapan Implementasi A3.1

### A. Keputusan untuk Kelompok `DEFINITELY_DEAD` (Batch 1 — Siap Dipertimbangkan)
Kelompok **12 metode `DEFINITELY_DEAD`** (5.596 baris strict / 5.665 baris with docblock) telah **sepenuhnya terbukti memenuhi syarat** untuk batch penghapusan pertama pada tahap A3.1:
- **Jumlah Metode Terverifikasi:** 12 metode.
- **Total Baris yang Terbukti:** 5.596 baris strict (85,11% dari file).
- **Dependensi Terkait:** Helper lokal `attachEvidence` dan `buildPrompt`.
- **Risiko Aplikasi:** **NIL (Nol)**. Tidak ada alur eksekusi aplikasi yang melewati metode-metode ini.
- **Risiko Test Suite:** Tidak ada pengujian otomatis yang menyentuh ke-12 metode ini.

### B. Keputusan untuk Kelompok `TEST_ONLY` (Batch 2 — Pembersihan Bersyarat)
Dua metode protected:
- `inspectWithLocalDualAi` (155 baris)
- `mergeAndEnrichFindings` (222 baris)

**DILARANG dimasukkan ke dalam Batch 1 penghapusan**, karena:
- Metode-metode ini dipanggil secara eksplisit melalui Reflection di `tests/Unit/GeminiQuotaGuardInspectionTest.php`.
- Jika dihapus tanpa pemutakhiran test, pengujian tersebut dipastikan akan gagal (*ReflectionException: Method does not exist*).
- **Rencana A3.1 Batch 2:** Perbarui `GeminiQuotaGuardInspectionTest.php` agar memvalidasi pipeline dinamis modern terlebih dahulu, baru kemudian kedua metode ini dapat dihapus secara aman.

Metode `setDynamicRuleEvaluator` (5 baris) **Wajib Dipertahankan** secara permanen sebagai mock-injector pengujian unit.

### C. Test Suite yang Wajib Dijalankan Pasca-Implementasi A3.1
Meskipun bukti audit menunjukkan 12 metode `DEFINITELY_DEAD` tidak memiliki pemanggil, pengujian menyeluruh berikut **wajib dijalankan dan divalidasi hasilnya** pada tahap eksekusi A3.1:
1. `tests/Unit/DynamicAiRuleEvaluatorTest.php` (Validasi engine aturan dinamis tetap berfungsi normal).
2. `tests/Feature/DynamicAiInspectionPipelineIntegrationTest.php` (Validasi pipeline inspeksi end-to-end).
3. `tests/Feature/OperationalPublicationInspectionWorkflowTest.php` (Validasi workflow reviewer dan applicant).
4. `tests/Feature/BackgroundInspectionNavigationTest.php` (Validasi eksekusi background job dan pelaporan progres).
5. `tests/Feature/AdminAiSettingsConfigurationTest.php` (Validasi endpoint konfigurasi AI admin tetap berfungsi).
6. Seluruh suite pengujian fitur dan unit (`php artisan test`).
