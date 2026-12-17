import FlashMessages from '@/Components/FlashMessages';
import LanguageSwitcher from '@/Components/LanguageSwitcher';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { PageProps } from '@/types';
import { Link, router, usePage } from '@inertiajs/react';
import {
    Activity,
    BellRing,
    Container,
    FolderKanban,
    Globe2,
    LayoutDashboard,
    LogOut,
    Menu,
    MessageSquare,
    Settings,
    TriangleAlert,
    Users,
    Wrench,
    X,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';

interface NavItem {
    label: string;
    href: string;
    icon: LucideIcon;
    adminOnly?: boolean;
}

const navigation: NavItem[] = [
    { label: t('Genel Bakış'), href: '/dashboard', icon: LayoutDashboard },
    { label: t('Monitörler'), href: '/monitors', icon: Activity },
    { label: t('Containerlar'), href: '/containers', icon: Container },
    { label: t('Bakım'), href: '/maintenance-windows', icon: Wrench },
    { label: t('Projeler'), href: '/projects', icon: FolderKanban },
    { label: t('Kesintiler'), href: '/incidents', icon: TriangleAlert },
    { label: t('İletişim'), href: '/communication', icon: MessageSquare },
    { label: t('Durum Sayfaları'), href: '/status-pages', icon: Globe2 },
    { label: t('Bildirimler'), href: '/notifications', icon: BellRing },
    { label: t('Ekip'), href: '/team', icon: Users, adminOnly: true },
    { label: t('Ayarlar'), href: '/settings', icon: Settings, adminOnly: true },
];

function initials(name: string): string {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join('');
}

export default function AppLayout({ children }: { children: ReactNode }) {
    const page = usePage<PageProps>();
    const user = page.props.auth.user;
    const [open, setOpen] = useState(false);

    const currentPath = page.url.split('?')[0];

    useEffect(() => {
        setOpen(false);
    }, [currentPath]);

    const isActive = (href: string): boolean => {
        if (href === '/dashboard') {
            return currentPath === href;
        }

        return currentPath === href || currentPath.startsWith(`${href}/`);
    };

    const items = navigation.filter((item) => !item.adminOnly || user?.is_admin);

    const sidebar = (
        <div className="flex h-full flex-col bg-slate-950 text-slate-300">
            <div className="flex h-16 items-center gap-3 border-b border-white/5 px-5">
                <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-400 ring-1 ring-emerald-500/30">
                    <Activity className="h-5 w-5" />
                </div>
                <div>
                    <div className="text-sm font-semibold tracking-tight text-white">
                        UptimeBot
                    </div>
                    <div className="text-[10px] uppercase tracking-widest text-slate-500">
                        Self-hosted
                    </div>
                </div>
                <button
                    type="button"
                    onClick={() => setOpen(false)}
                    className="ml-auto rounded-lg p-1.5 text-slate-400 hover:bg-white/5 hover:text-white lg:hidden"
                >
                    <X className="h-4 w-4" />
                </button>
            </div>

            <nav className="flex-1 space-y-1 overflow-y-auto px-3 py-5">
                <div className="px-2 pb-2 text-[10px] font-semibold uppercase tracking-widest text-slate-600">
                    {t('İzleme')}
                </div>
                {items.map((item) => {
                    const Icon = item.icon;
                    const active = isActive(item.href);

                    return (
                        <Link
                            key={item.href}
                            href={item.href}
                            className={cn(
                                'group flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition',
                                active
                                    ? 'bg-white/10 font-medium text-white'
                                    : 'text-slate-400 hover:bg-white/5 hover:text-white',
                            )}
                        >
                            <Icon
                                className={cn(
                                    'h-4 w-4',
                                    active
                                        ? 'text-emerald-400'
                                        : 'text-slate-500 group-hover:text-slate-300',
                                )}
                            />
                            {item.label}
                        </Link>
                    );
                })}
            </nav>

            {user && (
                <div className="border-t border-white/5 p-3">
                    <div className="flex items-center gap-3 rounded-xl bg-white/5 px-3 py-2.5">
                        <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-800 text-xs font-semibold text-white ring-1 ring-white/10">
                            {initials(user.name)}
                        </div>
                        <div className="min-w-0 flex-1">
                            <div className="truncate text-xs font-medium text-white">
                                {user.name}
                            </div>
                            <div className="truncate text-[10px] text-slate-500">
                                {user.email}
                            </div>
                        </div>
                        <Link
                            href={route('profile.edit')}
                            className="rounded-lg p-1.5 text-slate-400 transition hover:bg-white/10 hover:text-white"
                            title={t('Profil')}
                        >
                            <Settings className="h-4 w-4" />
                        </Link>
                        <button
                            type="button"
                            onClick={() => router.post(route('logout'))}
                            className="rounded-lg p-1.5 text-slate-400 transition hover:bg-white/10 hover:text-white"
                            title={t('Çıkış yap')}
                        >
                            <LogOut className="h-4 w-4" />
                        </button>
                    </div>
                </div>
            )}

            <div className="border-t border-white/5 px-3 py-2">
                <LanguageSwitcher tone="dark" className="w-full justify-between" />
            </div>

            <div className="border-t border-white/5 px-3 pb-3 pt-2">
                <div className="text-center text-[10px] uppercase tracking-widest text-slate-500">
                    v{page.props.appVersion}
                </div>
            </div>
        </div>
    );

    return (
        <div className="min-h-screen bg-slate-50">
            <aside className="fixed inset-y-0 left-0 z-40 hidden w-64 lg:block">
                {sidebar}
            </aside>

            {open && (
                <div className="fixed inset-0 z-50 lg:hidden">
                    <button
                        type="button"
                        aria-label={t('Menüyü kapat')}
                        onClick={() => setOpen(false)}
                        className="absolute inset-0 bg-slate-950/50 backdrop-blur-sm"
                    />
                    <aside className="absolute inset-y-0 left-0 w-64">{sidebar}</aside>
                </div>
            )}

            <div className="lg:pl-64">
                <header className="sticky top-0 z-30 flex h-14 items-center gap-3 border-b border-slate-200 bg-white/80 px-4 backdrop-blur lg:hidden">
                    <button
                        type="button"
                        onClick={() => setOpen(true)}
                        className="rounded-lg p-2 text-slate-600 hover:bg-slate-100"
                    >
                        <Menu className="h-5 w-5" />
                    </button>
                    <div className="flex items-center gap-2">
                        <Activity className="h-4 w-4 text-emerald-600" />
                        <span className="text-sm font-semibold text-slate-900">
                            UptimeBot
                        </span>
                        <span className="ml-auto text-[10px] font-medium uppercase tracking-widest text-slate-500">
                            v{page.props.appVersion}
                        </span>
                    </div>
                </header>

                <main className="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-10">
                    {children}
                </main>
            </div>

            <FlashMessages />
        </div>
    );
}
