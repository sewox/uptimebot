import AppLayout from '@/Layouts/AppLayout';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import EmptyState from '@/Components/ui/EmptyState';
import PageHeader from '@/Components/ui/PageHeader';
import { t } from '@/lib/i18n';
import { formatDateTime, timeAgo } from '@/lib/utils';
import type { MaintenanceWindow } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import {
    CalendarClock,
    CheckCircle2,
    Clock3,
    Pencil,
    Plus,
    Trash2,
    Wrench,
} from 'lucide-react';

interface MaintenanceIndexProps {
    windows: MaintenanceWindow[];
    stats: {
        active: number;
        upcoming: number;
        finished: number;
    };
}

const statusStyles: Record<MaintenanceWindow['status'], string> = {
    active: 'border-amber-200 bg-amber-50 text-amber-700',
    upcoming: 'border-sky-200 bg-sky-50 text-sky-700',
    finished: 'border-slate-200 bg-slate-50 text-slate-500',
};

export default function MaintenanceIndex({ windows, stats }: MaintenanceIndexProps) {
    const statCards = [
        {
            label: 'Devam eden',
            value: stats.active,
            icon: Wrench,
            tone: 'bg-amber-50 text-amber-600',
        },
        {
            label: 'Planlanan',
            value: stats.upcoming,
            icon: CalendarClock,
            tone: 'bg-sky-50 text-sky-600',
        },
        {
            label: 'Tamamlanan',
            value: stats.finished,
            icon: CheckCircle2,
            tone: 'bg-emerald-50 text-emerald-600',
        },
    ];

    return (
        <AppLayout>
            <Head title={t('Bakım Pencereleri')} />

            <PageHeader
                title={t('Bakım Pencereleri')}
                description={t(
                    'Planlı çalışmalarda kesinti ve bildirimleri geçici olarak sustur.',
                )}
                actions={
                    <Link href={route('maintenance-windows.create')}>
                        <Button>
                            <Plus className="h-4 w-4" />
                            {t('Yeni Bakım')}
                        </Button>
                    </Link>
                }
            />

            <div className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                {statCards.map((stat) => {
                    const Icon = stat.icon;

                    return (
                        <Card key={stat.label} className="p-4">
                            <div className="flex items-center justify-between">
                                <span className="text-xs font-medium text-slate-500">
                                    {t(stat.label)}
                                </span>
                                <span
                                    className={`flex h-8 w-8 items-center justify-center rounded-lg ${stat.tone}`}
                                >
                                    <Icon className="h-4 w-4" />
                                </span>
                            </div>
                            <div className="mt-2 text-2xl font-semibold tabular-nums text-slate-900">
                                {stat.value}
                            </div>
                        </Card>
                    );
                })}
            </div>

            {windows.length === 0 ? (
                <EmptyState
                    icon={Wrench}
                    title={t('Henüz bakım penceresi yok')}
                    description={t(
                        'Planlı bir çalışma öncesinde bakım penceresi oluştur; bu sürede yeni kesinti ve bildirim açılmaz.',
                    )}
                    action={
                        <Link href={route('maintenance-windows.create')}>
                            <Button>
                                <Plus className="h-4 w-4" />
                                {t('Bakım Ekle')}
                            </Button>
                        </Link>
                    }
                />
            ) : (
                <div className="space-y-3">
                    {windows.map((maintenance) => (
                        <Card key={maintenance.id} className="p-4 sm:p-5">
                            <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div className="flex min-w-0 items-start gap-3">
                                    <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                                        <Wrench className="h-5 w-5" />
                                    </div>
                                    <div className="min-w-0">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h2 className="text-sm font-semibold text-slate-900">
                                                {maintenance.title}
                                            </h2>
                                            <span
                                                className={`rounded-full border px-2 py-0.5 text-[10px] font-medium ${statusStyles[maintenance.status]}`}
                                            >
                                                {maintenance.status_label}
                                            </span>
                                        </div>
                                        <div className="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                            <Link
                                                href={route(
                                                    'monitors.show',
                                                    maintenance.monitor.id,
                                                )}
                                                className="font-medium text-slate-700 hover:underline"
                                            >
                                                {maintenance.monitor.name}
                                            </Link>
                                            {maintenance.monitor.project && (
                                                <span className="inline-flex items-center gap-1.5">
                                                    <span
                                                        className="h-1.5 w-1.5 rounded-full"
                                                        style={{
                                                            backgroundColor:
                                                                maintenance.monitor.project
                                                                    .color,
                                                        }}
                                                    />
                                                    {maintenance.monitor.project.name}
                                                </span>
                                            )}
                                        </div>
                                        <div className="mt-2 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                            <span className="inline-flex items-center gap-1">
                                                <Clock3 className="h-3 w-3" />
                                                {formatDateTime(maintenance.starts_at)} –{' '}
                                                {formatDateTime(maintenance.ends_at)}
                                            </span>
                                            <span className="text-slate-300">·</span>
                                            <span>{timeAgo(maintenance.starts_at)}</span>
                                        </div>
                                        {maintenance.description && (
                                            <p className="mt-2 max-w-2xl text-xs leading-5 text-slate-500">
                                                {maintenance.description}
                                            </p>
                                        )}
                                    </div>
                                </div>

                                <div className="flex shrink-0 items-center gap-1 self-end sm:self-start">
                                    <Link
                                        href={route(
                                            'maintenance-windows.edit',
                                            maintenance.id,
                                        )}
                                    >
                                        <Button variant="ghost" size="sm">
                                            <Pencil className="h-3.5 w-3.5" />
                                        </Button>
                                    </Link>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        className="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                        onClick={() => {
                                            if (
                                                window.confirm(
                                                    t(
                                                        '":title" bakım penceresi silinsin mi?',
                                                        {
                                                            title: maintenance.title,
                                                        },
                                                    ),
                                                )
                                            ) {
                                                router.delete(
                                                    route(
                                                        'maintenance-windows.destroy',
                                                        maintenance.id,
                                                    ),
                                                );
                                            }
                                        }}
                                    >
                                        <Trash2 className="h-3.5 w-3.5" />
                                    </Button>
                                </div>
                            </div>
                        </Card>
                    ))}
                </div>
            )}
        </AppLayout>
    );
}
