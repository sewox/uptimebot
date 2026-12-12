import AppLayout from '@/Layouts/AppLayout';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import Field from '@/Components/ui/Field';
import PageHeader from '@/Components/ui/PageHeader';
import Toggle from '@/Components/ui/Toggle';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { Head, Link, useForm } from '@inertiajs/react';
import {
    Bell,
    Mail,
    MessageSquare,
    MessagesSquare,
    Send,
    Smartphone,
    Users,
    Webhook,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { FormEventHandler } from 'react';

interface Channel {
    id: number;
    name: string;
    type: 'email' | 'telegram' | 'webhook' | 'slack' | 'discord' | 'ntfy' | 'teams' | 'pushover';
    is_active: boolean;
    config: Record<string, string | null>;
}

interface TypeOption {
    value: Channel['type'];
    label: string;
}

interface NotificationFormProps {
    channel: Channel | null;
    types: TypeOption[];
}

const typeMeta: Record<
    Channel['type'],
    { icon: LucideIcon; description: string; tone: string }
> = {
    email: {
        icon: Mail,
        description: t('Bir veya birden fazla e-posta adresine gönder'),
        tone: 'bg-sky-50 text-sky-600',
    },
    telegram: {
        icon: Send,
        description: t('Telegram botu üzerinden mesaj gönder'),
        tone: 'bg-indigo-50 text-indigo-600',
    },
    webhook: {
        icon: Webhook,
        description: t('JSON payload ile HTTP POST gönder'),
        tone: 'bg-amber-50 text-amber-600',
    },
    slack: {
        icon: MessageSquare,
        description: t('Slack kanalına webhook ile gönder'),
        tone: 'bg-fuchsia-50 text-fuchsia-600',
    },
    discord: {
        icon: MessagesSquare,
        description: t('Discord kanalına webhook ile gönder'),
        tone: 'bg-indigo-50 text-indigo-600',
    },
    ntfy: {
        icon: Bell,
        description: t('ntfy topic üzerinden anlık bildirim'),
        tone: 'bg-emerald-50 text-emerald-600',
    },
    teams: {
        icon: Users,
        description: t('Microsoft Teams kanalına webhook ile gönder'),
        tone: 'bg-indigo-50 text-indigo-600',
    },
    pushover: {
        icon: Smartphone,
        description: t('Pushover ile anlık bildirim gönder'),
        tone: 'bg-cyan-50 text-cyan-600',
    },
};

export default function NotificationForm({
    channel,
    types,
}: NotificationFormProps) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: channel?.name ?? '',
        type: channel?.type ?? 'email',
        is_active: channel?.is_active ?? true,
        recipients: channel?.config?.recipients ?? '',
        bot_token: channel?.config?.bot_token ?? '',
        chat_id: channel?.config?.chat_id ?? '',
        url: channel?.config?.url ?? '',
        webhook_url: channel?.config?.webhook_url ?? '',
        ntfy_server: channel?.config?.server_url ?? 'https://ntfy.sh',
        ntfy_topic: channel?.config?.topic ?? '',
        ntfy_token: channel?.config?.token ?? '',
        pushover_token: channel?.config?.api_token ?? '',
        pushover_user: channel?.config?.user_key ?? '',
        secret: channel?.config?.secret ?? '',
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        if (channel) {
            put(route('notifications.update', channel.id));
        } else {
            post(route('notifications.store'));
        }
    };

    return (
        <AppLayout>
            <Head
                title={
                    channel ? t('Kanalı düzenle') : t('Yeni bildirim kanalı')
                }
            />

            <PageHeader
                title={channel ? t('Kanalı düzenle') : t('Yeni bildirim kanalı')}
                description={t(
                    'Kesinti başladığında ve çözüldüğünde nereye haber verilsin?',
                )}
                backHref={route('notifications.index')}
                backLabel={t('Bildirimler')}
            />

            <form onSubmit={submit} className="mx-auto max-w-3xl space-y-5">
                <Card>
                    <h2 className="text-sm font-semibold text-slate-900">
                        {t('Kanal bilgileri')}
                    </h2>

                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        <Field
                            label={t('Kanal adı')}
                            htmlFor="channel-name"
                            error={errors.name}
                        >
                            <input
                                id="channel-name"
                                type="text"
                                value={data.name}
                                onChange={(event) =>
                                    setData('name', event.target.value)
                                }
                                placeholder={t('Örn. Ekip E-postası')}
                                className="w-full"
                                autoFocus
                            />
                        </Field>

                        <div className="flex items-end pb-2">
                            <Toggle
                                checked={data.is_active}
                                onChange={(checked) => setData('is_active', checked)}
                                label={t('Kanal aktif')}
                                description={t(
                                    'Pasif kanallara bildirim gönderilmez.',
                                )}
                            />
                        </div>
                    </div>

                    <div className="mt-5">
                        <span className="block text-sm font-medium text-slate-700">
                            {t('Kanal tipi')}
                        </span>
                        <div className="mt-2 grid gap-3 sm:grid-cols-3">
                            {types.map((type) => {
                                const meta = typeMeta[type.value];
                                const Icon = meta.icon;
                                const selected = data.type === type.value;

                                return (
                                    <button
                                        key={type.value}
                                        type="button"
                                        onClick={() => setData('type', type.value)}
                                        className={cn(
                                            'rounded-xl border p-4 text-left transition',
                                            selected
                                                ? 'border-slate-900 bg-slate-900 text-white shadow-sm'
                                                : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300',
                                        )}
                                    >
                                        <span
                                            className={cn(
                                                'flex h-8 w-8 items-center justify-center rounded-lg',
                                                selected
                                                    ? 'bg-white/10 text-emerald-400'
                                                    : meta.tone,
                                            )}
                                        >
                                            <Icon className="h-4 w-4" />
                                        </span>
                                        <span className="mt-2 block text-sm font-medium">
                                            {type.label}
                                        </span>
                                        <span
                                            className={cn(
                                                'mt-0.5 block text-[11px] leading-4',
                                                selected
                                                    ? 'text-slate-300'
                                                    : 'text-slate-500',
                                            )}
                                        >
                                            {meta.description}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                        {errors.type && (
                            <p className="mt-1.5 text-xs font-medium text-rose-600">
                                {errors.type}
                            </p>
                        )}
                    </div>
                </Card>

                <Card>
                    <h2 className="text-sm font-semibold text-slate-900">
                        {t('Bağlantı ayarları')}
                    </h2>

                    <div className="mt-4 space-y-4">
                        {data.type === 'email' && (
                            <Field
                                label={t('Alıcılar')}
                                htmlFor="recipients"
                                error={errors.recipients}
                                hint={t(
                                    'Birden fazla adresi virgülle ayır. Örn. ekip@example.com, nöbetçi@example.com',
                                )}
                            >
                                <input
                                    id="recipients"
                                    type="text"
                                    value={data.recipients}
                                    onChange={(event) =>
                                        setData('recipients', event.target.value)
                                    }
                                    placeholder="ekip@example.com"
                                    className="w-full"
                                />
                            </Field>
                        )}

                        {data.type === 'telegram' && (
                            <>
                                <Field
                                    label="Bot token"
                                    htmlFor="bot_token"
                                    error={errors.bot_token}
                                    hint={t('@BotFather üzerinden aldığın token.')}
                                >
                                    <input
                                        id="bot_token"
                                        type="password"
                                        value={data.bot_token}
                                        onChange={(event) =>
                                            setData('bot_token', event.target.value)
                                        }
                                        placeholder="123456789:AA..."
                                        className="w-full font-mono"
                                    />
                                </Field>

                                <Field
                                    label="Chat ID"
                                    htmlFor="chat_id"
                                    error={errors.chat_id}
                                    hint={t(
                                        "Kanal veya grup ID'si. Örn. -1001234567890",
                                    )}
                                >
                                    <input
                                        id="chat_id"
                                        type="text"
                                        value={data.chat_id}
                                        onChange={(event) =>
                                            setData('chat_id', event.target.value)
                                        }
                                        placeholder="-1001234567890"
                                        className="w-full font-mono"
                                    />
                                </Field>
                            </>
                        )}

                        {data.type === 'webhook' && (
                            <>
                                <Field
                                    label="Webhook URL"
                                    htmlFor="webhook-url"
                                    error={errors.url}
                                    hint={t(
                                        'UptimeBot bu adrese JSON POST isteği gönderir.',
                                    )}
                                >
                                    <input
                                        id="webhook-url"
                                        type="url"
                                        value={data.url}
                                        onChange={(event) =>
                                            setData('url', event.target.value)
                                        }
                                        placeholder="https://example.com/hooks/uptime"
                                        className="w-full"
                                    />
                                </Field>

                                <Field
                                    label={t('İmza anahtarı (opsiyonel)')}
                                    htmlFor="webhook-secret"
                                    error={errors.secret}
                                    hint={t(
                                        'Doldurursan istekler X-UptimeBot-Signature başlığı ile HMAC-SHA256 imzalanır.',
                                    )}
                                >
                                    <input
                                        id="webhook-secret"
                                        type="password"
                                        value={data.secret}
                                        onChange={(event) =>
                                            setData('secret', event.target.value)
                                        }
                                        placeholder={t('Uzun ve rastgele bir anahtar')}
                                        className="w-full font-mono"
                                    />
                                </Field>
                            </>
                        )}

                        {(data.type === 'slack' ||
                            data.type === 'discord' ||
                            data.type === 'teams') && (
                            <Field
                                label="Webhook URL"
                                htmlFor="channel-webhook-url"
                                error={errors.webhook_url}
                                hint={
                                    data.type === 'slack'
                                        ? t(
                                              'Slack uygulamasında Incoming Webhooks ile oluşturduğun URL.',
                                          )
                                        : data.type === 'teams'
                                          ? t(
                                                'Microsoft Teams kanalında oluşturduğun gelen webhook URL.',
                                            )
                                          : t(
                                                'Discord kanal ayarlarında Integrations > Webhooks ile oluşturduğun URL.',
                                            )
                                }
                            >
                                <input
                                    id="channel-webhook-url"
                                    type="url"
                                    value={data.webhook_url}
                                    onChange={(event) =>
                                        setData('webhook_url', event.target.value)
                                    }
                                    placeholder={
                                        data.type === 'slack'
                                            ? 'https://hooks.slack.com/services/...'
                                            : data.type === 'teams'
                                              ? 'https://example.webhook.office.com/...'
                                              : 'https://discord.com/api/webhooks/...'
                                    }
                                    className="w-full"
                                />
                            </Field>
                        )}

                        {data.type === 'pushover' && (
                            <>
                                <Field
                                    label={t('Pushover uygulama tokenı')}
                                    htmlFor="pushover-token"
                                    error={errors.pushover_token}
                                >
                                    <input
                                        id="pushover-token"
                                        type="password"
                                        value={data.pushover_token}
                                        onChange={(event) =>
                                            setData('pushover_token', event.target.value)
                                        }
                                        className="w-full font-mono"
                                    />
                                </Field>

                                <Field
                                    label={t('Pushover kullanıcı anahtarı')}
                                    htmlFor="pushover-user"
                                    error={errors.pushover_user}
                                >
                                    <input
                                        id="pushover-user"
                                        type="text"
                                        value={data.pushover_user}
                                        onChange={(event) =>
                                            setData('pushover_user', event.target.value)
                                        }
                                        className="w-full font-mono"
                                    />
                                </Field>
                            </>
                        )}

                        {data.type === 'ntfy' && (
                            <>
                                <Field
                                    label={t('Sunucu adresi')}
                                    htmlFor="ntfy-server"
                                    error={errors.ntfy_server}
                                    hint={t(
                                        'Varsayılan genel sunucu: https://ntfy.sh',
                                    )}
                                >
                                    <input
                                        id="ntfy-server"
                                        type="url"
                                        value={data.ntfy_server}
                                        onChange={(event) =>
                                            setData('ntfy_server', event.target.value)
                                        }
                                        placeholder="https://ntfy.sh"
                                        className="w-full"
                                    />
                                </Field>

                                <Field
                                    label="Topic"
                                    htmlFor="ntfy-topic"
                                    error={errors.ntfy_topic}
                                    hint={t(
                                        'Sadece harf, rakam, tire ve alt çizgi kullanılabilir.',
                                    )}
                                >
                                    <input
                                        id="ntfy-topic"
                                        type="text"
                                        value={data.ntfy_topic}
                                        onChange={(event) =>
                                            setData('ntfy_topic', event.target.value)
                                        }
                                        placeholder={t('uptime-bildirimleri')}
                                        className="w-full font-mono"
                                    />
                                </Field>

                                <Field
                                    label={t('Erişim tokenı (opsiyonel)')}
                                    htmlFor="ntfy-token"
                                    error={errors.ntfy_token}
                                    hint={t(
                                        'Korumalı ntfy sunucuları için Bearer token.',
                                    )}
                                >
                                    <input
                                        id="ntfy-token"
                                        type="password"
                                        value={data.ntfy_token}
                                        onChange={(event) =>
                                            setData('ntfy_token', event.target.value)
                                        }
                                        placeholder="tk_..."
                                        className="w-full font-mono"
                                    />
                                </Field>
                            </>
                        )}
                    </div>
                </Card>

                <div className="flex items-center justify-end gap-2">
                    <Link href={route('notifications.index')}>
                        <Button variant="secondary" type="button">
                            {t('Vazgeç')}
                        </Button>
                    </Link>
                    <Button type="submit" loading={processing}>
                        {channel
                            ? t('Değişiklikleri kaydet')
                            : t('Kanal oluştur')}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
