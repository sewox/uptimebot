import AppLayout from '@/Layouts/AppLayout';
import MonitorCard from '@/Components/MonitorCard';
import Button from '@/Components/ui/Button';
import EmptyState from '@/Components/ui/EmptyState';
import PageHeader from '@/Components/ui/PageHeader';
import { t } from '@/lib/i18n';
import type { Monitor, Project } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { Activity, ChevronDown, ChevronRight, FolderOpen, Plus, Search, X } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';

interface MonitorsIndexProps {
    monitors: Monitor[];
    projects: Project[];
    filters: {
        q?: string;
        project?: string;
        status?: string;
    };
}

const GROUPED_KEY = 'uptimebot:monitors-grouped';
const COLLAPSED_KEY = 'uptimebot:monitors-collapsed';

function readStored<T>(key: string, fallback: T): T {
    try {
        const raw = window.localStorage.getItem(key);

        return raw === null ? fallback : (JSON.parse(raw) as T);
    } catch {
        return fallback;
    }
}

interface MonitorGroup {
    key: string;
    name: string;
    color: string | null;
    monitors: Monitor[];
    downCount: number;
}

export default function MonitorsIndex({
    monitors,
    projects,
    filters,
}: MonitorsIndexProps) {
    const [q, setQ] = useState(filters.q ?? '');
    const [grouped, setGrouped] = useState<boolean>(() =>
        readStored(GROUPED_KEY, true),
    );
    const [collapsed, setCollapsed] = useState<string[]>(() =>
        readStored<string[]>(COLLAPSED_KEY, []),
    );
    const initial = useRef(true);

    useEffect(() => {
        try {
            window.localStorage.setItem(GROUPED_KEY, JSON.stringify(grouped));
        } catch {
            // Tercih kaydedilemese de sayfa çalışmaya devam etsin.
        }
    }, [grouped]);

    const toggleGroup = (key: string): void => {
        setCollapsed((previous) => {
            const next = previous.includes(key)
                ? previous.filter((item) => item !== key)
                : [...previous, key];

            try {
                window.localStorage.setItem(COLLAPSED_KEY, JSON.stringify(next));
            } catch {
                // yok say
            }

            return next;
        });
    };

    const groups = useMemo<MonitorGroup[]>(() => {
        const byProject = (projectId: number): Monitor[] =>
            monitors.filter((monitor) => monitor.project?.id === projectId);
        const countDown = (items: Monitor[]): number =>
            items.filter((monitor) => monitor.is_active && monitor.status === 'down').length;

        const result: MonitorGroup[] = projects
            .map((project) => ({
                key: String(project.id),
                name: project.name,
                color: project.color,
                monitors: byProject(project.id),
                downCount: 0,
            }))
            .filter((group) => group.monitors.length > 0);

        result.forEach((group) => {
            group.downCount = countDown(group.monitors);
        });

        const withoutProject = monitors.filter((monitor) => !monitor.project);

        if (withoutProject.length > 0) {
            result.push({
                key: 'none',
                name: t('Projeye bağlı olmayanlar'),
                color: null,
                monitors: withoutProject,
                downCount: countDown(withoutProject),
            });
        }

        return result;
    }, [monitors, projects]);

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
            <Head title={t('Monitörler')} />

            <PageHeader
                title={t('Monitörler')}
                description={t('HTTP, anahtar kelime, port, SSL ve heartbeat kontrollerin tek yerde.')}
                actions={
                    <Link href={route('monitors.create')}>
                        <Button>
                            <Plus className="h-4 w-4" />
                            {t('Yeni Monitör')}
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
                        placeholder={t('Monitör adı veya URL ara…')}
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
                    <option value="">{t('Tüm projeler')}</option>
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
                    <option value="">{t('Tüm durumlar')}</option>
                    <option value="up">{t('Çalışıyor')}</option>
                    <option value="down">{t('Kesinti')}</option>
                    <option value="pending">{t('Bekliyor')}</option>
                    <option value="paused">{t('Duraklatıldı')}</option>
                </select>

                <button
                    type="button"
                    onClick={() => setGrouped((value) => !value)}
                    aria-pressed={grouped}
                    className={`inline-flex shrink-0 items-center gap-1.5 rounded-lg px-2.5 py-2 text-xs font-medium transition ${
                        grouped
                            ? 'bg-slate-900 text-white hover:bg-slate-800'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-800'
                    }`}
                >
                    <FolderOpen className="h-3.5 w-3.5" />
                    {t('Projeye göre grupla')}
                </button>

                {hasFilters && (
                    <button
                        type="button"
                        onClick={() =>
                            router.get(route('monitors.index'), {}, { preserveScroll: true })
                        }
                        className="inline-flex items-center gap-1 rounded-lg px-2.5 py-2 text-xs font-medium text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                    >
                        <X className="h-3.5 w-3.5" />
                        {t('Temizle')}
                    </button>
                )}
            </div>

            {monitors.length === 0 ? (
                <EmptyState
                    icon={Activity}
                    title={hasFilters ? t('Sonuç bulunamadı') : t('Henüz monitör yok')}
                    description={
                        hasFilters
                            ? t('Bu filtrelere uyan bir monitör yok. Filtreleri temizlemeyi dene.')
                            : t('İlk monitörünü ekleyerek sitelerini ve servislerini izlemeye başla.')
                    }
                    action={
                        hasFilters ? (
                            <Button
                                variant="secondary"
                                onClick={() => router.get(route('monitors.index'))}
                            >
                                {t('Filtreleri temizle')}
                            </Button>
                        ) : (
                            <Link href={route('monitors.create')}>
                                <Button>
                                    <Plus className="h-4 w-4" />
                                    {t('Monitör Ekle')}
                                </Button>
                            </Link>
                        )
                    }
                />
            ) : (
                <>
                    <div className="mb-3 text-xs text-slate-400">
                        {t(':count monitör listeleniyor', { count: monitors.length })}
                    </div>

                    {grouped ? (
                        <div className="space-y-6">
                            {groups.map((group) => {
                                const isCollapsed = collapsed.includes(group.key);

                                return (
                                    <section key={group.key}>
                                        <button
                                            type="button"
                                            onClick={() => toggleGroup(group.key)}
                                            aria-expanded={!isCollapsed}
                                            className="mb-3 flex w-full items-center gap-2 text-left"
                                        >
                                            {isCollapsed ? (
                                                <ChevronRight className="h-4 w-4 shrink-0 text-slate-400" />
                                            ) : (
                                                <ChevronDown className="h-4 w-4 shrink-0 text-slate-400" />
                                            )}
                                            {group.color && (
                                                <span
                                                    className="h-2.5 w-2.5 shrink-0 rounded-full"
                                                    style={{ backgroundColor: group.color }}
                                                />
                                            )}
                                            <span className="text-sm font-semibold text-slate-900">
                                                {group.name}
                                            </span>
                                            <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                                {t(':count monitör', {
                                                    count: group.monitors.length,
                                                })}
                                            </span>
                                            {group.downCount > 0 && (
                                                <span className="inline-flex items-center gap-1 text-[11px] font-medium text-rose-600">
                                                    <span className="h-1.5 w-1.5 rounded-full bg-rose-500" />
                                                    {t(':count kesinti', {
                                                        count: group.downCount,
                                                    })}
                                                </span>
                                            )}
                                        </button>

                                        {!isCollapsed && (
                                            <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                                                {group.monitors.map((monitor) => (
                                                    <MonitorCard key={monitor.id} monitor={monitor} />
                                                ))}
                                            </div>
                                        )}
                                    </section>
                                );
                            })}
                        </div>
                    ) : (
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                            {monitors.map((monitor) => (
                                <MonitorCard key={monitor.id} monitor={monitor} />
                            ))}
                        </div>
                    )}
                </>
            )}
        </AppLayout>
    );
}
