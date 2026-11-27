<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    BookOpen,
    CheckCircle2,
    CheckSquare,
    Clock,
    Eye,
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
import type { Dokumen } from '@/types/admin';

import AdminDashboardHero from '@/components/admin/dashboard/AdminDashboardHero.vue';
import ReviewerDashboardStats from '@/components/reviewer/dashboard/ReviewerDashboardStats.vue';

interface ReviewerStats {
    total_dokumen?: number;
    menunggu?: number;
    diproses?: number;
    revisi?: number;
    selesai?: number;
}

const props = withDefaults(
    defineProps<{
        stats?: ReviewerStats;
        dokumenTerbaru?: Dokumen[];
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
    () => (page.props.auth as any)?.user?.name || 'Petugas Pemeriksa',
);

const daftarDokumen = computed(() => {
    return props.dokumenTerbaru || [];
});

// Data 3 Pintasan Cepat (Sesuai 3 menu pada sidebar Reviewer)
const reviewerShortcuts = [
    {
        label: 'Dokumen Masuk',
        href: '/reviewer/dokumen',
        icon: Clock,
        color: 'text-emerald-600',
        bg: 'bg-emerald-50 border-emerald-100',
    },
    {
        label: 'Riwayat Pemeriksaan',
        href: '/reviewer/riwayat',
        icon: CheckSquare,
        color: 'text-indigo-600',
        bg: 'bg-indigo-50 border-indigo-100',
    },
    {
        label: 'Pedoman Publikasi BPS',
        href: '/reviewer/pedoman',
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
    <Head title="Dashboard Petugas Pemeriksa" />

    <div
        class="mx-auto flex h-full w-full max-w-[1600px] flex-1 flex-col gap-5 p-3.5 sm:p-5 md:p-6"
    >
        <!-- 1. Hero Welcome Card with 3D Illustration -->
        <AdminDashboardHero :user-name="userName" />

        <!-- 2. Reviewer 5-Card Stats Grid (Tanpa Data Admin/Users) -->
        <ReviewerDashboardStats :stats="stats" />

        <!-- 3. Pintasan Cepat (3 Menu Sesuai Sidebar Role Reviewer) -->
        <div class="space-y-3">
            <h3 class="text-sm font-bold tracking-tight text-neutral-800">
                Pintasan Cepat
            </h3>

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3 sm:gap-4">
                <Link
                    v-for="item in reviewerShortcuts"
                    :key="item.label"
                    :href="item.href"
                    class="group flex min-w-0 cursor-pointer items-center gap-3 rounded-xl border border-neutral-200/90 bg-white p-3 shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-xs sm:rounded-2xl sm:p-3.5"
                >
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border transition-transform duration-200 group-hover:scale-105"
                        :class="[item.bg, item.color]"
                    >
                        <component :is="item.icon" class="h-4.5 w-4.5" />
                    </div>
                    <span
                        class="truncate text-xs font-semibold text-neutral-700 transition-colors group-hover:text-emerald-700"
                    >
                        {{ item.label }}
                    </span>
                </Link>
            </div>
        </div>

        <!-- 4. Dokumen Masuk Table (Full-Width dengan Tombol Detail) -->
        <Card class="rounded-2xl border-neutral-200/90 bg-white shadow-2xs">
            <CardHeader
                class="flex flex-row items-center justify-between pb-3"
            >
                <div>
                    <CardTitle
                        class="text-sm font-bold text-neutral-900 sm:text-base"
                    >
                        Dokumen Masuk untuk Diperiksa
                    </CardTitle>
                    <CardDescription class="text-xs text-neutral-400">
                        Daftar naskah publikasi yang baru masuk ke sistem untuk diverifikasi
                    </CardDescription>
                </div>
                <Button
                    variant="ghost"
                    size="sm"
                    class="text-xs font-semibold text-emerald-600 hover:bg-emerald-50 hover:text-emerald-700"
                    as-child
                >
                    <Link href="/reviewer/dokumen">
                        Lihat Semua
                        <ArrowUpRight class="ml-1 h-3.5 w-3.5" />
                    </Link>
                </Button>
            </CardHeader>
            <CardContent>
                <div v-if="daftarDokumen && daftarDokumen.length > 0" class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr
                                class="border-b border-neutral-200 bg-[#F3F2F0] font-semibold text-neutral-700"
                            >
                                <th class="px-3 py-2.5">Dokumen</th>
                                <th class="px-3 py-2.5">Pengaju</th>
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
                                    <div
                                        class="font-semibold text-neutral-900"
                                    >
                                        {{ doc.judul }}
                                    </div>
                                    <div
                                        class="font-mono text-[11px] text-neutral-400"
                                    >
                                        {{ doc.nomor_dokumen }} •
                                        {{ doc.jumlah_halaman }} hal
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    <div
                                        class="font-medium text-neutral-800"
                                    >
                                        {{ doc.pengaju }}
                                    </div>
                                    <div
                                        class="text-[11px] text-neutral-400"
                                    >
                                        {{ doc.unit_kerja }}
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[11px] font-medium',
                                            getStatusBadgeClass(
                                                doc.status,
                                            ),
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
                                        variant="outline"
                                        size="sm"
                                        class="h-7 border-blue-200 bg-blue-50/50 px-2.5 text-[11px] font-medium text-[#02549a] hover:bg-blue-100 hover:text-[#01417a]"
                                        as-child
                                    >
                                        <Link :href="`/reviewer/dokumen/${doc.id}`">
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
                    <div class="text-sm font-semibold text-neutral-800">Belum ada dokumen yang masuk</div>
                    <p class="text-xs text-neutral-400 max-w-sm mt-0.5">
                        Dokumen yang diajukan oleh pemohon akan otomatis muncul di sini untuk ditelaah dan diperiksa.
                    </p>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
