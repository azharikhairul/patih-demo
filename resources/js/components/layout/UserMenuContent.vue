<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    AlertCircle,
    Building2,
    Check,
    Loader2,
    LogOut,
    Settings,
    Shield,
    ShieldCheck,
    UserCheck,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import UserInfo from '@/components/UserInfo.vue';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';
import type { User } from '@/types';

type Props = {
    user: User;
};

const props = defineProps<Props>();

const handleLogout = () => {
    router.flushAll();
};

const isSwitching = ref(false);
const isConfirmOpen = ref(false);
const selectedRole = ref<{ key: string; label: string; icon: any } | null>(null);

const isLoggingOut = ref(false);
const isLogoutConfirmOpen = ref(false);

const openLogoutConfirm = () => {
    isLogoutConfirmOpen.value = true;
};

const confirmLogout = () => {
    if (isLoggingOut.value) return;
    isLoggingOut.value = true;

    router.post(
        logout(),
        {},
        {
            onFinish: () => {
                isLoggingOut.value = false;
                isLogoutConfirmOpen.value = false;
                router.flushAll();
            },
        },
    );
};

const roleMeta: Record<string, { label: string; icon: any; desc: string }> = {
    admin: {
        label: 'Administrator',
        icon: Shield,
        desc: 'Akses penuh monitoring dan manajemen sistem PATIH',
    },
    reviewer: {
        label: 'Petugas Pemeriksa',
        icon: UserCheck,
        desc: 'Pemeriksaan naskah publikasi dan evaluasi kepatuhan pedoman BPS',
    },
    applicant: {
        label: 'Pihak Pengaju',
        icon: Building2,
        desc: 'Pengajuan dokumen publikasi, unggah revisi, dan pantau progres',
    },
};

const currentRoleLabel = computed(() => {
    const raw = (props.user?.role as string) || '';
    return roleMeta[raw]?.label || raw || 'Petugas Pemeriksa';
});

const availableRoles = computed(() => {
    const assigned = (props.user?.assigned_roles as string[]) ||
        (props.user?.roles as string[]) ||
        (props.user?.role ? [props.user.role as string] : []);

    const list = [...assigned];
    if (props.user?.role && !list.includes(props.user.role as string)) {
        list.push(props.user.role as string);
    }

    const unique = Array.from(new Set(list));
    return unique.map((key) => ({
        key,
        label: roleMeta[key]?.label || key,
        icon: roleMeta[key]?.icon || Shield,
        desc: roleMeta[key]?.desc || '',
    }));
});

// Buka modal dialog konfirmasi saat peran lain diklik
const openConfirmSwitch = (roleItem: { key: string; label: string; icon: any }) => {
    if (roleItem.key === props.user.role || isSwitching.value) return;
    selectedRole.value = roleItem;
    isConfirmOpen.value = true;
};

// Eksekusi perpindahan role setelah tombol konfirmasi ditekan
const confirmSwitchRole = () => {
    if (!selectedRole.value || isSwitching.value) return;

    isSwitching.value = true;
    const targetKey = selectedRole.value.key;

    router.post(
        '/switch-role',
        { role: targetKey },
        {
            preserveState: false,
            onFinish: () => {
                isSwitching.value = false;
                isConfirmOpen.value = false;
                selectedRole.value = null;
            },
        },
    );
};
</script>

<template>
    <DropdownMenuLabel class="p-0 font-normal">
        <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
            <UserInfo :user="user" :show-email="true" />
        </div>
    </DropdownMenuLabel>

    <!-- Bagian Ganti Peran (Hanya muncul jika akun memiliki lebih dari 1 role) -->
    <template v-if="availableRoles.length > 1">
        <DropdownMenuSeparator />
        <DropdownMenuGroup>
            <div
                class="flex items-center justify-between px-2.5 py-1 text-[10px] font-semibold tracking-wider text-neutral-400 uppercase"
            >
                <span>Ganti Peran</span>
                <span class="rounded bg-sky-50 px-1.5 py-0.2 text-[9px] font-bold text-sky-700 border border-sky-200">
                    {{ availableRoles.length }} Peran
                </span>
            </div>

            <DropdownMenuItem
                v-for="r in availableRoles"
                :key="r.key"
                @select.prevent="openConfirmSwitch(r)"
                class="flex cursor-pointer items-center justify-between py-2 text-xs transition-colors"
                :class="{
                    'bg-sky-50 font-semibold text-[#02549a]': r.key === user.role,
                    'text-neutral-700 hover:bg-neutral-50': r.key !== user.role,
                }"
                :disabled="isSwitching"
            >
                <div class="flex items-center gap-2">
                    <component
                        :is="r.icon"
                        class="h-4 w-4 shrink-0"
                        :class="r.key === user.role ? 'text-[#02549a]' : 'text-neutral-400'"
                    />
                    <span>{{ r.label }}</span>
                </div>

                <div v-if="r.key === user.role" class="flex items-center gap-1 text-[10px] font-bold text-emerald-600">
                    <Check class="h-3.5 w-3.5" />
                    <span>Aktif</span>
                </div>
                <span v-else class="text-[10px] text-neutral-400 hover:text-neutral-600">
                    Ganti
                </span>
            </DropdownMenuItem>
        </DropdownMenuGroup>
    </template>

    <DropdownMenuSeparator />
    <DropdownMenuGroup>
        <DropdownMenuItem :as-child="true">
            <Link class="block w-full cursor-pointer" :href="edit()" prefetch>
                <Settings class="mr-2 h-4 w-4" />
                Settings
            </Link>
        </DropdownMenuItem>
    </DropdownMenuGroup>
    <DropdownMenuSeparator />
    <DropdownMenuItem
        @select.prevent="openLogoutConfirm"
        class="flex w-full cursor-pointer items-center text-rose-600 hover:bg-rose-50 hover:text-rose-700 focus:bg-rose-50 focus:text-rose-700 transition-colors"
        data-test="logout-button"
    >
        <LogOut class="mr-2 h-4 w-4 text-rose-600" />
        <span class="font-medium">Log out</span>
    </DropdownMenuItem>

    <!-- Dialog Modal Konfirmasi Beralih Peran -->
    <Dialog :open="isConfirmOpen" @update:open="isConfirmOpen = $event">
        <DialogContent class="sm:max-w-[420px]">
            <DialogHeader>
                <div class="flex items-center gap-2.5">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-[#02549a]">
                        <ShieldCheck class="h-5 w-5" />
                    </div>
                    <div>
                        <DialogTitle class="text-sm font-bold text-neutral-900">
                            Konfirmasi Beralih Peran
                        </DialogTitle>
                        <p class="text-[11px] text-neutral-500">
                            Perubahan hak akses dan tampilan dashboard
                        </p>
                    </div>
                </div>
            </DialogHeader>

            <div class="py-2.5 text-xs text-neutral-600 space-y-3">
                <p class="leading-relaxed">
                    Apakah Anda yakin ingin berpindah peran dari
                    <strong class="font-semibold text-neutral-800">{{ currentRoleLabel }}</strong>
                    menjadi
                    <strong class="font-semibold text-[#02549a]">{{ selectedRole?.label }}</strong>?
                </p>

                <!-- Box Detail Peran Tujuan -->
                <div v-if="selectedRole" class="rounded-xl border border-sky-100 bg-sky-50/70 p-3 text-xs">
                    <div class="flex items-start gap-2.5">
                        <component :is="selectedRole.icon" class="h-4 w-4 text-[#02549a] mt-0.5 shrink-0" />
                        <div class="space-y-0.5">
                            <span class="font-bold text-sky-950 block text-[11px]">
                                {{ selectedRole.label }}
                            </span>
                            <span class="text-[11px] text-sky-700 block leading-tight">
                                {{ roleMeta[selectedRole.key]?.desc }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 rounded-lg bg-neutral-50 p-2 text-[11px] text-neutral-500">
                    <AlertCircle class="h-3.5 w-3.5 text-amber-500 shrink-0" />
                    <span>Sesi aktif Anda akan dialihkan langsung ke dashboard peran yang dipilih.</span>
                </div>
            </div>

            <DialogFooter class="mt-2 pt-2 border-t border-neutral-100 flex items-center justify-end gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="h-8 text-xs"
                    :disabled="isSwitching"
                    @click="isConfirmOpen = false"
                >
                    Batal
                </Button>
                <Button
                    type="button"
                    size="sm"
                    class="h-8 bg-[#02549a] text-xs font-semibold text-white hover:bg-[#01417a]"
                    :disabled="isSwitching"
                    @click="confirmSwitchRole"
                >
                    <Loader2 v-if="isSwitching" class="mr-1.5 h-3.5 w-3.5 animate-spin" />
                    <span>Ya, Beralih Peran</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <!-- Dialog Modal Konfirmasi Keluar Sistem (Logout) -->
    <Dialog :open="isLogoutConfirmOpen" @update:open="isLogoutConfirmOpen = $event">
        <DialogContent class="sm:max-w-[400px]">
            <DialogHeader>
                <div class="flex items-center gap-2.5">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                        <LogOut class="h-5 w-5" />
                    </div>
                    <div>
                        <DialogTitle class="text-sm font-bold text-neutral-900">
                            Konfirmasi Keluar Sistem
                        </DialogTitle>
                        <p class="text-[11px] text-neutral-500">
                            Akhiri sesi login akun Anda
                        </p>
                    </div>
                </div>
            </DialogHeader>

            <div class="py-2.5 text-xs text-neutral-600 space-y-2">
                <p class="leading-relaxed">
                    Apakah Anda yakin ingin keluar dari akun <strong class="font-semibold text-neutral-900">{{ user.name }}</strong>?
                </p>
                <p class="text-[11px] text-neutral-500 leading-relaxed">
                    Sesi aktif Anda saat ini akan diakhiri dan Anda perlu memasukkan kredensial kembali untuk mengakses sistem.
                </p>
            </div>

            <DialogFooter class="mt-2 pt-2 border-t border-neutral-100 flex items-center justify-end gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="h-8 text-xs"
                    :disabled="isLoggingOut"
                    @click="isLogoutConfirmOpen = false"
                >
                    Batal
                </Button>
                <Button
                    type="button"
                    size="sm"
                    class="h-8 bg-rose-600 text-xs font-semibold text-white hover:bg-rose-700"
                    :disabled="isLoggingOut"
                    @click="confirmLogout"
                >
                    <Loader2 v-if="isLoggingOut" class="mr-1.5 h-3.5 w-3.5 animate-spin" />
                    <span>Ya, Keluar</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
