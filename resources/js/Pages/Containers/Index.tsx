import AppLayout from '@/Layouts/AppLayout';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import EmptyState from '@/Components/ui/EmptyState';
import PageHeader from '@/Components/ui/PageHeader';
import { t } from '@/lib/i18n';
import { cn, formatDateTime } from '@/lib/utils';
import { Head, Link } from '@inertiajs/react';
import { Container, Plus, TriangleAlert } from 'lucide-react';

interface ContainerSummary {
    id: string;
    name: string;
    image: string;
    state: string;
    status: string;
    created_at: string | null;
}

interface ContainersIndexProps {
    containers: ContainerSummary[];
    error: string | null;
    endpoint: string;
}

const stateTones: Record<string, string> = {
    running: 'bg-emerald-50 text-emerald-700',
    paused: 'bg-amber-50 text-amber-700',
    restarting: 'bg-amber-50 text-amber-700',
    exited: 'bg-rose-50 text-rose-700',
    dead: 'bg-rose-50 text-rose-700',
    created: 'bg-slate-100 text-slate-600',
    removing: 'bg-amber-50 text-amber-700',
};

export default function ContainersIndex({
    containers,
    error,
    endpoint,
}: ContainersIndexProps) {
    return (
        <AppLayout>
            <Head title={t('Containerlar')} />

            <PageHeader
                title={t('Containerlar')}
                description={t('Docker hostundaki containerların anlık durumu.')}
            />

            <div className="mb-4 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                <span>{t('Docker endpoint')}:</span>
                <code className="rounded bg-slate-100 px-2 py-0.5 font-mono text-slate-700">
                    {endpoint}
                </code>
            </div>

            {error ? (
                <Card className="border-amber-200 bg-amber-50">
                    <div className="flex items-start gap-2">
                        <TriangleAlert className="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
                        <div>
                            <p className="text-sm font-semibold text-amber-900">
                                {t('Docker erişilemedi')}
                            </p>
                            <p className="mt-1 font-mono text-xs break-all text-amber-800">{error}</p>
                            <p className="mt-2 text-xs leading-5 text-amber-800">
                                {t("Aynı sunucudaki containerları görmek için Docker soketini uygulamaya salt-okunur bağlayın ya da bir probe agent kullanın.")}
                            </p>
                        </div>
                    </div>
                </Card>
            ) : containers.length === 0 ? (
                <EmptyState
                    icon={Container}
                    title={t('Container bulunamadı')}
                    description={t('Bu Docker hostunda listelenecek container yok.')}
                />
            ) : (
                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {containers.map((container) => (
                        <Card key={container.id} className="p-4">
                            <div className="flex items-start justify-between gap-3">
                                <div className="min-w-0">
                                    <div className="truncate text-sm font-semibold text-slate-900">
                                        {container.name}
                                    </div>
                                    <div className="mt-0.5 truncate font-mono text-[11px] text-slate-400">
                                        {container.id} · {container.image}
                                    </div>
                                </div>
                                <span
                                    className={cn(
                                        'shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold',
                                        stateTones[container.state] ?? 'bg-slate-100 text-slate-600',
                                    )}
                                >
                                    {container.state || '—'}
                                </span>
                            </div>
                            <p className="mt-2 truncate text-xs text-slate-500">{container.status}</p>
                            <div className="mt-3 flex items-center justify-between gap-2 border-t border-slate-100 pt-3">
                                <span className="text-[11px] text-slate-400">
                                    {container.created_at ? formatDateTime(container.created_at) : ''}
                                </span>
                                <Link
                                    href={route('monitors.create', {
                                        container: container.name,
                                        endpoint,
                                    })}
                                >
                                    <Button variant="secondary" size="sm">
                                        <Plus className="h-3.5 w-3.5" />
                                        {t('Monitör oluştur')}
                                    </Button>
                                </Link>
                            </div>
                        </Card>
                    ))}
                </div>
            )}
        </AppLayout>
    );
}
