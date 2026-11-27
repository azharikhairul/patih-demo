export type RuleSource = 'pedoman_bps' | 'arahan_pusat' | 'internal_provinsi' | 'lainnya';

export type InspectionType = 'text' | 'visual';

export type RuleSeverity = 'info' | 'warning' | 'error' | 'critical';

export type RuleStatus = 'draft' | 'published' | 'archived';

export interface StructuredInstructionData {
    what_to_check?: string;
    criteria?: string;
    target_scope?: string;
    condition_compliant?: string;
    condition_non_compliant?: string;
    condition_verification?: string;
    evidence_required?: string;
    recommendation_template?: string;
    visual_aspects?: string;
    text_aspects?: string;
}

export interface InspectionRuleItem {
    id?: number;
    code: string;
    rule_code: string;
    moduleId?: string | null;
    module_id?: string | null;
    title: string;
    desc?: string;
    description?: string;
    instruction?: string | null;
    instruction_data?: StructuredInstructionData | null;
    source: RuleSource;
    source_reference?: string | null;
    inspection_type: InspectionType;
    scope?: string;
    category?: string;
    type?: string;
    severity: RuleSeverity;
    status: RuleStatus;
    version: number;
    is_custom: boolean;
    active: boolean;
    is_deleted?: boolean;
    deleted_at?: string | null;
    engine?: 'text' | 'vision';
    engineLabel?: string;
    has_evaluator?: boolean;
    evaluation_domain?: string;
    created_by?: number | null;
    updated_by?: number | null;
    created_at?: string;
    updated_at?: string;
}

export interface InspectionRuleVersionItem {
    id: number;
    inspection_rule_id: number;
    version: number;
    rule_code: string;
    title: string;
    description?: string | null;
    instruction?: string | null;
    instruction_data?: StructuredInstructionData | null;
    source: RuleSource;
    source_reference?: string | null;
    inspection_type: InspectionType;
    scope?: string;
    category?: string;
    severity: RuleSeverity;
    status: RuleStatus;
    is_active: boolean;
    snapshot: Record<string, any>;
    change_reason?: string | null;
    created_by?: number | null;
    creator?: {
        id: number;
        name: string;
        email?: string;
    } | null;
    created_at: string;
}

export interface RuleFormData {
    rule_code: string;
    title: string;
    description: string;
    instruction: string;
    instruction_data: StructuredInstructionData;
    source: RuleSource;
    source_reference: string;
    inspection_type: InspectionType;
    scope: string;
    category: string;
    severity: RuleSeverity;
    status: RuleStatus;
    active: boolean;
    change_reason?: string;
}

export const RULE_SOURCE_MAP: Record<RuleSource, { label: string; badgeClass: string }> = {
    pedoman_bps: {
        label: 'Pedoman BPS',
        badgeClass: 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800',
    },
    arahan_pusat: {
        label: 'Arahan Kantor Pusat',
        badgeClass: 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/50 dark:text-purple-300 dark:border-purple-800',
    },
    internal_provinsi: {
        label: 'Ketentuan Internal Provinsi',
        badgeClass: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800',
    },
    lainnya: {
        label: 'Sumber Lainnya',
        badgeClass: 'bg-neutral-100 text-neutral-700 border-neutral-200 dark:bg-neutral-800 dark:text-neutral-300 dark:border-neutral-700',
    },
};

export const INSPECTION_TYPE_MAP: Record<InspectionType, { label: string; badgeClass: string; icon: string }> = {
    text: {
        label: 'AI Teks',
        badgeClass: 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800',
        icon: 'FileText',
    },
    visual: {
        label: 'AI Visual',
        badgeClass: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800',
        icon: 'Eye',
    },
};

export const RULE_SEVERITY_MAP: Record<RuleSeverity, { label: string; badgeClass: string }> = {
    info: {
        label: 'Info',
        badgeClass: 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300',
    },
    warning: {
        label: 'Peringatan',
        badgeClass: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300',
    },
    error: {
        label: 'Kesalahan',
        badgeClass: 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/50 dark:text-orange-300',
    },
    critical: {
        label: 'Kritis',
        badgeClass: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/50 dark:text-rose-300',
    },
};

export const RULE_STATUS_MAP: Record<RuleStatus, { label: string; badgeClass: string; dotClass: string }> = {
    draft: {
        label: 'Draft',
        badgeClass: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300',
        dotClass: 'bg-amber-500',
    },
    published: {
        label: 'Diterbitkan',
        badgeClass: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300',
        dotClass: 'bg-emerald-500',
    },
    archived: {
        label: 'Diarsipkan',
        badgeClass: 'bg-neutral-100 text-neutral-600 border-neutral-200 dark:bg-neutral-800 dark:text-neutral-400',
        dotClass: 'bg-neutral-400',
    },
};
