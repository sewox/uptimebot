import AppLayout from '@/Layouts/AppLayout';
import MonitorForm from '@/Components/MonitorForm';
import PageHeader from '@/Components/ui/PageHeader';
import type { MonitorFormMonitor } from '@/Components/MonitorForm';
import { t } from '@/lib/i18n';
import type { NotificationChannel, Project } from '@/types';
import { Head } from '@inertiajs/react';

interface EditMonitorProps {
    monitor: MonitorFormMonitor;
    projects: Project[];
    channels: NotificationChannel[];
}

export default function EditMonitor({
    monitor,
    projects,
    channels,
}: EditMonitorProps) {
    return (
        <AppLayout>
            <Head title={t(':name düzenle', { name: monitor.name })} />

            <PageHeader
                title={t('Monitörü düzenle')}
                description={monitor.name}
                backHref={route('monitors.show', monitor.id)}
                backLabel={t('Monitör detayı')}
            />

            <MonitorForm
                monitor={monitor}
                projects={projects}
                channels={channels}
                action={route('monitors.update', monitor.id)}
                method="put"
                submitLabel={t('Değişiklikleri kaydet')}
                cancelHref={route('monitors.show', monitor.id)}
            />
        </AppLayout>
    );
}
