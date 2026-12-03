<script setup lang="ts">
import { useBreadcrumbs } from '@/composables/useBreadcrumbs';

defineOptions({ layout: AppLayout });
const { setBreadcrumbs } = useBreadcrumbs();
import AppLayout from '@/layouts/AppLayout.vue';

import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import SmartTable from '@/components/ui/datatable/SmartTable.vue';
import { Pencil, Trash2, Plus, X, FileCheck2 } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { useConfirmDelete } from '@/composables/useConfirmDelete';
import { toast } from 'vue-sonner';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { TahunAkademikOption } from '@/components/yudisium/YudisiumDataFormFields.vue';

interface Requirement {
    id: number;
    nama_syarat: string;
    deskripsi: string | null;
    is_upload_required: boolean;
    allowed_file_types: string[];
    allowed_file_types_label: string;
    max_file_size: number;
    max_file_size_label: string;
    is_active: boolean;
    program_studi_id: number | null;
    prodi: string;
    tahun_akademik_id: number | null;
    periode: string;
    jenis_tugas_akhir: string | null;
    jenis_ta_label: string;
}

const DEFAULT_FILE_TYPES = ['pdf', 'jpg', 'jpeg', 'png'];
const PRESET_FILE_TYPES = [
    'pdf', 'jpg', 'jpeg', 'png', 'webp',
    'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
    'zip', 'rar', 'txt', 'csv',
];
const DISALLOWED_EXTENSIONS = [
    'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8',
    'exe', 'bat', 'cmd', 'com', 'msi', 'sh', 'bash',
    'js', 'mjs', 'vbs', 'vbe', 'wsf', 'hta', 'html', 'htm', 'svg',
];

const props = defineProps<{
    requirements: any;
    filters: Record<string, any>;
    prodiList: Record<string, string>;
    tahunAkademikList: TahunAkademikOption[];
    jenisTugasAkhirOptions: string[];
}>();

setBreadcrumbs([
    { title: 'Dashboard', href: '/admin' },
    { title: 'Surat & Dokumen', href: '#' },
    { title: 'Master Syarat Yudisium', href: '/admin/yudisium/requirements' },
]);

const columns = [
    { key: 'nama_syarat', label: 'Nama Syarat', sortable: true },
    { key: 'periode', label: 'Periode', sortable: false },
    { key: 'prodi', label: 'Berlaku Untuk', sortable: false },
    { key: 'jenis_ta_label', label: 'Jenis T.A', sortable: true },
    { key: 'is_upload_required', label: 'Wajib Upload', sortable: true, align: 'center' as const },
    { key: 'allowed_file_types_label', label: 'Tipe & Ukuran File', sortable: false },
    { key: 'is_active', label: 'Status', sortable: true, align: 'center' as const },
    { key: 'aksi', label: 'Aksi', align: 'right' as const },
];

const applyFilter = (key: string, value: string | null) => {
    const nextFilters = {
        ...props.filters,
        [key]: value === 'all' || !value ? undefined : value,
    };
    router.get('/admin/yudisium/requirements', nextFilters, {
        preserveState: true,
        preserveScroll: true,
    });
};

const showModal = ref(false);
const editingItem = ref<Requirement | null>(null);
const customExtension = ref('');
const customExtensionError = ref('');

const form = useForm({
    program_studi_id: null as number | null,
    tahun_akademik_id: null as number | null,
    jenis_tugas_akhir: null as string | null,
    nama_syarat: '',
    deskripsi: '',
    is_upload_required: false,
    allowed_file_types: [...DEFAULT_FILE_TYPES] as string[],
    max_file_size: 2048,
    is_active: true,
});

const maxSizeMb = computed({
    get: () => Number((form.max_file_size / 1024).toFixed(2)),
    set: (val: number) => {
        const parsed = Number(val);
        if (!Number.isNaN(parsed) && parsed > 0) {
            form.max_file_size = Math.round(parsed * 1024);
        }
    },
});

const customSelectedTypes = computed(() =>
    form.allowed_file_types.filter((ext) => !PRESET_FILE_TYPES.includes(ext))
);

const toggleFileType = (ext: string) => {
    const idx = form.allowed_file_types.indexOf(ext);
    if (idx > -1) {
        form.allowed_file_types.splice(idx, 1);
    } else {
        form.allowed_file_types.push(ext);
    }
};

const applyPreset = (types: string[]) => {
    form.allowed_file_types = [...types];
};

const addCustomExtension = () => {
    customExtensionError.value = '';
    const cleaned = customExtension.value.trim().toLowerCase().replace(/^\.+/, '');
    if (!cleaned) return;

    if (!/^[a-z0-9]{1,15}$/.test(cleaned)) {
        customExtensionError.value = 'Ekstensi hanya boleh berisi huruf dan angka (maks. 15 karakter).';
        return;
    }

    if (DISALLOWED_EXTENSIONS.includes(cleaned)) {
        customExtensionError.value = `Ekstensi .${cleaned} tidak diizinkan demi keamanan.`;
        return;
    }

    if (!form.allowed_file_types.includes(cleaned)) {
        form.allowed_file_types.push(cleaned);
    }
    customExtension.value = '';
};

const resetForm = () => {
    form.clearErrors();
    customExtension.value = '';
    customExtensionError.value = '';
    form.defaults({
        program_studi_id: null,
        tahun_akademik_id: null,
        jenis_tugas_akhir: null,
        nama_syarat: '',
        deskripsi: '',
        is_upload_required: false,
        allowed_file_types: [...DEFAULT_FILE_TYPES],
        max_file_size: 2048,
        is_active: true,
    });
    form.reset();
    form.program_studi_id = null;
    form.tahun_akademik_id = null;
    form.jenis_tugas_akhir = null;
    form.nama_syarat = '';
    form.deskripsi = '';
    form.is_upload_required = false;
    form.allowed_file_types = [...DEFAULT_FILE_TYPES];
    form.max_file_size = 2048;
    form.is_active = true;
};

const openCreateModal = () => {
    editingItem.value = null;
    resetForm();
    showModal.value = true;
};

const openEditModal = (item: Requirement) => {
    editingItem.value = item;
    form.clearErrors();
    customExtension.value = '';
    customExtensionError.value = '';
    form.program_studi_id = item.program_studi_id;
    form.tahun_akademik_id = item.tahun_akademik_id;
    form.jenis_tugas_akhir = item.jenis_tugas_akhir;
    form.nama_syarat = item.nama_syarat;
    form.deskripsi = item.deskripsi || '';
    form.is_upload_required = item.is_upload_required;
    form.allowed_file_types = item.allowed_file_types?.length
        ? [...item.allowed_file_types]
        : [...DEFAULT_FILE_TYPES];
    form.max_file_size = item.max_file_size || 2048;
    form.is_active = item.is_active;
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    editingItem.value = null;
    customExtension.value = '';
    customExtensionError.value = '';
    form.reset();
};

const submit = () => {
    if (editingItem.value) {
        form.put(`/admin/yudisium/requirements/${editingItem.value.id}`, {
            onSuccess: () => {
                toast.success('Syarat Yudisium berhasil diperbarui');
                closeModal();
            },
        });
    } else {
        form.post('/admin/yudisium/requirements', {
            onSuccess: () => {
                toast.success('Syarat Yudisium berhasil ditambahkan');
                closeModal();
            },
        });
    }
};

const { confirmDelete } = useConfirmDelete();

const deleteItem = (id: number) => {
    confirmDelete({
        url: `/admin/yudisium/requirements/${id}`,
        entityName: 'Syarat Yudisium',
        text: 'Tindakan ini tidak dapat dibatalkan. Syarat ini akan dihapus permanen.',
    });
};
</script>

<template>
    <Head title="Master Syarat Yudisium" />

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold">Master Syarat Yudisium</h1>
                <p class="text-muted-foreground">Kelola validasi persyaratan yang harus diinput dan diunggah mahasiswa untuk yudisium</p>
            </div>
        </div>

        <SmartTable
            :data="requirements"
            :columns="columns"
            :search="filters.search"
            :filters="{
                tahun_akademik_id: filters.tahun_akademik_id,
                program_studi_id: filters.program_studi_id,
                jenis_tugas_akhir: filters.jenis_tugas_akhir,
            }"
            :sort-field="filters.sort_field"
            :sort-direction="filters.sort_direction"
            title="Daftar Syarat Yudisium"
        >
            <template #actions>
                <Button @click="openCreateModal" class="bg-primary text-primary-foreground hover:bg-primary/90">
                    <Plus class="w-4 h-4 mr-2" />
                    Tambah Syarat
                </Button>
            </template>

            <template #filters>
                <div class="space-y-4 w-full">
                    <div class="space-y-1.5">
                        <label class="text-sm font-semibold text-slate-700">Periode Akademik</label>
                        <Select
                            :model-value="filters.tahun_akademik_id || 'all'"
                            @update:model-value="(v) => applyFilter('tahun_akademik_id', v ? String(v) : null)"
                        >
                            <SelectTrigger class="w-full bg-white border-slate-200">
                                <SelectValue placeholder="Semua Periode" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">Semua</SelectItem>
                                <SelectItem value="global">Berlaku Semua Periode</SelectItem>
                                <SelectItem v-for="ta in tahunAkademikList" :key="ta.id" :value="String(ta.id)">
                                    {{ ta.nama_semester }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-semibold text-slate-700">Program Studi</label>
                        <Select
                            :model-value="filters.program_studi_id || 'all'"
                            @update:model-value="(v) => applyFilter('program_studi_id', v ? String(v) : null)"
                        >
                            <SelectTrigger class="w-full bg-white border-slate-200">
                                <SelectValue placeholder="Semua Prodi" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">Semua</SelectItem>
                                <SelectItem value="global">Berlaku Semua Prodi (Global)</SelectItem>
                                <SelectItem v-for="(nama, id) in prodiList" :key="id" :value="String(id)">
                                    {{ nama }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-semibold text-slate-700">Jenis Tugas Akhir</label>
                        <Select
                            :model-value="filters.jenis_tugas_akhir || 'all'"
                            @update:model-value="(v) => applyFilter('jenis_tugas_akhir', v ? String(v) : null)"
                        >
                            <SelectTrigger class="w-full bg-white border-slate-200">
                                <SelectValue placeholder="Semua Jenis T.A" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">Semua</SelectItem>
                                <SelectItem value="global">Berlaku Semua Jenis T.A</SelectItem>
                                <SelectItem v-for="jenis in jenisTugasAkhirOptions" :key="jenis" :value="jenis">
                                    {{ jenis }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>
            </template>

            <template #cell-periode="{ value }">
                <span class="text-xs font-medium px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 whitespace-nowrap">
                    {{ value }}
                </span>
            </template>

            <template #cell-prodi="{ value }">
                <span class="font-medium text-slate-700">
                    {{ value }}
                </span>
            </template>

            <template #cell-jenis_ta_label="{ value }">
                <span class="text-xs font-semibold px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 whitespace-nowrap">
                    {{ value }}
                </span>
            </template>

            <template #cell-is_upload_required="{ value }">
                <span
                    :class="value ? 'bg-blue-100 text-blue-800 border-blue-200' : 'bg-slate-100 text-slate-800 border-slate-200'"
                    class="px-2.5 py-0.5 rounded-full text-xs font-bold border capitalize"
                >
                    {{ value ? 'Ya' : 'Tidak' }}
                </span>
            </template>

            <template #cell-allowed_file_types_label="{ row }">
                <div class="flex flex-col gap-1">
                    <div class="flex flex-wrap gap-1">
                        <span
                            v-for="ext in row.allowed_file_types"
                            :key="ext"
                            class="px-1.5 py-0.5 text-[10px] font-mono font-semibold uppercase rounded bg-slate-100 text-slate-700 border border-slate-200"
                        >
                            .{{ ext }}
                        </span>
                    </div>
                    <span class="text-[11px] text-slate-500">
                        Maks. {{ row.max_file_size_label }}
                        <span v-if="!row.is_upload_required" class="text-slate-400">(opsional)</span>
                    </span>
                </div>
            </template>

            <template #cell-is_active="{ value }">
                <span
                    :class="value ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-gray-100 text-gray-800 border-gray-200'"
                    class="px-2.5 py-0.5 rounded-full text-xs font-bold border capitalize"
                >
                    {{ value ? 'Aktif' : 'Tidak Aktif' }}
                </span>
            </template>

            <template #cell-aksi="{ row }">
                <div class="flex items-center justify-end gap-2">
                    <Button
                        variant="ghost"
                        size="icon"
                        @click="openEditModal(row)"
                        class="text-blue-600 hover:text-blue-700 hover:bg-blue-50 h-8 w-8"
                        title="Edit"
                    >
                        <Pencil class="w-4 h-4" />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        @click="deleteItem(row.id)"
                        class="text-red-600 hover:text-red-700 hover:bg-red-50 h-8 w-8"
                        title="Hapus"
                    >
                        <Trash2 class="w-4 h-4" />
                    </Button>
                </div>
            </template>
        </SmartTable>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
            <div class="p-6 border-b flex items-center justify-between bg-slate-50 shrink-0">
                <h2 class="text-lg font-bold text-slate-900">{{ editingItem ? 'Edit Syarat' : 'Tambah Syarat' }}</h2>
                <button @click="closeModal" class="text-slate-400 hover:text-slate-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form @submit.prevent="submit" class="p-6 space-y-4 overflow-y-auto">
                <div>
                    <label class="block text-sm font-medium mb-1 text-slate-700">Periode Akademik</label>
                    <Select
                        :model-value="form.tahun_akademik_id ? String(form.tahun_akademik_id) : 'all'"
                        @update:model-value="(v) => form.tahun_akademik_id = v === 'all' ? null : Number(v)"
                    >
                        <SelectTrigger class="w-full bg-white border-slate-200">
                            <SelectValue placeholder="Semua Periode" />
                        </SelectTrigger>
                        <SelectContent class="z-[70]">
                            <SelectItem value="all">Semua Periode</SelectItem>
                            <SelectItem v-for="ta in tahunAkademikList" :key="ta.id" :value="String(ta.id)">
                                {{ ta.nama_semester }}{{ ta.is_active ? ' (Aktif)' : '' }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.tahun_akademik_id" class="text-red-500 text-xs mt-1">{{ form.errors.tahun_akademik_id }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium mb-1 text-slate-700">Berlaku Untuk Prodi</label>
                        <Select
                            :model-value="form.program_studi_id ? String(form.program_studi_id) : 'all'"
                            @update:model-value="(v) => form.program_studi_id = v === 'all' ? null : Number(v)"
                        >
                            <SelectTrigger class="w-full bg-white border-slate-200">
                                <SelectValue placeholder="Semua Prodi (Global)" />
                            </SelectTrigger>
                            <SelectContent class="z-[70]">
                                <SelectItem value="all">Semua Prodi (Global)</SelectItem>
                                <SelectItem v-for="(nama, id) in prodiList" :key="id" :value="String(id)">
                                    {{ nama }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1 text-slate-700">Jenis Tugas Akhir</label>
                        <Select
                            :model-value="form.jenis_tugas_akhir || 'all'"
                            @update:model-value="(v) => form.jenis_tugas_akhir = v === 'all' ? null : String(v)"
                        >
                            <SelectTrigger class="w-full bg-white border-slate-200">
                                <SelectValue placeholder="Semua Jenis T.A" />
                            </SelectTrigger>
                            <SelectContent class="z-[70]">
                                <SelectItem value="all">Semua Jenis T.A</SelectItem>
                                <SelectItem v-for="jenis in jenisTugasAkhirOptions" :key="jenis" :value="jenis">
                                    {{ jenis }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p v-if="form.errors.jenis_tugas_akhir" class="text-red-500 text-xs mt-1">{{ form.errors.jenis_tugas_akhir }}</p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1 text-slate-700">Nama Syarat <span class="text-red-500">*</span></label>
                    <input
                        v-model="form.nama_syarat"
                        type="text"
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition"
                        placeholder="Contoh: Bebas Perpustakaan"
                        required
                    />
                    <p v-if="form.errors.nama_syarat" class="text-red-500 text-sm mt-1">{{ form.errors.nama_syarat }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1 text-slate-700">Deskripsi (Opsional)</label>
                    <textarea
                        v-model="form.deskripsi"
                        rows="2"
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition"
                        placeholder="Keterangan tambahan untuk mahasiswa"
                    ></textarea>
                </div>

                <div>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input
                            v-model="form.is_upload_required"
                            type="checkbox"
                            class="w-4 h-4 rounded text-primary focus:ring-primary border-gray-300"
                        />
                        <span class="text-sm font-medium text-slate-700">Wajib Upload Bukti (File)</span>
                    </label>
                </div>

                <!-- Pengaturan File Upload -->
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            <FileCheck2 class="w-4 h-4 text-primary" />
                            <span class="text-sm font-semibold text-slate-800">Pengaturan Upload File</span>
                        </div>
                        <span class="text-[11px] text-slate-500">
                            {{ form.is_upload_required ? 'Wajib diunggah' : 'Berlaku untuk upload tambahan' }}
                        </span>
                    </div>

                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <label class="block text-xs font-medium text-slate-600">
                                Tipe File yang Diizinkan <span v-if="form.is_upload_required" class="text-red-500">*</span>
                            </label>
                            <div class="flex flex-wrap gap-1">
                                <button
                                    type="button"
                                    @click="applyPreset(['pdf'])"
                                    class="px-2 py-0.5 text-[11px] rounded border bg-white hover:bg-slate-100 text-slate-600 transition"
                                >
                                    PDF Saja
                                </button>
                                <button
                                    type="button"
                                    @click="applyPreset(['jpg', 'jpeg', 'png'])"
                                    class="px-2 py-0.5 text-[11px] rounded border bg-white hover:bg-slate-100 text-slate-600 transition"
                                >
                                    Gambar
                                </button>
                                <button
                                    type="button"
                                    @click="applyPreset(['pdf', 'jpg', 'jpeg', 'png'])"
                                    class="px-2 py-0.5 text-[11px] rounded border bg-white hover:bg-slate-100 text-slate-600 transition"
                                >
                                    PDF &amp; Gambar
                                </button>
                                <button
                                    type="button"
                                    @click="applyPreset(['pdf', 'doc', 'docx'])"
                                    class="px-2 py-0.5 text-[11px] rounded border bg-white hover:bg-slate-100 text-slate-600 transition"
                                >
                                    Dokumen
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="ext in PRESET_FILE_TYPES"
                                :key="ext"
                                type="button"
                                @click="toggleFileType(ext)"
                                :class="[
                                    'px-2.5 py-1 rounded-md text-xs font-mono font-semibold uppercase border transition',
                                    form.allowed_file_types.includes(ext)
                                        ? 'bg-primary text-primary-foreground border-primary shadow-xs'
                                        : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'
                                ]"
                            >
                                .{{ ext }}
                            </button>

                            <button
                                v-for="ext in customSelectedTypes"
                                :key="ext"
                                type="button"
                                @click="toggleFileType(ext)"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-mono font-semibold uppercase border bg-primary text-primary-foreground border-primary shadow-xs"
                                title="Klik untuk menghapus"
                            >
                                .{{ ext }}
                                <X class="w-3 h-3" />
                            </button>
                        </div>

                        <div class="flex gap-2 mt-2.5">
                            <input
                                v-model="customExtension"
                                type="text"
                                @keydown.enter.prevent="addCustomExtension"
                                class="flex-1 px-3 py-1.5 text-xs bg-white border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition"
                                placeholder="Tambah ekstensi lain (misal: heic, odt, mp4)"
                            />
                            <button
                                type="button"
                                @click="addCustomExtension"
                                class="px-3 py-1.5 text-xs font-medium bg-white border border-slate-300 rounded-lg hover:bg-slate-100 text-slate-700 transition"
                            >
                                Tambah
                            </button>
                        </div>
                        <p v-if="customExtensionError" class="text-red-500 text-xs mt-1">{{ customExtensionError }}</p>
                        <p v-if="form.errors.allowed_file_types" class="text-red-500 text-xs mt-1">{{ form.errors.allowed_file_types }}</p>
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="block text-xs font-medium text-slate-600">Ukuran Maksimal File (MB)</label>
                            <div class="flex gap-1">
                                <button
                                    v-for="mb in [1, 2, 5, 10, 20]"
                                    :key="mb"
                                    type="button"
                                    @click="maxSizeMb = mb"
                                    :class="[
                                        'px-2 py-0.5 text-[11px] rounded border transition',
                                        maxSizeMb === mb
                                            ? 'bg-primary text-primary-foreground border-primary'
                                            : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'
                                    ]"
                                >
                                    {{ mb }} MB
                                </button>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <input
                                v-model.number="maxSizeMb"
                                type="number"
                                min="0.5"
                                max="50"
                                step="0.5"
                                class="w-28 px-3 py-1.5 text-sm bg-white border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition"
                            />
                            <span class="text-xs text-slate-500">MB ({{ form.max_file_size }} KB, maks. 50 MB)</span>
                        </div>
                        <p v-if="form.errors.max_file_size" class="text-red-500 text-xs mt-1">{{ form.errors.max_file_size }}</p>
                    </div>
                </div>

                <div>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="w-4 h-4 rounded text-primary focus:ring-primary border-gray-300"
                        />
                        <span class="text-sm font-medium text-slate-700">Aktif</span>
                    </label>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t mt-6">
                    <button
                        type="button"
                        @click="closeModal"
                        class="px-4 py-2 border rounded-lg hover:bg-slate-50 font-medium text-slate-700 transition"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-4 py-2 bg-primary text-primary-foreground rounded-lg hover:bg-primary/90 font-medium transition disabled:opacity-50 flex items-center"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
