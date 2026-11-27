# PATIH A2.5 — Audit Kualitas Bounding Box dan Validasi Overlay

Tanggal: 15 Oktober 2026  
Status: Selesai (Read-Only Audit & Forensic Review)  
Target Audit: Hasil Implementasi PATIH A2 (Bounding Box Eviden & Integrasi PDF Viewer)

---

## 1. Ringkasan Eksekutif

Audit ini dilakukan secara *read-only* untuk meninjau secara kritis kualitas matematis, geometris, dan visual dari bounding box yang dihasilkan oleh `DynamicAiRuleEvaluator`, serta kesesuaiannya dengan overlay SVG di frontend `WorkspaceEvidenceOverlay.vue`.

Temuan paling menonjol dari audit ini meliputi:
1. **Contoh Kotak Raksasa Halaman 1 ($65,4\%$ Tinggi Halaman)**:
   - Kotak gabungan pada contoh `"Standardisasi Publikasi Buku 4"` berukuran $272,22 \times 463,55$ pt terbukti menggabungkan dua elemen desain yang terpisah: **Judul Bab** di bagian atas (Blok 3) dan **Angka Bab Raksasa "4"** di bagian bawah (Blok 4).
   - Di antara kedua blok ini terdapat celah kosong vertikal (*whitespace gap*) sebesar **$102,03$ pt** ($14,4\%$ tinggi halaman).
   - Penggabungan terjadi karena algoritma multi-block A2 hanya memeriksa nomor urut indeks blok tanpa batasan jarak geometris.
   - Di frontend, kotak $65,4\%$ ini terpotong secara paksa oleh batas atas `Math.min(45, (h / ph) * 100)` di `useWorkspacePdf.ts`, menghasilkan tampilan visual yang memotong bagian bawah angka 4 dan mewarnai ruang kosong di tengahnya.
2. **Kesenjangan Kritis Data PyMuPDF (`lines` Key Missing)**:
   - Method `resolveBoundingBoxFromLines()` yang dibuat pada A2 berhasil lulus dalam unit test karena unit test menggunakan fixture sintetis yang memiliki properti `'lines' => [...]`.
   - Namun, forensik terhadap `scripts/pdf_extract.py` membuktikan bahwa script ekstraksi **tidak pernah menserialisasi sub-elemen `lines` ke dalam file JSON `page_XXXX.json`**.
   - Akibatnya, pada seluruh dokumen nyata, pencarian baris spesifik tidak pernah berjalan; sistem selalu mengembalikan koordinat **seluruh blok teks** (paragraf/daftar utuh), meskipun AI hanya mengutip satu kalimat pendek.

---

## 2. Audit Kritis Contoh Multi-Span Halaman 1

### Data Geometris Faktawi (Halaman 1 `Pedoman Pembuatan Publikasi 2023_BAB 4.pdf`)
- **Dimensi Halaman**: Width = $498,90$ pt, Height = $708,66$ pt (Portrait).
- **Blok Terlibat**:
  - **Blok 3**:
    - Teks: `"Standardisasi \n Publikasi Buku"`
    - Koordinat: $x = 96,13$, $y = 111,87$, $w = 248,21$, $h = 95,72$ pt.
    - Rentang Vertikal: $y \in [111,87, 207,59]$.
  - **Blok 4**:
    - Teks: `"4"` (Elemen tipografi dekoratif angka bab ukuran besar).
    - Koordinat: $x = 232,55$, $y = 309,62$, $w = 135,80$, $h = 265,80$ pt.
    - Rentang Vertikal: $y \in [309,62, 575,42]$.

### Analisis Forensik Geometris:
1. **Jarak Vertikal Antar-Blok**:
   $$\text{Gap Vertikal} = y_{\text{start, Blok 4}} - y_{\text{end, Blok 3}} = 309,62 - 207,59 = 102,03 \text{ pt}$$
   Ruang kosong ini setara dengan **$14,4\%$ dari total tinggi halaman**.
2. **Kalkulasi Union Bounding Box oleh `computeUnionBbox()`**:
   - $x_{\min} = 96,13$
   - $y_{\min} = 111,87$
   - $x_{\max} = \max(96,13 + 248,21, 232,55 + 135,80) = \max(344,34, 368,35) = 368,35$
   - $y_{\max} = \max(111,87 + 95,72, 309,62 + 265,80) = \max(207,59, 575,42) = 575,42$
   - **Lebar Union**: $368,35 - 96,13 = 272,22$ pt.
   - **Tinggi Union**: $575,42 - 111,87 = 463,55$ pt.
   - **Rasio Terhadap Halaman**: Tinggi kotak mencapai **$65,41\%$** dari tinggi halaman!
3. **Dampak di Frontend (`useWorkspacePdf.ts`)**:
   Pada baris 134 `useWorkspacePdf.ts`:
   ```ts
   height: Math.max(1.8, Math.min(45, (h / ph) * 100)),
   ```
   Karena nilai asli $(463,55 / 708,66) \times 100 = 65,41\%$, frontend memotong paksa tinggi kotak menjadi **$45,0\%$**.
   - Posisi atas: $top = (111,87 / 708,66) \times 100 = 15,79\%$.
   - Batas bawah kotak terpotong: $top + height = 15,79\% + 45,0\% = 60,79\%$ (setara $y \approx 430,8$ pt).
   - **Anomali Visual**: Angka "4" membentang hingga $y = 575,42$ pt ($81,2\%$ halaman). Pemotongan ke $45\%$ menyebabkan separuh bagian bawah angka "4" **terpotong dan tidak ter-highlight**, sedangkan ruang kosong sebesar $102$ pt di antara judul dan angka 4 justru tertutup kotak highlight kuning/merah.

---

## 3. Evaluasi Kualitas Kotak pada Berbagai Kasus Nyata

Audit menguji beberapa skenario teks nyata pada Halaman 1 dan 2 dari `public/Pedoman Pembuatan Publikasi 2023_BAB 4.pdf`:

### Kasus 1: Eviden Satu Blok Penuh (Single Block Match)
- **Teks**: `"Sistematika atau anatomi buku adalah sebagai berikut."` (Halaman 2, Blok 3).
- **Hasil**:
  - BBox: $x = 56,69$, $y = 85,48$, $w = 248,34$, $h = 14,14$ pt.
  - Status: `is_ambiguous = false`, `is_multi_span = false`.
- **Evaluasi**: **Sangat Presisi**. Kotak membungkus satu baris kalimat secara sempurna tanpa distorsi.

### Kasus 2: Eviden Substring Pendek di Dalam Blok Multi-Baris
- **Teks**: `"Halaman Katalog (wajib)"` (Halaman 2, Blok 6).
- **Hasil**:
  - Teks yang dicari hanya 1 baris (tinggi $\sim 14$ pt).
  - Namun BBox yang dihasilkan: $x = 56,69$, $y = 191,85$, $w = 224,79$, $h = 201,79$ pt ($28,5\%$ tinggi halaman).
- **Penyebab**: Blok 6 memuat daftar dari huruf `a` sampai `l`, ditambah poin `3. Halaman Isi` dan `4. Halaman Penutup`. Karena `scripts/pdf_extract.py` tidak mengekstrak sub-koordinat `lines`, sistem tidak dapat mengisolasi baris `Halaman Katalog (wajib)` dan terpaksa menandai **seluruh Blok 6 (14 baris sekaligus)**.
- **Evaluasi**: **Terlalu Besar (Over-Inclusive)**. Pengguna akan melihat kotak highlight raksasa yang menutupi seluruh sub-bab, padahal temuan hanya merujuk pada satu butir poin.

### Kasus 3: Eviden Melintasi Dua Blok Berturut-turut (Multi-Block)
- **Teks**: `"Halaman Kover a. Kover Depan"` (Halaman 2, melintasi Blok 4 dan Blok 5).
- **Hasil**:
  - Blok 4: `"1. Halaman Kover"` ($h = 14,14$ pt).
  - Blok 5: Memuat sub-butir `a. Kover Depan` hingga `2. Halaman Pendahuluan` ($h = 72,03$ pt).
  - BBox Gabungan: $w = 165,99$, $h = 86,23$ pt.
- **Evaluasi**: Union BBox berhasil menangkap kesinambungan teks, namun kembali menelan seluruh isi Blok 5 (termasuk Punggung Buku, Kover Belakang, Lidah Kover) karena tiadanya pemotongan tingkat baris.

---

## 4. Validasi Konvensi Satuan, Dimensi Halaman, dan Transformasi Overlay

| Parameter | Sumber / Backend | Frontend (`useWorkspacePdf.ts`) | Konsistensi & Validasi |
| :--- | :--- | :--- | :--- |
| **Satuan Koordinat** | Points ($1/72$ inch) via PyMuPDF | Dikonversi ke persentase: `(coord / page_dim) * 100` | **Konsisten & Valid**. Tidak tergantung pada resolusi piksel layar monitor. |
| **Origin Koordinat** | Top-Left $(0, 0)$ | CSS absolute `left`, `top` $(0, 0)$ | **Konsisten & Valid**. Orientasi sumbu X dan Y searah. |
| **Format Representasi** | Asosiatif `{x, y, width, height}` | Menerima asosiatif maupun array 4 elemen | **Konsisten & Valid**. Fleksibel terhadap ragam payload. |
| **Zoom & Resize Viewer** | N/A (Backend independen) | SVG overlay di dalam kontainer bertingkat berbasis `%` | **Konsisten & Valid**. Skala overlay otomatis membesar/mengecil bersama canvas PDF.js. |
| **Dokumen Utuh (`page: null`)** | `page_number = null, bbox = null` | Return `{ left: 0, top: 0, width: 0, height: 0 }` | **Konsisten & Valid**. Tidak memicu highlight semu di halaman 1. |
| **Artificial Clamping** | Tidak ada di backend | `Math.min(45, (h/ph)*100)` & `Math.max(1.8, ...)` | **Bermasalah**. Memotong kotak besar $> 45\%$ secara sepihak dan dapat menyebabkan ketidaksesuaian visual dengan teks. |

---

## 5. Bukti yang Benar-Benar Diperiksa vs Asumsi

1. **Dokumen Nyata Diperiksa**:
   - `public/Pedoman Pembuatan Publikasi 2023_BAB 4.pdf` (Halaman 1 dan 2 diekstraksi dan diverifikasi langsung per blok).
2. **Kode Sumber Diperiksa**:
   - `scripts/pdf_extract.py` (Baris 80–190).
   - `app/Services/DynamicAiRuleEvaluator.php` (Baris 940–1275).
   - `resources/js/components/reviewer/workspace/useWorkspacePdf.ts` (Baris 80–160).
   - `resources/js/components/reviewer/workspace/WorkspaceEvidenceOverlay.vue` (Baris 25–85).
3. **Batas Validasi**:
   - Pengujian empiris dokumen nyata saat ini hanya dilakukan pada **Pedoman BPS 2023 Bab 4**, karena draf publikasi kecamatan nyata tidak tersedia di workspace dan tidak boleh dimanipulasi sesuai batasan audit.
   - Kinerja sistem pada format tabel multi-kolom kompleks publikasi statistik kecamatan belum diuji secara empiris.

---

## 6. Temuan Masalah Terbukti, Dugaan, dan Skenario Belum Diuji

### A. Masalah yang Terbukti (Confirmed Issues)
1. **Peniadaan Sub-Elemen `lines` pada Ekstraksi Python**:
   - File `scripts/pdf_extract.py` mengabaikan sub-struktur `lines` dari PyMuPDF saat menyusun `text_blocks`.
   - Hal ini membuat method `resolveBoundingBoxFromLines()` di backend menjadi *dead code* saat beroperasi di dokumen nyata, memicu pembengkakan ukuran highlight untuk setiap eviden kutipan baris tunggal.
2. **Ketiadaan Batas Jarak Geometris (*Whitespace Gap Threshold*) pada Multi-Block**:
   - `resolveBoundingBoxFromBlocks()` menggabungkan sequence blok berturut-turut ($i, i+1, \dots$) murni berdasarkan indeks array tanpa memeriksa jarak $y_{\text{start}} - y_{\text{end}}$.
   - Akibatnya, elemen judul bab dan nomor bab yang terpisah ruang kosong $102$ pt digabung menjadi satu kotak raksasa $65,4\%$.
3. **Pemotongan Paksa (Clamping) $45\%$ di Frontend**:
   - Adanya `Math.min(45, ...)` di `useWorkspacePdf.ts` memotong kotak gabungan besar sehingga batas visual overlay tidak mencakup bagian bawah teks yang sebenarnya.

### B. Dugaan yang Belum Terkonfirmasi (Unconfirmed Hypotheses)
- Apakah publikasi kecamatan memiliki kasus di mana satu baris teks terpecah menjadi 3 atau 4 blok terpisah akibat pemformatan kolom koran/tabel.

### C. Skenario yang Belum Diuji (Untested Scenarios)
- Tabel statistik berukuran penuh (*full-page tables*) dengan sel-sel angka padat.
- Halaman berorientasi lanskap (*landscape mode*).

---

## 7. Rekomendasi Terarah (Untuk Fase Lanjutan)

Agar kualitas visual overlay mencapai standar profesional tanpa mengganggu stabilitas yang sudah dibangun pada A1 dan A2, direkomendasikan langkah perbaikan berikut pada fase selanjutnya:

1. **Serialisasi Sub-Struktur `lines` pada `scripts/pdf_extract.py`**:
   - Tambahkan ekstraksi dan penyimpanan array `lines` (beserta bbox per baris) ke dalam setiap elemen `text_blocks` di `pdf_extract.py`.
   - Ini akan langsung mengaktifkan fungsi `resolveBoundingBoxFromLines()` yang sudah siap di `DynamicAiRuleEvaluator.php`.
2. **Batas Jarak Geometris (*Geometric Proximity Guard*) pada Penggabungan Multi-Block**:
   - Pada `resolveBoundingBoxFromBlocks()`, tambahkan validasi jarak sebelum menggabungkan dua blok:
     $$\text{Gap Vertikal} = y_{\text{block}_{k+1}} - (y_{\text{block}_k} + h_{\text{block}_k})$$
   - Jika gap vertikal $> 30$ pt (atau $> 2\times$ tinggi baris teks rata-rata), tolak penggabungan multi-block dan minta verifikasi manual untuk mencegah kotak melompati ruang kosong dekoratif.
3. **Koreksi Clamping di Frontend**:
   - Hapus pembatasan sepihak `Math.min(45, ...)` pada tinggi overlay, atau ganti dengan logika dinamis berbasis tipe elemen temuan.

---

## 8. Penilaian Kelayakan A2

| Kriteria | Status | Catatan Evaluasi |
| :--- | :---: | :--- |
| **Integritas Dimensi Halaman (A2.1)** | **Lulus Penuh** | Metadata `page_width` dan `page_height` sukses diteruskan dan mencegah error pembagian nol. |
| **Proteksi Dokumen Utuh & Halaman Palsu** | **Lulus Penuh** | Temuan berskala dokumen utuh tidak lagi memunculkan highlight semu di halaman 1. |
| **Kesesuaian Zoom & Skala SVG** | **Lulus Penuh** | Penggunaan persentase CSS adaptif terhadap seluruh level perbesaran. |
| **Presisi Geometris Multi-Span / Multi-Line** | **Memerlukan Perbaikan Terarah** | Kotak raksasa $65,4\%$ dan ketiadaan level baris pada `pdf_extract.py` menyebabkan highlight sering kali terlalu luas (*over-inclusive*). |

**Kesimpulan Akhir**:  
Fondasi integrasi backend-frontend A2 telah terbukti kokoh dan stabil (345/345 test suite lulus). Namun, **kualitas presisi visual bounding box belum sepenuhnya optimal untuk teks kutipan pendek dalam blok multi-baris**. Disarankan untuk menjadwalkan perbaikan terarah (A2.6) guna melengkapi serialisasi level baris dan batas jarak geometris sebelum tahap inspeksi draf publikasi kecamatan diluncurkan.

---
*Laporan audit PATIH A2.5 selesai disusun dalam mode read-only tanpa perubahan kode atau database.*
