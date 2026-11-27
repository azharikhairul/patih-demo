export interface FindingOccurrence {
    id: number | string;
    ruleCode: string;
    halaman: number;
    status: 'Sesuai' | 'Tidak Sesuai' | 'Verifikasi' | 'Belum Dievaluasi' | 'Tidak Berlaku';
    temuanSistem: string;
    catatanAI: string;
    evidenceType?: string;
    evidenceData?: {
        bbox?: { x: number; y: number; width: number; height: number };
        page_width?: number;
        page_height?: number;
        matched_text?: string;
        snippet?: string;
        target?: string;
        series_label?: string;
        comparison_values?: string[];
        details?: any[];
        [key: string]: any;
    };
    isVerified?: boolean;
    catatanPetugas?: string;
}

export interface TemuanPemeriksaan {
    id: string;
    ruleCode: string;
    title: string;
    category: string;
    status: 'Sesuai' | 'Tidak Sesuai' | 'Verifikasi' | 'Belum Dievaluasi' | 'Tidak Berlaku';
    ruleDetail: string;
    halaman: number;
    ketentuanStandard: string;
    temuanSistem: string;
    catatanAI: string;
    evidenceType?:
        | 'margin'
        | 'font'
        | 'paper'
        | 'orientation'
        | 'graphic'
        | 'table'
        | 'table_decimal'
        | string;
    evidenceData?: {
        bbox?: { x: number; y: number; width: number; height: number };
        page_width?: number;
        page_height?: number;
        matched_text?: string;
        snippet?: string;
        target?: string;
        series_label?: string;
        comparison_values?: string[];
        details?: any[];
        [key: string]: any;
    };
    isVerified?: boolean;
    catatanPetugas?: string;
    findingsCount?: number;
    findings?: FindingOccurrence[];
}

export interface AvailableVersion {
    id: number;
    versi: number;
    versiLabel: string;
    nama_file: string;
    status: string;
    status_raw: string;
    jumlah_halaman?: number;
    created_at: string;
    keterangan: string;
    preview_url: string;
    download_url: string;
    workspace_url: string;
    preprocessing_status?: 'pending' | 'processing' | 'ready' | 'failed' | 'cancelled' | string;
    preprocessing_progress?: number;
    preprocessing_stage?: string | null;
    preprocessing_error?: string | null;
    preprocessing_started_at?: string | null;
    preprocessing_completed_at?: string | null;
    can_inspect?: boolean;
    stats: {
        total: number;
        evaluated?: number;
        sesuai: number;
        tidakSesuai: number;
        verifikasi: number;
        belumDievaluasi?: number;
        tidakBerlaku?: number;
        score: number;
    };
    findings?: any[];
}

export interface RuleCategory {
    id: string;
    name: string;
    isOpen: boolean;
    totalFindings?: number;
    parent_rule_results?: number;
    items: TemuanPemeriksaan[];
}

export interface PageFindingEntry {
    rule: TemuanPemeriksaan;
    finding: FindingOccurrence;
}
