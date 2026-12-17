import AppLayout from '@/Layouts/AppLayout';
import MonitorForm from '@/Components/MonitorForm';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import PageHeader from '@/Components/ui/PageHeader';
import { t } from '@/lib/i18n';
import type { NotificationChannel, Project } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { FolderKanban } from 'lucide-react';

interface CreateMonitorProps {
    projects: Project[];
    channels: NotificationChannel[];
    defaultProjectId: number | null;
    defaultDockerContainer?: string | null;
    defaultDockerEndpoint?: string | null;
}

export default function CreateMonitor({
    projects,
    channels,
    defaultProjectId,
    defaultDockerContainer = null,
    defaultDockerEndpoint = null,
}: CreateMonitorProps) {
    return (
        <AppLayout>
            <Head title={t('Yeni Monitör')} />

            <PageHeader
                title={t('Yeni Monitör')}
                description={t('HTTP, SSL veya heartbeat ile izlenecek servisi tanımla. İlk kontrol kısa süre içinde yapılır.')}
                backHref={route('monitors.index')}
                backLabel={t('Monitörler')}
            />

            {projects.length === 0 ? (
                <Card className="mx-auto max-w-xl text-center">
                    <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                        <FolderKanban className="h-6 w-6" />
                    </div>
                    <h2 className="mt-4 text-sm font-semibold text-slate-900">
                        {t('Önce bir proje oluşturmalısın')}
                    </h2>
                    <p className="mt-1 text-sm text-slate-500">
                        {t('Monitörler her zaman bir projeye bağlıdır. Proje oluşturduktan sonra monitör ekleyebilirsin.')}
                    </p>
                    <Link href={route('projects.index')} className="mt-5 inline-block">
                        <Button>{t('Projelere git')}</Button>
                    </Link>
                </Card>
            ) : (
                <MonitorForm
                    projects={projects}
                    channels={channels}
                    defaultProjectId={defaultProjectId}
                    defaultDockerContainer={defaultDockerContainer}
                    defaultDockerEndpoint={defaultDockerEndpoint}
                    action={route('monitors.store')}
                    method="post"
                    submitLabel={t('Monitörü oluştur')}
                    cancelHref={route('monitors.index')}
                />
            )}
        </AppLayout>
    );
}
