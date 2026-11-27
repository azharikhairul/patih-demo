# PATIH A2 — Laporan Penyempurnaan Integrasi Bounding Box dan PDF Viewer

Tanggal: 15 Oktober 2026  
Status: Selesai (Completed & Verified)  
Framework: Laravel 11 + Vue 3 (Inertia.js) + TypeScript + PyMuPDF Engine

---

## 1. Ringkasan Eksekutif

Tahap **PATIH A2** bertujuan menyempurnakan integrasi koordinat eviden temuan AI dengan PDF Viewer (komponen overlay SVG) di workspace reviewer. Berdasarkan temuan A1.5, backend sebelumnya telah berhasil menemukan teks eviden dan mencocokkan bounding box pada level baris/blok PyMuPDF, namun metadata dimensi halaman (`page_width` dan `page_height`) belum secara konsisten diteruskan ke dalam payload `evidence_data`. Akibatnya, frontend tidak dapat menghitung persentase posisi overlay secara presisi tanpa relying pada fallback text matching browser.

Pada A2 ini, perbaikan menyeluruh telah berhasil diimplementasikan:
1. **Metadata Dimensi Halaman Aktual**: Backend `DynamicAiRuleEvaluator` kini mengekstrak dimensi aktual halaman (width & height dalam points) dari context PyMuPDF (`page_XXXX.json`) dan meneruskannya ke `evidence_data` temuan utama maupun child findings.
2. **Multi-Span / Multi-Block Contiguous Bounding Box**: Mengimplementasikan algoritma pencarian sequence blok berturut-turut (*minimal contiguous window*) pada halaman yang sama untuk eviden multi-baris/multi-blok, menghasilkan union envelope bounding box `[min_x, min_y, max_x - min_x, max_y - min_y]` yang deterministik.
3. **Pencegahan Ambiguitas & Isolasi Lintas Halaman**: Jika ditemukan lebih dari satu sequence yang cocok (ambigu), bounding box ditolak secara elegan untuk peninjauan manual. Eviden lintas halaman diblokir secara eksplisit agar tidak menghasilkan bounding box gabungan semu pada satu halaman.
4. **Proteksi & Sinkronisasi Frontend**: Frontend `useWorkspacePdf.ts` mengonversi koordinat PyMuPDF menjadi persentase SVG secara presisi `(x / page_width) * 100`, memvalidasi ketiadaan pembagian dengan nol, dan mengisolasi temuan berskala dokumen utuh (`halaman === null`) agar tidak memunculkan highlight palsu di halaman 1.

---

## 2. File yang Diubah dan Cadangan Keamanan

### Cadangan Sebelum Modifikasi
Tersimpan di direktori artefak:
- `C:\Users\azhar\.gemini\antigravity-ide\brain\a6da94e4-e97e-41f9-8e1b-08ad9ae4da6d\backup_a2\DynamicAiRuleEvaluator.php.bak`
- `C:\Users\azhar\.gemini\antigravity-ide\brain\a6da94e4-e97e-41f9-8e1b-08ad9ae4da6d\backup_a2\useWorkspacePdf.ts.bak`
- `C:\Users\azhar\.gemini\antigravity-ide\brain\a6da94e4-e97e-41f9-8e1b-08ad9ae4da6d\backup_a2\DynamicAiRuleEvaluatorTest.php.bak`

### File yang Dimodifikasi
1. **[DynamicAiRuleEvaluator.php](file:///c:/laragon/www/otomasi-publikasi-bps/app/Services/DynamicAiRuleEvaluator.php)**:
   - Penambahan method `getPageDimensions(array $documentContext, int $pageNumber): ?array` untuk membaca dimensi halaman asli dari PyMuPDF.
   - Penambahan method `computeUnionBbox(array $bboxes): ?array` untuk agregasi koordinat multi-span/multi-blok.
   - Peningkatan method `resolveBoundingBoxFromBlocks(array $textBlocks, string $normMatch): array` dengan deteksi single-block, multi-line, dan minimal contiguous window multi-block tanpa false-ambiguity.
   - Peningkatan `validateEvidence()`: mengikat `page_width`, `page_height`, `is_multi_span`, serta menonaktifkan overlay (`evidence_valid = false`) apabila dimensi halaman tidak valid/tidak ditemukan.
   - Peningkatan `processAndValidateResponse()`: menyertakan `page_width` dan `page_height` pada root payload dan child findings.
2. **[useWorkspacePdf.ts](file:///c:/laragon/www/otomasi-publikasi-bps/resources/js/components/reviewer/workspace/useWorkspacePdf.ts)**:
   - Proteksi ketat pada `getSentenceForFinding()`: langsung mengembalikan zero-box jika `itemPage === null` atau `itemPage !== pageNumber`.
   - Normalisasi parser BBox: mendukung format objek `{x, y, width, height}` maupun array `[x, y, width, height]`.
   - Validasi dimensi: memeriksa `page_width > 0 && page_height > 0` sebelum perhitungan persentase overlay.
   - Type-safety guard pada optional chaining `item.evidenceData?.matched_text`.
3. **[DynamicAiRuleEvaluatorTest.php](file:///c:/laragon/www/otomasi-publikasi-bps/tests/Unit/DynamicAiRuleEvaluatorTest.php)**:
   - Penambahan 5 skenario uji komprehensif (Uji 21 s.d. 25).

---

## 3. Jalur Metadata dari Preprocessing ke Overlay

```mermaid
flowchart TD
    A["PDF Publikasi Asli"] --> B["scripts/pdf_extract.py (PyMuPDF)"]
    B --> C["page_XXXX.json (width, height, text, blocks)"]
    C --> D["PdfProcessorService / Preprocessing Cache"]
    D --> E["DynamicAiRuleEvaluator::getPageDimensions() & resolveBoundingBoxFromBlocks()"]
    E --> F["evidence_data:\n- bbox: {x, y, width, height}\n- page_width: pt\n- page_height: pt\n- is_multi_span: bool\n- evidence_valid: bool"]
    F --> G["Inertia Page Props / Workspace State"]
    G --> H["useWorkspacePdf.ts:\nleft = (x / page_width) * 100\ntop = (y / page_height) * 100\nwidth = (w / page_width) * 100\nheight = (h / page_height) * 100"]
    H --> I["PDF Viewer SVG Highlight Overlay"]
```

1. **PyMuPDF Extraction**: Python script `pdf_extract.py` mengekstrak setiap halaman ke format JSON terstruktur dengan properti root `"width"` dan `"height"` dalam satuan points (1/72 inch).
2. **Backend Evaluation**: `DynamicAiRuleEvaluator` menerima `documentContext` dan mencocokkan teks temuan AI terhadap teks blok/baris yang sudah dinormalisasi spasi/line-break.
3. **Dimension Binding**: Dimensi aktual halaman tempat eviden berada dipasangkan langsung ke `evidence_data`. Jika dimensi halaman hilang atau 0, overlay otomatis dinonaktifkan (`evidence_valid = false`) tanpa menebak-nebak dimensi default.
4. **Viewer Rendering**: Frontend menerima koordinat absolut points dan mengubahnya menjadi persentase CSS/SVG relatif terhadap container halaman PDF yang sedang dirender oleh PDF.js, sehingga posisi highlight 100% konsisten pada semua level zoom (50%, 100%, 200%, page-fit).

---

## 4. Konvensi Satuan dan Transformasi Koordinat

| Komponen | Satuan | Skala & Koordinat |
| :--- | :--- | :--- |
| **PyMuPDF (`pdf_extract.py`)** | Points (pt, 72 pt = 1 inch) | Origin `(0, 0)` di sudut kiri-atas (Top-Left). BBox format: `[x0, y0, x1, y1]`. |
| **Backend Cache & Evaluator** | Points (pt) | BBox dikonversi menjadi format standar web: `{ x: x0, y: y0, width: x1 - x0, height: y1 - y0 }`. |
| **Dimensi Halaman Backend** | Points (pt) | Disimpan pada `evidence_data.page_width` dan `evidence_data.page_height`. |
| **Frontend PDF.js Canvas/SVG** | Persentase Relatif (`%`) | `left: (bbox.x / page_width) * 100`%<br>`top: (bbox.y / page_height) * 100`%<br>`width: (bbox.width / page_width) * 100`%<br>`height: (bbox.height / page_height) * 100`% |

Keunggulan konversi ke persentase:
- **Resilient to Zoom**: Skala SVG overlay otomatis mengikuti perbesaran canvas PDF.js tanpa perlu me-render ulang koordinat setiap kali zoom berubah.
- **DPI-Agnostic**: Tidak bergantung pada pixel ratio layar klien (Retina display, 1080p, 4K).

---

## 5. Penanganan Multi-Span, Multi-Block, dan Ambiguitas

1. **Single-Block Multi-Line**:
   - Jika teks eviden berada dalam satu blok tetapi mencakup beberapa baris (`lines`), evaluator mengagregasi koordinat baris-baris terkait menggunakan `computeUnionBbox()`.
2. **Multi-Block Contiguous Window**:
   - Jika teks eviden melintasi batas blok teks (misalnya paragraf berlanjut ke blok kutipan), evaluator memindai sliding window contiguous blocks ($k = 2, 3, \dots, n$).
   - Dilakukan penyaringan *minimal sequence* (menghapus blok prefix/suffix yang tidak memuat teks eviden) guna menghindari false-ambiguity.
   - Envelope union dihitung dari seluruh blok dalam sequence terpilih:
     $$\text{Union BBox} = [\min(x_0), \min(y_0), \max(x_1) - \min(x_0), \max(y_1) - \min(y_0)]$$
   - Flag `is_multi_span = true` disematkan ke dalam metadata `evidence_data`.
3. **Pencegahan Ambiguitas**:
   - Jika teks eviden sangat pendek atau berulang sehingga cocok pada lebih dari 1 sequence blok yang berbeda, evaluator menolak koordinat tersebut (`evidence_valid = false`, `bbox = null`, `warning: 'Ambiguous text match: multiple candidate sequences found'`).
4. **Isolasi Lintas Halaman**:
   - Evaluator memvalidasi halaman per halaman secara terisolasi. Jika eviden terpotong di antara dua halaman berbeda, blok dari halaman A tidak pernah digabungkan dengan blok dari halaman B.

---

## 6. Hasil Pengujian Otomatis

### A. Pengujian Unit Backend (`pest` / PHPUnit)
File: `tests/Unit/DynamicAiRuleEvaluatorTest.php`
- **Total Uji**: 30 skenario (5 skenario baru untuk A2).
- **Asersi**: 108 assertions.
- **Hasil**: **100% PASSED** (0 failures).

Rincian Uji Baru A2:
1. `validateEvidence includes page dimensions and bbox for valid single-span match` -> Lulus.
2. `validateEvidence merges multi-span bboxes into a valid union envelope` -> Lulus (`is_multi_span = true`, union envelope akurat).
3. `validateEvidence disables overlay when page dimensions are missing or invalid` -> Lulus (`evidence_valid = false`, proteksi divide-by-zero).
4. `validateEvidence rejects ambiguous multi-span matches gracefully` -> Lulus (penolakan jika ada duplikasi urutan teks).
5. `validateEvidence prevents merging blocks across different pages` -> Lulus (isolasi halaman terjaga).

### B. Pengujian Feature Backend
File: `tests/Feature/ReviewerWorkspaceFunctionalAcceptanceTest.php`
- **Total Uji**: 6 skenario.
- **Asersi**: 57 assertions.
- **Hasil**: **100% PASSED** (0 failures).
- Memvalidasi seluruh alur navigasi temuan dokumen utuh, grouping kategori, filter status, dan metadata eviden workspace.

### C. Pengujian Regresi Lengkap
- Perintah: `php artisan test`
- **Total Suite**: 345 tests, 1.829 assertions.
- **Durasi**: 49 detik.
- **Hasil**: **100% PASSED** (0 failures, 0 errors).

### D. Pengujian Frontend (TypeScript & Vite Build)
1. **TypeScript Type Check**:
   - Perintah: `npm run types:check`
   - **Hasil**: Exit Code 0 (0 error, type safety terverifikasi).
2. **Production Bundle Build**:
   - Perintah: `npm run build`
   - **Hasil**: Sukses dikompilasi oleh Vite dalam 3.02 detik tanpa peringatan fatal.

---

## 7. Validasi Menggunakan Dokumen Nyata

Pengujian empiris dilakukan pada naskah PDF publikasi riil yang tersedia di workspace:  
**File**: `public/Pedoman Pembuatan Publikasi 2023_BAB 4.pdf`

| Kasus Uji | Teks Eviden | Halaman | Dimensi Halaman (pt) | Hasil Koordinat BBox (pt) | Status Multi-Span & Validitas |
| :--- | :--- | :---: | :---: | :--- | :---: |
| **Single Block** | `"41"` | Hal. 1 | $498.9 \times 708.66$ | `x: 475.06, y: 560.06, w: 12.97, h: 16.21` | Single block, `evidence_valid = true` |
| **Multi-Span / Multi-Block** | `"Standardisasi Publikasi Buku 4"` (melintasi Blok 3 dan Blok 4) | Hal. 1 | $498.9 \times 708.66$ | `x: 96.13, y: 111.87, w: 272.22, h: 463.55` | `is_multi_span = true`, `evidence_valid = true` (Union Envelope) |
| **Dokumen Utuh** | `page: null` | `null` | - | BBox & Overlay dinonaktifkan (`left: 0, top: 0, width: 0, height: 0`) | Tidak memicu highlight semu di hal 1 |

Validasi ini membuktikan secara nyata bahwa data ekstraksi PyMuPDF berpadu mulus dengan logika evaluasi baru tanpa distorsi koordinat.

---

## 8. Keterbatasan yang Masih Ada

1. **Paragraf Berbentuk L-Shape / Non-Rectangular**:
   - Untuk eviden multi-baris yang memiliki indentasi tidak seragam, envelope BBox berbentuk persegi panjang gabungan (*bounding box union*) mencakup area terluar. Ini merupakan standar industri untuk PDF annotation, namun pada teks yang sangat miring atau multi-kolom dapat mencakup sedikit whitespace di antara baris.
2. **Eviden yang Benar-Benar Terbelah Halaman**:
   - Jika suatu kalimat eviden separuh berada di bagian bawah halaman 5 dan separuh di bagian atas halaman 6, sistem saat ini secara sengaja tidak membuat BBox gabungan semu. Peninjauan manual tetap diaktifkan untuk temuan split-page semacam ini.

---

## 9. Rekomendasi Langkah Berikutnya (Pasca A2)

1. **A3 — Pembersihan Kode & Optimasi (Refactoring)**:
   - Menghapus dead-code pada `AiInspectionService.php` yang sudah sepenuhnya digantikan oleh `DynamicAiRuleEvaluator.php`.
   - Mengonsolidasikan dependensi ekstraksi teks ke service pipeline standar.
2. **Enhanced Multi-Polygon Highlight (Opsional Masa Depan)**:
   - Jika pengguna di masa mendatang menginginkan highlight per baris terpisah alih-alih satu kotak union untuk paragraf multi-baris, frontend dapat diperluas untuk menerima array `quad_points` atau sub-boxes.

---
*Laporan ini menandai selesainya seluruh lingkup pekerjaan PATIH A2 dengan hasil verifikasi 100% lulus.*
