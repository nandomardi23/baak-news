<script setup lang="ts">
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import {
    FileText,
    Upload,
    CheckCircle2,
    XCircle,
    ArrowLeft,
    Loader2,
    Download,
    GraduationCap,
    Save,
    AlertCircle,
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { toast } from 'vue-sonner';
import LandingLayout from '@/layouts/LandingLayout.vue';
import YudisiumDataFormFields, {
    type TahunAkademikOption,
} from '@/components/yudisium/YudisiumDataFormFields.vue';
import type {
    YudisiumDosenOption,
    YudisiumDosenRow,
} from '@/components/yudisium/YudisiumDosenListInput.vue';

defineOptions({ layout: LandingLayout });

interface Requirement {
    id: number;
    nama_syarat: string;
    deskripsi: string | null;
    is_upload_required: boolean;
    allowed_file_types: string[];
    accept_attr: string;
    allowed_file_types_label: string;
    max_file_size_kb: number;
    max_file_size_label: string;
    status: string;
    status_label: string;
    status_badge: string;
    catatan: string | null;
    file_url: string | null;
}

interface YudisiumDosenResponse {
    id: number;
    peran: 'pembimbing' | 'penguji';
    urutan: number;
    tipe: 'internal' | 'external';
    dosen_id: number | null;
    nama_eksternal: string | null;
    gelar_eksternal: string | null;
    display_name: string;
    nidn: string | null;
}

interface YudisiumData {
    id: number;
    mahasiswa_id: number;
    tahun_akademik_id: number;
    periode_label: string | null;
    jenis_tugas_akhir: string;
    judul_id: string;
    judul_en: string;
    status: 'pending' | 'approved' | 'rejected';
    status_label: string;
    status_badge: string;
    catatan: string | null;
    pembimbing: YudisiumDosenResponse[];
    penguji: YudisiumDosenResponse[];
}

const props = defineProps<{
    mahasiswa: {
        id: number;
        nim: string;
        nama: string;
        prodi: string | null;
        jenjang: string | null;
    };
    yudisium: YudisiumData | null;
    defaultPeriodeId: number | null;
    defaultJenisTa: string;
    tahunAkademikList: TahunAkademikOption[];
    dosenList: YudisiumDosenOption[];
    jenisTugasAkhirOptions: string[];
    requirements: Requirement[];
    overallStatus: string;
}>();

const createEmptyRow = (): YudisiumDosenRow => ({
    tipe: 'internal',
    dosen_id: null,
    nama_eksternal: '',
    gelar_eksternal: '',
});

const mapDosenRows = (rows?: YudisiumDosenResponse[]): YudisiumDosenRow[] => {
    if (!rows || rows.length === 0) {
        return [createEmptyRow()];
    }
    return rows.map((r) => ({
        tipe: r.tipe,
        dosen_id: r.dosen_id,
        nama_eksternal: r.nama_eksternal || '',
        gelar_eksternal: r.gelar_eksternal || '',
    }));
};

const yudisiumForm = useForm({
    tahun_akademik_id: props.yudisium?.tahun_akademik_id ?? props.defaultPeriodeId,
    jenis_tugas_akhir: props.yudisium?.jenis_tugas_akhir ?? props.defaultJenisTa,
    judul_id: props.yudisium?.judul_id ?? '',
    judul_en: props.yudisium?.judul_en ?? '',
    pembimbing: mapDosenRows(props.yudisium?.pembimbing),
    penguji: mapDosenRows(props.yudisium?.penguji),
});

watch(
    () => props.yudisium,
    (newVal) => {
        if (newVal) {
            yudisiumForm.tahun_akademik_id = newVal.tahun_akademik_id;
            yudisiumForm.jenis_tugas_akhir = newVal.jenis_tugas_akhir;
            yudisiumForm.judul_id = newVal.judul_id;
            yudisiumForm.judul_en = newVal.judul_en;
            yudisiumForm.pembimbing = mapDosenRows(newVal.pembimbing);
            yudisiumForm.penguji = mapDosenRows(newVal.penguji);
        }
    }
);

const isDataApproved = computed(() => props.yudisium?.status === 'approved');

const saveYudisiumData = () => {
    yudisiumForm.post(`/yudisium/${props.mahasiswa.id}/data`, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success('Data yudisium & tugas akhir berhasil disimpan.');
        },
        onError: () => {
            toast.error('Periksa kembali isian Data Yudisium & Tugas Akhir.');
        },
    });
};

const uploadForm = useForm({
    requirement_id: '',
    file: null as File | null,
});

const fileInputs = ref<Record<number, HTMLInputElement | null>>({});
const requirementErrors = ref<Record<number, string>>({});

const triggerUpload = (reqId: number) => {
    if (fileInputs.value[reqId]) {
        fileInputs.value[reqId]?.click();
    }
};

const isExtensionAllowed = (fileName: string, allowedTypes: string[]): boolean => {
    const ext = fileName.split('.').pop()?.toLowerCase() || '';
    if (!ext) return false;
    const normalized = [...allowedTypes];
    if (normalized.includes('jpg') || normalized.includes('jpeg')) {
        normalized.push('jpg', 'jpeg');
    }
    return normalized.includes(ext);
};

const handleFileSelect = (req: Requirement, event: Event) => {
    const target = event.target as HTMLInputElement;
    if (!target.files || target.files.length === 0) return;

    const file = target.files[0];
    delete requirementErrors.value[req.id];

    if (!isExtensionAllowed(file.name, req.allowed_file_types)) {
        const msg = `Format file tidak sesuai. Format yang diizinkan: ${req.allowed_file_types_label}.`;
        requirementErrors.value[req.id] = msg;
        toast.error(msg);
        target.value = '';
        return;
    }

    if (file.size > req.max_file_size_kb * 1024) {
        const msg = `Ukuran file melebihi batas maksimal (${req.max_file_size_label}).`;
        requirementErrors.value[req.id] = msg;
        toast.error(msg);
        target.value = '';
        return;
    }

    uploadForm.requirement_id = String(req.id);
    uploadForm.file = file;

    uploadForm.post(`/yudisium/${props.mahasiswa.id}/submit`, {
        preserveScroll: true,
        onSuccess: () => {
            delete requirementErrors.value[req.id];
            uploadForm.reset();
            if (fileInputs.value[req.id]) {
                fileInputs.value[req.id]!.value = '';
            }
            toast.success('Persyaratan yudisium berhasil diunggah.');
        },
        onError: (errors) => {
            const msg = errors.yudisium || errors.file || errors.requirement_id || 'Gagal mengunggah file.';
            requirementErrors.value[req.id] = msg;
            toast.error(msg);
            if (fileInputs.value[req.id]) {
                fileInputs.value[req.id]!.value = '';
            }
        },
    });
};

const submitWithoutFile = (reqId: number) => {
    delete requirementErrors.value[reqId];
    uploadForm.requirement_id = String(reqId);
    uploadForm.file = null;

    uploadForm.post(`/yudisium/${props.mahasiswa.id}/submit`, {
        preserveScroll: true,
        onSuccess: () => {
            uploadForm.reset();
            toast.success('Pengajuan verifikasi berhasil dikirim.');
        },
        onError: (errors) => {
            const msg = errors.yudisium || errors.file || errors.requirement_id || 'Gagal mengirim pengajuan.';
            requirementErrors.value[reqId] = msg;
            toast.error(msg);
        },
    });
};

const progress = computed(() => {
    if (props.requirements.length === 0) return 0;
    const completed = props.requirements.filter((r) => r.status === 'approved').length;
    return Math.round((completed / props.requirements.length) * 100);
});
</script>

<template>
    <Head title="Checklist Yudisium" />

    <div class="w-full max-w-7xl mx-auto px-3 sm:px-6 space-y-5 sm:space-y-6">
        <!-- Header -->
        <div class="flex items-center gap-4">
            <Link :href="`/dokumen/${mahasiswa.id}`" class="p-2 hover:bg-slate-100 rounded-lg transition-colors">
                <ArrowLeft class="w-5 h-5 text-slate-600" />
            </Link>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Pendaftaran &amp; Checklist Yudisium</h1>
                <p class="text-slate-500 text-sm mt-1">Lengkapi data tugas akhir dan persyaratan yudisium Anda</p>
            </div>
        </div>

        <!-- Ringkasan Mahasiswa & Status -->
        <div class="bg-white rounded-2xl border shadow-sm p-4 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b pb-4 mb-4">
                <div>
                    <h2 class="font-semibold text-lg text-slate-900">{{ mahasiswa.nama }}</h2>
                    <p class="text-sm text-slate-500">
                        <span class="font-mono">{{ mahasiswa.nim }}</span>
                        <span v-if="mahasiswa.prodi"> • {{ mahasiswa.prodi }}</span>
                    </p>
                </div>
                <div class="sm:text-right">
                    <p class="text-xs text-slate-500 mb-1">Status Keseluruhan</p>
                    <span
                        :class="[
                            'inline-block px-3 py-1 text-sm font-semibold rounded-full border',
                            overallStatus === 'Memenuhi Syarat'
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                : overallStatus === 'Ada Syarat Ditolak'
                                  ? 'bg-red-50 text-red-700 border-red-200'
                                  : 'bg-amber-50 text-amber-700 border-amber-200',
                        ]"
                    >
                        {{ overallStatus }}
                    </span>
                </div>
            </div>

            <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-sm font-semibold text-slate-700">Progres Kelengkapan Berkas</span>
                    <span class="text-sm font-bold" :class="progress === 100 ? 'text-emerald-600' : 'text-blue-600'">
                        {{ progress }}%
                    </span>
                </div>
                <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden">
                    <div
                        class="h-2.5 rounded-full transition-all duration-1000 ease-out relative"
                        :class="progress === 100 ? 'bg-emerald-500' : 'bg-blue-500'"
                        :style="{ width: `${progress}%` }"
                    >
                        <div
                            class="absolute inset-0 bg-white/20"
                            style="background-image: linear-gradient(45deg, rgba(255,255,255,.15) 25%, transparent 25%, transparent 50%, rgba(255,255,255,.15) 50%, rgba(255,255,255,.15) 75%, transparent 75%, transparent); background-size: 1rem 1rem;"
                        ></div>
                    </div>
                </div>
                <p class="text-xs text-slate-500 mt-2 text-right">
                    {{ requirements.filter((r) => r.status === 'approved').length }} dari {{ requirements.length }} Syarat Disetujui
                </p>
            </div>
        </div>

        <!-- Grid 2 Kolom: Data TA & Checklist -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Step 1: Form Data Yudisium & Tugas Akhir -->
        <div class="lg:col-span-6 bg-white rounded-2xl border shadow-sm p-4 sm:p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b pb-4">
                <div class="flex items-start gap-3">
                    <div class="p-2.5 rounded-xl bg-blue-50 text-blue-600 border border-blue-100 shrink-0">
                        <GraduationCap class="w-5 h-5" />
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">1. Data Yudisium &amp; Tugas Akhir</h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Wajib diisi terlebih dahulu sebelum mengunggah persyaratan checklist.
                        </p>
                    </div>
                </div>

                <span
                    :class="[
                        'self-start sm:self-center px-2.5 py-1 text-xs font-bold uppercase tracking-wider rounded-full border',
                        yudisium?.status === 'approved'
                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                            : yudisium?.status === 'rejected'
                              ? 'bg-red-50 text-red-700 border-red-200'
                              : yudisium?.status === 'pending'
                                ? 'bg-amber-50 text-amber-700 border-amber-200'
                                : 'bg-slate-100 text-slate-600 border-slate-200',
                    ]"
                >
                    {{ yudisium ? yudisium.status_label : 'Belum Diisi' }}
                </span>
            </div>

            <div
                v-if="yudisium?.status === 'rejected' && yudisium.catatan"
                class="p-3.5 bg-red-50 text-red-700 text-sm rounded-xl border border-red-200 flex gap-2.5 items-start"
            >
                <XCircle class="w-5 h-5 shrink-0 mt-0.5" />
                <div>
                    <p class="font-semibold">Data Tugas Akhir Ditolak:</p>
                    <p>{{ yudisium.catatan }}</p>
                </div>
            </div>

            <div
                v-if="isDataApproved"
                class="p-3.5 bg-emerald-50 text-emerald-700 text-sm rounded-xl border border-emerald-200 flex gap-2.5 items-center"
            >
                <CheckCircle2 class="w-5 h-5 shrink-0" />
                <span>Data yudisium dan tugas akhir Anda telah disetujui oleh Admin dan terkunci untuk menjaga keabsahan data.</span>
            </div>

            <div
                v-if="(yudisiumForm.errors as Record<string, string>).status"
                class="p-3 bg-red-50 text-red-700 text-sm rounded-xl border border-red-200 flex gap-2 items-center"
            >
                <AlertCircle class="w-4 h-4 shrink-0" />
                <span>{{ (yudisiumForm.errors as Record<string, string>).status }}</span>
            </div>

            <form @submit.prevent="saveYudisiumData" class="space-y-5">
                <YudisiumDataFormFields
                    v-model:tahun-akademik-id="yudisiumForm.tahun_akademik_id"
                    v-model:jenis-tugas-akhir="yudisiumForm.jenis_tugas_akhir"
                    v-model:judul-id="yudisiumForm.judul_id"
                    v-model:judul-en="yudisiumForm.judul_en"
                    v-model:pembimbing="yudisiumForm.pembimbing"
                    v-model:penguji="yudisiumForm.penguji"
                    :tahun-akademik-list="tahunAkademikList"
                    :dosen-list="dosenList"
                    :jenis-tugas-akhir-options="jenisTugasAkhirOptions"
                    :disabled="isDataApproved"
                    :errors="(yudisiumForm.errors as Record<string, string>)"
                />

                <div v-if="!isDataApproved" class="flex justify-end pt-4 border-t">
                    <Button type="submit" :disabled="yudisiumForm.processing" class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white">
                        <Loader2 v-if="yudisiumForm.processing" class="w-4 h-4 mr-2 animate-spin" />
                        <Save v-else class="w-4 h-4 mr-2" />
                        {{ yudisium ? (yudisium.status === 'rejected' ? 'Perbarui &amp; Ajukan Ulang' : 'Simpan Perubahan Data') : 'Simpan Data Yudisium' }}
                    </Button>
                </div>
            </form>
        </div>

        <!-- Step 2: Checklist Persyaratan Yudisium -->
        <div class="lg:col-span-6 bg-white rounded-2xl border shadow-sm p-4 sm:p-6 space-y-4">
            <div class="border-b pb-4">
                <h2 class="text-lg font-bold text-slate-900">2. Checklist Persyaratan Berkas Yudisium</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Unggah dokumen persyaratan sesuai periode akademik, program studi, dan jenis tugas akhir Anda.
                </p>
            </div>

            <div class="space-y-4">
                <div
                    v-for="req in requirements"
                    :key="req.id"
                    class="p-4 border rounded-xl hover:border-slate-300 transition-colors bg-slate-50/50"
                >
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-1">
                                <h3 class="font-semibold text-slate-800">{{ req.nama_syarat }}</h3>
                                <span
                                    :class="[
                                        'px-2 py-0.5 text-xs font-bold uppercase tracking-wider rounded border',
                                        req.status === 'approved'
                                            ? 'bg-emerald-100 text-emerald-800 border-emerald-200'
                                            : req.status === 'rejected'
                                              ? 'bg-red-100 text-red-800 border-red-200'
                                              : req.status === 'pending'
                                                ? 'bg-amber-100 text-amber-800 border-amber-200'
                                                : 'bg-slate-200 text-slate-700 border-slate-300',
                                    ]"
                                >
                                    {{ req.status_label }}
                                </span>
                            </div>
                            <p v-if="req.deskripsi" class="text-sm text-slate-600">{{ req.deskripsi }}</p>
                            <p v-if="req.status !== 'approved'" class="text-xs text-slate-500 mt-1.5">
                                Format: <span class="font-semibold text-slate-700">{{ req.allowed_file_types_label }}</span>
                                • Maks. <span class="font-semibold text-slate-700">{{ req.max_file_size_label }}</span>
                            </p>

                            <div
                                v-if="requirementErrors[req.id]"
                                class="mt-2 p-2.5 bg-red-50 text-red-700 text-xs rounded-lg border border-red-200 flex gap-2 items-start"
                            >
                                <XCircle class="w-4 h-4 shrink-0 mt-0.5" />
                                <span>{{ requirementErrors[req.id] }}</span>
                            </div>

                            <div
                                v-if="req.catatan && req.status === 'rejected'"
                                class="mt-2 p-3 bg-red-50 text-red-700 text-sm rounded-lg border border-red-100 flex gap-2"
                            >
                                <XCircle class="w-4 h-4 shrink-0 mt-0.5" />
                                <div>
                                    <p class="font-semibold">Alasan Penolakan:</p>
                                    <p>{{ req.catatan }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="shrink-0 flex flex-col gap-2 sm:items-end mt-2 sm:mt-0">
                            <div v-if="req.status === 'approved'" class="flex items-center text-emerald-600 gap-1.5 font-medium">
                                <CheckCircle2 class="w-5 h-5" />
                                <span>Disetujui</span>
                            </div>

                            <template v-else>
                                <input
                                    type="file"
                                    :ref="(el) => { if (el) fileInputs[req.id] = el as HTMLInputElement; }"
                                    class="hidden"
                                    :accept="req.accept_attr"
                                    @change="(e) => handleFileSelect(req, e)"
                                />

                                <Button
                                    v-if="req.is_upload_required || req.status === 'rejected'"
                                    variant="outline"
                                    size="sm"
                                    @click="triggerUpload(req.id)"
                                    :disabled="uploadForm.processing && uploadForm.requirement_id === String(req.id)"
                                    class="w-full sm:w-auto"
                                >
                                    <Loader2 v-if="uploadForm.processing && uploadForm.requirement_id === String(req.id)" class="w-4 h-4 mr-2 animate-spin" />
                                    <Upload v-else class="w-4 h-4 mr-2" />
                                    {{ req.status === 'rejected' ? 'Upload Ulang' : req.file_url ? 'Ganti File' : 'Upload File' }}
                                </Button>

                                <div v-else-if="!req.is_upload_required" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        @click="submitWithoutFile(req.id)"
                                        :disabled="uploadForm.processing && uploadForm.requirement_id === String(req.id)"
                                        class="w-full sm:w-auto text-blue-600 border-blue-200 hover:bg-blue-50"
                                    >
                                        <Loader2 v-if="uploadForm.processing && uploadForm.requirement_id === String(req.id)" class="w-4 h-4 mr-2 animate-spin" />
                                        <CheckCircle2 v-else class="w-4 h-4 mr-2" />
                                        Ajukan Verifikasi
                                    </Button>

                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        @click="triggerUpload(req.id)"
                                        class="w-full sm:w-auto text-slate-500 hover:text-slate-700"
                                        title="Jika Anda memiliki file pendukung, silakan upload"
                                    >
                                        <Upload class="w-4 h-4 mr-2 sm:hidden" />
                                        <span class="sm:hidden">Upload Tambahan</span>
                                        <Upload class="w-4 h-4 hidden sm:block" />
                                    </Button>
                                </div>
                            </template>

                            <a
                                v-if="req.file_url"
                                :href="req.file_url"
                                target="_blank"
                                class="text-xs text-blue-600 hover:underline flex items-center justify-center sm:justify-end gap-1 mt-1"
                            >
                                <Download class="w-3 h-3" /> Lihat File Anda
                            </a>
                        </div>
                    </div>
                </div>

                <div v-if="requirements.length === 0" class="text-center py-12 bg-slate-50 rounded-xl border border-dashed">
                    <FileText class="w-12 h-12 text-slate-300 mx-auto mb-3" />
                    <h3 class="text-lg font-medium text-slate-900 mb-1">Belum Ada Syarat</h3>
                    <p class="text-slate-500">Master syarat yudisium belum diatur oleh admin untuk periode/jenis T.A ini.</p>
                </div>
            </div>
        </div>
        </div>
    </div>
</template>
