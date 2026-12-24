<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';

import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useStatusBadge } from '@/composables/useStatusBadge';
import { useBreadcrumbs } from '@/composables/useBreadcrumbs';

defineOptions({ layout: AppLayout });
const { setBreadcrumbs } = useBreadcrumbs();
import SmartTable from '@/components/ui/datatable/SmartTable.vue';
import { Eye, FileDown, Plus, Pencil, Trash2 } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import Swal from 'sweetalert2';
import ComboboxFilter from '@/components/ui/datatable/ComboboxFilter.vue';

interface Mahasiswa {
    id: number;
    nim: string;
    nama: string;
    program_studi: string;
    angkatan: string;
    status: string;
    jenis_perkuliahan: string | null;
    sks_diakui: number;
    ipk: number | null;
    krs_count?: number;
    nilai_count?: number;
    surat_pengajuan_count?: number;
}

const props = defineProps<{
    mahasiswa: any;
    prodi: { id: number; nama_prodi: string }[];
    angkatanList: string[];
    jenisDaftarList: { value: string; label: string }[];
    filters: Record<string, any>;
}>();

setBreadcrumbs([
    { title: 'Dashboard', href: '/admin' },
    { title: 'Mahasiswa', href: '/admin/mahasiswa' },
]);

const columns: any[] = [
    { key: 'nim', label: 'NIM', sortable: true },
    { key: 'nama', label: 'Nama Lengkap', sortable: true },
    { key: 'program_studi', label: 'Program Studi', sortable: true },
    { key: 'angkatan', label: 'Angkatan', sortable: true, align: 'center' },
    { key: 'jenis_perkuliahan', label: 'Perkuliahan', sortable: false, align: 'center' },
    { key: 'ipk', label: 'IPK', sortable: true, align: 'center', render: (row: any) => row.ipk?.toFixed(2) || '-' },
    { key: 'status', label: 'Status', sortable: true, align: 'center' },
    { key: 'aksi', label: 'Aksi', align: 'right' },
];

const selectedProdi = ref(props.filters.prodi ? String(props.filters.prodi) : 'all');
const selectedStatus = ref(props.filters.status || 'all');
const selectedAngkatan = ref(props.filters.angkatan ? String(props.filters.angkatan) : 'all');
const selectedJenisDaftar = ref(props.filters.jenis_daftar ? String(props.filters.jenis_daftar) : 'all');

const updateFilter = () => {
    // Treat null as clearing the filter, which will default to 'all' in our logic below.
    const prodiVal = selectedProdi.value || 'all';
    const statusVal = selectedStatus.value || 'all';
    const angkatanVal = selectedAngkatan.value || 'all';
    const jenisDaftarVal = selectedJenisDaftar.value || 'all';

    router.get('/admin/mahasiswa', {
        prodi: prodiVal === 'all' ? undefined : prodiVal,
        status: statusVal === 'all' ? undefined : statusVal,
        angkatan: angkatanVal === 'all' ? undefined : angkatanVal,
        jenis_daftar: jenisDaftarVal === 'all' ? undefined : jenisDaftarVal,
        search: props.filters.search,
        page: 1, // Reset to page 1 on filter change
    }, { preserveState: true, preserveScroll: true });
};

// --- Options for Combobox ---
import { computed } from 'vue';

const prodiOptions = computed(() => {
    return [
        { label: 'Semua Prodi', value: 'all' },
        ...props.prodi.map(p => ({ label: p.nama_prodi, value: String(p.id) }))
    ];
});

const angkatanOptions = computed(() => {
    return [
        { label: 'Semua Angkatan', value: 'all' },
        ...props.angkatanList.map(ang => ({ label: String(ang), value: String(ang) }))
    ];
});

const statusOptions = [
    { label: 'Semua Status', value: 'all' },
    { label: 'Aktif', value: 'Aktif' },
    { label: 'Lulus', value: 'Lulus' },
    { label: 'Cuti', value: 'Cuti' },
    { label: 'Non-Aktif', value: 'Non-Aktif' },
    { label: 'Keluar', value: 'Keluar' }
];

const jenisDaftarOptions = computed(() => [
    { label: 'Semua Jenis Perkuliahan', value: 'all' },
    ...(props.jenisDaftarList || []),
]);

const { getStatusBadge } = useStatusBadge();

const handleExport = () => {
    const params = new URLSearchParams(window.location.search);
    window.location.href = `/admin/mahasiswa/export?${params.toString()}`;
};

const activeFilterChips = computed(() => {
    const chips = [];
    if (props.filters.prodi && props.filters.prodi !== 'all') {
        const prod = props.prodi.find(p => String(p.id) === String(props.filters.prodi));
        if (prod) chips.push({ key: 'prodi', label: 'Prodi', valueLabel: prod.nama_prodi });
    }
    if (props.filters.angkatan && props.filters.angkatan !== 'all') {
        chips.push({ key: 'angkatan', label: 'Angkatan', valueLabel: String(props.filters.angkatan) });
    }
    if (props.filters.status && props.filters.status !== 'all') {
        chips.push({ key: 'status', label: 'Status', valueLabel: props.filters.status });
    }
    if (props.filters.jenis_daftar && props.filters.jenis_daftar !== 'all') {
        const found = (props.jenisDaftarList || []).find(j => j.value === props.filters.jenis_daftar);
        chips.push({ key: 'jenis_daftar', label: 'Perkuliahan', valueLabel: found?.label || props.filters.jenis_daftar });
    }
    return chips;
});

import { useConfirmDelete } from '@/composables/useConfirmDelete';
const { confirmDelete } = useConfirmDelete();

const deleteMahasiswa = (row: Mahasiswa) => {
    confirmDelete({
        url: `/admin/mahasiswa/${row.id}`,
        entityName: 'Mahasiswa',
        text: `Apakah Anda yakin ingin menghapus data mahasiswa ${row.nama}? Data akan dihapus permanen.`,
        isRestricted: row.krs_count || row.nilai_count || row.surat_pengajuan_count,
        restrictedMessage: `Mahasiswa ${row.nama} memiliki ${row.krs_count || 0} KRS, ${row.nilai_count || 0} Nilai, dan ${row.surat_pengajuan_count || 0} Riwayat Surat. Data tidak dapat dihapus karena berelasi dengan riwayat akademiknya.`
    });
};
</script>

<template>
    <Head title="Data Mahasiswa" />

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Data Mahasiswa</h1>
                    <p class="text-muted-foreground">Kelola data induk mahasiswa</p>
                </div>
            </div>

            <SmartTable
                :data="mahasiswa"
                :columns="columns"
                :search="filters.search"
                :filters="{ prodi: filters.prodi, status: filters.status, angkatan: filters.angkatan, jenis_daftar: filters.jenis_daftar }"
                :active-filters="activeFilterChips"
                :sort-field="filters.sort_field"
                :sort-direction="filters.sort_direction"
                title="Data Mahasiswa"
            >
                <template #actions>
                    <Link href="/admin/mahasiswa/create" class="mr-2">
                        <Button>
                            <Plus class="w-4 h-4 mr-2" />
                            Tambah Mahasiswa
                        </Button>
                    </Link>
                    <Button variant="outline" @click="handleExport">
                        <FileDown class="w-4 h-4 mr-2" />
                        Export Excel
                    </Button>
                </template>

                <template #filters>
                    <div class="flex flex-col gap-4 w-full">
                        <!-- Prodi Filter -->
                        <div class="space-y-2">
                            <Label>Pilih Program Studi</Label>
                            <ComboboxFilter
                                v-model="selectedProdi"
                                :options="prodiOptions"
                                placeholder="Semua Prodi"
                                searchPlaceholder="Cari Prodi..."
                                widthClass="w-full h-10"
                                @update:modelValue="updateFilter"
                            />
                        </div>
                        
                        <!-- Angkatan Filter -->
                        <div class="space-y-2">
                            <Label>Pilih Angkatan</Label>
                            <ComboboxFilter
                                v-model="selectedAngkatan"
                                :options="angkatanOptions"
                                placeholder="Semua Angkatan"
                                searchPlaceholder="Cari Angkatan..."
                                widthClass="w-full h-10"
                                @update:modelValue="updateFilter"
                            />
                        </div>
                        
                         <!-- Status Filter -->
                        <div class="space-y-2">
                            <Label>Pilih Status Mahasiswa</Label>
                            <ComboboxFilter
                                v-model="selectedStatus"
                                :options="statusOptions"
                                placeholder="Semua Status"
                                searchPlaceholder="Cari Status..."
                                widthClass="w-full h-10"
                                @update:modelValue="updateFilter"
                            />
                        </div>

                        <!-- Jenis Perkuliahan Filter -->
                        <div class="space-y-2">
                            <Label>Jenis Perkuliahan</Label>
                            <ComboboxFilter
                                v-model="selectedJenisDaftar"
                                :options="jenisDaftarOptions"
                                placeholder="Semua Jenis Perkuliahan"
                                searchPlaceholder="Cari Reguler / RPL..."
                                widthClass="w-full h-10"
                                @update:modelValue="updateFilter"
                            />
                        </div>
                    </div>
                </template>

                <template #cell-jenis_perkuliahan="{ row }">
                    <div v-if="row.jenis_perkuliahan" class="flex flex-col items-center gap-0.5">
                        <span
                            :class="[
                                'px-2 py-0.5 rounded-full text-xs font-semibold border whitespace-nowrap',
                                row.jenis_perkuliahan.toLowerCase().includes('rpl')
                                    ? 'bg-purple-50 text-purple-700 border-purple-200'
                                    : row.jenis_perkuliahan === 'Reguler'
                                      ? 'bg-sky-50 text-sky-700 border-sky-200'
                                      : 'bg-amber-50 text-amber-700 border-amber-200',
                            ]"
                        >
                            {{ row.jenis_perkuliahan }}
                        </span>
                        <span v-if="row.sks_diakui > 0" class="text-[11px] text-slate-500">
                            {{ row.sks_diakui }} SKS diakui
                        </span>
                    </div>
                    <span v-else class="text-xs text-slate-400">-</span>
                </template>

                <template #cell-status="{ value }">
                    <span 
                        :class="getStatusBadge(value)" 
                        class="px-2 py-0.5 rounded-full text-xs font-bold border"
                    >
                        {{ value }}
                    </span>
                </template>

                <template #cell-aksi="{ row }">
                     <div class="flex items-center justify-end gap-1">
                        <Link :href="`/admin/mahasiswa/${row.id}`">
                             <Button
                                variant="ghost"
                                size="icon"
                                class="text-slate-500 hover:text-blue-600 hover:bg-slate-50 h-8 w-8"
                                title="Detail"
                            >
                                <Eye class="w-4 h-4" />
                            </Button>
                        </Link>
                        <Link :href="`/admin/mahasiswa/${row.id}/edit`">
                             <Button
                                variant="ghost"
                                size="icon"
                                class="text-slate-500 hover:text-orange-600 hover:bg-slate-50 h-8 w-8"
                                title="Edit"
                            >
                                <Pencil class="w-4 h-4" />
                            </Button>
                        </Link>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="text-slate-500 hover:text-red-600 hover:bg-slate-50 h-8 w-8"
                            title="Hapus"
                            @click="deleteMahasiswa(row)"
                        >
                            <Trash2 class="w-4 h-4" />
                        </Button>
                     </div>
                </template>
            </SmartTable>
    </div>
</template>
