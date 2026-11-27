PRD BACKEND — Sistem Otomasi Pemeriksaan Publikasi
1. Identitas Sistem

Nama: Sistem Otomasi Pemeriksaan Publikasi
Tujuan: Membantu petugas pemeriksa BPS melakukan pemeriksaan dokumen publikasi secara lebih cepat, konsisten, dan terdokumentasi.

Sistem bukan:

sistem manajemen publikasi;
sistem penerbitan publikasi;
sistem pengelolaan konten publikasi;
sistem pengganti petugas pemeriksa.

Sistem berfungsi sebagai alat bantu pemeriksaan.

2. Konsep Utama Backend

Backend bertanggung jawab terhadap alur:

Dokumen Masuk
     ↓
Validasi Dokumen
     ↓
Pemrosesan PDF
     ↓
Ekstraksi Teks & Struktur
     ↓
Rule Engine
     ↓
AI Text Analysis
     ↓
AI Vision Analysis
     ↓
Penggabungan Temuan
     ↓
Evidence Location
     ↓
Hasil Pemeriksaan
     ↓
Verifikasi Petugas
     ↓
Hasil Akhir Pemeriksaan

Tidak semua pemeriksaan menggunakan AI.

Backend harus menentukan metode pemeriksaan berdasarkan karakteristik aturan.

3. Teknologi Backend

Teknologi utama:

Teknologi	Fungsi
Laravel	Backend utama
PHP	Bahasa pemrograman
MySQL	Database
Laravel Storage	Penyimpanan dokumen
Laravel Queue	Proses pemeriksaan background
PyMuPDF	Pemrosesan dan ekstraksi PDF
Ollama	Runtime AI lokal
Qwen2.5:7B	Analisis teks
Vision Model	Analisis visual
OCR	Ekstraksi teks dari PDF scan

Jika implementasi tetap harus Laravel/PHP saja, PyMuPDF/OCR/Vision perlu ditempatkan sebagai service eksternal. Namun bila requirement instansi kembali menetapkan Python sebagai mesin pemeriksaan, arsitektur backend perlu disesuaikan. PRD ini mengikuti stack Laravel yang terakhir Anda tetapkan.

4. Prinsip Pemeriksaan Hybrid

Backend menggunakan tiga metode pemeriksaan.

4.1 Rule Engine

Untuk aturan yang dapat ditentukan secara pasti.

PDF
 ↓
Parser
 ↓
Rule Engine
 ↓
Sesuai / Tidak Sesuai

Contoh:

ukuran halaman;
jumlah halaman;
orientasi halaman;
keberadaan elemen;
struktur dokumen;
nomor halaman;
karakteristik layout yang dapat dihitung.
4.2 AI Text Analysis

Untuk pemeriksaan yang membutuhkan pemahaman terhadap teks.

PDF
 ↓
Text Extraction
 ↓
Qwen2.5:7B
 ↓
Text Finding

Contohnya:

penggunaan bahasa;
konsistensi istilah;
struktur kalimat;
kesesuaian teks;
analisis semantik;
interpretasi aturan tertentu.
4.3 AI Vision Analysis

Untuk pemeriksaan yang membutuhkan pemahaman visual.

PDF
 ↓
Render Page
 ↓
Vision Model
 ↓
Visual Finding

Digunakan untuk pemeriksaan seperti:

tata letak;
posisi elemen;
struktur visual;
elemen gambar;
kondisi halaman yang tidak dapat dianalisis hanya dari text layer.
5. Pemrosesan PDF

Setiap dokumen yang masuk harus melalui tahap preprocessing.

Backend mengambil:

Document
├── Metadata
├── Page count
├── Page dimensions
├── Text
├── Text coordinates
├── Images
├── Image coordinates
└── Page rendering

Informasi koordinat harus dipertahankan.

Hal ini diperlukan agar hasil pemeriksaan dapat dikembalikan ke lokasi fisik pada PDF.

6. Evidence Location

Ini merupakan requirement inti backend.

Setiap temuan dapat memiliki:

{
    "page": 23,
    "evidence": {
        "type": "bounding_box",
        "x": 120,
        "y": 85,
        "width": 640,
        "height": 120
    }
}

Backend harus menyimpan:

nomor halaman;
tipe evidence;
koordinat;
sistem koordinat;
ukuran halaman jika diperlukan;
sumber evidence.

Contoh:

Evidence
├── page
├── type
├── coordinate_system
├── x
├── y
├── width
├── height
└── source

source dapat menunjukkan apakah evidence berasal dari:

rule_engine
text_ai
vision_ai
ocr
manual
7. Struktur Temuan

Temuan pemeriksaan harus memiliki struktur standar.

{
    "rule_id": "4.1.3",
    "status": "not_compliant",
    "confidence": 0.96,
    "page": 23,
    "finding": "Margin halaman tidak sesuai.",
    "recommendation": "Perbaiki margin sesuai pedoman.",
    "evidence": {
        "type": "bounding_box",
        "x": 120,
        "y": 85,
        "width": 640,
        "height": 120
    }
}

Backend tidak boleh menyimpan hasil AI hanya sebagai satu string.

8. Status Temuan

Backend menggunakan status yang terstruktur.

Minimal:

compliant
not_compliant
needs_review

Kemudian status verifikasi petugas dipisahkan dari status hasil AI.

Contoh:

Hasil AI:
NOT_COMPLIANT

Verifikasi:
CONFIRMED

atau:

Hasil AI:
NOT_COMPLIANT

Verifikasi:
REJECTED

atau:

Hasil AI:
NEEDS_REVIEW

Verifikasi:
MANUAL_REVIEW

Ini penting supaya sistem dapat membedakan prediksi mesin dengan keputusan petugas.

9. Database

Backend minimal membutuhkan entitas:

users
roles
documents
inspections
inspection_rules
findings
evidences
verification_logs

Relasi konseptual:

User
 │
 └── Inspection
          │
          ├── Document
          │
          ├── Findings
          │      │
          │      └── Evidence
          │
          └── Verification Logs
10. Document

Tabel documents menyimpan dokumen yang diperiksa.

Minimal:

id
nama_file
path_file
file_size
mime_type
jumlah_halaman
status
uploaded_by
created_at
updated_at

Dokumen tidak digunakan sebagai objek untuk mengelola proses penerbitan.

Dokumen hanya menjadi input pemeriksaan.

11. Inspection

inspections merepresentasikan satu proses pemeriksaan.

Contoh status:

queued
processing
completed
failed

Data:

id
document_id
started_at
completed_at
status
summary
created_at
updated_at
12. Findings

Tabel findings menyimpan temuan pemeriksaan.

Minimal:

id
inspection_id
rule_id
source
status
confidence
page
finding
recommendation
created_at
updated_at

source:

rule_engine
text_ai
vision_ai
ocr
manual
13. Evidence

Evidence dipisahkan dari findings agar satu temuan dapat memiliki lebih dari satu evidence.

evidences

Minimal:

id
finding_id
page
type
coordinate_system
x
y
width
height
metadata
created_at

Dengan demikian:

Finding
   │
   ├── Evidence 1
   ├── Evidence 2
   └── Evidence 3

dapat didukung.

14. Verification

Petugas harus dapat memverifikasi temuan AI.

Backend menyediakan aksi:

CONFIRM
REJECT
MANUAL_REVIEW

Beserta:

catatan
verified_by
verified_at

Contoh:

AI Finding
    ↓
Petugas melihat evidence
    ↓
Confirm / Reject / Manual Review
    ↓
Simpan keputusan
15. Riwayat Pemeriksaan

Setiap perubahan penting harus dapat dilacak.

Contoh:

AI menghasilkan temuan
        ↓
Petugas membuka temuan
        ↓
Petugas Confirm
        ↓
Petugas menambahkan catatan

Backend menyimpan:

siapa
melakukan apa
terhadap temuan apa
kapan
catatan

Hal ini penting untuk audit pemeriksaan.

16. Rule Management

Backend menyediakan data aturan pemeriksaan.

Contoh:

Rule
├── id
├── kode
├── nama
├── bab
├── deskripsi
├── metode_pemeriksaan
├── tingkat_prioritas
└── aktif

metode_pemeriksaan:

RULE
TEXT_AI
VISION_AI
HYBRID
MANUAL

Contoh:

4.1.3
Mirror Margin
HYBRID
17. Pedoman Pemeriksaan

Rule harus mengacu pada pedoman pemeriksaan yang menjadi dasar sistem.

Backend tidak boleh membiarkan AI membuat aturan sendiri.

Konsep:

Pedoman
   ↓
Rule
   ↓
Metode Pemeriksaan
   ↓
Finding

AI hanya melakukan analisis berdasarkan rule/context yang diberikan.

18. AI Pipeline

Backend membuat service khusus untuk orkestrasi AI.

InspectionService
       ↓
AnalysisService
       ├── RuleEngine
       ├── TextAnalysisService
       └── VisionAnalysisService
                ↓
          FindingAggregator
                ↓
          EvidenceService

AI output harus divalidasi sebelum disimpan.

19. Ollama

Backend berkomunikasi dengan Ollama.

Model utama:

qwen2.5:7b

Backend tidak boleh menggunakan model lain secara otomatis.

Konfigurasi:

OLLAMA_BASE_URL=http://127.0.0.1:11434
OLLAMA_MODEL=qwen2.5:7b
20. Structured AI Output

AI harus menghasilkan struktur JSON.

Contoh:

{
    "rule_id": "4.1.3",
    "status": "not_compliant",
    "confidence": 0.96,
    "finding": "...",
    "recommendation": "...",
    "evidence": {
        "page": 23,
        "x": 120,
        "y": 85,
        "width": 640,
        "height": 120
    }
}

Backend melakukan:

AI Response
 ↓
JSON Validation
 ↓
Schema Validation
 ↓
Evidence Validation
 ↓
Database

Jika output tidak valid, sistem tidak langsung memasukkannya sebagai finding.

21. Queue / Background Processing

Pemeriksaan dokumen dapat membutuhkan waktu lama.

Karena itu:

Upload
 ↓
Create Inspection
 ↓
Queue Job
 ↓
Background Processing
 ↓
Update Progress
 ↓
Completed

Frontend dapat melihat:

Menunggu
Memproses
Selesai
Gagal
22. API / Server Endpoint

Backend minimal menyediakan endpoint untuk:

Dokumen
POST   /dokumen
GET    /dokumen
GET    /dokumen/{id}
Pemeriksaan
POST   /pemeriksaan
GET    /pemeriksaan/{id}
GET    /pemeriksaan/{id}/status
Temuan
GET    /pemeriksaan/{id}/temuan
GET    /temuan/{id}
Verifikasi
POST   /temuan/{id}/verifikasi
Evidence
GET    /temuan/{id}/evidence

Endpoint ini mendukung Workspace Pemeriksaan.

23. Integrasi dengan PDF Viewer

Backend tidak bertugas menggambar bounding box.

Backend menyediakan datanya.

Backend
   ↓
page = 23
x = 120
y = 85
width = 640
height = 120
   ↓
Vue + PDF.js
   ↓
SVG Overlay
   ↓
Bounding Box

Dengan demikian tanggung jawabnya jelas:

Backend → menyediakan evidence

Frontend → memvisualisasikan evidence

24. Keamanan

Backend harus memastikan:

autentikasi pengguna;
authorization berdasarkan role;
dokumen tidak dapat diakses sembarang pengguna;
hanya pengguna yang berwenang dapat melakukan verifikasi;
file upload divalidasi;
tipe file dibatasi PDF;
ukuran file dibatasi;
aktivitas pemeriksaan dicatat.
25. Prinsip Penting Backend

Backend harus mengikuti prinsip:

1. AI bukan pemeriksa tunggal
Rule Engine + AI + Petugas
2. AI bukan keputusan final
AI Finding ≠ Final Decision
3. Semua temuan harus memiliki sumber
Rule Engine
Text AI
Vision AI
OCR
Manual
4. Temuan harus memiliki evidence jika memungkinkan
Finding
 +
Page
 +
Coordinate
5. Evidence harus dapat dipetakan ke PDF
Database
   ↓
Page + Coordinate
   ↓
PDF.js
   ↓
Highlight
6. Sistem tetap dapat berjalan jika AI gagal

Rule Engine harus tetap dapat menjalankan pemeriksaan yang bersifat deterministik.

26. Alur Backend Final

Secara keseluruhan:

                    DOKUMEN PDF
                         │
                         ▼
                 Document Service
                         │
                         ▼
                  PDF Processing
                         │
              ┌──────────┼──────────┐
              │          │          │
              ▼          ▼          ▼
            Text      Structure    Image
              │          │          │
              ▼          ▼          ▼
          Text AI    Rule Engine  Vision AI
              │          │          │
              └──────────┼──────────┘
                         ▼
                 Finding Aggregator
                         │
                         ▼
                  Evidence Service
                         │
                         ▼
                    Validation
                         │
                         ▼
                    MySQL
                         │
                         ▼
                 Workspace Pemeriksa
                         │
                         ▼
                  Petugas Verifikasi
                         │
             ┌───────────┼───────────┐
             ▼           ▼           ▼
          Confirm      Reject    Manual Review
                         │
                         ▼
                  Final Inspection

Dengan PRD backend ini, backend tidak lagi berorientasi pada "mengelola publikasi", tetapi pada satu pekerjaan inti: menerima dokumen → memeriksa dokumen berdasarkan pedoman → menghasilkan temuan beserta evidence → menyediakan temuan untuk diverifikasi petugas → menyimpan hasil pemeriksaan.