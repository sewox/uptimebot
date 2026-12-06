import AppLayout from '@/Layouts/AppLayout';
import MonitorForm from '@/Components/MonitorForm';
import PageHeader from '@/Components/ui/PageHeader';
import type { MonitorFormMonitor } from '@/Components/MonitorForm';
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
            <Head title={`${monitor.name} düzenle`} />

            <PageHeader
                title="Monitörü düzenle"
                description={monitor.name}
                backHref={route('monitors.show', monitor.id)}
                backLabel="Monitör detayı"
            />

            <MonitorForm
                monitor={monitor}
                projects={projects}
                channels={channels}
                action={route('monitors.update', monitor.id)}
                method="put"
                submitLabel="Değişiklikleri kaydet"
                cancelHref={route('monitors.show', monitor.id)}
            />
        </AppLayout>
    );
}
