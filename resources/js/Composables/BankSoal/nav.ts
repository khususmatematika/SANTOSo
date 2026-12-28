import { Archive, CalendarClock, FolderOpen, Inbox, LayoutDashboard, LifeBuoy, ScrollText, Settings, ShieldCheck } from '@lucide/vue';
import type { Component } from 'vue';
import type { RoleKey } from '@/types/bank-soal';

export interface NavItem {
    label: string;
    href: string;
    icon: Component;
    /** Path awalan untuk menandai menu aktif. */
    match?: string;
}

export interface NavGroup {
    title?: string;
    items: NavItem[];
}

export const roleLabels: Record<RoleKey, string> = {
    admin: 'Admin',
    validator: 'Validator Soal',
    teacher: 'Guru',
};

const B = '/bank-soal';

export const roleHome: Record<RoleKey, string> = {
    admin: `${B}/admin/dashboard`,
    validator: `${B}/validator/dashboard`,
    teacher: `${B}/teacher/dashboard`,
};

export function navFor(role: RoleKey | null): NavGroup[] {
    switch (role) {
        case 'admin':
            return [
                {
                    items: [
                        { label: 'Dashboard', href: `${B}/admin/dashboard`, icon: LayoutDashboard },
                        { label: 'Periode Asesmen', href: `${B}/admin/periods`, icon: CalendarClock },
                        { label: 'Validator', href: `${B}/admin/validators`, icon: ShieldCheck },
                        { label: 'Monitoring Paket', href: `${B}/admin/packages`, icon: FolderOpen, match: `${B}/admin/packages` },
                        { label: 'Arsip Soal', href: `${B}/admin/archive`, icon: Archive },
                        { label: 'Pengaturan', href: `${B}/admin/settings`, icon: Settings },
                        { label: 'Log Aktivitas', href: `${B}/admin/activity-logs`, icon: ScrollText },
                        { label: 'Panduan', href: `${B}/panduan`, icon: LifeBuoy },
                    ],
                },
            ];
        case 'validator':
            return [
                {
                    items: [
                        { label: 'Dashboard', href: `${B}/validator/dashboard`, icon: LayoutDashboard },
                        { label: 'Inbox Telaah', href: `${B}/validator/inbox`, icon: Inbox, match: `${B}/validator/inbox` },
                        { label: 'Panduan', href: `${B}/panduan`, icon: LifeBuoy },
                    ],
                },
            ];
        case 'teacher':
            return [
                {
                    items: [
                        { label: 'Dashboard', href: `${B}/teacher/dashboard`, icon: LayoutDashboard },
                        { label: 'Paket Soal Saya', href: `${B}/teacher/packages`, icon: FolderOpen, match: `${B}/teacher/packages` },
                        { label: 'Panduan', href: `${B}/panduan`, icon: LifeBuoy },
                    ],
                },
            ];
        default:
            return [];
    }
}
