import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export function usePermission() {
    const page = usePage();

    const roles = computed<string[]>(() => (page.props.auth as any)?.roles ?? []);
    const permissions = computed<string[]>(() => (page.props.auth as any)?.permissions ?? []);

    const isAdmin = computed(() => roles.value.includes('admin'));

    const hasRole = (role: string): boolean => roles.value.includes(role);

    const can = (permission: string): boolean => {
        if (isAdmin.value) return true;
        return permissions.value.includes(permission);
    };

    const canAny = (permissionList?: string[]): boolean => {
        if (!permissionList || permissionList.length === 0) return true;
        if (isAdmin.value) return true;
        return permissionList.some((perm) => permissions.value.includes(perm));
    };

    return {
        roles,
        permissions,
        isAdmin,
        hasRole,
        can,
        canAny,
    };
}
