import AppLayout from '@/Layouts/AppLayout';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import Field from '@/Components/ui/Field';
import PageHeader from '@/Components/ui/PageHeader';
import Toggle from '@/Components/ui/Toggle';
import { t } from '@/lib/i18n';
import {
    formatDateTime,
    formatDuration,
    statusMeta,
    timeAgo,
} from '@/lib/utils';
import type { Incident, IncidentUpdate } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Activity,
    Check,
    CheckCircle2,
    Clock3,
    Globe2,
    Lock,
    Send,
    TriangleAlert,
    UserCheck,
} from 'lucide-react';
import type { FormEventHandler } from 'react';

interface StatusOption {
    value: string;
    label: string;
}

interface IncidentShowProps {
    incident: Incident;
    statusOptions: StatusOption[];
    team: { id: number; name: string }[];
}

const toneClasses: Record<string, string> = {
    rose: 'border-rose-200 bg-rose-50 text-rose-700',
    amber: 'border-amber-200 bg-amber-50 text-amber-700',
    sky: 'border-sky-200 bg-sky-50 text-sky-700',
    emerald: 'border-emerald-200 bg-emerald-50 text-emerald-700',
};

const toneDots: Record<string, string> = {
    rose: 'bg-rose-500',
    amber: 'bg-amber-500',
    sky: 'bg-sky-500',
    emerald: 'bg-emerald-500',
};

function UpdateRow({
    update,
    isLast,
}: {
    update: IncidentUpdate;
    isLast: boolean;
}) {
    return (
        <div className="relative flex gap-3 pb-6 last:pb-0">
            <div className="relative flex w-3 shrink-0 justify-center">
                {!isLast && (
                    <span className="absolute top-1 bottom-0 w-px bg-slate-200" />
                )}
                <span
                    className={`relative mt-1.5 h-2.5 w-2.5 rounded-full ring-4 ring-white ${
                        toneDots[update.tone] ?? 'bg-slate-400'
                    }`}
                />
            </div>

            <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-center gap-2">
                    <span
                        className={`inline-flex items-center gap-1.5 rounded-full border px-2 py-0.5 text-[10px] font-semibold ${
                            toneClasses[update.tone] ??
                            'border-slate-200 bg-slate-50 text-slate-600'
                        }`}
                    >
                        {update.status_label}
                    </span>
                    {!update.is_public && (
                        <span className="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-500">
                            <Lock className="h-2.5 w-2.5" />
                            {t('İç not')}
                        </span>
                    )}
                    <span className="text-[11px] text-slate-400">
                        {formatDateTime(update.created_at)}
                    </span>
                    {update.user_name && (
                        <span className="text-[11px] text-slate-400">
                            · {update.user_name}
                        </span>
                    )}
                </div>
                <p className="mt-1.5 whitespace-pre-line text-sm leading-6 text-slate-700">
                    {update.body}
                </p>
            </div>
        </div>
    );
}

export default function IncidentShow({
    incident,
    statusOptions,
    team,
}: IncidentShowProps) {
    const monitorMeta = incident.monitor ? statusMeta(incident.monitor.status) : null;
    const availableStatuses =
        incident.status === 'open'
            ? statusOptions.filter((option) => option.value !== 'resolved')
            : statusOptions;

    const { data, setData, post, processing, errors, reset } = useForm({
        status:
            incident.status === 'resolved'
                ? 'resolved'
                : (availableStatuses[0]?.value ?? 'investigating'),
        body: '',
        is_public: true,
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        post(route('incidents.updates.store', incident.id), {
            preserveScroll: true,
            onSuccess: () => reset('body'),
        });
    };

    const acknowledge = (snoozeMinutes: number): void => {
        router.post(
            route('incidents.acknowledge', incident.id),
            { snooze_minutes: snoozeMinutes },
            { preserveScroll: true },
        );
    };

    const assign = (userId: string): void => {
        router.post(
            route('incidents.assign', incident.id),
            { user_id: userId === '' ? null : Number(userId) },
            { preserveScroll: true },
        );
    };

    return (
        <AppLayout>
            <Head
                title={t(':name güncellemeleri', {
                    name: incident.monitor?.name ?? t('Kesinti'),
                })}
            />

            <PageHeader
                title={t('Kesinti detayı')}
                description={t('Kesinti zaman çizelgesini yönet, ekip notlarını kaydet ve abonelere güncelleme gönder.')}
                backHref={route('incidents.index')}
                backLabel={t('Kesintiler')}
            />

            <div className="grid gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
                <div className="space-y-5">
                    <Card className="overflow-hidden p-0">
                        <div
                            className={`px-5 py-5 ${
                                incident.status === 'open'
                                    ? 'bg-rose-50'
                                    : 'bg-emerald-50'
                            }`}
                        >
                            <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div className="min-w-0">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <h2 className="truncate text-lg font-semibold text-slate-900">
                                            {incident.monitor?.name ?? t('Bilinmeyen monitör')}
                                        </h2>
                                        <span
                                            className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ${
                                                incident.status === 'open'
                                                    ? 'bg-rose-100 text-rose-700'
                                                    : 'bg-emerald-100 text-emerald-700'
                                            }`}
                                        >
                                            {incident.status === 'open' ? (
                                                <TriangleAlert className="h-3 w-3" />
                                            ) : (
                                                <CheckCircle2 className="h-3 w-3" />
                                            )}
                                            {incident.status === 'open'
                                                ? t('Devam ediyor')
                                                : t('Çözüldü')}
                                        </span>
                                        {incident.acknowledged_at && (
                                            <span className="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">
                                                <Check className="h-3 w-3" />
                                                {t('Onaylandı')}
                                                {incident.acknowledged_by_name && ` · ${incident.acknowledged_by_name}`}
                                            </span>
                                        )}
                                    </div>
                                    <div className="mt-1 truncate text-xs text-slate-500">
                                        {incident.monitor?.display_target}
                                    </div>
                                </div>

                                <div className="shrink-0 text-left sm:text-right">
                                    <div className="text-[11px] text-slate-500">
                                        {t(':time başladı', {
                                            time: formatDateTime(incident.started_at),
                                        })}
                                    </div>
                                    <div className="mt-0.5 text-sm font-semibold text-slate-800">
                                        {incident.status === 'open'
                                            ? t(':time sürüyor', {
                                                  time: timeAgo(incident.started_at),
                                              })
                                            : formatDuration(
                                                  incident.duration_seconds,
                                              )}
                                    </div>
                                </div>
                            </div>

                            {(incident.cause || incident.message) && (
                                <div className="mt-4 rounded-xl border border-white/70 bg-white/70 px-3.5 py-3">
                                    {incident.cause && (
                                        <div className="text-[10px] font-semibold uppercase tracking-wide text-slate-400">
                                            {incident.cause}
                                        </div>
                                    )}
                                    <p className="mt-1 text-sm leading-6 text-slate-700">
                                        {incident.message ?? t('Bilinmeyen hata')}
                                    </p>
                                </div>
                            )}
                        </div>
                    </Card>

                    <Card>
                        <div className="flex items-center justify-between">
                            <div>
                                <h2 className="text-sm font-semibold text-slate-900">
                                    {t('Zaman çizelgesi')}
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-500">
                                    {t('Herkese açık güncellemeler durum sayfasında görünür.')}
                                </p>
                            </div>
                            <Clock3 className="h-4 w-4 text-slate-300" />
                        </div>

                        <div className="mt-5">
                            {incident.updates.length === 0 ? (
                                <p className="rounded-xl border border-dashed border-slate-200 px-4 py-8 text-center text-sm text-slate-400">
                                    {t('Henüz güncelleme eklenmemiş.')}
                                </p>
                            ) : (
                                incident.updates.map((update, index) => (
                                    <UpdateRow
                                        key={update.id}
                                        update={update}
                                        isLast={
                                            index === incident.updates.length - 1
                                        }
                                    />
                                ))
                            )}
                        </div>
                    </Card>
                </div>

                <div className="space-y-5">
                    {incident.status === 'open' && (
                        <Card>
                            <h2 className="text-sm font-semibold text-slate-900">
                                {t('Kesinti yönetimi')}
                            </h2>

                            <div className="mt-3">
                                <Field label={t('Atanan kullanıcı')} htmlFor="incident-assignee">
                                    <select
                                        id="incident-assignee"
                                        value={incident.assigned_to ?? ''}
                                        onChange={(event) => assign(event.target.value)}
                                        className="w-full"
                                    >
                                        <option value="">{t('Atanmamış')}</option>
                                        {team.map((member) => (
                                            <option key={member.id} value={member.id}>
                                                {member.name}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            </div>

                            <div className="mt-4">
                                <span className="block text-sm font-medium text-slate-700">
                                    {t('Onay')}
                                </span>
                                {incident.acknowledged_at ? (
                                    <p className="mt-1.5 flex items-center gap-1.5 text-xs text-slate-600">
                                        <CheckCircle2 className="h-3.5 w-3.5 shrink-0 text-emerald-600" />
                                        {t('Onaylandı')}
                                        {incident.acknowledged_by_name && ` · ${incident.acknowledged_by_name}`}
                                        {' · '}
                                        {formatDateTime(incident.acknowledged_at)}
                                    </p>
                                ) : (
                                    <p className="mt-1.5 text-xs leading-5 text-slate-500">
                                        {t('Onay verirsen hatırlatma bildirimleri durur.')}
                                    </p>
                                )}
                                {incident.snoozed_until && (
                                    <p className="mt-1 flex items-center gap-1.5 text-xs text-amber-700">
                                        <Clock3 className="h-3.5 w-3.5 shrink-0" />
                                        {t('Erteleme bitişi')}: {formatDateTime(incident.snoozed_until)}
                                    </p>
                                )}
                                <div className="mt-3 flex flex-wrap gap-2">
                                    <Button size="sm" onClick={() => acknowledge(0)}>
                                        <UserCheck className="h-3.5 w-3.5" />
                                        {t('Onayla')}
                                    </Button>
                                    <Button variant="secondary" size="sm" onClick={() => acknowledge(15)}>
                                        {t('15 dk ertele')}
                                    </Button>
                                    <Button variant="secondary" size="sm" onClick={() => acknowledge(60)}>
                                        {t('1 sa ertele')}
                                    </Button>
                                    <Button variant="secondary" size="sm" onClick={() => acknowledge(240)}>
                                        {t('4 sa ertele')}
                                    </Button>
                                </div>
                            </div>
                        </Card>
                    )}

                    <Card>
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('Güncelleme ekle')}
                        </h2>
                        <p className="mt-0.5 text-xs text-slate-500">
                            {t('Herkese açık güncellemeler abonelere e-posta ile gönderilir.')}
                        </p>

                        <form onSubmit={submit} className="mt-4 space-y-4">
                            <Field label={t('Durum')} htmlFor="update-status" error={errors.status}>
                                <select
                                    id="update-status"
                                    value={data.status}
                                    onChange={(event) =>
                                        setData('status', event.target.value)
                                    }
                                    className="w-full"
                                >
                                    {availableStatuses.map((option) => (
                                        <option key={option.value} value={option.value}>
                                            {option.label}
                                        </option>
                                    ))}
                                </select>
                            </Field>

                            <Field
                                label={t('Açıklama')}
                                htmlFor="update-body"
                                error={errors.body}
                                hint={t('Ne yapıldığını, hangi adımda olduğunuzu kısaca yaz.')}
                            >
                                <textarea
                                    id="update-body"
                                    value={data.body}
                                    onChange={(event) =>
                                        setData('body', event.target.value)
                                    }
                                    rows={4}
                                    placeholder={t('Örn. Veritabanı bağlantı havuzu yeniden oluşturuluyor.')}
                                    className="w-full"
                                />
                            </Field>

                            <Toggle
                                checked={data.is_public}
                                onChange={(checked) =>
                                    setData('is_public', checked)
                                }
                                label={t('Herkese açık')}
                                description={t('Kapalıysa sadece ekip görür, abonelere gönderilmez.')}
                            />

                            <Button
                                type="submit"
                                loading={processing}
                                className="w-full justify-center"
                            >
                                <Send className="h-4 w-4" />
                                {t('Güncellemeyi yayınla')}
                            </Button>
                        </form>
                    </Card>

                    <Card>
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('Monitör')}
                        </h2>

                        {incident.monitor ? (
                            <div className="mt-3 space-y-3">
                                <div className="flex items-center gap-2">
                                    <span
                                        className={`h-2 w-2 rounded-full ${
                                            monitorMeta?.dot ?? 'bg-slate-400'
                                        }`}
                                    />
                                    <Link
                                        href={route(
                                            'monitors.show',
                                            incident.monitor.id,
                                        )}
                                        className="truncate text-sm font-medium text-slate-800 hover:underline"
                                    >
                                        {incident.monitor.name}
                                    </Link>
                                </div>
                                <div className="flex items-center gap-2 text-xs text-slate-500">
                                    <Globe2 className="h-3.5 w-3.5 shrink-0" />
                                    <span className="truncate">
                                        {incident.monitor.display_target}
                                    </span>
                                </div>
                                {incident.monitor.project && (
                                    <div className="flex items-center gap-2 text-xs text-slate-500">
                                        <Activity className="h-3.5 w-3.5 shrink-0" />
                                        {incident.monitor.project.name}
                                    </div>
                                )}
                            </div>
                        ) : (
                            <p className="mt-3 text-sm text-slate-400">{t('Monitör bulunamadı.')}</p>
                        )}
                    </Card>

                    <div className="rounded-2xl border border-slate-200 bg-white p-4 text-xs text-slate-500">
                        <div className="flex items-center gap-2 font-medium text-slate-700">
                            <Lock className="h-3.5 w-3.5" />
                            {t('İç notlar')}
                        </div>
                        <p className="mt-1.5 leading-5">
                            {t('“Herkese açık” seçeneğini kapatırsan güncelleme yalnızca yönetim panelinde görünür; durum sayfasında ve abone e-postalarında yer almaz.')}
                        </p>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
