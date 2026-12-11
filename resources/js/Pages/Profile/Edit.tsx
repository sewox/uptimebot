import AppLayout from '@/Layouts/AppLayout';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import Field from '@/Components/ui/Field';
import Modal from '@/Components/ui/Modal';
import PageHeader from '@/Components/ui/PageHeader';
import { t } from '@/lib/i18n';
import type { PageProps } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { AlertTriangle, KeyRound, Trash2, UserRound } from 'lucide-react';
import { useState } from 'react';
import type { FormEventHandler } from 'react';

interface ProfileEditProps {
    mustVerifyEmail: boolean;
    status?: string;
}

export default function ProfileEdit({ status }: ProfileEditProps) {
    const page = usePage<PageProps>();
    const user = page.props.auth.user;
    const [showDeleteModal, setShowDeleteModal] = useState(false);

    const profile = useForm({
        name: user?.name ?? '',
        email: user?.email ?? '',
    });

    const password = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const deletion = useForm({
        password: '',
    });

    const submitProfile: FormEventHandler = (event) => {
        event.preventDefault();
        profile.patch(route('profile.update'), { preserveScroll: true });
    };

    const submitPassword: FormEventHandler = (event) => {
        event.preventDefault();
        password.put(route('password.update'), {
            preserveScroll: true,
            onSuccess: () => password.reset(),
            onError: () => password.reset('password', 'password_confirmation'),
        });
    };

    const submitDeletion: FormEventHandler = (event) => {
        event.preventDefault();
        deletion.delete(route('profile.destroy'), {
            preserveScroll: true,
            onSuccess: () => setShowDeleteModal(false),
            onFinish: () => deletion.reset(),
        });
    };

    return (
        <AppLayout>
            <Head title={t('Profil')} />

            <PageHeader
                title={t('Profil')}
                description={t('Hesap bilgilerini ve parolanı yönet.')}
            />

            <div className="max-w-3xl space-y-5">
                <Card>
                    <div className="flex items-center gap-2">
                        <UserRound className="h-4 w-4 text-slate-400" />
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('Hesap bilgileri')}
                        </h2>
                    </div>

                    {status === 'verification-link-sent' && (
                        <div className="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700">
                            {t(
                                'Yeni doğrulama bağlantısı e-posta adresine gönderildi.',
                            )}
                        </div>
                    )}

                    <form onSubmit={submitProfile} className="mt-4 space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label={t('Ad soyad')}
                                htmlFor="name"
                                error={profile.errors.name}
                            >
                                <input
                                    id="name"
                                    type="text"
                                    value={profile.data.name}
                                    onChange={(event) =>
                                        profile.setData('name', event.target.value)
                                    }
                                    className="w-full"
                                    autoComplete="name"
                                    required
                                />
                            </Field>

                            <Field
                                label={t('E-posta')}
                                htmlFor="email"
                                error={profile.errors.email}
                            >
                                <input
                                    id="email"
                                    type="email"
                                    value={profile.data.email}
                                    onChange={(event) =>
                                        profile.setData('email', event.target.value)
                                    }
                                    className="w-full"
                                    autoComplete="username"
                                    required
                                />
                            </Field>
                        </div>

                        <div className="flex items-center gap-3">
                            <Button type="submit" loading={profile.processing}>
                                {t('Bilgileri kaydet')}
                            </Button>
                            {profile.recentlySuccessful && (
                                <span className="text-xs font-medium text-emerald-600">
                                    {t('Kaydedildi.')}
                                </span>
                            )}
                        </div>
                    </form>
                </Card>

                <Card>
                    <div className="flex items-center gap-2">
                        <KeyRound className="h-4 w-4 text-slate-400" />
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('Parola değiştir')}
                        </h2>
                    </div>

                    <form onSubmit={submitPassword} className="mt-4 space-y-4">
                        <Field
                            label={t('Mevcut parola')}
                            htmlFor="current_password"
                            error={password.errors.current_password}
                        >
                            <input
                                id="current_password"
                                type="password"
                                value={password.data.current_password}
                                onChange={(event) =>
                                    password.setData(
                                        'current_password',
                                        event.target.value,
                                    )
                                }
                                className="w-full"
                                autoComplete="current-password"
                                required
                            />
                        </Field>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label={t('Yeni parola')}
                                htmlFor="new_password"
                                error={password.errors.password}
                            >
                                <input
                                    id="new_password"
                                    type="password"
                                    value={password.data.password}
                                    onChange={(event) =>
                                        password.setData('password', event.target.value)
                                    }
                                    className="w-full"
                                    autoComplete="new-password"
                                    required
                                />
                            </Field>

                            <Field
                                label={t('Yeni parola (tekrar)')}
                                htmlFor="password_confirmation"
                                error={password.errors.password_confirmation}
                            >
                                <input
                                    id="password_confirmation"
                                    type="password"
                                    value={password.data.password_confirmation}
                                    onChange={(event) =>
                                        password.setData(
                                            'password_confirmation',
                                            event.target.value,
                                        )
                                    }
                                    className="w-full"
                                    autoComplete="new-password"
                                    required
                                />
                            </Field>
                        </div>

                        <div className="flex items-center gap-3">
                            <Button type="submit" loading={password.processing}>
                                {t('Parolayı güncelle')}
                            </Button>
                            {password.recentlySuccessful && (
                                <span className="text-xs font-medium text-emerald-600">
                                    {t('Parola güncellendi.')}
                                </span>
                            )}
                        </div>
                    </form>
                </Card>

                <Card className="border-rose-200">
                    <div className="flex items-center gap-2">
                        <AlertTriangle className="h-4 w-4 text-rose-500" />
                        <h2 className="text-sm font-semibold text-rose-900">
                            {t('Hesabı sil')}
                        </h2>
                    </div>
                    <p className="mt-2 text-xs leading-5 text-slate-500">
                        {t(
                            'Hesabın silindiğinde bu kullanıcıya ait oturum kapanır. Monitörler ve projeler paylaşımlı olduğu için silinmez; bu işlem geri alınamaz.',
                        )}
                    </p>
                    <Button
                        variant="danger"
                        size="sm"
                        className="mt-4"
                        onClick={() => setShowDeleteModal(true)}
                    >
                        <Trash2 className="h-3.5 w-3.5" />
                        {t('Hesabımı sil')}
                    </Button>
                </Card>
            </div>

            <Modal
                show={showDeleteModal}
                onClose={() => {
                    setShowDeleteModal(false);
                    deletion.reset();
                    deletion.clearErrors();
                }}
                title={t('Hesabı sil')}
                description={t(
                    'Bu işlem geri alınamaz. Onaylamak için parolanı gir.',
                )}
                maxWidth="sm"
            >
                <form onSubmit={submitDeletion} className="space-y-4">
                    <Field
                        label={t('Parola')}
                        htmlFor="delete_password"
                        error={deletion.errors.password}
                    >
                        <input
                            id="delete_password"
                            type="password"
                            value={deletion.data.password}
                            onChange={(event) =>
                                deletion.setData('password', event.target.value)
                            }
                            className="w-full"
                            autoComplete="current-password"
                            autoFocus
                        />
                    </Field>

                    <div className="flex justify-end gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            onClick={() => setShowDeleteModal(false)}
                        >
                            {t('Vazgeç')}
                        </Button>
                        <Button
                            type="submit"
                            variant="danger"
                            loading={deletion.processing}
                        >
                            {t('Hesabı sil')}
                        </Button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
