export interface BabBreakdown {
    stage?: number;
    title?: string;
    bab?: string;
    total: number;
    compliant?: number;
    nonCompliant?: number;
    verification?: number;
    sesuai?: number;
    kritis?: number;
    mayor?: number;
    minor?: number;
    tidak_sesuai?: number;
    verifikasi?: number;
    status?: string;
}

export type StageBreakdown = BabBreakdown;

export interface ActivityHistory {
    time: string;
    user: string;
    action: string;
}

export interface DokumenDetail {
    id: number;
    insCode: string;
    docCode: string;
    judul: string;
    pengaju: string;
    instansi: string;
    reviewer: string;
    tanggal_diterima: string;
    jumlah_halaman: number;
    status:
        | 'Menunggu Pemeriksaan'
        | 'Sedang Diperiksa'
        | 'Selesai'
        | 'Memerlukan Perbaikan'
        | 'Perlu Perbaikan'
        | string;
    jumlah_temuan: number;
    ukuran_file: string;
    versi: string;
    totalItems: number;
    compliantItems: number;
    nonCompliantItems: number;
    verificationNeeded: number;
    kritis?: number;
    mayor?: number;
    minor?: number;
    stageBreakdown?: BabBreakdown[];
    babBreakdown: BabBreakdown[];
    history: ActivityHistory[];
    download_url?: string;
    workspace_url?: string;
}

export const defaultAdminDokumenData: DokumenDetail[] = [
    {
        id: 101,
        insCode: 'INS-101',
        docCode: 'DOC-2026-081',
        judul: 'Publikasi Ekonomi Gorontalo TW II 2026',
        pengaju: 'Budi Santoso',
        instansi: 'Dinas Kominfo',
        reviewer: 'Siti Rahmawati, S.Stat',
        tanggal_diterima: '26 Aug 2026 08:30',
        jumlah_halaman: 124,
        status: 'Sedang Diperiksa',
        jumlah_temuan: 18,
        ukuran_file: '14.2 MB',
        versi: 'v1.0',
        totalItems: 120,
        compliantItems: 94,
        nonCompliantItems: 18,
        verificationNeeded: 8,
        babBreakdown: [
            {
                bab: '4.1 Desain & Tata Letak',
                total: 30,
                compliant: 22,
                nonCompliant: 6,
                verification: 2,
            },
            {
                bab: '4.2 Halaman Kover',
                total: 15,
                compliant: 12,
                nonCompliant: 3,
                verification: 0,
            },
            {
                bab: '4.3 Halaman Pendahuluan',
                total: 20,
                compliant: 18,
                nonCompliant: 1,
                verification: 1,
            },
            {
                bab: '4.4 Halaman Isi',
                total: 40,
                compliant: 30,
                nonCompliant: 6,
                verification: 4,
            },
            {
                bab: '4.5 Halaman Penutup',
                total: 15,
                compliant: 12,
                nonCompliant: 2,
                verification: 1,
            },
        ],
        history: [
            {
                time: '26 Aug 2026 08:30',
                user: 'Budi Santoso',
                action: 'Mengajukan dokumen v1.0',
            },
            {
                time: '26 Aug 2026 08:45',
                user: 'System AI Engine',
                action: 'Memulai ekstraksi OCR & Vision analysis',
            },
            {
                time: '26 Aug 2026 09:10',
                user: 'Siti Rahmawati',
                action: 'Membuka workspace pemeriksaan',
            },
        ],
    },
    {
        id: 102,
        insCode: 'INS-102',
        docCode: 'DOC-2026-079',
        judul: 'Statistik Sosial & Kesejahteraan Rakyat Gorontalo 2026',
        pengaju: 'Rina Amelia, M.Si',
        instansi: 'Bappeda',
        reviewer: 'Siti Rahmawati, S.Stat',
        tanggal_diterima: '25 Aug 2026 14:00',
        jumlah_halaman: 168,
        status: 'Sedang Diperiksa',
        jumlah_temuan: 9,
        ukuran_file: '18.8 MB',
        versi: 'v1.2',
        totalItems: 115,
        compliantItems: 102,
        nonCompliantItems: 9,
        verificationNeeded: 4,
        babBreakdown: [
            {
                bab: '4.1 Desain & Tata Letak',
                total: 25,
                compliant: 23,
                nonCompliant: 2,
                verification: 0,
            },
            {
                bab: '4.2 Halaman Kover',
                total: 15,
                compliant: 15,
                nonCompliant: 0,
                verification: 0,
            },
            {
                bab: '4.3 Halaman Pendahuluan',
                total: 20,
                compliant: 19,
                nonCompliant: 1,
                verification: 0,
            },
            {
                bab: '4.4 Halaman Isi',
                total: 40,
                compliant: 32,
                nonCompliant: 5,
                verification: 3,
            },
            {
                bab: '4.5 Halaman Penutup',
                total: 15,
                compliant: 13,
                nonCompliant: 1,
                verification: 1,
            },
        ],
        history: [
            {
                time: '25 Aug 2026 14:00',
                user: 'Rina Amelia',
                action: 'Mengajukan dokumen v1.2',
            },
            {
                time: '25 Aug 2026 15:30',
                user: 'Siti Rahmawati',
                action: 'Menyelesaikan verifikasi awal AI',
            },
        ],
    },
    {
        id: 103,
        insCode: 'INS-103',
        docCode: 'DOC-2026-072',
        judul: 'Indikator Pertanian & Pangan Provinsi Gorontalo 2026',
        pengaju: 'Budi Santoso',
        instansi: 'Dinas Kominfo',
        reviewer: 'Dr. Hendra Wijaya',
        tanggal_diterima: '24 Aug 2026 11:20',
        jumlah_halaman: 86,
        status: 'Memerlukan Perbaikan',
        jumlah_temuan: 18,
        ukuran_file: '9.5 MB',
        versi: 'v1.0',
        totalItems: 95,
        compliantItems: 72,
        nonCompliantItems: 18,
        verificationNeeded: 5,
        babBreakdown: [
            {
                bab: '4.1 Desain & Tata Letak',
                total: 20,
                compliant: 14,
                nonCompliant: 6,
                verification: 0,
            },
            {
                bab: '4.2 Halaman Kover',
                total: 15,
                compliant: 10,
                nonCompliant: 5,
                verification: 0,
            },
            {
                bab: '4.3 Halaman Pendahuluan',
                total: 15,
                compliant: 13,
                nonCompliant: 2,
                verification: 0,
            },
            {
                bab: '4.4 Halaman Isi',
                total: 30,
                compliant: 23,
                nonCompliant: 4,
                verification: 3,
            },
            {
                bab: '4.5 Halaman Penutup',
                total: 15,
                compliant: 12,
                nonCompliant: 1,
                verification: 2,
            },
        ],
        history: [
            {
                time: '24 Aug 2026 11:20',
                user: 'Budi Santoso',
                action: 'Mengajukan dokumen v1.0',
            },
            {
                time: '24 Aug 2026 16:00',
                user: 'Dr. Hendra Wijaya',
                action: 'Mengirim catatan perbaikan ke pengaju',
            },
        ],
    },
    {
        id: 104,
        insCode: 'INS-104',
        docCode: 'DOC-2026-065',
        judul: 'Profil Daerah & Kemiskinan Kabupaten Gorontalo 2025',
        pengaju: 'Rina Amelia, M.Si',
        instansi: 'Bappeda',
        reviewer: 'Dr. Hendra Wijaya',
        tanggal_diterima: '20 Aug 2026 09:15',
        jumlah_halaman: 210,
        status: 'Selesai',
        jumlah_temuan: 2,
        ukuran_file: '22.1 MB',
        versi: 'v2.0',
        totalItems: 130,
        compliantItems: 128,
        nonCompliantItems: 2,
        verificationNeeded: 0,
        babBreakdown: [
            {
                bab: '4.1 Desain & Tata Letak',
                total: 30,
                compliant: 30,
                nonCompliant: 0,
                verification: 0,
            },
            {
                bab: '4.2 Halaman Kover',
                total: 15,
                compliant: 15,
                nonCompliant: 0,
                verification: 0,
            },
            {
                bab: '4.3 Halaman Pendahuluan',
                total: 25,
                compliant: 25,
                nonCompliant: 0,
                verification: 0,
            },
            {
                bab: '4.4 Halaman Isi',
                total: 45,
                compliant: 44,
                nonCompliant: 1,
                verification: 0,
            },
            {
                bab: '4.5 Halaman Penutup',
                total: 15,
                compliant: 14,
                nonCompliant: 1,
                verification: 0,
            },
        ],
        history: [
            {
                time: '20 Aug 2026 09:15',
                user: 'Rina Amelia',
                action: 'Mengajukan dokumen revisi v2.0',
            },
            {
                time: '21 Aug 2026 10:30',
                user: 'Dr. Hendra Wijaya',
                action: 'Menyetujui dokumen & menetapkan status SELESAI',
            },
        ],
    },
    {
        id: 105,
        insCode: 'INS-105',
        docCode: 'DOC-2026-058',
        judul: 'Laporan Ketenagakerjaan Provinsi Gorontalo 2026',
        pengaju: 'Budi Santoso',
        instansi: 'Dinas Kominfo',
        reviewer: 'Belum Ditugaskan',
        tanggal_diterima: '26 Aug 2026 07:15',
        jumlah_halaman: 98,
        status: 'Menunggu Pemeriksaan',
        jumlah_temuan: 0,
        ukuran_file: '11.4 MB',
        versi: 'v1.0',
        totalItems: 110,
        compliantItems: 0,
        nonCompliantItems: 0,
        verificationNeeded: 0,
        babBreakdown: [],
        history: [
            {
                time: '26 Aug 2026 07:15',
                user: 'Budi Santoso',
                action: 'Mengajukan dokumen baru v1.0',
            },
        ],
    },
];
