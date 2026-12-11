import AppLayout from '@/Layouts/AppLayout';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import PageHeader from '@/Components/ui/PageHeader';
import { t } from '@/lib/i18n';
import { timeAgo } from '@/lib/utils';
import { Head, router } from '@inertiajs/react';
import { Download, Package, RefreshCw } from 'lucide-react';
import { useState } from 'react';

interface SettingsProps {
    update: {
        current_version: string;
        latest_version: string | null;
        available: boolean;
        last_checked_at: string | null;
    };
    checkInterval: string;
    repository: string;
}

export default function Settings({
    update,
    checkInterval,
    repository,
}: SettingsProps) {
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
                                loading={checkingUpdates}
                                onClick={checkForUpdates}
                            >
                                <RefreshCw className="h-3.5 w-3.5" />
                                {t('Güncellemeleri Kontrol Et')}
                            </Button>
                            <Button size="sm" loading={updatingApp} onClick={applyUpdate}>
                                <Download className="h-3.5 w-3.5" />
                                {t('Şimdi Güncelle')}
                            </Button>
                        </div>
                    </div>

                    <div className="mt-5 rounded-xl bg-slate-50 p-3 text-[11px] leading-5 text-slate-500">
                        {t(
                            'Güncelleme kontrolü GitHub Releases üzerinden yapılır. Otomatik kontrol haftalık olarak planlanır; manuel kontrol için yukarıdaki butonu kullanabilirsin.',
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
