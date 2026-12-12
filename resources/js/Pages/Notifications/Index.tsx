import AppLayout from '@/Layouts/AppLayout';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import EmptyState from '@/Components/ui/EmptyState';
import PageHeader from '@/Components/ui/PageHeader';
import { t } from '@/lib/i18n';
import { timeAgo } from '@/lib/utils';
import type { NotificationChannel } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import {
    Bell,
    BellRing,
    Mail,
    MessageSquare,
    MessagesSquare,
    Pencil,
    Plus,
    Send,
    Smartphone,
    Trash2,
    Users,
    Webhook,
} from 'lucide-react';
import { useState } from 'react';
import type { LucideIcon } from 'lucide-react';

interface LogEntry {
    id: number;
    event: string;
    status: string;
    error: string | null;
    channel: string | null;
    monitor: string | null;
    created_at: string | null;
}

interface NotificationsIndexProps {
    channels: NotificationChannel[];
    logs: LogEntry[];
}

const typeMeta: Record<
    NotificationChannel['type'],
    { label: string; icon: LucideIcon; tone: string }
> = {
    email: { label: t('E-posta'), icon: Mail, tone: 'bg-sky-50 text-sky-600' },
    telegram: { label: 'Telegram', icon: Send, tone: 'bg-indigo-50 text-indigo-600' },
    webhook: { label: 'Webhook', icon: Webhook, tone: 'bg-amber-50 text-amber-600' },
    slack: { label: 'Slack', icon: MessageSquare, tone: 'bg-fuchsia-50 text-fuchsia-600' },
    discord: { label: 'Discord', icon: MessagesSquare, tone: 'bg-indigo-50 text-indigo-600' },
    ntfy: { label: 'ntfy', icon: Bell, tone: 'bg-emerald-50 text-emerald-600' },
    teams: { label: 'Microsoft Teams', icon: Users, tone: 'bg-indigo-50 text-indigo-600' },
    pushover: { label: 'Pushover', icon: Smartphone, tone: 'bg-cyan-50 text-cyan-600' },
};

function eventLabel(event: string): string {
    switch (event) {
        case 'incident_opened':
            return t('Kesinti');
        case 'incident_resolved':
            return t('Düzelme');
        case 'incident_reminder':
            return t('Hatırlatma');
        case 'test':
            return 'Test';
        default:
            return event;
    }
}

export default function NotificationsIndex({
    channels,
    logs,
}: NotificationsIndexProps) {
    const [testingId, setTestingId] = useState<number | null>(null);

    const testChannel = (channel: NotificationChannel) => {
        setTestingId(channel.id);
        router.post(route('notifications.test', channel.id), {}, {
            preserveScroll: true,
            onFinish: () => setTestingId(null),
        });
    };

    return (
        <AppLayout>
            <Head title={t('Bildirimler')} />

            <PageHeader
                title={t('Bildirimler')}
                description={t(
                    'Kesinti ve düzelme bildirimlerini e-posta, Telegram veya webhook ile al.',
                )}
                actions={
                    <Link href={route('notifications.create')}>
                        <Button>
                            <Plus className="h-4 w-4" />
                            {t('Yeni Kanal')}
                        </Button>
                    </Link>
                }
            />

            {channels.length === 0 ? (
                <EmptyState
                    icon={BellRing}
                    title={t('Henüz bildirim kanalı yok')}
                    description={t(
                        'E-posta, Telegram veya webhook kanalı ekleyerek kesintilerden haberdar ol.',
                    )}
                    action={
                        <Link href={route('notifications.create')}>
                            <Button>
                                <Plus className="h-4 w-4" />
                                {t('Kanal Ekle')}
                            </Button>
                        </Link>
                    }
                />
            ) : (
                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {channels.map((channel) => {
                        const meta = typeMeta[channel.type];
                        const Icon = meta.icon;

                        return (
                            <Card key={channel.id} className="flex flex-col">
                                <div className="flex items-start justify-between gap-3">
                                    <div className="flex min-w-0 items-center gap-3">
                                        <span
                                            className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-xl ${meta.tone}`}
                                        >
                                            <Icon className="h-4 w-4" />
                                        </span>
                                        <div className="min-w-0">
                                            <div className="truncate text-sm font-semibold text-slate-900">
                                                {channel.name}
                                            </div>
                                            <div className="text-[11px] text-slate-400">
                                                {meta.label}
                                            </div>
                                        </div>
                                    </div>
                                    <span
                                        className={`rounded-full px-2 py-0.5 text-[10px] font-medium ${
                                            channel.is_active
                                                ? 'bg-emerald-50 text-emerald-700'
                                                : 'bg-slate-100 text-slate-500'
                                        }`}
                                    >
                                        {channel.is_active ? t('Aktif') : t('Pasif')}
                                    </span>
                                </div>

                                <p className="mt-3 truncate rounded-lg bg-slate-50 px-3 py-2 font-mono text-[11px] text-slate-500">
                                    {channel.summary || '—'}
                                </p>

                                <div className="mt-3 text-[11px] text-slate-400">
                                    {t(':count monitöre bağlı', {
                                        count: channel.monitors_count ?? 0,
                                    })}
                                </div>

                                <div className="mt-4 flex items-center gap-1 border-t border-slate-100 pt-3">
                                    <Button
                                        variant="secondary"
                                        size="sm"
                                        loading={testingId === channel.id}
                                        onClick={() => testChannel(channel)}
                                    >
                                        {t('Test gönder')}
                                    </Button>
                                    <Link
                                        href={route('notifications.edit', channel.id)}
                                        className="ml-auto"
                                    >
                                        <Button variant="ghost" size="sm">
                                            <Pencil className="h-3.5 w-3.5" />
                                            {t('Düzenle')}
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
                                                        ':name kanalı silinecek. Emin misin?',
                                                        { name: channel.name },
                                                    ),
                                                )
                                            ) {
                                                router.delete(
                                                    route(
                                                        'notifications.destroy',
                                                        channel.id,
                                                    ),
                                                    { preserveScroll: true },
                                                );
                                            }
                                        }}
                                    >
                                        <Trash2 className="h-3.5 w-3.5" />
                                    </Button>
                                </div>
                            </Card>
                        );
                    })}
                </div>
            )}

            <Card className="mt-6 overflow-hidden p-0">
                <div className="flex items-center justify-between px-5 py-4">
                    <div>
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('Son bildirimler')}
                        </h2>
                        <p className="mt-0.5 text-xs text-slate-500">
                            {t('Son 40 gönderim denemesi.')}
                        </p>
                    </div>
                    <BellRing className="h-4 w-4 text-slate-300" />
                </div>

                {logs.length === 0 ? (
                    <p className="border-t border-slate-100 px-5 py-8 text-sm text-slate-400">
                        {t('Henüz bildirim gönderilmedi.')}
                    </p>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-100 text-sm">
                            <thead className="bg-slate-50/70">
                                <tr className="text-left text-[11px] uppercase tracking-wide text-slate-400">
                                    <th className="px-5 py-3 font-medium">
                                        {t('Durum')}
                                    </th>
                                    <th className="px-5 py-3 font-medium">
                                        {t('Olay')}
                                    </th>
                                    <th className="px-5 py-3 font-medium">
                                        {t('Kanal')}
                                    </th>
                                    <th className="px-5 py-3 font-medium">
                                        {t('Monitör')}
                                    </th>
                                    <th className="px-5 py-3 font-medium">
                                        {t('Zaman')}
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {logs.map((log) => (
                                    <tr key={log.id}>
                                        <td className="whitespace-nowrap px-5 py-3">
                                            <span
                                                className={`inline-flex items-center gap-1.5 text-xs font-medium ${
                                                    log.status === 'sent'
                                                        ? 'text-emerald-600'
                                                        : 'text-rose-600'
                                                }`}
                                            >
                                                <span
                                                    className={`h-1.5 w-1.5 rounded-full ${
                                                        log.status === 'sent'
                                                            ? 'bg-emerald-500'
                                                            : 'bg-rose-500'
                                                    }`}
                                                />
                                                {log.status === 'sent'
                                                    ? t('Gönderildi')
                                                    : t('Başarısız')}
                                            </span>
                                            {log.error && (
                                                <div className="mt-0.5 max-w-xs truncate text-[10px] text-rose-500">
                                                    {log.error}
                                                </div>
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-5 py-3 text-xs text-slate-600">
                                            {eventLabel(log.event)}
                                        </td>
                                        <td className="whitespace-nowrap px-5 py-3 text-xs text-slate-600">
                                            {log.channel ?? '—'}
                                        </td>
                                        <td className="whitespace-nowrap px-5 py-3 text-xs text-slate-600">
                                            {log.monitor ?? '—'}
                                        </td>
                                        <td className="whitespace-nowrap px-5 py-3 text-xs text-slate-400">
                                            {timeAgo(log.created_at)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </Card>

            <div className="mt-5 rounded-2xl border border-slate-200 bg-white p-4 text-xs leading-5 text-slate-500">
                <strong className="font-medium text-slate-700">
                    {t('Not:')}
                </strong>{' '}
                {t('E-posta kanalları için sunucunun')} <code>MAIL_*</code>{' '}
                {t('ayarları yapılandırılmış olmalı. Local geliştirmede mailler')}{' '}
                <code>storage/logs/laravel.log</code>{' '}
                {t(
                    'dosyasına yazılır. Telegram kanalı için bot token ve chat ID gerekir.',
                )}
            </div>
        </AppLayout>
    );
}
