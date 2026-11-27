<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Calendar } from '@lucide/vue';

const props = defineProps<{
    userName?: string;
}>();

const page = usePage();

const greeting = computed(() => {
    const hour = new Date().getHours();
    if (hour >= 4 && hour < 11) return 'Selamat Pagi';
    if (hour >= 11 && hour < 15) return 'Selamat Siang';
    if (hour >= 15 && hour < 18) return 'Selamat Sore';
    return 'Selamat Malam';
});

const displayName = computed(() => {
    const user = (page.props.auth as any)?.user;
    const raw = props.userName || user?.name || 'Administrator';
    return raw.replace(/\b\w/g, (char: string) => char.toUpperCase());
});

const formattedDate = computed(() => {
    try {
        const today = new Date();
        const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const months = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        const dayName = days[today.getDay()];
        const date = String(today.getDate()).padStart(2, '0');
        const monthName = months[today.getMonth()];
        const year = today.getFullYear();
        return `${dayName}, ${date} ${monthName} ${year}`;
    } catch {
        return 'Jumat, 02 Oktober 2026';
    }
});
</script>

<template>
    <div
        class="relative overflow-hidden rounded-2xl sm:rounded-3xl bg-[#0c537d] p-4 sm:p-5 md:py-5 md:px-7 text-white shadow-md shadow-sky-950/20"
        style="background: linear-gradient(135deg, #0e5681 0%, #0c537d 50%, #09476b 100%);"
    >
        <!-- Background Fluid Waves -->
        <svg
            class="pointer-events-none absolute inset-0 h-full w-full"
            preserveAspectRatio="none"
            viewBox="0 0 1000 240"
            fill="none"
        >
            <path
                d="M0,90 C260,65 480,160 750,125 C880,110 950,120 1000,130 L1000,240 L0,240 Z"
                fill="rgba(255,255,255,0.06)"
            />
            <path
                d="M0,140 C320,115 580,200 840,165 C920,150 970,160 1000,168 L1000,240 L0,240 Z"
                fill="rgba(255,255,255,0.03)"
            />
        </svg>

        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <!-- Left Text Content -->
            <div class="space-y-2 sm:space-y-2.5 max-w-2xl">
                <!-- Top System Pill Badge (Pemeriksaan Automatis Terbitan dan Identifikasi Hasil) -->
                <div>
                    <span
                        class="inline-flex items-center rounded-full border border-white/20 bg-white/10 px-3.5 py-1 text-[10px] sm:text-[11px] font-bold tracking-wider text-white uppercase backdrop-blur-xs shadow-2xs"
                    >
                        SISTEM PEMERIKSAAN AUTOMATIS TERBITAN DAN IDENTIFIKASI HASIL
                    </span>
                </div>

                <!-- Main Greeting Heading (Two-line compact bold title) -->
                <div class="space-y-0.5">
                    <div class="text-sm sm:text-base font-bold text-sky-100/90 leading-tight">
                        {{ greeting }},
                    </div>
                    <h2 class="text-xl sm:text-2xl md:text-[26px] font-black tracking-tight text-white leading-tight">
                        {{ displayName }}
                    </h2>
                </div>

                <!-- Description Subtitle (Balanced length) -->
                <p class="text-xs sm:text-[13px] text-white/90 leading-relaxed font-normal max-w-xl">
                    Pantau progres pemeriksaan publikasi statistik dan evaluasi kepatuhan naskah terbitan BPS dengan lebih mudah dan efisien di sini.
                </p>

                <!-- Bottom Badges / Pills Row -->
                <div class="flex flex-wrap items-center gap-2 sm:gap-2.5 pt-0.5">
                    <!-- Date Pill -->
                    <div
                        class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[11px] font-semibold text-white backdrop-blur-xs shadow-2xs"
                    >
                        <Calendar class="h-3.5 w-3.5 text-white/90" />
                        <span>{{ formattedDate }}</span>
                    </div>
                </div>
            </div>

            <!-- Right 3D Illustration Asset (Reused previous image, compact size) -->
            <div class="hidden sm:flex shrink-0 items-center justify-center md:pr-2">
                <div class="relative group">
                    <div
                        class="absolute -inset-1 rounded-2xl bg-white/20 blur-md opacity-60 group-hover:opacity-90 transition duration-300"
                    ></div>
                    <img
                        src="/images/dashboard-hero-3d.jpg"
                        alt="Ilustrasi Otomasi Publikasi BPS"
                        class="relative h-24 w-24 sm:h-28 sm:w-28 md:h-32 md:w-32 rounded-2xl object-cover shadow-lg ring-1 ring-white/30 transform transition-transform duration-300 hover:scale-105"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
