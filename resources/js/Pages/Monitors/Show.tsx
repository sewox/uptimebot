import AppLayout from '@/Layouts/AppLayout';
import ResponseChart from '@/Components/ResponseChart';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import PageHeader from '@/Components/ui/PageHeader';
import StatusBadge from '@/Components/ui/StatusBadge';
import UptimeBar from '@/Components/UptimeBar';
import { t } from '@/lib/i18n';
import {
    formatDateTime,
    formatDuration,
    formatInterval,
    formatUptime,
    timeAgo,
} from '@/lib/utils';
import type { Incident, MonitorDetail } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import {
    BellRing,
    Check,
    Clock3,
    Copy,
    ExternalLink,
    Gauge,
    HeartPulse,
    Pause,
    Pencil,
    Play,
    RefreshCw,
    Settings2,
    Trash2,
    TriangleAlert,
    Wrench,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';

interface LogEntry {
    id: number;
    event: string;
    status: string;
    error: string | null;
    channel: string | null;
    created_at: string | null;
}

interface MonitorShowProps {
    monitor: MonitorDetail;
    uptime: {
        today: number | null;
        '7d': number | null;
        '30d': number | null;
        '90d': number | null;
    };
    responseSeries: Array<{ t: string; ms: number | null; status: string }>;
    incidents: Incident[];
    logs: LogEntry[];
}

export default function MonitorShow({
    monitor,
    uptime,
    responseSeries,
    incidents,
    logs,
}: MonitorShowProps) {
    const [copied, setCopied] = useState(false);

    const copyHeartbeatUrl = async () => {
        if (!monitor.heartbeat_url) {
            return;
        }

        await navigator.clipboard.writeText(monitor.heartbeat_url);
        setCopied(true);
        window.setTimeout(() => setCopied(false), 2000);
    };

    const refresh = () => {
        router.reload({
            only: ['monitor', 'uptime', 'responseSeries', 'incidents', 'logs'],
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

    const responseStats = useMemo(() => {
        const values = responseSeries
            .map((point) => point.ms)
            .filter((value): value is number => value !== null);

        if (values.length === 0) {
            return { min: null, max: null, avg: null };
        }

        return {
            min: Math.min(...values),
            max: Math.max(...values),
            avg: Math.round(values.reduce((sum, value) => sum + value, 0) / values.length),
        };
    }, [responseSeries]);

    const uptimeCards = [
        { label: t('Bugün'), value: uptime.today },
        { label: t('7 gün'), value: uptime['7d'] },
        { label: t('30 gün'), value: uptime['30d'] },
        { label: t('90 gün'), value: uptime['90d'] },
    ];

    const targetHref =
        monitor.type === 'http' || monitor.type === 'keyword'
            ? monitor.url
            : monitor.type === 'ssl'
              ? `https://${monitor.url}:${monitor.port ?? 443}`
              : null;

    const sslDaysRemaining = monitor.ssl_expires_at
        ? Math.floor(
              (new Date(monitor.ssl_expires_at).getTime() - Date.now()) / 86_400_000,
          )
        : null;

    const domainDaysRemaining = monitor.domain_expires_at
        ? Math.floor(
              (new Date(monitor.domain_expires_at).getTime() - Date.now()) / 86_400_000,
          )
        : null;

    const eventLabel = (event: string): string => {
        switch (event) {
            case 'incident_opened':
                return t('Kesinti');
            case 'incident_resolved':
                return t('Düzelme');
            case 'test':
                return 'Test';
            default:
                return event;
        }
    };

    return (
        <AppLayout>
            <Head title={monitor.name} />

            <PageHeader
                title={monitor.name}
                description={
                    monitor.type === 'heartbeat'
                        ? t('Heartbeat · :interval aralıkla ping beklenir', {
                              interval: formatInterval(monitor.interval_seconds),
                          })
                        : monitor.display_target
                }
                backHref={route('monitors.index')}
                backLabel={t('Monitörler')}
                actions={
                    <>
                        {monitor.type !== 'heartbeat' && (
                            <Button
                                variant="secondary"
                                size="sm"
                                onClick={() =>
                                    router.post(route('monitors.check', monitor.id))
                                }
                            >
                                <RefreshCw className="h-3.5 w-3.5" />
                                {t('Şimdi kontrol et')}
                            </Button>
                        )}
                        <Button
                            variant="secondary"
                            size="sm"
                            onClick={() => router.post(route('monitors.toggle', monitor.id))}
                        >
                            {monitor.is_active ? (
                                <>
                                    <Pause className="h-3.5 w-3.5" />
                                    {t('Duraklat')}
                                </>
                            ) : (
                                <>
                                    <Play className="h-3.5 w-3.5" />
                                    {t('Devam et')}
                                </>
                            )}
                        </Button>
                        <Button
                            variant="secondary"
                            size="sm"
                            onClick={() => router.post(route('monitors.clone', monitor.id))}
                        >
                            <Copy className="h-3.5 w-3.5" />
                            {t('Klonla')}
                        </Button>
                        <Link href={route('monitors.edit', monitor.id)}>
                            <Button size="sm">
                                <Pencil className="h-3.5 w-3.5" />
                                {t('Düzenle')}
                            </Button>
                        </Link>
                        <Link
                            href={route('maintenance-windows.create', {
                                monitor: monitor.id,
                            })}
                        >
                            <Button variant="secondary" size="sm">
                                <Wrench className="h-3.5 w-3.5" />
                                {t('Bakım planla')}
                            </Button>
                        </Link>
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => {
                                if (
                                    window.confirm(
                                        t(':name monitörü ve tüm geçmişi silinecek. Emin misin?', {
                                            name: monitor.name,
                                        }),
                                    )
                                ) {
                                    router.delete(route('monitors.destroy', monitor.id));
                                }
                            }}
                            className="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                        >
                            <Trash2 className="h-3.5 w-3.5" />
                        </Button>
                    </>
                }
            />

            <div className="mb-5 flex flex-wrap items-center gap-3">
                <StatusBadge
                    status={monitor.status}
                    active={monitor.is_active}
                    maintenance={monitor.in_maintenance}
                />
                {monitor.project && (
                    <Link
                        href={route('projects.show', monitor.project.id)}
                        className="inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-1 text-xs font-medium text-slate-600 ring-1 ring-slate-200 transition hover:ring-slate-300"
                    >
                        <span
                            className="h-1.5 w-1.5 rounded-full"
                            style={{ backgroundColor: monitor.project.color }}
                        />
                        {monitor.project.name}
                    </Link>
                )}
                <span className="text-xs text-slate-400">
                    {monitor.type === 'heartbeat' ? t('Son ping') : t('Son kontrol')}{' '}
                    {timeAgo(monitor.last_checked_at)}
                </span>
                {monitor.last_response_time_ms !== null && (
                    <span className="inline-flex items-center gap-1 text-xs text-slate-400">
                        <Gauge className="h-3.5 w-3.5" />
                        {monitor.last_response_time_ms} ms
                    </span>
                )}
            </div>

            {!monitor.is_active && (
                <div className="mb-5 flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    <Pause className="h-4 w-4 shrink-0" />
                    {t('Bu monitör duraklatıldı. Yeni kontrol yapılmıyor.')}
                </div>
            )}

            {monitor.in_maintenance && monitor.maintenance && (
                <div className="mb-5 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <Clock3 className="mt-0.5 h-4 w-4 shrink-0" />
                    <div>
                        <div className="font-medium">
                            {t('Planlı bakım: :title', { title: monitor.maintenance.title })}
                        </div>
                        <div className="mt-0.5 text-xs text-amber-800">
                            {t(':starts – :ends arasında yeni kesinti ve bildirim oluşturulmaz.', {
                                starts: formatDateTime(monitor.maintenance.starts_at),
                                ends: formatDateTime(monitor.maintenance.ends_at),
                            })}
                        </div>
                        {monitor.maintenance.description && (
                            <div className="mt-1 text-xs text-amber-800">
                                {monitor.maintenance.description}
                            </div>
                        )}
                    </div>
                </div>
            )}

            {monitor.is_active && monitor.status === 'down' && !monitor.in_maintenance && (
                <div className="mb-5 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <TriangleAlert className="mt-0.5 h-4 w-4 shrink-0" />
                    <div>
                        <div className="font-medium">{t('Monitör çevrimdışı')}</div>
                        <div className="mt-0.5 text-xs text-rose-700">
                            {t(':error · :count başarısız kontrol', {
                                error: monitor.last_error || t('Bilinmeyen hata'),
                                count: monitor.consecutive_failures,
                            })}
                        </div>
                    </div>
                </div>
            )}

            {monitor.type === 'heartbeat' && monitor.heartbeat_url && (
                <Card className="mb-4 border-sky-200 bg-sky-50/50">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div className="min-w-0">
                            <div className="flex items-center gap-2 text-sm font-semibold text-sky-950">
                                <HeartPulse className="h-4 w-4 text-sky-600" />
                                {t('Heartbeat ping adresi')}
                            </div>
                            <p className="mt-1 text-xs text-sky-800">
                                {t('Cron veya iş akışının sonunda bu adrese GET isteği gönder. Her ping monitörü çalışıyor olarak işaretler.')}
                            </p>
                            <code className="mt-3 block break-all rounded-lg bg-white px-3 py-2 text-[11px] text-slate-700 ring-1 ring-sky-200">
                                {monitor.heartbeat_url}
                            </code>
                        </div>
                        <Button
                            type="button"
                            variant="secondary"
                            size="sm"
                            onClick={copyHeartbeatUrl}
                            className="shrink-0"
                        >
                            {copied ? (
                                <>
                                    <Check className="h-3.5 w-3.5" />
                                    {t('Kopyalandı')}
                                </>
                            ) : (
                                <>
                                    <Copy className="h-3.5 w-3.5" />
                                    {t('Kopyala')}
                                </>
                            )}
                        </Button>
                    </div>
                </Card>
            )}

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {uptimeCards.map((card) => (
                    <Card key={card.label} className="p-4">
                        <div className="text-[10px] font-medium uppercase tracking-wide text-slate-400">
                            {card.label}
                        </div>
                        <div
                            className={`mt-1 text-xl font-semibold tabular-nums ${
                                card.value === null
                                    ? 'text-slate-400'
                                    : card.value >= 99.5
                                      ? 'text-emerald-600'
                                      : card.value >= 95
                                        ? 'text-amber-600'
                                        : 'text-rose-600'
                            }`}
                        >
                            {formatUptime(card.value)}
                        </div>
                    </Card>
                ))}
            </div>

            <div className="mt-4 grid gap-4 lg:grid-cols-3">
                <div className="space-y-4 lg:col-span-2">
                    {monitor.type !== 'heartbeat' && (
                        <Card>
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h2 className="text-sm font-semibold text-slate-900">
                                        {t('Yanıt süresi')}
                                    </h2>
                                    <p className="text-xs text-slate-500">{t('Son 24 saat')}</p>
                                </div>
                                <div className="flex gap-4 text-xs text-slate-500">
                                    <span>
                                        {t('Ort.')}{' '}
                                        <strong className="text-slate-800">
                                            {responseStats.avg ?? '—'} ms
                                        </strong>
                                    </span>
                                    <span>
                                        Min{' '}
                                        <strong className="text-slate-800">
                                            {responseStats.min ?? '—'} ms
                                        </strong>
                                    </span>
                                    <span>
                                        {t('Maks')}{' '}
                                        <strong className="text-slate-800">
                                            {responseStats.max ?? '—'} ms
                                        </strong>
                                    </span>
                                </div>
                            </div>
                            <div className="mt-4">
                                <ResponseChart data={responseSeries} />
                            </div>
                        </Card>
                    )}

                    <Card>
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('90 günlük uptime')}
                        </h2>
                        <p className="mt-1 text-xs text-slate-500">
                            {t('Her çubuk bir günü temsil eder. Yeşil: %99,5+, sarı: %95+, kırmızı: altı.')}
                        </p>
                        <div className="mt-4">
                            <UptimeBar
                                days={monitor.daily}
                                muted={!monitor.is_active}
                                showLabels
                                barClassName="rounded-sm"
                            />
                        </div>
                    </Card>

                    <Card>
                        <div className="flex items-center justify-between">
                            <h2 className="text-sm font-semibold text-slate-900">
                                {t('Kesinti geçmişi')}
                            </h2>
                            <Link
                                href={route('incidents.index', { monitor: monitor.id })}
                                className="text-xs font-medium text-slate-500 hover:text-slate-900"
                            >
                                {t('Tümü →')}
                            </Link>
                        </div>

                        {incidents.length === 0 ? (
                            <p className="mt-5 text-sm text-slate-400">
                                {t('Bu monitör için kayıtlı kesinti yok.')}
                            </p>
                        ) : (
                            <div className="mt-4 divide-y divide-slate-100">
                                {incidents.map((incident) => (
                                    <div
                                        key={incident.id}
                                        className="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between"
                                    >
                                        <div className="min-w-0">
                                            <div className="flex items-center gap-2">
                                                <span
                                                    className={`h-2 w-2 rounded-full ${
                                                        incident.status === 'open'
                                                            ? 'bg-rose-500'
                                                            : 'bg-emerald-500'
                                                    }`}
                                                />
                                                <span className="text-sm font-medium text-slate-800">
                                                    {incident.status === 'open'
                                                        ? t('Devam ediyor')
                                                        : t('Çözüldü')}
                                                </span>
                                                <span className="text-xs text-slate-400">
                                                    {formatDateTime(incident.started_at)}
                                                </span>
                                            </div>
                                            <p className="mt-1 truncate text-xs text-slate-500">
                                                {incident.message || incident.cause || '—'}
                                            </p>
                                        </div>
                                        <div className="shrink-0 text-xs text-slate-600">
                                            {incident.status === 'open'
                                                ? timeAgo(incident.started_at)
                                                : formatDuration(incident.duration_seconds)}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </Card>
                </div>

                <div className="space-y-4">
                    <Card>
                        <div className="flex items-center gap-2">
                            <Settings2 className="h-4 w-4 text-slate-400" />
                            <h2 className="text-sm font-semibold text-slate-900">
                                {t('Detaylar')}
                            </h2>
                        </div>

                        <dl className="mt-4 space-y-3 text-sm">
                            <div className="flex items-start justify-between gap-3">
                                <dt className="text-xs text-slate-500">{t('Hedef')}</dt>
                                <dd className="max-w-[60%] break-all text-right text-xs font-medium text-slate-800">
                                    {targetHref ? (
                                        <a
                                            href={targetHref}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="inline-flex items-center gap-1 hover:underline"
                                        >
                                            {monitor.type === 'heartbeat'
                                                ? 'Heartbeat ping'
                                                : monitor.display_target}
                                            <ExternalLink className="h-3 w-3" />
                                        </a>
                                    ) : (
                                        <span>
                                            {monitor.type === 'heartbeat'
                                                ? 'Heartbeat ping'
                                                : monitor.display_target}
                                        </span>
                                    )}
                                </dd>
                            </div>
                            <div className="flex items-center justify-between">
                                <dt className="text-xs text-slate-500">{t('Tip')}</dt>
                                <dd className="text-xs font-medium text-slate-800">
                                    {monitor.type_label}
                                </dd>
                            </div>
                            {(monitor.type === 'http' || monitor.type === 'keyword') && (
                                <>
                                    <div className="flex items-center justify-between">
                                        <dt className="text-xs text-slate-500">{t('Metot')}</dt>
                                        <dd className="text-xs font-medium text-slate-800">
                                            {monitor.method} · {monitor.expected_status_code}
                                        </dd>
                                    </div>
                                    {monitor.keyword && (
                                        <div className="flex items-start justify-between gap-3">
                                            <dt className="text-xs text-slate-500">
                                                {t('Anahtar kelime')}
                                            </dt>
                                            <dd className="max-w-[60%] break-all text-right text-xs font-medium text-slate-800">
                                                {monitor.keyword}
                                            </dd>
                                        </div>
                                    )}
                                </>
                            )}
                            {(monitor.type === 'port' || monitor.type === 'ssl') && (
                                <div className="flex items-center justify-between">
                                    <dt className="text-xs text-slate-500">Port</dt>
                                    <dd className="text-xs font-medium text-slate-800">
                                        {monitor.port ?? 443}
                                    </dd>
                                </div>
                            )}
                            {monitor.type === 'ssl' && (
                                <>
                                    <div className="flex items-center justify-between">
                                        <dt className="text-xs text-slate-500">
                                            {t('Sertifika bitişi')}
                                        </dt>
                                        <dd className="text-xs font-medium text-slate-800">
                                            {formatDateTime(monitor.ssl_expires_at)}
                                        </dd>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <dt className="text-xs text-slate-500">{t('Kalan gün')}</dt>
                                        <dd
                                            className={`text-xs font-medium ${
                                                sslDaysRemaining === null
                                                    ? 'text-slate-400'
                                                    : sslDaysRemaining <=
                                                        monitor.ssl_expiry_threshold_days
                                                      ? 'text-rose-700'
                                                      : 'text-emerald-700'
                                            }`}
                                        >
                                            {sslDaysRemaining === null
                                                ? t('Henüz kontrol edilmedi')
                                                : t(':count gün', { count: sslDaysRemaining })}
                                        </dd>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <dt className="text-xs text-slate-500">
                                            {t('Sertifika sağlayıcı')}
                                        </dt>
                                        <dd className="max-w-[60%] break-all text-right text-xs font-medium text-slate-800">
                                            {monitor.ssl_issuer ?? '—'}
                                        </dd>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <dt className="text-xs text-slate-500">
                                            {t('Uyarı eşiği')}
                                        </dt>
                                        <dd className="text-xs font-medium text-slate-800">
                                            {t(':count gün', {
                                                count: monitor.ssl_expiry_threshold_days,
                                            })}
                                        </dd>
                                    </div>
                                </>
                            )}
                            {monitor.type === 'domain' && (
                                <>
                                    <div className="flex items-center justify-between">
                                        <dt className="text-xs text-slate-500">
                                            {t('Alan adı bitişi')}
                                        </dt>
                                        <dd className="text-xs font-medium text-slate-800">
                                            {formatDateTime(monitor.domain_expires_at)}
                                        </dd>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <dt className="text-xs text-slate-500">{t('Kalan gün')}</dt>
                                        <dd
                                            className={`text-xs font-medium ${
                                                domainDaysRemaining === null
                                                    ? 'text-slate-400'
                                                    : domainDaysRemaining <=
                                                        (monitor.domain_expiry_threshold_days ?? 30)
                                                      ? 'text-rose-700'
                                                      : 'text-emerald-700'
                                            }`}
                                        >
                                            {domainDaysRemaining === null
                                                ? t('Henüz kontrol edilmedi')
                                                : t(':count gün', { count: domainDaysRemaining })}
                                        </dd>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <dt className="text-xs text-slate-500">
                                            {t('Uyarı eşiği')}
                                        </dt>
                                        <dd className="text-xs font-medium text-slate-800">
                                            {t(':count gün', {
                                                count: monitor.domain_expiry_threshold_days ?? 30,
                                            })}
                                        </dd>
                                    </div>
                                </>
                            )}
                            {monitor.type === 'http' && (
                                <div className="rounded-xl border border-slate-200 bg-slate-50 p-3">
                                    <div className="flex items-center gap-2">
                                        <Settings2 className="h-4 w-4 text-slate-400" />
                                        <h3 className="text-xs font-semibold text-slate-700">
                                            {t('Gelişmiş kontroller')}
                                        </h3>
                                    </div>
                                    <div className="mt-3 space-y-2 text-xs">
                                        {monitor.headers &&
                                            Object.keys(monitor.headers).length > 0 && (
                                                <div className="flex items-start justify-between gap-3">
                                                    <dt className="text-slate-500">
                                                        {t("Header'lar")}
                                                    </dt>
                                                    <dd className="max-w-[60%] break-all text-right font-medium text-slate-800">
                                                        {Object.entries(monitor.headers)
                                                            .map(([key, value]) => `${key}: ${value}`)
                                                            .join(', ')}
                                                    </dd>
                                                </div>
                                            )}
                                        <div className="flex items-center justify-between">
                                            <dt className="text-slate-500">Auth</dt>
                                            <dd className="text-slate-800">
                                                {monitor.auth_type === 'basic'
                                                    ? `Basic Auth (${monitor.auth_username ?? '—'})`
                                                    : monitor.auth_type === 'bearer'
                                                      ? 'Bearer Token'
                                                      : t('Yok')}
                                            </dd>
                                        </div>
                                        {monitor.post_body && monitor.post_body.length > 0 && (
                                            <div className="flex items-start justify-between gap-3">
                                                <dt className="text-slate-500">
                                                    {t('POST gövdesi')}
                                                </dt>
                                                <dd className="max-w-[60%] break-all text-right font-medium text-slate-800">
                                                    {JSON.stringify(monitor.post_body)}
                                                </dd>
                                            </div>
                                        )}
                                        {monitor.max_response_time_ms && (
                                            <div className="flex items-center justify-between">
                                                <dt className="text-slate-500">
                                                    {t('Maksimum yanıt süresi')}
                                                </dt>
                                                <dd className="text-slate-800">
                                                    {monitor.max_response_time_ms} ms
                                                </dd>
                                            </div>
                                        )}
                                        {monitor.expected_body && (
                                            <div className="flex items-start justify-between gap-3">
                                                <dt className="text-slate-500">
                                                    {t('Beklenen yanıt')}
                                                </dt>
                                                <dd className="max-w-[60%] break-all text-right font-medium text-slate-800">
                                                    {monitor.expected_body}
                                                </dd>
                                            </div>
                                        )}
                                        {monitor.expected_body_regex && (
                                            <div className="flex items-center justify-between">
                                                <dt className="text-slate-500">
                                                    {t('Beklenen regex')}
                                                </dt>
                                                <dd className="text-slate-800">
                                                    {monitor.expected_body_regex}
                                                </dd>
                                            </div>
                                        )}
                                    </div>
                                </div>
                            )}
                            <div className="flex items-center justify-between">
                                <dt className="text-xs text-slate-500">
                                    {monitor.type === 'heartbeat'
                                        ? t('Beklenen ping')
                                        : t('Aralık')}
                                </dt>
                                <dd className="text-xs font-medium text-slate-800">
                                    {formatInterval(monitor.interval_seconds)}
                                </dd>
                            </div>
                            {monitor.type !== 'heartbeat' && (
                                <div className="flex items-center justify-between">
                                    <dt className="text-xs text-slate-500">{t('Zaman aşımı')}</dt>
                                    <dd className="text-xs font-medium text-slate-800">
                                        {t(':count sn', { count: monitor.timeout_seconds })}
                                    </dd>
                                </div>
                            )}
                            {monitor.type === 'heartbeat' && (
                                <div className="flex items-center justify-between">
                                    <dt className="text-xs text-slate-500">
                                        {t('Gecikme toleransı')}
                                    </dt>
                                    <dd className="text-xs font-medium text-slate-800">
                                        {t(':count sn', {
                                            count: monitor.heartbeat_grace_seconds,
                                        })}
                                    </dd>
                                </div>
                            )}
                            <div className="flex items-center justify-between">
                                <dt className="text-xs text-slate-500">{t('Eşikler')}</dt>
                                <dd className="text-xs font-medium text-slate-800">
                                    {monitor.failure_threshold}{' '}
                                    {monitor.type === 'heartbeat'
                                        ? t('kaçırılan ping')
                                        : t('hata')}{' '}
                                    /{' '}
                                    {monitor.recovery_threshold}{' '}
                                    {monitor.type === 'heartbeat' ? 'ping' : t('düzelme')}
                                </dd>
                            </div>
                            <div className="flex items-center justify-between">
                                <dt className="text-xs text-slate-500">
                                    {monitor.type === 'heartbeat'
                                        ? t('Son ping')
                                        : t('Son kontrol')}
                                </dt>
                                <dd className="text-xs font-medium text-slate-800">
                                    {formatDateTime(
                                        monitor.type === 'heartbeat'
                                            ? monitor.last_ping_at
                                            : monitor.last_checked_at,
                                    )}
                                </dd>
                            </div>
                            <div className="flex items-center justify-between">
                                <dt className="text-xs text-slate-500">
                                    {monitor.type === 'heartbeat'
                                        ? t('Ping son tarihi')
                                        : t('Sıradaki')}
                                </dt>
                                <dd className="text-xs font-medium text-slate-800">
                                    {monitor.is_active
                                        ? timeAgo(monitor.next_check_at)
                                        : '—'}
                                </dd>
                            </div>
                            {monitor.sla_percentage ? (
                                <div className="flex items-center justify-between">
                                    <dt className="text-xs text-slate-500">{t('SLA hedefi')}</dt>
                                    <dd className="text-xs font-medium text-slate-800">
                                        {`${monitor.sla_percentage}%`}
                                        {monitor.sla_breach
                                            ? ` · ${t('İhlal var')}`
                                            : ` · ${t('İhlal yok')}`}
                                    </dd>
                                </div>
                            ) : null}
                        </dl>
                    </Card>

                    <Card>
                        <div className="flex items-center gap-2">
                            <BellRing className="h-4 w-4 text-slate-400" />
                            <h2 className="text-sm font-semibold text-slate-900">
                                {t('Bildirim kanalları')}
                            </h2>
                        </div>

                        {monitor.channels.length === 0 ? (
                            <p className="mt-3 text-xs text-slate-500">
                                {t('Bu monitör için kanal seçilmemiş. Düzenleyerek ekleyebilirsin.')}
                            </p>
                        ) : (
                            <div className="mt-3 flex flex-wrap gap-2">
                                {monitor.channels.map((channel) => (
                                    <span
                                        key={channel.id}
                                        className="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700"
                                    >
                                        <BellRing className="h-3 w-3 text-slate-400" />
                                        {channel.name}
                                    </span>
                                ))}
                            </div>
                        )}
                    </Card>

                    <Card>
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('Son bildirimler')}
                        </h2>

                        {logs.length === 0 ? (
                            <p className="mt-3 text-xs text-slate-500">
                                {t('Henüz bildirim gönderilmedi.')}
                            </p>
                        ) : (
                            <div className="mt-3 space-y-2">
                                {logs.map((log) => (
                                    <div
                                        key={log.id}
                                        className="flex items-center justify-between gap-3 text-xs"
                                    >
                                        <div className="min-w-0">
                                            <div className="flex items-center gap-1.5">
                                                <span
                                                    className={`h-1.5 w-1.5 rounded-full ${
                                                        log.status === 'sent'
                                                            ? 'bg-emerald-500'
                                                            : 'bg-rose-500'
                                                    }`}
                                                />
                                                <span className="font-medium text-slate-700">
                                                    {eventLabel(log.event)}
                                                </span>
                                                <span className="truncate text-slate-400">
                                                    {log.channel}
                                                </span>
                                            </div>
                                            {log.error && (
                                                <p className="mt-0.5 truncate text-[10px] text-rose-500">
                                                    {log.error}
                                                </p>
                                            )}
                                        </div>
                                        <span className="shrink-0 text-slate-400">
                                            {timeAgo(log.created_at)}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        )}
                    </Card>

                    <div className="rounded-2xl border border-slate-200 bg-white p-4 text-xs text-slate-500">
                        <div className="flex items-center gap-2 font-medium text-slate-700">
                            <Clock3 className="h-3.5 w-3.5" />
                            {t('90 günlük geçmiş')}
                        </div>
                        <p className="mt-1.5 leading-5">
                            {monitor.type === 'heartbeat' ? (
                                t('Her :interval bir ping beklenir; :grace sn gecikme toleransı vardır. Ham ping kayıtları 90 gün saklanır.', {
                                    interval: formatInterval(monitor.interval_seconds),
                                    grace: monitor.heartbeat_grace_seconds,
                                })
                            ) : (
                                t('Kontroller her :interval bir yapılır. Ham kontrol kayıtları 90 gün saklanır.', {
                                    interval: formatInterval(monitor.interval_seconds),
                                })
                            )}
                        </p>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
