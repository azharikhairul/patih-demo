<script setup lang="ts">
import {
    ArrowDown,
    ChevronLeft,
    ChevronRight,
    FileText,
    ZoomIn,
    ZoomOut,
} from '@lucide/vue';
import type { LaporanHasil } from '@/data/mockHasilPemeriksaan';

defineProps<{
    report: LaporanHasil;
    zoomLevel: number;
    currentPage: number;
    totalRenderedPages: number;
    selectedFindingKode: string;
    activeOccurrenceId: string;
    turnitinItems: any[];
}>();

const emit = defineEmits<{
    (e: 'update:selectedFindingKode', val: string): void;
    (e: 'selectFinding', kode: string): void;
    (e: 'goToOccurrence', item: any, occ: any): void;
    (e: 'handleCanvasScroll', ev: Event): void;
    (e: 'prevPage'): void;
    (e: 'nextPage'): void;
    (e: 'zoomIn'): void;
    (e: 'zoomOut'): void;
}>();
</script>

<template>
    <div
        @scroll="emit('handleCanvasScroll', $event)"
        class="flex-1 relative bg-slate-100/90 overflow-y-auto max-h-[740px] lg:max-h-[820px] flex flex-col items-center justify-start p-4 sm:p-8 pt-8 select-none space-y-10 scroll-smooth"
        id="document-canvas-container"
    >
        <!-- ==================== LEMBAR HALAMAN 1: TATA LETAK & MARGIN (A4) ==================== -->
        <div
            id="doc-page-1"
            class="relative w-full max-w-[620px] min-h-[877px] aspect-[210/297] bg-white border border-slate-300/90 rounded-xs shadow-xl p-8 sm:p-12 md:p-14 flex flex-col justify-between transition-transform duration-150 shrink-0"
            :style="{ transform: `scale(${zoomLevel / 100})`, transformOrigin: 'top center' }"
        >
            <!-- Garis Batas Margin Kanan (Visual Overlays) -->
            <div
                v-if="selectedFindingKode === '4.1.1'"
                class="absolute inset-y-0 right-0 z-20 w-[45px] border-l-2 border-dashed border-rose-500 bg-rose-500/10 pointer-events-none transition-all"
            >
                <div class="absolute top-14 -left-44 whitespace-nowrap rounded-md bg-rose-600 px-2.5 py-1 text-[10px] font-bold text-white shadow-md">
                    Margin Kanan: 1.5 cm (Std: 2.0 cm)
                </div>
            </div>

            <div class="space-y-6 flex-1">
                <!-- Header Publikasi Resmi BPS -->
                <div class="border-b border-slate-300 pb-3 text-center space-y-1">
                    <div class="text-[10px] font-bold uppercase tracking-widest text-slate-500">
                        BADAN PUSAT STATISTIK • PUBLIKASI RESMI
                    </div>
                    <h2 class="text-xs sm:text-sm font-bold text-slate-900 leading-snug">
                        {{ report.judul }}
                    </h2>
                    <div class="text-[10px] font-mono text-slate-400">
                        Bab 4.1 Desain dan Tata Letak • Format Standar A4 (210 × 297 mm)
                    </div>
                </div>

                <!-- Konten Paragraf Halaman 1 -->
                <div class="space-y-6 text-xs text-slate-800 leading-relaxed font-serif">
                    <!-- Paragraf 1 dengan Badge Penanda 1 (Margin) -->
                    <div id="marker-4.1.1" class="relative pl-7">
                        <button
                            type="button"
                            @click="emit('selectFinding', '4.1.1')"
                            class="absolute left-0 top-0.5 h-5 px-1.5 rounded flex items-center gap-0.5 font-mono text-[10px] font-bold transition-transform hover:scale-110 shadow-2xs cursor-pointer"
                            :class="selectedFindingKode === '4.1.1' ? 'bg-rose-600 text-white ring-2 ring-rose-400' : 'bg-rose-100 text-rose-800 border border-rose-300'"
                            title="Kriteria 1 (Ukuran Halaman & Margin)"
                        >
                            <FileText class="h-2.5 w-2.5" />
                            <span>1</span>
                        </button>

                        <p class="text-justify indent-6">
                            Di negara dan wilayah yang beragam seperti Indonesia, penyusunan dan penerbitan publikasi statistik daerah memegang peranan krusial dalam menyediakan basis data perencanaan pembangunan berkelanjutan.
                            <span
                                :class="selectedFindingKode === '4.1.1' ? 'bg-rose-200/90 text-rose-950 font-medium px-1 py-0.5 rounded-xs border-b-2 border-rose-500' : 'bg-rose-100/70 text-rose-900 border-b border-rose-300 px-0.5'"
                            >
                                Penyusunan naskah publikasi BPS mewajibkan kepatuhan terhadap batas margin fisik (atas 2.5 cm, bawah 2.5 cm, dalam/punggung 3.0 cm, luar 2.0 cm)
                            </span>
                            agar hasil cetak buku tidak terpotong pada bagian penjilidan fisik.
                        </p>
                    </div>

                    <!-- Paragraf 2: Tipografi & Grid -->
                    <p class="text-justify indent-6 text-slate-700">
                        Standardisasi tipografi BPS menetapkan penggunaan tipografi resmi keluarga font sans-serif (Plus Jakarta Sans atau Helvetica) ukuran 10pt dengan leading seimbang untuk menjaga keterbacaan (*readability*) angka statistik di berbagai media tayang.
                    </p>

                    <p class="text-justify indent-6 text-slate-700">
                        Setiap tabel, grafik, maupun narasi pengantar disusun dengan orientasi vertikal (*portrait*) menggunakan ukuran bidang cetak baku A4 (lebar 210 mm dan tinggi 297 mm), dengan toleransi deviasi maksimum ±0.1 cm.
                    </p>
                </div>
            </div>

            <!-- Footer Nomor Halaman 1 -->
            <div class="pt-6 mt-auto text-center text-[10px] font-mono font-semibold text-slate-400 shrink-0">
                - 1 -
            </div>
        </div>

        <!-- ==================== LEMBAR HALAMAN 2: MIRROR MARGIN & STRUKTUR BUKU (A4) ==================== -->
        <div
            id="doc-page-2"
            class="relative w-full max-w-[620px] min-h-[877px] aspect-[210/297] bg-white border border-slate-300/90 rounded-xs shadow-xl p-8 sm:p-12 md:p-14 flex flex-col justify-between transition-transform duration-150 shrink-0"
            :style="{ transform: `scale(${zoomLevel / 100})`, transformOrigin: 'top center' }"
        >
            <!-- Garis Batas Mirror Margin Kiri (Punggung Buku Halaman Genap) -->
            <div
                v-if="selectedFindingKode === '4.1.3'"
                class="absolute inset-y-0 left-0 z-20 w-[42px] border-r-2 border-dashed border-rose-500 bg-rose-500/10 pointer-events-none transition-all"
            >
                <div class="absolute top-14 left-12 whitespace-nowrap rounded-md bg-rose-600 px-2.5 py-1 text-[10px] font-bold text-white shadow-md">
                    Mirror Margin Punggung: 2.2 cm (Std: 3.0 cm)
                </div>
            </div>

            <div class="space-y-6 flex-1">
                <!-- Header Halaman 2 (Genap) -->
                <div class="border-b border-slate-300 pb-3 text-center space-y-1">
                    <div class="text-[10px] font-bold uppercase tracking-widest text-slate-500">
                        BADAN PUSAT STATISTIK • PUBLIKASI RESMI
                    </div>
                    <h2 class="text-xs sm:text-sm font-bold text-slate-900 leading-snug">
                        BAB 4.1 DESAIN DAN TATA LETAK NASKAH (LANJUTAN)
                    </h2>
                    <div class="text-[10px] font-mono text-slate-400">
                        Halaman Genap (Sisi Balik) • Format Standar A4
                    </div>
                </div>

                <!-- Konten Paragraf Halaman 2 -->
                <div class="space-y-6 text-xs text-slate-800 leading-relaxed font-serif">
                    <!-- Paragraf 3 dengan Badge Penanda 2 (Mirror Margin) -->
                    <div id="marker-4.1.3" class="relative pl-7">
                        <button
                            type="button"
                            @click="emit('selectFinding', '4.1.3')"
                            class="absolute left-0 top-0.5 h-5 px-1.5 rounded flex items-center gap-0.5 font-mono text-[10px] font-bold transition-transform hover:scale-110 shadow-2xs cursor-pointer"
                            :class="selectedFindingKode === '4.1.3' ? 'bg-rose-600 text-white ring-2 ring-rose-400' : 'bg-rose-100 text-rose-800 border border-rose-300'"
                            title="Kriteria 2 (Mirror Margin Penjilidan)"
                        >
                            <FileText class="h-2.5 w-2.5" />
                            <span>2</span>
                        </button>

                        <p class="text-justify indent-6">
                            Penerapan prinsip konsistensi tata letak publikasi mensyaratkan berfungsinya
                            <span
                                :class="selectedFindingKode === '4.1.3' ? 'bg-rose-200/90 text-rose-950 font-medium px-1 py-0.5 rounded-xs border-b-2 border-rose-500' : 'bg-rose-100/70 text-rose-900 border-b border-rose-300 px-0.5'"
                            >
                                mirror margin otomatis pada seluruh penomoran halaman bolak-balik,
                            </span>
                            sehingga struktur punggung jilid pada lembar genap tidak mendesak isi naskah ke area lipatan dalam saat buku dijilid secara fisik.
                        </p>
                    </div>

                    <!-- Paragraf 4: Pagination -->
                    <p class="text-justify indent-6 text-slate-700">
                        Sistem penomoran halaman menggunakan penomoran angka Romawi kecil pada bagian awal pendahuluan, dan beralih ke angka Arab mulai dari bab pertama sampai akhir naskah publikasi secara berurutan pada posisi luar halaman.
                    </p>

                    <p class="text-justify indent-6 text-slate-700">
                        Ketentuan batas bawah (*footer*) menyisakan jarak vertikal minimal 1.5 cm dari baris teks terakhir menuju batas potongan tepi bawah kertas A4, guna memastikan kerapian cetak dan penjilidan.
                    </p>

                    <!-- Bagan Alur Metodologi dengan Penanda 5 -->
                    <div id="marker-4.4.2-p2" class="relative pl-7 pt-1">
                        <button
                            type="button"
                            @click="emit('goToOccurrence', turnitinItems.find(i => i.kode === '4.4.2') || turnitinItems[0], (turnitinItems.find(i => i.kode === '4.4.2')?.occurrences?.[0]) || { id: 'occ-4.4.2-p2', page: 2, title: 'Halaman 2', detail: 'Resolusi 96 DPI', targetId: 'marker-4.4.2-p2' })"
                            class="absolute left-0 top-2 h-5 px-1.5 rounded flex items-center gap-0.5 font-mono text-[10px] font-bold transition-transform hover:scale-110 shadow-2xs cursor-pointer"
                            :class="selectedFindingKode === '4.4.2' && activeOccurrenceId === 'occ-4.4.2-p2' ? 'bg-amber-600 text-white ring-2 ring-amber-400' : 'bg-amber-100 text-amber-800 border border-amber-300'"
                            title="Kriteria 5: Bagan Alur Resolusi Rendah (96 DPI)"
                        >
                            <FileText class="h-2.5 w-2.5" />
                            <span>5</span>
                        </button>

                        <div
                            class="p-2.5 rounded-lg border transition-all font-sans"
                            :class="selectedFindingKode === '4.4.2' && activeOccurrenceId === 'occ-4.4.2-p2' ? 'border-2 border-dashed border-amber-500 bg-amber-50/50 shadow-xs' : 'border-slate-200 bg-slate-50/60'"
                        >
                            <div class="flex items-center justify-between text-[10.5px] font-bold text-slate-800">
                                <span>Bagan 2.1 Alur Pengolahan Data Survei Sosial Daerah</span>
                                <span class="text-[9px] font-mono text-amber-700 bg-amber-100/90 px-1.5 py-0.5 rounded font-semibold border border-amber-200">
                                    Resolusi: 96 DPI (Std: 300 DPI)
                                </span>
                            </div>
                            <div class="mt-2 h-8 border border-slate-200 bg-white rounded flex items-center justify-around px-2 text-[9px] text-slate-600 font-mono">
                                <span class="bg-slate-100 px-2 py-0.5 rounded">1. Pencacahan</span>
                                <span class="text-slate-400">→</span>
                                <span class="bg-slate-100 px-2 py-0.5 rounded">2. Editing-Coding</span>
                                <span class="text-slate-400">→</span>
                                <span class="bg-slate-100 px-2 py-0.5 rounded">3. Validasi</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Nomor Halaman 2 -->
            <div class="pt-6 mt-auto text-center text-[10px] font-mono font-semibold text-slate-400 shrink-0">
                - 2 -
            </div>
        </div>

        <!-- ==================== LEMBAR HALAMAN 3: TABEL STATISTIK & SUMBER DATA (A4) ==================== -->
        <div
            id="doc-page-3"
            class="relative w-full max-w-[620px] min-h-[877px] aspect-[210/297] bg-white border border-slate-300/90 rounded-xs shadow-xl p-8 sm:p-12 md:p-14 flex flex-col justify-between transition-transform duration-150 shrink-0"
            :style="{ transform: `scale(${zoomLevel / 100})`, transformOrigin: 'top center' }"
        >
            <!-- Garis Batas Margin Kanan Halaman 3 -->
            <div
                id="marker-4.1.1-p3"
                v-if="selectedFindingKode === '4.1.1' && activeOccurrenceId === 'occ-4.1.1-p3'"
                class="absolute inset-y-0 right-0 z-20 w-[45px] border-l-2 border-dashed border-rose-500 bg-rose-500/10 pointer-events-none transition-all"
            >
                <div class="absolute top-20 -left-48 whitespace-nowrap rounded-md bg-rose-600 px-2.5 py-1 text-[10px] font-bold text-white shadow-md">
                    Margin Luar Kanan: 1.8 cm (Std: 2.0 cm)
                </div>
            </div>

            <div class="space-y-6 flex-1">
                <!-- Header Halaman 3 -->
                <div class="border-b border-slate-300 pb-3 text-center space-y-1">
                    <div class="text-[10px] font-bold uppercase tracking-widest text-slate-500">
                        BADAN PUSAT STATISTIK • PUBLIKASI RESMI
                    </div>
                    <h2 class="text-xs sm:text-sm font-bold text-slate-900 leading-snug">
                        BAB 4.4 PENYAJIAN TABEL STATISTIK DAERAH
                    </h2>
                    <div class="text-[10px] font-mono text-slate-400">
                        Halaman Isi • Format Standar A4
                    </div>
                </div>

                <!-- Konten Paragraf & Tabel -->
                <div class="space-y-5 text-xs text-slate-800 leading-relaxed font-serif">
                    <p class="text-justify indent-6">
                        Penyajian indikator makroekonomi dan sosial disajikan dalam bentuk tabel data statistik terbuka dengan garis pembatas horizontal tanpa garis vertikal, lengkap dengan catatan teknis dan tahun referensi yang valid.
                    </p>

                    <!-- Tabel Statistik dengan Badge Penanda 3 (Format Tabel Terbuka) -->
                    <div id="marker-4.4.1" class="relative pl-7">
                        <button
                            type="button"
                            @click="emit('selectFinding', '4.4.1')"
                            class="absolute left-0 top-1 h-5 px-1.5 rounded flex items-center gap-0.5 font-mono text-[10px] font-bold transition-transform hover:scale-110 shadow-2xs cursor-pointer"
                            :class="selectedFindingKode === '4.4.1' ? 'bg-rose-600 text-white ring-2 ring-rose-400' : 'bg-rose-100 text-rose-800 border border-rose-300'"
                            title="Kriteria 3 (Format Tabel Terbuka)"
                        >
                            <FileText class="h-2.5 w-2.5" />
                            <span>3</span>
                        </button>

                        <div
                            class="p-2.5 rounded-lg border transition-all font-sans"
                            :class="selectedFindingKode === '4.4.1' ? 'border-2 border-dashed border-rose-500 bg-rose-50/50 shadow-xs' : 'border-slate-200 bg-slate-50/60'"
                        >
                            <div class="font-bold text-[11px] text-slate-800 mb-1">
                                Tabel 4.1 Indikator Kesejahteraan Rakyat Menurut Kecamatan, 2024–2025
                            </div>
                            <table class="w-full text-left text-[10px] border-collapse bg-white border border-slate-300">
                                <thead>
                                    <tr class="bg-slate-100 border-b border-slate-300 text-slate-700">
                                        <th class="p-1.5 border-r border-slate-300">Kecamatan</th>
                                        <th class="p-1.5 text-right border-r border-slate-300">IPM (Poin)</th>
                                        <th class="p-1.5 text-right">Kemiskinan (%)</th>
                                    </tr>
                                </thead>
                                <tbody class="text-slate-600 font-mono">
                                    <tr class="border-b border-slate-200">
                                        <td class="p-1.5 border-r border-slate-200 font-sans">Gambir</td>
                                        <td class="p-1.5 text-right border-r border-slate-200">82.45</td>
                                        <td class="p-1.5 text-right">3.82</td>
                                    </tr>
                                    <tr class="border-b border-slate-200">
                                        <td class="p-1.5 border-r border-slate-200 font-sans">Tanah Abang</td>
                                        <td class="p-1.5 text-right border-r border-slate-200">79.80</td>
                                        <td class="p-1.5 text-right">4.15</td>
                                    </tr>
                                </tbody>
                            </table>
                            <div class="mt-1.5 text-[9px] text-slate-500 italic">
                                Sumber: Survei Sosial Ekonomi Nasional (Susenas) BPS Kota Jakarta Pusat, 2025
                            </div>
                        </div>
                    </div>

                    <!-- Paragraf Sumber Data dengan Penanda 4 -->
                    <div id="marker-4.4.3" class="relative pl-7">
                        <button
                            type="button"
                            @click="emit('selectFinding', '4.4.3')"
                            class="absolute left-0 top-0.5 h-5 px-1.5 rounded flex items-center gap-0.5 font-mono text-[10px] font-bold transition-transform hover:scale-110 shadow-2xs cursor-pointer"
                            :class="selectedFindingKode === '4.4.3' ? 'bg-amber-600 text-white ring-2 ring-amber-400' : 'bg-amber-100 text-amber-800 border border-amber-300'"
                            title="Kriteria 4 (Standar Penulisan Sumber Data)"
                        >
                            <FileText class="h-2.5 w-2.5" />
                            <span>4</span>
                        </button>

                        <p class="text-justify indent-6">
                            Seluruh tabel yang memuat data sekunder wajib mencantumkan
                            <span
                                :class="selectedFindingKode === '4.4.3' ? 'bg-amber-200/90 text-amber-950 font-medium px-1 py-0.5 rounded-xs border-b-2 border-amber-500' : 'bg-amber-100/70 text-amber-900 border-b border-amber-300 px-0.5'"
                            >
                                nama survei atau sensus spesifik beserta tahun referensi pengumpulan data secara lengkap pada baris sumber,
                            </span>
                            bukan hanya sekadar mencantumkan nama institusi secara umum.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Footer Nomor Halaman 3 -->
            <div class="pt-6 mt-auto text-center text-[10px] font-mono font-semibold text-slate-400 shrink-0">
                - 3 -
            </div>
        </div>

        <!-- ==================== LEMBAR HALAMAN 4: STRUKTUR BAB & FORMAT PENOMORAN (A4) ==================== -->
        <div
            id="doc-page-4"
            class="relative w-full max-w-[620px] min-h-[877px] aspect-[210/297] bg-white border border-slate-300/90 rounded-xs shadow-xl p-8 sm:p-12 md:p-14 flex flex-col justify-between transition-transform duration-150 shrink-0"
            :style="{ transform: `scale(${zoomLevel / 100})`, transformOrigin: 'top center' }"
        >
            <div class="space-y-6 flex-1">
                <!-- Header Halaman 4 -->
                <div class="border-b border-slate-300 pb-3 text-center space-y-1">
                    <div class="text-[10px] font-bold uppercase tracking-widest text-slate-500">
                        BADAN PUSAT STATISTIK • PUBLIKASI RESMI
                    </div>
                    <h2 class="text-xs sm:text-sm font-bold text-slate-900 leading-snug">
                        BAB 4.4 FORMAT NARASI DAN PENOMORAN SUBBAB
                    </h2>
                    <div class="text-[10px] font-mono text-slate-400">
                        Halaman Genap • Format Standar A4
                    </div>
                </div>

                <div class="space-y-6 text-xs text-slate-800 leading-relaxed font-serif">
                    <!-- Paragraf Penomoran Subbab dengan Penanda 6 -->
                    <div id="marker-4.4.4" class="relative pl-7">
                        <button
                            type="button"
                            @click="emit('selectFinding', '4.4.4')"
                            class="absolute left-0 top-0.5 h-5 px-1.5 rounded flex items-center gap-0.5 font-mono text-[10px] font-bold transition-transform hover:scale-110 shadow-2xs cursor-pointer"
                            :class="selectedFindingKode === '4.4.4' ? 'bg-rose-600 text-white ring-2 ring-rose-400' : 'bg-rose-100 text-rose-800 border border-rose-300'"
                            title="Kriteria 6 (Penomoran Subbab & Judul)"
                        >
                            <FileText class="h-2.5 w-2.5" />
                            <span>6</span>
                        </button>

                        <p class="text-justify indent-6">
                            Penomoran hierarki subbab dan anak judul diatur dengan angka Arab berjenjang maksimal tiga tingkat (misal 4.1.1).
                            <span
                                :class="selectedFindingKode === '4.4.4' ? 'bg-rose-200/90 text-rose-950 font-medium px-1 py-0.5 rounded-xs border-b-2 border-rose-500' : 'bg-rose-100/70 text-rose-900 border-b border-rose-300 px-0.5'"
                            >
                                Penulisan judul subbab dilarang diakhiri tanda titik (.)
                            </span>
                            serta wajib menggunakan format Capitalize Each Word sesuai pedoman penerbitan publikasi BPS.
                        </p>
                    </div>

                    <!-- Tabel Lanjutan dengan Penanda 3 (Occurrence Hal 4 untuk 4.4.1) -->
                    <div id="marker-4.4.1-p4" class="relative pl-7 pt-1">
                        <button
                            type="button"
                            @click="emit('goToOccurrence', turnitinItems.find(i => i.kode === '4.4.1') || turnitinItems[0], (turnitinItems.find(i => i.kode === '4.4.1')?.occurrences?.[1]) || { id: 'occ-4.4.1-p4', page: 4, title: 'Halaman 4', detail: 'Garis vertikal', targetId: 'marker-4.4.1-p4' })"
                            class="absolute left-0 top-2 h-5 px-1.5 rounded flex items-center gap-0.5 font-mono text-[10px] font-bold transition-transform hover:scale-110 shadow-2xs cursor-pointer"
                            :class="selectedFindingKode === '4.4.1' && activeOccurrenceId === 'occ-4.4.1-p4' ? 'bg-rose-600 text-white ring-2 ring-rose-400' : 'bg-rose-100 text-rose-800 border border-rose-300'"
                            title="Kriteria 3: Tabel Lanjutan dengan Garis Vertikal Tertutup"
                        >
                            <FileText class="h-2.5 w-2.5" />
                            <span>3</span>
                        </button>

                        <div
                            class="p-2 rounded-lg border transition-all font-sans"
                            :class="selectedFindingKode === '4.4.1' && activeOccurrenceId === 'occ-4.4.1-p4' ? 'border-2 border-dashed border-rose-500 bg-rose-50/40 shadow-xs' : 'border-slate-200 bg-slate-50/50'"
                        >
                            <div class="font-bold text-[10px] text-slate-800">
                                Tabel 4.2 Rekapitulasi Rata-rata Pertumbuhan Tahunan
                            </div>
                            <table class="w-full text-left text-[9.5px] border-collapse bg-white border border-slate-300 mt-1">
                                <thead>
                                    <tr class="bg-slate-100 border-b border-slate-300 text-slate-700">
                                        <th class="p-1 border-r border-slate-300">Indikator Kunci</th>
                                        <th class="p-1 text-center border-r border-slate-300">Laju (%)</th>
                                        <th class="p-1 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="text-slate-600 font-mono">
                                    <tr class="border-b border-slate-200">
                                        <td class="p-1 border-r border-slate-200 font-sans">Pertumbuhan IPM</td>
                                        <td class="p-1 text-center border-r border-slate-200">+0.67%</td>
                                        <td class="p-1 text-center font-sans text-emerald-600 font-semibold">Meningkat</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Nomor Halaman 4 -->
            <div class="pt-6 mt-auto text-center text-[10px] font-mono font-semibold text-slate-400 shrink-0">
                - 4 -
            </div>
        </div>

        <!-- Floating Bottom Toolbar Persis Turnitin (Sticky di Bawah Kanvas Scroll) -->
        <div class="sticky bottom-4 z-30 flex items-center gap-2 rounded-xl border border-slate-200/90 bg-white/95 px-3 py-1.5 shadow-md backdrop-blur-md text-xs">
            <!-- Page Nav -->
            <button
                type="button"
                @click="emit('prevPage')"
                :disabled="currentPage <= 1"
                class="cursor-pointer h-6 w-6 flex items-center justify-center rounded hover:bg-slate-100 text-slate-600 disabled:opacity-30"
                title="Halaman Sebelumnya"
            >
                <ChevronLeft class="h-3.5 w-3.5" />
            </button>
            <div class="flex items-center gap-1 font-mono font-medium text-slate-700">
                <FileText class="h-3.5 w-3.5 text-slate-500" />
                <span>Halaman {{ currentPage }} dari {{ totalRenderedPages }}</span>
            </div>
            <button
                type="button"
                @click="emit('nextPage')"
                :disabled="currentPage >= totalRenderedPages"
                class="cursor-pointer h-6 w-6 flex items-center justify-center rounded hover:bg-slate-100 text-slate-600 disabled:opacity-30"
                title="Halaman Berikutnya"
            >
                <ChevronRight class="h-3.5 w-3.5" />
            </button>

            <div class="h-3.5 w-px bg-slate-200"></div>

            <!-- Info Format A4 & Scroll Prompt -->
            <span class="font-mono text-[11px] text-slate-500 hidden sm:inline flex items-center gap-1">
                <span>A4 (210 × 297 mm)</span>
                <span>•</span>
                <ArrowDown class="h-3 w-3 text-slate-400" />
                <span>Scroll ke bawah</span>
            </span>

            <div class="h-3.5 w-px bg-slate-200 hidden sm:block"></div>

            <!-- Zoom Controls -->
            <div class="flex items-center gap-1">
                <button
                    type="button"
                    @click="emit('zoomOut')"
                    :disabled="zoomLevel <= 70"
                    class="cursor-pointer h-6 w-6 flex items-center justify-center rounded hover:bg-slate-100 text-slate-600 disabled:opacity-30"
                    title="Zoom Out"
                >
                    <ZoomOut class="h-3.5 w-3.5" />
                </button>
                <span class="min-w-[40px] text-center font-mono text-[11px] font-semibold text-slate-700">
                    {{ zoomLevel }}%
                </span>
                <button
                    type="button"
                    @click="emit('zoomIn')"
                    :disabled="zoomLevel >= 140"
                    class="cursor-pointer h-6 w-6 flex items-center justify-center rounded hover:bg-slate-100 text-slate-600 disabled:opacity-30"
                    title="Zoom In"
                >
                    <ZoomIn class="h-3.5 w-3.5" />
                </button>
            </div>
        </div>
    </div>
</template>
