<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowUpRight,
    CheckCircle2,
    Clock,
    FileCheck,
    FileText,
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
import type {
    AktivitasSistem,
    Dokumen,
    RingkasanStatistikAdmin,
} from '@/types/admin';

import AdminDashboardHero from '@/components/admin/dashboard/AdminDashboardHero.vue';
import AdminDashboardStats from '@/components/admin/dashboard/AdminDashboardStats.vue';
import AdminDashboardShortcuts from '@/components/admin/dashboard/AdminDashboardShortcuts.vue';
import AdminDashboardSidebar from '@/components/admin/dashboard/AdminDashboardSidebar.vue';

const props = withDefaults(
    defineProps<{
        ringkasan?: RingkasanStatistikAdmin;
        dokumenTerbaru?: Dokumen[];
        aktivitasTerbaru?: AktivitasSistem[];
        activeUsers?: any[];
    }>(),
    {
        ringkasan: () => ({
            total_dokumen: 0,
            menunggu_pemeriksaan: 0,
            sedang_diperiksa: 0,
            selesai: 0,
            memerlukan_perbaikan: 0,
            total_pengguna: 0,
        }),
        dokumenTerbaru: () => [],
        aktivitasTerbaru: () => [],
        activeUsers: () => [],
    },
);

const page = usePage();
const userName = computed(() => (page.props.auth as any)?.user?.name || 'Administrator');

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
    <Head title="Dashboard Admin" />

    <div class="flex h-full flex-1 flex-col gap-5 p-3.5 sm:p-5 md:p-6 w-full max-w-[1600px] mx-auto">
        <!-- Main Responsive Layout (Flex-1 Main + Compact Right Sidebar) -->
        <div class="flex flex-col lg:flex-row gap-5 items-start w-full">
            <!-- Left Main Column (Takes full available width) -->
            <div class="flex-1 min-w-0 space-y-5">
                <!-- 1. Hero Welcome Card with 3D Illustration -->
                <AdminDashboardHero :user-name="userName" />

                <!-- 2. 6-Card Stats Grid -->
                <AdminDashboardStats :ringkasan="props.ringkasan" />

                <!-- 3. Pintasan Cepat (Quick Shortcuts) -->
                <AdminDashboardShortcuts />

                <!-- 4. Dokumen Publikasi Terbaru Table -->
                <Card class="rounded-2xl border-neutral-200/90 bg-white shadow-2xs">
                    <CardHeader class="flex flex-row items-center justify-between pb-3">
                        <div>
                            <CardTitle class="text-sm sm:text-base font-bold text-neutral-900">
                                Dokumen Terbaru
                            </CardTitle>
                            <CardDescription class="text-xs text-neutral-400">
                                Daftar naskah publikasi yang baru masuk ke sistem
                            </CardDescription>
                        </div>
                        <Button
                            variant="ghost"
                            size="sm"
                            class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 hover:bg-emerald-50"
                            as-child
                        >
                            <Link href="/admin/dokumen">
                                Lihat Semua
                                <ArrowUpRight class="ml-1 h-3.5 w-3.5" />
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        <div v-if="props.dokumenTerbaru && props.dokumenTerbaru.length > 0" class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead>
                                    <tr class="border-b border-neutral-200 bg-[#F3F2F0] font-semibold text-neutral-700">
                                        <th class="px-3 py-2.5">Dokumen</th>
                                        <th class="px-3 py-2.5">Pengaju</th>
                                        <th class="px-3 py-2.5">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-neutral-100">
                                    <tr
                                        v-for="doc in props.dokumenTerbaru"
                                        :key="doc.id"
                                        class="transition-colors hover:bg-neutral-50/80"
                                    >
                                        <td class="px-3 py-3">
                                            <div class="font-semibold text-neutral-900">
                                                {{ doc.judul }}
                                            </div>
                                            <div class="font-mono text-[11px] text-neutral-400">
                                                {{ doc.nomor_dokumen }} • {{ doc.jumlah_halaman }} hal
                                            </div>
                                        </td>
                                        <td class="px-3 py-3">
                                            <div class="font-medium text-neutral-800">
                                                {{ doc.pengaju }}
                                            </div>
                                            <div class="text-[11px] text-neutral-400">
                                                {{ doc.unit_kerja }}
                                            </div>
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
                                                        doc.status === 'Sedang Diperiksa' ? 'animate-spin' : '',
                                                    ]"
                                                />
                                                {{ doc.status }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div v-else class="flex flex-col items-center justify-center py-10 text-center">
                            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-neutral-100 text-neutral-400 mb-3">
                                <FolderOpen class="h-6 w-6" />
                            </div>
                            <div class="text-sm font-semibold text-neutral-800">Belum ada dokumen publikasi</div>
                            <p class="text-xs text-neutral-400 max-w-sm mt-0.5">
                                Dokumen publikasi yang diajukan oleh pemohon akan otomatis muncul di sini untuk dimonitor.
                            </p>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Right Sidebar Column (Fixed compact width 275px-295px) -->
            <div class="w-full lg:w-[275px] xl:w-[295px] shrink-0">
                <AdminDashboardSidebar
                    :aktivitas="props.aktivitasTerbaru"
                    :active-users="props.activeUsers"
                    :get-status-badge-class="getStatusBadgeClass"
                />
            </div>
        </div>
    </div>
</template>
