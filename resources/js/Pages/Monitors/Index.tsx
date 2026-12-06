import AppLayout from '@/Layouts/AppLayout';
import MonitorCard from '@/Components/MonitorCard';
import Button from '@/Components/ui/Button';
import EmptyState from '@/Components/ui/EmptyState';
import PageHeader from '@/Components/ui/PageHeader';
import type { Monitor, Project } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { Activity, Plus, Search, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

interface MonitorsIndexProps {
    monitors: Monitor[];
    projects: Project[];
    filters: {
        q?: string;
        project?: string;
        status?: string;
    };
}

export default function MonitorsIndex({
    monitors,
    projects,
    filters,
}: MonitorsIndexProps) {
    const [q, setQ] = useState(filters.q ?? '');
    const initial = useRef(true);

    const applyFilters = (overrides: Record<string, string | undefined>) => {
        router.get(
            route('monitors.index'),
            {
                q,
                project: filters.project,
                status: filters.status,
                ...overrides,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    useEffect(() => {
        if (initial.current) {
            initial.current = false;
            return;
        }

        const timeout = window.setTimeout(() => {
            applyFilters({ q });
        }, 350);

        return () => window.clearTimeout(timeout);
    }, [q]);

    const hasFilters = Boolean(filters.q || filters.project || filters.status);

    return (
        <AppLayout>
            <Head title="Monitörler" />

            <PageHeader
                title="Monitörler"
                description="HTTP, anahtar kelime, port, SSL ve heartbeat kontrollerin tek yerde."
                actions={
                    <Link href={route('monitors.create')}>
                        <Button>
                            <Plus className="h-4 w-4" />
                            Yeni Monitör
                        </Button>
                    </Link>
                }
            />

            <div className="mb-6 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:flex-row sm:items-center">
                <div className="relative flex-1">
                    <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        type="search"
                        value={q}
                        onChange={(event) => setQ(event.target.value)}
                        placeholder="Monitör adı veya URL ara…"
                        className="w-full pl-9"
                    />
                </div>

                <select
                    value={filters.project ?? ''}
                    onChange={(event) =>
                        applyFilters({ project: event.target.value || undefined })
                    }
                    className="sm:w-44"
                >
                    <option value="">Tüm projeler</option>
                    {projects.map((project) => (
                        <option key={project.id} value={project.id}>
                            {project.name}
                        </option>
                    ))}
                </select>

                <select
                    value={filters.status ?? ''}
                    onChange={(event) =>
                        applyFilters({ status: event.target.value || undefined })
                    }
                    className="sm:w-40"
                >
                    <option value="">Tüm durumlar</option>
                    <option value="up">Çalışıyor</option>
                    <option value="down">Kesinti</option>
                    <option value="pending">Bekliyor</option>
                    <option value="paused">Duraklatıldı</option>
                </select>

                {hasFilters && (
                    <button
                        type="button"
                        onClick={() =>
                            router.get(route('monitors.index'), {}, { preserveScroll: true })
                        }
                        className="inline-flex items-center gap-1 rounded-lg px-2.5 py-2 text-xs font-medium text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                    >
                        <X className="h-3.5 w-3.5" />
                        Temizle
                    </button>
                )}
            </div>

            {monitors.length === 0 ? (
                <EmptyState
                    icon={Activity}
                    title={hasFilters ? 'Sonuç bulunamadı' : 'Henüz monitör yok'}
                    description={
                        hasFilters
                            ? 'Bu filtrelere uyan bir monitör yok. Filtreleri temizlemeyi dene.'
                            : 'İlk monitörünü ekleyerek sitelerini ve servislerini izlemeye başla.'
                    }
                    action={
                        hasFilters ? (
                            <Button
                                variant="secondary"
                                onClick={() => router.get(route('monitors.index'))}
                            >
                                Filtreleri temizle
                            </Button>
                        ) : (
                            <Link href={route('monitors.create')}>
                                <Button>
                                    <Plus className="h-4 w-4" />
                                    Monitör Ekle
                                </Button>
                            </Link>
                        )
                    }
                />
            ) : (
                <>
                    <div className="mb-3 text-xs text-slate-400">
                        {monitors.length} monitör listeleniyor
                    </div>
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {monitors.map((monitor) => (
                            <MonitorCard key={monitor.id} monitor={monitor} />
                        ))}
                    </div>
                </>
            )}
        </AppLayout>
    );
}
