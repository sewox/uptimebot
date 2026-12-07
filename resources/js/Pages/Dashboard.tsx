import AppLayout from '@/Layouts/AppLayout';
import MonitorCard from '@/Components/MonitorCard';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import EmptyState from '@/Components/ui/EmptyState';
import PageHeader from '@/Components/ui/PageHeader';
import { formatDateTime, formatDuration, formatTime, timeAgo } from '@/lib/utils';
import type { Incident, Monitor, PageProps } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Activity,
    ArrowUpRight,
    CircleCheck,
    Clock3,
    Download,
    Gauge,
    Package,
    Plus,
    RefreshCw,
    TriangleAlert,
} from 'lucide-react';
import { useEffect, useState } from 'react';

interface DashboardProps {
    monitors: Monitor[];
    stats: {
        total: number;
        up: number;
        down: number;
        pending: number;
        maintenance: number;
        paused: number;
        checks_24h: number;
        avg_response_time_ms: number | null;
        incidents_30d: number;
        avg_incident_duration_seconds: number | null;
    };
    openIncidents: Incident[];
    recentIncidents: Incident[];
    serverTime: string;
    update: {
        current_version: string;
        latest_version: string | null;
        available: boolean;
    };
}

export default function Dashboard({
    monitors,
    stats,
    openIncidents,
    recentIncidents,
    serverTime,
    update,
}: DashboardProps) {
    const { auth } = usePage<PageProps>().props;
    const [checkingUpdates, setCheckingUpdates] = useState(false);
    const [updatingApp, setUpdatingApp] = useState(false);

    const checkForUpdates = (): void => {
        setCheckingUpdates(true);
        router.post(
            route('updates.check'),
            {},
            {
                preserveScroll: true,
                onFinish: () => setCheckingUpdates(false),
            },
        );
    };

    const applyUpdate = (): void => {
        setUpdatingApp(true);
        router.post(
            route('updates.apply'),
            {},
            {
                preserveScroll: true,
                onFinish: () => setUpdatingApp(false),
            },
        );
    };

    const refresh = () => {
        router.reload({
            only: ['monitors', 'stats', 'openIncidents', 'recentIncidents', 'serverTime'],
        });
    };

    useEffect(() => {
        const interval = window.setInterval(() => {
            if (document.visibilityState === 'visible') {
                refresh();
            }
        }, 30_000);

        return () => window.clearInterval(interval);
    }, []);

    const statCards = [
        {
            label: 'Toplam Monitör',
            value: stats.total.toString(),
            hint: `${stats.paused} duraklatıldı`,
            icon: Activity,
            tone: 'text-slate-600 bg-slate-100',
        },
        {
            label: 'Çalışıyor',
            value: stats.up.toString(),
            hint:
                stats.pending > 0
                    ? `${stats.pending} bekliyor`
                    : stats.maintenance > 0
                      ? `${stats.maintenance} bakımda`
                      : 'Tümü sağlıklı',
            icon: CircleCheck,
            tone: 'text-emerald-600 bg-emerald-50',
        },
        {
            label: 'Kesinti',
            value: stats.down.toString(),
            hint:
                stats.maintenance > 0 && stats.down === 0
                    ? `${stats.maintenance} planlı bakım`
                    : stats.down > 0
                      ? 'Müdahale gerekiyor'
                      : 'Kesinti yok',
            icon: TriangleAlert,
            tone: 'text-rose-600 bg-rose-50',
        },
        {
            label: 'Ort. Yanıt',
            value:
                stats.avg_response_time_ms === null
                    ? '—'
                    : `${stats.avg_response_time_ms} ms`,
            hint: `Son 24 saat · ${stats.checks_24h} kontrol`,
            icon: Gauge,
            tone: 'text-sky-600 bg-sky-50',
        },
    ];

    return (
        <AppLayout>
            <Head title="Genel Bakış" />

            <PageHeader
                title="Genel Bakış"
                description="Tüm projelerinin ve monitörlerinin anlık durumu."
                actions={
                    <>
                        <span className="hidden text-xs text-slate-400 sm:inline">
                            Güncellendi {timeAgo(serverTime)}
                        </span>
                        <Button variant="secondary" size="sm" onClick={refresh}>
                            <RefreshCw className="h-3.5 w-3.5" />
                            Yenile
                        </Button>
                        <Link href={route('monitors.create')}>
                            <Button size="sm">
                                <Plus className="h-3.5 w-3.5" />
                                Yeni Monitör
                            </Button>
                        </Link>
                    </>
                }
            />

            <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                {statCards.map((stat) => {
                    const Icon = stat.icon;

                    return (
                        <Card key={stat.label} className="p-4 sm:p-5">
                            <div className="flex items-center justify-between">
                                <span className="text-xs font-medium text-slate-500">
                                    {stat.label}
                                </span>
                                <span
                                    className={`flex h-8 w-8 items-center justify-center rounded-lg ${stat.tone}`}
                                >
                                    <Icon className="h-4 w-4" />
                                </span>
                            </div>
                            <div className="mt-3 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                                {stat.value}
                            </div>
                            <div className="mt-1 text-[11px] text-slate-400">{stat.hint}</div>
                        </Card>
                    );
                })}
            </div>

            {auth.user?.is_admin && (
                <Card className="mt-6">
                    <div className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div className="flex items-start gap-3">
                            <span
                                className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-lg ${
                                    update.available
                                        ? 'bg-amber-50 text-amber-600'
                                        : 'bg-slate-100 text-slate-500'
                                }`}
                            >
                                <Package className="h-4 w-4" />
                            </span>
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <h2 className="text-sm font-semibold text-slate-900">
                                        Uygulama Güncellemesi
                                    </h2>
                                    {update.available ? (
                                        <span className="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-700">
                                            Yeni sürüm
                                        </span>
                                    ) : update.latest_version === null ? (
                                        <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-500">
                                            Kontrol edilmedi
                                        </span>
                                    ) : (
                                        <span className="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-emerald-700">
                                            Güncel
                                        </span>
                                    )}
                                </div>
                                <p className="mt-1 text-xs text-slate-500">
                                    Mevcut sürüm:{' '}
                                    <span className="font-medium text-slate-700">
                                        v{update.current_version}
                                    </span>
                                    {update.latest_version && (
                                        <>
                                            {' · '}Bilinen son sürüm:{' '}
                                            <span className="font-medium text-slate-700">
                                                v{update.latest_version}
                                            </span>
                                        </>
                                    )}
                                    {' · '}Otomatik kontrol haftalık olarak çalışır.
                                </p>
                            </div>
                        </div>

                        <div className="flex shrink-0 items-center gap-2">
                            <Button
                                variant="secondary"
                                size="sm"
                                loading={checkingUpdates}
                                onClick={checkForUpdates}
                            >
                                <RefreshCw className="h-3.5 w-3.5" />
                                Güncellemeleri Kontrol Et
                            </Button>
                            <Button size="sm" loading={updatingApp} onClick={applyUpdate}>
                                <Download className="h-3.5 w-3.5" />
                                Şimdi Güncelle
                            </Button>
                        </div>
                    </div>
                </Card>
            )}

            {openIncidents.length > 0 && (
                <Card className="mt-6 border-rose-200 bg-rose-50/50">
                    <div className="flex items-center gap-2 text-sm font-semibold text-rose-800">
                        <TriangleAlert className="h-4 w-4" />
                        Devam eden kesintiler
                    </div>
                    <div className="mt-4 space-y-3">
                        {openIncidents.map((incident) => (
                            <div
                                key={incident.id}
                                className="flex flex-col gap-2 rounded-xl border border-rose-100 bg-white px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div className="min-w-0">
                                    <div className="flex items-center gap-2">
                                        <span className="h-2 w-2 animate-pulse rounded-full bg-rose-500" />
                                        <span className="truncate text-sm font-medium text-slate-900">
                                            {incident.monitor?.name}
                                        </span>
                                        <span className="text-xs text-slate-400">
                                            {incident.monitor?.project?.name}
                                        </span>
                                    </div>
                                    <p className="mt-1 truncate text-xs text-slate-500">
                                        {incident.message || 'Bilinmeyen hata'}
                                    </p>
                                </div>
                                <div className="flex items-center gap-3 text-xs text-slate-500">
                                    <span className="inline-flex items-center gap-1">
                                        <Clock3 className="h-3 w-3" />
                                        {timeAgo(incident.started_at)}
                                    </span>
                                    <Link
                                        href={route('incidents.index')}
                                        className="inline-flex items-center gap-1 font-medium text-rose-700 hover:text-rose-900"
                                    >
                                        Detay
                                        <ArrowUpRight className="h-3 w-3" />
                                    </Link>
                                </div>
                            </div>
                        ))}
                    </div>
                </Card>
            )}

            <div className="mt-8 flex items-center justify-between">
                <h2 className="text-sm font-semibold text-slate-900">Monitörler</h2>
                <Link
                    href={route('monitors.index')}
                    className="text-xs font-medium text-slate-500 hover:text-slate-900"
                >
                    Tümünü gör →
                </Link>
            </div>

            {monitors.length === 0 ? (
                <div className="mt-3">
                    <EmptyState
                        icon={Activity}
                        title="Henüz monitör yok"
                        description="İlk monitörünü ekleyerek sitelerini ve servislerini izlemeye başla."
                        action={
                            <Link href={route('monitors.create')}>
                                <Button>
                                    <Plus className="h-4 w-4" />
                                    Monitör Ekle
                                </Button>
                            </Link>
                        }
                    />
                </div>
            ) : (
                <div className="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {monitors.map((monitor) => (
                        <MonitorCard key={monitor.id} monitor={monitor} />
                    ))}
                </div>
            )}

            <div className="mt-8 grid gap-4 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <div className="flex items-center justify-between">
                        <h2 className="text-sm font-semibold text-slate-900">
                            Son kesintiler
                        </h2>
                        <span className="text-xs text-slate-400">
                            30 günde {stats.incidents_30d} kesinti
                        </span>
                    </div>

                    {recentIncidents.length === 0 ? (
                        <p className="mt-6 text-sm text-slate-400">
                            Henüz kayıtlı kesinti yok. Umarım böyle kalır.
                        </p>
                    ) : (
                        <div className="mt-4 divide-y divide-slate-100">
                            {recentIncidents.map((incident) => (
                                <div
                                    key={incident.id}
                                    className="flex items-center justify-between gap-4 py-3"
                                >
                                    <div className="flex min-w-0 items-center gap-3">
                                        <span
                                            className={`h-2 w-2 shrink-0 rounded-full ${
                                                incident.status === 'open'
                                                    ? 'bg-rose-500'
                                                    : 'bg-emerald-500'
                                            }`}
                                        />
                                        <div className="min-w-0">
                                            <div className="truncate text-sm font-medium text-slate-800">
                                                {incident.monitor?.name}
                                            </div>
                                            <div className="truncate text-xs text-slate-400">
                                                {formatDateTime(incident.started_at)} ·{' '}
                                                {incident.message || '—'}
                                            </div>
                                        </div>
                                    </div>
                                    <div className="shrink-0 text-right">
                                        <div className="text-xs font-medium text-slate-600">
                                            {incident.status === 'open'
                                                ? 'Devam ediyor'
                                                : formatDuration(incident.duration_seconds)}
                                        </div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </Card>

                <Card>
                    <h2 className="text-sm font-semibold text-slate-900">
                        Son 30 gün
                    </h2>
                    <dl className="mt-5 space-y-4">
                        <div className="flex items-center justify-between">
                            <dt className="text-xs text-slate-500">Kesinti sayısı</dt>
                            <dd className="text-sm font-semibold text-slate-900">
                                {stats.incidents_30d}
                            </dd>
                        </div>
                        <div className="flex items-center justify-between">
                            <dt className="text-xs text-slate-500">Ort. kesinti süresi</dt>
                            <dd className="text-sm font-semibold text-slate-900">
                                {formatDuration(stats.avg_incident_duration_seconds)}
                            </dd>
                        </div>
                        <div className="flex items-center justify-between">
                            <dt className="text-xs text-slate-500">24 saatte kontrol</dt>
                            <dd className="text-sm font-semibold text-slate-900">
                                {stats.checks_24h}
                            </dd>
                        </div>
                        <div className="flex items-center justify-between">
                            <dt className="text-xs text-slate-500">Duraklatılan</dt>
                            <dd className="text-sm font-semibold text-slate-900">
                                {stats.paused}
                            </dd>
                        </div>
                    </dl>
                    <div className="mt-6 rounded-xl bg-slate-50 p-3 text-[11px] leading-5 text-slate-500">
                        Sayfa 30 saniyede bir otomatik yenilenir. Manuel kontrol için
                        monitör detayındaki “Şimdi kontrol et” butonunu kullan.
                    </div>
                </Card>
            </div>
        </AppLayout>
    );
}
