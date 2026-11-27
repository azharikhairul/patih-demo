export interface InspectionStats {
    total: number;
    kritis?: number;
    mayor?: number;
    minor?: number;
    sesuai?: number;
    tidakSesuai?: number;
    verifikasi?: number;
    score?: number;
    tidakBerlaku?: number;
    belumDievaluasi?: number;
}

export interface VersiDokumen {
    id: string | number;
    versi: string;
    versiNumber?: number;
    nama_file: string;
    tipe: string;
    halaman: string;
    ukuran: string;
    waktu_upload: string;
    status:
        | 'Menunggu Pemeriksaan'
        | 'Sedang Diperiksa'
        | 'Perlu Perbaikan'
        | 'Selesai'
        | string;
    status_label?: string;
    keterangan: string;
    ringkasan_ai?: string;
    catatan_reviewer?: string;
    pengunggah: string;
    pemeriksa?: string;
    pemeriksa_email?: string;
    is_aktif?: boolean;
    workspace_url?: string;
    download_url?: string;
    stats?: InspectionStats;
    active_inspection?: any;
    preprocessing_status?: 'pending' | 'processing' | 'ready' | 'failed' | 'cancelled' | string;
    preprocessing_progress?: number;
    preprocessing_stage?: string | null;
    preprocessing_error?: string | null;
    preprocessing_started_at?: string | null;
    preprocessing_completed_at?: string | null;
    can_inspect?: boolean;
}

export interface DetailDokumenData {
    id: string | number;
    docCode: string;
    judul: string;
    pengaju_nama: string;
    pengaju_email: string;
    tanggal_pengajuan: string;
    riwayat_versi: VersiDokumen[];
    preprocessing_status?: 'pending' | 'processing' | 'ready' | 'failed' | 'cancelled' | string;
    preprocessing_progress?: number;
    preprocessing_stage?: string | null;
    preprocessing_error?: string | null;
    preprocessing_started_at?: string | null;
    preprocessing_completed_at?: string | null;
    can_inspect?: boolean;
}
