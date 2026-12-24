<script setup lang="ts">
import { useBreadcrumbs } from '@/composables/useBreadcrumbs';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import axios from 'axios';
import { watchDebounced } from '@vueuse/core';
import SmartTable from '@/components/ui/datatable/SmartTable.vue';
import { DataTable, TableHeader, TableRow, TableCell } from '@/components/ui/datatable';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import {
    CheckCircle2,
    XCircle,
    Download,
    Check,
    X,
    FileText,
    Loader2,
    Plus,
    Pencil,
    ChevronsUpDown,
    GraduationCap,
    Search,
} from 'lucide-vue-next';
import { useStatusBadge } from '@/composables/useStatusBadge';
import { toast } from 'vue-sonner';
import { cn } from '@/lib/utils';
import YudisiumDataFormFields, {
    type TahunAkademikOption,
    type YudisiumFormState,
} from '@/components/yudisium/YudisiumDataFormFields.vue';
import type {
    YudisiumDosenOption,
    YudisiumDosenRow,
} from '@/components/yudisium/YudisiumDosenListInput.vue';

defineOptions({ layout: AppLayout });
const { setBreadcrumbs } = useBreadcrumbs();
const { getBadgeClass } = useStatusBadge();

setBreadcrumbs([
    { title: 'Dashboard', href: '/admin' },
    { title: 'Surat & Dokumen', href: '#' },
    { title: 'Checklist Yudisium', href: '/admin/yudisium/submissions' },
]);

const props = defineProps<{
    mahasiswa: any;
    filters: Record<string, any>;
    tahunAkademikList: TahunAkademikOption[];
    prodiList: Record<string, string>;
    dosenList: YudisiumDosenOption[];
    jenisTugasAkhirOptions: string[];
}>();

const columns = [
    { key: 'mahasiswa', label: 'Mahasiswa', sortable: false },
    { key: 'periode', label: 'Periode', sortable: false },
    { key: 'tugas_akhir', label: 'Tugas Akhir & Data', sortable: false },
    { key: 'progress', label: 'Progress Berkas', sortable: false },
    { key: 'status_keseluruhan', label: 'Status Akhir', sortable: false },
    { key: 'last_updated', label: 'Update Terakhir', sortable: false },
    { key: 'aksi', label: 'Aksi', align: 'center' as const },
];

const applyFilter = (key: string, value: string | null) => {
    const nextFilters = {
        ...props.filters,
        [key]: value === 'all' || !value ? undefined : value,
    };
    router.get('/admin/yudisium/submissions', nextFilters, {
        preserveState: true,
        preserveScroll: true,
    });
};

// Helper: normalize Laravel 422 errors into Record<string, string>
const flattenErrors = (raw: Record<string, string[]> | undefined): Record<string, string> => {
    if (!raw) return {};
    const out: Record<string, string> = {};
    Object.entries(raw).forEach(([key, msgs]) => {
        if (Array.isArray(msgs) && msgs.length > 0) {
            out[key] = msgs[0];
        }
    });
    return out;
};

const defaultPeriodeId = computed(() => {
    const active = props.tahunAkademikList.find((t) => t.is_active);
    return active?.id ?? props.tahunAkademikList[0]?.id ?? null;
});

const emptyDosenRow = (): YudisiumDosenRow => ({
    tipe: 'internal',
    dosen_id: null,
    nama_eksternal: '',
    gelar_eksternal: '',
});

const createBlankFormState = (jenisTa = 'Skripsi'): YudisiumFormState => ({
    tahun_akademik_id: defaultPeriodeId.value,
    jenis_tugas_akhir: jenisTa,
    judul_id: '',
    judul_en: '',
    pembimbing: [emptyDosenRow()],
    penguji: [emptyDosenRow()],
});

// ─────────────────────────────────────────────
// Create Yudisium Data Modal (Admin Input)
// ─────────────────────────────────────────────
interface MahasiswaSearchItem {
    id: number;
    nim: string;
    nama: string;
    prodi: string | null;
    jenjang: string | null;
    default_jenis_ta: string;
}

const isCreateModalOpen = ref(false);
const mhsPopoverOpen = ref(false);
const mhsSearchQuery = ref('');
const mhsSearchResults = ref<MahasiswaSearchItem[]>([]);
const isSearchingMhs = ref(false);
const selectedMahasiswa = ref<MahasiswaSearchItem | null>(null);
const createFormState = ref<YudisiumFormState>(createBlankFormState());
const createFormErrors = ref<Record<string, string>>({});
const isSubmittingCreate = ref(false);

const fetchMahasiswaOptions = async (query: string) => {
    isSearchingMhs.value = true;
    try {
        const res = await axios.get('/admin/yudisium/submissions/search-mahasiswa', {
            params: { q: query },
        });
        mhsSearchResults.value = res.data.data || [];
    } catch (e) {
        console.error('Gagal mencari mahasiswa', e);
    } finally {
        isSearchingMhs.value = false;
    }
};

watchDebounced(
    mhsSearchQuery,
    (q) => {
        if (isCreateModalOpen.value) {
            fetchMahasiswaOptions(q);
        }
    },
    { debounce: 300 }
);

const openCreateModal = (preselectedMhs?: { id: number; nim: string; nama: string; prodi: string | null; jenjang: string | null; default_jenis_ta: string }) => {
    createFormErrors.value = {};
    if (preselectedMhs) {
        selectedMahasiswa.value = preselectedMhs;
        createFormState.value = createBlankFormState(preselectedMhs.default_jenis_ta || 'Skripsi');
    } else {
        selectedMahasiswa.value = null;
        createFormState.value = createBlankFormState();
        mhsSearchQuery.value = '';
        fetchMahasiswaOptions('');
    }
    isCreateModalOpen.value = true;
};

const closeCreateModal = () => {
    isCreateModalOpen.value = false;
    selectedMahasiswa.value = null;
    createFormErrors.value = {};
};

const onSelectMahasiswa = (m: MahasiswaSearchItem) => {
    selectedMahasiswa.value = m;
    createFormState.value.jenis_tugas_akhir = m.default_jenis_ta || 'Skripsi';
    mhsPopoverOpen.value = false;
};

const submitCreateData = async () => {
    createFormErrors.value = {};
    if (!selectedMahasiswa.value) {
        createFormErrors.value.mahasiswa_id = 'Mahasiswa wajib dipilih.';
        return;
    }

    isSubmittingCreate.value = true;
    try {
        await axios.post('/admin/yudisium/submissions', {
            mahasiswa_id: selectedMahasiswa.value.id,
            ...createFormState.value,
        });
        toast.success('Data yudisium mahasiswa berhasil disimpan.');
        const createdForMhsId = selectedMahasiswa.value.id;
        closeCreateModal();
        router.reload({ only: ['mahasiswa'] });
        if (isReviewModalOpen.value && reviewData.value?.mahasiswa?.id === createdForMhsId) {
            openReview(createdForMhsId);
        }
    } catch (e: any) {
        if (e.response?.status === 422) {
            createFormErrors.value = flattenErrors(e.response.data.errors);
            toast.error('Periksa kembali isian formulir.');
        } else {
            toast.error('Terjadi kesalahan saat menyimpan data yudisium.');
        }
    } finally {
        isSubmittingCreate.value = false;
    }
};

// ─────────────────────────────────────────────
// Review Modal (Data Yudisium + Checklist)
// ─────────────────────────────────────────────
const isReviewModalOpen = ref(false);
const isLoadingReview = ref(false);
const reviewData = ref<any>(null);
const isEditingYudisium = ref(false);
const editFormState = ref<YudisiumFormState>(createBlankFormState());
const editFormErrors = ref<Record<string, string>>({});
const isSavingEditYudisium = ref(false);

const openReview = async (mahasiswaId: number) => {
    isLoadingReview.value = true;
    isReviewModalOpen.value = true;
    isEditingYudisium.value = false;
    editFormErrors.value = {};
    reviewData.value = null;

    try {
        const response = await axios.get(`/admin/yudisium/submissions/${mahasiswaId}`, {
            params: {
                tahun_akademik_id: props.filters.tahun_akademik_id,
            },
        });
        reviewData.value = response.data;
    } catch (e) {
        console.error('Gagal memuat detail mahasiswa', e);
        toast.error('Gagal memuat detail pengajuan yudisium.');
    } finally {
        isLoadingReview.value = false;
    }
};

const closeReviewModal = () => {
    isReviewModalOpen.value = false;
    isEditingYudisium.value = false;
    reviewData.value = null;
    router.reload({ only: ['mahasiswa'] });
};

const startEditYudisium = () => {
    const y = reviewData.value?.yudisium;
    if (!y) return;
    editFormErrors.value = {};
    editFormState.value = {
        tahun_akademik_id: y.tahun_akademik_id,
        jenis_tugas_akhir: y.jenis_tugas_akhir,
        judul_id: y.judul_id,
        judul_en: y.judul_en,
        pembimbing: (y.pembimbing || []).map((d: any) => ({
            tipe: d.tipe,
            dosen_id: d.dosen_id,
            nama_eksternal: d.nama_eksternal || '',
            gelar_eksternal: d.gelar_eksternal || '',
        })),
        penguji: (y.penguji || []).map((d: any) => ({
            tipe: d.tipe,
            dosen_id: d.dosen_id,
            nama_eksternal: d.nama_eksternal || '',
            gelar_eksternal: d.gelar_eksternal || '',
        })),
    };
    isEditingYudisium.value = true;
};

const submitEditYudisium = async () => {
    const y = reviewData.value?.yudisium;
    if (!y) return;
    editFormErrors.value = {};
    isSavingEditYudisium.value = true;
    try {
        await axios.put(`/admin/yudisium/submissions/${y.id}/data`, editFormState.value);
        toast.success('Data yudisium berhasil diperbarui.');
        isEditingYudisium.value = false;
        openReview(reviewData.value.mahasiswa.id);
    } catch (e: any) {
        if (e.response?.status === 422) {
            editFormErrors.value = flattenErrors(e.response.data.errors);
            toast.error('Periksa kembali isian formulir.');
        } else {
            toast.error('Gagal memperbarui data yudisium.');
        }
    } finally {
        isSavingEditYudisium.value = false;
    }
};

const openCreateFromReview = () => {
    const m = reviewData.value?.mahasiswa;
    if (!m) return;
    const jenjang = String(m.jenjang || '').toUpperCase();
    const defaultTa = jenjang === 'D3' ? 'KTI' : jenjang === 'PROFESI' ? 'KIAN' : 'Skripsi';
    openCreateModal({
        id: m.id,
        nim: m.nim,
        nama: m.nama,
        prodi: m.prodi,
        jenjang: m.jenjang,
        default_jenis_ta: defaultTa,
    });
};

// Approve / Reject Yudisium Data
const isProcessingYudisiumAction = ref(false);
const rejectYudisiumModalOpen = ref(false);
const rejectYudisiumForm = useForm({ catatan: '' });

const approveYudisiumData = async () => {
    const y = reviewData.value?.yudisium;
    if (!y) return;
    isProcessingYudisiumAction.value = true;
    try {
        await axios.post(`/admin/yudisium/submissions/${y.id}/data/approve`);
        toast.success('Data yudisium berhasil disetujui.');
        openReview(reviewData.value.mahasiswa.id);
    } catch {
        toast.error('Gagal menyetujui data yudisium.');
    } finally {
        isProcessingYudisiumAction.value = false;
    }
};

const openRejectYudisiumModal = () => {
    rejectYudisiumForm.catatan = '';
    rejectYudisiumForm.clearErrors();
    rejectYudisiumModalOpen.value = true;
};

const submitRejectYudisiumData = async () => {
    const y = reviewData.value?.yudisium;
    if (!y) return;
    rejectYudisiumForm.clearErrors();
    if (!rejectYudisiumForm.catatan.trim()) {
        rejectYudisiumForm.setError('catatan', 'Alasan penolakan wajib diisi.');
        return;
    }
    isProcessingYudisiumAction.value = true;
    try {
        await axios.post(`/admin/yudisium/submissions/${y.id}/data/reject`, {
            catatan: rejectYudisiumForm.catatan,
        });
        toast.success('Data yudisium ditolak.');
        rejectYudisiumModalOpen.value = false;
        openReview(reviewData.value.mahasiswa.id);
    } catch (e: any) {
        if (e.response?.status === 422 && e.response.data.errors?.catatan) {
            rejectYudisiumForm.setError('catatan', e.response.data.errors.catatan[0]);
        } else {
            toast.error('Gagal menolak data yudisium.');
        }
    } finally {
        isProcessingYudisiumAction.value = false;
    }
};

// Checklist Item Approve / Reject Modals
const approveModalOpen = ref(false);
const rejectModalOpen = ref(false);
const selectedChecklist = ref<any>(null);

const rejectForm = useForm({
    catatan: '',
});

const openApproveModal = (req: any) => {
    selectedChecklist.value = req;
    approveModalOpen.value = true;
};

const openRejectModal = (req: any) => {
    selectedChecklist.value = req;
    rejectForm.catatan = '';
    rejectForm.clearErrors();
    rejectModalOpen.value = true;
};

const closeActionModals = () => {
    approveModalOpen.value = false;
    rejectModalOpen.value = false;
    selectedChecklist.value = null;
    rejectForm.reset();
};

const isApproving = ref(false);
const isRejecting = ref(false);

const submitApprove = async () => {
    if (!selectedChecklist.value || !selectedChecklist.value.checklist_id) {
        toast.error('Data syarat tidak valid atau belum diunggah oleh mahasiswa.');
        return;
    }

    isApproving.value = true;
    try {
        await axios.post(`/admin/yudisium/submissions/${selectedChecklist.value.checklist_id}/approve`);
        toast.success('Syarat berhasil disetujui.');
        closeActionModals();
        openReview(reviewData.value.mahasiswa.id);
    } catch (e: any) {
        const msg = e.response?.data?.message || 'Terjadi kesalahan saat menyetujui syarat.';
        toast.error(msg);
    } finally {
        isApproving.value = false;
    }
};

const submitReject = async () => {
    if (!selectedChecklist.value || !selectedChecklist.value.checklist_id) {
        toast.error('Data syarat tidak valid atau belum diunggah oleh mahasiswa.');
        return;
    }

    rejectForm.clearErrors();
    if (!rejectForm.catatan) {
        rejectForm.setError('catatan', 'Alasan penolakan wajib diisi');
        return;
    }

    isRejecting.value = true;
    try {
        await axios.post(`/admin/yudisium/submissions/${selectedChecklist.value.checklist_id}/reject`, {
            catatan: rejectForm.catatan,
        });
        toast.success('Syarat ditolak.');
        closeActionModals();
        openReview(reviewData.value.mahasiswa.id);
    } catch (e: any) {
        if (e.response && e.response.status === 422) {
            const errors = e.response.data.errors;
            if (errors?.catatan) rejectForm.setError('catatan', errors.catatan[0]);
        } else {
            toast.error('Terjadi kesalahan saat menolak syarat.');
        }
    } finally {
        isRejecting.value = false;
    }
};
</script>

<template>
    <Head title="Checklist Yudisium" />

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold">Checklist &amp; Data Yudisium</h1>
                <p class="text-muted-foreground">Daftar mahasiswa peserta yudisium, judul tugas akhir, pembimbing, penguji, dan validasi berkas</p>
            </div>
        </div>

        <SmartTable
            :data="mahasiswa"
            :columns="columns"
            :search="filters.search"
            :filters="{
                tahun_akademik_id: filters.tahun_akademik_id,
                program_studi_id: filters.program_studi_id,
                status: filters.status,
            }"
            :sort-field="filters.sort_field"
            :sort-direction="filters.sort_direction"
            title="Daftar Pengajuan"
        >
            <template #actions>
                <Button @click="() => openCreateModal()" class="bg-primary text-primary-foreground hover:bg-primary/90">
                    <Plus class="w-4 h-4 mr-2" />
                    Input Data Yudisium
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
                                <SelectItem value="all">Semua Periode</SelectItem>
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
                                <SelectItem value="all">Semua Program Studi</SelectItem>
                                <SelectItem v-for="(nama, id) in prodiList" :key="id" :value="String(id)">
                                    {{ nama }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-semibold text-slate-700">Status Data Tugas Akhir</label>
                        <Select
                            :model-value="filters.status || 'all'"
                            @update:model-value="(v) => applyFilter('status', v ? String(v) : null)"
                        >
                            <SelectTrigger class="w-full bg-white border-slate-200">
                                <SelectValue placeholder="Semua Status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">Semua Status</SelectItem>
                                <SelectItem value="pending">Menunggu Validasi</SelectItem>
                                <SelectItem value="approved">Disetujui</SelectItem>
                                <SelectItem value="rejected">Ditolak</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>
            </template>

            <template #cell-mahasiswa="{ row }">
                <div class="flex flex-col py-1">
                    <div class="font-semibold text-sm text-slate-900 mb-0.5">{{ row.nama }}</div>
                    <div class="flex items-center gap-2 text-xs text-slate-500 flex-wrap">
                        <span class="font-mono bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200 text-slate-600">{{ row.nim }}</span>
                        <span class="text-slate-300">•</span>
                        <span class="text-slate-500">{{ row.prodi }}</span>
                        <span
                            v-if="row.jenis_perkuliahan"
                            :class="[
                                'px-1.5 py-0.5 rounded text-[10px] font-semibold border',
                                row.jenis_perkuliahan.toLowerCase().includes('rpl')
                                    ? 'bg-purple-50 text-purple-700 border-purple-200'
                                    : row.jenis_perkuliahan === 'Reguler'
                                      ? 'bg-sky-50 text-sky-700 border-sky-200'
                                      : 'bg-amber-50 text-amber-700 border-amber-200',
                            ]"
                        >
                            {{ row.jenis_perkuliahan }}
                        </span>
                    </div>
                </div>
            </template>

            <template #cell-periode="{ row }">
                <span v-if="row.periode" class="text-xs font-medium px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 whitespace-nowrap">
                    {{ row.periode }}
                </span>
                <span v-else class="text-xs text-slate-400 italic">-</span>
            </template>

            <template #cell-tugas_akhir="{ row }">
                <div v-if="row.jenis_tugas_akhir" class="flex flex-col gap-1 max-w-xs py-1">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="text-[10px] font-bold uppercase px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">
                            {{ row.jenis_tugas_akhir }}
                        </span>
                        <span
                            :class="getBadgeClass(row.data_status_badge)"
                            class="text-[10px] font-bold uppercase px-1.5 py-0.5 rounded border"
                        >
                            {{ row.data_status_label }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-700 line-clamp-2" :title="row.judul_id">{{ row.judul_id }}</p>
                </div>
                <span v-else class="text-xs text-slate-400 italic">Belum diisi</span>
            </template>

            <template #cell-progress="{ row }">
                <div class="flex flex-col gap-1 w-full max-w-44 py-1">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-500">{{ row.approved_count }} / {{ row.total_requirements }} Disetujui</span>
                        <span class="font-bold" :class="row.progress === 100 ? 'text-emerald-600' : 'text-blue-600'">{{ row.progress }}%</span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                        <div
                            class="h-1.5 rounded-full transition-all"
                            :class="row.progress === 100 ? 'bg-emerald-500' : 'bg-blue-500'"
                            :style="{ width: `${row.progress}%` }"
                        ></div>
                    </div>
                </div>
            </template>

            <template #cell-status_keseluruhan="{ row }">
                <span
                    :class="[
                        'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide border shadow-sm whitespace-nowrap',
                        row.status_keseluruhan === 'Memenuhi Syarat'
                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                            : row.status_keseluruhan === 'Ada Syarat Ditolak'
                              ? 'bg-red-50 text-red-700 border-red-200'
                              : 'bg-amber-50 text-amber-700 border-amber-200',
                    ]"
                >
                    {{ row.status_keseluruhan }}
                </span>
            </template>

            <template #cell-last_updated="{ row }">
                <span class="text-sm text-slate-600 whitespace-nowrap">{{ row.last_updated || '-' }}</span>
            </template>

            <template #cell-aksi="{ row }">
                <div class="flex justify-center">
                    <Button variant="outline" size="sm" class="text-blue-600 border-blue-200 hover:bg-blue-50" @click="openReview(row.id)">
                        Review
                    </Button>
                </div>
            </template>
        </SmartTable>
    </div>

    <!-- Modal Input Data Yudisium (Admin) -->
    <div v-if="isCreateModalOpen" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden border border-slate-200">
            <div class="p-5 border-b flex items-center justify-between bg-slate-50 shrink-0">
                <div class="flex items-center gap-2.5">
                    <GraduationCap class="w-5 h-5 text-blue-600" />
                    <h2 class="text-lg font-bold text-slate-900">Input Data Yudisium Mahasiswa</h2>
                </div>
                <button @click="closeCreateModal" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg">
                    <X class="w-5 h-5" />
                </button>
            </div>

            <form @submit.prevent="submitCreateData" class="p-6 space-y-5 overflow-y-auto">
                <div class="space-y-1.5">
                    <label class="block text-sm font-semibold text-slate-800">
                        Mahasiswa <span class="text-red-500">*</span>
                    </label>
                    <Popover v-model:open="mhsPopoverOpen">
                        <PopoverTrigger as-child>
                            <Button
                                type="button"
                                variant="outline"
                                role="combobox"
                                :aria-expanded="mhsPopoverOpen"
                                class="w-full justify-between font-normal bg-white border-slate-200"
                            >
                                <span :class="selectedMahasiswa ? 'text-slate-900 truncate' : 'text-slate-400 truncate'">
                                    {{
                                        selectedMahasiswa
                                            ? `${selectedMahasiswa.nim} - ${selectedMahasiswa.nama}${selectedMahasiswa.prodi ? ' (' + selectedMahasiswa.prodi + ')' : ''}`
                                            : 'Cari NIM atau nama mahasiswa...'
                                    }}
                                </span>
                                <ChevronsUpDown class="ml-2 h-4 w-4 shrink-0 opacity-50" />
                            </Button>
                        </PopoverTrigger>
                        <PopoverContent class="w-[--reka-popover-trigger-width] p-0 z-70" align="start">
                            <div class="flex flex-col">
                                <div class="flex items-center gap-2 border-b px-3 h-10">
                                    <Search class="w-4 h-4 text-slate-400 shrink-0" />
                                    <input
                                        v-model="mhsSearchQuery"
                                        type="text"
                                        placeholder="Ketik NIM atau nama mahasiswa..."
                                        class="w-full text-sm bg-transparent outline-none placeholder:text-slate-400"
                                    />
                                </div>
                                <div v-if="isSearchingMhs" class="py-6 text-center text-xs text-slate-500">
                                    Mencari mahasiswa...
                                </div>
                                <div v-else-if="mhsSearchResults.length === 0" class="py-6 text-center text-xs text-slate-500">
                                    Mahasiswa tidak ditemukan.
                                </div>
                                <div v-else class="max-h-60 overflow-y-auto p-1">
                                    <button
                                        v-for="m in mhsSearchResults"
                                        :key="m.id"
                                        type="button"
                                        @click="onSelectMahasiswa(m)"
                                        class="w-full text-left flex items-center gap-2 px-2.5 py-2 rounded-md text-sm hover:bg-slate-100 transition"
                                    >
                                        <Check
                                            :class="
                                                cn(
                                                    'h-4 w-4 shrink-0',
                                                    selectedMahasiswa?.id === m.id ? 'opacity-100 text-blue-600' : 'opacity-0'
                                                )
                                            "
                                        />
                                        <div class="flex flex-col min-w-0">
                                            <span class="font-medium text-slate-900 truncate">{{ m.nama }}</span>
                                            <span class="text-xs text-slate-500 font-mono truncate">
                                                {{ m.nim }}{{ m.prodi ? ` • ${m.prodi}` : '' }}
                                            </span>
                                        </div>
                                    </button>
                                </div>
                            </div>
                        </PopoverContent>
                    </Popover>
                    <p v-if="createFormErrors.mahasiswa_id" class="text-xs text-red-600">{{ createFormErrors.mahasiswa_id }}</p>
                </div>

                <YudisiumDataFormFields
                    v-model:tahun-akademik-id="createFormState.tahun_akademik_id"
                    v-model:jenis-tugas-akhir="createFormState.jenis_tugas_akhir"
                    v-model:judul-id="createFormState.judul_id"
                    v-model:judul-en="createFormState.judul_en"
                    v-model:pembimbing="createFormState.pembimbing"
                    v-model:penguji="createFormState.penguji"
                    :tahun-akademik-list="tahunAkademikList"
                    :dosen-list="dosenList"
                    :jenis-tugas-akhir-options="jenisTugasAkhirOptions"
                    :errors="createFormErrors"
                />

                <div class="flex justify-end gap-2 pt-4 border-t">
                    <Button type="button" variant="outline" @click="closeCreateModal" :disabled="isSubmittingCreate">
                        Batal
                    </Button>
                    <Button type="submit" :disabled="isSubmittingCreate" class="bg-blue-600 hover:bg-blue-700 text-white">
                        <Loader2 v-if="isSubmittingCreate" class="w-4 h-4 mr-2 animate-spin" />
                        Simpan Data Yudisium
                    </Button>
                </div>
            </form>
        </div>
    </div>

    <!-- Review Modal -->
    <div v-if="isReviewModalOpen" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-40 p-4 md:p-8">
        <div class="bg-slate-50 rounded-2xl shadow-2xl w-full max-w-5xl max-h-full overflow-hidden flex flex-col border border-slate-200">
            <!-- Modal Header -->
            <div class="p-4 md:p-6 bg-white border-b flex items-center justify-between shrink-0">
                <div class="flex flex-col">
                    <h2 class="text-xl font-bold text-slate-900">Review Data &amp; Syarat Yudisium</h2>
                    <p class="text-sm text-slate-500" v-if="reviewData">
                        Mahasiswa: <span class="font-semibold text-slate-700">{{ reviewData.mahasiswa.nama }}</span>
                    </p>
                </div>
                <button @click="closeReviewModal" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition">
                    <X class="w-6 h-6" />
                </button>
            </div>

            <!-- Modal Body -->
            <div class="flex-1 overflow-y-auto p-4 md:p-6">
                <div v-if="isLoadingReview" class="flex flex-col items-center justify-center py-20 text-slate-500">
                    <Loader2 class="w-10 h-10 animate-spin text-blue-500 mb-4" />
                    <p class="font-medium">Memuat detail pengajuan...</p>
                </div>

                <div v-else-if="reviewData" class="space-y-6">
                    <!-- Ringkasan Mahasiswa -->
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 p-5 bg-white rounded-xl border border-slate-200 shadow-sm">
                        <div>
                            <h2 class="font-bold text-lg text-slate-900 mb-1">{{ reviewData.mahasiswa.nama }}</h2>
                            <div class="flex items-center gap-2 text-sm text-slate-500 flex-wrap">
                                <span class="font-mono bg-slate-100 px-2 py-0.5 rounded border border-slate-200 text-slate-700">{{ reviewData.mahasiswa.nim }}</span>
                                <span class="text-slate-300">•</span>
                                <span>{{ reviewData.mahasiswa.prodi }}</span>
                                <span
                                    v-if="reviewData.mahasiswa.jenis_perkuliahan"
                                    :class="[
                                        'px-2 py-0.5 rounded-full text-xs font-semibold border',
                                        reviewData.mahasiswa.jenis_perkuliahan.toLowerCase().includes('rpl')
                                            ? 'bg-purple-50 text-purple-700 border-purple-200'
                                            : reviewData.mahasiswa.jenis_perkuliahan === 'Reguler'
                                              ? 'bg-sky-50 text-sky-700 border-sky-200'
                                              : 'bg-amber-50 text-amber-700 border-amber-200',
                                    ]"
                                >
                                    {{ reviewData.mahasiswa.jenis_perkuliahan }}
                                    <template v-if="reviewData.mahasiswa.sks_diakui > 0"> ({{ reviewData.mahasiswa.sks_diakui }} SKS Diakui)</template>
                                </span>
                            </div>
                        </div>

                        <div class="text-left md:text-right flex flex-col md:items-end min-w-50">
                            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wider mb-2">Status Keseluruhan</p>
                            <span
                                :class="[
                                    'px-3 py-1 text-sm font-semibold rounded-full border shadow-sm',
                                    reviewData.mahasiswa.overallStatus === 'Memenuhi Syarat'
                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                        : reviewData.mahasiswa.overallStatus === 'Ada Syarat Ditolak'
                                          ? 'bg-red-50 text-red-700 border-red-200'
                                          : 'bg-amber-50 text-amber-700 border-amber-200',
                                ]"
                            >
                                {{ reviewData.mahasiswa.overallStatus }}
                            </span>
                        </div>
                    </div>

                    <!-- Section 1: Data Yudisium & Tugas Akhir -->
                    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b pb-3">
                            <div class="flex items-center gap-2">
                                <GraduationCap class="w-5 h-5 text-blue-600" />
                                <h3 class="font-bold text-slate-900">Data Yudisium &amp; Tugas Akhir</h3>
                                <span
                                    v-if="reviewData.yudisium"
                                    :class="getBadgeClass(reviewData.yudisium.status_badge)"
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border"
                                >
                                    {{ reviewData.yudisium.status_label }}
                                </span>
                            </div>

                            <div v-if="reviewData.yudisium && !isEditingYudisium" class="flex flex-wrap gap-2">
                                <Button variant="outline" size="sm" @click="startEditYudisium" class="h-8 text-xs">
                                    <Pencil class="w-3.5 h-3.5 mr-1" /> Edit Data
                                </Button>
                                <Button
                                    v-if="reviewData.yudisium.status !== 'approved'"
                                    variant="outline"
                                    size="sm"
                                    @click="approveYudisiumData"
                                    :disabled="isProcessingYudisiumAction"
                                    class="h-8 text-xs text-emerald-600 border-emerald-200 hover:bg-emerald-50"
                                >
                                    <Check class="w-3.5 h-3.5 mr-1" /> Setujui Data
                                </Button>
                                <Button
                                    v-if="reviewData.yudisium.status !== 'rejected'"
                                    variant="outline"
                                    size="sm"
                                    @click="openRejectYudisiumModal"
                                    :disabled="isProcessingYudisiumAction"
                                    class="h-8 text-xs text-red-600 border-red-200 hover:bg-red-50"
                                >
                                    <X class="w-3.5 h-3.5 mr-1" /> Tolak Data
                                </Button>
                            </div>
                        </div>

                        <!-- Belum diisi -->
                        <div v-if="!reviewData.yudisium" class="p-4 rounded-xl bg-slate-50 border border-dashed flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <p class="text-sm text-slate-600">Mahasiswa belum mengisi data periode akademik, judul tugas akhir, pembimbing, dan penguji.</p>
                            <Button size="sm" variant="outline" @click="openCreateFromReview" class="shrink-0">
                                <Plus class="w-4 h-4 mr-1" /> Input Data Yudisium
                            </Button>
                        </div>

                        <!-- Mode Edit Inline -->
                        <form v-else-if="isEditingYudisium" @submit.prevent="submitEditYudisium" class="space-y-4">
                            <YudisiumDataFormFields
                                v-model:tahun-akademik-id="editFormState.tahun_akademik_id"
                                v-model:jenis-tugas-akhir="editFormState.jenis_tugas_akhir"
                                v-model:judul-id="editFormState.judul_id"
                                v-model:judul-en="editFormState.judul_en"
                                v-model:pembimbing="editFormState.pembimbing"
                                v-model:penguji="editFormState.penguji"
                                :tahun-akademik-list="tahunAkademikList"
                                :dosen-list="dosenList"
                                :jenis-tugas-akhir-options="jenisTugasAkhirOptions"
                                :errors="editFormErrors"
                            />
                            <div class="flex justify-end gap-2 pt-3 border-t">
                                <Button type="button" variant="outline" size="sm" @click="isEditingYudisium = false" :disabled="isSavingEditYudisium">
                                    Batal
                                </Button>
                                <Button type="submit" size="sm" :disabled="isSavingEditYudisium" class="bg-blue-600 hover:bg-blue-700 text-white">
                                    <Loader2 v-if="isSavingEditYudisium" class="w-4 h-4 mr-1.5 animate-spin" />
                                    Simpan Perubahan
                                </Button>
                            </div>
                        </form>

                        <!-- Mode Tampil -->
                        <div v-else class="space-y-4 text-sm">
                            <div
                                v-if="reviewData.yudisium.status === 'rejected' && reviewData.yudisium.catatan"
                                class="p-3 bg-red-50 text-red-700 text-xs rounded-lg border border-red-200 flex gap-2 items-start"
                            >
                                <XCircle class="w-4 h-4 shrink-0 mt-0.5" />
                                <span><strong>Ditolak:</strong> {{ reviewData.yudisium.catatan }}</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <p class="text-xs text-slate-500 font-medium">Periode Akademik Yudisium</p>
                                    <p class="font-semibold text-slate-800 mt-0.5">{{ reviewData.yudisium.periode_label || '-' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-500 font-medium">Jenis Tugas Akhir</p>
                                    <p class="font-semibold text-slate-800 mt-0.5">{{ reviewData.yudisium.jenis_tugas_akhir }}</p>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <div>
                                    <p class="text-xs text-slate-500 font-medium">Judul (Bahasa Indonesia)</p>
                                    <p class="text-slate-800 bg-slate-50 p-3 rounded-lg border border-slate-100 mt-1">{{ reviewData.yudisium.judul_id }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-500 font-medium">Judul (Bahasa Inggris)</p>
                                    <p class="text-slate-800 bg-slate-50 p-3 rounded-lg border border-slate-100 mt-1 italic">{{ reviewData.yudisium.judul_en }}</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                                <div class="space-y-2">
                                    <p class="text-xs font-bold uppercase tracking-wider text-slate-600">Daftar Pembimbing</p>
                                    <ul class="space-y-1.5">
                                        <li
                                            v-for="p in reviewData.yudisium.pembimbing"
                                            :key="p.id"
                                            class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between gap-2"
                                        >
                                            <div class="min-w-0">
                                                <p class="text-[11px] font-bold text-slate-500">Pembimbing {{ p.urutan }}</p>
                                                <p class="text-xs font-semibold text-slate-800 truncate">{{ p.display_name }}</p>
                                                <p v-if="p.nidn" class="text-[10px] font-mono text-slate-400">NIDN: {{ p.nidn }}</p>
                                            </div>
                                            <span
                                                :class="
                                                    p.tipe === 'internal'
                                                        ? 'bg-blue-50 text-blue-700 border-blue-200'
                                                        : 'bg-amber-50 text-amber-700 border-amber-200'
                                                "
                                                class="px-2 py-0.5 text-[10px] font-bold uppercase rounded border shrink-0"
                                            >
                                                {{ p.tipe }}
                                            </span>
                                        </li>
                                    </ul>
                                </div>

                                <div class="space-y-2">
                                    <p class="text-xs font-bold uppercase tracking-wider text-slate-600">Daftar Penguji</p>
                                    <ul class="space-y-1.5">
                                        <li
                                            v-for="u in reviewData.yudisium.penguji"
                                            :key="u.id"
                                            class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between gap-2"
                                        >
                                            <div class="min-w-0">
                                                <p class="text-[11px] font-bold text-slate-500">Penguji {{ u.urutan }}</p>
                                                <p class="text-xs font-semibold text-slate-800 truncate">{{ u.display_name }}</p>
                                                <p v-if="u.nidn" class="text-[10px] font-mono text-slate-400">NIDN: {{ u.nidn }}</p>
                                            </div>
                                            <span
                                                :class="
                                                    u.tipe === 'internal'
                                                        ? 'bg-blue-50 text-blue-700 border-blue-200'
                                                        : 'bg-amber-50 text-amber-700 border-amber-200'
                                                "
                                                class="px-2 py-0.5 text-[10px] font-bold uppercase rounded border shrink-0"
                                            >
                                                {{ u.tipe }}
                                            </span>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <p v-if="reviewData.yudisium.processed_by" class="text-[11px] text-slate-400 pt-1">
                                Diproses: {{ reviewData.yudisium.processed_by }} ({{ reviewData.yudisium.processed_at }})
                            </p>
                        </div>
                    </div>

                    <!-- Progress Bar Berkas -->
                    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-sm font-semibold text-slate-700">
                                Progres Kelengkapan Berkas ({{ reviewData.mahasiswa.approved_count }} dari {{ reviewData.mahasiswa.total_requirements }} Disetujui)
                            </span>
                            <span class="text-sm font-bold" :class="reviewData.mahasiswa.progress === 100 ? 'text-emerald-600' : 'text-blue-600'">
                                {{ reviewData.mahasiswa.progress }}%
                            </span>
                        </div>
                        <div class="w-full bg-slate-100 rounded-full h-3 overflow-hidden">
                            <div
                                class="h-3 rounded-full transition-all duration-1000 ease-out relative"
                                :class="reviewData.mahasiswa.progress === 100 ? 'bg-emerald-500' : 'bg-blue-500'"
                                :style="{ width: `${reviewData.mahasiswa.progress}%` }"
                            >
                                <div
                                    class="absolute inset-0 bg-white/20"
                                    style="background-image: linear-gradient(45deg, rgba(255,255,255,.15) 25%, transparent 25%, transparent 50%, rgba(255,255,255,.15) 50%, rgba(255,255,255,.15) 75%, transparent 75%, transparent); background-size: 1rem 1rem;"
                                ></div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Checklist Syarat Dokumen -->
                    <div class="space-y-4">
                        <DataTable class="border shadow-sm rounded-xl">
                            <thead class="bg-slate-50/80">
                                <tr>
                                    <TableHeader>Nama Syarat</TableHeader>
                                    <TableHeader class="w-30 text-center">Wajib Upload</TableHeader>
                                    <TableHeader class="w-37.5 text-center">Status</TableHeader>
                                    <TableHeader class="w-45 text-center">Dokumen</TableHeader>
                                    <TableHeader class="w-50 text-center">Aksi</TableHeader>
                                </tr>
                            </thead>
                            <tbody>
                                <TableRow v-for="req in reviewData.requirements" :key="req.requirement_id" class="hover:bg-slate-50/50">
                                    <TableCell>
                                        <h3 class="font-bold text-slate-800 text-[13px]">{{ req.nama_syarat }}</h3>
                                        <p v-if="req.deskripsi" class="text-[11px] text-slate-500 mt-1 line-clamp-2" :title="req.deskripsi">{{ req.deskripsi }}</p>
                                        <p v-if="req.allowed_file_types_label" class="text-[10px] text-slate-400 mt-1">
                                            Format: {{ req.allowed_file_types_label }} • Maks. {{ req.max_file_size_label }}
                                        </p>

                                        <div v-if="req.catatan && req.status === 'rejected'" class="mt-2 p-2 bg-red-50 text-red-700 text-[11px] rounded border border-red-100 flex gap-1.5 items-start">
                                            <XCircle class="w-3.5 h-3.5 shrink-0 mt-0.5" />
                                            <span><strong>Ditolak:</strong> {{ req.catatan }}</span>
                                        </div>
                                        <div v-if="req.processed_by" class="mt-1.5 text-[10px] text-slate-400">
                                            Diproses: {{ req.processed_by }} ({{ req.processed_at }})
                                        </div>
                                    </TableCell>

                                    <TableCell class="text-center">
                                        <span v-if="req.is_upload_required" class="text-[10px] font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded border">Ya</span>
                                        <span v-else class="text-[10px] font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded border border-blue-100">Opsional</span>
                                    </TableCell>

                                    <TableCell class="text-center">
                                        <span
                                            :class="getBadgeClass(req.status_badge)"
                                            class="inline-flex items-center justify-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border shadow-sm whitespace-nowrap"
                                        >
                                            {{ req.status_label }}
                                        </span>
                                    </TableCell>

                                    <TableCell class="text-center">
                                        <a
                                            v-if="req.file_url"
                                            :href="req.file_url"
                                            target="_blank"
                                            class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-white hover:bg-slate-50 border text-slate-700 rounded-md text-[11px] font-semibold shadow-sm transition-colors w-full"
                                        >
                                            <Download class="w-3.5 h-3.5 text-blue-600" /> Unduh
                                        </a>
                                        <div v-else class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-slate-50 border border-dashed text-slate-400 rounded-md text-[11px] italic w-full">
                                            -
                                        </div>
                                    </TableCell>

                                    <TableCell class="text-center">
                                        <div v-if="req.status === 'pending'" class="flex items-center gap-1.5 justify-center">
                                            <Button
                                                variant="outline"
                                                class="h-7 px-2.5 text-emerald-600 border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700 text-[11px]"
                                                @click="openApproveModal(req)"
                                            >
                                                <Check class="w-3.5 h-3.5 mr-1" /> Setuju
                                            </Button>
                                            <Button
                                                variant="outline"
                                                class="h-7 px-2.5 text-red-600 border-red-200 hover:bg-red-50 hover:text-red-700 text-[11px]"
                                                @click="openRejectModal(req)"
                                            >
                                                <X class="w-3.5 h-3.5 mr-1" /> Tolak
                                            </Button>
                                        </div>
                                        <div v-else-if="req.status === 'approved'" class="flex items-center justify-center text-emerald-600 gap-1 font-semibold text-[11px]">
                                            <CheckCircle2 class="w-4 h-4" /> Selesai
                                        </div>
                                        <div v-else-if="req.status === 'rejected'" class="flex justify-center">
                                            <Button
                                                variant="outline"
                                                class="h-7 px-2.5 text-emerald-600 border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700 text-[11px]"
                                                @click="openApproveModal(req)"
                                            >
                                                Ubah Setuju
                                            </Button>
                                        </div>
                                        <div v-else class="text-[11px] text-slate-400 italic">
                                            Menunggu
                                        </div>
                                    </TableCell>
                                </TableRow>
                            </tbody>
                        </DataTable>

                        <div v-if="reviewData.requirements.length === 0" class="text-center py-12 bg-slate-50 rounded-xl border border-dashed">
                            <FileText class="w-12 h-12 text-slate-300 mx-auto mb-3" />
                            <h3 class="text-lg font-medium text-slate-900 mb-1">Belum Ada Syarat</h3>
                            <p class="text-slate-500">Master syarat yudisium belum diatur untuk periode/prodi/jenis T.A ini.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="p-4 bg-slate-50 border-t flex justify-end shrink-0 rounded-b-2xl">
                <Button variant="outline" @click="closeReviewModal">Tutup</Button>
            </div>
        </div>
    </div>

    <!-- Reject Yudisium Data Modal -->
    <div v-if="rejectYudisiumModalOpen" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md overflow-hidden border border-slate-100">
            <div class="p-5 border-b flex items-center justify-between bg-red-50/50 text-red-700">
                <div class="flex items-center gap-3">
                    <div class="p-2 bg-red-100 text-red-600 rounded-full">
                        <X class="w-5 h-5" />
                    </div>
                    <h2 class="text-lg font-semibold">Tolak Data Yudisium</h2>
                </div>
                <button @click="rejectYudisiumModalOpen = false" class="text-slate-400 hover:text-slate-600 hover:bg-slate-100 p-1.5 rounded-lg transition">
                    <X class="w-5 h-5" />
                </button>
            </div>
            <form @submit.prevent="submitRejectYudisiumData" class="p-6 space-y-4">
                <p class="text-sm text-slate-600">
                    Anda akan menolak data yudisium &amp; tugas akhir milik <strong>{{ reviewData?.mahasiswa?.nama }}</strong>.
                </p>

                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-slate-700">Alasan Penolakan <span class="text-red-500">*</span></label>
                    <textarea
                        v-model="rejectYudisiumForm.catatan"
                        rows="3"
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 transition resize-none text-sm"
                        placeholder="Misal: Judul Inggris belum sesuai pedoman, Pembimbing 2 kurang tepat..."
                        required
                    ></textarea>
                    <p v-if="rejectYudisiumForm.errors.catatan" class="text-red-500 text-sm mt-1">{{ rejectYudisiumForm.errors.catatan }}</p>
                </div>

                <div class="flex justify-end gap-2 pt-4 border-t mt-6">
                    <Button type="button" variant="outline" @click="rejectYudisiumModalOpen = false" :disabled="isProcessingYudisiumAction">Batal</Button>
                    <Button type="submit" variant="destructive" :disabled="isProcessingYudisiumAction">
                        <Loader2 v-if="isProcessingYudisiumAction" class="w-4 h-4 mr-2 animate-spin" />
                        {{ isProcessingYudisiumAction ? 'Memproses...' : 'Tolak Data' }}
                    </Button>
                </div>
            </form>
        </div>
    </div>

    <!-- Approve Modal (Checklist Action) -->
    <div v-if="approveModalOpen && selectedChecklist" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md overflow-hidden border border-slate-100">
            <div class="p-5 border-b flex items-center gap-3 bg-emerald-50/50 text-emerald-700">
                <div class="p-2 bg-emerald-100 text-emerald-600 rounded-full">
                    <Check class="w-5 h-5" />
                </div>
                <h2 class="text-lg font-semibold">Konfirmasi Persetujuan</h2>
            </div>
            <div class="p-6 space-y-4 text-sm text-slate-600">
                <p>
                    Anda yakin ingin menyetujui syarat <strong>{{ selectedChecklist.nama_syarat }}</strong> untuk mahasiswa
                    <strong>{{ reviewData?.mahasiswa?.nama }}</strong>?
                </p>
                <div class="flex justify-end gap-2 pt-4 border-t mt-6">
                    <Button variant="outline" @click="closeActionModals" :disabled="isApproving">Batal</Button>
                    <Button class="bg-emerald-600 hover:bg-emerald-700 text-white" @click="submitApprove" :disabled="isApproving">
                        <Loader2 v-if="isApproving" class="w-4 h-4 mr-2 animate-spin" />
                        {{ isApproving ? 'Memproses...' : 'Setujui Syarat' }}
                    </Button>
                </div>
            </div>
        </div>
    </div>

    <!-- Reject Modal (Checklist Action) -->
    <div v-if="rejectModalOpen && selectedChecklist" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md overflow-hidden border border-slate-100">
            <div class="p-5 border-b flex items-center justify-between bg-red-50/50 text-red-700">
                <div class="flex items-center gap-3">
                    <div class="p-2 bg-red-100 text-red-600 rounded-full">
                        <X class="w-5 h-5" />
                    </div>
                    <h2 class="text-lg font-semibold">Tolak Persyaratan</h2>
                </div>
                <button @click="closeActionModals" class="text-slate-400 hover:text-slate-600 hover:bg-slate-100 p-1.5 rounded-lg transition">
                    <X class="w-5 h-5" />
                </button>
            </div>
            <form @submit.prevent="submitReject" class="p-6 space-y-4">
                <p class="text-sm text-slate-600 mb-4">
                    Anda akan menolak pengajuan <strong>{{ selectedChecklist.nama_syarat }}</strong> untuk mahasiswa
                    <strong>{{ reviewData?.mahasiswa?.nama }}</strong>.
                </p>

                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-slate-700">Alasan Penolakan <span class="text-red-500">*</span></label>
                    <textarea
                        v-model="rejectForm.catatan"
                        rows="3"
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 transition resize-none text-sm"
                        placeholder="Berikan alasan spesifik (misal: File buram, bukan bukti SPP)..."
                        required
                    ></textarea>
                    <p v-if="rejectForm.errors.catatan" class="text-red-500 text-sm mt-1">{{ rejectForm.errors.catatan }}</p>
                </div>

                <div class="flex justify-end gap-2 pt-4 border-t mt-6">
                    <Button type="button" variant="outline" @click="closeActionModals" :disabled="isRejecting">Batal</Button>
                    <Button type="submit" variant="destructive" :disabled="isRejecting">
                        <Loader2 v-if="isRejecting" class="w-4 h-4 mr-2 animate-spin" />
                        {{ isRejecting ? 'Memproses...' : 'Tolak Syarat' }}
                    </Button>
                </div>
            </form>
        </div>
    </div>
</template>
