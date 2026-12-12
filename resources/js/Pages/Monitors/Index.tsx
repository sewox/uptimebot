import AppLayout from '@/Layouts/AppLayout';
import MonitorGroups from '@/Components/MonitorGroups';
import Button from '@/Components/ui/Button';
import EmptyState from '@/Components/ui/EmptyState';
import PageHeader from '@/Components/ui/PageHeader';
import { t } from '@/lib/i18n';
import type { Monitor, Project } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import {
    Activity,
    BookmarkPlus,
    Pause,
    Play,
    Plus,
    RefreshCw,
    Search,
    Trash2,
    X,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

interface TagOption {
    id: number;
    name: string;
    monitors_count: number;
}

interface SavedView {
    id: number;
    name: string;
    filters: {
        q?: string;
        project?: number | string;
        status?: string;
        tag?: string;
    };
}

interface MonitorsIndexProps {
    monitors: Monitor[];
    projects: Project[];
    tags: TagOption[];
    savedViews: SavedView[];
    filters: {
        q?: string;
        project?: string;
        status?: string;
        tag?: string;
    };
}

type BulkAction = 'pause' | 'resume' | 'check' | 'delete' | 'assign_project';

export default function MonitorsIndex({
    monitors,
    projects,
    tags,
    savedViews,
    filters,
}: MonitorsIndexProps) {
    const [q, setQ] = useState(filters.q ?? '');
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [bulkProjectId, setBulkProjectId] = useState<string>('');
    const [savingView, setSavingView] = useState(false);
    const [viewName, setViewName] = useState('');
    const [activeViewId, setActiveViewId] = useState<number | null>(null);
    const initial = useRef(true);

    const applyFilters = (overrides: Record<string, string | undefined>) => {
        router.get(
            route('monitors.index'),
            {
                q,
                project: filters.project,
                status: filters.status,
                tag: filters.tag,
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

    const hasFilters = Boolean(filters.q || filters.project || filters.status || filters.tag);

    const toggleSelect = (id: number): void => {
        setSelectedIds((previous) =>
            previous.includes(id)
                ? previous.filter((item) => item !== id)
                : [...previous, id],
        );
    };

    const runBulk = (action: BulkAction): void => {
        if (action === 'delete' && !window.confirm(t('Seçili monitörler kalıcı olarak silinecek. Emin misin?'))) {
            return;
        }

        router.post(
            route('monitors.bulk'),
            {
                action,
                monitor_ids: selectedIds,
                project_id: action === 'assign_project' && bulkProjectId !== '' ? Number(bulkProjectId) : null,
            },
            {
                preserveScroll: true,
                onSuccess: () => setSelectedIds([]),
            },
        );
    };

    const applySavedView = (view: SavedView): void => {
        setActiveViewId(view.id);
        setQ(view.filters.q ?? '');
        router.get(
            route('monitors.index'),
            {
                q: view.filters.q || undefined,
                project: view.filters.project || undefined,
                status: view.filters.status || undefined,
                tag: view.filters.tag || undefined,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const saveCurrentView = (): void => {
        if (!viewName.trim()) {
            return;
        }

        router.post(
            route('monitors.saved-views.store'),
            {
                name: viewName.trim(),
                filters: {
                    q: q || undefined,
                    project: filters.project || undefined,
                    status: filters.status || undefined,
                    tag: filters.tag || undefined,
                },
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSavingView(false);
                    setViewName('');
                },
            },
        );
    };

    const deleteActiveView = (): void => {
        if (activeViewId === null) {
            return;
        }

        router.delete(route('monitors.saved-views.destroy', activeViewId), {
            preserveScroll: true,
            onSuccess: () => setActiveViewId(null),
        });
    };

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

                <select
                    value={filters.tag ?? ''}
                    onChange={(event) =>
                        applyFilters({ tag: event.target.value || undefined })
                    }
                    className="sm:w-40"
                >
                    <option value="">{t('Tüm etiketler')}</option>
                    {tags.map((tag) => (
                        <option key={tag.id} value={tag.name}>
                            #{tag.name} ({tag.monitors_count})
                        </option>
                    ))}
                </select>

                <div className="flex shrink-0 items-center gap-1">
                    <select
                        value={activeViewId ?? ''}
                        onChange={(event) => {
                            const view = savedViews.find(
                                (item) => item.id === Number(event.target.value),
                            );
                            if (view) {
                                applySavedView(view);
                            }
                        }}
                        className="max-w-44"
                        aria-label={t('Kayıtlı görünümler')}
                    >
                        <option value="">{t('Kayıtlı görünümler')}</option>
                        {savedViews.map((view) => (
                            <option key={view.id} value={view.id}>
                                {view.name}
                            </option>
                        ))}
                    </select>
                    {activeViewId !== null && (
                        <button
                            type="button"
                            onClick={deleteActiveView}
                            title={t('Kayıtlı görünümü sil')}
                            className="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                        >
                            <Trash2 className="h-4 w-4" />
                        </button>
                    )}
                    <button
                        type="button"
                        onClick={() => setSavingView((value) => !value)}
                        className="inline-flex items-center gap-1 rounded-lg px-2.5 py-2 text-xs font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-800"
                    >
                        <BookmarkPlus className="h-3.5 w-3.5" />
                        {t('Görünümü kaydet')}
                    </button>
                </div>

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

            {savingView && (
                <div className="mb-6 flex flex-col gap-2 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:flex-row sm:items-center">
                    <input
                        type="text"
                        value={viewName}
                        onChange={(event) => setViewName(event.target.value)}
                        placeholder={t('Görünüm adı')}
                        className="w-full sm:max-w-xs"
                        autoFocus
                    />
                    <Button size="sm" onClick={saveCurrentView}>
                        {t('Kaydet')}
                    </Button>
                    <Button
                        variant="secondary"
                        size="sm"
                        onClick={() => {
                            setSavingView(false);
                            setViewName('');
                        }}
                    >
                        {t('Vazgeç')}
                    </Button>
                </div>
            )}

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

                    <MonitorGroups
                        monitors={monitors}
                        selectable
                        selectedIds={selectedIds}
                        onToggleSelect={toggleSelect}
                    />
                </>
            )}

            {selectedIds.length > 0 && (
                <div className="pointer-events-none fixed inset-x-0 bottom-5 z-50 flex justify-center px-4">
                    <div className="pointer-events-auto flex flex-wrap items-center justify-center gap-2 rounded-2xl bg-slate-900 px-4 py-3 text-white shadow-xl">
                        <span className="text-xs font-semibold">
                            {t(':count seçili', { count: selectedIds.length })}
                        </span>
                        <button
                            type="button"
                            onClick={() => runBulk('pause')}
                            className="inline-flex items-center gap-1.5 rounded-lg bg-slate-800 px-2.5 py-1.5 text-xs font-medium transition hover:bg-slate-700"
                        >
                            <Pause className="h-3.5 w-3.5" />
                            {t('Duraklat')}
                        </button>
                        <button
                            type="button"
                            onClick={() => runBulk('resume')}
                            className="inline-flex items-center gap-1.5 rounded-lg bg-slate-800 px-2.5 py-1.5 text-xs font-medium transition hover:bg-slate-700"
                        >
                            <Play className="h-3.5 w-3.5" />
                            {t('Devam et')}
                        </button>
                        <button
                            type="button"
                            onClick={() => runBulk('check')}
                            className="inline-flex items-center gap-1.5 rounded-lg bg-slate-800 px-2.5 py-1.5 text-xs font-medium transition hover:bg-slate-700"
                        >
                            <RefreshCw className="h-3.5 w-3.5" />
                            {t('Kontrol et')}
                        </button>
                        <span className="inline-flex items-center gap-1.5">
                            <select
                                value={bulkProjectId}
                                onChange={(event) => setBulkProjectId(event.target.value)}
                                className="rounded-lg border-slate-700 bg-slate-800 py-1.5 text-xs text-white"
                                aria-label={t('Proje')}
                            >
                                <option value="">{t('Projeye bağlı olmayanlar')}</option>
                                {projects.map((project) => (
                                    <option key={project.id} value={project.id}>
                                        {project.name}
                                    </option>
                                ))}
                            </select>
                            <button
                                type="button"
                                onClick={() => runBulk('assign_project')}
                                className="inline-flex items-center gap-1.5 rounded-lg bg-slate-800 px-2.5 py-1.5 text-xs font-medium transition hover:bg-slate-700"
                            >
                                {t('Projeye taşı')}
                            </button>
                        </span>
                        <button
                            type="button"
                            onClick={() => runBulk('delete')}
                            className="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-2.5 py-1.5 text-xs font-medium transition hover:bg-rose-500"
                        >
                            <Trash2 className="h-3.5 w-3.5" />
                            {t('Sil')}
                        </button>
                        <button
                            type="button"
                            onClick={() => setSelectedIds([])}
                            aria-label={t('Seçimi temizle')}
                            className="rounded-lg p-1.5 text-slate-300 transition hover:bg-slate-800 hover:text-white"
                        >
                            <X className="h-4 w-4" />
                        </button>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
