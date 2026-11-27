<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    CheckCircle2,
    CloudUpload,
    FileText,
    Info,
    Upload,
    X,
} from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';

// Inertia form for real backend submission
const form = useForm({
    judul: '',
    keterangan: '',
    file: null as File | null,
});

const selectedFile = ref<File | null>(null);
const isDragging = ref(false);
const isSubmitted = ref(false);

const handleDrop = (e: DragEvent) => {
    isDragging.value = false;
    const files = e.dataTransfer?.files;
    if (files && files.length > 0) {
        const file = files[0];
        if (file.type === 'application/pdf') {
            selectedFile.value = file;
            form.file = file;
        }
    }
};

const handleDragOver = (e: DragEvent) => {
    isDragging.value = true;
};

const handleDragLeave = () => {
    isDragging.value = false;
};

const handleFileSelect = (e: Event) => {
    const input = e.target as HTMLInputElement;
    if (input.files && input.files.length > 0) {
        selectedFile.value = input.files[0];
        form.file = input.files[0];
    }
};

const removeFile = () => {
    selectedFile.value = null;
    form.file = null;
};

const formatFileSize = (bytes: number) => {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
};

const handleSubmit = () => {
    if (!selectedFile.value || !form.judul.trim()) return;

    router.post('/applicant/ajukan', {
        judul: form.judul,
        keterangan: form.keterangan,
        file: form.file,
    }, {
        forceFormData: true,
        onSuccess: () => {
            isSubmitted.value = true;
        },
        onError: (errors) => {
            form.errors = errors as any;
        },
    });
};

const resetForm = () => {
    form.reset();
    selectedFile.value = null;
    isSubmitted.value = false;
};
</script>

<template>
    <Head title="Ajukan Dokumen" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Page Header -->
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900">
                Ajukan Dokumen Publikasi
            </h1>
            <p class="text-sm text-neutral-500">
                Unggah dan kirimkan dokumen publikasi Anda untuk diperiksa oleh
                petugas BPS
            </p>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Left: Form (8 cols) -->
            <div class="space-y-5 lg:col-span-8">
                <!-- Success State -->
                <Card
                    v-if="isSubmitted"
                    class="border-emerald-200 bg-emerald-50/40 shadow-2xs"
                >
                    <CardContent
                        class="flex flex-col items-center gap-4 p-8 text-center"
                    >
                        <div
                            class="flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 ring-4 ring-emerald-50"
                        >
                            <CheckCircle2 class="h-7 w-7 text-emerald-600" />
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-neutral-900">
                                Dokumen Berhasil Diajukan!
                            </h2>
                            <p class="mt-1 text-sm text-neutral-600">
                                Dokumen Anda telah dikirim dan akan diperiksa
                                oleh petugas BPS. Anda dapat memantau statusnya
                                di halaman
                                <strong>Dokumen Saya</strong>.
                            </p>
                        </div>
                        <div class="flex gap-3">
                            <Button
                                variant="outline"
                                size="sm"
                                class="text-xs"
                                @click="resetForm"
                            >
                                Ajukan Lagi
                            </Button>
                            <Button
                                size="sm"
                                class="bg-[#02549a] text-xs text-white hover:bg-[#01417a]"
                                as-child
                            >
                                <Link href="/applicant/dokumen">
                                    Lihat Dokumen Saya
                                </Link>
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                <!-- Upload Form -->
                <template v-else>
                    <!-- Judul Publikasi -->
                    <Card class="border-neutral-200/80 shadow-2xs">
                        <CardHeader class="pb-3">
                            <CardTitle
                                class="text-sm font-bold text-neutral-900"
                            >
                                Informasi Publikasi
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-1.5">
                                <label
                                    class="text-xs font-semibold text-neutral-700"
                                    for="judul"
                                >
                                    Judul Publikasi
                                    <span class="text-rose-500">*</span>
                                </label>
                                <Input
                                    id="judul"
                                    v-model="form.judul"
                                    placeholder="Contoh: Indikator Ekonomi & Sosial 2026 Kota Gorontalo"
                                    class="h-9 text-xs"
                                    :class="{ 'border-rose-400': form.errors.judul }"
                                />
                                <p v-if="form.errors.judul" class="text-[11px] text-rose-600 mt-1">{{ form.errors.judul }}</p>
                            </div>
                            <div class="space-y-1.5">
                                <label
                                    class="text-xs font-semibold text-neutral-700"
                                    for="keterangan"
                                >
                                    Keterangan (opsional)
                                </label>
                                <textarea
                                    id="keterangan"
                                    v-model="form.keterangan"
                                    rows="3"
                                    placeholder="Catatan tambahan untuk petugas pemeriksa..."
                                    class="w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 shadow-2xs placeholder:text-neutral-400 focus:border-[#02549a] focus:ring-1 focus:ring-[#02549a] focus:outline-none"
                                ></textarea>
                                <p v-if="form.errors.keterangan" class="text-[11px] text-rose-600 mt-1">{{ form.errors.keterangan }}</p>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- File Upload -->
                    <Card class="border-neutral-200/80 shadow-2xs">
                        <CardHeader class="pb-3">
                            <CardTitle
                                class="text-sm font-bold text-neutral-900"
                            >
                                Unggah Berkas Dokumen
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <!-- Drop Zone -->
                            <div
                                v-if="!selectedFile"
                                @drop.prevent="handleDrop"
                                @dragover.prevent="handleDragOver"
                                @dragleave="handleDragLeave"
                                :class="[
                                    'flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed p-8 text-center transition-all',
                                    isDragging
                                        ? 'border-[#02549a] bg-[#02549a]/5'
                                        : 'border-neutral-300 bg-neutral-50/50 hover:border-neutral-400 hover:bg-neutral-50',
                                ]"
                                @click="
                                    (
                                        $refs.fileInput as HTMLInputElement
                                    )?.click()
                                "
                            >
                                <div
                                    class="flex h-12 w-12 items-center justify-center rounded-xl bg-neutral-100 ring-4 ring-neutral-50"
                                >
                                    <CloudUpload
                                        class="h-6 w-6 text-neutral-500"
                                    />
                                </div>
                                <p
                                    class="mt-3 text-sm font-bold text-neutral-800"
                                >
                                    Seret & lepas file PDF di sini
                                </p>
                                <p class="mt-1 text-xs text-neutral-500">
                                    atau
                                    <span
                                        class="font-semibold text-neutral-900 underline"
                                        >klik untuk memilih file</span
                                    >
                                </p>
                                <p class="mt-2 text-[11px] text-neutral-400">
                                    Hanya format PDF • Maksimal 50 MB
                                </p>
                                <input
                                    ref="fileInput"
                                    type="file"
                                    accept=".pdf"
                                    class="hidden"
                                    @change="handleFileSelect"
                                />
                            </div>

                            <!-- Selected File Preview -->
                            <div
                                v-else
                                class="flex items-center justify-between gap-3 rounded-xl border border-neutral-200 bg-white p-4"
                            >
                                <div class="flex items-center gap-3">
                                    <div
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-rose-600"
                                    >
                                        <FileText class="h-5 w-5" />
                                    </div>
                                    <div>
                                        <p
                                            class="text-xs font-bold text-neutral-900"
                                        >
                                            {{ selectedFile.name }}
                                        </p>
                                        <p class="text-[11px] text-neutral-500">
                                            {{
                                                formatFileSize(
                                                    selectedFile.size,
                                                )
                                            }}
                                            • PDF
                                        </p>
                                    </div>
                                </div>
                                <button
                                    @click="removeFile"
                                    class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg text-neutral-400 transition-colors hover:bg-neutral-100 hover:text-neutral-700"
                                >
                                    <X class="h-4 w-4" />
                                </button>
                            </div>
                            <p v-if="form.errors.file" class="text-[11px] text-rose-600 mt-1">{{ form.errors.file }}</p>
                        </CardContent>
                    </Card>

                    <!-- Submit Button -->
                    <div class="flex justify-end gap-3">
                        <Button
                            variant="outline"
                            size="sm"
                            class="text-xs"
                            as-child
                        >
                            <Link href="/applicant/dashboard">Batal</Link>
                        </Button>
                        <Button
                            size="sm"
                            class="gap-1.5 bg-[#02549a] text-xs font-bold text-white hover:bg-[#01417a]"
                            :disabled="
                                !selectedFile ||
                                !form.judul.trim() ||
                                form.processing
                            "
                            @click="handleSubmit"
                        >
                            <Upload class="h-3.5 w-3.5" />
                            {{
                                form.processing ? 'Mengirim...' : 'Kirim Pengajuan'
                            }}
                        </Button>
                    </div>
                </template>
            </div>

            <!-- Right: Guidelines Card (4 cols) -->
            <div class="lg:col-span-4">
                <Card class="sticky top-6 border-neutral-200/80 shadow-2xs">
                    <CardHeader class="pb-3">
                        <CardTitle
                            class="flex items-center gap-2 text-sm font-bold text-neutral-900"
                        >
                            <Info class="h-4 w-4 text-neutral-500" />
                            Panduan Pengajuan
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4 text-xs text-neutral-600">
                        <div class="space-y-2">
                            <h4 class="font-bold text-neutral-900">
                                Format Berkas
                            </h4>
                            <ul class="space-y-1.5 pl-4">
                                <li class="flex items-start gap-2">
                                    <span
                                        class="mt-0.5 h-1.5 w-1.5 shrink-0 rounded-full bg-neutral-400"
                                    ></span>
                                    File harus berformat <strong>PDF</strong>
                                </li>
                                <li class="flex items-start gap-2">
                                    <span
                                        class="mt-0.5 h-1.5 w-1.5 shrink-0 rounded-full bg-neutral-400"
                                    ></span>
                                    Ukuran maksimal <strong>50 MB</strong>
                                </li>
                                <li class="flex items-start gap-2">
                                    <span
                                        class="mt-0.5 h-1.5 w-1.5 shrink-0 rounded-full bg-neutral-400"
                                    ></span>
                                    Pastikan teks dapat diseleksi (bukan scan
                                    gambar)
                                </li>
                            </ul>
                        </div>

                        <div class="space-y-2">
                            <h4 class="font-bold text-neutral-900">
                                Proses Pemeriksaan
                            </h4>
                            <ol class="space-y-1.5 pl-4">
                                <li class="flex items-start gap-2">
                                    <span
                                        class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded bg-[#02549a] text-[9px] font-bold text-white"
                                        >1</span
                                    >
                                    Upload & kirim dokumen
                                </li>
                                <li class="flex items-start gap-2">
                                    <span
                                        class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded bg-[#02549a] text-[9px] font-bold text-white"
                                        >2</span
                                    >
                                    Pemeriksaan kepatuhan standar format
                                </li>
                                <li class="flex items-start gap-2">
                                    <span
                                        class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded bg-[#02549a] text-[9px] font-bold text-white"
                                        >3</span
                                    >
                                    Petugas memverifikasi hasil
                                </li>
                                <li class="flex items-start gap-2">
                                    <span
                                        class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded bg-[#02549a] text-[9px] font-bold text-white"
                                        >4</span
                                    >
                                    Revisi (jika diperlukan) atau disetujui
                                </li>
                            </ol>
                        </div>

                        <div
                            class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-[11px] text-amber-800"
                        >
                            <div class="flex items-start gap-2">
                                <AlertCircle
                                    class="mt-0.5 h-3.5 w-3.5 shrink-0 text-amber-600"
                                />
                                <p>
                                    Pastikan dokumen telah sesuai dengan
                                    <Link
                                        href="/applicant/pedoman"
                                        class="font-bold underline"
                                    >
                                        Pedoman Standar Publikasi BPS
                                    </Link>
                                    sebelum mengirim.
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
