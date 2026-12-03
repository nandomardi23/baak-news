<script setup lang="ts">
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import YudisiumDosenListInput, {
    type YudisiumDosenOption,
    type YudisiumDosenRow,
} from '@/components/yudisium/YudisiumDosenListInput.vue';

export interface TahunAkademikOption {
    id: number;
    id_semester: string;
    nama_semester: string;
    is_active: boolean;
}

export interface YudisiumFormState {
    tahun_akademik_id: number | null;
    jenis_tugas_akhir: string;
    judul_id: string;
    judul_en: string;
    pembimbing: YudisiumDosenRow[];
    penguji: YudisiumDosenRow[];
}

const tahunAkademikId = defineModel<number | null>('tahunAkademikId', { required: true });
const jenisTugasAkhir = defineModel<string>('jenisTugasAkhir', { required: true });
const judulId = defineModel<string>('judulId', { required: true });
const judulEn = defineModel<string>('judulEn', { required: true });
const pembimbing = defineModel<YudisiumDosenRow[]>('pembimbing', { required: true });
const penguji = defineModel<YudisiumDosenRow[]>('penguji', { required: true });

defineProps<{
    tahunAkademikList: TahunAkademikOption[];
    dosenList: YudisiumDosenOption[];
    jenisTugasAkhirOptions: string[];
    disabled?: boolean;
    errors?: Record<string, string>;
}>();
</script>

<template>
    <div class="space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label class="block text-sm font-semibold text-slate-800">
                    Periode Akademik Yudisium <span class="text-red-500">*</span>
                </label>
                <Select
                    :disabled="disabled"
                    :model-value="tahunAkademikId ? String(tahunAkademikId) : ''"
                    @update:model-value="(val) => (tahunAkademikId = val ? Number(val) : null)"
                >
                    <SelectTrigger class="w-full bg-white border-slate-200">
                        <SelectValue placeholder="Pilih Periode Akademik" />
                    </SelectTrigger>
                    <SelectContent class="z-[70]">
                        <SelectItem
                            v-for="ta in tahunAkademikList"
                            :key="ta.id"
                            :value="String(ta.id)"
                        >
                            {{ ta.nama_semester }}{{ ta.is_active ? ' (Aktif)' : '' }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <p v-if="errors?.tahun_akademik_id" class="text-xs text-red-600">
                    {{ errors.tahun_akademik_id }}
                </p>
            </div>

            <div class="space-y-1.5">
                <label class="block text-sm font-semibold text-slate-800">
                    Jenis Tugas Akhir <span class="text-red-500">*</span>
                </label>
                <Select
                    :disabled="disabled"
                    :model-value="jenisTugasAkhir"
                    @update:model-value="(val) => (jenisTugasAkhir = String(val))"
                >
                    <SelectTrigger class="w-full bg-white border-slate-200">
                        <SelectValue placeholder="Pilih Jenis Tugas Akhir" />
                    </SelectTrigger>
                    <SelectContent class="z-[70]">
                        <SelectItem
                            v-for="jenis in jenisTugasAkhirOptions"
                            :key="jenis"
                            :value="jenis"
                        >
                            {{ jenis }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <p v-if="errors?.jenis_tugas_akhir" class="text-xs text-red-600">
                    {{ errors.jenis_tugas_akhir }}
                </p>
            </div>
        </div>

        <div class="space-y-1.5">
            <label class="block text-sm font-semibold text-slate-800">
                Judul {{ jenisTugasAkhir || 'Tugas Akhir' }} (Bahasa Indonesia)
                <span class="text-red-500">*</span>
            </label>
            <textarea
                v-model="judulId"
                rows="3"
                :disabled="disabled"
                placeholder="Masukkan judul lengkap tugas akhir dalam Bahasa Indonesia..."
                class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition resize-y disabled:bg-slate-100"
            ></textarea>
            <p v-if="errors?.judul_id" class="text-xs text-red-600">
                {{ errors.judul_id }}
            </p>
        </div>

        <div class="space-y-1.5">
            <label class="block text-sm font-semibold text-slate-800">
                Judul {{ jenisTugasAkhir || 'Tugas Akhir' }} (Bahasa Inggris)
                <span class="text-red-500">*</span>
            </label>
            <textarea
                v-model="judulEn"
                rows="3"
                :disabled="disabled"
                placeholder="Enter the full final project title in English..."
                class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition resize-y disabled:bg-slate-100"
            ></textarea>
            <p v-if="errors?.judul_en" class="text-xs text-red-600">
                {{ errors.judul_en }}
            </p>
        </div>

        <YudisiumDosenListInput
            v-model="pembimbing"
            label="Pembimbing"
            field-key="pembimbing"
            :dosen-list="dosenList"
            :disabled="disabled"
            :errors="errors"
        />

        <YudisiumDosenListInput
            v-model="penguji"
            label="Penguji"
            field-key="penguji"
            :dosen-list="dosenList"
            :disabled="disabled"
            :errors="errors"
        />
    </div>
</template>
