<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import {
    Building2,
    Eye,
    EyeOff,
    FileCheck,
    Lock,
    Mail,
    ShieldCheck,
    Sparkles,
    User,
    UserPlus,
} from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineOptions({
    layout: undefined,
});

defineProps<{
    passwordRules?: string;
}>();

const showPassword = ref(false);
const showPasswordConfirmation = ref(false);
</script>

<template>
    <Head title="Daftar Akun Pengaju - PATIH BPS" />

    <!-- Full Screen Background Container -->
    <div
        class="relative flex min-h-screen w-full items-center justify-center overflow-x-hidden bg-gradient-to-br from-[#1d4d77] via-[#245885] to-[#1a476f] p-4 sm:p-6 md:p-8 select-none"
    >
        <!-- Subtle Ambient Organic Circles in Background (matching theme) -->
        <div
            class="pointer-events-none absolute -top-28 -left-28 h-[420px] w-[420px] rounded-full bg-sky-400/20 blur-3xl"
        ></div>
        <div
            class="pointer-events-none absolute -bottom-28 -right-28 h-[450px] w-[450px] rounded-full bg-blue-500/20 blur-3xl"
        ></div>
        <div
            class="pointer-events-none absolute top-1/4 -right-16 h-80 w-80 rounded-full bg-white/5 blur-2xl"
        ></div>
        <div
            class="pointer-events-none absolute bottom-10 left-1/4 h-64 w-64 rounded-full bg-cyan-400/10 blur-2xl"
        ></div>

        <!-- Centered Split Card (Clean edge with deep outer shadow, no border line) -->
        <div
            class="relative z-10 my-4 flex w-full max-w-4xl flex-col overflow-hidden rounded-3xl bg-white shadow-[0_25px_60px_-15px_rgba(0,0,0,0.5),0_10px_20px_-10px_rgba(0,0,0,0.3)] md:flex-row"
        >
            <!-- Left Panel (Brand, Logo, and Highlights) -->
            <div
                class="relative flex w-full flex-col justify-between overflow-hidden bg-gradient-to-br from-[#02549a] via-[#024a87] to-[#013c6e] p-8 text-white sm:p-10 md:w-5/12"
            >
                <!-- Decorative Organic Curved Circle Shape -->
                <div
                    class="pointer-events-none absolute -top-14 -right-14 h-48 w-48 rounded-full bg-white/10"
                ></div>
                <div
                    class="pointer-events-none absolute -bottom-14 -left-14 h-40 w-40 rounded-full bg-white/5"
                ></div>

                <!-- Upper Section: Logo and Title -->
                <div class="relative z-10 flex flex-col items-center">
                    <!-- Circular White Logo Badge -->
                    <div
                        class="flex h-20 w-20 items-center justify-center rounded-full bg-white p-3.5 shadow-lg shadow-black/20 ring-4 ring-white/25"
                    >
                        <img
                            src="/logo_bps.png"
                            alt="Logo BPS"
                            class="h-full w-full object-contain"
                        />
                    </div>

                    <!-- Title & Subtitle -->
                    <h2
                        class="mt-4 text-center text-xl font-bold tracking-wider text-white uppercase sm:text-2xl"
                    >
                        PATIH BPS
                    </h2>
                    <p
                        class="mt-1 max-w-xs text-center text-xs font-normal leading-relaxed text-blue-100/90"
                    >
                        Pemeriksaan Automatis Terbitan dan Identifikasi Hasil
                    </p>

                    <!-- 3 Feature Highlight Badges -->
                    <div class="mt-8 flex w-full flex-col gap-2.5">
                        <div
                            class="flex items-center gap-3 rounded-xl border border-white/15 bg-white/10 px-3.5 py-2.5 text-xs font-medium text-white shadow-2xs backdrop-blur-xs transition-colors hover:bg-white/15"
                        >
                            <div
                                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/20 text-white"
                            >
                                <Sparkles class="h-3.5 w-3.5" />
                            </div>
                            <span class="tracking-tight"
                                >Pemeriksaan Cepat & Terautomasi</span
                            >
                        </div>

                        <div
                            class="flex items-center gap-3 rounded-xl border border-white/15 bg-white/10 px-3.5 py-2.5 text-xs font-medium text-white shadow-2xs backdrop-blur-xs transition-colors hover:bg-white/15"
                        >
                            <div
                                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/20 text-white"
                            >
                                <FileCheck class="h-3.5 w-3.5" />
                            </div>
                            <span class="tracking-tight"
                                >Kepatuhan Pedoman Publikasi</span
                            >
                        </div>

                        <div
                            class="flex items-center gap-3 rounded-xl border border-white/15 bg-white/10 px-3.5 py-2.5 text-xs font-medium text-white shadow-2xs backdrop-blur-xs transition-colors hover:bg-white/15"
                        >
                            <div
                                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/20 text-white"
                            >
                                <ShieldCheck class="h-3.5 w-3.5" />
                            </div>
                            <span class="tracking-tight"
                                >Aman, Akurat & Terpercaya</span
                            >
                        </div>
                    </div>
                </div>

                <!-- Bottom Unit Label -->
                <div
                    class="relative z-10 mt-8 text-center text-[11px] font-medium text-blue-200/80"
                >
                    Badan Pusat Statistik Provinsi Gorontalo
                </div>
            </div>

            <!-- Right Panel (Registration Form) -->
            <div
                class="flex w-full flex-col justify-between bg-white p-8 sm:p-10 md:w-7/12"
            >
                <div>
                    <!-- Header Greeting -->
                    <div class="space-y-1">
                        <h1
                            class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl"
                        >
                            Daftar Akun Baru
                        </h1>
                        <p class="text-xs text-neutral-500">
                            Buat akun Pihak Pengaju untuk mengajukan publikasi ke BPS
                        </p>
                    </div>

                    <!-- Registration Form -->
                    <Form
                        v-bind="store.form()"
                        :reset-on-success="['password', 'password_confirmation']"
                        v-slot="{ errors, processing }"
                        class="mt-5 flex flex-col gap-3.5"
                    >
                        <!-- Nama Lengkap Field -->
                        <div class="grid gap-1.5">
                            <Label
                                for="name"
                                class="text-xs font-semibold text-neutral-700"
                            >
                                Nama Lengkap
                            </Label>
                            <div class="relative">
                                <User
                                    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-neutral-400"
                                />
                                <Input
                                    id="name"
                                    type="text"
                                    name="name"
                                    required
                                    autofocus
                                    :tabindex="1"
                                    autocomplete="name"
                                    placeholder="Masukkan nama lengkap beserta gelar"
                                    class="h-9 rounded-lg border-neutral-300 pr-3 pl-9 text-xs shadow-2xs transition-all focus-visible:ring-[#02549a]"
                                    :class="{
                                        'border-rose-400 focus-visible:ring-rose-400':
                                            errors.name,
                                    }"
                                />
                            </div>
                            <InputError :message="errors.name" />
                        </div>

                        <!-- Email Field -->
                        <div class="grid gap-1.5">
                            <Label
                                for="email"
                                class="text-xs font-semibold text-neutral-700"
                            >
                                Alamat Email
                            </Label>
                            <div class="relative">
                                <Mail
                                    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-neutral-400"
                                />
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    :tabindex="2"
                                    autocomplete="email"
                                    placeholder="contoh: dinas.kominfo@gorontaloprov.go.id"
                                    class="h-9 rounded-lg border-neutral-300 pr-3 pl-9 text-xs shadow-2xs transition-all focus-visible:ring-[#02549a]"
                                    :class="{
                                        'border-rose-400 focus-visible:ring-rose-400':
                                            errors.email,
                                    }"
                                />
                            </div>
                            <InputError :message="errors.email" />
                        </div>

                        <!-- Password Field -->
                        <div class="grid gap-1.5">
                            <Label
                                for="password"
                                class="text-xs font-semibold text-neutral-700"
                            >
                                Password
                            </Label>
                            <div class="relative">
                                <Lock
                                    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-neutral-400"
                                />
                                <Input
                                    id="password"
                                    :type="showPassword ? 'text' : 'password'"
                                    name="password"
                                    required
                                    :tabindex="4"
                                    autocomplete="new-password"
                                    placeholder="Minimal 6 karakter"
                                    class="h-9 rounded-lg border-neutral-300 pr-10 pl-9 text-xs shadow-2xs transition-all focus-visible:ring-[#02549a]"
                                    :class="{
                                        'border-rose-400 focus-visible:ring-rose-400':
                                            errors.password,
                                    }"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute top-1/2 right-3 -translate-y-1/2 text-neutral-400 transition-colors hover:text-neutral-600 focus:outline-hidden"
                                    :tabindex="-1"
                                >
                                    <EyeOff v-if="showPassword" class="h-4 w-4" />
                                    <Eye v-else class="h-4 w-4" />
                                </button>
                            </div>
                            <InputError :message="errors.password" />
                        </div>

                        <!-- Confirm Password Field -->
                        <div class="grid gap-1.5">
                            <Label
                                for="password_confirmation"
                                class="text-xs font-semibold text-neutral-700"
                            >
                                Konfirmasi Password
                            </Label>
                            <div class="relative">
                                <Lock
                                    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-neutral-400"
                                />
                                <Input
                                    id="password_confirmation"
                                    :type="showPasswordConfirmation ? 'text' : 'password'"
                                    name="password_confirmation"
                                    required
                                    :tabindex="5"
                                    autocomplete="new-password"
                                    placeholder="Ulangi password di atas"
                                    class="h-9 rounded-lg border-neutral-300 pr-10 pl-9 text-xs shadow-2xs transition-all focus-visible:ring-[#02549a]"
                                    :class="{
                                        'border-rose-400 focus-visible:ring-rose-400':
                                            errors.password_confirmation,
                                    }"
                                />
                                <button
                                    type="button"
                                    @click="showPasswordConfirmation = !showPasswordConfirmation"
                                    class="absolute top-1/2 right-3 -translate-y-1/2 text-neutral-400 transition-colors hover:text-neutral-600 focus:outline-hidden"
                                    :tabindex="-1"
                                >
                                    <EyeOff v-if="showPasswordConfirmation" class="h-4 w-4" />
                                    <Eye v-else class="h-4 w-4" />
                                </button>
                            </div>
                            <InputError :message="errors.password_confirmation" />
                        </div>

                        <!-- Submit Button -->
                        <Button
                            type="submit"
                            class="mt-2 flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-[#02549a] text-xs font-bold text-white shadow-sm transition-all hover:bg-[#01417a]"
                            :tabindex="6"
                            :disabled="processing"
                        >
                            <Spinner v-if="processing" class="h-4 w-4" />
                            <UserPlus v-else class="h-4 w-4" />
                            <span>Daftar Akun Pengaju</span>
                        </Button>

                        <!-- Already have account link -->
                        <div
                            class="mt-1 text-center text-xs text-neutral-500"
                        >
                            Sudah memiliki akun?
                            <TextLink
                                :href="login()"
                                class="ml-1 font-semibold text-[#02549a] hover:underline"
                                :tabindex="7"
                            >
                                Masuk ke Sistem
                            </TextLink>
                        </div>
                    </Form>
                </div>

                <!-- Footer Copyright -->
                <div
                    class="mt-6 border-t border-neutral-100 pt-3 text-center text-[11px] text-neutral-400"
                >
                    © 2026 Badan Pusat Statistik
                </div>
            </div>
        </div>
    </div>
</template>
