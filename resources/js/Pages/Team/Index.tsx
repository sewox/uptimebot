import AppLayout from '@/Layouts/AppLayout';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import EmptyState from '@/Components/ui/EmptyState';
import Field from '@/Components/ui/Field';
import Modal from '@/Components/ui/Modal';
import PageHeader from '@/Components/ui/PageHeader';
import { t } from '@/lib/i18n';
import { formatDateTime } from '@/lib/utils';
import type { User } from '@/types';
import { Head, router, useForm } from '@inertiajs/react';
import { Eye, Plus, Shield, ShieldCheck, Trash2, Users } from 'lucide-react';
import { useState } from 'react';
import type { FormEventHandler } from 'react';

interface TeamMember extends User {
    is_self: boolean;
    created_at: string | null;
}

interface TeamIndexProps {
    users: TeamMember[];
    adminCount: number;
}

function initials(name: string): string {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join('');
}

export default function TeamIndex({ users, adminCount }: TeamIndexProps) {
    const [showModal, setShowModal] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        role: 'member',
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        post(route('team.store'), {
            preserveScroll: true,
            onSuccess: () => {
                setShowModal(false);
                reset();
            },
        });
    };

    return (
        <AppLayout>
            <Head title={t('Ekip')} />

            <PageHeader
                title={t('Ekip')}
                description={t(
                    "UptimeBot'a erişebilecek kullanıcıları yönet. Yalnızca yöneticiler kullanıcı ekleyebilir.",
                )}
                actions={
                    <Button onClick={() => setShowModal(true)}>
                        <Plus className="h-4 w-4" />
                        {t('Yeni Kullanıcı')}
                    </Button>
                }
            />

            {users.length === 0 ? (
                <EmptyState
                    icon={Users}
                    title={t('Henüz kullanıcı yok')}
                    description={t(
                        'İlk kullanıcıyı ekleyerek ekibini oluştur.',
                    )}
                    action={
                        <Button onClick={() => setShowModal(true)}>
                            <Plus className="h-4 w-4" />
                            {t('Kullanıcı Ekle')}
                        </Button>
                    }
                />
            ) : (
                <Card className="overflow-hidden p-0">
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-100 text-sm">
                            <thead className="bg-slate-50/70">
                                <tr className="text-left text-[11px] uppercase tracking-wide text-slate-400">
                                    <th className="px-5 py-3 font-medium">
                                        {t('Kullanıcı')}
                                    </th>
                                    <th className="px-5 py-3 font-medium">
                                        {t('Rol')}
                                    </th>
                                    <th className="px-5 py-3 font-medium">
                                        {t('Katılım')}
                                    </th>
                                    <th className="px-5 py-3 text-right font-medium">
                                        {t('İşlem')}
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {users.map((user) => {
                                    const role = user.role ?? (user.is_admin ? 'admin' : 'member');
                                    const isLastAdmin = role === 'admin' && adminCount <= 1;

                                    return (
                                        <tr key={user.id}>
                                            <td className="px-5 py-4">
                                                <div className="flex items-center gap-3">
                                                    <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600">
                                                        {initials(user.name)}
                                                    </span>
                                                    <div className="min-w-0">
                                                        <div className="flex items-center gap-2">
                                                            <span className="truncate font-medium text-slate-800">
                                                                {user.name}
                                                            </span>
                                                            {user.is_self && (
                                                                <span className="rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-medium text-sky-700">
                                                                    {t('Sen')}
                                                                </span>
                                                            )}
                                                        </div>
                                                        <div className="truncate text-xs text-slate-400">
                                                            {user.email}
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="whitespace-nowrap px-5 py-4">
                                                <span
                                                    className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-medium ${
                                                        role === 'admin'
                                                            ? 'bg-indigo-50 text-indigo-700'
                                                            : 'bg-slate-100 text-slate-600'
                                                    }`}
                                                >
                                                    {role === 'admin' ? (
                                                        <ShieldCheck className="h-3 w-3" />
                                                    ) : role === 'viewer' ? (
                                                        <Eye className="h-3 w-3" />
                                                    ) : (
                                                        <Shield className="h-3 w-3" />
                                                    )}
                                                    {role === 'admin'
                                                        ? t('Yönetici')
                                                        : role === 'viewer'
                                                          ? t('İzleyici')
                                                          : t('Üye')}
                                                </span>
                                            </td>
                                            <td className="whitespace-nowrap px-5 py-4 text-xs text-slate-400">
                                                {formatDateTime(user.created_at)}
                                            </td>
                                            <td className="whitespace-nowrap px-5 py-4 text-right">
                                                <div className="flex items-center justify-end gap-1">
                                                    <select
                                                        value={role}
                                                        disabled={user.is_self || isLastAdmin}
                                                        title={
                                                            user.is_self
                                                                ? t('Kendi rolünü değiştiremezsin')
                                                                : isLastAdmin
                                                                  ? t('Son yönetici')
                                                                  : t('Rolü değiştir')
                                                        }
                                                        onChange={(event) =>
                                                            router.patch(
                                                                route('team.update', user.id),
                                                                { role: event.target.value },
                                                                { preserveScroll: true },
                                                            )
                                                        }
                                                        className="w-36 py-1.5 text-xs"
                                                        aria-label={t('Rol')}
                                                    >
                                                        <option value="admin">{t('Yönetici')}</option>
                                                        <option value="member">{t('Üye')}</option>
                                                        <option value="viewer">{t('İzleyici')}</option>
                                                    </select>
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        disabled={
                                                            user.is_self || isLastAdmin
                                                        }
                                                        className="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                                        onClick={() => {
                                                            if (
                                                                window.confirm(
                                                                    t(
                                                                        ':name kullanıcısı silinecek. Emin misin?',
                                                                        {
                                                                            name: user.name,
                                                                        },
                                                                    ),
                                                                )
                                                            ) {
                                                                router.delete(
                                                                    route(
                                                                        'team.destroy',
                                                                        user.id,
                                                                    ),
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                );
                                                            }
                                                        }}
                                                    >
                                                        <Trash2 className="h-3.5 w-3.5" />
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                </Card>
            )}

            <Modal
                show={showModal}
                onClose={() => setShowModal(false)}
                title={t('Yeni kullanıcı')}
                description={t(
                    'Kullanıcı oluşturulduğunda e-posta doğrulaması otomatik yapılır.',
                )}
            >
                <form onSubmit={submit} className="space-y-4">
                    <Field
                        label={t('Ad soyad')}
                        htmlFor="user-name"
                        error={errors.name}
                    >
                        <input
                            id="user-name"
                            type="text"
                            value={data.name}
                            onChange={(event) => setData('name', event.target.value)}
                            placeholder={t('Örn. Ayşe Yılmaz')}
                            className="w-full"
                            autoFocus
                        />
                    </Field>

                    <Field
                        label={t('E-posta')}
                        htmlFor="user-email"
                        error={errors.email}
                    >
                        <input
                            id="user-email"
                            type="email"
                            value={data.email}
                            onChange={(event) => setData('email', event.target.value)}
                            placeholder={t('ayse@example.com')}
                            className="w-full"
                        />
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label={t('Parola')}
                            htmlFor="user-password"
                            error={errors.password}
                        >
                            <input
                                id="user-password"
                                type="password"
                                value={data.password}
                                onChange={(event) =>
                                    setData('password', event.target.value)
                                }
                                className="w-full"
                                autoComplete="new-password"
                            />
                        </Field>

                        <Field
                            label={t('Parola (tekrar)')}
                            htmlFor="user-password-confirmation"
                        >
                            <input
                                id="user-password-confirmation"
                                type="password"
                                value={data.password_confirmation}
                                onChange={(event) =>
                                    setData(
                                        'password_confirmation',
                                        event.target.value,
                                    )
                                }
                                className="w-full"
                                autoComplete="new-password"
                            />
                        </Field>
                    </div>

                    <Field label={t('Rol')} htmlFor="user-role" error={errors.role}>
                        <select
                            id="user-role"
                            value={data.role}
                            onChange={(event) => setData('role', event.target.value)}
                            className="w-full"
                        >
                            <option value="admin">{t('Yönetici')}</option>
                            <option value="member">{t('Üye')}</option>
                            <option value="viewer">{t('İzleyici')}</option>
                        </select>
                    </Field>

                    <div className="flex justify-end gap-2 pt-2">
                        <Button
                            type="button"
                            variant="secondary"
                            onClick={() => setShowModal(false)}
                        >
                            {t('Vazgeç')}
                        </Button>
                        <Button type="submit" loading={processing}>
                            {t('Kullanıcı oluştur')}
                        </Button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
