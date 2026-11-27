<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    BookOpen,
    CheckCircle2,
    Clock,
    Eye,
    FileText,
    FileUp,
    FolderOpen,
    Loader2,
    RotateCcw,
} from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

import AdminDashboardHero from '@/components/admin/dashboard/AdminDashboardHero.vue';
import ApplicantDashboardStats, {
    type ApplicantStats,
} from '@/components/applicant/dashboard/ApplicantDashboardStats.vue';

interface DokumenApplicant {
    id: number | string;
    nomor_dokumen: string;
    judul: string;
    versi?: string;
    jumlah_halaman?: number;
    ukuran_file?: string;
    status: string;
    tanggal_ajukan: string;
}

const props = withDefaults(
    defineProps<{
        stats?: ApplicantStats;
        dokumenTerbaru?: DokumenApplicant[];
    }>(),
    {
        stats: () => ({
            total_dokumen: 0,
            menunggu: 0,
            diproses: 0,
            revisi: 0,
            selesai: 0,
        }),
        dokumenTerbaru: () => [],
    },
);

const page = usePage();
const userName = computed(
    () => (page.props.auth as any)?.user?.name || 'Pihak Pengaju',
);

const daftarDokumen = computed(() => {
    return props.dokumenTerbaru || [];
});

// Data 3 Pintasan Cepat (Sesuai 3 menu pada sidebar Applicant)
const applicantShortcuts = [
    {
        label: 'Ajukan Dokumen Baru',
        desc: 'Unggah draf publikasi untuk diperiksa',
        href: '/applicant/ajukan',
        icon: FileUp,
        color: 'text-emerald-600',
        bg: 'bg-emerald-50 border-emerald-100',
    },
    {
        label: 'Dokumen Saya',
        desc: 'Kelola draf naskah & riwayat versi',
        href: '/applicant/dokumen',
        icon: FolderOpen,
        color: 'text-indigo-600',
        bg: 'bg-indigo-50 border-indigo-100',
    },
    {
        label: 'Pedoman Publikasi BPS',
        desc: 'Standar aturan & tata letak resmi BPS',
        href: '/applicant/pedoman',
        icon: BookOpen,
        color: 'text-amber-600',
        bg: 'bg-amber-50 border-amber-100',
    },
];

const getStatusBadgeClass = (status: string) => {
    switch (status) {
        case 'Menunggu Pemeriksaan':
            return 'bg-amber-50 text-amber-700 border-amber-200';
        case 'Sedang Diperiksa':
            return 'bg-blue-50 text-blue-700 border-blue-200';
        case 'Memerlukan Perbaikan':
        case 'Perlu Perbaikan':
            return 'bg-rose-50 text-rose-700 border-rose-200';
        case 'Selesai':
            return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        default:
            return 'bg-neutral-100 text-neutral-600 border-neutral-200';
    }
};

const getStatusIcon = (status: string) => {
    switch (status) {
        case 'Menunggu Pemeriksaan':
            return Clock;
        case 'Sedang Diperiksa':
            return Loader2;
        case 'Memerlukan Perbaikan':
        case 'Perlu Perbaikan':
            return RotateCcw;
        case 'Selesai':
            return CheckCircle2;
        default:
            return Clock;
    }
};
</script>

<template>
    <Head title="Dashboard Pihak Pengaju" />

    <div
        class="flex h-full flex-1 flex-col gap-5 p-3.5 sm:p-5 md:p-6 w-full max-w-[1600px] mx-auto"
    >
        <!-- 1. Hero Welcome Card -->
        <AdminDashboardHero :user-name="userName" />

        <!-- 2. 5-Card Stats Grid -->
        <ApplicantDashboardStats :stats="stats" />

        <!-- 3. Pintasan Cepat (3 Kolom Sesuai Menu Pengaju) -->
        <div class="space-y-2.5">
            <h3 class="text-xs sm:text-sm font-bold text-neutral-900 tracking-tight">
                Pintasan Cepat
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                <Link
                    v-for="item in applicantShortcuts"
                    :key="item.label"
                    :href="item.href"
                    class="group flex min-w-0 cursor-pointer items-center gap-3.5 rounded-xl border border-neutral-200/90 bg-white p-3.5 shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-xs sm:rounded-2xl sm:p-4"
                >
                    <div
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border transition-transform duration-200 group-hover:scale-105"
                        :class="[item.bg, item.color]"
                    >
                        <component :is="item.icon" class="h-5 w-5" />
                    </div>
                    <div class="min-w-0">
                        <span
                            class="block truncate text-xs sm:text-sm font-bold text-neutral-800 transition-colors group-hover:text-[#02549a]"
                        >
                            {{ item.label }}
                        </span>
                        <p class="truncate text-[11px] text-neutral-400 font-medium">
                            {{ item.desc }}
                        </p>
                    </div>
                </Link>
            </div>
        </div>

        <!-- 4. Dokumen Pengajuan Terbaru Table -->
        <Card class="rounded-2xl border-neutral-200/90 bg-white shadow-2xs">
            <CardHeader class="flex flex-row items-center justify-between pb-3">
                <div>
                    <CardTitle class="text-sm font-bold text-neutral-900 sm:text-base">
                        Pengajuan Dokumen Terbaru
                    </CardTitle>
                    <CardDescription class="text-xs text-neutral-400">
                        Daftar status terakhir naskah publikasi yang Anda ajukan ke sistem
                    </CardDescription>
                </div>
                <div class="flex items-center gap-2">
                    <Button
                        size="sm"
                        class="h-8 gap-1.5 bg-[#02549a] text-xs font-semibold text-white shadow-2xs hover:bg-[#01417a]"
                        as-child
                    >
                        <Link href="/applicant/ajukan">
                            <FileUp class="h-3.5 w-3.5" />
                            <span class="hidden sm:inline">Ajukan Dokumen</span>
                        </Link>
                    </Button>
                    <Button
                        variant="ghost"
                        size="sm"
                        class="h-8 text-xs font-semibold text-emerald-600 hover:bg-emerald-50 hover:text-emerald-700"
                        as-child
                    >
                        <Link href="/applicant/dokumen">
                            Lihat Semua
                            <ArrowUpRight class="ml-1 h-3.5 w-3.5" />
                        </Link>
                    </Button>
                </div>
            </CardHeader>
            <CardContent>
                <div v-if="daftarDokumen && daftarDokumen.length > 0" class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr
                                class="border-b border-neutral-200 bg-[#F3F2F0] font-semibold text-neutral-700"
                            >
                                <th class="px-3 py-2.5">Dokumen</th>
                                <th class="px-3 py-2.5">Tanggal Pengajuan</th>
                                <th class="px-3 py-2.5">Status</th>
                                <th class="px-3 py-2.5 text-right">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr
                                v-for="doc in daftarDokumen"
                                :key="doc.id"
                                class="transition-colors hover:bg-neutral-50/80"
                            >
                                <td class="px-3 py-3">
                                    <div class="font-semibold text-neutral-900">
                                        {{ doc.judul }}
                                    </div>
                                    <div class="font-mono text-[11px] text-neutral-400">
                                        {{ doc.nomor_dokumen }}
                                        <template v-if="doc.versi"> • {{ doc.versi }}</template>
                                        <template v-if="doc.jumlah_halaman"> • {{ doc.jumlah_halaman }} hal</template>
                                        <template v-if="doc.ukuran_file"> • {{ doc.ukuran_file }}</template>
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-neutral-600 font-medium">
                                    {{ doc.tanggal_ajukan }}
                                </td>
                                <td class="px-3 py-3">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[11px] font-medium',
                                            getStatusBadgeClass(doc.status),
                                        ]"
                                    >
                                        <component
                                            :is="getStatusIcon(doc.status)"
                                            :class="[
                                                'h-3 w-3',
                                                doc.status === 'Sedang Diperiksa'
                                                    ? 'animate-spin'
                                                    : '',
                                            ]"
                                        />
                                        {{ doc.status }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-right">
                                    <Button
                                        v-if="doc.status === 'Perlu Perbaikan' || doc.status === 'Memerlukan Perbaikan'"
                                        variant="outline"
                                        size="sm"
                                        class="h-7 border-rose-200 bg-rose-50/60 px-2.5 text-[11px] font-medium text-rose-700 hover:bg-rose-100 hover:text-rose-800"
                                        as-child
                                    >
                                        <Link :href="`/applicant/dokumen/${doc.id}`">
                                            <RotateCcw class="mr-1 h-3 w-3" />
                                            Perbaiki
                                        </Link>
                                    </Button>
                                    <Button
                                        v-else
                                        variant="outline"
                                        size="sm"
                                        class="h-7 border-blue-200 bg-blue-50/50 px-2.5 text-[11px] font-medium text-[#02549a] hover:bg-blue-100 hover:text-[#01417a]"
                                        as-child
                                    >
                                        <Link :href="`/applicant/dokumen/${doc.id}`">
                                            <Eye class="mr-1 h-3.5 w-3.5" />
                                            Detail
                                        </Link>
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="flex flex-col items-center justify-center py-10 text-center">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-neutral-100 text-neutral-400 mb-3">
                        <FolderOpen class="h-6 w-6" />
                    </div>
                    <div class="text-sm font-semibold text-neutral-800">Belum ada dokumen yang diajukan</div>
                    <p class="text-xs text-neutral-400 max-w-sm mt-0.5">
                        Anda belum mengunggah naskah publikasi. Silakan klik tombol "Ajukan Dokumen Baru" untuk memulai.
                    </p>
                    <Button
                        size="sm"
                        class="mt-4 gap-1.5 rounded-lg bg-[#02549a] text-white hover:bg-[#01417a]"
                        as-child
                    >
                        <Link href="/applicant/ajukan">
                            <FileUp class="h-4 w-4" />
                            <span>Ajukan Dokumen Baru</span>
                        </Link>
                    </Button>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
