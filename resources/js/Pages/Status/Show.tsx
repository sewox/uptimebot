import LanguageSwitcher from '@/Components/LanguageSwitcher';
import UptimeBar from '@/Components/UptimeBar';
import { t } from '@/lib/i18n';
import {
    formatDateTime,
    formatDuration,
    formatUptime,
    timeAgo,
} from '@/lib/utils';
import type { Incident, Monitor, PageProps } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    Activity,
    AlertTriangle,
    CheckCircle2,
    Clock3,
    Globe2,
    LifeBuoy,
    Lock,
    Mail,
    Megaphone,
    RefreshCw,
    Send,
    Wrench,
    X,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEventHandler } from 'react';

interface PublicStatusPage {
    id: number;
    name: string;
    slug: string;
    headline: string | null;
    description: string | null;
    accent_color: string;
    visibility: string;
    logo_url: string | null;
    support_url: string | null;
    announcement: string | null;
    footer_text: string | null;
    show_uptime_bars: boolean;
    show_incident_history: boolean;
    show_maintenance: boolean;
    show_subscribe_form: boolean;
    show_powered_by: boolean;
    custom_css: string | null;
    can_subscribe: boolean;
    subscribers_count: number;
}

interface MaintenanceNotice {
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

interface StatusShowProps {
    statusPage: PublicStatusPage;
    monitors: Monitor[];
    incidents: Incident[];
    maintenanceWindows: MaintenanceNotice[];
    overallStatus: 'operational' | 'down' | 'degraded' | 'maintenance' | 'empty';
    updatedAt: string;
}

function monitorStatusLabel(monitor: Monitor): string {
    switch (monitor.component_override_status) {
        case 'operational':
            return t('Operasyonel');
        case 'degraded':
            return t('Bozulmuş');
        case 'down':
            return t('Kesinti');
        case 'maintenance':
            return t('Bakımda');
        default:
            break;
    }

    if (!monitor.is_active) {
        return t('Duraklatıldı');
    }

    if (monitor.in_maintenance) {
        return monitor.maintenance?.title
            ? t('Planlı bakım: :title', {
                  title: monitor.maintenance.title,
              })
            : t('Planlı bakım');
    }

    return monitor.status === 'up'
        ? t('Çalışıyor')
        : monitor.status === 'down'
          ? t('Kesinti')
          : t('Bekliyor');
}

function monitorStatusColor(monitor: Monitor): string {
    switch (monitor.component_override_status) {
        case 'operational':
            return 'bg-emerald-500';
        case 'degraded':
            return 'bg-amber-500';
        case 'down':
            return 'bg-rose-500';
        case 'maintenance':
            return 'bg-amber-500';
        default:
            break;
    }

    if (!monitor.is_active) {
        return 'bg-slate-400';
    }

    if (monitor.in_maintenance) {
        return 'bg-amber-500';
    }

    return monitor.status === 'up'
        ? 'bg-emerald-500'
        : monitor.status === 'down'
          ? 'bg-rose-500'
          : 'bg-amber-400';
}

export default function StatusShow({
    statusPage,
    monitors,
    incidents,
    maintenanceWindows,
    overallStatus,
    updatedAt,
}: StatusShowProps) {
    const page = usePage<PageProps>();
    const flash = page.props.flash;
    const [flashVisible, setFlashVisible] = useState(true);

    const {
        data: subscribeData,
        setData: setSubscribeData,
        post: subscribe,
        processing: subscribing,
        errors: subscribeErrors,
        reset: resetSubscribe,
    } = useForm({ email: '' });

    useEffect(() => {
        setFlashVisible(true);
    }, [flash?.success, flash?.error]);

    useEffect(() => {
        const interval = window.setInterval(() => {
            if (document.visibilityState === 'visible') {
                router.reload({
                    only: [
                        'monitors',
                        'incidents',
                        'maintenanceWindows',
                        'overallStatus',
                        'updatedAt',
                    ],
                });
            }
        }, 60_000);

        return () => window.clearInterval(interval);
    }, []);

    const submitSubscription: FormEventHandler = (event) => {
        event.preventDefault();

        subscribe(route('status.subscribe', statusPage.slug), {
            preserveScroll: true,
            onSuccess: () => resetSubscribe('email'),
        });
    };

    const overall = {
        operational: {
            title: t('Tüm sistemler çalışıyor'),
            description: t('Şu anda bilinen bir kesinti bulunmuyor.'),
            icon: CheckCircle2,
            iconClass: 'text-emerald-600',
            ringClass: 'border-emerald-200 bg-emerald-50',
            textClass: 'text-emerald-900',
            badgeClass: 'bg-emerald-100 text-emerald-700',
        },
        down: {
            title: t('Kesinti tespit edildi'),
            description: t(
                'Bazı servislerde sorun yaşanıyor. Ekip inceliyor.',
            ),
            icon: AlertTriangle,
            iconClass: 'text-rose-600',
            ringClass: 'border-rose-200 bg-rose-50',
            textClass: 'text-rose-900',
            badgeClass: 'bg-rose-100 text-rose-700',
        },
        degraded: {
            title: t('Kısmi kesinti'),
            description: t('Bazı servislerde sorun yaşanıyor. Ekip inceliyor.'),
            icon: AlertTriangle,
            iconClass: 'text-amber-600',
            ringClass: 'border-amber-200 bg-amber-50',
            textClass: 'text-amber-900',
            badgeClass: 'bg-amber-100 text-amber-700',
        },
        maintenance: {
            title: t('Planlı bakım sürüyor'),
            description: t(
                'Bazı servislerde planlı bakım çalışması yapılıyor.',
            ),
            icon: Wrench,
            iconClass: 'text-amber-600',
            ringClass: 'border-amber-200 bg-amber-50',
            textClass: 'text-amber-900',
            badgeClass: 'bg-amber-100 text-amber-700',
        },
        empty: {
            title: t('Henüz yayınlanmış servis yok'),
            description: t(
                'Bu durum sayfasında gösterilecek bir monitör bulunmuyor.',
            ),
            icon: Globe2,
            iconClass: 'text-slate-500',
            ringClass: 'border-slate-200 bg-slate-50',
            textClass: 'text-slate-900',
            badgeClass: 'bg-slate-100 text-slate-600',
        },
    }[overallStatus];

    const OverallIcon = overall.icon;

    const groupedMonitors = [...monitors].sort((a, b) => {
        const aKey = a.project?.name ?? '';
        const bKey = b.project?.name ?? '';

        if (!a.project && b.project) {
            return 1;
        }

        if (a.project && !b.project) {
            return -1;
        }

        return aKey.localeCompare(bKey, 'tr');
    });
    const groupCount = new Set(
        groupedMonitors.map((monitor) => monitor.project?.id ?? 'none'),
    ).size;
    const showGroupHeaders =
        groupCount > 1 ||
        (groupCount === 1 && groupedMonitors[0]?.project !== undefined && groupedMonitors[0]?.project !== null);

    return (
        <div className="min-h-screen bg-slate-50">
            <Head title={statusPage.name} />

            <div
                className="h-1.5 w-full"
                style={{ backgroundColor: statusPage.accent_color }}
            />

            {statusPage.custom_css && <style>{statusPage.custom_css}</style>}

            <header className="border-b border-slate-200 bg-white">
                <div className="mx-auto flex max-w-5xl flex-col gap-4 px-5 py-6 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex items-center gap-3">
                        {statusPage.logo_url ? (
                            <img
                                src={statusPage.logo_url}
                                alt=""
                                className="h-10 w-auto max-w-[180px] object-contain"
                            />
                        ) : (
                            <span
                                className="flex h-10 w-10 items-center justify-center rounded-xl text-white shadow-sm"
                                style={{ backgroundColor: statusPage.accent_color }}
                            >
                                <Activity className="h-5 w-5" />
                            </span>
                        )}
                        <div>
                            <div className="flex items-center gap-2 text-sm font-semibold tracking-tight text-slate-900">
                                {statusPage.name}
                                {statusPage.visibility === 'private' && (
                                    <span className="inline-flex items-center gap-1 rounded-full bg-slate-900 px-2 py-0.5 text-[10px] font-medium text-white">
                                        <Lock className="h-3 w-3" />
                                        {t('Özel sayfa')}
                                    </span>
                                )}
                                {statusPage.visibility === 'password' && (
                                    <span className="inline-flex items-center gap-1 rounded-full bg-slate-900 px-2 py-0.5 text-[10px] font-medium text-white">
                                        <Lock className="h-3 w-3" />
                                        {t('Parola korumalı')}
                                    </span>
                                )}
                            </div>
                            <div className="text-[11px] text-slate-400">
                                {t('Sistem durumu')}
                            </div>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-3 text-[11px] text-slate-400">
                        <span className="inline-flex items-center gap-1">
                            <RefreshCw className="h-3 w-3" />
                            {t('60 saniyede bir yenilenir')}
                        </span>
                        <span>·</span>
                        <span>
                            {t('Güncellendi :time', {
                                time: timeAgo(updatedAt),
                            })}
                        </span>
                        <LanguageSwitcher className="ml-2" />
                    </div>
                </div>
            </header>

            <main className="mx-auto max-w-5xl px-5 py-8">
                {flashVisible && (flash?.success || flash?.error) && (
                    <div
                        className={`mb-5 flex items-start gap-3 rounded-2xl border px-4 py-3 ${
                            flash.error
                                ? 'border-rose-200 bg-rose-50 text-rose-800'
                                : 'border-emerald-200 bg-emerald-50 text-emerald-800'
                        }`}
                    >
                        {flash.error ? (
                            <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" />
                        ) : (
                            <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0" />
                        )}
                        <p className="text-sm font-medium leading-5">
                            {flash.error ?? flash.success}
                        </p>
                        <button
                            type="button"
                            onClick={() => setFlashVisible(false)}
                            className="ml-auto rounded p-0.5 opacity-60 transition hover:opacity-100"
                            aria-label={t('Bildirimi kapat')}
                        >
                            <X className="h-3.5 w-3.5" />
                        </button>
                    </div>
                )}

                {statusPage.announcement && (
                    <div
                        className="mb-5 flex items-start gap-3 rounded-2xl border px-4 py-3 text-white shadow-sm"
                        style={{ backgroundColor: statusPage.accent_color }}
                    >
                        <Megaphone className="mt-0.5 h-4 w-4 shrink-0" />
                        <p className="text-sm font-medium leading-5">
                            {statusPage.announcement}
                        </p>
                    </div>
                )}

                <section
                    className={`rounded-2xl border p-6 ${overall.ringClass}`}
                >
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-start gap-4">
                            <OverallIcon
                                className={`mt-0.5 h-8 w-8 shrink-0 ${overall.iconClass}`}
                            />
                            <div>
                                <h1 className={`text-xl font-semibold ${overall.textClass}`}>
                                    {overall.title}
                                </h1>
                                <p className="mt-1 text-sm text-slate-600">
                                    {overall.description}
                                </p>
                            </div>
                        </div>
                        <span
                            className={`self-start rounded-full px-3 py-1 text-xs font-medium ${overall.badgeClass}`}
                        >
                            {overallStatus === 'operational'
                                ? t('Operasyonel')
                                : overallStatus === 'down'
                                  ? t('Kesinti')
                                  : overallStatus === 'degraded'
                                    ? t('Kısmi kesinti')
                                    : overallStatus === 'maintenance'
                                      ? t('Bakım')
                                      : t('Beklemede')}
                        </span>
                    </div>

                    {(statusPage.headline || statusPage.description) && (
                        <div className="mt-5 border-t border-white/60 pt-4">
                            {statusPage.headline && (
                                <div className="text-sm font-medium text-slate-800">
                                    {statusPage.headline}
                                </div>
                            )}
                            {statusPage.description && (
                                <p className="mt-1 text-xs leading-5 text-slate-500">
                                    {statusPage.description}
                                </p>
                            )}
                        </div>
                    )}
                </section>

                <section className="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('Servisler')}
                        </h2>
                        <span className="text-[11px] text-slate-400">
                            {t(':count servis', { count: monitors.length })}
                        </span>
                    </div>

                    {monitors.length === 0 ? (
                        <p className="px-5 py-10 text-center text-sm text-slate-400">
                            {t('Henüz servis eklenmemiş.')}
                        </p>
                    ) : (
                        <div className="divide-y divide-slate-100">
                            {groupedMonitors.map((monitor, index) => {
                                const previous = groupedMonitors[index - 1];
                                const showHeader =
                                    showGroupHeaders &&
                                    (!previous || previous.project?.id !== monitor.project?.id);

                                return (
                                <div key={monitor.id}>
                                    {showHeader && (
                                        <div className="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-5 py-2.5">
                                            {monitor.project?.color && (
                                                <span
                                                    className="h-2 w-2 rounded-full"
                                                    style={{ backgroundColor: monitor.project.color }}
                                                />
                                            )}
                                            <span className="text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                                                {monitor.project?.name ?? t('Projeye bağlı olmayanlar')}
                                            </span>
                                        </div>
                                    )}
                                <div
                                    className="flex flex-col gap-4 px-5 py-5 lg:flex-row lg:items-center"
                                >
                                    <div className="flex min-w-0 items-start gap-3 lg:w-64 lg:shrink-0">
                                        <span
                                            className={`mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full ${monitorStatusColor(
                                                monitor,
                                            )} ${
                                                monitor.is_active &&
                                                monitor.status === 'down' &&
                                                !monitor.in_maintenance
                                                    ? 'animate-pulse'
                                                    : ''
                                            }`}
                                        />
                                        <div className="min-w-0">
                                            <div className="truncate text-sm font-medium text-slate-900">
                                                {monitor.name}
                                            </div>
                                            <div className="truncate text-[11px] text-slate-400">
                                                {monitor.project?.name
                                                    ? `${monitor.project.name} · `
                                                    : ''}
                                                {monitorStatusLabel(monitor)}
                                            </div>
                                            {monitor.component_override_message && (
                                                <p className="mt-0.5 text-[11px] italic leading-4 text-slate-500">
                                                    {monitor.component_override_message}
                                                </p>
                                            )}
                                        </div>
                                    </div>

                                    {statusPage.show_uptime_bars && (
                                        <div className="min-w-0 flex-1">
                                            <UptimeBar
                                                days={monitor.daily}
                                                muted={!monitor.is_active}
                                                showLabels
                                            />
                                        </div>
                                    )}

                                    <div
                                        className={`grid shrink-0 gap-5 text-right ${
                                            statusPage.show_uptime_bars
                                                ? 'grid-cols-3 lg:w-52'
                                                : 'grid-cols-1 lg:w-24'
                                        }`}
                                    >
                                        <div>
                                            <div className="text-[10px] uppercase tracking-wide text-slate-400">
                                                {t('Bugün')}
                                            </div>
                                            <div className="mt-0.5 text-xs font-semibold tabular-nums text-slate-700">
                                                {formatUptime(monitor.uptime_today)}
                                            </div>
                                        </div>
                                        {statusPage.show_uptime_bars && (
                                            <>
                                                <div>
                                                    <div className="text-[10px] uppercase tracking-wide text-slate-400">
                                                        {t('7 gün')}
                                                    </div>
                                                    <div className="mt-0.5 text-xs font-semibold tabular-nums text-slate-700">
                                                        {formatUptime(monitor.uptime_7d)}
                                                    </div>
                                                </div>
                                                <div>
                                                    <div className="text-[10px] uppercase tracking-wide text-slate-400">
                                                        {t('90 gün')}
                                                    </div>
                                                    <div className="mt-0.5 text-xs font-semibold tabular-nums text-slate-700">
                                                        {formatUptime(monitor.uptime_90d)}
                                                    </div>
                                                </div>
                                            </>
                                        )}
                                    </div>
                                </div>
                                </div>
                                );
                            })}
                        </div>
                    )}
                </section>

                {statusPage.show_maintenance && maintenanceWindows.length > 0 && (
                    <section className="mt-6 overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
                        <div className="flex items-center justify-between border-b border-amber-100 bg-amber-50/60 px-5 py-4">
                            <h2 className="text-sm font-semibold text-amber-900">
                                {t('Planlı bakım')}
                            </h2>
                            <span className="text-[11px] text-amber-700">
                                {t(':count kayıt', {
                                    count: maintenanceWindows.length,
                                })}
                            </span>
                        </div>

                        <div className="divide-y divide-slate-100">
                            {maintenanceWindows.map((window) => (
                                <div
                                    key={window.id}
                                    className="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div className="flex min-w-0 items-start gap-3">
                                        <span
                                            className={`mt-1.5 h-2 w-2 shrink-0 rounded-full ${
                                                window.status === 'active'
                                                    ? 'animate-pulse bg-amber-500'
                                                    : 'bg-sky-400'
                                            }`}
                                        />
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="text-sm font-medium text-slate-900">
                                                    {window.title}
                                                </span>
                                                <span className="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-medium text-amber-700">
                                                    {window.status_label}
                                                </span>
                                            </div>
                                            <div className="mt-0.5 text-[11px] text-slate-400">
                                                {window.monitor.name}
                                            </div>
                                            {window.description && (
                                                <p className="mt-1 text-xs leading-5 text-slate-500">
                                                    {window.description}
                                                </p>
                                            )}
                                        </div>
                                    </div>
                                    <div className="shrink-0 pl-5 text-left text-[11px] text-slate-400 sm:pl-0 sm:text-right">
                                        <div>{formatDateTime(window.starts_at)}</div>
                                        <div className="mt-0.5">
                                            {formatDateTime(window.ends_at)}
                                        </div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </section>
                )}

                {statusPage.can_subscribe && (
                <section className="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-start gap-3">
                            <span
                                className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-white"
                                style={{ backgroundColor: statusPage.accent_color }}
                            >
                                <Mail className="h-5 w-5" />
                            </span>
                            <div>
                                <h2 className="text-sm font-semibold text-slate-900">
                                    {t('Kesinti ve bakım bildirimleri')}
                                </h2>
                                <p className="mt-0.5 text-xs leading-5 text-slate-500">
                                    {t(
                                        'E-posta adresini bırak, kesinti ve bakım duyurularını kaçırma.',
                                    )}
                                    {statusPage.subscribers_count > 0 && (
                                        <>
                                            {' '}
                                            {t(':count kişi abone.', {
                                                count: statusPage.subscribers_count,
                                            })}
                                        </>
                                    )}
                                </p>
                            </div>
                        </div>

                        <form
                            onSubmit={submitSubscription}
                            className="flex w-full gap-2 sm:max-w-md"
                        >
                            <input
                                type="email"
                                value={subscribeData.email}
                                onChange={(event) =>
                                    setSubscribeData('email', event.target.value)
                                }
                                placeholder={t('eposta@example.com')}
                                className="w-full"
                                required
                            />
                            <button
                                type="submit"
                                disabled={subscribing}
                                className="inline-flex shrink-0 items-center gap-2 rounded-xl bg-slate-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <Send className="h-3.5 w-3.5" />
                                {subscribing ? t('Gönderiliyor') : t('Abone ol')}
                            </button>
                        </form>
                    </div>

                    {subscribeErrors.email && (
                        <p className="mt-2 text-xs font-medium text-rose-600">
                            {subscribeErrors.email}
                        </p>
                    )}
                </section>
                )}

                {statusPage.show_incident_history && (
                <section className="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('Kesinti geçmişi')}
                        </h2>
                        <span className="inline-flex items-center gap-1 text-[11px] text-slate-400">
                            <Clock3 className="h-3 w-3" />
                            {t('Son 14 gün')}
                        </span>
                    </div>

                    {incidents.length === 0 ? (
                        <p className="px-5 py-10 text-center text-sm text-slate-400">
                            {t('Son 14 günde kayıtlı kesinti yok.')}
                        </p>
                    ) : (
                        <div className="divide-y divide-slate-100">
                            {incidents.map((incident) => (
                                <div key={incident.id} className="px-5 py-4">
                                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                        <div className="flex min-w-0 items-start gap-3">
                                            <span
                                                className={`mt-1.5 h-2 w-2 shrink-0 rounded-full ${
                                                    incident.status === 'open'
                                                        ? 'animate-pulse bg-rose-500'
                                                        : 'bg-emerald-500'
                                                }`}
                                            />
                                            <div className="min-w-0">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <span className="text-sm font-medium text-slate-900">
                                                        {incident.monitor?.name}
                                                    </span>
                                                    <span
                                                        className={`rounded-full px-2 py-0.5 text-[10px] font-medium ${
                                                            incident.status === 'open'
                                                                ? 'bg-rose-50 text-rose-700'
                                                                : 'bg-emerald-50 text-emerald-700'
                                                        }`}
                                                    >
                                                        {incident.status === 'open'
                                                            ? t('Devam ediyor')
                                                            : t('Çözüldü')}
                                                    </span>
                                                </div>
                                                <p className="mt-0.5 text-xs text-slate-500">
                                                    {incident.message ||
                                                        t('Bilinmeyen hata')}
                                                </p>
                                            </div>
                                        </div>
                                        <div className="shrink-0 pl-5 text-left text-[11px] text-slate-400 sm:pl-0 sm:text-right">
                                            <div>
                                                {formatDateTime(incident.started_at)}
                                            </div>
                                            <div className="mt-0.5">
                                                {incident.status === 'open'
                                                    ? t('Sürüyor')
                                                    : formatDuration(
                                                          incident.duration_seconds,
                                                      )}
                                            </div>
                                        </div>
                                    </div>

                                    {incident.updates.length > 0 && (
                                        <div className="mt-3 space-y-2.5 border-l-2 border-slate-100 pl-4 sm:ml-5">
                                            {incident.updates.map((update) => (
                                                <div key={update.id}>
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <span
                                                            className={`h-1.5 w-1.5 rounded-full ${
                                                                update.tone === 'rose'
                                                                    ? 'bg-rose-500'
                                                                    : update.tone ===
                                                                        'amber'
                                                                      ? 'bg-amber-500'
                                                                      : update.tone ===
                                                                          'sky'
                                                                        ? 'bg-sky-500'
                                                                        : 'bg-emerald-500'
                                                            }`}
                                                        />
                                                        <span className="text-[10px] font-semibold uppercase tracking-wide text-slate-500">
                                                            {update.status_label}
                                                        </span>
                                                        <span className="text-[10px] text-slate-400">
                                                            {formatDateTime(
                                                                update.created_at,
                                                            )}
                                                        </span>
                                                    </div>
                                                    <p className="mt-0.5 text-xs leading-5 text-slate-600">
                                                        {update.body}
                                                    </p>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            ))}
                        </div>
                    )}
                </section>
                )}

                <footer className="mt-8 text-[11px] text-slate-400">
                    {statusPage.footer_text && (
                        <p className="mb-3 text-center text-xs leading-5">
                            {statusPage.footer_text}
                        </p>
                    )}
                    <div className="flex flex-col items-center justify-between gap-2 sm:flex-row">
                        <span className="inline-flex items-center gap-3">
                            <span>
                                © {new Date().getFullYear()} {statusPage.name}
                            </span>
                            {statusPage.support_url && (
                                <a
                                    href={statusPage.support_url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="inline-flex items-center gap-1 font-medium text-slate-500 transition hover:text-slate-800"
                                >
                                    <LifeBuoy className="h-3.5 w-3.5" />
                                    {t('Destek')}
                                </a>
                            )}
                        </span>
                        {statusPage.show_powered_by && (
                            <span className="inline-flex items-center gap-1.5">
                                <Activity className="h-3 w-3" />
                                {t('UptimeBot ile izleniyor')}
                            </span>
                        )}
                    </div>
                </footer>
            </main>
        </div>
    );
}
