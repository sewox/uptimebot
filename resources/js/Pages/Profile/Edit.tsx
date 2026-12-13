import AppLayout from '@/Layouts/AppLayout';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import Field from '@/Components/ui/Field';
import Modal from '@/Components/ui/Modal';
import PageHeader from '@/Components/ui/PageHeader';
import { t } from '@/lib/i18n';
import type { PageProps } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { AlertTriangle, BellRing, KeyRound, ShieldCheck, Trash2, UserRound } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEventHandler } from 'react';

interface ProfileEditProps {
    mustVerifyEmail: boolean;
    status?: string;
    vapidPublicKey?: string | null;
}

function urlBase64ToUint8Array(base64String: string): Uint8Array<ArrayBuffer> {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);

    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }

    return outputArray;
}

function xsrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

export default function ProfileEdit({ status, vapidPublicKey }: ProfileEditProps) {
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

    const twoFactorEnabled = Boolean(user?.two_factor_confirmed_at);
    const pendingSecret = page.props.twoFactorSecret ?? null;
    const recoveryCodes = page.props.twoFactorRecoveryCodes ?? null;

    const confirmTwoFactor = useForm({ code: '' });
    const disableTwoFactor = useForm({ password: '' });

    const submitConfirmTwoFactor: FormEventHandler = (event) => {
        event.preventDefault();
        confirmTwoFactor.post(route('profile.two-factor.confirm'), {
            preserveScroll: true,
            onSuccess: () => confirmTwoFactor.reset('code'),
        });
    };

    const submitDisableTwoFactor: FormEventHandler = (event) => {
        event.preventDefault();
        disableTwoFactor.post(route('profile.two-factor.disable'), {
            preserveScroll: true,
            onSuccess: () => disableTwoFactor.reset('password'),
        });
    };

    const [pushState, setPushState] = useState<'unknown' | 'enabled' | 'disabled' | 'unsupported'>('unknown');
    const [pushBusy, setPushBusy] = useState(false);

    useEffect(() => {
        if (!vapidPublicKey || !('serviceWorker' in navigator) || !('PushManager' in window)) {
            setPushState('unsupported');
            return;
        }

        navigator.serviceWorker.ready
            .then((registration) => registration.pushManager.getSubscription())
            .then((subscription) => setPushState(subscription ? 'enabled' : 'disabled'))
            .catch(() => setPushState('disabled'));
    }, [vapidPublicKey]);

    const enablePush = async (): Promise<void> => {
        if (!vapidPublicKey) {
            return;
        }

        setPushBusy(true);

        try {
            const permission = await Notification.requestPermission();

            if (permission !== 'granted') {
                setPushState('disabled');
                return;
            }

            const registration = await navigator.serviceWorker.register('/sw.js');
            const subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(vapidPublicKey),
            });

            await fetch(route('profile.push.store'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': xsrfToken(),
                },
                body: JSON.stringify(subscription.toJSON()),
            });

            setPushState('enabled');
        } catch {
            setPushState('disabled');
        } finally {
            setPushBusy(false);
        }
    };

    const disablePush = async (): Promise<void> => {
        setPushBusy(true);

        try {
            const registration = await navigator.serviceWorker.ready;
            const subscription = await registration.pushManager.getSubscription();

            if (subscription) {
                await fetch(route('profile.push.destroy'), {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-XSRF-TOKEN': xsrfToken(),
                    },
                    body: JSON.stringify({ endpoint: subscription.endpoint }),
                });
                await subscription.unsubscribe();
            }

            setPushState('disabled');
        } catch {
            setPushState('disabled');
        } finally {
            setPushBusy(false);
        }
    };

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

                <Card>
                    <div className="flex items-center gap-2">
                        <ShieldCheck className="h-4 w-4 text-slate-400" />
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('İki faktörlü doğrulama')}
                        </h2>
                        <span
                            className={`rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                                twoFactorEnabled
                                    ? 'bg-emerald-50 text-emerald-700'
                                    : 'bg-slate-100 text-slate-600'
                            }`}
                        >
                            {twoFactorEnabled ? t('Etkin') : t('Kapalı')}
                        </span>
                    </div>

                    {recoveryCodes && (
                        <div className="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3">
                            <p className="text-xs font-semibold text-amber-900">
                                {t('Kurtarma kodları (bir kez gösteriliyor)')}
                            </p>
                            <p className="mt-1 text-[11px] leading-5 text-amber-800">
                                {t('Bu kodları güvenli bir yerde sakla. Her biri bir kez kullanılabilir.')}
                            </p>
                            <div className="mt-2 grid grid-cols-2 gap-1 font-mono text-xs text-amber-900">
                                {recoveryCodes.map((code) => (
                                    <span key={code}>{code}</span>
                                ))}
                            </div>
                        </div>
                    )}

                    {!twoFactorEnabled && !pendingSecret && (
                        <div className="mt-4">
                            <p className="text-xs leading-5 text-slate-500">
                                {t('Giriş yaparken parola dışında doğrulayıcı uygulama kodu da istenir.')}
                            </p>
                            <Button
                                size="sm"
                                className="mt-3"
                                onClick={() =>
                                    router.post(route('profile.two-factor.store'), {}, { preserveScroll: true })
                                }
                            >
                                {t('İki faktörlü doğrulamayı etkinleştir')}
                            </Button>
                        </div>
                    )}

                    {!twoFactorEnabled && pendingSecret && (
                        <div className="mt-4 space-y-3">
                            <p className="text-xs leading-5 text-slate-500">
                                {t('Doğrulayıcı uygulamanla şu gizli anahtarı ekle veya aşağıdaki bağlantıyı aç:')}
                            </p>
                            <code className="block break-all rounded-lg bg-slate-50 px-3 py-2 font-mono text-xs text-slate-700">
                                {pendingSecret}
                            </code>
                            <a
                                href={`otpauth://totp/${encodeURIComponent(page.props.appName)}:${encodeURIComponent(user?.email ?? '')}?secret=${pendingSecret}&issuer=${encodeURIComponent(page.props.appName)}`}
                                className="inline-block text-xs font-medium text-slate-700 underline hover:text-slate-900"
                            >
                                {t('Doğrulayıcı uygulamayla aç')}
                            </a>
                            <form onSubmit={submitConfirmTwoFactor} className="flex items-end gap-2">
                                <Field label={t('Doğrulama kodu')} htmlFor="two_factor_code" error={confirmTwoFactor.errors.code}>
                                    <input
                                        id="two_factor_code"
                                        type="text"
                                        inputMode="numeric"
                                        autoComplete="one-time-code"
                                        value={confirmTwoFactor.data.code}
                                        onChange={(event) =>
                                            confirmTwoFactor.setData('code', event.target.value)
                                        }
                                        className="w-full font-mono"
                                        required
                                    />
                                </Field>
                                <Button type="submit" size="sm" loading={confirmTwoFactor.processing}>
                                    {t('Doğrula ve etkinleştir')}
                                </Button>
                            </form>
                        </div>
                    )}

                    {twoFactorEnabled && (
                        <form onSubmit={submitDisableTwoFactor} className="mt-4 space-y-3">
                            <p className="text-xs leading-5 text-slate-500">
                                {t('Kapatmak için mevcut parolanı gir.')}
                            </p>
                            <Field
                                label={t('Parola')}
                                htmlFor="two_factor_disable_password"
                                error={disableTwoFactor.errors.password}
                            >
                                <input
                                    id="two_factor_disable_password"
                                    type="password"
                                    value={disableTwoFactor.data.password}
                                    onChange={(event) =>
                                        disableTwoFactor.setData('password', event.target.value)
                                    }
                                    className="w-full"
                                    autoComplete="current-password"
                                />
                            </Field>
                            <Button variant="danger" size="sm" type="submit" loading={disableTwoFactor.processing}>
                                {t('İki faktörlü doğrulamayı kapat')}
                            </Button>
                        </form>
                    )}
                </Card>

                <Card>
                    <div className="flex items-center gap-2">
                        <BellRing className="h-4 w-4 text-slate-400" />
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('Tarayıcı bildirimleri')}
                        </h2>
                        <span
                            className={`rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                                pushState === 'enabled'
                                    ? 'bg-emerald-50 text-emerald-700'
                                    : 'bg-slate-100 text-slate-600'
                            }`}
                        >
                            {pushState === 'enabled' ? t('Etkin') : t('Kapalı')}
                        </span>
                    </div>

                    {!vapidPublicKey ? (
                        <p className="mt-3 text-xs leading-5 text-slate-500">
                            {t('Sunucuda Web Push yapılandırılmadı (VAPID anahtarları eksik).')}
                        </p>
                    ) : (
                        <div className="mt-3">
                            <p className="text-xs leading-5 text-slate-500">
                                {t('Kesinti açıldığında, çözüldüğünde ve hatırlatmalarda bu cihaza anlık bildirim gönderilir.')}
                            </p>
                            {pushState === 'unsupported' ? (
                                <p className="mt-2 text-xs text-slate-400">
                                    {t('Tarayıcınız Web Push desteklemiyor.')}
                                </p>
                            ) : pushState === 'enabled' ? (
                                <Button
                                    variant="secondary"
                                    size="sm"
                                    className="mt-3"
                                    loading={pushBusy}
                                    onClick={() => void disablePush()}
                                >
                                    {t('Bildirimleri kapat')}
                                </Button>
                            ) : (
                                <Button
                                    size="sm"
                                    className="mt-3"
                                    loading={pushBusy}
                                    disabled={pushState === 'unknown'}
                                    onClick={() => void enablePush()}
                                >
                                    {t('Bildirimleri aç')}
                                </Button>
                            )}
                        </div>
                    )}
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
