export type RolePengguna = 'Admin' | 'Petugas Pemeriksa' | 'Pihak Pengaju';
export type StatusPengguna = 'Aktif' | 'Nonaktif';

export interface Pengguna {
    id: number;
    name: string;
    username: string;
    email: string;
    role: RolePengguna;
    raw_role?: string;
    roles?: string[];
    display_roles?: string[];
    status: StatusPengguna;
    created_at: string;
    avatar?: string;
}

export type StatusDokumen =
    | 'Menunggu Pemeriksaan'
    | 'Sedang Diperiksa'
    | 'Selesai'
    | 'Memerlukan Perbaikan'
    | 'Draft';

export interface Dokumen {
    id: number;
    nomor_dokumen: string;
    judul: string;
    pengaju: string;
    unit_kerja: string;
    tanggal_diterima: string;
    jumlah_halaman: number;
    status: StatusDokumen;
    jumlah_temuan: number;
    ukuran_file: string;
    versi: number;
}

export interface AktivitasSistem {
    id: number;
    user: string;
    user_role: RolePengguna;
    aksi: string;
    detail: string;
    dokumen_terkait?: string;
    waktu: string;
    tipe: 'info' | 'warning' | 'success' | 'error';
}

export interface RingkasanStatistikAdmin {
    total_dokumen: number;
    menunggu_pemeriksaan: number;
    sedang_diperiksa: number;
    selesai: number;
    memerlukan_perbaikan: number;
    total_pengguna: number;
}
