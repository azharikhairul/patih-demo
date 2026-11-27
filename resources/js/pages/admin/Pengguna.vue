<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Building2,
    CheckCircle2,
    Edit3,
    Loader2,
    Search,
    Shield,
    Trash2,
    UserCheck,
    UserPlus,
    Users,
    UserX,
    XCircle,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Pengguna, RolePengguna, StatusPengguna } from '@/types/admin';

interface Stats {
    total_pengguna: number;
    admin_count: number;
    reviewer_count: number;
    applicant_count: number;
    aktif_count: number;
    nonaktif_count: number;
}

const props = withDefaults(
    defineProps<{
        users?: Pengguna[];
        stats?: Stats;
    }>(),
    {
        users: () => [],
        stats: () => ({
            total_pengguna: 0,
            admin_count: 0,
            reviewer_count: 0,
            applicant_count: 0,
            aktif_count: 0,
            nonaktif_count: 0,
        }),
    },
);

const page = usePage();
const authUserId = computed(() => (page.props as any).auth?.user?.id);

// State Filter Pencarian, Role & Status
const searchQuery = ref('');
const roleFilter = ref<string>('Semua');
const statusFilter = ref<string>('Semua');

const penggunaFiltered = computed(() => {
    return props.users.filter((user) => {
        const query = searchQuery.value.toLowerCase().trim();
        const matchesSearch =
            !query ||
            user.name.toLowerCase().includes(query) ||
            user.username.toLowerCase().includes(query) ||
            user.email.toLowerCase().includes(query);

        const matchesRole =
            roleFilter.value === 'Semua' ||
            user.role === roleFilter.value ||
            (user.display_roles && user.display_roles.includes(roleFilter.value));

        const matchesStatus =
            statusFilter.value === 'Semua' || user.status === statusFilter.value;

        return matchesSearch && matchesRole && matchesStatus;
    });
});

const resetFilters = () => {
    searchQuery.value = '';
    roleFilter.value = 'Semua';
    statusFilter.value = 'Semua';
};

// Modal Tambah / Edit State
const isModalOpen = ref(false);
const isEditing = ref(false);
const editingUserId = ref<number | null>(null);

const form = useForm({
    name: '',
    email: '',
    role: 'Petugas Pemeriksa' as RolePengguna,
    roles: ['Petugas Pemeriksa'] as RolePengguna[],
    password: '',
    status: 'Aktif' as StatusPengguna,
});

const roleOptions = [
    { value: 'Admin' as RolePengguna, label: 'Administrator', desc: 'Akses penuh sistem' },
    { value: 'Petugas Pemeriksa' as RolePengguna, label: 'Petugas Pemeriksa', desc: 'Verifikasi naskah BPS' },
    { value: 'Pihak Pengaju' as RolePengguna, label: 'Pihak Pengaju', desc: 'Pengaju publikasi' },
];

const toggleRole = (roleVal: RolePengguna) => {
    const idx = form.roles.indexOf(roleVal);
    if (idx > -1) {
        if (form.roles.length > 1) {
            form.roles.splice(idx, 1);
            if (form.role === roleVal) {
                form.role = form.roles[0];
            }
        }
    } else {
        form.roles.push(roleVal);
    }
};

const isBpsEmail = computed(() => {
    return form.email.toLowerCase().trim().endsWith('@bps.go.id');
});

const openAddModal = () => {
    isEditing.value = false;
    editingUserId.value = null;
    form.reset();
    form.clearErrors();
    form.role = 'Petugas Pemeriksa';
    form.roles = ['Petugas Pemeriksa'];
    form.status = 'Aktif';
    isModalOpen.value = true;
};

const openEditModal = (user: Pengguna) => {
    isEditing.value = true;
    editingUserId.value = user.id;
    form.clearErrors();
    form.name = user.name;
    form.email = user.email;
    form.role = user.role;
    form.roles = (user.display_roles && user.display_roles.length > 0)
        ? [...user.display_roles as RolePengguna[]]
        : [user.role];
    form.password = '';
    form.status = user.status;
    isModalOpen.value = true;
};

const onRoleChange = () => {
    // Role change handler
};

const saveUser = () => {
    if (isEditing.value && editingUserId.value !== null) {
        form.put(`/admin/pengguna/${editingUserId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
            },
        });
    } else {
        form.post('/admin/pengguna', {
            preserveScroll: true,
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
            },
        });
    }
};

// Toggle Status State
const togglingUserId = ref<number | null>(null);
const toggleStatus = (user: Pengguna) => {
    if (user.id === authUserId.value) return;
    togglingUserId.value = user.id;
    router.patch(
        `/admin/pengguna/${user.id}/toggle-status`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                togglingUserId.value = null;
            },
        },
    );
};

// Delete User Modal State
const isDeleteModalOpen = ref(false);
const userToDelete = ref<Pengguna | null>(null);
const isDeleting = ref(false);

const confirmDelete = (user: Pengguna) => {
    if (user.id === authUserId.value) return;
    userToDelete.value = user;
    isDeleteModalOpen.value = true;
};

const executeDelete = () => {
    if (!userToDelete.value) return;
    isDeleting.value = true;
    router.delete(`/admin/pengguna/${userToDelete.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            isDeleteModalOpen.value = false;
            userToDelete.value = null;
        },
    });
};
</script>

<template>
    <Head title="Manajemen Pengguna" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Header Page Title & Add Button -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">
                    Manajemen Pengguna
                </h1>
                <p class="text-sm text-neutral-500">
                    Kelola akun, role, dan hak akses pengguna sistem terintegrasi
                </p>
            </div>
            <Button
                class="bg-[#02549a] text-white shadow-xs hover:bg-[#01417a]"
                @click="openAddModal"
            >
                <UserPlus class="mr-1.5 h-4 w-4" />
                Tambah Pengguna Baru
            </Button>
        </div>

        <!-- Metric Summary Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card class="border-neutral-200/80 shadow-2xs">
                <CardContent class="p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-medium text-neutral-500">Total Pengguna</p>
                            <h3 class="mt-1 text-2xl font-bold text-neutral-900">
                                {{ stats.total_pengguna }}
                            </h3>
                            <div class="mt-1 flex items-center gap-1.5 text-[11px] text-neutral-500">
                                <span class="font-medium text-emerald-600">{{ stats.aktif_count }} Aktif</span>
                                <span>•</span>
                                <span class="text-neutral-400">{{ stats.nonaktif_count }} Nonaktif</span>
                            </div>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-[#02549a]">
                            <Users class="h-5 w-5" />
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card class="border-neutral-200/80 shadow-2xs">
                <CardContent class="p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-medium text-neutral-500">Administrator</p>
                            <h3 class="mt-1 text-2xl font-bold text-neutral-900">
                                {{ stats.admin_count }}
                            </h3>
                            <p class="mt-1 text-[11px] text-neutral-500">
                                Akses Penuh Sistem
                            </p>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-purple-50 text-purple-600">
                            <Shield class="h-5 w-5" />
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card class="border-neutral-200/80 shadow-2xs">
                <CardContent class="p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-medium text-neutral-500">Petugas Pemeriksa</p>
                            <h3 class="mt-1 text-2xl font-bold text-neutral-900">
                                {{ stats.reviewer_count }}
                            </h3>
                            <p class="mt-1 text-[11px] text-neutral-500">
                                Verifikasi & AI Reviewer
                            </p>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                            <UserCheck class="h-5 w-5" />
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card class="border-neutral-200/80 shadow-2xs">
                <CardContent class="p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-medium text-neutral-500">Pihak Pengaju</p>
                            <h3 class="mt-1 text-2xl font-bold text-neutral-900">
                                {{ stats.applicant_count }}
                            </h3>
                            <p class="mt-1 text-[11px] text-neutral-500">
                                OPD & Instansi Mitra
                            </p>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                            <Building2 class="h-5 w-5" />
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Filter & Search Controls & Table -->
        <Card class="border-neutral-200/80 shadow-2xs">
            <CardHeader class="border-b border-neutral-100 pb-3">
                <div class="flex flex-col justify-between gap-3 md:flex-row md:items-center">
                    <div class="relative max-w-md flex-1">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-neutral-400"
                        />
                        <Input
                            v-model="searchQuery"
                            placeholder="Cari nama, email, atau unit kerja..."
                            class="h-9 rounded-lg border-neutral-200 pr-4 pl-9 text-xs shadow-2xs focus-visible:ring-[#02549a]"
                        />
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <select
                            v-model="roleFilter"
                            class="flex h-9 rounded-lg border border-neutral-200 bg-white px-3 py-1 text-xs font-medium text-neutral-700 shadow-2xs transition-colors focus:border-[#02549a] focus:outline-hidden"
                        >
                            <option value="Semua">Semua Role</option>
                            <option value="Admin">Admin</option>
                            <option value="Petugas Pemeriksa">Petugas Pemeriksa</option>
                            <option value="Pihak Pengaju">Pihak Pengaju</option>
                        </select>

                        <select
                            v-model="statusFilter"
                            class="flex h-9 rounded-lg border border-neutral-200 bg-white px-3 py-1 text-xs font-medium text-neutral-700 shadow-2xs transition-colors focus:border-[#02549a] focus:outline-hidden"
                        >
                            <option value="Semua">Semua Status</option>
                            <option value="Aktif">Status Aktif</option>
                            <option value="Nonaktif">Status Nonaktif</option>
                        </select>

                        <Button
                            v-if="searchQuery || roleFilter !== 'Semua' || statusFilter !== 'Semua'"
                            variant="ghost"
                            size="sm"
                            class="h-9 px-2 text-xs text-neutral-500 hover:text-neutral-900"
                            @click="resetFilters"
                        >
                            Reset
                        </Button>
                    </div>
                </div>
            </CardHeader>
            <CardContent class="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-neutral-200 bg-neutral-50 font-semibold text-neutral-600">
                                <th class="px-4 py-3">Pengguna</th>
                                <th class="px-4 py-3">Role</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Tanggal Dibuat</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr
                                v-for="user in penggunaFiltered"
                                :key="user.id"
                                class="transition-colors hover:bg-neutral-50/80"
                            >
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <div
                                            class="flex h-8 w-8 items-center justify-center rounded-full bg-[#02549a] text-xs font-bold text-white shadow-2xs"
                                        >
                                            {{ user.name.charAt(0).toUpperCase() }}
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-1.5 font-semibold text-neutral-900">
                                                <span>{{ user.name }}</span>
                                                <Badge
                                                    v-if="user.id === authUserId"
                                                    variant="secondary"
                                                    class="h-4 border-blue-200 bg-blue-50 px-1 text-[10px] font-semibold text-blue-700"
                                                >
                                                    Anda
                                                </Badge>
                                            </div>
                                            <div class="font-mono text-[11px] text-neutral-400 flex items-center gap-1.5 flex-wrap">
                                                <span>@{{ user.username }} • {{ user.email }}</span>
                                                <Badge
                                                    v-if="user.email?.toLowerCase().endsWith('@bps.go.id')"
                                                    variant="outline"
                                                    class="h-4 border-sky-200 bg-sky-50 px-1 text-[9px] font-semibold text-sky-700"
                                                >
                                                    SSO BPS
                                                </Badge>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span
                                            v-for="roleItem in (user.display_roles && user.display_roles.length > 0 ? user.display_roles : [user.role])"
                                            :key="roleItem"
                                            :class="[
                                                'inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[11px] font-medium shadow-2xs',
                                                roleItem === 'Admin'
                                                    ? 'border-purple-200 bg-purple-50 text-purple-700'
                                                    : roleItem === 'Petugas Pemeriksa'
                                                      ? 'border-blue-200 bg-blue-50 text-blue-700'
                                                      : 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                            ]"
                                        >
                                            <Shield class="h-3 w-3" />
                                            {{ roleItem }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[11px] font-medium',
                                            user.status === 'Aktif'
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                : 'border-neutral-200 bg-neutral-100 text-neutral-600',
                                        ]"
                                    >
                                        <CheckCircle2
                                            v-if="user.status === 'Aktif'"
                                            class="h-3 w-3 text-emerald-600"
                                        />
                                        <XCircle
                                            v-else
                                            class="h-3 w-3 text-neutral-400"
                                        />
                                        {{ user.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-neutral-500">
                                    {{ user.created_at }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <!-- Edit Button -->
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            class="h-7 w-7 text-neutral-600 hover:bg-neutral-100 hover:text-neutral-900"
                                            title="Edit Data Pengguna"
                                            @click="openEditModal(user)"
                                        >
                                            <Edit3 class="h-3.5 w-3.5" />
                                        </Button>

                                        <!-- Toggle Status Button -->
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            class="h-7 px-2 text-[11px] transition-colors"
                                            :disabled="user.id === authUserId || togglingUserId === user.id"
                                            :class="
                                                user.status === 'Aktif'
                                                    ? 'border-rose-200 text-rose-600 hover:bg-rose-50'
                                                    : 'border-emerald-200 text-emerald-600 hover:bg-emerald-50'
                                            "
                                            :title="user.id === authUserId ? 'Tidak dapat menonaktifkan akun sendiri' : ''"
                                            @click="toggleStatus(user)"
                                        >
                                            <Loader2
                                                v-if="togglingUserId === user.id"
                                                class="mr-1 h-3 w-3 animate-spin"
                                            />
                                            <UserX
                                                v-else-if="user.status === 'Aktif'"
                                                class="mr-1 h-3 w-3"
                                            />
                                            <UserCheck
                                                v-else
                                                class="mr-1 h-3 w-3"
                                            />
                                            {{ user.status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </Button>

                                        <!-- Delete Button -->
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            class="h-7 w-7 text-neutral-400 hover:bg-rose-50 hover:text-rose-600"
                                            :disabled="user.id === authUserId"
                                            :title="user.id === authUserId ? 'Tidak dapat menghapus akun sendiri' : 'Hapus Pengguna'"
                                            @click="confirmDelete(user)"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>

                            <!-- Empty State -->
                            <tr v-if="penggunaFiltered.length === 0">
                                <td colspan="6" class="py-12 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-neutral-100 text-neutral-400">
                                            <UserX class="h-6 w-6" />
                                        </div>
                                        <h4 class="mt-3 text-sm font-semibold text-neutral-800">
                                            Tidak Ada Pengguna Ditemukan
                                        </h4>
                                        <p class="mt-1 text-xs text-neutral-500">
                                            Tidak ada hasil yang sesuai dengan filter pencarian saat ini.
                                        </p>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            class="mt-3 h-8 text-xs"
                                            @click="resetFilters"
                                        >
                                            Reset Filter
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>

        <!-- Dialog Modal Tambah / Edit Pengguna -->
        <Dialog :open="isModalOpen" @update:open="isModalOpen = $event">
            <DialogContent class="sm:max-w-[480px]">
                <DialogHeader>
                    <DialogTitle class="text-base font-semibold text-neutral-900">
                        {{ isEditing ? 'Edit Data Pengguna' : 'Tambah Pengguna Baru' }}
                    </DialogTitle>
                    <DialogDescription class="text-xs text-neutral-500">
                        {{
                            isEditing
                                ? 'Perbarui informasi profil, role, atau kredensial akun pengguna.'
                                : 'Lengkapi formulir di bawah ini untuk mendaftarkan akun baru ke dalam sistem.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="saveUser" class="grid gap-3.5 py-2">
                    <!-- Username -->
                    <div class="grid gap-1.5">
                        <Label for="name" class="text-xs font-medium text-neutral-700">
                            Username <span class="text-rose-500">*</span>
                        </Label>
                        <Input
                            id="name"
                            v-model="form.name"
                            placeholder="contoh: sitirahmawati"
                            class="h-9 text-xs"
                            :class="{ 'border-rose-400 focus-visible:ring-rose-400': form.errors.name }"
                        />
                        <span v-if="form.errors.name" class="text-[11px] text-rose-500">
                            {{ form.errors.name }}
                        </span>
                    </div>

                    <!-- Email -->  
                    <div class="grid gap-1.5">
                        <Label for="email" class="text-xs font-medium text-neutral-700">
                            Alamat Email <span class="text-rose-500">*</span>
                        </Label>
                        <Input
                            id="email"
                            type="email"
                            v-model="form.email"
                            placeholder="contoh: siti@bps.go.id"
                            class="h-9 text-xs"
                            :class="{ 'border-rose-400 focus-visible:ring-rose-400': form.errors.email }"
                        />
                        <span v-if="form.errors.email" class="text-[11px] text-rose-500">
                            {{ form.errors.email }}
                        </span>
                    </div>

                    <!-- Role Pengguna (Multi-Role Support) -->
                    <div class="grid gap-2">
                        <div class="flex items-center justify-between">
                            <Label class="text-xs font-semibold text-neutral-700">
                                Peran Akun (Multi-Role) <span class="text-rose-500">*</span>
                            </Label>
                            <span class="rounded bg-sky-50 px-2 py-0.5 text-[10px] font-bold text-sky-700 border border-sky-200">
                                {{ form.roles.length }} Peran Terpilih
                            </span>
                        </div>
                        <p class="text-[11px] text-neutral-500 -mt-1 leading-tight">
                            Centang satu atau lebih peran untuk akun ini. Pengguna dapat berganti peran melalui menu profil.
                        </p>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <label
                                v-for="option in roleOptions"
                                :key="option.value"
                                class="flex cursor-pointer items-start gap-2 rounded-lg border p-2 text-xs transition-colors select-none"
                                :class="form.roles.includes(option.value)
                                    ? 'border-[#02549a] bg-sky-50/70 text-sky-950 shadow-2xs font-medium'
                                    : 'border-neutral-200 hover:bg-neutral-50 text-neutral-700'"
                            >
                                <input
                                    type="checkbox"
                                    :value="option.value"
                                    :checked="form.roles.includes(option.value)"
                                    @change="toggleRole(option.value)"
                                    class="mt-0.5 h-3.5 w-3.5 rounded border-neutral-300 text-[#02549a] focus:ring-[#02549a]"
                                />
                                <div class="space-y-0.5 min-w-0">
                                    <span class="font-semibold block leading-tight text-[11px]">{{ option.label }}</span>
                                    <span class="text-[10px] text-neutral-500 block leading-tight">{{ option.desc }}</span>
                                </div>
                            </label>
                        </div>
                        <span v-if="form.errors.role || form.errors.roles" class="text-[11px] text-rose-500">
                            {{ form.errors.role || form.errors.roles }}
                        </span>

                        <!-- Peran Aktif Default jika memilih lebih dari 1 peran -->
                        <div v-if="form.roles.length > 1" class="mt-0.5 flex items-center justify-between rounded-lg border border-neutral-100 bg-neutral-50/80 p-2 text-xs">
                            <span class="text-[11px] text-neutral-600 font-medium">Peran Aktif Utama:</span>
                            <select
                                id="primary-role"
                                v-model="form.role"
                                class="h-7 rounded border border-neutral-300 bg-white px-2 text-[11px] font-semibold text-[#02549a] shadow-2xs"
                            >
                                <option v-for="r in form.roles" :key="r" :value="r">
                                    {{ r }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Password -->
                    <div class="grid gap-1.5">
                        <div class="flex items-center justify-between">
                            <Label for="password" class="text-xs font-medium text-neutral-700">
                                Password
                                <span v-if="!isEditing && !isBpsEmail" class="text-rose-500">*</span>
                                <span v-else-if="!isEditing && isBpsEmail" class="font-normal text-emerald-600"> (Opsional - Akun SSO BPS)</span>
                                <span v-else class="font-normal text-neutral-400"> (kosongkan jika tidak diubah)</span>
                            </Label>
                            <span v-if="isBpsEmail" class="rounded bg-sky-50 px-1.5 py-0.2 text-[10px] font-semibold text-sky-700 border border-sky-200">
                                SSO BPS Terdeteksi
                            </span>
                        </div>
                        <Input
                            id="password"
                            type="password"
                            v-model="form.password"
                            :placeholder="
                                isBpsEmail
                                    ? 'Login via SSO BPS (password tidak perlu diisi)'
                                    : isEditing
                                    ? 'Biarkan kosong jika tetap'
                                    : 'Minimal 6 karakter'
                            "
                            class="h-9 text-xs"
                            :class="{ 'border-rose-400 focus-visible:ring-rose-400': form.errors.password }"
                        />
                        <p v-if="isBpsEmail" class="text-[11px] text-sky-600 leading-tight">
                            Pengguna akan login menggunakan kata sandi email dinas resmi BPS.
                        </p>
                        <span v-if="form.errors.password" class="text-[11px] text-rose-500">
                            {{ form.errors.password }}
                        </span>
                    </div>

                    <!-- Status Akun -->
                    <div class="grid gap-1.5">
                        <Label for="status" class="text-xs font-medium text-neutral-700">
                            Status Akun
                        </Label>
                        <select
                            id="status"
                            v-model="form.status"
                            class="flex h-9 w-full rounded-md border border-neutral-300 bg-white px-3 py-1 text-xs shadow-2xs transition-colors focus:border-[#02549a] focus:outline-hidden"
                        >
                            <option value="Aktif">Aktif (Dapat Login ke Sistem)</option>
                            <option value="Nonaktif">Nonaktif (Akses Ditangguhkan)</option>
                        </select>
                    </div>

                    <DialogFooter class="mt-2 pt-2 border-t border-neutral-100 flex items-center justify-end gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="h-9 text-xs"
                            @click="isModalOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            size="sm"
                            class="h-9 bg-[#02549a] text-xs text-white hover:bg-[#01417a]"
                            :disabled="form.processing"
                        >
                            <Loader2 v-if="form.processing" class="mr-1.5 h-3.5 w-3.5 animate-spin" />
                            {{ isEditing ? 'Simpan Perubahan' : 'Tambah Pengguna' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Dialog Konfirmasi Hapus Pengguna -->
        <Dialog :open="isDeleteModalOpen" @update:open="isDeleteModalOpen = $event">
            <DialogContent class="sm:max-w-[420px]">
                <DialogHeader>
                    <div class="mx-auto mb-2 flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-rose-600">
                        <AlertTriangle class="h-6 w-6" />
                    </div>
                    <DialogTitle class="text-center text-base font-semibold text-neutral-900">
                        Hapus Akun Pengguna?
                    </DialogTitle>
                    <DialogDescription class="text-center text-xs text-neutral-500">
                        Apakah Anda yakin ingin menghapus akun
                        <strong class="text-neutral-800">{{ userToDelete?.name }}</strong>?
                        Tindakan ini permanen dan data akun yang terhapus tidak dapat dikembalikan.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter class="mt-3 flex items-center justify-center gap-2 sm:justify-center">
                    <Button
                        variant="outline"
                        size="sm"
                        class="h-9 text-xs"
                        :disabled="isDeleting"
                        @click="isDeleteModalOpen = false"
                    >
                        Batal
                    </Button>
                    <Button
                        size="sm"
                        class="h-9 bg-rose-600 text-xs text-white hover:bg-rose-700"
                        :disabled="isDeleting"
                        @click="executeDelete"
                    >
                        <Loader2 v-if="isDeleting" class="mr-1.5 h-3.5 w-3.5 animate-spin" />
                        Ya, Hapus Akun
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
