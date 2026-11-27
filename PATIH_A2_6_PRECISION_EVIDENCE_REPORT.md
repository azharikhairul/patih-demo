# PATIH A2.6 — Laporan Perbaikan Presisi Eviden PDF dan Overlay Reviewer

Tanggal: 15 Oktober 2026  
Status: Selesai (Completed & Verified)  
Framework: Laravel 11 + Vue 3 (Inertia.js) + TypeScript + PyMuPDF Extraction Engine  
Laporan Rujukan: `PATIH_A2_5_BBOX_QUALITY_REVIEW.md`

---

## 1. Ringkasan Eksekutif

Tahap **PATIH A2.6** menindaklanjuti secara langsung 3 temuan kritis dari audit independen A2.5:
1. **Serialisasi Sub-Struktur `lines` PyMuPDF**: Menyertakan array baris teks dan bounding box koordinat baris aktual langsung dari PyMuPDF ke dalam setiap elemen `text_blocks` pada output JSON `scripts/pdf_extract.py`. Hal ini mengaktifkan resolusi presisi tingkat baris tunggal (`is_line_level = true`) pada dokumen riil, mengakhiri masalah pembengkakan bounding box pada kalimat pendek di dalam blok multi-baris.
2. **Validasi Kedekatan Geometris Multi-Block (*Geometric Proximity Guard*)**: Mengimplementasikan method `isGeometricallyAdjacent()` pada `DynamicAiRuleEvaluator.php`. Penggabungan blok berurutan kini dibatasi secara ketat pada celah vertikal wajar ($\le 30$ pt) dan keselarasan kolom horizontal. Contoh anomali A2.5 (Judul Bab dan Angka Bab raksasa yang terpisah ruang kosong $102$ pt) kini **100% sukses ditolak secara deterministik**.
3. **Koreksi Clamping Frontend**: Mengganti pemotongan artifisial `Math.min(45, ...)` di `useWorkspacePdf.ts` dengan kalkulasi proporsional dinamis berbasis kanvas halaman (`Math.min(99 - clampedTop, ...)`). Elemen berukuran besar yang sah (seperti tabel atau diagram) tidak lagi terpotong secara salah.

Seluruh 349 pengujian di test suite Laravel lulus 100% (0 failures, 1.846 assertions), type-check TypeScript bersih (0 error), dan build Vite sukses tanpa hambatan.

---

## 2. File yang Diubah dan Cadangan Keamanan

### Cadangan Sebelum Modifikasi
Tersimpan di direktori artefak:
- `C:\Users\azhar\.gemini\antigravity-ide\brain\a6da94e4-e97e-41f9-8e1b-08ad9ae4da6d\backup_a2_6\pdf_extract.py.bak`
- `C:\Users\azhar\.gemini\antigravity-ide\brain\a6da94e4-e97e-41f9-8e1b-08ad9ae4da6d\backup_a2_6\DynamicAiRuleEvaluator.php.bak`
- `C:\Users\azhar\.gemini\antigravity-ide\brain\a6da94e4-e97e-41f9-8e1b-08ad9ae4da6d\backup_a2_6\useWorkspacePdf.ts.bak`
- `C:\Users\azhar\.gemini\antigravity-ide\brain\a6da94e4-e97e-41f9-8e1b-08ad9ae4da6d\backup_a2_6\DynamicAiRuleEvaluatorTest.php.bak`

### File yang Dimodifikasi
1. **[scripts/pdf_extract.py](file:///c:/laragon/www/otomasi-publikasi-bps/scripts/pdf_extract.py)**:
   - Menambahkan serialisasi sub-elemen `lines` pada `extract_page_text()` dan `extract_all_pages()`.
   - Mengambil koordinat asli `bbox` setiap baris dari PyMuPDF tanpa interpolasi atau pembagian tinggi buatan.
2. **[app/Services/DynamicAiRuleEvaluator.php](file:///c:/laragon/www/otomasi-publikasi-bps/app/Services/DynamicAiRuleEvaluator.php)**:
   - Penambahan method `isGeometricallyAdjacent(array $prevBlock, array $nextBlock): bool` untuk memvalidasi batas gap vertikal ($\le 30$ pt) dan tumpang tindih kolom.
   - Peningkatan `resolveBoundingBoxFromBlocks()` dengan pemutusan loop sliding window saat gap geometris tidak wajar, serta Density Guard terhadap kotak raksasa yang tidak proporsional.
   - Peningkatan `resolveBoundingBoxFromLines()` dan `validateEvidence()` dengan pengikatan flag `is_line_level: true/false`.
3. **[resources/js/components/reviewer/workspace/useWorkspacePdf.ts](file:///c:/laragon/www/otomasi-publikasi-bps/resources/js/components/reviewer/workspace/useWorkspacePdf.ts)**:
   - Menghapus batas artifisial `Math.min(45, ...)`.
   - Menerapkan batasan dinamis terhadap sisa kanvas halaman: `clampedHeight = Math.min(99 - clampedTop, ...)` dan `clampedWidth = Math.min(99 - clampedLeft, ...)`.
4. **[tests/Unit/DynamicAiRuleEvaluatorTest.php](file:///c:/laragon/www/otomasi-publikasi-bps/tests/Unit/DynamicAiRuleEvaluatorTest.php)**:
   - Menambahkan 4 pengujian unit baru (Test 26 s.d. 29).

---

## 3. Format Baru Hasil Serialisasi Baris PyMuPDF

Format JSON baru pada `page_XXXX.json` mempertahankan struktur lama 100% sembari memperkaya setiap blok teks dengan daftar `lines`:

```json
{
  "text": "a. Halaman Judul Utama (wajib)\nb. Halaman Katalog (wajib)",
  "bbox": {
    "x": 56.69,
    "y": 191.85,
    "width": 224.79,
    "height": 201.79
  },
  "lines": [
    {
      "text": "a. Halaman Judul Utama (wajib)",
      "bbox": {
        "x": 105.69,
        "y": 191.85,
        "width": 133.24,
        "height": 14.42
      }
    },
    {
      "text": "b. Halaman Katalog (wajib)",
      "bbox": {
        "x": 105.69,
        "y": 206.27,
        "width": 111.03,
        "height": 14.54
      }
    }
  ]
}
```

Keunggulan:
- **Zero Hallucination**: Koordinat `x, y, width, height` pada setiap baris berasal langsung dari bounding box line PyMuPDF (`fitz`), bukan hasil estimasi atau pembagian tinggi rata.
- **Backward-Compatible**: Kode warisan atau consumer lain yang hanya membaca properti `text` dan `bbox` pada blok tetap berfungsi tanpa perubahan schema.

---

## 4. Strategi Kompatibilitas Cache Lama

Sistem dirancang dengan transisi yang aman (*graceful degradation*):
1. Jika file cache JSON diekstraksi sebelum A2.6 (tidak memiliki properti `lines`), evaluator memeriksa `if (!empty($unique['lines']) && is_array($unique['lines']))`.
2. Jika `lines` tidak ada, evaluator otomatis fallback ke koordinat seluruh blok (`$unique['bbox']`) secara aman tanpa error/warning PHP.
3. Payload hasil evaluasi menandai flag `'is_line_level' => false` pada cache lama dan `'is_line_level' => true` pada cache baru. Dengan demikian sistem tidak pernah membuat klaim keliru bahwa koordinat berasal dari presisi tingkat baris jika hanya berasal dari blok.
4. Tidak ada penghapusan massal atau pembersihan paksa terhadap cache preprocessing yang sudah ada.

---

## 5. Validasi Kedekatan Geometris Multi-Block (*Geometric Proximity Guard*)

Algoritma sliding window pada `resolveBoundingBoxFromBlocks()` kini menerapkan guard berikut:

1. **Ambang Jarak Vertikal (*Vertical Gap Threshold*)**:
   $$\text{Gap Vertikal} = y_{\text{block}_{k+1}} - (y_{\text{block}_k} + h_{\text{block}_k})$$
   - Jika $\text{Gap Vertikal} > 30,0$ pt ($\approx 2 - 2,5\times$ tinggi baris teks standar), urutan window langsung diputus (`break`).
   - Mencegah melompati header bab, pemisah dekoratif, atau nomor bab grafis besar.
2. **Keselarasan Horizontal (*Horizontal Alignment*)**:
   - Dua blok yang bersambung harus memiliki tumpang tindih kolom horizontal ($\text{overlapX} > 0$) atau selisih batas kiri wajar ($\le 60$ pt).
   - Mencegah penggabungan semu antara blok pada kolom koran kiri dan kolom koran kanan.
3. **Density Guard**:
   - Jika tinggi bounding box gabungan $> 250$ pt tetapi panjang karakter eviden $< 50$ karakter, gabungan ditolak secara deterministik (`bbox = null`, `is_ambiguous = true`) untuk ditinjau manual oleh reviewer.

---

## 6. Perubahan Perhitungan Overlay Frontend

Di `resources/js/components/reviewer/workspace/useWorkspacePdf.ts`:

```ts
const clampedLeft = Math.max(0.5, Math.min(96, (x / pw) * 100));
const clampedTop = Math.max(0.5, Math.min(96, (y / ph) * 100));
// Batasi lebar dan tinggi agar proporsional di dalam batas halaman (maksimal 99% ruang sisa)
const clampedWidth = Math.max(2.0, Math.min(99 - clampedLeft, (w / pw) * 100));
const clampedHeight = Math.max(1.2, Math.min(99 - clampedTop, (h / ph) * 100));
```

Hasil:
- **Tabel / Elemen Besar Valid**: Jika tabel atau bagan mencakup $60\%$ tinggi halaman, highlight akan ditampilkan setinggi $60\%$ tanpa terpotong di angka $45\%$.
- **Boundary Guard**: Memastikan highlight tidak meluap keluar dari batas tepi kanan atau batas bawah kanvas halaman PDF ($99 - top$ dan $99 - left$).

---

## 7. Bukti Perbedaan Hasil Sebelum vs Sesudah A2.6

Verifikasi empiris dilakukan terhadap sampel PDF publikasi nyata `public/Pedoman Pembuatan Publikasi 2023_BAB 4.pdf`:

| Kasus Diagnostik | Kondisi Sebelum A2.6 (Hasil A2 / Audit A2.5) | Kondisi Sesudah A2.6 | Status Evaluasi |
| :--- | :--- | :--- | :---: |
| **Kasus Halaman 1**:<br>`"Standardisasi Publikasi Buku 4"` (Melintasi Judul Bab dan Angka Bab raksasa) | Dihasilkan bounding box raksasa $272,22 \times 463,55$ pt ($65,4\%$ tinggi halaman) yang melompati ruang kosong $102$ pt, lalu terpotong secara cacat di frontend ke $45\%$. | BBox: **`null`**, `is_ambiguous = false`, `evidence_valid = false`. Penggabungan ditolak karena gap vertikal $102,03 > 30$ pt. | **Tuntas & Akurat** (Kotak raksasa palsu dicegah) |
| **Kasus Halaman 2**:<br>`"Halaman Katalog (wajib)"` (Satu baris di dalam blok daftar 14 baris) | Dihasilkan kotak raksasa seluruh blok: $w = 224,79$, $h = 201,79$ pt ($28,5\%$ halaman), menutupi 14 butir sekaligus. | BBox: $x = 105,69$, $y = 206,27$, $w = 111,03$, **$h = 14,54$ pt**, `is_line_level = true`. Kotak membungkus persis satu baris yang relevan. | **Tuntas & Akurat** (Tinggi kotak turun dari 201 pt menjadi 14 pt) |
| **Kasus Cache Lama**:<br>Blok tanpa kunci `lines` | Berpotensi error jika kode mengasumsikan `lines` selalu ada. | Berhasil fallback ke level blok dengan `is_line_level = false` tanpa peringatan/error. | **Tuntas & Akurat** (100% backward compatible) |

---

## 8. Hasil Pengujian Otomatis

### A. Pengujian Unit Backend (`pest`)
- Perintah: `php artisan test tests/Unit/DynamicAiRuleEvaluatorTest.php`
- **Hasil**: **34 passed** (125 assertions), durasi 1,17s, 0 failures.
- Cakupan 4 uji baru:
  - Uji 26: Presisi level baris pada blok multi-baris (`is_line_level = true`).
  - Uji 27: Penolakan multi-block yang dipisahkan oleh whitespace gap besar (> 30 pt).
  - Uji 28: Keberhasilan penggabungan blok yang berdekatan secara geometris.
  - Uji 29: Kompatibilitas fallback cache lama tanpa properti `lines`.

### B. Pengujian Feature Workspace
- Perintah: `php artisan test tests/Feature/ReviewerWorkspaceFunctionalAcceptanceTest.php`
- **Hasil**: **6 passed** (57 assertions), durasi 0,76s, 0 failures.

### C. Full Regression Suite Aplikasi
- Perintah: `php artisan test`
- **Hasil**: **349 passed** (1.846 assertions), durasi 95s, 0 failures, 0 errors.

### D. Frontend Static Verification
1. `npm run types:check`: **Exit code 0** (0 errors).
2. `npm run build`: **Vite build sukses** dalam 2,85s.

---

## 9. Keterbatasan yang Tersisa & Rekomendasi Selanjutnya

1. **Keterbatasan Dokumen Sampel**:
   - Seluruh pengujian empiris saat ini divalidasi pada `Pedoman Pembuatan Publikasi 2023_BAB 4.pdf`. Akurasi terhadap draf publikasi statistik kecamatan riil dengan tata letak matriks angka padat belum diuji secara langsung karena ketiadaan file sampel kecamatan di repositori.
2. **Rekomendasi Langkah Berikutnya (Pasca A2.6)**:
   - Tahap A2.6 telah menuntaskan seluruh masalah presisi koordinat dan integrasi PDF viewer.
   - Pekerjaan refactoring pembersihan dead-code pada `AiInspectionService.php` dan konsolidasi dependensi ekstraksi teks kini dapat dilanjutkan pada tahap berikutnya (A3) dengan aman.

---
*Laporan ini menandai selesainya seluruh target perbaikan PATIH A2.6 secara tuntas dan terverifikasi.*
