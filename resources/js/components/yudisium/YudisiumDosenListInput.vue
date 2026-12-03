<script setup lang="ts">
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import { Check, ChevronsUpDown, Plus, Trash2, UserCheck, UserPlus } from 'lucide-vue-next';
import { cn } from '@/lib/utils';

export interface YudisiumDosenOption {
    id: number;
    nidn: string | null;
    nama_lengkap: string;
}

export interface YudisiumDosenRow {
    tipe: 'internal' | 'external';
    dosen_id: number | null;
    nama_eksternal: string;
    gelar_eksternal: string;
}

const props = withDefaults(
    defineProps<{
        modelValue: YudisiumDosenRow[];
        label: string;
        fieldKey: 'pembimbing' | 'penguji';
        dosenList: YudisiumDosenOption[];
        disabled?: boolean;
        errors?: Record<string, string>;
    }>(),
    {
        disabled: false,
        errors: () => ({}),
    }
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: YudisiumDosenRow[]): void;
}>();

const openPopovers = ref<Record<number, boolean>>({});

const cloneRows = (): YudisiumDosenRow[] =>
    props.modelValue.map((row) => ({ ...row }));

const addRow = () => {
    if (props.disabled) return;
    const next = cloneRows();
    next.push({
        tipe: 'internal',
        dosen_id: null,
        nama_eksternal: '',
        gelar_eksternal: '',
    });
    emit('update:modelValue', next);
};

const removeRow = (index: number) => {
    if (props.disabled || props.modelValue.length <= 1) return;
    const next = cloneRows();
    next.splice(index, 1);
    emit('update:modelValue', next);
};

const setTipe = (index: number, tipe: 'internal' | 'external') => {
    if (props.disabled) return;
    const next = cloneRows();
    next[index].tipe = tipe;
    if (tipe === 'internal') {
        next[index].nama_eksternal = '';
        next[index].gelar_eksternal = '';
    } else {
        next[index].dosen_id = null;
    }
    emit('update:modelValue', next);
};

const selectDosen = (index: number, dosenId: number) => {
    if (props.disabled) return;
    const next = cloneRows();
    next[index].dosen_id = dosenId;
    emit('update:modelValue', next);
    openPopovers.value[index] = false;
};

const updateExternalField = (
    index: number,
    key: 'nama_eksternal' | 'gelar_eksternal',
    value: string
) => {
    const next = cloneRows();
    next[index][key] = value;
    emit('update:modelValue', next);
};

const isDosenTakenInOtherRow = (currentIndex: number, dosenId: number): boolean => {
    return props.modelValue.some(
        (row, idx) => idx !== currentIndex && row.tipe === 'internal' && Number(row.dosen_id) === Number(dosenId)
    );
};

const getSelectedDosenLabel = (dosenId: number | null): string => {
    if (!dosenId) return '';
    const found = props.dosenList.find((d) => Number(d.id) === Number(dosenId));
    if (!found) return '';
    return found.nidn ? `${found.nama_lengkap} (${found.nidn})` : found.nama_lengkap;
};

const getRowError = (index: number, subKey: string): string | undefined => {
    return props.errors?.[`${props.fieldKey}.${index}.${subKey}`];
};
</script>

<template>
    <div class="space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <label class="block text-sm font-semibold text-slate-800">
                    Daftar {{ label }} <span class="text-red-500">*</span>
                </label>
                <p class="text-xs text-slate-500">
                    Dapat menambahkan lebih dari 1 {{ label.toLowerCase() }} (Internal aplikasi atau External/pembimbing praktik).
                </p>
            </div>
            <Button
                v-if="!disabled"
                type="button"
                variant="outline"
                size="sm"
                @click="addRow"
                class="w-full sm:w-auto justify-center shrink-0 text-blue-600 border-blue-200 hover:bg-blue-50"
            >
                <Plus class="w-4 h-4 mr-1" />
                Tambah {{ label }}
            </Button>
        </div>

        <p v-if="errors?.[fieldKey]" class="text-xs text-red-600 font-medium">
            {{ errors[fieldKey] }}
        </p>

        <div class="space-y-3">
            <div
                v-for="(row, index) in modelValue"
                :key="index"
                class="p-3 sm:p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-3"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-700">
                        {{ label }} {{ index + 1 }}
                    </span>

                    <div class="flex items-center gap-2">
                        <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5">
                            <button
                                type="button"
                                :disabled="disabled"
                                @click="setTipe(index, 'internal')"
                                :class="[
                                    'inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-md transition',
                                    row.tipe === 'internal'
                                        ? 'bg-blue-600 text-white shadow-xs'
                                        : 'text-slate-600 hover:text-slate-900',
                                    disabled ? 'opacity-60 cursor-not-allowed' : ''
                                ]"
                            >
                                <UserCheck class="w-3.5 h-3.5" />
                                Internal
                            </button>
                            <button
                                type="button"
                                :disabled="disabled"
                                @click="setTipe(index, 'external')"
                                :class="[
                                    'inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-md transition',
                                    row.tipe === 'external'
                                        ? 'bg-amber-600 text-white shadow-xs'
                                        : 'text-slate-600 hover:text-slate-900',
                                    disabled ? 'opacity-60 cursor-not-allowed' : ''
                                ]"
                            >
                                <UserPlus class="w-3.5 h-3.5" />
                                External
                            </button>
                        </div>

                        <Button
                            v-if="!disabled && modelValue.length > 1"
                            type="button"
                            variant="ghost"
                            size="icon"
                            @click="removeRow(index)"
                            class="h-7 w-7 text-red-500 hover:text-red-700 hover:bg-red-50"
                            :title="`Hapus ${label} ${index + 1}`"
                        >
                            <Trash2 class="w-4 h-4" />
                        </Button>
                    </div>
                </div>

                <!-- Internal: Select from Dosen -->
                <div v-if="row.tipe === 'internal'" class="space-y-1">
                    <Popover v-model:open="openPopovers[index]">
                        <PopoverTrigger as-child>
                            <Button
                                type="button"
                                variant="outline"
                                role="combobox"
                                :disabled="disabled"
                                :aria-expanded="!!openPopovers[index]"
                                class="w-full justify-between font-normal bg-white border-slate-200"
                            >
                                <span
                                    :class="
                                        row.dosen_id
                                            ? 'text-slate-900 truncate'
                                            : 'text-slate-400 truncate'
                                    "
                                >
                                    {{ getSelectedDosenLabel(row.dosen_id) || `Cari & pilih dosen ${label.toLowerCase()}...` }}
                                </span>
                                <ChevronsUpDown class="ml-2 h-4 w-4 shrink-0 opacity-50" />
                            </Button>
                        </PopoverTrigger>
                        <PopoverContent class="w-[--reka-popover-trigger-width] p-0 z-[70]" align="start">
                            <Command>
                                <CommandInput placeholder="Ketik nama atau NIDN dosen..." />
                                <CommandEmpty>Dosen tidak ditemukan.</CommandEmpty>
                                <CommandList>
                                    <CommandGroup>
                                        <CommandItem
                                            v-for="d in dosenList"
                                            :key="d.id"
                                            :value="`${d.nama_lengkap} ${d.nidn || ''}`"
                                            :disabled="isDosenTakenInOtherRow(index, d.id)"
                                            @select="() => selectDosen(index, d.id)"
                                        >
                                            <Check
                                                :class="
                                                    cn(
                                                        'mr-2 h-4 w-4',
                                                        Number(row.dosen_id) === Number(d.id)
                                                            ? 'opacity-100'
                                                            : 'opacity-0'
                                                    )
                                                "
                                            />
                                            <div class="flex flex-col flex-1 min-w-0">
                                                <span class="truncate text-sm">{{ d.nama_lengkap }}</span>
                                                <span v-if="d.nidn" class="text-[11px] text-slate-400 font-mono">
                                                    NIDN: {{ d.nidn }}
                                                </span>
                                            </div>
                                            <span
                                                v-if="isDosenTakenInOtherRow(index, d.id)"
                                                class="text-[10px] text-amber-600 font-medium ml-2"
                                            >
                                                Sudah dipilih
                                            </span>
                                        </CommandItem>
                                    </CommandGroup>
                                </CommandList>
                            </Command>
                        </PopoverContent>
                    </Popover>
                    <p v-if="getRowError(index, 'dosen_id')" class="text-xs text-red-600">
                        {{ getRowError(index, 'dosen_id') }}
                    </p>
                </div>

                <!-- External: Manual Nama & Gelar -->
                <div v-else class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2 space-y-1">
                        <label class="block text-xs font-medium text-slate-600">
                            Nama Lengkap (External) <span class="text-red-500">*</span>
                        </label>
                        <input
                            :value="row.nama_eksternal"
                            @input="(e) => updateExternalField(index, 'nama_eksternal', (e.target as HTMLInputElement).value)"
                            type="text"
                            :disabled="disabled"
                            placeholder="Contoh: Budi Santoso"
                            class="w-full px-3 py-2 text-sm bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition disabled:bg-slate-100"
                        />
                        <p v-if="getRowError(index, 'nama_eksternal')" class="text-xs text-red-600">
                            {{ getRowError(index, 'nama_eksternal') }}
                        </p>
                    </div>
                    <div class="space-y-1">
                        <label class="block text-xs font-medium text-slate-600">
                            Gelar (Opsional)
                        </label>
                        <input
                            :value="row.gelar_eksternal"
                            @input="(e) => updateExternalField(index, 'gelar_eksternal', (e.target as HTMLInputElement).value)"
                            type="text"
                            :disabled="disabled"
                            placeholder="Contoh: S.Kep., Ns."
                            class="w-full px-3 py-2 text-sm bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition disabled:bg-slate-100"
                        />
                        <p v-if="getRowError(index, 'gelar_eksternal')" class="text-xs text-red-600">
                            {{ getRowError(index, 'gelar_eksternal') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
