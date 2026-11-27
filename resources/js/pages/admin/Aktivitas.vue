<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    Activity,
    AlertCircle,
    CheckCircle2,
    Clock,
    Filter,
    Info,
    RefreshCw,
    RotateCcw,
    Search,
    ShieldAlert,
    Trash2,
    UserCheck,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';

import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { AktivitasSistem } from '@/types/admin';

const props = withDefaults(
    defineProps<{
        logs?: AktivitasSistem[];
        filters?: {
            search?: string;
            tipe?: string;
        };
        stats?: {
            total: number;
            info: number;
            warning: number;
            error: number;
            success: number;
        };
    }>(),
    {
        logs: () => [],
        filters: () => ({ search: '', tipe: 'Semua' }),
        stats: () => ({ total: 0, info: 0, warning: 0, error: 0, success: 0 }),
    },
);

const isRefreshing = ref(false);
const searchQuery = ref(props.filters.search || '');
const tipeFilter = ref<string>(props.filters.tipe || 'Semua');

const refreshLogs = () => {
    isRefreshing.value = true;
    router.reload({
        only: ['logs', 'stats'],
        onFinish: () => {
            isRefreshing.value = false;
            toast.success('Audit log sistem berhasil diperbarui.');
        },
    });
};

const clearLogs = () => {
    if (!confirm('Apakah Anda yakin ingin mengosongkan seluruh riwayat audit log aktivitas sistem?')) {
        return;
    }

    router.delete('/admin/aktivitas/clear', {
        onSuccess: () => {
            toast.success('Riwayat audit log berhasil dibersihkan.');
        },
    });
};

const logsFiltered = computed(() => {
    const list = props.logs || [];
    return list.filter((log) => {
        const q = searchQuery.value.toLowerCase().trim();
        const matchesSearch =
            !q ||
            log.aksi.toLowerCase().includes(q) ||
            log.detail.toLowerCase().includes(q) ||
            log.user.toLowerCase().includes(q) ||
            (log.dokumen_terkait && log.dokumen_terkait.toLowerCase().includes(q));

        const matchesTipe =
            tipeFilter.value === 'Semua' || log.tipe === tipeFilter.value;

        return matchesSearch && matchesTipe;
    });
});
</script>

<template>
    <Head title="Log Sistem" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Page Title Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <ShieldAlert class="h-6 w-6 text-[#02549a]" />
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">
                        Log Sistem
                    </h1>
                </div>
                <p class="text-sm text-neutral-500 mt-0.5">
                    Catatan riwayat seluruh aktivitas sistem mencakup autentikasi (login/logout), operasional dokumen, evaluasi engine AI, serta manajemen pengguna
                </p>
            </div>

            <div class="flex items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="h-9 gap-1.5 rounded-lg border-neutral-300 text-neutral-700 hover:bg-neutral-50 cursor-pointer"
                    :disabled="isRefreshing"
                    @click="refreshLogs"
                >
                    <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': isRefreshing }" />
                    <span>Segarkan Log</span>
                </Button>

                <Button
                    v-if="props.logs && props.logs.length > 0"
                    type="button"
                    variant="outline"
                    size="sm"
                    class="h-9 gap-1.5 rounded-lg border-rose-200 text-rose-700 hover:bg-rose-50 cursor-pointer"
                    @click="clearLogs"
                >
                    <Trash2 class="h-3.5 w-3.5 text-rose-600" />
                    <span class="hidden sm:inline">Kosongkan Log</span>
                </Button>
            </div>
        </div>

        <!-- Summary Metric Cards -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
            <div class="rounded-xl border border-neutral-200 bg-white p-3.5 shadow-2xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Total Log</div>
                <div class="mt-1 font-mono text-xl font-bold text-neutral-900">{{ props.stats.total }}</div>
            </div>
            <div class="rounded-xl border border-blue-200 bg-blue-50/50 p-3.5 shadow-2xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-blue-700">Informasi</div>
                <div class="mt-1 font-mono text-xl font-bold text-blue-900">{{ props.stats.info }}</div>
            </div>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3.5 shadow-2xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Sukses</div>
                <div class="mt-1 font-mono text-xl font-bold text-emerald-900">{{ props.stats.success }}</div>
            </div>
            <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-3.5 shadow-2xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Peringatan</div>
                <div class="mt-1 font-mono text-xl font-bold text-amber-900">{{ props.stats.warning }}</div>
            </div>
            <div class="rounded-xl border border-rose-200 bg-rose-50/50 p-3.5 shadow-2xs col-span-2 sm:col-span-1">
                <div class="text-[11px] font-bold uppercase tracking-wider text-rose-700">Galat / Error</div>
                <div class="mt-1 font-mono text-xl font-bold text-rose-900">{{ props.stats.error }}</div>
            </div>
        </div>

        <!-- Filter & Search Card -->
        <Card class="border-neutral-200/80 shadow-2xs">
            <CardHeader class="pb-3">
                <div class="flex flex-col justify-between gap-3 md:flex-row md:items-center">
                    <div class="relative max-w-md flex-1">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-neutral-400"
                        />
                        <Input
                            v-model="searchQuery"
                            placeholder="Cari berdasarkan aksi, user, detail, atau nomor dokumen..."
                            class="h-9 rounded-lg border-neutral-200 pr-4 pl-9 text-xs shadow-2xs focus-visible:ring-[#02549a]"
                        />
                    </div>
                    <div class="flex items-center gap-2">
                        <select
                            v-model="tipeFilter"
                            class="flex h-9 rounded-lg border border-neutral-200 bg-white px-3 py-1 text-xs font-medium text-neutral-700 capitalize shadow-2xs transition-colors focus:border-[#02549a] focus:outline-hidden"
                        >
                            <option value="Semua">Semua Kategori</option>
                            <option value="info">Info</option>
                            <option value="warning">Warning</option>
                            <option value="error">Error</option>
                            <option value="success">Success</option>
                        </select>
                    </div>
                </div>
            </CardHeader>
            <CardContent class="p-0">
                <!-- Empty State jika tidak ada log -->
                <div
                    v-if="logsFiltered.length === 0"
                    class="flex flex-col items-center justify-center p-12 text-center bg-neutral-50/60 space-y-3"
                >
                    <div class="h-12 w-12 rounded-full bg-neutral-200/60 text-neutral-500 flex items-center justify-center">
                        <Clock class="h-6 w-6" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-neutral-900">Belum Ada Riwayat Log Aktivitas</h4>
                        <p class="text-xs text-neutral-500 mt-1 max-w-md">
                            Aktivitas sistem seperti autentikasi pengguna, pengajuan naskah publikasi, pelaksanaan audit PubCheck, dan perpindahan peran akan otomatis dicatat di sini.
                        </p>
                    </div>
                </div>

                <!-- Tabel Log Sistem -->
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-neutral-200 bg-neutral-50/75 text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                            <tr>
                                <th class="px-4 py-3 w-44">Waktu</th>
                                <th class="px-4 py-3 w-28">Tipe</th>
                                <th class="px-4 py-3">Aktivitas & Detail</th>
                                <th class="px-4 py-3 w-48">Pelaku</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 bg-white">
                            <tr
                                v-for="log in logsFiltered"
                                :key="log.id"
                                class="transition-colors hover:bg-neutral-50/80"
                            >
                                <!-- Waktu -->
                                <td class="px-4 py-3 align-top whitespace-nowrap font-mono text-[11px] text-neutral-500">
                                    {{ log.waktu }}
                                </td>

                                <!-- Tipe Badge -->
                                <td class="px-4 py-3 align-top">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1.5 rounded-md border px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider',
                                            log.tipe === 'info'
                                                ? 'border-sky-200 bg-sky-50 text-sky-700'
                                                : log.tipe === 'warning'
                                                  ? 'border-amber-200 bg-amber-50 text-amber-700'
                                                  : log.tipe === 'error'
                                                    ? 'border-rose-200 bg-rose-50 text-rose-700'
                                                    : 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                        ]"
                                    >
                                        <Info v-if="log.tipe === 'info'" class="h-3 w-3" />
                                        <Activity v-else-if="log.tipe === 'warning'" class="h-3 w-3" />
                                        <AlertCircle v-else-if="log.tipe === 'error'" class="h-3 w-3" />
                                        <CheckCircle2 v-else class="h-3 w-3" />
                                        <span>{{ log.tipe }}</span>
                                    </span>
                                </td>

                                <!-- Aksi & Detail -->
                                <td class="px-4 py-3 align-top">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-bold text-neutral-900 text-xs">
                                                {{ log.aksi }}
                                            </span>
                                            <span
                                                v-if="log.dokumen_terkait"
                                                class="rounded border border-neutral-200 bg-neutral-100 px-1.5 py-0.2 font-mono text-[10px] font-semibold text-neutral-700"
                                            >
                                                {{ log.dokumen_terkait }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-neutral-600 leading-relaxed">
                                            {{ log.detail }}
                                        </p>
                                    </div>
                                </td>

                                <!-- Pelaku -->
                                <td class="px-4 py-3 align-top">
                                    <div class="space-y-0.5">
                                        <div class="font-semibold text-neutral-900 text-xs">
                                            {{ log.user }}
                                        </div>
                                        <div class="text-[11px] text-neutral-500">
                                            {{ log.user_role }}
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- Table Footer Summary -->
                    <div class="flex items-center justify-between border-t border-neutral-200 bg-neutral-50/50 px-4 py-3 text-xs text-neutral-500">
                        <span>Menampilkan <strong>{{ logsFiltered.length }}</strong> dari <strong>{{ props.stats.total }}</strong> log aktivitas</span>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
