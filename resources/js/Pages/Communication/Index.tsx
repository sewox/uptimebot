import AppLayout from '@/Layouts/AppLayout';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import EmptyState from '@/Components/ui/EmptyState';
import PageHeader from '@/Components/ui/PageHeader';
import { Head, Link, router } from '@inertiajs/react';
import {
    BellRing,
    CheckCircle2,
    Globe2,
    TriangleAlert,
    Users,
    Wrench,
} from 'lucide-react';
import { t } from '@/lib/i18n';
import { formatDateTime, formatDuration, timeAgo } from '@/lib/utils';
import type { Incident, NotificationChannel, StatusPage } from '@/types';

interface CommunicationStats {
    open_incidents: number;
    active_subscribers: number;
    active_channels: number;
    maintenance_active: number;
}

interface CommunicationMaintenanceWindow {
    id: number;
    title: string;
    description: string | null;
    starts_at: string | null;
    ends_at: string | null;
    status: 'active' | 'upcoming' | 'finished';
    status_label: string;
    monitor: {
        id: number;
        name: string;
    };
}

interface CommunicationIndexProps {
    stats: CommunicationStats;
    openIncidents: Incident[];
    statusPages: StatusPage[];
    notificationChannels: NotificationChannel[];
    maintenanceWindows: CommunicationMaintenanceWindow[];
}

function IncidentRow({ incident }: { incident: Incident }) {
    const latestUpdate =
        incident.updates[incident.updates.length - 1] ?? null;

    return (
        <Link
            href={route('incidents.show', incident.id)}
            className="block rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3 transition hover:border-slate-300 hover:bg-white"
        >
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="text-sm font-medium text-slate-900">
                            {incident.monitor?.name ?? t('Bilinmeyen monitör')}
                        </span>
                        <span
                            className={`inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                                incident.status === 'open'
                                    ? 'bg-rose-50 text-rose-700'
                                    : 'bg-emerald-50 text-emerald-700'
                            }`}
                        >
                            {incident.status === 'open' ? (
                                <TriangleAlert className="h-2.5 w-2.5" />
                            ) : (
                                <CheckCircle2 className="h-2.5 w-2.5" />
                            )}
                            {incident.status === 'open'
                                ? t('Devam ediyor')
                                : t('Çözüldü')}
                        </span>
                    </div>
                    <p className="mt-1 text-xs leading-5 text-slate-600">
                        {incident.message ?? t('Bilinmeyen hata')}
                    </p>
                    {latestUpdate && (
                        <p className="mt-1.5 text-[11px] leading-5 text-slate-500">
                            <span className="font-semibold text-slate-600">
                                {t('Son güncelleme')} ·{' '}
                                {latestUpdate.status_label}:
                            </span>{' '}
                            {latestUpdate.body}
                        </p>
                    )}
                    <div className="mt-1.5 text-[11px] text-slate-400">
                        {formatDateTime(incident.started_at)}
                        {incident.status === 'open' &&
                            ` · ${t(':time sürüyor', {
                                time: timeAgo(incident.started_at),
                            })}`}
                        {incident.status === 'resolved' &&
                            ` · ${formatDuration(incident.duration_seconds)}`}
                    </div>
                </div>
            </div>
        </Link>
    );
}

export default function CommunicationIndex({
    stats,
    openIncidents,
    statusPages,
    notificationChannels,
    maintenanceWindows,
}: CommunicationIndexProps) {
    const statCards = [
        {
            label: 'Açık Kesinti',
            value: stats.open_incidents,
            icon: TriangleAlert,
            tone: 'bg-rose-50 text-rose-600',
            href: route('incidents.index'),
        },
        {
            label: 'Aktif Abone',
            value: stats.active_subscribers,
            icon: Users,
            tone: 'bg-emerald-50 text-emerald-600',
            href: route('status-pages.index'),
        },
        {
            label: 'Aktif Kanal',
            value: stats.active_channels,
            icon: BellRing,
            tone: 'bg-sky-50 text-sky-600',
            href: route('notifications.index'),
        },
        {
            label: 'Aktif Bakım',
            value: stats.maintenance_active,
            icon: Wrench,
            tone: 'bg-amber-50 text-amber-600',
            href: route('maintenance-windows.index'),
        },
    ];

    return (
        <AppLayout>
            <Head title={t('İletişim')} />

            <PageHeader
                title={t('İletişim')}
                description={t(
                    'Kesinti akışları, durum sayfası aboneleri ve bildirim kanallarını tek yerden takip et.',
                )}
                backHref={route('dashboard')}
                backLabel={t('Genel Bakış')}
            />

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {statCards.map((stat) => {
                    const StatIcon = stat.icon;

                    return (
                        <Link
                            key={stat.label}
                            href={stat.href}
                            className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-slate-300"
                        >
                            <div className="flex items-center justify-between">
                                <span className="text-xs font-medium text-slate-500">
                                    {t(stat.label)}
                                </span>
                                <span
                                    className={`flex h-9 w-9 items-center justify-center rounded-xl ${stat.tone}`}
                                >
                                    <StatIcon className="h-4 w-4" />
                                </span>
                            </div>
                            <div className="mt-3 text-2xl font-semibold text-slate-900">
                                {stat.value}
                            </div>
                        </Link>
                    );
                })}
            </div>

            <div className="mt-6 space-y-5">
                <Card>
                    <div className="flex items-center justify-between">
                        <div>
                            <h2 className="text-sm font-semibold text-slate-900">
                                {t('Kesinti yönetimi')}
                            </h2>
                            <p className="mt-0.5 text-xs text-slate-500">
                                {t('Şu an açık olan kesintiler ve son güncellemeleri.')}
                            </p>
                        </div>
                        <Button
                            variant="secondary"
                            size="sm"
                            onClick={() => router.visit(route('incidents.index'))}
                        >
                            {t('Tümünü gör')}
                        </Button>
                    </div>

                    <div className="mt-4">
                        {openIncidents.length === 0 ? (
                            <EmptyState
                                icon={CheckCircle2}
                                title={t('Açık kesinti yok')}
                                description={t(
                                    'Şu anda izleme ekibinin ilgilendiği bir kesinti bulunmuyor.',
                                )}
                            />
                        ) : (
                            <div className="space-y-3">
                                {openIncidents.map((incident) => (
                                    <IncidentRow
                                        key={incident.id}
                                        incident={incident}
                                    />
                                ))}
                            </div>
                        )}
                    </div>
                </Card>

                <Card>
                    <div className="flex items-center justify-between">
                        <div>
                            <h2 className="text-sm font-semibold text-slate-900">
                                {t('Durum sayfaları ve aboneler')}
                            </h2>
                            <p className="mt-0.5 text-xs text-slate-500">
                                {t(
                                    'Her durum sayfasının abone kitlesi ve yayın durumu.',
                                )}
                            </p>
                        </div>
                        <Button
                            variant="secondary"
                            size="sm"
                            onClick={() =>
                                router.visit(route('status-pages.index'))
                            }
                        >
                            {t('Durum sayfalarını yönet')}
                        </Button>
                    </div>

                    <div className="mt-4 space-y-3">
                        {statusPages.length === 0 ? (
                            <EmptyState
                                icon={Globe2}
                                title={t('Durum sayfası yok')}
                                description={t(
                                    'Henüz yayınlanmış bir durum sayfası oluşturmadınız.',
                                )}
                            />
                        ) : (
                            statusPages.map((page) => (
                                <Link
                                    key={page.id}
                                    href={route('status-pages.edit', page.id)}
                                    className="block rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3 transition hover:border-slate-300 hover:bg-white"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="text-sm font-medium text-slate-900">
                                                    {page.name}
                                                </span>
                                                <span
                                                    className={`inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                                                        page.is_published
                                                            ? 'bg-emerald-50 text-emerald-700'
                                                            : 'bg-slate-100 text-slate-500'
                                                    }`}
                                                >
                                                    {page.is_published
                                                        ? t('Yayınlıyor')
                                                        : t('Taslak')}
                                                </span>
                                            </div>
                                            <div className="mt-1 text-[11px] text-slate-400">
                                                /status/{page.slug} ·{' '}
                                                {t(':count monitör', {
                                                    count:
                                                        page.monitors_count ?? 0,
                                                })}{' '}
                                                ·{' '}
                                                {t(':count abone', {
                                                    count:
                                                        page.subscribers_count ??
                                                        0,
                                                })}
                                            </div>
                                        </div>
                                    </div>
                                </Link>
                            ))
                        )}
                    </div>
                </Card>

                <div className="grid gap-5 lg:grid-cols-2">
                    <Card>
                        <div className="flex items-center justify-between">
                            <div>
                                <h2 className="text-sm font-semibold text-slate-900">
                                    {t('Bildirim kanalları')}
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-500">
                                    {t('Aktif ve geçici bildirim kanalları.')}
                                </p>
                            </div>
                            <Button
                                variant="secondary"
                                size="sm"
                                onClick={() =>
                                    router.visit(route('notifications.index'))
                                }
                            >
                                {t('Kanalları yönet')}
                            </Button>
                        </div>

                        <div className="mt-4 space-y-3">
                            {notificationChannels.length === 0 ? (
                                <EmptyState
                                    icon={BellRing}
                                    title={t('Bildirim kanalı yok')}
                                    description={t(
                                        'Henüz bildirim kanalı oluşturmadınız.',
                                    )}
                                />
                            ) : (
                                notificationChannels.map((channel) => (
                                    <Link
                                        key={channel.id}
                                        href={route('notifications.edit', channel.id)}
                                        className="block rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3 transition hover:border-slate-300 hover:bg-white"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div className="min-w-0">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <span className="text-sm font-medium text-slate-900">
                                                        {channel.name}
                                                    </span>
                                                    <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600">
                                                        {channel.type_label}
                                                    </span>
                                                </div>
                                                <div className="mt-1 text-[11px] leading-5 text-slate-500">
                                                    {channel.summary}
                                                </div>
                                            </div>
                                            <span
                                                className={`inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                                                    channel.is_active
                                                        ? 'bg-emerald-50 text-emerald-700'
                                                        : 'bg-slate-100 text-slate-500'
                                                }`}
                                            >
                                                {channel.is_active
                                                    ? t('Aktif')
                                                    : t('Pasif')}
                                            </span>
                                        </div>
                                    </Link>
                                ))
                            )}
                        </div>
                    </Card>

                    <Card>
                        <div className="flex items-center justify-between">
                            <div>
                                <h2 className="text-sm font-semibold text-slate-900">
                                    {t('Planlı bakım')}
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-500">
                                    {t('Devam eden veya yaklaşan bakım pencereleri.')}
                                </p>
                            </div>
                            <Button
                                variant="secondary"
                                size="sm"
                                onClick={() =>
                                    router.visit(
                                        route('maintenance-windows.index'),
                                    )
                                }
                            >
                                {t('Bakımı yönet')}
                            </Button>
                        </div>

                        <div className="mt-4 space-y-3">
                            {maintenanceWindows.length === 0 ? (
                                <EmptyState
                                    icon={Wrench}
                                    title={t('Devam eden bakım yok')}
                                    description={t('Şu anda planlı bakım penceresi aktif değil.')}
                                />
                            ) : (
                                maintenanceWindows.map((window) => (
                                    <div
                                        key={window.id}
                                        className="rounded-xl border border-amber-200 bg-amber-50/60 px-4 py-3"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div className="min-w-0">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <span className="text-sm font-medium text-slate-900">
                                                        {window.title}
                                                    </span>
                                                    <span
                                                        className={`inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                                                            window.status === 'active'
                                                                ? 'bg-amber-100 text-amber-700'
                                                                : 'bg-sky-50 text-sky-700'
                                                        }`}
                                                    >
                                                        {window.status_label}
                                                    </span>
                                                </div>
                                                <div className="mt-1 text-[11px] text-slate-500">
                                                    {window.monitor.name}
                                                </div>
                                                <div className="mt-1 text-[11px] text-slate-400">
                                                    {formatDateTime(window.starts_at)} →{' '}
                                                    {formatDateTime(window.ends_at)}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}
