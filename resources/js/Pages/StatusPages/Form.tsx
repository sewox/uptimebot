import AppLayout from '@/Layouts/AppLayout';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import Field from '@/Components/ui/Field';
import PageHeader from '@/Components/ui/PageHeader';
import Toggle from '@/Components/ui/Toggle';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    Check,
    ExternalLink,
    GripVertical,
    Plus,
    X,
} from 'lucide-react';
import type { FormEventHandler } from 'react';

interface MonitorOption {
    id: number;
    name: string;
    display_target: string;
    status: 'up' | 'down' | 'pending';
    project: string | null;
    project_color: string | null;
}

interface EditableStatusPage {
    id: number;
    name: string;
    slug: string;
    headline: string | null;
    description: string | null;
    accent_color: string;
    is_published: boolean;
    visibility: string;
    logo_url: string | null;
    support_url: string | null;
    announcement: string | null;
    footer_text: string | null;
    show_uptime_bars: boolean;
    show_incident_history: boolean;
    show_maintenance: boolean;
    show_subscribe_form: boolean;
    show_powered_by: boolean;
    custom_css: string | null;
    custom_domain: string | null;
    custom_domain_token: string | null;
    custom_domain_verified_at: string | null;
    monitors: {
        id: number;
        override_status: string | null;
        override_message: string | null;
    }[];
}

interface MonitorEntry {
    id: number;
    override_status: string | null;
    override_message: string | null;
}

interface StatusPageFormProps {
    statusPage: EditableStatusPage | null;
    monitors: MonitorOption[];
}

const accentOptions = [
    '#6366f1',
    '#0ea5e9',
    '#10b981',
    '#f59e0b',
    '#ef4444',
    '#8b5cf6',
    '#ec4899',
    '#0f172a',
];

export default function StatusPageForm({
    statusPage,
    monitors,
}: StatusPageFormProps) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: statusPage?.name ?? '',
        slug: statusPage?.slug ?? '',
        headline: statusPage?.headline ?? '',
        description: statusPage?.description ?? '',
        accent_color: statusPage?.accent_color ?? accentOptions[0],
        is_published: statusPage?.is_published ?? true,
        visibility: statusPage?.visibility ?? 'public',
        custom_domain: statusPage?.custom_domain ?? '',
        password: '',
        logo_url: statusPage?.logo_url ?? '',
        logo_file: null as File | null,
        logo_remove: false,
        support_url: statusPage?.support_url ?? '',
        announcement: statusPage?.announcement ?? '',
        footer_text: statusPage?.footer_text ?? '',
        show_uptime_bars: statusPage?.show_uptime_bars ?? true,
        show_incident_history: statusPage?.show_incident_history ?? true,
        show_maintenance: statusPage?.show_maintenance ?? true,
        show_subscribe_form: statusPage?.show_subscribe_form ?? true,
        show_powered_by: statusPage?.show_powered_by ?? true,
        custom_css: statusPage?.custom_css ?? '',
        monitors: (statusPage?.monitors ?? []) as MonitorEntry[],
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        if (statusPage) {
            put(route('status-pages.update', statusPage.id));
        } else {
            post(route('status-pages.store'));
        }
    };

    const selectedMonitors = data.monitors
        .map((entry) => ({
            entry,
            monitor: monitors.find((monitor) => monitor.id === entry.id),
        }))
        .filter(
            (item): item is { entry: MonitorEntry; monitor: MonitorOption } =>
                Boolean(item.monitor),
        );

    const addMonitor = (id: number) => {
        if (data.monitors.some((entry) => entry.id === id)) {
            return;
        }

        setData('monitors', [
            ...data.monitors,
            { id, override_status: null, override_message: null },
        ]);
    };

    const removeMonitor = (id: number) => {
        setData(
            'monitors',
            data.monitors.filter((entry) => entry.id !== id),
        );
    };

    const updateEntry = (id: number, patch: Partial<MonitorEntry>) => {
        setData(
            'monitors',
            data.monitors.map((entry) =>
                entry.id === id ? { ...entry, ...patch } : entry,
            ),
        );
    };

    const moveMonitor = (index: number, direction: -1 | 1) => {
        const target = index + direction;

        if (target < 0 || target >= data.monitors.length) {
            return;
        }

        const next = [...data.monitors];
        [next[index], next[target]] = [next[target], next[index]];
        setData('monitors', next);
    };

    return (
        <AppLayout>
            <Head
                title={
                    statusPage
                        ? t('Durum sayfasını düzenle')
                        : t('Yeni durum sayfası')
                }
            />

            <PageHeader
                title={
                    statusPage
                        ? t('Durum sayfasını düzenle')
                        : t('Yeni durum sayfası')
                }
                description={t(
                    'Herkese açık, markalı bir durum sayfası oluştur.',
                )}
                backHref={route('status-pages.index')}
                backLabel={t('Durum sayfaları')}
                actions={
                    statusPage?.slug ? (
                        <a
                            href={route('status.show', statusPage.slug)}
                            target="_blank"
                            rel="noreferrer"
                        >
                            <Button variant="secondary" size="sm">
                                <ExternalLink className="h-3.5 w-3.5" />
                                {t('Sayfayı aç')}
                            </Button>
                        </a>
                    ) : undefined
                }
            />

            <form onSubmit={submit} className="space-y-5">
                <div className="grid gap-5 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('Sayfa bilgileri')}
                        </h2>

                        <div className="mt-4 grid gap-4 sm:grid-cols-2">
                            <Field
                                label={t('Sayfa adı')}
                                htmlFor="page-name"
                                error={errors.name}
                            >
                                <input
                                    id="page-name"
                                    type="text"
                                    value={data.name}
                                    onChange={(event) =>
                                        setData('name', event.target.value)
                                    }
                                    placeholder={t('Örn. EchoMind Durumu')}
                                    className="w-full"
                                />
                            </Field>

                            <Field
                                label={t('URL adresi')}
                                htmlFor="page-slug"
                                error={errors.slug}
                                hint={t(
                                    'Boş bırakılırsa sayfa adından üretilir.',
                                )}
                            >
                                <div className="flex items-center rounded-lg border border-slate-300 bg-white shadow-sm focus-within:border-slate-400 focus-within:ring-2 focus-within:ring-slate-900/10">
                                    <span className="pl-3 text-xs text-slate-400">
                                        /status/
                                    </span>
                                    <input
                                        id="page-slug"
                                        type="text"
                                        value={data.slug}
                                        onChange={(event) =>
                                            setData('slug', event.target.value)
                                        }
                                        placeholder="echomind"
                                        className="w-full border-0 bg-transparent px-1 focus:ring-0"
                                    />
                                </div>
                            </Field>

                            <Field
                                label={t('Başlık')}
                                htmlFor="page-headline"
                                error={errors.headline}
                                className="sm:col-span-2"
                            >
                                <input
                                    id="page-headline"
                                    type="text"
                                    value={data.headline}
                                    onChange={(event) =>
                                        setData('headline', event.target.value)
                                    }
                                    placeholder={t(
                                        'EchoMind servislerinin güncel durumu',
                                    )}
                                    className="w-full"
                                />
                            </Field>

                            <Field
                                label={t('Açıklama')}
                                htmlFor="page-description"
                                error={errors.description}
                                className="sm:col-span-2"
                            >
                                <textarea
                                    id="page-description"
                                    rows={3}
                                    value={data.description}
                                    onChange={(event) =>
                                        setData('description', event.target.value)
                                    }
                                    placeholder={t('Bu sayfa neyi gösteriyor?')}
                                    className="w-full"
                                />
                            </Field>
                        </div>
                    </Card>

                    <Card>
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('Görünüm')}
                        </h2>

                        <Field
                            label={t('Vurgu rengi')}
                            error={errors.accent_color}
                        >
                            <div className="flex flex-wrap gap-2">
                                {accentOptions.map((color) => (
                                    <button
                                        key={color}
                                        type="button"
                                        onClick={() => setData('accent_color', color)}
                                        className={cn(
                                            'h-8 w-8 rounded-full ring-2 ring-offset-2 transition',
                                            data.accent_color === color
                                                ? 'ring-slate-900'
                                                : 'ring-transparent',
                                        )}
                                        style={{ backgroundColor: color }}
                                        aria-label={color}
                                    />
                                ))}
                            </div>
                        </Field>

                        <div className="mt-4">
                            <Field
                                label={t('Özel renk')}
                                htmlFor="accent-color"
                                error={errors.accent_color}
                            >
                                <div className="flex items-center gap-3">
                                    <input
                                        id="accent-color"
                                        type="color"
                                        value={data.accent_color}
                                        onChange={(event) =>
                                            setData(
                                                'accent_color',
                                                event.target.value,
                                            )
                                        }
                                        className="h-9 w-14 cursor-pointer rounded border-0 bg-transparent p-0"
                                    />
                                    <span className="font-mono text-xs text-slate-500">
                                        {data.accent_color}
                                    </span>
                                </div>
                            </Field>
                        </div>

                        <div className="mt-5 border-t border-slate-100 pt-4">
                            <Toggle
                                checked={data.is_published}
                                onChange={(checked) =>
                                    setData('is_published', checked)
                                }
                                label={t('Sayfa yayında')}
                                description={t(
                                    'Kapalıyken ziyaretçiler 404 görür.',
                                )}
                            />
                        </div>

                        <div className="mt-4">
                            <Field
                                label={t('Görünürlük')}
                                htmlFor="page-visibility"
                                error={errors.visibility}
                                hint={
                                    data.visibility === 'private'
                                        ? t(
                                              'Özel sayfalar yalnızca giriş yapmış ekip üyeleri tarafından görüntülenir.',
                                          )
                                        : data.visibility === 'password'
                                          ? t(
                                                'Parola ile korunan sayfalar yalnızca parolayı bilenler tarafından görüntülenir.',
                                            )
                                          : t(
                                                'Herkese açık sayfalar herkes tarafından görüntülenebilir.',
                                            )
                                }
                            >
                                <select
                                    id="page-visibility"
                                    value={data.visibility}
                                    onChange={(event) =>
                                        setData('visibility', event.target.value)
                                    }
                                    className="w-full"
                                >
                                    <option value="public">
                                        {t('Herkese açık')}
                                    </option>
                                    <option value="private">
                                        {t('Özel (giriş gerekli)')}
                                    </option>
                                    <option value="password">
                                        {t('Parola korumalı')}
                                    </option>
                                </select>
                            </Field>

                            {data.visibility === 'password' && (
                                <Field
                                    label={t('Sayfa parolası')}
                                    htmlFor="page-password"
                                    error={errors.password}
                                    hint={
                                        statusPage
                                            ? t('Boş bırakırsan mevcut parola korunur.')
                                            : undefined
                                    }
                                    className="mt-3"
                                >
                                    <input
                                        id="page-password"
                                        type="password"
                                        value={data.password}
                                        onChange={(event) =>
                                            setData('password', event.target.value)
                                        }
                                        className="w-full"
                                        autoComplete="new-password"
                                    />
                                </Field>
                            )}
                        </div>

                        <div className="mt-5 border-t border-slate-100 pt-4">
                            <h3 className="text-xs font-semibold tracking-wide text-slate-900">
                                {t('Sayfa bölümleri')}
                            </h3>
                            <div className="mt-3 space-y-3">
                                <Toggle
                                    checked={data.show_uptime_bars}
                                    onChange={(checked) =>
                                        setData('show_uptime_bars', checked)
                                    }
                                    label={t('Uptime çubukları')}
                                />
                                <Toggle
                                    checked={data.show_incident_history}
                                    onChange={(checked) =>
                                        setData('show_incident_history', checked)
                                    }
                                    label={t('Kesinti geçmişi')}
                                />
                                <Toggle
                                    checked={data.show_maintenance}
                                    onChange={(checked) =>
                                        setData('show_maintenance', checked)
                                    }
                                    label={t('Bakım bölümü')}
                                />
                                <Toggle
                                    checked={data.show_subscribe_form}
                                    onChange={(checked) =>
                                        setData('show_subscribe_form', checked)
                                    }
                                    label={t('Abonelik formu')}
                                />
                                <Toggle
                                    checked={data.show_powered_by}
                                    onChange={(checked) =>
                                        setData('show_powered_by', checked)
                                    }
                                    label={t('"Powered by" altbilgisi')}
                                />
                            </div>
                        </div>

                        {statusPage?.slug && (
                            <div className="mt-4 rounded-lg bg-slate-50 px-3 py-2 font-mono text-[11px] break-all text-slate-500">
                                {route('status.show', statusPage.slug)}
                            </div>
                        )}
                    </Card>
                </div>

                <Card>
                    <h2 className="text-sm font-semibold text-slate-900">
                        {t('Özelleştirme')}
                    </h2>

                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        <Field
                            label={t('Logo URL')}
                            htmlFor="page-logo-url"
                            error={errors.logo_file ?? errors.logo_url}
                            hint={t('PNG, JPG veya WebP · en fazla 2 MB')}
                        >
                            <input
                                id="page-logo-url"
                                type="url"
                                value={data.logo_url}
                                onChange={(event) =>
                                    setData('logo_url', event.target.value)
                                }
                                placeholder="https://example.com/logo.png"
                                className="w-full"
                            />
                            <div className="mt-2 flex flex-wrap items-center gap-2">
                                <label className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-slate-900">
                                    {t('Logo yükle')}
                                    <input
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp"
                                        className="sr-only"
                                        onChange={(event) => {
                                            const file = event.target.files?.[0] ?? null;
                                            setData('logo_file', file);
                                            if (file) {
                                                setData('logo_remove', false);
                                            }
                                        }}
                                    />
                                </label>
                                {data.logo_file && (
                                    <span className="max-w-full truncate text-xs text-slate-500">
                                        {data.logo_file.name}
                                    </span>
                                )}
                                {(statusPage?.logo_url || data.logo_url) &&
                                !data.logo_remove ? (
                                    <label className="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-rose-600 hover:text-rose-800">
                                        <input
                                            type="checkbox"
                                            checked={data.logo_remove}
                                            onChange={(event) =>
                                                setData('logo_remove', event.target.checked)
                                            }
                                            className="rounded border-slate-300"
                                        />
                                        {t('Logoyu kaldır')}
                                    </label>
                                ) : null}
                            </div>
                            {data.logo_url && !data.logo_remove && (
                                <img
                                    src={data.logo_url}
                                    alt=""
                                    className="mt-2 h-10 w-auto"
                                    onError={(event) => {
                                        event.currentTarget.style.display = 'none';
                                    }}
                                />
                            )}
                        </Field>

                        <Field
                            label={t('Destek bağlantısı')}
                            htmlFor="page-support-url"
                            error={errors.support_url}
                        >
                            <input
                                id="page-support-url"
                                type="url"
                                value={data.support_url}
                                onChange={(event) =>
                                    setData('support_url', event.target.value)
                                }
                                placeholder="https://example.com/support"
                                className="w-full"
                            />
                        </Field>

                        <Field
                            label={t('Duyuru')}
                            htmlFor="page-announcement"
                            error={errors.announcement}
                            className="sm:col-span-2"
                        >
                            <input
                                id="page-announcement"
                                type="text"
                                value={data.announcement}
                                onChange={(event) =>
                                    setData('announcement', event.target.value)
                                }
                                placeholder={t('Sayfanın üstünde gösterilecek kısa bilgi')}
                                className="w-full"
                            />
                        </Field>

                        <Field
                            label={t('Altbilgi metni')}
                            htmlFor="page-footer-text"
                            error={errors.footer_text}
                            className="sm:col-span-2"
                        >
                            <input
                                id="page-footer-text"
                                type="text"
                                value={data.footer_text}
                                onChange={(event) =>
                                    setData('footer_text', event.target.value)
                                }
                                className="w-full"
                            />
                        </Field>

                        <Field
                            label={t('Özel domain')}
                            htmlFor="page-custom-domain"
                            error={errors.custom_domain}
                            hint={t('DNS sağlayıcında _uptimebot-challenge alt alanına aşağıdaki TXT değerini ekle, sonra doğrula.')}
                            className="sm:col-span-2"
                        >
                            <input
                                id="page-custom-domain"
                                type="text"
                                value={data.custom_domain}
                                onChange={(event) =>
                                    setData('custom_domain', event.target.value)
                                }
                                placeholder="status.example.com"
                                className="w-full"
                            />
                            {statusPage?.custom_domain_token && (
                                <div className="mt-2 space-y-1">
                                    <code className="block break-all rounded bg-slate-50 px-2 py-1 font-mono text-[11px] text-slate-600">
                                        _uptimebot-challenge.{statusPage.custom_domain} TXT {statusPage.custom_domain_token}
                                    </code>
                                    <div className="flex items-center gap-2">
                                        <span
                                            className={`rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                                                statusPage.custom_domain_verified_at
                                                    ? 'bg-emerald-50 text-emerald-700'
                                                    : 'bg-amber-50 text-amber-700'
                                            }`}
                                        >
                                            {statusPage.custom_domain_verified_at ? t('Doğrulandı') : t('Doğrulanmadı')}
                                        </span>
                                        {!statusPage.custom_domain_verified_at && (
                                            <Button
                                                type="button"
                                                variant="secondary"
                                                size="sm"
                                                onClick={() =>
                                                    router.post(
                                                        route('status-pages.verify-domain', statusPage.id),
                                                        {},
                                                        { preserveScroll: true },
                                                    )
                                                }
                                            >
                                                {t('Domaini doğrula')}
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            )}
                        </Field>

                        <Field
                            label={t('Özel CSS')}
                            htmlFor="page-custom-css"
                            error={errors.custom_css}
                            hint={t(
                                'Yalnızca bu sayfanın görünümünü etkileyen CSS yaz. </style> etiketi kullanılamaz.',
                            )}
                            className="sm:col-span-2"
                        >
                            <textarea
                                id="page-custom-css"
                                rows={6}
                                value={data.custom_css}
                                onChange={(event) =>
                                    setData('custom_css', event.target.value)
                                }
                                className="w-full font-mono text-xs"
                                spellCheck={false}
                            />
                        </Field>
                    </div>
                </Card>

                <Card>
                    <div className="flex items-center justify-between">
                        <div>
                            <h2 className="text-sm font-semibold text-slate-900">
                                {t('Monitörler')}
                            </h2>
                            <p className="mt-1 text-xs text-slate-500">
                                {t('Sayfada gösterilecek monitörleri seç ve sırala.')}
                            </p>
                        </div>
                        <span className="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                            {t(':count seçili', {
                                count: data.monitors.length,
                            })}
                        </span>
                    </div>

                    <div className="mt-4 grid gap-5 lg:grid-cols-2">
                        <div>
                            <div className="mb-2 text-[11px] font-medium uppercase tracking-wide text-slate-400">
                                {t('Tüm monitörler')}
                            </div>
                            <div className="max-h-80 space-y-2 overflow-y-auto pr-1">
                                {monitors.map((monitor) => {
                                    const selected = data.monitors.some(
                                        (entry) => entry.id === monitor.id,
                                    );

                                    return (
                                        <button
                                            key={monitor.id}
                                            type="button"
                                            onClick={() =>
                                                selected
                                                    ? removeMonitor(monitor.id)
                                                    : addMonitor(monitor.id)
                                            }
                                            className={cn(
                                                'flex w-full items-center gap-3 rounded-xl border px-3 py-2.5 text-left transition',
                                                selected
                                                    ? 'border-slate-900 bg-slate-50'
                                                    : 'border-slate-200 hover:border-slate-300',
                                            )}
                                        >
                                            <span
                                                className={cn(
                                                    'flex h-5 w-5 shrink-0 items-center justify-center rounded border',
                                                    selected
                                                        ? 'border-slate-900 bg-slate-900 text-white'
                                                        : 'border-slate-300 bg-white',
                                                )}
                                            >
                                                {selected && (
                                                    <Check className="h-3 w-3" />
                                                )}
                                            </span>
                                            <span
                                                className={cn(
                                                    'h-2 w-2 shrink-0 rounded-full',
                                                    monitor.status === 'up'
                                                        ? 'bg-emerald-500'
                                                        : monitor.status === 'down'
                                                          ? 'bg-rose-500'
                                                          : 'bg-amber-400',
                                                )}
                                            />
                                            <span className="min-w-0 flex-1">
                                                <span className="block truncate text-sm font-medium text-slate-800">
                                                    {monitor.name}
                                                </span>
                                                <span className="block truncate text-[11px] text-slate-400">
                                                    {monitor.project
                                                        ? `${monitor.project} · `
                                                        : ''}
                                                    {monitor.display_target}
                                                </span>
                                            </span>
                                            {!selected && (
                                                <Plus className="h-3.5 w-3.5 text-slate-400" />
                                            )}
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        <div>
                            <div className="mb-2 text-[11px] font-medium uppercase tracking-wide text-slate-400">
                                {t('Sayfada gösterilecekler (sıralı)')}
                            </div>

                            {selectedMonitors.length === 0 ? (
                                <div className="flex h-32 items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 text-xs text-slate-400">
                                    {t('Soldan monitör ekle.')}
                                </div>
                            ) : (
                                <div className="space-y-2">
                                    {selectedMonitors.map(({ entry, monitor }, index) => (
                                        <div
                                            key={monitor.id}
                                            className="rounded-xl border border-slate-200 bg-white px-3 py-2.5"
                                        >
                                        <div className="flex items-center gap-2">
                                            <GripVertical className="h-4 w-4 shrink-0 text-slate-300" />
                                            <span className="w-5 shrink-0 text-center text-[11px] font-medium text-slate-400">
                                                {index + 1}
                                            </span>
                                            <span className="min-w-0 flex-1">
                                                <span className="block truncate text-sm font-medium text-slate-800">
                                                    {monitor.name}
                                                </span>
                                                <span className="block truncate text-[11px] text-slate-400">
                                                    {monitor.project ?? '—'}
                                                </span>
                                            </span>
                                            <button
                                                type="button"
                                                onClick={() => moveMonitor(index, -1)}
                                                disabled={index === 0}
                                                className="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 disabled:opacity-30"
                                                title={t('Yukarı taşı')}
                                            >
                                                <ArrowUp className="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => moveMonitor(index, 1)}
                                                disabled={
                                                    index ===
                                                    selectedMonitors.length - 1
                                                }
                                                className="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 disabled:opacity-30"
                                                title={t('Aşağı taşı')}
                                            >
                                                <ArrowDown className="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    removeMonitor(monitor.id)
                                                }
                                                className="rounded p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600"
                                                title={t('Kaldır')}
                                            >
                                                <X className="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                        <div className="mt-2 flex flex-wrap items-center gap-2 pl-9">
                                            <select
                                                value={entry.override_status ?? ''}
                                                onChange={(event) =>
                                                    updateEntry(monitor.id, {
                                                        override_status: event.target.value || null,
                                                    })
                                                }
                                                className="w-40 py-1 text-xs"
                                                aria-label={t('Bileşen durumu (el ile)')}
                                            >
                                                <option value="">{t('Otomatik')} ({t('Bileşen durumu (el ile)')})</option>
                                                <option value="operational">{t('Operasyonel')}</option>
                                                <option value="degraded">{t('Bozulmuş')}</option>
                                                <option value="down">{t('Kesinti')}</option>
                                                <option value="maintenance">{t('Bakımda')}</option>
                                            </select>
                                            {entry.override_status && (
                                                <input
                                                    type="text"
                                                    value={entry.override_message ?? ''}
                                                    onChange={(event) =>
                                                        updateEntry(monitor.id, {
                                                            override_message: event.target.value || null,
                                                        })
                                                    }
                                                    placeholder={t('Kullanıcılara gösterilecek kısa açıklama (isteğe bağlı)')}
                                                    className="min-w-40 flex-1 py-1 text-xs"
                                                />
                                            )}
                                        </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>

                    {errors.monitors && (
                        <p className="mt-2 text-xs font-medium text-rose-600">
                            {errors.monitors}
                        </p>
                    )}
                </Card>

                <div className="flex items-center justify-end gap-2">
                    <Link href={route('status-pages.index')}>
                        <Button variant="secondary" type="button">
                            {t('Vazgeç')}
                        </Button>
                    </Link>
                    <Button type="submit" loading={processing}>
                        {statusPage
                            ? t('Değişiklikleri kaydet')
                            : t('Sayfayı oluştur')}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
