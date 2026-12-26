<script setup lang="ts">
import NavGrouped from '@/components/NavGrouped.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { Link } from '@inertiajs/vue3';
import {
    LayoutGrid,
    Users,
    FileText,
    Shield,
    Settings,
    RefreshCw,
    BookOpen,
    Calendar,
    School,
    GraduationCap,
    Palette,
    ClipboardList,
    Briefcase,
    History,
    UserPlus,
    IdCard,
    Building2,
    FileDown,
    Archive,
} from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';
import { usePermission } from '@/composables/usePermission';
import { computed } from 'vue';

const { canAny } = usePermission();

const allNavGroups = [
    {
        label: 'Menu Utama',
        items: [
            { title: 'Dashboard', href: '/admin', icon: LayoutGrid, permissions: ['view dashboard'] },
        ],
    },
    {
        label: 'Akademik',
        items: [
            { title: 'Mahasiswa', href: '/admin/mahasiswa', icon: Users, permissions: ['view mahasiswa', 'create mahasiswa', 'edit mahasiswa'] },
            { title: 'Dosen', href: '/admin/dosen', icon: GraduationCap, permissions: ['view dosen', 'create dosen', 'edit dosen'] },
            { title: 'Kelas Kuliah', href: '/admin/kelas-kuliah', icon: Building2, permissions: ['view kelas kuliah'] },
            { title: 'Kurikulum', href: '/admin/akademik/kurikulum', icon: BookOpen, permissions: ['view kurikulum'] },
            { title: 'Mata Kuliah', href: '/admin/akademik/matakuliah', icon: BookOpen, permissions: ['view matakuliah', 'create matakuliah', 'edit matakuliah'] },
            { title: 'Semester', href: '/admin/akademik/semester', icon: Calendar, permissions: ['view semester'] },
            { title: 'Program Studi', href: '/admin/akademik/prodi', icon: School, permissions: ['view prodi', 'create prodi', 'edit prodi'] },
            { title: 'Aktivitas Kuliah', href: '/admin/akademik/aktivitas-kuliah', icon: ClipboardList, permissions: ['view aktivitas kuliah'] },
            { title: 'Kalender Akademik', href: '/admin/kalender', icon: Calendar, permissions: ['view kalender', 'create kalender', 'edit kalender'] },
        ],
    },
    {
        label: 'Surat & Dokumen',
        items: [
            { title: 'Pengajuan Surat Aktif Kuliah', href: '/admin/surat', icon: FileText, permissions: ['view surat'] },
            { title: 'Arsip Surat', href: '/admin/arsip-surat', icon: Archive, permissions: ['view arsip surat'] },
            { title: 'Checklist Yudisium', href: '/admin/yudisium/submissions', icon: FileText, permissions: ['view yudisium'] },
            { title: 'Master Syarat Yudisium', href: '/admin/yudisium/requirements', icon: Settings, permissions: ['view yudisium requirements'] },
            { title: 'Batch Kartu Ujian', href: '/admin/mahasiswa/kartu-ujian/batch', icon: IdCard, permissions: ['batch print kartu ujian'] },
            { title: 'Kop Surat PDF', href: '/admin/templates', icon: Palette, permissions: ['manage templates'] },
            { title: 'Pusat Unduhan', href: '/admin/dokumen-template', icon: FileDown, permissions: ['view dokumen template', 'manage dokumen template'] },
        ],
    },
    {
        label: 'Administrasi',
        items: [
            { title: 'Pejabat', href: '/admin/pejabat', icon: Briefcase, permissions: ['view pejabat', 'create pejabat', 'edit pejabat'] },
            { title: 'Master Jabatan', href: '/admin/jabatan', icon: ClipboardList, permissions: ['view jabatan', 'create jabatan', 'edit jabatan'] },
            { title: 'Manajemen Role', href: '/admin/role', icon: Shield, permissions: ['manage roles'] },
            { title: 'User Management', href: '/admin/user', icon: UserPlus, permissions: ['manage users'] },
            { title: 'Log Aktivitas', href: '/admin/logs', icon: History, permissions: ['view activity logs'] },
        ],
    },
    {
        label: 'Pengaturan Sistem',
        items: [
            { title: 'Pengaturan Umum', href: '/admin/settings/general', icon: Settings, permissions: ['view settings', 'manage settings'] },
            { title: 'Pengaturan Surat', href: '/admin/settings/surat', icon: FileText, permissions: ['manage letter settings'] },
            { title: 'Sync Neo Feeder', href: '/admin/settings/neofeeder', icon: RefreshCw, permissions: ['view neofeeder', 'manage neofeeder'] },
        ],
    },
];

const navGroups = computed(() =>
    allNavGroups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => canAny(item.permissions)),
        }))
        .filter((group) => group.items.length > 0)
);
</script>

<template>
    <Sidebar collapsible="icon" class="border-r border-slate-100 bg-white">
        <SidebarHeader class="p-4 pb-2">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child class="hover:bg-transparent data-[state=open]:bg-transparent hover:no-underline p-0">
                        <Link href="/admin" class="flex items-center gap-2">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent class="py-2">
            <NavGrouped :groups="navGroups" />
        </SidebarContent>

        <SidebarFooter class="p-4 border-t border-slate-50">
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
