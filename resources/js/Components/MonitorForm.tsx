import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import Field from '@/Components/ui/Field';
import Toggle from '@/Components/ui/Toggle';
import { t } from '@/lib/i18n';
import { cn, intervalOptions } from '@/lib/utils';
import type { NotificationChannel, Project } from '@/types';
import { Link, useForm } from '@inertiajs/react';
import {
    BellRing,
    CalendarDays,
    Container,
    Globe2,
    HeartPulse,
    Network,
    Save,
    Server,
    ShieldCheck,
    TextSearch,
} from 'lucide-react';
import type { FormEventHandler } from 'react';

export interface MonitorFormMonitor {
    id: number;
    project_id: number;
    name: string;
    type: 'http' | 'keyword' | 'port' | 'ssl' | 'heartbeat' | 'dns' | 'domain' | 'docker';
    url: string;
    method: string;
    expected_status_code: number;
    keyword: string | null;
    keyword_case_sensitive: boolean;
    port: number | null;
    dns_record_type?: string;
    docker_endpoint?: string | null;
    docker_container?: string | null;
    docker_expected_status?: string;
    expected_dns_value?: string | null;
    domain_expiry_threshold_days?: number;
    expected_response_headers?: { name: string; value: string }[] | null;
    json_path?: string | null;
    json_expected?: string | null;
    interval_seconds: number;
    timeout_seconds: number;
    verify_ssl: boolean;
    follow_redirects: boolean;
    ssl_expiry_threshold_days: number;
    heartbeat_grace_seconds: number;
    is_active: boolean;
    failure_threshold: number;
    recovery_threshold: number;
    notification_channels: number[];
    tags?: string;
    regions?: string;
    headers?: Record<string, string> | null;
    auth_type?: 'none' | 'basic' | 'bearer';
    auth_username?: string | null;
    auth_password?: string | null;
    post_body?: Array<Record<string, unknown>> | null;
    max_response_time_ms?: number | null;
    expected_body?: string | null;
    expected_body_regex?: string | null;
    sla_percentage?: number | null;
}

interface MonitorFormData {
    project_id: number | '';
    name: string;
    type: 'http' | 'keyword' | 'port' | 'ssl' | 'heartbeat' | 'dns' | 'domain' | 'docker';
    url: string;
    method: string;
    expected_status_code: number;
    keyword: string;
    docker_endpoint: string;
    docker_container: string;
    docker_expected_status: string;
    keyword_case_sensitive: boolean;
    port: number;
    dns_record_type: string;
    expected_dns_value: string;
    domain_expiry_threshold_days: number;
    expected_response_headers: string;
    json_path: string;
    json_expected: string;
    interval_seconds: number;
    timeout_seconds: number;
    failure_threshold: number;
    recovery_threshold: number;
    is_active: boolean;
    verify_ssl: boolean;
    follow_redirects: boolean;
    ssl_expiry_threshold_days: number;
    heartbeat_grace_seconds: number;
    notification_channels: number[];
    tags: string;
    regions: string;
    headers: string;
    auth_type: 'none' | 'basic' | 'bearer';
    auth_username: string;
    auth_password: string;
    post_body: string;
    max_response_time_ms: number | null;
    expected_body: string;
    expected_body_regex: string;
    sla_percentage: number | null;
}

interface MonitorFormProps {
    monitor?: MonitorFormMonitor;
    projects: Project[];
    channels: NotificationChannel[];
    action: string;
    method: 'post' | 'put';
    submitLabel: string;
    cancelHref: string;
    defaultProjectId?: number | null;
    defaultDockerContainer?: string | null;
    defaultDockerEndpoint?: string | null;
}

const types = [
    {
        value: 'http' as const,
        label: 'HTTP / HTTPS',
        description: t('Durum kodu ve yanıt süresi'),
        icon: Globe2,
    },
    {
        value: 'keyword' as const,
        label: t('Anahtar Kelime'),
        description: t('Sayfa içeriğinde metin arar'),
        icon: TextSearch,
    },
    {
        value: 'port' as const,
        label: 'Port (TCP)',
        description: t('Host ve port erişimini kontrol eder'),
        icon: Server,
    },
    {
        value: 'ssl' as const,
        label: t('SSL Sertifikası'),
        description: t('Sertifika geçerliliğini izler'),
        icon: ShieldCheck,
    },
    {
        value: 'heartbeat' as const,
        label: 'Heartbeat / Cron',
        description: t('Düzenli ping bekler'),
        icon: HeartPulse,
    },
    {
        value: 'dns' as const,
        label: t('DNS sorgusu'),
        description: t('DNS kayıtlarını sorgular'),
        icon: Network,
    },
    {
        value: 'domain' as const,
        label: t('Alan adı süresi'),
        description: t('Alan adının bitiş süresini izler'),
        icon: CalendarDays,
    },
    {
        value: 'docker' as const,
        label: t('Docker container'),
        description: t('Container durumunu izler'),
        icon: Container,
    },
];

export default function MonitorForm({
    monitor,
    projects,
    channels,
    action,
    method,
    submitLabel,
    cancelHref,
    defaultProjectId = null,
    defaultDockerContainer = null,
    defaultDockerEndpoint = null,
}: MonitorFormProps) {
    const { data, setData, post, put, processing, errors, transform } = useForm<MonitorFormData>({
        project_id: monitor?.project_id ?? defaultProjectId ?? projects[0]?.id ?? '',
        name: monitor?.name ?? '',
        type: monitor?.type ?? (defaultDockerContainer ? 'docker' : 'http'),
        url: monitor?.url ?? '',
        method: monitor?.method ?? 'GET',
        expected_status_code: monitor?.expected_status_code ?? 200,
        keyword: monitor?.keyword ?? '',
        keyword_case_sensitive: monitor?.keyword_case_sensitive ?? false,
        port: monitor?.port ?? 443,
        dns_record_type: monitor?.dns_record_type ?? 'A',
        docker_endpoint: monitor?.docker_endpoint ?? defaultDockerEndpoint ?? '',
        docker_container: monitor?.docker_container ?? defaultDockerContainer ?? '',
        docker_expected_status: monitor?.docker_expected_status ?? 'running',
        expected_dns_value: monitor?.expected_dns_value ?? '',
        domain_expiry_threshold_days: monitor?.domain_expiry_threshold_days ?? 30,
        expected_response_headers: monitor?.expected_response_headers
            ? monitor.expected_response_headers.map((h) => `${h.name}: ${h.value}`).join('\n')
            : '',
        json_path: monitor?.json_path ?? '',
        json_expected: monitor?.json_expected ?? '',
        interval_seconds: monitor?.interval_seconds ?? 300,
        timeout_seconds: monitor?.timeout_seconds ?? 30,
        failure_threshold: monitor?.failure_threshold ?? 2,
        recovery_threshold: monitor?.recovery_threshold ?? 1,
        is_active: monitor?.is_active ?? true,
        verify_ssl: monitor?.verify_ssl ?? true,
        follow_redirects: monitor?.follow_redirects ?? true,
        ssl_expiry_threshold_days: monitor?.ssl_expiry_threshold_days ?? 14,
        heartbeat_grace_seconds: monitor?.heartbeat_grace_seconds ?? 300,
        notification_channels: monitor?.notification_channels ?? [],
        tags: monitor?.tags ?? '',
        regions: monitor?.regions ?? '',
        headers: monitor?.headers
            ? Object.entries(monitor.headers).map(([key, value]) => `${key}: ${value}`).join('\n')
            : '',
        auth_type: monitor?.auth_type ?? 'none',
        auth_username: monitor?.auth_username ?? '',
        auth_password: monitor?.auth_password ?? '',
        post_body: monitor?.post_body ? JSON.stringify(monitor.post_body) : '',
        max_response_time_ms: monitor?.max_response_time_ms ?? null,
        expected_body: monitor?.expected_body ?? '',
        expected_body_regex: monitor?.expected_body_regex ?? '',
        sla_percentage: monitor?.sla_percentage ?? null,
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        const headers: Record<string, string> = {};
        data.headers.split('\n').forEach((line) => {
            const separatorIndex = line.indexOf(':');
            if (separatorIndex === -1) {
                return;
            }

            const key = line.slice(0, separatorIndex).trim();
            const value = line.slice(separatorIndex + 1).trim();

            if (key) {
                headers[key] = value;
            }
        });

        let postBody: Array<Record<string, unknown>> | null = null;
        const trimmedPostBody = data.post_body.trim();
        if (trimmedPostBody) {
            try {
                const parsed: unknown = JSON.parse(trimmedPostBody);
                if (Array.isArray(parsed)) {
                    postBody = parsed as Array<Record<string, unknown>>;
                }
            } catch {
                postBody = null;
            }
        }

        const submitData = {
            ...data,
            headers,
            post_body: postBody,
            max_response_time_ms: data.max_response_time_ms,
            sla_percentage: data.sla_percentage,
        };

        transform(() => submitData);

        if (method === 'put') {
            put(action, { preserveScroll: true });
        } else {
            post(action, { preserveScroll: true });
        }
    };

    const toggleChannel = (id: number) => {
        setData(
            'notification_channels',
            data.notification_channels.includes(id)
                ? data.notification_channels.filter((channelId) => channelId !== id)
                : [...data.notification_channels, id],
        );
    };

    const isPort = data.type === 'port';
    const isSsl = data.type === 'ssl';
    const isHeartbeat = data.type === 'heartbeat';
    const isDns = data.type === 'dns';
    const isDocker = data.type === 'docker';
    const isDomain = data.type === 'domain';
    const isHttp = data.type === 'http' || data.type === 'keyword';
    const isHostTarget = isPort || isSsl;

    return (
        <form onSubmit={submit} className="space-y-5">
            <Card>
                <h2 className="text-sm font-semibold text-slate-900">{t('Temel bilgiler')}</h2>
                <p className="mt-1 text-xs text-slate-500">
                    {t('Monitörün hangi projeye ait olduğunu ve neyi kontrol edeceğini belirle.')}
                </p>

                <div className="mt-5 grid gap-4 sm:grid-cols-2">
                    <Field label={t('Proje')} htmlFor="project_id" error={errors.project_id}>
                        <select
                            id="project_id"
                            value={data.project_id}
                            onChange={(event) =>
                                setData('project_id', Number(event.target.value))
                            }
                            className="w-full"
                        >
                            <option value="">{t('Proje seç…')}</option>
                            {projects.map((project) => (
                                <option key={project.id} value={project.id}>
                                    {project.name}
                                </option>
                            ))}
                        </select>
                    </Field>

                    <Field label={t('Monitör adı')} htmlFor="name" error={errors.name}>
                        <input
                            id="name"
                            type="text"
                            value={data.name}
                            onChange={(event) => setData('name', event.target.value)}
                            placeholder={t('Örn. Ana web sitesi')}
                            className="w-full"
                        />
                    </Field>

                    <Field
                        label={t('Bölgeler')}
                        htmlFor="regions"
                        error={errors.regions}
                        hint={t('Virgülle ayırarak bölge kodları gir (örn. local, eu). Boş = yalnızca bu sunucu.')}
                        className="sm:col-span-2"
                    >
                        <input
                            id="regions"
                            type="text"
                            value={data.regions}
                            onChange={(event) => setData('regions', event.target.value)}
                            placeholder="local, eu"
                            className="w-full font-mono"
                        />
                    </Field>

                    <Field
                        label={t('Etiketler')}
                        htmlFor="tags"
                        error={errors.tags}
                        hint={t('Virgülle ayırarak birden fazla etiket ekleyebilirsin.')}
                        className="sm:col-span-2"
                    >
                        <input
                            id="tags"
                            type="text"
                            value={data.tags}
                            onChange={(event) => setData('tags', event.target.value)}
                            placeholder="prod, kritik"
                            className="w-full"
                        />
                    </Field>
                </div>

                <div className="mt-5">
                    <span className="block text-sm font-medium text-slate-700">
                        {t('Kontrol tipi')}
                    </span>
                    <div className="mt-2 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        {types.map((type) => {
                            const Icon = type.icon;
                            const selected = data.type === type.value;

                            return (
                                <button
                                    key={type.value}
                                    type="button"
                                    onClick={() => setData('type', type.value)}
                                    className={cn(
                                        'rounded-xl border p-3.5 text-left transition',
                                        selected
                                            ? 'border-slate-900 bg-slate-900 text-white shadow-sm'
                                            : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300',
                                    )}
                                >
                                    <Icon
                                        className={cn(
                                            'h-5 w-5',
                                            selected ? 'text-emerald-400' : 'text-slate-400',
                                        )}
                                    />
                                    <div className="mt-2 text-sm font-medium">
                                        {type.label}
                                    </div>
                                    <div
                                        className={cn(
                                            'mt-0.5 text-[11px]',
                                            selected ? 'text-slate-300' : 'text-slate-500',
                                        )}
                                    >
                                        {type.description}
                                    </div>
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

                <div className="mt-5 grid gap-4 sm:grid-cols-2">
                    {isDocker ? null : isHeartbeat ? (
                        <div className="sm:col-span-2 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs leading-5 text-sky-800">
                            <div className="flex items-center gap-2 text-sm font-medium">
                                <HeartPulse className="h-4 w-4" />
                                {t('Ping adresi kaydettikten sonra oluşur')}
                            </div>
                            <p className="mt-1">
                                {t('Cron, yedekleme veya herhangi bir işin sonunda bu adrese istek gönder. Ping zamanında gelmezse kesinti açılır.')}
                            </p>
                        </div>
                    ) : (
                        <Field
                            label={
                                isDomain
                                    ? t('Alan adı')
                                    : isDns
                                      ? t('Host / alan adı')
                                      : isSsl
                                        ? t('Alan adı / host')
                                        : isPort
                                          ? t('Host / IP')
                                          : 'URL'
                            }
                            htmlFor="url"
                            error={errors.url}
                            hint={
                                isDomain
                                    ? t('Örn. example.com')
                                    : isDns
                                      ? t('Örn. example.com')
                                      : isSsl
                                        ? t('Örn. example.com veya https://example.com')
                                        : isPort
                                          ? t('Örn. example.com veya 1.1.1.1')
                                          : t('Tam adres girin: https://example.com/saglik')
                            }
                            className="sm:col-span-2"
                        >
                            <input
                                id="url"
                                type={isHostTarget || isDns || isDomain ? 'text' : 'url'}
                                value={data.url}
                                onChange={(event) => setData('url', event.target.value)}
                                placeholder={
                                    isHostTarget || isDns || isDomain ? 'example.com' : 'https://example.com'
                                }
                                className="w-full"
                            />
                        </Field>
                    )}

                    {isDocker && (
                        <>
                            <Field
                                label={t('Docker endpoint')}
                                htmlFor="docker_endpoint"
                                error={errors.docker_endpoint}
                                hint={t('Boş bırakılırsa sunucu varsayılanı kullanılır.')}
                                className="sm:col-span-2"
                            >
                                <input
                                    id="docker_endpoint"
                                    type="text"
                                    value={data.docker_endpoint}
                                    onChange={(event) =>
                                        setData('docker_endpoint', event.target.value)
                                    }
                                    placeholder="unix:///var/run/docker.sock"
                                    className="w-full font-mono text-sm"
                                />
                            </Field>

                            <Field
                                label={t('Container ID / ad')}
                                htmlFor="docker_container"
                                error={errors.docker_container}
                            >
                                <input
                                    id="docker_container"
                                    type="text"
                                    value={data.docker_container}
                                    onChange={(event) =>
                                        setData('docker_container', event.target.value)
                                    }
                                    placeholder="uptimebot-app-1"
                                    className="w-full font-mono text-sm"
                                />
                            </Field>

                            <Field
                                label={t('Beklenen durum')}
                                htmlFor="docker_expected_status"
                                error={errors.docker_expected_status}
                            >
                                <select
                                    id="docker_expected_status"
                                    value={data.docker_expected_status}
                                    onChange={(event) =>
                                        setData('docker_expected_status', event.target.value)
                                    }
                                    className="w-full"
                                >
                                    {['running', 'paused', 'restarting', 'exited', 'dead', 'any'].map((status) => (
                                        <option key={status} value={status}>
                                            {status}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                        </>
                    )}

                    {isHostTarget && (
                        <Field label="Port" htmlFor="port" error={errors.port}>
                            <input
                                id="port"
                                type="number"
                                min={1}
                                max={65535}
                                value={data.port}
                                onChange={(event) =>
                                    setData('port', Number(event.target.value))
                                }
                                className="w-full"
                            />
                        </Field>
                    )}

                    {isDns && (
                        <>
                            <Field label={t('Kayıt tipi')} htmlFor="dns_record_type" error={errors.dns_record_type}>
                                <select
                                    id="dns_record_type"
                                    value={data.dns_record_type}
                                    onChange={(event) =>
                                        setData('dns_record_type', event.target.value)
                                    }
                                    className="w-full"
                                >
                                    {['A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS'].map((recordType) => (
                                        <option key={recordType} value={recordType}>
                                            {recordType}
                                        </option>
                                    ))}
                                </select>
                            </Field>

                            <Field
                                label={t('Beklenen DNS değeri (opsiyonel)')}
                                htmlFor="expected_dns_value"
                                error={errors.expected_dns_value}
                            >
                                <input
                                    id="expected_dns_value"
                                    type="text"
                                    value={data.expected_dns_value}
                                    onChange={(event) =>
                                        setData('expected_dns_value', event.target.value)
                                    }
                                    className="w-full font-mono"
                                />
                            </Field>
                        </>
                    )}

                    {isDomain && (
                        <Field
                            label={t('Uyarı eşiği (gün)')}
                            htmlFor="domain_expiry_threshold_days"
                            error={errors.domain_expiry_threshold_days}
                            hint={t('Alan adı bu kadar gün kaldığında sorun sayılır.')}
                        >
                            <input
                                id="domain_expiry_threshold_days"
                                type="number"
                                min={1}
                                max={365}
                                value={data.domain_expiry_threshold_days}
                                onChange={(event) =>
                                    setData(
                                        'domain_expiry_threshold_days',
                                        Number(event.target.value),
                                    )
                                }
                                className="w-full"
                            />
                        </Field>
                    )}

                    {isSsl && (
                        <Field
                            label={t('Uyarı eşiği (gün)')}
                            htmlFor="ssl_expiry_threshold_days"
                            error={errors.ssl_expiry_threshold_days}
                            hint={t('Sertifika bu kadar gün kaldığında sorun sayılır.')}
                        >
                            <input
                                id="ssl_expiry_threshold_days"
                                type="number"
                                min={1}
                                max={365}
                                value={data.ssl_expiry_threshold_days}
                                onChange={(event) =>
                                    setData(
                                        'ssl_expiry_threshold_days',
                                        Number(event.target.value),
                                    )
                                }
                                className="w-full"
                            />
                        </Field>
                    )}

                    {isHttp && (
                        <>
                            <Field label={t('HTTP metodu')} htmlFor="method" error={errors.method}>
                                <select
                                    id="method"
                                    value={data.method}
                                    onChange={(event) =>
                                        setData('method', event.target.value)
                                    }
                                    className="w-full"
                                >
                                    <option value="GET">GET</option>
                                    <option value="HEAD">HEAD</option>
                                    <option value="POST">POST</option>
                                </select>
                            </Field>

                            <Field
                                label={t('Beklenen durum kodu')}
                                htmlFor="expected_status_code"
                                error={errors.expected_status_code}
                            >
                                <input
                                    id="expected_status_code"
                                    type="number"
                                    min={100}
                                    max={599}
                                    value={data.expected_status_code}
                                    onChange={(event) =>
                                        setData(
                                            'expected_status_code',
                                            Number(event.target.value),
                                        )
                                    }
                                    className="w-full"
                                />
                            </Field>
                        </>
                    )}

                    {data.type === 'keyword' && (
                        <>
                            <Field
                                label={t('Aranacak anahtar kelime')}
                                htmlFor="keyword"
                                error={errors.keyword}
                                hint={t('Yanıt gövdesinde bu metin bulunmalı.')}
                            >
                                <input
                                    id="keyword"
                                    type="text"
                                    value={data.keyword}
                                    onChange={(event) =>
                                        setData('keyword', event.target.value)
                                    }
                                    placeholder={t('Örn. Hesabım')}
                                    className="w-full"
                                />
                            </Field>

                            <div className="flex items-end pb-2">
                                <Toggle
                                    checked={data.keyword_case_sensitive}
                                    onChange={(checked) =>
                                        setData('keyword_case_sensitive', checked)
                                    }
                                    label={t('Büyük/küçük harfe duyarlı')}
                                />
                            </div>
                        </>
                    )}
                </div>
            </Card>

            {data.type === 'http' && (
                <Card>
                    <h2 className="text-sm font-semibold text-slate-900">
                        {t('Gelişmiş HTTP kontrolleri')}
                    </h2>
                    <p className="mt-1 text-xs text-slate-500">
                        {t('İstek koşullarını ve yanıt doğrulamasını gelişmiş seviyeye taşı.')}
                    </p>

                    <div className="mt-5 grid gap-4">
                        <Field
                            label={t("Header'lar")}
                            htmlFor="headers"
                            error={errors.headers}
                            hint={t('Her satır bir header olmalı: Dizin: Değer')}
                        >
                            <textarea
                                id="headers"
                                rows={3}
                                value={data.headers}
                                onChange={(event) => setData('headers', event.target.value)}
                                placeholder="X-Custom-Token: secret-token"
                                className="w-full font-mono text-sm"
                            />
                        </Field>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label={t('Auth tipi')} htmlFor="auth_type" error={errors.auth_type}>
                                <select
                                    id="auth_type"
                                    value={data.auth_type}
                                    onChange={(event) =>
                                        setData('auth_type', event.target.value as 'none' | 'basic' | 'bearer')
                                    }
                                    className="w-full"
                                >
                                    <option value="none">{t('Yok')}</option>
                                    <option value="basic">Basic Auth</option>
                                    <option value="bearer">Bearer Token</option>
                                </select>
                            </Field>

                            {data.auth_type === 'basic' && (
                                <>
                                    <Field
                                        label={t('Auth kullanıcı adı')}
                                        htmlFor="auth_username"
                                        error={errors.auth_username}
                                    >
                                        <input
                                            id="auth_username"
                                            type="text"
                                            value={data.auth_username}
                                            onChange={(event) => setData('auth_username', event.target.value)}
                                            className="w-full"
                                        />
                                    </Field>

                                    <Field
                                        label={t('Auth şifresi')}
                                        htmlFor="auth_password"
                                        error={errors.auth_password}
                                    >
                                        <input
                                            id="auth_password"
                                            type="password"
                                            value={data.auth_password}
                                            onChange={(event) => setData('auth_password', event.target.value)}
                                            className="w-full"
                                        />
                                    </Field>
                                </>
                            )}

                            {data.auth_type === 'bearer' && (
                                <Field
                                    label="Bearer token"
                                    htmlFor="auth_password"
                                    error={errors.auth_password}
                                >
                                    <input
                                        id="auth_password"
                                        type="password"
                                        value={data.auth_password}
                                        onChange={(event) => setData('auth_password', event.target.value)}
                                        className="w-full"
                                        placeholder="Bearer token"
                                    />
                                </Field>
                            )}
                        </div>

                        <Field
                            label={t('POST gövdesi (JSON)')}
                            htmlFor="post_body"
                            error={errors.post_body}
                            hint={t('POST ve PUT isteklerinde gönderilecek JSON gövde.')}
                        >
                            <textarea
                                id="post_body"
                                rows={4}
                                value={data.post_body}
                                onChange={(event) => setData('post_body', event.target.value)}
                                placeholder="[]"
                                className="w-full font-mono text-sm"
                            />
                        </Field>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label={t('Maksimum yanıt süresi (ms)')}
                                htmlFor="max_response_time_ms"
                                error={errors.max_response_time_ms}
                                hint={t('Bu süreyi aşan yanıtlar kesinti sayılır.')}
                            >
                                <input
                                    id="max_response_time_ms"
                                    type="number"
                                    min={1}
                                    max={60000}
                                    value={data.max_response_time_ms ?? ''}
                                    onChange={(event) =>
                                        setData(
                                            'max_response_time_ms',
                                            event.target.value === '' ? null : Number(event.target.value),
                                        )
                                    }
                                    className="w-full"
                                />
                            </Field>

                            <Field
                                label={t('Beklenen yanıt gövdesi')}
                                htmlFor="expected_body"
                                error={errors.expected_body}
                                hint={t('İsteğe bağlı: Yanıt gövdesinde bu metin bulunmalı.')}
                            >
                                <input
                                    id="expected_body"
                                    type="text"
                                    value={data.expected_body}
                                    onChange={(event) => setData('expected_body', event.target.value)}
                                    className="w-full"
                                />
                            </Field>
                        </div>

                        <Field
                            label={t('Beklenen body regex')}
                            htmlFor="expected_body_regex"
                            error={errors.expected_body_regex}
                            hint={t('Örn: /status/ veya /user-123/.')}
                        >
                            <input
                                id="expected_body_regex"
                                type="text"
                                value={data.expected_body_regex}
                                onChange={(event) => setData('expected_body_regex', event.target.value)}
                                className="w-full font-mono text-sm"
                                placeholder="/status/"
                            />
                        </Field>

                        <Field
                            label={t('Yanıt başlığı kontrolü')}
                            htmlFor="expected_response_headers"
                            error={errors.expected_response_headers}
                            hint={t('Her satır: Başlık: içermesi gereken değer')}
                        >
                            <textarea
                                id="expected_response_headers"
                                rows={3}
                                value={data.expected_response_headers}
                                onChange={(event) =>
                                    setData('expected_response_headers', event.target.value)
                                }
                                placeholder={'X-Version: 2.\nContent-Type: application/json'}
                                className="w-full font-mono text-sm"
                                spellCheck={false}
                            />
                        </Field>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label={t('JSON yolu')}
                                htmlFor="json_path"
                                error={errors.json_path}
                                hint={t('Örn: data.status')}
                            >
                                <input
                                    id="json_path"
                                    type="text"
                                    value={data.json_path}
                                    onChange={(event) => setData('json_path', event.target.value)}
                                    className="w-full font-mono text-sm"
                                />
                            </Field>

                            <Field
                                label={t('JSON beklenen değer')}
                                htmlFor="json_expected"
                                error={errors.json_expected}
                            >
                                <input
                                    id="json_expected"
                                    type="text"
                                    value={data.json_expected}
                                    onChange={(event) => setData('json_expected', event.target.value)}
                                    className="w-full font-mono text-sm"
                                />
                            </Field>
                        </div>

                        <Field
                            label={t('SLA hedefi (%)')}
                            htmlFor="sla_percentage"
                            error={errors.sla_percentage}
                            hint={t('Bu yüzde düzeyinde uptime hedefi (ör. 99.9).')}
                        >
                            <input
                                id="sla_percentage"
                                type="number"
                                min={0}
                                max={100}
                                step={0.1}
                                value={data.sla_percentage ?? ''}
                                onChange={(event) =>
                                    setData(
                                        'sla_percentage',
                                        event.target.value === '' ? null : Number(event.target.value),
                                    )
                                }
                                className="w-full"
                            />
                        </Field>
                    </div>
                </Card>
            )}

            <Card>
                <h2 className="text-sm font-semibold text-slate-900">{t('Zamanlama')}</h2>
                <p className="mt-1 text-xs text-slate-500">
                    {isHeartbeat
                        ? t('Ping beklentisini ve gecikme toleransını belirle.')
                        : t('Kontrol sıklığını ve hata toleransını belirle.')}
                </p>

                <div className="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Field
                        label={isHeartbeat ? t('Beklenen ping aralığı') : t('Kontrol aralığı')}
                        htmlFor="interval_seconds"
                        error={errors.interval_seconds}
                    >
                        <select
                            id="interval_seconds"
                            value={data.interval_seconds}
                            onChange={(event) =>
                                setData('interval_seconds', Number(event.target.value))
                            }
                            className="w-full"
                        >
                            {intervalOptions().map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </Field>

                    {isHeartbeat ? (
                        <Field
                            label={t('Gecikme toleransı (sn)')}
                            htmlFor="heartbeat_grace_seconds"
                            error={errors.heartbeat_grace_seconds}
                            hint={t('Ping bu süre kadar gecikirse sorun sayılır.')}
                        >
                            <input
                                id="heartbeat_grace_seconds"
                                type="number"
                                min={30}
                                max={86400}
                                value={data.heartbeat_grace_seconds}
                                onChange={(event) =>
                                    setData(
                                        'heartbeat_grace_seconds',
                                        Number(event.target.value),
                                    )
                                }
                                className="w-full"
                            />
                        </Field>
                    ) : (
                        <Field
                            label={t('Zaman aşımı (sn)')}
                            htmlFor="timeout_seconds"
                            error={errors.timeout_seconds}
                        >
                            <input
                                id="timeout_seconds"
                                type="number"
                                min={1}
                                max={120}
                                value={data.timeout_seconds}
                                onChange={(event) =>
                                    setData('timeout_seconds', Number(event.target.value))
                                }
                                className="w-full"
                            />
                        </Field>
                    )}

                    <Field
                        label={t('Kesinti eşiği')}
                        htmlFor="failure_threshold"
                        error={errors.failure_threshold}
                        hint={
                            isHeartbeat
                                ? t('Kaç kaçırılan pingden sonra kesinti sayılsın?')
                                : t('Kaç başarısız kontrolden sonra kesinti sayılsın?')
                        }
                    >
                        <input
                            id="failure_threshold"
                            type="number"
                            min={1}
                            max={10}
                            value={data.failure_threshold}
                            onChange={(event) =>
                                setData('failure_threshold', Number(event.target.value))
                            }
                            className="w-full"
                        />
                    </Field>

                    <Field
                        label={t('Düzelme eşiği')}
                        htmlFor="recovery_threshold"
                        error={errors.recovery_threshold}
                        hint={
                            isHeartbeat
                                ? t('Kaç pingden sonra düzeldi sayılsın?')
                                : t('Kaç başarılı kontrolden sonra düzeldi sayılsın?')
                        }
                    >
                        <input
                            id="recovery_threshold"
                            type="number"
                            min={1}
                            max={10}
                            value={data.recovery_threshold}
                            onChange={(event) =>
                                setData('recovery_threshold', Number(event.target.value))
                            }
                            className="w-full"
                        />
                    </Field>
                </div>

                <div className="mt-5 grid gap-4 sm:grid-cols-2">
                    <Toggle
                        checked={data.is_active}
                        onChange={(checked) => setData('is_active', checked)}
                        label={t('İzleme aktif')}
                        description={
                            isHeartbeat
                                ? t('Kapalıyken gelen pingler yok sayılır.')
                                : t('Kapalıyken hiçbir kontrol yapılmaz.')
                        }
                    />
                    {!isPort && !isHeartbeat && (
                        <Toggle
                            checked={data.verify_ssl}
                            onChange={(checked) => setData('verify_ssl', checked)}
                            label={t('SSL sertifikasını doğrula')}
                            description={t('Geçersiz sertifikalarda kontrol başarısız olur.')}
                        />
                    )}
                    {isHttp && (
                        <Toggle
                            checked={data.follow_redirects}
                            onChange={(checked) => setData('follow_redirects', checked)}
                            label={t('Yönlendirmeleri takip et')}
                            description={t('3xx yanıtlarında hedef adrese gider.')}
                        />
                    )}
                </div>
            </Card>

            <Card>
                <div className="flex items-start justify-between gap-3">
                    <div>
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('Bildirim kanalları')}
                        </h2>
                        <p className="mt-1 text-xs text-slate-500">
                            {t('Kesinti ve düzelme bildirimlerinin gönderileceği kanalları seç.')}
                        </p>
                    </div>
                    <BellRing className="h-5 w-5 text-slate-300" />
                </div>

                {channels.length === 0 ? (
                    <div className="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-sm text-slate-500">
                        {t('Henüz bildirim kanalı yok.')}{' '}
                        <Link
                            href={route('notifications.create')}
                            className="font-medium text-slate-900 underline underline-offset-2"
                        >
                            {t('Bir kanal oluştur')}
                        </Link>{' '}
                        {t('ve sonra buradan seç.')}
                    </div>
                ) : (
                    <div className="mt-4 grid gap-2 sm:grid-cols-2">
                        {channels.map((channel) => {
                            const selected = data.notification_channels.includes(
                                channel.id,
                            );

                            return (
                                <label
                                    key={channel.id}
                                    className={cn(
                                        'flex cursor-pointer items-center gap-3 rounded-xl border px-4 py-3 transition',
                                        selected
                                            ? 'border-slate-900 bg-slate-50'
                                            : 'border-slate-200 hover:border-slate-300',
                                    )}
                                >
                                    <input
                                        type="checkbox"
                                        checked={selected}
                                        onChange={() => toggleChannel(channel.id)}
                                        className="h-4 w-4"
                                    />
                                    <span className="min-w-0">
                                        <span className="block truncate text-sm font-medium text-slate-800">
                                            {channel.name}
                                        </span>
                                        <span className="text-[11px] text-slate-500">
                                            {channel.type === 'email'
                                                ? t('E-posta')
                                                : channel.type === 'telegram'
                                                  ? 'Telegram'
                                                  : 'Webhook'}
                                        </span>
                                    </span>
                                </label>
                            );
                        })}
                    </div>
                )}
            </Card>

            <div className="flex items-center justify-end gap-2">
                <Link href={cancelHref}>
                    <Button variant="secondary" type="button">
                        {t('Vazgeç')}
                    </Button>
                </Link>
                <Button type="submit" loading={processing}>
                    <Save className="h-4 w-4" />
                    {submitLabel}
                </Button>
            </div>
        </form>
    );
}
