import AppLayout from '@/Layouts/AppLayout';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import EmptyState from '@/Components/ui/EmptyState';
import PageHeader from '@/Components/ui/PageHeader';
import { t } from '@/lib/i18n';
import { formatDateTime, formatDuration, timeAgo } from '@/lib/utils';
import type { Incident, Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import {
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Clock3,
    Timer,
    TriangleAlert,
} from 'lucide-react';

interface IncidentsIndexProps {
    incidents: Paginated<Incident>;
    monitors: Array<{ id: number; name: string }>;
    filters: {
        status?: string;
        monitor?: string;
    };
    stats: {
        total: number;
        open: number;
        avg_duration_seconds: number | null;
        total_downtime_seconds: number;
    };
}

export default function IncidentsIndex({
    incidents,
    monitors,
    filters,
    stats,
}: IncidentsIndexProps) {
    const applyFilters = (overrides: Record<string, string | undefined>) => {
        router.get(
            route('incidents.index'),
            {
                status: filters.status,
                monitor: filters.monitor,
                ...overrides,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const statCards = [
        {
            label: t('Toplam kesinti'),
            value: stats.total.toString(),
            icon: TriangleAlert,
            tone: 'bg-slate-100 text-slate-600',
        },
        {
            label: t('Devam eden'),
            value: stats.open.toString(),
            icon: Clock3,
            tone: 'bg-rose-50 text-rose-600',
        },
        {
            label: t('Ort. süre'),
            value: formatDuration(stats.avg_duration_seconds),
            icon: Timer,
            tone: 'bg-amber-50 text-amber-600',
        },
        {
            label: t('Toplam kesinti süresi'),
            value: formatDuration(stats.total_downtime_seconds),
            icon: CheckCircle2,
            tone: 'bg-emerald-50 text-emerald-600',
        },
    ];

    const pageLinks = incidents.links.filter((link) => {
        const label = link.label.replace(/&laquo;|&raquo;/g, '').trim();

        return label !== '';
    });

    return (
        <AppLayout>
            <Head title={t('Kesintiler')} />

            <PageHeader
                title={t('Kesintiler')}
                description={t('Tüm monitörlerdeki kesinti ve düzelme kayıtları.')}
            />

            <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                {statCards.map((stat) => {
                    const Icon = stat.icon;

                    return (
                        <Card key={stat.label} className="p-4">
                            <div className="flex items-center justify-between">
                                <span className="text-xs text-slate-500">
                                    {stat.label}
                                </span>
                                <span
                                    className={`flex h-8 w-8 items-center justify-center rounded-lg ${stat.tone}`}
                                >
                                    <Icon className="h-4 w-4" />
                                </span>
                            </div>
                            <div className="mt-2 text-xl font-semibold text-slate-900">
                                {stat.value}
                            </div>
                        </Card>
                    );
                })}
            </div>

            <div className="mt-6 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:flex-row">
                <select
                    value={filters.status ?? ''}
                    onChange={(event) =>
                        applyFilters({ status: event.target.value || undefined })
                    }
                    className="sm:w-44"
                >
                    <option value="">{t('Tüm durumlar')}</option>
                    <option value="open">{t('Devam eden')}</option>
                    <option value="resolved">{t('Çözülen')}</option>
                </select>

                <select
                    value={filters.monitor ?? ''}
                    onChange={(event) =>
                        applyFilters({ monitor: event.target.value || undefined })
                    }
                    className="flex-1 sm:max-w-xs"
                >
                    <option value="">{t('Tüm monitörler')}</option>
                    {monitors.map((monitor) => (
                        <option key={monitor.id} value={monitor.id}>
                            {monitor.name}
                        </option>
                    ))}
                </select>

                {(filters.status || filters.monitor) && (
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => router.get(route('incidents.index'))}
                    >
                        {t('Filtreleri temizle')}
                    </Button>
                )}
            </div>

            {incidents.data.length === 0 ? (
                <div className="mt-4">
                    <EmptyState
                        icon={CheckCircle2}
                        title={t('Kesinti bulunamadı')}
                        description={t('Seçili filtrelerde kayıtlı bir kesinti yok. Bu iyi haber.')}
                    />
                </div>
            ) : (
                <Card className="mt-4 overflow-hidden p-0">
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-100 text-sm">
                            <thead className="bg-slate-50/70">
                                <tr className="text-left text-[11px] uppercase tracking-wide text-slate-400">
                                    <th className="px-5 py-3 font-medium">{t('Durum')}</th>
                                    <th className="px-5 py-3 font-medium">{t('Monitör')}</th>
                                    <th className="px-5 py-3 font-medium">{t('Sebep')}</th>
                                    <th className="px-5 py-3 font-medium">{t('Başlangıç')}</th>
                                    <th className="px-5 py-3 font-medium">{t('Süre')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {incidents.data.map((incident) => (
                                    <tr
                                        key={incident.id}
                                        onClick={() =>
                                            router.visit(
                                                route(
                                                    'incidents.show',
                                                    incident.id,
                                                ),
                                            )
                                        }
                                        className="cursor-pointer transition hover:bg-slate-50/60"
                                    >
                                        <td className="whitespace-nowrap px-5 py-3.5">
                                            <span
                                                className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-medium ${
                                                    incident.status === 'open'
                                                        ? 'bg-rose-50 text-rose-700'
                                                        : 'bg-emerald-50 text-emerald-700'
                                                }`}
                                            >
                                                <span
                                                    className={`h-1.5 w-1.5 rounded-full ${
                                                        incident.status === 'open'
                                                            ? 'animate-pulse bg-rose-500'
                                                            : 'bg-emerald-500'
                                                    }`}
                                                />
                                                {incident.status === 'open'
                                                    ? t('Devam ediyor')
                                                    : t('Çözüldü')}
                                            </span>
                                        </td>
                                        <td className="px-5 py-3.5">
                                            {incident.monitor ? (
                                                <Link
                                                    href={route(
                                                        'monitors.show',
                                                        incident.monitor.id,
                                                    )}
                                                    onClick={(event) =>
                                                        event.stopPropagation()
                                                    }
                                                    className="block"
                                                >
                                                    <span className="block font-medium text-slate-800 hover:underline">
                                                        {incident.monitor.name}
                                                    </span>
                                                    <span className="block text-[11px] text-slate-400">
                                                        {incident.monitor.project?.name}
                                                    </span>
                                                    {(incident.assignee_name || incident.acknowledged_at) && (
                                                        <span className="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
                                                            {incident.assignee_name && (
                                                                <span className="font-medium text-slate-600">
                                                                    {incident.assignee_name}
                                                                </span>
                                                            )}
                                                            {incident.acknowledged_at && (
                                                                <span className="inline-flex items-center rounded-full bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700">
                                                                    {t('Onaylandı')}
                                                                </span>
                                                            )}
                                                        </span>
                                                    )}
                                                </Link>
                                            ) : (
                                                '—'
                                            )}
                                        </td>
                                        <td className="max-w-xs px-5 py-3.5">
                                            <div className="truncate text-xs text-slate-600">
                                                {incident.message || '—'}
                                            </div>
                                            {incident.cause && (
                                                <div className="text-[10px] uppercase tracking-wide text-slate-400">
                                                    {incident.cause}
                                                </div>
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-5 py-3.5 text-xs text-slate-500">
                                            {formatDateTime(incident.started_at)}
                                        </td>
                                        <td className="whitespace-nowrap px-5 py-3.5 text-xs font-medium text-slate-700">
                                            {incident.status === 'open' ? (
                                                <span className="text-rose-600">
                                                    {t(':time başladı', {
                                                        time: timeAgo(incident.started_at),
                                                    })}
                                                </span>
                                            ) : (
                                                formatDuration(incident.duration_seconds)
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {incidents.last_page > 1 && (
                        <div className="flex items-center justify-between border-t border-slate-100 px-4 py-3">
                            <span className="text-xs text-slate-400">
                                {incidents.from ?? 0}–{incidents.to ?? 0} /{' '}
                                {incidents.total}
                            </span>
                            <div className="flex items-center gap-1">
                                {pageLinks.map((link, index) => {
                                    const isPrev = index === 0;
                                    const isNext = index === pageLinks.length - 1;
                                    const label = isPrev
                                        ? t('Önceki')
                                        : isNext
                                          ? t('Sonraki')
                                          : link.label;

                                    return (
                                        <button
                                            key={`${link.label}-${index}`}
                                            type="button"
                                            disabled={!link.url || link.active}
                                            onClick={() => link.url && router.get(link.url, {}, { preserveScroll: true })}
                                            className={`inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-medium transition ${
                                                link.active
                                                    ? 'bg-slate-900 text-white'
                                                    : 'text-slate-600 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40'
                                            }`}
                                        >
                                            {isPrev && <ChevronLeft className="h-3 w-3" />}
                                            {label}
                                            {isNext && <ChevronRight className="h-3 w-3" />}
                                        </button>
                                    );
                                })}
                            </div>
                        </div>
                    )}
                </Card>
            )}
        </AppLayout>
    );
}
