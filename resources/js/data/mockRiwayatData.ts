export interface BabBreakdown {
    stage?: number;
    title?: string;
    bab?: string;
    total: number;
    sesuai?: number;
    kritis?: number;
    mayor?: number;
    minor?: number;
    tidak_sesuai?: number;
    verifikasi?: number;
    compliant?: number;
    nonCompliant?: number;
    verification?: number;
    status?: string;
}

export type StageBreakdown = BabBreakdown;

export interface AktivitasItem {
    waktu: string;
    actor: string;
    action: string;
}

export interface RiwayatInspeksi {
    id: string;
    docCode: string;
    judul: string;
    kategori: string;
    pengaju: string;
    instansi: string;
    petugas: string;
    versi: string;
    halaman: number;
    tanggal: string;
    waktu_pengajuan: string;
    status: 'Menunggu Pemeriksaan' | 'Sedang Diperiksa' | 'Perlu Perbaikan' | 'Selesai' | string;
    total_item: number;
    sesuai: number;
    tidak_sesuai: number;
    verifikasi: number;
    kritis?: number;
    mayor?: number;
    minor?: number;
    stage_breakdown?: BabBreakdown[];
    bab_breakdown: BabBreakdown[];
    aktivitas: AktivitasItem[];
    versi_number?: number;
    document_id?: number;
    workspace_url?: string;
    detail_url?: string;
}

export const defaultRiwayatData: RiwayatInspeksi[] = [
    {
        id: 'INS-101',
        docCode: 'DOC-2026-081',
        judul: 'Publikasi Ekonomi Gorontalo TW II 2026',
        kategori: 'Statistik Ekonomi',
        pengaju: 'Budi Santoso',
        instansi: 'Dinas Kominfo',
        petugas: 'Siti Rahmawati, S.Stat',
        versi: 'v1.0',
        halaman: 124,
        tanggal: '26 Aug 2026',
        waktu_pengajuan: '26 Aug 2026 08:30',
        status: 'Perlu Perbaikan',
        total_item: 120,
        sesuai: 94,
        tidak_sesuai: 18,
        verifikasi: 8,
        bab_breakdown: [
            {
                bab: '4.1 Desain & Tata Letak',
                total: 30,
                sesuai: 22,
                tidak_sesuai: 6,
                verifikasi: 2,
            },
            {
                bab: '4.2 Halaman Kover',
                total: 15,
                sesuai: 12,
                tidak_sesuai: 3,
                verifikasi: 0,
            },
            {
                bab: '4.3 Halaman Pendahuluan',
                total: 20,
                sesuai: 18,
                tidak_sesuai: 1,
                verifikasi: 1,
            },
            {
                bab: '4.4 Halaman Isi',
                total: 40,
                sesuai: 30,
                tidak_sesuai: 6,
                verifikasi: 4,
            },
            {
                bab: '4.5 Halaman Penutup',
                total: 15,
                sesuai: 12,
                tidak_sesuai: 2,
                verifikasi: 1,
            },
        ],
        aktivitas: [
            {
                waktu: '26 Aug 2026 08:30',
                actor: 'Budi Santoso',
                action: 'Mengajukan dokumen v1.0',
            },
            {
                waktu: '26 Aug 2026 08:45',
                actor: 'System AI Engine',
                action: 'Memulai ekstraksi OCR & Vision analysis',
            },
            {
                waktu: '26 Aug 2026 09:10',
                actor: 'Siti Rahmawati',
                action: 'Membuka workspace pemeriksaan',
            },
        ],
    },
    {
        id: 'INS-102',
        docCode: 'DOC-2026-079',
        judul: 'Statistik Sosial & Kesejahteraan Rakyat Gorontalo 2026',
        kategori: 'Statistik Sosial',
        pengaju: 'Rina Amelia, M.Si',
        instansi: 'Bappeda',
        petugas: 'Ahmad Fauzi, M.Si',
        versi: 'v1.2',
        halaman: 168,
        tanggal: '25 Aug 2026',
        waktu_pengajuan: '25 Aug 2026 14:00',
        status: 'Menunggu Pemeriksaan',
        total_item: 115,
        sesuai: 102,
        tidak_sesuai: 9,
        verifikasi: 4,
        bab_breakdown: [
            {
                bab: '4.1 Desain & Tata Letak',
                total: 28,
                sesuai: 25,
                tidak_sesuai: 2,
                verifikasi: 1,
            },
            {
                bab: '4.2 Halaman Kover',
                total: 15,
                sesuai: 14,
                tidak_sesuai: 1,
                verifikasi: 0,
            },
            {
                bab: '4.3 Halaman Pendahuluan',
                total: 22,
                sesuai: 20,
                tidak_sesuai: 1,
                verifikasi: 1,
            },
            {
                bab: '4.4 Halaman Isi',
                total: 35,
                sesuai: 30,
                tidak_sesuai: 4,
                verifikasi: 1,
            },
            {
                bab: '4.5 Halaman Penutup',
                total: 15,
                sesuai: 13,
                tidak_sesuai: 1,
                verifikasi: 1,
            },
        ],
        aktivitas: [
            {
                waktu: '25 Aug 2026 14:00',
                actor: 'Rina Amelia, M.Si',
                action: 'Mengajukan revisi naskah v1.2',
            },
            {
                waktu: '25 Aug 2026 14:05',
                actor: 'System AI Engine',
                action: 'Selesai melakukan verifikasi otomatis berkas',
            },
        ],
    },
    {
        id: 'INS-103',
        docCode: 'DOC-2026-072',
        judul: 'Indikator Pertanian & Pangan Provinsi Gorontalo 2026',
        kategori: 'Statistik Pertanian',
        pengaju: 'Budi Santoso',
        instansi: 'Dinas Kominfo',
        petugas: 'Siti Rahmawati, S.Stat',
        versi: 'v1.0',
        halaman: 86,
        tanggal: '24 Aug 2026',
        waktu_pengajuan: '24 Aug 2026 11:20',
        status: 'Perlu Perbaikan',
        total_item: 95,
        sesuai: 72,
        tidak_sesuai: 18,
        verifikasi: 5,
        bab_breakdown: [
            {
                bab: '4.1 Desain & Tata Letak',
                total: 25,
                sesuai: 18,
                tidak_sesuai: 5,
                verifikasi: 2,
            },
            {
                bab: '4.2 Halaman Kover',
                total: 12,
                sesuai: 9,
                tidak_sesuai: 3,
                verifikasi: 0,
            },
            {
                bab: '4.3 Halaman Pendahuluan',
                total: 18,
                sesuai: 15,
                tidak_sesuai: 2,
                verifikasi: 1,
            },
            {
                bab: '4.4 Halaman Isi',
                total: 28,
                sesuai: 20,
                tidak_sesuai: 6,
                verifikasi: 2,
            },
            {
                bab: '4.5 Halaman Penutup',
                total: 12,
                sesuai: 10,
                tidak_sesuai: 2,
                verifikasi: 0,
            },
        ],
        aktivitas: [
            {
                waktu: '24 Aug 2026 11:20',
                actor: 'Budi Santoso',
                action: 'Mengajukan dokumen v1.0',
            },
            {
                waktu: '24 Aug 2026 13:00',
                actor: 'Siti Rahmawati',
                action: 'Finalisasi: Status Perlu Perbaikan',
            },
        ],
    },
    {
        id: 'INS-104',
        docCode: 'DOC-2026-065',
        judul: 'Profil Daerah & Kemiskinan Kabupaten Gorontalo 2025',
        kategori: 'Profil Daerah',
        pengaju: 'Rina Amelia, M.Si',
        instansi: 'Bappeda',
        petugas: 'Ahmad Fauzi, M.Si',
        versi: 'v2.0',
        halaman: 210,
        tanggal: '20 Aug 2026',
        waktu_pengajuan: '20 Aug 2026 09:15',
        status: 'Selesai',
        total_item: 130,
        sesuai: 128,
        tidak_sesuai: 2,
        verifikasi: 0,
        bab_breakdown: [
            {
                bab: '4.1 Desain & Tata Letak',
                total: 35,
                sesuai: 35,
                tidak_sesuai: 0,
                verifikasi: 0,
            },
            {
                bab: '4.2 Halaman Kover',
                total: 15,
                sesuai: 15,
                tidak_sesuai: 0,
                verifikasi: 0,
            },
            {
                bab: '4.3 Halaman Pendahuluan',
                total: 25,
                sesuai: 24,
                tidak_sesuai: 1,
                verifikasi: 0,
            },
            {
                bab: '4.4 Halaman Isi',
                total: 40,
                sesuai: 39,
                tidak_sesuai: 1,
                verifikasi: 0,
            },
            {
                bab: '4.5 Halaman Penutup',
                total: 15,
                sesuai: 15,
                tidak_sesuai: 0,
                verifikasi: 0,
            },
        ],
        aktivitas: [
            {
                waktu: '20 Aug 2026 09:15',
                actor: 'Rina Amelia, M.Si',
                action: 'Mengajukan dokumen versi final v2.0',
            },
            {
                waktu: '20 Aug 2026 11:30',
                actor: 'Ahmad Fauzi',
                action: 'Finalisasi: Status Selesai & Sesuai Pedoman',
            },
        ],
    },
    {
        id: 'INS-098',
        docCode: 'DOC-2026-050',
        judul: 'Statistik Perikanan Provinsi Gorontalo 2025',
        kategori: 'Statistik Perikanan',
        pengaju: 'Budi Santoso',
        instansi: 'Dinas Kominfo',
        petugas: 'Siti Rahmawati, S.Stat',
        versi: 'v1.1',
        halaman: 94,
        tanggal: '15 Aug 2026',
        waktu_pengajuan: '15 Aug 2026 10:15',
        status: 'Selesai',
        total_item: 108,
        sesuai: 108,
        tidak_sesuai: 0,
        verifikasi: 0,
        bab_breakdown: [
            {
                bab: '4.1 Desain & Tata Letak',
                total: 28,
                sesuai: 28,
                tidak_sesuai: 0,
                verifikasi: 0,
            },
            {
                bab: '4.2 Halaman Kover',
                total: 12,
                sesuai: 12,
                tidak_sesuai: 0,
                verifikasi: 0,
            },
            {
                bab: '4.3 Halaman Pendahuluan',
                total: 20,
                sesuai: 20,
                tidak_sesuai: 0,
                verifikasi: 0,
            },
            {
                bab: '4.4 Halaman Isi',
                total: 36,
                sesuai: 36,
                tidak_sesuai: 0,
                verifikasi: 0,
            },
            {
                bab: '4.5 Halaman Penutup',
                total: 12,
                sesuai: 12,
                tidak_sesuai: 0,
                verifikasi: 0,
            },
        ],
        aktivitas: [
            {
                waktu: '15 Aug 2026 10:15',
                actor: 'Budi Santoso',
                action: 'Mengajukan dokumen v1.1',
            },
            {
                waktu: '15 Aug 2026 14:00',
                actor: 'Siti Rahmawati',
                action: 'Finalisasi: Status Selesai',
            },
        ],
    },
];
