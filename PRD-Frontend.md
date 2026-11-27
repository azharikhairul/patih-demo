PRD FRONTEND
Sistem Otomasi Pemeriksaan Publikasi

Versi: 1.0
Status: Draft
Jenis: Product Requirements Document – Frontend
Framework: Laravel 13 + Vue 3 Starter Kit
Rendering: Inertia.js
Bahasa: TypeScript
Styling: Tailwind CSS
UI Component: shadcn-vue
PDF Viewer: PDF.js
Evidence Visualization: SVG / Canvas Overlay

1. Tujuan Dokumen

Dokumen ini mendefinisikan kebutuhan dan rancangan frontend untuk Sistem Otomasi Pemeriksaan Publikasi.

Frontend bertugas menyediakan antarmuka bagi pengguna untuk:

mengirimkan dokumen;
melihat dokumen yang perlu diperiksa;
melihat status pemeriksaan;
melihat hasil pemeriksaan otomatis;
melihat daftar temuan;
melihat lokasi temuan secara visual pada PDF;
melakukan navigasi langsung ke halaman temuan;
melihat evidence/bounding box;
melakukan verifikasi terhadap temuan;
memberikan catatan;
melihat hasil akhir pemeriksaan.

Frontend tidak bertanggung jawab untuk menjalankan Rule Engine, OCR, atau AI.

2. Ruang Lingkup Sistem

Sistem berfokus pada proses:

Dokumen
↓
Pemeriksaan Otomatis
↓
Hasil Pemeriksaan
↓
Temuan
↓
Evidence
↓
Verifikasi Petugas
↓
Hasil Akhir

Sistem tidak mencakup:

manajemen penerbitan buku;
katalog publikasi;
distribusi publikasi;
pengelolaan metadata publikasi sebagai sistem utama;
proses penerbitan;
penjualan publikasi. 3. Tujuan Frontend

Frontend harus membuat proses pemeriksaan menjadi:

Cepat

Petugas dapat langsung melihat bagian dokumen yang memiliki masalah.

Terstruktur

Semua temuan ditampilkan berdasarkan rule pemeriksaan.

Konsisten

Format hasil pemeriksaan memiliki struktur yang sama.

Mudah diverifikasi

Petugas dapat memeriksa kembali hasil AI dengan melihat evidence langsung pada PDF.

Transparan

Sistem menunjukkan:

Apa yang salah, berdasarkan rule apa, di halaman mana, dan bagian mana yang menjadi evidence.

4. Pengguna Sistem

Frontend mendukung tiga role utama:

1. Admin
2. Petugas Pemeriksa
3. Pihak Pengaju
4. Prioritas Role

Pengguna utama sistem adalah:

Petugas Pemeriksa BPS Provinsi

Karena itu sebagian besar desain frontend difokuskan pada Workspace Pemeriksaan.

6. Teknologi Frontend
   6.1 Vue 3

Digunakan untuk:

membangun komponen;
mengelola state UI;
interaksi pengguna;
rendering data;
membangun Workspace Pemeriksaan.
6.2 TypeScript

Digunakan untuk:

type safety;
model data;
Finding;
Evidence;
PDF state;
verification state.

Contoh:

interface Temuan {
id: number
rule_id: string
status: string
confidence: number
halaman: number
temuan: string
rekomendasi: string
evidence?: Evidence
} 7. Inertia.js

Inertia digunakan sebagai penghubung antara Laravel dan Vue.

Laravel
│
│ Inertia
▼
Vue

Frontend tidak dibuat sebagai SPA terpisah.

Tidak menggunakan:

Nuxt;
Vue Router;
React;
Next.js. 8. Tailwind CSS

Digunakan untuk:

layout;
spacing;
typography;
warna status;
sidebar;
navbar;
card;
table;
form;
modal;
responsive design. 9. shadcn-vue

Digunakan untuk komponen UI seperti:

Button;
Badge;
Card;
Dialog;
Dropdown;
Input;
Select;
Table;
Tabs;
Tooltip;
Alert;
Sheet;
Separator.

Komponen dapat disesuaikan dengan kebutuhan sistem.

10. PDF.js

PDF.js merupakan teknologi utama untuk menampilkan dokumen PDF.

Fungsi:

render halaman PDF;
navigasi halaman;
zoom;
fit page;
fit width;
fullscreen;
mendapatkan viewport halaman;
sinkronisasi halaman dengan temuan. 11. SVG / Canvas Overlay

Digunakan untuk menampilkan evidence.

Arsitektur:

PDF.js
│
▼
PDF Canvas
│
▼
SVG / Canvas Overlay
│
├── Bounding Box
├── Highlight
└── Evidence Marker

Overlay tidak mengubah dokumen PDF asli.

12. Bahasa Aplikasi

UI menggunakan Bahasa Indonesia.

Contoh:

Dashboard
Dokumen Masuk
Pemeriksaan
Temuan
Evidence
Verifikasi
Hasil Pemeriksaan
Catatan

Nama domain dalam kode menggunakan Bahasa Indonesia jika memungkinkan.

Contoh:

const halamanAktif = ref(1)
const temuanTerpilih = ref<Temuan | null>(null)
const daftarTemuan = ref<Temuan[]>([])

Nama teknologi resmi tetap:

Vue
TypeScript
Inertia
PDF.js
Tailwind
API
JSON
SVG
Canvas 13. Struktur Navigasi
Admin
Dashboard
Dokumen
Pemeriksaan
Pengguna
Aktivitas
Petugas Pemeriksa
Dashboard
Dokumen Masuk
Pemeriksaan
Riwayat Pemeriksaan
Pihak Pengaju
Dashboard
Kirim Dokumen
Dokumen Saya
Hasil Pemeriksaan
Revisi 14. Dashboard Admin

Dashboard menampilkan informasi operasional.

Informasi
Total Dokumen
Menunggu Pemeriksaan
Sedang Diperiksa
Selesai
Memerlukan Perbaikan
Aktivitas

Menampilkan aktivitas terbaru:

Dokumen baru diterima
Pemeriksaan dimulai
Pemeriksaan selesai
Dokumen dikembalikan
Dokumen revisi diterima 15. Manajemen Pengguna

Admin dapat melihat:

Nama
Username
Role
Status
Tanggal Dibuat

Action:

Tambah
Edit
Aktifkan
Nonaktifkan 16. Dashboard Petugas Pemeriksa

Dashboard petugas harus berorientasi pada pekerjaan pemeriksaan.

Menampilkan:

Menunggu Pemeriksaan
Sedang Diperiksa
Perlu Verifikasi
Selesai

Contoh:

┌─────────────────────────────────────────────┐
│ Pemeriksaan │
├─────────────┬─────────────┬─────────────────┤
│ Menunggu │ Berlangsung │ Perlu Verifikasi│
│ 8 │ 3 │ 5 │
└─────────────┴─────────────┴─────────────────┘ 17. Dokumen Masuk

Petugas melihat dokumen yang perlu diperiksa.

Kolom:

Nama Dokumen
Pengaju
Tanggal Diterima
Jumlah Halaman
Status
Jumlah Temuan
Aksi

Action:

Periksa
Lihat 18. Detail Dokumen

Menampilkan:

Nama Dokumen
Pengaju
Tanggal Upload
Ukuran File
Jumlah Halaman
Status Pemeriksaan

Action:

Mulai Pemeriksaan
Lihat Pemeriksaan 19. Status Pemrosesan

Frontend menampilkan status proses:

Dokumen Diterima
↓
Parsing PDF
↓
Rule Engine
↓
AI
↓
Penggabungan Hasil
↓
Siap Diverifikasi

Status dapat berupa:

Menunggu
Diproses
Sedang Dianalisis
Siap Diverifikasi
Selesai
Gagal 20. WORKSPACE PEMERIKSAAN

Workspace merupakan fitur utama sistem.

Layout:

┌─────────────────┬────────────────────────┬──────────────────┐
│ Daftar Temuan │ PDF Viewer │ Detail Temuan │
│ │ │ │
│ 🔴 ADM-042 │ │ ADM-042 │
│ 🟡 DOC-019 │ PDF Page │ Tidak Sesuai │
│ 🟢 FIN-032 │ │ Confidence 96% │
│ │ ┌──────────────┐ │ │
│ │ │ EVIDENCE │ │ [Sesuai] │
│ │ └──────────────┘ │ [Tidak Sesuai] │
│ │ │ [Manual] │
└─────────────────┴────────────────────────┴──────────────────┘ 21. Panel Daftar Temuan

Panel kiri menampilkan semua temuan.

Setiap temuan minimal memiliki:

Finding ID
Rule ID
Status
Confidence
Halaman
Indikator Evidence

Contoh:

🔴 ADM-042
Rule 4.1.3
Halaman 23

🟡 ADM-043
Rule 4.2.1
Halaman 31

🟢 ADM-044
Rule 4.3.2
Halaman 45 22. Filter Temuan

Petugas dapat memfilter berdasarkan:

Semua
Tidak Sesuai
Sesuai
Perlu Verifikasi

Filter tambahan:

Rule
Halaman
Severity
Status Verifikasi 23. PDF Viewer

PDF viewer harus menyediakan:

← Halaman Sebelumnya
Nomor Halaman
Halaman Berikutnya →

Fitur:

Zoom +
Zoom -
Fit Width
Fit Page
Fullscreen 24. Requirement Utama: Evidence Location

Setiap temuan dapat memiliki lokasi evidence.

Struktur:

Temuan
├── Rule ID
├── Status
├── Confidence
├── Halaman
├── Temuan
├── Rekomendasi
└── Evidence

Evidence:

Type
Coordinate System
X
Y
Width
Height 25. Format Evidence

Contoh:

{
"type": "bounding_box",
"coordinate_system": "pdf",
"x": 120,
"y": 85,
"width": 640,
"height": 120
} 26. Pemilihan Temuan

Ketika petugas memilih:

FIND-042

Frontend melakukan:

Finding dipilih
↓
Ambil nomor halaman
↓
PDF.js berpindah halaman
↓
Ambil koordinat Evidence
↓
Hitung posisi viewport
↓
Render SVG Overlay
↓
Bounding Box muncul
↓
Detail Finding ditampilkan 27. Sinkronisasi Finding dan PDF

Hubungan harus bersifat dua arah.

Finding
↓
Halaman PDF
↓
Bounding Box

Dan:

Petugas berpindah halaman
↓
Finding pada halaman tersebut
↓
Dapat ditampilkan 28. Bounding Box

Bounding box harus:

berada tepat pada lokasi evidence;
mengikuti zoom;
mengikuti perubahan ukuran viewer;
mengikuti perubahan viewport;
hanya muncul pada halaman terkait;
berubah ketika temuan berubah.

Contoh:

┌──────────────────────────┐
│ │
│ ┌─────────────┐ │
│ │ AREA TEMUAN │ │
│ └─────────────┘ │
│ │
└──────────────────────────┘ 29. Coordinate Mapping

Frontend harus melakukan transformasi:

Coordinate PDF
↓
PDF.js Viewport
↓
Browser Coordinate
↓
SVG Overlay

Hal ini diperlukan agar bounding box tetap tepat ketika:

Zoom 80%
Zoom 100%
Zoom 125%
Zoom 150% 30. Evidence Tanpa Bounding Box

Tidak semua hasil pemeriksaan pasti mempunyai bounding box.

Jika evidence tidak tersedia:

PDF tetap berpindah ke halaman
↓
Bounding Box tidak ditampilkan
↓
Detail Finding tetap ditampilkan
↓
Petugas melakukan pemeriksaan manual

UI menampilkan:

Lokasi visual evidence tidak tersedia. Diperlukan verifikasi manual.

31. Panel Detail Temuan

Panel kanan menampilkan:

Informasi Temuan
Finding ID
Rule ID
Status
Confidence
Severity
Halaman
Temuan

Deskripsi ketidaksesuaian.

Evidence
Halaman
Jenis Evidence
Lokasi
Rekomendasi

Saran perbaikan berdasarkan rule.

32. Confidence

Confidence ditampilkan secara jelas.

Contoh:

Confidence
96%

Confidence bukan keputusan akhir.

Petugas tetap melakukan verifikasi.

33. Status Temuan

Status pemeriksaan:

Sesuai
Tidak Sesuai
Perlu Verifikasi

Status verifikasi:

Belum Diverifikasi
Dikonfirmasi
Ditolak
Manual Review 34. Verifikasi Petugas

Petugas dapat melakukan:

Sesuai / Confirm

Menandakan hasil pemeriksaan dianggap benar.

Tolak

Menandakan temuan AI tidak benar.

Manual Review

Menandakan temuan membutuhkan pemeriksaan lebih lanjut.

35. Catatan Verifikasi

Petugas dapat memberikan catatan.

Contoh:

Catatan Pemeriksa:

"Temuan benar. Margin halaman genap belum menggunakan
mirror margin."

Catatan harus terkait dengan Finding.

36. Navigasi Temuan

Petugas dapat berpindah:

← Temuan Sebelumnya

Temuan 4 dari 12

Temuan Berikutnya →

Saat berpindah:

Temuan berubah
↓
Halaman PDF berubah
↓
Bounding Box berubah
↓
Detail berubah 37. Ringkasan Pemeriksaan

Setelah proses verifikasi:

Total Pemeriksaan
Sesuai
Tidak Sesuai
Manual Review
Belum Diverifikasi

Contoh:

Total Rule 42
Sesuai 34
Tidak Sesuai 6
Manual Review 2 38. Hasil Akhir

Hasil akhir pemeriksaan ditampilkan sebagai:

SESUAI

atau:

MEMERLUKAN PERBAIKAN

atau:

MEMERLUKAN VERIFIKASI

Keputusan final berasal dari hasil verifikasi petugas.

39. Pihak Pengaju

Pihak pengaju memiliki interface yang lebih sederhana.

Menu:

Dashboard
Kirim Dokumen
Dokumen Saya
Hasil Pemeriksaan
Revisi 40. Upload Dokumen

Form:

Nama Dokumen
File PDF
Keterangan

Button:

Kirim Dokumen

Setelah berhasil:

Dokumen berhasil dikirim.

Status:
Menunggu Pemeriksaan 41. Daftar Dokumen Pengaju

Kolom:

Nama Dokumen
Tanggal Dikirim
Status
Hasil
Aksi

Status:

Menunggu Pemeriksaan
Sedang Diperiksa
Selesai
Memerlukan Perbaikan 42. Hasil Pemeriksaan Pengaju

Pengaju dapat melihat:

Status Akhir
Jumlah Temuan
Temuan
Rekomendasi
Catatan Pemeriksa

Jika diperlukan, pengaju dapat melihat halaman tempat temuan berada.

Namun fitur verifikasi tetap hanya dimiliki petugas.

43. Revisi Dokumen

Jika dokumen memerlukan perbaikan:

Hasil Pemeriksaan
↓
Memerlukan Perbaikan
↓
Upload Revisi
↓
Pemeriksaan Kembali 44. Riwayat Pemeriksaan

Sistem harus dapat menampilkan riwayat:

Dokumen
↓
Versi 1
↓
Pemeriksaan
↓
Revisi
↓
Versi 2
↓
Pemeriksaan kembali

Frontend harus dapat membedakan setiap versi dokumen.

45. Notifikasi

Frontend menampilkan notifikasi untuk:

Dokumen berhasil dikirim
Pemeriksaan dimulai
Pemeriksaan selesai
Dokumen memerlukan perbaikan
Verifikasi berhasil disimpan 46. Error State

Frontend harus menangani kondisi:

PDF gagal dimuat
Dokumen PDF tidak dapat ditampilkan.
Silakan coba kembali.
Evidence tidak tersedia
Evidence visual tidak tersedia.
Bounding Box gagal
Lokasi evidence tidak dapat ditampilkan.
Silakan lakukan verifikasi manual.
Pemeriksaan gagal
Pemeriksaan otomatis gagal.
Dokumen memerlukan pemeriksaan manual. 47. Loading State

Gunakan:

skeleton;
spinner;
progress indicator;
loading overlay.

Khusus Workspace:

Memuat dokumen...
Memuat temuan...
Memuat evidence... 48. Responsive Design

Desktop menjadi prioritas utama.

Workspace:

Desktop

┌──────────┬───────────────────┬──────────┐
│ Findings │ PDF │ Detail │
└──────────┴───────────────────┴──────────┘

Tablet:

┌──────────────────────────────┐
│ PDF │
├──────────────────────────────┤
│ Temuan / Detail │
└──────────────────────────────┘

Mobile menggunakan panel yang dapat dibuka/tutup.

49. Struktur Frontend

Struktur mengikuti konvensi Laravel/Vue:

resources/
└── js/
├── components/
│ ├── DaftarTemuan.vue
│ ├── DetailTemuan.vue
│ ├── PenampilDokumen.vue
│ ├── PanelVerifikasi.vue
│ ├── DaftarPeriksa.vue
│ └── StatusBadge.vue
│
├── pages/
│ ├── Dashboard/
│ ├── Dokumen/
│ ├── Pemeriksaan/
│ └── Pengguna/
│
├── layouts/
│ ├── TataLetakAdmin.vue
│ ├── TataLetakPemeriksa.vue
│ └── TataLetakPengaju.vue
│
├── composables/
│ ├── gunakanPdfViewer.ts
│ ├── gunakanEvidence.ts
│ └── gunakanPemeriksaan.ts
│
└── types/
├── dokumen.ts
├── temuan.ts
└── pemeriksaan.ts

Nama folder bawaan:

components/
pages/
layouts/
composables/

tetap mengikuti konvensi Vue/Laravel.

50. Komponen Utama Pemeriksaan

Workspace minimal terdiri dari:

WorkspacePemeriksaan.vue
│
├── DaftarTemuan.vue
│
├── PenampilDokumen.vue
│ ├── PDF.js
│ └── SVG/Canvas Overlay
│
└── DetailTemuan.vue
└── PanelVerifikasi.vue 51. Struktur Data Frontend

Interface utama:

interface Temuan {
id: number
rule_id: string
status: StatusTemuan
confidence: number
halaman: number
temuan: string
rekomendasi: string
evidence?: Evidence
}

Evidence:

interface Evidence {
type: 'bounding_box' | 'text' | 'page' | 'image'
coordinate_system?: string
x?: number
y?: number
width?: number
height?: number
} 52. Prinsip Penting Evidence

Evidence harus diperlakukan sebagai data pemeriksaan.

Bukan:

Finding
└── Text

Tetapi:

Finding
├── Rule
├── Status
├── Confidence
├── Description
├── Recommendation
├── Page
└── Evidence
└── Coordinate 53. Alur Utama Workspace
Petugas membuka pemeriksaan
↓
PDF dimuat
↓
Daftar temuan dimuat
↓
Petugas memilih temuan
↓
Frontend membaca nomor halaman
↓
PDF.js berpindah halaman
↓
Frontend membaca evidence
↓
Coordinate mapping
↓
SVG Overlay
↓
Bounding Box
↓
Detail temuan
↓
Petugas melakukan verifikasi
↓
Simpan keputusan 54. Arsitektur Frontend
┌────────────────────────────────────────────┐
│ Browser │
│ │
│ Vue 3 + TypeScript │
│ │
│ ┌────────────┐ ┌───────────────┐ │
│ │ Temuan │ │ PDF.js │ │
│ │ │ │ │ │
│ │ │ │ SVG Overlay │ │
│ └────────────┘ └───────────────┘ │
│ │ │ │
│ └───────┬───────┘ │
│ │ │
│ Inertia.js │
└──────────────────┬─────────────────────────┘
│
▼
Laravel
│
┌────────┴────────┐
│ │
MySQL Processing/AI 55. Batasan Frontend

Frontend tidak boleh:

menjalankan model AI;
menjalankan OCR;
menentukan Rule;
menentukan hasil pemeriksaan secara mandiri;
mengubah PDF asli;
menganggap confidence sebagai keputusan final.

Frontend hanya:

Menerima
↓
Menampilkan
↓
Memvisualisasikan
↓
Memfasilitasi Verifikasi
↓
Mengirim Keputusan 56. Definition of Done

Frontend dianggap memenuhi requirement apabila:

Dasar
Vue 3 digunakan.
TypeScript digunakan.
Inertia.js digunakan.
Tailwind CSS digunakan.
shadcn-vue digunakan.
Tidak menggunakan Nuxt.
Tidak menggunakan React.
Tidak menggunakan HTMX.
Pemeriksaan
Dokumen dapat ditampilkan.
Status pemeriksaan ditampilkan.
Daftar temuan ditampilkan.
Detail temuan ditampilkan.
Confidence ditampilkan.
Recommendation ditampilkan.
PDF
PDF.js digunakan.
PDF dapat dirender.
Navigasi halaman tersedia.
Zoom tersedia.
Fullscreen tersedia.
Evidence
Nomor halaman tersedia.
Evidence tersedia.
Bounding Box dapat ditampilkan.
SVG/Canvas Overlay digunakan.
Bounding Box mengikuti zoom.
Bounding Box mengikuti viewport.
Finding dapat mengontrol navigasi PDF.
Evidence tanpa bounding box dapat ditangani.
Verifikasi
Confirm tersedia.
Reject tersedia.
Manual Review tersedia.
Catatan dapat ditambahkan.
Status verifikasi ditampilkan.
Hasil akhir dapat ditampilkan.
Pengaju
Upload dokumen.
Melihat status.
Melihat hasil.
Melihat temuan.
Mengirim revisi. 57. Prinsip Desain Final

Sistem harus selalu mempertahankan hubungan:

RULE
↓
FINDING
↓
EVIDENCE
↓
PAGE
↓
COORDINATE
↓
PDF VIEWER
↓
BOUNDING BOX
↓
VERIFIKASI PETUGAS

Dengan demikian, sistem tidak hanya memberikan jawaban:

"Dokumen tidak sesuai."

Tetapi memberikan informasi lengkap:

"Dokumen tidak sesuai pada Rule 4.1.3, ditemukan pada halaman 23, berikut bagian dokumen yang menjadi evidence, berikut penjelasan masalahnya, berikut rekomendasinya, dan berikut keputusan/verifikasi petugas."
