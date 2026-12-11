import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import Field from '@/Components/ui/Field';
import { t } from '@/lib/i18n';
import { Link, useForm } from '@inertiajs/react';
import { CalendarClock, Save } from 'lucide-react';
import type { FormEventHandler } from 'react';

export interface MaintenanceFormMonitor {
    id: number;
    name: string;
    type: string;
    project: string | null;
}

export interface MaintenanceFormWindow {
    id: number;
    title: string;
    description: string | null;
    starts_at: string | null;
    ends_at: string | null;
    monitor: {
        id: number;
        name: string;
    };
}

interface MaintenanceFormData {
    monitor_id: number | '';
    title: string;
    description: string;
    starts_at: string;
    ends_at: string;
}

interface MaintenanceFormProps {
    window?: MaintenanceFormWindow;
    monitors: MaintenanceFormMonitor[];
    action: string;
    method: 'post' | 'put';
    submitLabel: string;
    cancelHref: string;
    defaultMonitorId?: number | null;
    defaultStartsAt?: string;
    defaultEndsAt?: string;
}

function toLocalInput(value?: string | null): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);
    const pad = (part: number): string => part.toString().padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(
        date.getDate(),
    )}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

export default function MaintenanceForm({
    window,
    monitors,
    action,
    method,
    submitLabel,
    cancelHref,
    defaultMonitorId = null,
    defaultStartsAt = '',
    defaultEndsAt = '',
}: MaintenanceFormProps) {
    const { data, setData, post, put, processing, errors } =
        useForm<MaintenanceFormData>({
            monitor_id: window?.monitor.id ?? defaultMonitorId ?? monitors[0]?.id ?? '',
            title: window?.title ?? '',
            description: window?.description ?? '',
            starts_at: window
                ? toLocalInput(window.starts_at)
                : defaultStartsAt,
            ends_at: window ? toLocalInput(window.ends_at) : defaultEndsAt,
        });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        if (method === 'put') {
            put(action, { preserveScroll: true });
        } else {
            post(action);
        }
    };

    return (
        <form onSubmit={submit} className="space-y-5">
            <Card>
                <div className="flex items-start gap-3">
                    <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <CalendarClock className="h-5 w-5" />
                    </div>
                    <div>
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('Bakım bilgileri')}
                        </h2>
                        <p className="mt-1 text-xs text-slate-500">
                            {t(
                                'Bakım süresince yeni kesinti ve bildirim oluşturulmaz; monitör planlı bakım olarak gösterilir.',
                            )}
                        </p>
                    </div>
                </div>

                <div className="mt-5 grid gap-4 sm:grid-cols-2">
                    <Field
                        label={t('Monitör')}
                        htmlFor="monitor_id"
                        error={errors.monitor_id}
                        className="sm:col-span-2"
                    >
                        <select
                            id="monitor_id"
                            value={data.monitor_id}
                            onChange={(event) =>
                                setData('monitor_id', Number(event.target.value))
                            }
                            className="w-full"
                        >
                            <option value="">{t('Monitör seç…')}</option>
                            {monitors.map((monitor) => (
                                <option key={monitor.id} value={monitor.id}>
                                    {monitor.name}
                                    {monitor.project ? ` · ${monitor.project}` : ''}
                                </option>
                            ))}
                        </select>
                    </Field>

                    <Field
                        label={t('Başlık')}
                        htmlFor="title"
                        error={errors.title}
                        className="sm:col-span-2"
                    >
                        <input
                            id="title"
                            type="text"
                            value={data.title}
                            onChange={(event) => setData('title', event.target.value)}
                            placeholder={t('Örn. Veritabanı yükseltmesi')}
                            className="w-full"
                        />
                    </Field>

                    <Field
                        label={t('Başlangıç')}
                        htmlFor="starts_at"
                        error={errors.starts_at}
                    >
                        <input
                            id="starts_at"
                            type="datetime-local"
                            value={data.starts_at}
                            onChange={(event) =>
                                setData('starts_at', event.target.value)
                            }
                            className="w-full"
                        />
                    </Field>

                    <Field label={t('Bitiş')} htmlFor="ends_at" error={errors.ends_at}>
                        <input
                            id="ends_at"
                            type="datetime-local"
                            value={data.ends_at}
                            onChange={(event) => setData('ends_at', event.target.value)}
                            className="w-full"
                        />
                    </Field>

                    <Field
                        label={t('Açıklama')}
                        htmlFor="description"
                        error={errors.description}
                        hint={t('İsteğe bağlı. Status sayfasında gösterilmez.')}
                        className="sm:col-span-2"
                    >
                        <textarea
                            id="description"
                            rows={4}
                            value={data.description}
                            onChange={(event) =>
                                setData('description', event.target.value)
                            }
                            placeholder={t(
                                'Bakım kapsamı, etkilenen servisler veya iletişim bilgisi…',
                            )}
                            className="w-full"
                        />
                    </Field>
                </div>
            </Card>

            <div className="flex items-center justify-end gap-2">
                <Link href={cancelHref}>
                    <Button variant="secondary" type="button">
                        {t('Vazgeç')}
                    </Button>
                </Link>
                <Button type="submit" disabled={processing}>
                    <Save className="h-4 w-4" />
                    {processing ? t('Kaydediliyor…') : submitLabel}
                </Button>
            </div>
        </form>
    );
}
