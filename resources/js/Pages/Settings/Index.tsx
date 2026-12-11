import AppLayout from '@/Layouts/AppLayout';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import PageHeader from '@/Components/ui/PageHeader';
import { t } from '@/lib/i18n';
import { timeAgo } from '@/lib/utils';
import { Head, router } from '@inertiajs/react';
import { Check, Copy, Download, Loader2, Package, RefreshCw, TriangleAlert } from 'lucide-react';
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
}

type UpdatePhase = 'idle' | 'checking' | 'updating';

const environmentLabels: Record<string, string> = {
    kubernetes: 'Kubernetes',
    docker: 'Docker',
    other: 'Diğer',
};

export default function Settings({
    update,
    checkInterval,
    repository,
}: SettingsProps) {
    const [phase, setPhase] = useState<UpdatePhase>('idle');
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
            </div>
        </AppLayout>
    );
}
