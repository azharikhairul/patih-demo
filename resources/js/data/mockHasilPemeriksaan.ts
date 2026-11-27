export interface FindingOccurrence {
    id: string;
    page: number;
    title: string;
    detail: string;
    targetId: string;
}

export interface ItemPemeriksaan {
    kode: string;
    nama: string;
    bab: string;
    halaman: string;
    status: 'Lolos' | 'Perlu Perbaikan' | 'Verifikasi Manual';
    standar: string;
    temuan: string;
    toleransi?: string;
    occurrences?: FindingOccurrence[];
}

export interface LaporanHasil {
    id: string;
    docCode: string;
    judul: string;
    pengaju: string;
    instansi: string;
    petugas: string;
    versi: string;
    totalHalaman: number;
    tanggalMasuk: string;
    tanggalSelesai: string;
    status: 'Selesai' | 'Perlu Perbaikan' | 'Menunggu Pemeriksaan';
    skorKepatuhan: number;
    totalAturan: number;
    sesuaiCount: number;
    perbaikanCount: number;
    verifikasiCount: number;
    catatanPetugas: string;
    items: ItemPemeriksaan[];
}

export const mockHasilDatabase: Record<string, LaporanHasil> = {
    'INS-101': {
        id: 'INS-101',
        docCode: 'DOC-2026-081',
        judul: 'BADAN PUSAT STATISTIK INDIKATOR EKONOMI DAN SOSIAL 2026 KOTA JAKARTA PUSAT',
        pengaju: 'Pihak Pengaju',
        instansi: 'BPS Kota Jakarta Pusat',
        petugas: 'Siti Rahmawati, S.Tr.Stat (Quality Control BPS)',
        versi: 'v1',
        totalHalaman: 15,
        tanggalMasuk: '26 Agu 2026 17:31',
        tanggalSelesai: '26 Agu 2026 18:45',
        status: 'Perlu Perbaikan',
        skorKepatuhan: 82,
        totalAturan: 27,
        sesuaiCount: 22,
        perbaikanCount: 4,
        verifikasiCount: 1,
        catatanPetugas:
            'Naskah secara umum tersusun rapi. Namun mohon perbaiki margin halaman dalam untuk kebutuhan jilid buku fisik (min 3.0 cm) serta sinkronkan header tabel pada halaman isi.',
        items: [
            {
                kode: '4.1.1',
                nama: 'Ukuran Halaman & Margin',
                bab: 'Tahap 2: Inventarisasi Struktur Fisik, Halaman & Anatomi',
                halaman: 'Hal 1 - 15',
                status: 'Perlu Perbaikan',
                standar:
                    'Margin Atas 2.5cm, Bawah 2.5cm, Dalam 3.0cm, Luar 2.0cm (A4/B5).',
                temuan: 'Margin dalam terdeteksi 2.2cm pada halaman ganjil (kurang dari 3.0cm).',
                toleransi: 'Maksimal deviasi ±0.1cm.',
                occurrences: [
                    {
                        id: 'occ-4.1.1-p1',
                        page: 1,
                        title: 'Halaman 1 (Paragraf 1)',
                        detail: 'Margin dalam terdeteksi 2.2 cm pada lembar ganjil (Std: 3.0 cm).',
                        targetId: 'marker-4.1.1',
                    },
                    {
                        id: 'occ-4.1.1-p3',
                        page: 3,
                        title: 'Halaman 3 (Batas Tabel)',
                        detail: 'Lebar tabel melampaui margin luar kanan naskah (1.8 cm, Std: 2.0 cm).',
                        targetId: 'marker-4.1.1-p3',
                    },
                ],
            },
            {
                kode: '4.1.2',
                nama: 'Konsistensi Font & Grid',
                bab: 'Tahap 2: Inventarisasi Struktur Fisik, Halaman & Anatomi',
                halaman: 'Seluruh Halaman',
                status: 'Lolos',
                standar:
                    'Font sans-serif resmi BPS (Plus Jakarta Sans/Helvetica) 10-11pt.',
                temuan: 'Font konsisten menggunakan Plus Jakarta Sans 10pt.',
            },
            {
                kode: '4.1.3',
                nama: 'Mirror Margin Penjilidan',
                bab: 'Tahap 2: Inventarisasi Struktur Fisik, Halaman & Anatomi',
                halaman: 'Hal 2, 4, 6, 8',
                status: 'Perlu Perbaikan',
                standar:
                    'Mirror margin aktif untuk penataan halaman bolak-balik.',
                temuan: 'Halaman genap belum menerapkan mirror margin otomatis.',
                occurrences: [
                    {
                        id: 'occ-4.1.3-p2',
                        page: 2,
                        title: 'Halaman 2 (Sisi Balik Genap)',
                        detail: 'Mirror margin punggung buku belum aktif otomatis (2.2 cm).',
                        targetId: 'marker-4.1.3',
                    },
                    {
                        id: 'occ-4.1.3-p4',
                        page: 4,
                        title: 'Halaman 4 (Halaman Visual)',
                        detail: 'Batas lipatan punggung jilid mendesak margin kiri visual grafik.',
                        targetId: 'marker-4.1.3-p4',
                    },
                ],
            },
            {
                kode: '4.1.4',
                nama: 'Penomoran Halaman (Pagination)',
                bab: 'Tahap 2: Inventarisasi Struktur Fisik, Halaman & Anatomi',
                halaman: 'Hal i - iii, Hal 1 - 12',
                status: 'Lolos',
                standar:
                    'Angka Romawi kecil pada pengantar, angka Arab pada isi.',
                temuan: 'Format penomoran halaman tepat dan runtut.',
            },
            {
                kode: '4.2.1',
                nama: 'Logo dan Identitas BPS',
                bab: 'Tahap 3: Pemeriksaan Kover, Judul, Katalog, Tim & Kontributor',
                halaman: 'Kover Depan',
                status: 'Lolos',
                standar: 'Logo BPS pojok kiri atas resolusi minimal 300 DPI.',
                temuan: 'Logo BPS tajam (450 DPI) dan proporsi 1:1 sesuai acuan.',
            },
            {
                kode: '4.2.2',
                nama: 'Judul & Subjudul Publikasi',
                bab: 'Tahap 3: Pemeriksaan Kover, Judul, Katalog, Tim & Kontributor',
                halaman: 'Kover Depan',
                status: 'Lolos',
                standar:
                    'Judul Bold, kontras tinggi, memuat periode dan daerah terbit.',
                temuan: 'Judul jelas terbaca dengan kontras memadai terhadap background.',
            },
            {
                kode: '4.3.1',
                nama: 'Halaman Hak Cipta & Disclaimer',
                bab: 'Tahap 4: Pemeriksaan Kata Pengantar, Preface & Singkatan',
                halaman: 'Hal ii',
                status: 'Lolos',
                standar:
                    'Memuat disclaimer, nomor katalog, dan identitas penyusun.',
                temuan: 'Informasi hak cipta dan tim penyusun lengkap.',
            },
            {
                kode: '4.3.2',
                nama: 'Daftar Isi & Sinkronisasi',
                bab: 'Tahap 4: Pemeriksaan Kata Pengantar, Preface & Singkatan',
                halaman: 'Hal iii',
                status: 'Lolos',
                standar:
                    'Nomor halaman pada daftar isi cocok 100% dengan teks isi.',
                temuan: 'Seluruh nomor bab sinkron dengan halaman fisik naskah.',
            },
            {
                kode: '4.4.1',
                nama: 'Format & Judul Tabel Statistik',
                bab: 'Tahap 6: Pemeriksaan Mendalam Bab 1 s.d. Bab 4',
                halaman: 'Hal 4, 7, 9',
                status: 'Perlu Perbaikan',
                standar:
                    'Gaya tabel terbuka (hanya garis horizontal), judul di atas tabel.',
                temuan: 'Tabel 2.1 masih menggunakan garis vertikal kolom.',
                toleransi: 'Hanya perkenankan tabel garis horizontal.',
                occurrences: [
                    {
                        id: 'occ-4.4.1-p3',
                        page: 3,
                        title: 'Halaman 3 (Tabel 4.1)',
                        detail: 'Tabel masih menggunakan garis vertikal kolom (wajib tabel terbuka).',
                        targetId: 'marker-4.4.1',
                    },
                    {
                        id: 'occ-4.4.1-p4',
                        page: 4,
                        title: 'Halaman 4 (Tabel Ringkasan IPM)',
                        detail: 'Garis batas vertikal kolom masih tercetak pada tabel ringkasan.',
                        targetId: 'marker-4.4.1-p4',
                    },
                ],
            },
            {
                kode: '4.4.2',
                nama: 'Grafik & Visualisasi Data',
                bab: 'Tahap 6: Pemeriksaan Mendalam Bab 1 s.d. Bab 4',
                halaman: 'Hal 5, 8',
                status: 'Verifikasi Manual',
                standar:
                    'Resolusi grafik minimal 300 DPI, legenda warna kontras.',
                temuan: 'Grafik 3.2 perlu dipastikan keterbacaan label angka sumbu Y saat dicetak.',
                occurrences: [
                    {
                        id: 'occ-4.4.2-p2',
                        page: 2,
                        title: 'Halaman 2 (Bagan Alur Metodologi)',
                        detail: 'Diagram bagan beresolusi 96 DPI (buram, standar minimal 300 DPI).',
                        targetId: 'marker-4.4.2-p2',
                    },
                    {
                        id: 'occ-4.4.2-p4',
                        page: 4,
                        title: 'Halaman 4 (Gambar 4.1 Tren IPM)',
                        detail: 'Keterbacaan label angka sumbu Y saat dicetak fisik pada kertas A4.',
                        targetId: 'marker-4.4.2',
                    },
                ],
            },
            {
                kode: '4.4.4',
                nama: 'Pencantuman Sumber & Catatan Kaki',
                bab: 'Tahap 6: Pemeriksaan Mendalam Bab 1 s.d. Bab 4',
                halaman: 'Hal 4, 6, 9',
                status: 'Perlu Perbaikan',
                standar:
                    'Setiap tabel/grafik wajib memuat baris "Sumber: ..." di bawahnya.',
                temuan: 'Tabel 3.2 belum mencantumkan keterangan Sumber data.',
                occurrences: [
                    {
                        id: 'occ-4.4.4-p3',
                        page: 3,
                        title: 'Halaman 3 (Tabel 4.1)',
                        detail: 'Atribusi Sumber data belum mencantumkan tahun rujukan survei.',
                        targetId: 'marker-4.4.4',
                    },
                    {
                        id: 'occ-4.4.4-p4',
                        page: 4,
                        title: 'Halaman 4 (Gambar 4.1)',
                        detail: 'Keterangan Sumber diagram belum lengkap sesuai standar BPS.',
                        targetId: 'marker-4.4.4-p4',
                    },
                ],
            },
            {
                kode: '4.5.1',
                nama: 'Glosarium / Konsep & Definisi',
                bab: 'Tahap 7: Pemeriksaan Mendalam Bab 5 s.d. Bab 8 & Daftar Pustaka',
                halaman: 'Hal 14 - 15',
                status: 'Lolos',
                standar:
                    'Memuat penjelasan teknis operasional indikator yang disajikan.',
                temuan: 'Konsep definisi lengkap dan disusun secara alfabetis.',
            },
        ],
    },
    'INS-103': {
        id: 'INS-103',
        docCode: 'DOC-2026-078',
        judul: 'Profil Kependudukan Provinsi Gorontalo 2026',
        pengaju: 'Pihak Pengaju',
        instansi: 'BPS Provinsi Gorontalo',
        petugas: 'Ahmad Fauzi, M.Si (Quality Control BPS)',
        versi: 'v1',
        totalHalaman: 76,
        tanggalMasuk: '24 Agu 2026 11:20',
        tanggalSelesai: '24 Agu 2026 13:10',
        status: 'Perlu Perbaikan',
        skorKepatuhan: 78,
        totalAturan: 30,
        sesuaiCount: 23,
        perbaikanCount: 6,
        verifikasiCount: 1,
        catatanPetugas:
            '1. Naikkan resolusi grafik pada bab 3 minimal 300 DPI.\n2. Sesuaikan format nomor halaman pendahuluan dengan angka Romawi kecil (i, ii, iii).\n3. Tambahkan baris Sumber pada Tabel 3.4.',
        items: [
            {
                kode: '4.1.4',
                nama: 'Penomoran Halaman Pendahuluan',
                bab: 'Tahap 2: Inventarisasi Struktur Fisik, Halaman & Anatomi',
                halaman: 'Hal 1 - 4',
                status: 'Perlu Perbaikan',
                standar:
                    'Halaman pengantar menggunakan Romawi kecil (i, ii, iii).',
                temuan: 'Halaman pengantar tercetak menggunakan angka Arab (1, 2, 3).',
            },
            {
                kode: '4.4.2',
                nama: 'Resolusi Grafik & Diagram',
                bab: 'Tahap 6: Pemeriksaan Mendalam Bab 1 s.d. Bab 4',
                halaman: 'Hal 24, 28, 31',
                status: 'Perlu Perbaikan',
                standar: 'Gambar diagram vektor/bitmap tajam minimal 300 DPI.',
                temuan: 'Grafik 3.1 & Grafik 3.3 terkompresi beresolusi 96 DPI (buram).',
            },
            {
                kode: '4.4.4',
                nama: 'Baris Sumber Tabel',
                bab: 'Tahap 6: Pemeriksaan Mendalam Bab 1 s.d. Bab 4',
                halaman: 'Hal 34',
                status: 'Perlu Perbaikan',
                standar:
                    'Setiap tabel statistik wajib mencantumkan Sumber data.',
                temuan: 'Tabel 3.4 tidak memiliki atribusi Sumber di bawah tabel.',
            },
        ],
    },
    'INS-104': {
        id: 'INS-104',
        docCode: 'DOC-2026-075',
        judul: 'PDRB Kabupaten Gorontalo Menurut Lapangan Usaha 2026',
        pengaju: 'Pihak Pengaju',
        instansi: 'BPS Kabupaten Gorontalo',
        petugas: 'Siti Rahmawati, S.Tr.Stat (Quality Control BPS)',
        versi: 'v3',
        totalHalaman: 142,
        tanggalMasuk: '23 Agu 2026 09:00',
        tanggalSelesai: '23 Agu 2026 10:15',
        status: 'Selesai',
        skorKepatuhan: 100,
        totalAturan: 32,
        sesuaiCount: 32,
        perbaikanCount: 0,
        verifikasiCount: 0,
        catatanPetugas:
            'Dokumen versi 3 telah memenuhi seluruh standar BAB 4 Pedoman Publikasi Buku BPS. Siap diterbitkan.',
        items: [
            {
                kode: '4.1.1',
                nama: 'Ukuran Halaman & Margin',
                bab: '4.1 Desain dan Tata Letak',
                halaman: 'Semua',
                status: 'Lolos',
                standar: 'Margin standar A4 BPS (2.5 - 2.5 - 3.0 - 2.0 cm).',
                temuan: 'Sesuai standar.',
            },
            {
                kode: '4.2.1',
                nama: 'Identitas & Kover BPS',
                bab: '4.2 Halaman Kover',
                halaman: 'Kover',
                status: 'Lolos',
                standar: 'Logo dan judul beresolusi tinggi.',
                temuan: 'Sesuai standar.',
            },
            {
                kode: '4.4.1',
                nama: 'Format Tabel Terbuka',
                bab: '4.4 Halaman Isi',
                halaman: 'Semua Bab',
                status: 'Lolos',
                standar: 'Tabel gaya terbuka standar BPS.',
                temuan: 'Sesuai standar.',
            },
        ],
    },
};
