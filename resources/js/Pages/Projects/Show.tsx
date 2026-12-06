import AppLayout from '@/Layouts/AppLayout';
import MonitorCard from '@/Components/MonitorCard';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import EmptyState from '@/Components/ui/EmptyState';
import PageHeader from '@/Components/ui/PageHeader';
import { formatUptime } from '@/lib/utils';
import type { Monitor, Project } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { Activity, Pencil, Plus } from 'lucide-react';

interface ProjectShowProps {
    project: Project;
    monitors: Monitor[];
}

export default function ProjectShow({ project, monitors }: ProjectShowProps) {
    const downCount = monitors.filter(
        (monitor) => monitor.is_active && monitor.status === 'down',
    ).length;

    return (
        <AppLayout>
            <Head title={project.name} />

            <PageHeader
                title={project.name}
                description={project.description || 'Bu projedeki tüm monitörler.'}
                backHref={route('projects.index')}
                backLabel="Projeler"
                actions={
                    <>
                        <Link href={route('projects.index')}>
                            <Button variant="secondary" size="sm">
                                <Pencil className="h-3.5 w-3.5" />
                                Projeyi düzenle
                            </Button>
                        </Link>
                        <Link
                            href={route('monitors.create', { project: project.id })}
                        >
                            <Button size="sm">
                                <Plus className="h-3.5 w-3.5" />
                                Yeni Monitör
                            </Button>
                        </Link>
                    </>
                }
            />

            <div className="mb-6 grid gap-4 sm:grid-cols-3">
                <Card className="flex items-center gap-4 p-4">
                    <span
                        className="flex h-10 w-10 items-center justify-center rounded-xl text-sm font-semibold text-white"
                        style={{ backgroundColor: project.color }}
                    >
                        {project.name.charAt(0).toUpperCase()}
                    </span>
                    <div>
                        <div className="text-[10px] uppercase tracking-wide text-slate-400">
                            Monitör
                        </div>
                        <div className="text-lg font-semibold text-slate-900">
                            {monitors.length}
                        </div>
                    </div>
                </Card>

                <Card className="p-4">
                    <div className="text-[10px] uppercase tracking-wide text-slate-400">
                        Aktif kesinti
                    </div>
                    <div
                        className={`mt-1 text-lg font-semibold ${
                            downCount > 0 ? 'text-rose-600' : 'text-slate-900'
                        }`}
                    >
                        {downCount}
                    </div>
                </Card>

                <Card className="p-4">
                    <div className="text-[10px] uppercase tracking-wide text-slate-400">
                        30 günlük uptime
                    </div>
                    <div className="mt-1 text-lg font-semibold text-slate-900">
                        {formatUptime(project.uptime_30d)}
                    </div>
                </Card>
            </div>

            {monitors.length === 0 ? (
                <EmptyState
                    icon={Activity}
                    title="Bu projede monitör yok"
                    description="İlk monitörü ekleyerek bu projeyi izlemeye başla."
                    action={
                        <Link
                            href={route('monitors.create', { project: project.id })}
                        >
                            <Button>
                                <Plus className="h-4 w-4" />
                                Monitör Ekle
                            </Button>
                        </Link>
                    }
                />
            ) : (
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {monitors.map((monitor) => (
                        <MonitorCard key={monitor.id} monitor={monitor} />
                    ))}
                </div>
            )}
        </AppLayout>
    );
}
