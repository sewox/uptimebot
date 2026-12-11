import AppLayout from '@/Layouts/AppLayout';
import MaintenanceForm from '@/Pages/Maintenance/Form';
import PageHeader from '@/Components/ui/PageHeader';
import { t } from '@/lib/i18n';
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
            <Head title={t(':title düzenle', { title: window.title })} />

            <PageHeader
                title={t('Bakım penceresini düzenle')}
                description={window.monitor.name}
                backHref={route('maintenance-windows.index')}
                backLabel={t('Bakım')}
            />

            <MaintenanceForm
                window={window}
                monitors={monitors}
                action={route('maintenance-windows.update', window.id)}
                method="put"
                submitLabel={t('Değişiklikleri kaydet')}
                cancelHref={route('maintenance-windows.index')}
            />
        </AppLayout>
    );
}
