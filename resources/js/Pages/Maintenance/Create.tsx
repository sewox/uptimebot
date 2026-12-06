import AppLayout from '@/Layouts/AppLayout';
import MaintenanceForm from '@/Pages/Maintenance/Form';
import PageHeader from '@/Components/ui/PageHeader';
import type { MaintenanceFormMonitor } from '@/Pages/Maintenance/Form';
import { Head } from '@inertiajs/react';

interface MaintenanceCreateProps {
    monitors: MaintenanceFormMonitor[];
    defaultMonitorId: number | null;
    defaultStartsAt: string;
    defaultEndsAt: string;
}

export default function MaintenanceCreate({
    monitors,
    defaultMonitorId,
    defaultStartsAt,
    defaultEndsAt,
}: MaintenanceCreateProps) {
    return (
        <AppLayout>
            <Head title="Yeni Bakım Penceresi" />

            <PageHeader
                title="Yeni Bakım Penceresi"
                description="Planlı çalışma sırasında kesinti ve bildirimleri bastır."
                backHref={route('maintenance-windows.index')}
                backLabel="Bakım"
            />

            <MaintenanceForm
                monitors={monitors}
                defaultMonitorId={defaultMonitorId}
                defaultStartsAt={defaultStartsAt}
                defaultEndsAt={defaultEndsAt}
                action={route('maintenance-windows.store')}
                method="post"
                submitLabel="Bakımı planla"
                cancelHref={route('maintenance-windows.index')}
            />
        </AppLayout>
    );
}
