import AppLayout from '@/Layouts/AppLayout';
import MaintenanceForm from '@/Pages/Maintenance/Form';
import PageHeader from '@/Components/ui/PageHeader';
import type {
    MaintenanceFormMonitor,
    MaintenanceFormWindow,
} from '@/Pages/Maintenance/Form';
import { Head } from '@inertiajs/react';

interface MaintenanceEditProps {
    window: MaintenanceFormWindow;
    monitors: MaintenanceFormMonitor[];
}

export default function MaintenanceEdit({ window, monitors }: MaintenanceEditProps) {
    return (
        <AppLayout>
            <Head title={`${window.title} düzenle`} />

            <PageHeader
                title="Bakım penceresini düzenle"
                description={window.monitor.name}
                backHref={route('maintenance-windows.index')}
                backLabel="Bakım"
            />

            <MaintenanceForm
                window={window}
                monitors={monitors}
                action={route('maintenance-windows.update', window.id)}
                method="put"
                submitLabel="Değişiklikleri kaydet"
                cancelHref={route('maintenance-windows.index')}
            />
        </AppLayout>
    );
}
