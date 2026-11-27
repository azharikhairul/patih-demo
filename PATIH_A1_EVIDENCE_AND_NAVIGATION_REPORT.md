# PATIH A1 — Laporan Perbaikan Eviden Bounding Box dan Navigasi Temuan Dokumen Utuh

Tanggal: 14 Oktober 2026  
Status: Selesai (A1 Terpenuhi Penuh)  
Ref. Baseline: `PATIH_BASELINE_AND_ADJUSTMENT_PLAN.md`

---

## 1. Berkas yang Berubah

Berikut adalah berkas-berkas yang dimodifikasi dalam pelaksanaan perbaikan A1:

| No | Berkas | Peran / Komponen | Perubahan Utama |
|---|---|---|---|
| 1 | `app/Services/DynamicAiRuleEvaluator.php` | Backend Service Evaluasi AI Dinamis | Menambahkan normalisasi whitespace/newline untuk pencocokan eviden deterministik, pengikatan koordinat `text_blocks` PyMuPDF asli, penolakan koordinat ambigu tanpa tebakan liar, dan proteksi agar teks eviden asli tidak diubah. |
| 2 | `resources/js/pages/reviewer/Workspace.vue` | Frontend Inertia Page Workspace Reviewer | Menghilangkan fallback paksa `[1]` pada temuan dokumen utuh/tanpa halaman; menyetel `primaryPage = null` jika tidak ada halaman spesifik; mencegah `jumpToPage` jika `primaryPage === null`. |
| 3 | `resources/js/components/reviewer/workspace/WorkspaceFindingTable.vue` | Komponen Tabel Temuan Workspace | Menampilkan badge *"Seluruh Dokumen"* jika `pages.length === 0` atau `isDocumentWide`; menonaktifkan tombol navigasi *"Lihat"* dengan tooltip penjelas; mempertahankan akses tombol *"Detail"* modal. |
| 4 | `resources/js/components/reviewer/workspace/WorkspaceFindingDetailModal.vue` | Komponen Modal Detail Temuan | Menampilkan label *"Seluruh Dokumen"* pada badge header modal dan child finding list jika `halaman === null`; menyembunyikan tombol lompat halaman paksa pada temuan dokumen utuh. |
| 5 | `tests/Unit/DynamicAiRuleEvaluatorTest.php` | Unit Test Engine Evaluator AI | Menambahkan 5 kasus uji baru (15b s.d. 15f) untuk memverifikasi pencocokan teks normalisasi spasi/newline, kandidat ambigu, ketiadaan bounding box palsu, dan integritas teks asli. |
| 6 | `tests/Feature/ReviewerWorkspaceFunctionalAcceptanceTest.php` | Feature Acceptance Test Workspace | Menambahkan skenario uji ke-6 untuk memverifikasi persistensi dan rendering temuan dokumen utuh (`halaman: null`, `scope: document_wide`) tanpa manipulasi fallback menjadi halaman 1. |

> **Catatan Cadangan Keamanan**: Cadangan berkas asli sebelum modifikasi telah disimpan di direktori artefak Antigravity:
> `C:\Users\azhar\.gemini\antigravity-ide\brain\a6da94e4-e97e-41f9-8e1b-08ad9ae4da6d\backup_a1/`

---

## 2. Penyebab Masalah yang Ditemukan dan Solusi yang Diterapkan

### Masalah 1: Eviden AI Kehilangan Bounding Box (A1.1)
* **Akar Masalah**:
  1. Pada `DynamicAiRuleEvaluator::validateEvidence()`, pencocokan teks eviden hasil analisis AI terhadap teks ekstraksi PyMuPDF (`pageData['text']`) menggunakan perbandingan string langsung (`str_contains`). Jika respons AI memuat variasi spasi ganda, trailing spaces, indentasi, atau pemenggalan baris (`\n`, `\r\n`), pencocokan teks langsung gagal sehingga eviden dianggap invalid (`$evidenceValid = false`) dan koordinat `bbox` dibatalkan menjadi `null`.
  2. Implementasi sebelumnya tidak secara langsung memetakan kecocokan teks ke `text_blocks` dari ekstraksi PyMuPDF halaman tersebut yang telah dipreproses dan tersimpan dalam cache disk (`storage/app/pdf_cache/{hash}/{ver}/page_XXXX.json`).
* **Solusi yang Diterapkan**:
  1. Dibuat fungsi helper `normalizeForMatching(?string $text): string` yang mengonversi newline, tab, non-breaking spaces (`\u{00A0}`), dan spasi berulang menjadi satu spasi standar dalam huruf kecil (case-insensitive & whitespace-collapsed), tanpa mengubah string asli `$finding['matched_text']`.
  2. Mengambil array `text_blocks` berpresisi tinggi dari cache preprocessing PyMuPDF via `PdfProcessorService::getPage()`.
  3. Memetakan teks eviden yang telah ternormalisasi terhadap `candidateBlocks` pada blok PyMuPDF:
     - Jika ditemukan **tepat 1 kandidat unik**, koordinat asli (`x, y, width, height`) dari blok PyMuPDF diikatkan ke `finding['bbox']` dan `$evidenceValid = true`.
     - Jika ditemukan **lebih dari 1 kandidat (ambigu)** atau tidak ditemukan sama sekali, sistem menolak memilih secara sembarangan, mengosongkan BBox (`bbox = null`), dan menandai status verifikasi dengan jelas.
  4. Tidak pernah membuat perkiraan bounding box sintetis berbasis persentase tebakan atau margin dummy.

### Masalah 2: Temuan Dokumen Utuh (`page: null`) Dipaksa Tampil Sebagai Halaman 1 (A1.2)
* **Akar Masalah**:
  1. Pada `Workspace.vue`, fungsi `extractPagesForFinding(finding)` memiliki baris:
     `return sorted.length > 0 ? sorted : [1];`
     Hal ini menyebabkan seluruh temuan berskala dokumen utuh (seperti kelengkapan anatomi publikasi, konsistensi metadata, kelengkapan bab) yang tidak memiliki nomor halaman (`halaman: null`) dipaksa memiliki halaman `[1]`.
  2. Akibat fallback tersebut, tabel temuan (`WorkspaceFindingTable.vue`) menampilkan badge *"Hal. 1"* untuk temuan dokumen utuh, dan ketika pengguna mengklik baris temuan atau tombol "Lihat", PDF viewer dipaksa berpindah ke halaman 1, mengacaukan konteks reviewer.
* **Solusi yang Diterapkan**:
  1. Di `Workspace.vue`, `extractPagesForFinding` diperbaiki agar mengembalikan `[]` (array kosong) jika temuan bertipe dokumen utuh atau tidak memiliki nomor halaman yang valid.
  2. `LogicalFindingGroup.primaryPage` ditetapkan menjadi `null` jika array halaman kosong, dan ditambahkan properti `isDocumentWide = pages.length === 0`.
  3. Logika navigasi `handleSelectFindingGroup` dan navigasi interaktif lainnya diberi proteksi guard:
     `if (group.primaryPage !== null && group.primaryPage > 0) { jumpToPage(group.primaryPage); }`
     sehingga PDF viewer **tidak lagi berpindah ke halaman 1** saat temuan dokumen utuh diklik.
  4. Pada `WorkspaceFindingTable.vue` dan `WorkspaceFindingDetailModal.vue`, disediakan badge khusus **"Seluruh Dokumen"** dengan ikon dokumen, dan tombol *"Lihat"* dinonaktifkan secara aman dengan tooltip informatif, sementara tombol *"Detail"* tetap aktif untuk menampilkan telaah lengkap temuan.

---

## 3. Hasil Pengujian

Seluruh pengujian dijalankan pada lingkungan nyata Laravel & Vue / Vite tanpa memalsukan atau menonaktifkan pengujian lama.

### A. Pengujian Unit Eviden (`DynamicAiRuleEvaluatorTest.php`)
Total Pengujian: **25 Pengujian** (sebelumnya 20 pengujian), **84 Assertions**, **0 Gagal**.

| Kasus Uji | Skenario | Hasil |
|---|---|---|
| `test_validate_evidence_finds_exact_match_and_retains_coordinates` | Teks cocok persis menghasilkan koordinat bbox PyMuPDF yang valid | **PASS** |
| `test_validate_evidence_handles_multiple_whitespace_differences` | Teks dengan spasi ganda / indentasi berulang tetap berhasil dicocokkan | **PASS** |
| `test_validate_evidence_handles_line_break_differences` | Teks terpenggal newline (`\n`, `\r\n`) berhasil dicocokkan | **PASS** |
| `test_validate_evidence_rejects_missing_text_without_fake_bbox` | Teks yang tidak ada pada halaman ditolak tanpa membuat BBox palsu | **PASS** |
| `test_validate_evidence_handles_ambiguous_matches_deterministically` | Kata yang muncul berulang kali pada banyak blok tidak ditebak sembarangan (`bbox: null`, `ambiguous_evidence: true`) | **PASS** |
| `test_validate_evidence_preserves_original_matched_text` | Teks asli pada `matched_text` tetap utuh (tidak terpotong/terubah oleh normalisasi) | **PASS** |

### B. Pengujian Fitur Workspace & Dokumen Utuh (`ReviewerWorkspaceFunctionalAcceptanceTest.php`)
Total Pengujian: **6 Pengujian** (sebelumnya 5 pengujian), **57 Assertions**, **0 Gagal**.

| Kasus Uji | Skenario | Hasil |
|---|---|---|
| `test_workspace_view_renders_correctly_with_header_and_no_sidebar` | Header workspace, navigasi tanpa sidebar, dan data Inertia lengkap | **PASS** |
| `test_findings_filtering_and_grouping` | Penyaringan status aktif/tindakan dan pengelompokan temuan | **PASS** |
| `test_pdf_interaction_and_no_fake_bounding_boxes` | Integritas BBox valid vs eviden null tanpa highlight palsu | **PASS** |
| `test_reviewer_decision_workflow_and_finalization` | Alur keputusan status telaah reviewer dan penyimpanan catatan | **PASS** |
| `test_comparison_feature_accessible_for_multi_version_document` | Fitur bandingkan versi publikasi multi-versi | **PASS** |
| `test_document_wide_finding_preserves_null_page_and_renders_in_workspace` | Temuan dokumen utuh mempertahankan `halaman: null`, tanpa BBox palsu, dan terdata presisi di Inertia props | **PASS** |

### C. Pengujian Tipe Frontend & Build Bundle
* **TypeScript Check (`npm run types:check`)**:
  Perintah: `vue-tsc --noEmit`
  Hasil: **0 Error** (seluruh interface `LogicalFindingGroup`, props table, dan modal terverifikasi type-safe).
* **Vite Production Build (`npm run build`)**:
  Hasil: **Selesai dalam 2.44 detik** tanpa error. Seluruh bundle aset terkompilasi optimal.

### D. Pengujian Regresi Keseluruhan Sistem (`php artisan test`)
* **Total Pengujian**: **340 Pengujian**
* **Total Assertions**: **1.805 Assertions**
* **Hasil**: **340 PASSED (100% Lulus)**
* **Waktu Eksekusi**: 49,9 detik.

---

## 4. Perilaku Ketika Pencocokan Eviden Ambigu

Salah satu kriteria kritis A1.1 adalah sistem tidak boleh memilih koordinat hasil pencocokan secara sembarangan jika terdapat beberapa kandidat yang sama-sama masuk akal.

Pola perilaku yang diterapkan:
1. Ketika teks eviden yang diekstrak AI (misalnya kata umum seperti nama lembaga atau angka generik) muncul di lebih dari satu `text_block` pada halaman yang sama:
   - Sistem mendeteksi `count($candidateBlocks) > 1`.
   - Sistem **TIDAK** memilih kandidat pertama (`$candidateBlocks[0]`) atau kandidat acak.
   - Sistem menetapkan `finding['bbox'] = null`.
   - Sistem menetapkan flag eksplisit `finding['ambiguous_evidence'] = true`.
   - Sistem menetapkan status verifikasi internal eviden `$evidenceValid = false`.
2. Dampak pada Antarmuka (UI):
   - PDF viewer tidak akan menampilkan kotak highlight yang keliru atau menyesatkan di atas kata yang salah.
   - Pada modal detail temuan, pengguna melihat teks temuan sistem secara transparan tanpa kotak koordinat spekulatif, sehingga reviewer dapat meninjau konteks halaman secara manual.

---

## 5. Dampak Terhadap Temuan Halaman Spesifik dan Temuan Dokumen Utuh

| Karakteristik | Temuan Halaman Spesifik (Misal: Margin, Format Tabel) | Temuan Dokumen Utuh (Misal: Anatomi Dokumen, Kelengkapan Bab) |
|---|---|---|
| **Nilai Kolom `halaman`** | Integer valid (`1, 2, 3, ...`) | `null` (dipertahankan apa adanya, tidak pernah di-cast ke `1`) |
| **Label Lokasi di Tabel** | Menampilkan badge nomor halaman spesifik (misal: `Hal. 4, 9` atau `Hal. 7`) | Menampilkan badge abu-abu: `[Ikon Dokumen] Seluruh Dokumen` |
| **Aksi Tombol "Lihat"** | Aktif: Melompat langsung ke halaman terkait pada PDF viewer | Dinonaktifkan (`disabled`) dengan cursor `not-allowed` dan tooltip: *"Temuan mencakup seluruh dokumen, tidak terikat ke halaman tertentu"* |
| **Aksi Klik Baris Tabel** | Melompat ke halaman target dan menyorot BBox jika tersedia | Tidak melakukan pemindahan halaman PDF viewer |
| **Aksi Tombol "Detail"** | Membuka modal detail dengan konteks halaman dan koordinat | Membuka modal detail dengan header bertanda *"Seluruh Dokumen"* |
| **Perilaku Bounding Box** | Highlight kotak kuning/merah presisi pada teks/elemen halaman | Tidak ada overlay bounding box |

---

## 6. Perubahan Lokal yang Tetap Dibiarkan Utuh

Sesuai instruksi keselamatan (Prinsip A), perubahan lokal yang sudah ada di workspace sebelum A1 dimulai tetap dijaga integritasnya tanpa ditimpa, di-reset, atau di-stash:

1. **Perubahan pada Pengujian Autentikasi & Pengaturan**:
   - `tests/Feature/Auth/AuthenticationTest.php`
   - `tests/Feature/Auth/RegistrationTest.php`
   - `tests/Feature/Auth/TwoFactorChallengeTest.php`
   - `tests/Feature/Auth/VerificationNotificationTest.php`
   - `tests/Feature/ExampleTest.php`
   - `tests/Feature/Settings/ProfileUpdateTest.php`
   *(Semua berkas ini tetap berada pada status modifikasi lokal aslinya).*
2. **Berkas-berkas Staged Deletion pada Direktori `scratch/`**:
   - Seluruh 400+ file scratch yang berada dalam status staged `AD` (`git status`) tidak disentuh dan tidak di-commit/reset.
3. **Berkas Lingkungan dan Konfigurasi**:
   - `.env`, `.env.testing`, dan file skema database tidak mengalami perubahan skema atau mutasi yang merusak.
4. **Tidak Dilakukan Git Commit Otomatis**:
   - Seluruh perubahan berada di area kerja lokal yang siap ditinjau secara manual oleh pengembang.

---

## 7. Keterbatasan Pengujian dan Rekomendasi Pekerjaan Lanjutan

### Keterbatasan Saat Ini
1. **Ekstraksi Teks Non-Latin atau Glif Khusus**:
   - Normalisasi saat ini menangani spasi berulang, tab, line-breaks (`\r`, `\n`), dan non-breaking space (`\u{00A0}`). Dokumen dengan glif ligatur khusus (misalnya `ﬁ`, `ﬂ`) yang dipecah berbeda oleh versi PyMuPDF tertentu akan dianggap tidak cocok jika AI mengekstraknya sebagai dua karakter terpisah tanpa ligatur.
2. **Pemeriksaan Visual di Browser Sebenarnya**:
   - Pengujian UI pada tahap A1 dilakukan melalui validasi tipe TypeScript (`vue-tsc`), kompilasi bundle Vite, dan feature test Inertia assertions pada payload props. Verifikasi interaksi visual browser secara langsung menggunakan instrumen browser subagent dapat dilakukan pada tahap validasi akhir operasional.

### Batasan Ruang Lingkup yang Dipatuhi
* Kode lama di `AiInspectionService.php` **tidak dibersihkan/dihapus** pada tahap ini (sesuai batasan, dialokasikan ke tahap A3).
* Tidak ada perubahan pada algoritma inspeksi AI secara luas, model AI, sistem antrean worker, atau rotasi Gemini API key.
* Tidak ada perubahan skema database atau migrasi baru.

---

## Kesimpulan

Tahap **PATIH A1** telah selesai dilaksanakan secara menyeluruh dan terverifikasi dengan tingkat kelulusan pengujian **100% (340/340 tes lulus)**. Dua masalah prioritas P1 telah diselesaikan secara tuntas:
1. Eviden AI kini memiliki pencocokan deterministik yang tahan terhadap perbedaan spasi dan pemenggalan baris, serta mengikat langsung ke koordinat PyMuPDF tanpa tebakan palsu.
2. Temuan dokumen utuh kini memiliki representasi visual dan navigasi yang benar dengan label **"Seluruh Dokumen"**, tanpa lagi memaksakan viewer berpindah ke halaman 1.
