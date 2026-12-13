import AppLayout from '@/Layouts/AppLayout';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import PageHeader from '@/Components/ui/PageHeader';
import { t } from '@/lib/i18n';
import { formatDateTime, timeAgo } from '@/lib/utils';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Archive, Check, Copy, Download, Globe2, KeyRound, Loader2, Package, RefreshCw, Trash2, TriangleAlert } from 'lucide-react';
import { useState } from 'react';

interface SettingsProps {
    update: {
        current_version: string;
        code_version: string;
        needs_rebuild: boolean;
        environment: string;
        deploy_command: string;
        latest_version: string | null;
        available: boolean;
        last_checked_at: string | null;
    };
    checkInterval: string;
    repository: string;
    apiTokens: {
        id: number;
        name: string;
        scopes: string[];
        expires_at: string | null;
        last_used_at: string | null;
        created_at: string | null;
    }[];
    health: {
        php_version: string;
        database: { ok: boolean };
        cache: { ok: boolean };
        queue: { ok: boolean; pending_jobs: number | null; failed_jobs: number | null };
        scheduler: {
            last_dispatch_at: string | null;
            last_heartbeat_check_at: string | null;
        };
        disk_free_mb: number | null;
        storage_link: boolean;
    };
    auditLogs: {
        id: number;
        action: string;
        description: string | null;
        user_name: string | null;
        ip_address: string | null;
        created_at: string | null;
    }[];
    backups: {
        name: string;
        size: number;
        created_at: string;
    }[];
    agents: {
        id: number;
        name: string;
        regions: string[];
        last_seen_at: string | null;
        checks_count: number;
    }[];
}

type UpdatePhase = 'idle' | 'checking' | 'updating';

const environmentLabels: Record<string, string> = {
    kubernetes: 'Kubernetes',
    docker: 'Docker',
    other: 'Diğer',
};

const auditActionLabels: Record<string, string> = {
    'auth.login': 'Giriş yapıldı',
    'auth.logout': 'Çıkış yapıldı',
    'team.user_created': 'Kullanıcı oluşturuldu',
    'team.user_updated': 'Kullanıcı güncellendi',
    'team.user_deleted': 'Kullanıcı silindi',
    'monitor.created': 'Monitör oluşturuldu',
    'monitor.updated': 'Monitör güncellendi',
    'monitor.deleted': 'Monitör silindi',
    'monitor.cloned': 'Monitör klonlandı',
    'monitor.paused': 'İzleme duraklatıldı',
    'monitor.resumed': 'İzleme devam ettirildi',
    'monitor.bulk_paused': 'Toplu duraklatma',
    'monitor.bulk_resumed': 'Toplu devam ettirme',
    'monitor.bulk_checked': 'Toplu kontrol',
    'monitor.bulk_deleted': 'Toplu silme',
    'monitor.bulk_moved': 'Toplu taşıma',
    'status_page.created': 'Durum sayfası oluşturuldu',
    'status_page.updated': 'Durum sayfası güncellendi',
    'status_page.deleted': 'Durum sayfası silindi',
    'notification_channel.created': 'Bildirim kanalı oluşturuldu',
    'notification_channel.updated': 'Bildirim kanalı güncellendi',
    'notification_channel.deleted': 'Bildirim kanalı silindi',
    'api_token.created': 'API tokenı oluşturuldu',
    'api_token.deleted': 'API tokenı silindi',
    'incident.acknowledged': 'Kesinti onaylandı',
    'incident.assigned': 'Kesinti atandı',
    'update.applied': 'Uygulama güncellendi',
    'update.failed': 'Güncelleme başarısız oldu',
    'backup.created': 'Yedek oluşturuldu',
    'backup.deleted': 'Yedek silindi',
    'backup.restored': 'Yedek geri yüklendi',
    'agent.created': 'Agent oluşturuldu',
    'agent.deleted': 'Agent silindi',
};

export default function Settings({
    update,
    checkInterval,
    repository,
    apiTokens,
    health,
    auditLogs,
    backups,
    agents,
}: SettingsProps) {
    const page = usePage();
    const [phase, setPhase] = useState<UpdatePhase>('idle');
    const [backupCreating, setBackupCreating] = useState(false);
    const tokenForm = useForm({ name: '', allow_write: false, expires_in_days: 0 });
    const agentForm = useForm({ name: '', regions: '' });
    const [commandsCopied, setCommandsCopied] = useState(false);

    const busy = phase !== 'idle';
    const upToDate = update.latest_version !== null && !update.available;

    const checkForUpdates = (): void => {
        setPhase('checking');
        router.post(
            route('updates.check'),
            {},
            {
                preserveScroll: true,
                onFinish: () => setPhase('idle'),
            },
        );
    };

    const applyUpdate = (): void => {
        setPhase('updating');
        router.post(
            route('updates.apply'),
            {},
            {
                preserveScroll: true,
                onFinish: () => setPhase('idle'),
            },
        );
    };

    const copyCommands = async (): Promise<void> => {
        try {
            await navigator.clipboard.writeText(update.deploy_command);
            setCommandsCopied(true);
            window.setTimeout(() => setCommandsCopied(false), 1600);
        } catch {
            setCommandsCopied(false);
        }
    };

    const progressSteps =
        phase === 'checking'
            ? [t('Son sürüm kontrol ediliyor')]
            : [
                  t('En son sürüm bulunuyor'),
                  t('Veritabanı migrationları çalıştırılıyor'),
                  t('Yeni sürüm kayda damgalanıyor'),
              ];

    return (
        <AppLayout>
            <Head title={t('Ayarlar')} />

            <PageHeader
                title={t('Ayarlar')}
                description={t('Uygulama sürümü ve güncelleme yönetimi.')}
            />

            <div className="space-y-6">
                <Card>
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
                                        {t('Uygulama Güncellemesi')}
                                    </h2>
                                    {update.available ? (
                                        <span className="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-700">
                                            {t('Yeni sürüm')}
                                        </span>
                                    ) : update.latest_version === null ? (
                                        <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-500">
                                            {t('Kontrol edilmedi')}
                                        </span>
                                    ) : (
                                        <span className="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-emerald-700">
                                            {t('Güncel')}
                                        </span>
                                    )}
                                </div>
                                <p className="mt-1 text-xs text-slate-500">
                                    {t('Mevcut sürüm:')}{' '}
                                    <span className="font-medium text-slate-700">
                                        v{update.current_version}
                                    </span>
                                    {update.latest_version && (
                                        <>
                                            {' · '}
                                            {t('Bilinen son sürüm:')}{' '}
                                            <span className="font-medium text-slate-700">
                                                v{update.latest_version}
                                            </span>
                                        </>
                                    )}
                                    {update.last_checked_at && (
                                        <>
                                            {' · '}
                                            {t('Son kontrol:')}{' '}
                                            <span className="font-medium text-slate-700">
                                                {timeAgo(update.last_checked_at)}
                                            </span>
                                        </>
                                    )}
                                </p>
                            </div>
                        </div>

                        <div className="flex shrink-0 flex-wrap items-center gap-2">
                            <Button
                                variant="secondary"
                                size="sm"
                                loading={phase === 'checking'}
                                disabled={busy}
                                onClick={checkForUpdates}
                            >
                                <RefreshCw className="h-3.5 w-3.5" />
                                {t('Güncellemeleri Kontrol Et')}
                            </Button>
                            <Button
                                size="sm"
                                loading={phase === 'updating'}
                                disabled={busy || upToDate}
                                title={
                                    upToDate ? t('Uygulama zaten güncel') : undefined
                                }
                                onClick={applyUpdate}
                            >
                                <Download className="h-3.5 w-3.5" />
                                {t('Şimdi Güncelle')}
                            </Button>
                        </div>
                    </div>

                    {busy && (
                        <div className="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <div className="flex items-center gap-2">
                                <Loader2 className="h-4 w-4 animate-spin text-slate-700" />
                                <p className="text-sm font-semibold text-slate-900">
                                    {phase === 'updating'
                                        ? t('Güncelleme uygulanıyor')
                                        : t('Güncellemeler kontrol ediliyor')}
                                </p>
                            </div>
                            <div className="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-200">
                                <div className="h-full w-full animate-pulse bg-slate-900/70" />
                            </div>
                            <ul className="mt-3 space-y-1.5">
                                {progressSteps.map((step, index) => (
                                    <li
                                        key={step}
                                        className="flex items-center gap-2 text-xs text-slate-600"
                                    >
                                        {index === 0 ? (
                                            <Loader2 className="h-3.5 w-3.5 animate-spin text-slate-500" />
                                        ) : (
                                            <span className="ml-1 h-1.5 w-1.5 rounded-full bg-slate-300" />
                                        )}
                                        <span>{step}</span>
                                    </li>
                                ))}
                            </ul>
                            <p className="mt-3 text-[11px] leading-5 text-slate-500">
                                {t('İşlem bitene kadar bu sayfayı kapatma.')}
                            </p>
                        </div>
                    )}

                    {update.needs_rebuild && (
                        <div className="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4">
                            <div className="flex items-start gap-2">
                                <TriangleAlert className="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
                                <div className="min-w-0 flex-1">
                                    <h3 className="text-sm font-semibold text-amber-900">
                                        {t('Kod henüz güncellenmedi')}
                                    </h3>
                                    <p className="mt-1 text-xs leading-5 text-amber-800">
                                        {t(
                                            'Veritabanı v:current olarak işaretlendi ancak çalışan kod v:code. Yeni sürümün özelliklerini görmek için sunucuda kodu güncelleyip servisi yeniden başlatmalısın:',
                                            {
                                                current: update.current_version,
                                                code: update.code_version,
                                            },
                                        )}
                                    </p>
                                    <p className="mt-2 text-[11px] leading-5 text-amber-700">
                                        {t('Çalışma ortamı:')}{' '}
                                        {t(
                                            environmentLabels[
                                                update.environment
                                            ] ?? update.environment,
                                        )}
                                    </p>
                                    {update.environment === 'kubernetes' && (
                                        <p className="mt-1 text-[11px] leading-5 text-amber-700">
                                            {t(
                                                "Kubernetes ortamındasın: önce yeni kodu imaja build edip registry'ye gönder, sonra deployment'ı güncelle.",
                                            )}
                                        </p>
                                    )}
                                    <div className="mt-3 flex items-start gap-2">
                                        <pre className="min-w-0 flex-1 overflow-x-auto rounded-lg bg-slate-900 px-3 py-2 font-mono text-xs leading-5 text-slate-100">
                                            {update.deploy_command}
                                        </pre>
                                        <Button
                                            variant="secondary"
                                            size="sm"
                                            onClick={() => void copyCommands()}
                                        >
                                            {commandsCopied ? (
                                                <Check className="h-3.5 w-3.5" />
                                            ) : (
                                                <Copy className="h-3.5 w-3.5" />
                                            )}
                                            {commandsCopied
                                                ? t('Kopyalandı')
                                                : t('Kopyala')}
                                        </Button>
                                    </div>
                                    <p className="mt-2 text-[11px] leading-5 text-amber-700">
                                        {t('Sunucuda yapman gerekenler')}
                                    </p>
                                </div>
                            </div>
                        </div>
                    )}

                    <div className="mt-5 rounded-xl bg-slate-50 p-3 text-[11px] leading-5 text-slate-500">
                        {t(
                            'Bu işlem yalnızca migrationları çalıştırır ve sürümü kaydeder; sunucudaki kodu değiştirmez. Yeni kod için sunucuda git pull + docker compose up -d --build gerekir.',
                        )}
                    </div>
                </Card>

                <Card>
                    <h2 className="text-sm font-semibold text-slate-900">
                        {t('Güncelleme kaynağı')}
                    </h2>
                    <dl className="mt-5 space-y-4">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <dt className="text-xs text-slate-500">
                                {t('GitHub deposu')}
                            </dt>
                            <dd className="font-mono text-xs text-slate-700">
                                {repository}
                            </dd>
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <dt className="text-xs text-slate-500">
                                {t('Otomatik kontrol planı')}
                            </dt>
                            <dd className="font-mono text-xs text-slate-700">
                                {checkInterval}
                            </dd>
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <dt className="text-xs text-slate-500">
                                {t('Güncelleme yöntemi')}
                            </dt>
                            <dd className="text-xs text-slate-700">
                                {t(
                                    'Migration çalıştırılır, sürüm damgalanır ve cache temizlenir. Başarısızlıkta otomatik geri dönülür.',
                                )}
                            </dd>
                        </div>
                    </dl>
                </Card>

                <Card>
                    <h2 className="text-sm font-semibold text-slate-900">
                        {t('Sistem Durumu')}
                    </h2>
                    <dl className="mt-5 space-y-4">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <dt className="text-xs text-slate-500">{t('Veritabanı')}</dt>
                            <dd className={`inline-flex items-center gap-1.5 text-xs font-medium ${health.database.ok ? 'text-emerald-700' : 'text-rose-700'}`}>
                                <span className={`h-1.5 w-1.5 rounded-full ${health.database.ok ? 'bg-emerald-500' : 'bg-rose-500'}`} />
                                {health.database.ok ? t('Çalışıyor') : t('Hata')}
                            </dd>
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <dt className="text-xs text-slate-500">{t('Önbellek')}</dt>
                            <dd className={`inline-flex items-center gap-1.5 text-xs font-medium ${health.cache.ok ? 'text-emerald-700' : 'text-rose-700'}`}>
                                <span className={`h-1.5 w-1.5 rounded-full ${health.cache.ok ? 'bg-emerald-500' : 'bg-rose-500'}`} />
                                {health.cache.ok ? t('Çalışıyor') : t('Hata')}
                            </dd>
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <dt className="text-xs text-slate-500">{t('Kuyruk')}</dt>
                            <dd className="text-xs text-slate-700">
                                {t('Bekleyen iş')}: {health.queue.pending_jobs ?? '—'}
                                {' · '}
                                <span className={health.queue.failed_jobs ? 'font-semibold text-rose-700' : ''}>
                                    {t('Başarısız iş')}: {health.queue.failed_jobs ?? '—'}
                                </span>
                            </dd>
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <dt className="text-xs text-slate-500">{t('Monitör zamanlayıcı')}</dt>
                            <dd className="font-mono text-xs text-slate-700">
                                {health.scheduler.last_dispatch_at
                                    ? timeAgo(health.scheduler.last_dispatch_at)
                                    : t('Henüz çalışmadı')}
                            </dd>
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <dt className="text-xs text-slate-500">{t('Heartbeat zamanlayıcı')}</dt>
                            <dd className="font-mono text-xs text-slate-700">
                                {health.scheduler.last_heartbeat_check_at
                                    ? timeAgo(health.scheduler.last_heartbeat_check_at)
                                    : t('Henüz çalışmadı')}
                            </dd>
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <dt className="text-xs text-slate-500">{t('Diskte boş alan')}</dt>
                            <dd className="font-mono text-xs text-slate-700">
                                {health.disk_free_mb !== null ? `${health.disk_free_mb.toLocaleString()} MB` : '—'}
                            </dd>
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <dt className="text-xs text-slate-500">{t('Depolama bağlantısı')}</dt>
                            <dd className={`text-xs font-medium ${health.storage_link ? 'text-emerald-700' : 'text-rose-700'}`}>
                                {health.storage_link ? t('Bağlı') : t('Bağlı değil')}
                            </dd>
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <dt className="text-xs text-slate-500">{t('PHP sürümü')}</dt>
                            <dd className="font-mono text-xs text-slate-700">{health.php_version}</dd>
                        </div>
                    </dl>
                </Card>

                <Card>
                    <div className="flex items-center gap-2">
                        <KeyRound className="h-4 w-4 text-slate-400" />
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('API Tokenları')}
                        </h2>
                    </div>
                    <p className="mt-1 text-xs leading-5 text-slate-500">
                        {t('Tokenlar yalnızca oluşturulurken gösterilir. Salt okunur tokenlar veri okuyabilir, yazma yetkili tokenlar monitör oluşturup güncelleyebilir.')}
                    </p>

                    {page.props.apiTokenPlain ? (
                        <div className="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3">
                            <p className="text-xs font-semibold text-amber-900">
                                {t('Yeni token (bir kez gösteriliyor)')}
                            </p>
                            <code className="mt-1 block break-all font-mono text-xs text-amber-900">
                                {String(page.props.apiTokenPlain)}
                            </code>
                        </div>
                    ) : null}

                    <form
                        className="mt-4 flex flex-col gap-2 sm:flex-row sm:items-end"
                        onSubmit={(event) => {
                            event.preventDefault();
                            tokenForm.post(route('settings.api-tokens.store'), {
                                preserveScroll: true,
                                onSuccess: () => tokenForm.reset('name'),
                            });
                        }}
                    >
                        <input
                            type="text"
                            value={tokenForm.data.name}
                            onChange={(event) => tokenForm.setData('name', event.target.value)}
                            placeholder={t('Token adı')}
                            className="w-full sm:max-w-56"
                            required
                        />
                        <select
                            value={tokenForm.data.allow_write ? 'write' : 'read'}
                            onChange={(event) =>
                                tokenForm.setData('allow_write', event.target.value === 'write')
                            }
                            className="sm:w-44"
                            aria-label={t('Kapsam')}
                        >
                            <option value="read">{t('Salt okunur')}</option>
                            <option value="write">{t('Okuma + yazma')}</option>
                        </select>
                        <select
                            value={tokenForm.data.expires_in_days}
                            onChange={(event) =>
                                tokenForm.setData('expires_in_days', Number(event.target.value))
                            }
                            className="sm:w-40"
                            aria-label={t('Süre')}
                        >
                            <option value={0}>{t('Süresiz')}</option>
                            <option value={30}>{t('30 gün')}</option>
                            <option value={90}>{t('90 gün')}</option>
                            <option value={365}>{t('1 yıl')}</option>
                        </select>
                        <Button type="submit" size="sm" loading={tokenForm.processing}>
                            {t('Token oluştur')}
                        </Button>
                    </form>
                    {tokenForm.errors.name && (
                        <p className="mt-1 text-xs font-medium text-rose-600">{tokenForm.errors.name}</p>
                    )}

                    <div className="mt-4 divide-y divide-slate-100">
                        {apiTokens.length === 0 ? (
                            <p className="py-4 text-sm text-slate-400">{t('Henüz token yok.')}</p>
                        ) : (
                            apiTokens.map((apiToken) => (
                                <div key={apiToken.id} className="flex flex-wrap items-center gap-2 py-3">
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate text-sm font-medium text-slate-800">
                                            {apiToken.name}
                                        </span>
                                        <span className="block text-[11px] text-slate-400">
                                            {apiToken.scopes.join(' + ')}
                                            {apiToken.expires_at
                                                ? ` · ${t('Bitiş')}: ${apiToken.expires_at.slice(0, 10)}`
                                                : ` · ${t('Süresiz')}`}
                                            {apiToken.last_used_at
                                                ? ` · ${t('Son kullanım')}: ${timeAgo(apiToken.last_used_at)}`
                                                : ''}
                                        </span>
                                    </span>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            router.delete(route('settings.api-tokens.destroy', apiToken.id), {
                                                preserveScroll: true,
                                            })
                                        }
                                        title={t('Sil')}
                                        className="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                    >
                                        <Trash2 className="h-4 w-4" />
                                    </button>
                                </div>
                            ))
                        )}
                    </div>
                </Card>

                <Card>
                    <h2 className="text-sm font-semibold text-slate-900">
                        {t('Son işlemler')}
                    </h2>
                    <div className="mt-4 divide-y divide-slate-100">
                        {auditLogs.length === 0 ? (
                            <p className="py-4 text-sm text-slate-400">{t('Henüz kayıt yok.')}</p>
                        ) : (
                            auditLogs.map((log) => (
                                <div key={log.id} className="flex flex-wrap items-center gap-2 py-3">
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate text-sm font-medium text-slate-800">
                                            {t(auditActionLabels[log.action] ?? log.action)}
                                            {log.description ? ` · ${log.description}` : ''}
                                        </span>
                                        <span className="block text-[11px] text-slate-400">
                                            {log.user_name ?? t('Sistem')}
                                            {log.ip_address ? ` · ${log.ip_address}` : ''}
                                        </span>
                                    </span>
                                    <span className="shrink-0 text-[11px] text-slate-400">
                                        {log.created_at ? timeAgo(log.created_at) : ''}
                                    </span>
                                </div>
                            ))
                        )}
                    </div>
                </Card>

                <Card>
                    <div className="flex items-center gap-2">
                        <Globe2 className="h-4 w-4 text-slate-400" />
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('Probe Agentlar')}
                        </h2>
                    </div>
                    <p className="mt-1 text-xs leading-5 text-slate-500">
                        {t('Agentlar bölge kodlarıyla eşleşen monitörleri kendi ağlarından kontrol eder. Betik: agent/uptimebot-agent.php')}
                    </p>

                    {page.props.agentTokenPlain ? (
                        <div className="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3">
                            <p className="text-xs font-semibold text-amber-900">
                                {t('Yeni agent tokenı (bir kez gösteriliyor)')}
                            </p>
                            <code className="mt-1 block break-all font-mono text-xs text-amber-900">
                                {String(page.props.agentTokenPlain)}
                            </code>
                        </div>
                    ) : null}

                    <form
                        className="mt-4 flex flex-col gap-2 sm:flex-row sm:items-end"
                        onSubmit={(event) => {
                            event.preventDefault();
                            agentForm.post(route('settings.agents.store'), {
                                preserveScroll: true,
                                onSuccess: () => agentForm.reset('name', 'regions'),
                            });
                        }}
                    >
                        <input
                            type="text"
                            value={agentForm.data.name}
                            onChange={(event) => agentForm.setData('name', event.target.value)}
                            placeholder={t('Agent adı')}
                            className="w-full sm:max-w-56"
                            required
                        />
                        <input
                            type="text"
                            value={agentForm.data.regions}
                            onChange={(event) => agentForm.setData('regions', event.target.value)}
                            placeholder={t('Bölge kodları (örn. eu)')}
                            className="w-full font-mono sm:max-w-44"
                        />
                        <Button type="submit" size="sm" loading={agentForm.processing}>
                            {t('Agent oluştur')}
                        </Button>
                    </form>
                    {agentForm.errors.name && (
                        <p className="mt-1 text-xs font-medium text-rose-600">{agentForm.errors.name}</p>
                    )}

                    <div className="mt-4 divide-y divide-slate-100">
                        {agents.length === 0 ? (
                            <p className="py-4 text-sm text-slate-400">{t('Henüz agent yok.')}</p>
                        ) : (
                            agents.map((agent) => (
                                <div key={agent.id} className="flex flex-wrap items-center gap-2 py-3">
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate text-sm font-medium text-slate-800">
                                            {agent.name}
                                        </span>
                                        <span className="block text-[11px] text-slate-400">
                                            {agent.regions.length > 0 ? agent.regions.join(', ') : t('Tüm bölgeler')}
                                            {' · '}
                                            {agent.last_seen_at ? timeAgo(agent.last_seen_at) : t('Henüz bağlanmadı')}
                                            {' · '}
                                            {t(':count kontrol', { count: agent.checks_count })}
                                        </span>
                                    </span>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            router.delete(route('settings.agents.destroy', agent.id), {
                                                preserveScroll: true,
                                            })
                                        }
                                        title={t('Sil')}
                                        className="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                    >
                                        <Trash2 className="h-4 w-4" />
                                    </button>
                                </div>
                            ))
                        )}
                    </div>
                </Card>

                <Card>
                    <div className="flex items-center gap-2">
                        <Archive className="h-4 w-4 text-slate-400" />
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('Yedekler')}
                        </h2>
                    </div>
                    <p className="mt-1 text-xs leading-5 text-slate-500">
                        {t('Yedekler veritabanı ve depolama dosyalarını içerir. Geri yükleme sunucuda "php artisan app:restore <dosya>" komutuyla yapılır.')}
                    </p>

                    <div className="mt-3">
                        <Button
                            size="sm"
                            loading={backupCreating}
                            onClick={() => {
                                setBackupCreating(true);
                                router.post(route('settings.backups.store'), {}, {
                                    preserveScroll: true,
                                    onFinish: () => setBackupCreating(false),
                                });
                            }}
                        >
                            {t('Şimdi yedek al')}
                        </Button>
                    </div>

                    <div className="mt-4 divide-y divide-slate-100">
                        {backups.length === 0 ? (
                            <p className="py-4 text-sm text-slate-400">{t('Henüz yedek yok.')}</p>
                        ) : (
                            backups.map((backup) => (
                                <div key={backup.name} className="flex flex-wrap items-center gap-2 py-3">
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate font-mono text-xs font-medium text-slate-800">
                                            {backup.name}
                                        </span>
                                        <span className="block text-[11px] text-slate-400">
                                            {formatDateTime(backup.created_at)}
                                            {' · '}
                                            {backup.size > 1024 * 1024
                                                ? `${(backup.size / 1024 / 1024).toFixed(1)} MB`
                                                : `${Math.max(1, Math.round(backup.size / 1024))} KB`}
                                        </span>
                                    </span>
                                    <a
                                        href={route('settings.backups.download', backup.name)}
                                        className="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
                                    >
                                        <Download className="h-3.5 w-3.5" />
                                        {t('İndir')}
                                    </a>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            router.delete(route('settings.backups.destroy', backup.name), {
                                                preserveScroll: true,
                                            })
                                        }
                                        title={t('Sil')}
                                        className="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                    >
                                        <Trash2 className="h-4 w-4" />
                                    </button>
                                </div>
                            ))
                        )}
                    </div>
                </Card>
            </div>
        </AppLayout>
    );
}
