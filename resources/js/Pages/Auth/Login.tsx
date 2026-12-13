import Button from '@/Components/ui/Button';
import Field from '@/Components/ui/Field';
import GuestLayout from '@/Layouts/GuestLayout';
import { t } from '@/lib/i18n';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEventHandler } from 'react';

export default function Login({
    status,
    canResetPassword,
    oidcEnabled = false,
}: {
    status?: string;
    canResetPassword: boolean;
    oidcEnabled?: boolean;
}) {
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false as boolean,
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <GuestLayout>
            <Head title={t('Giriş')} />

            <div className="mb-7">
                <h2 className="text-2xl font-semibold tracking-tight text-slate-900">
                    {t('Tekrar hoş geldin')}
                </h2>
                <p className="mt-1 text-sm text-slate-500">
                    {t('Devam etmek için hesabına giriş yap.')}
                </p>
            </div>

            {status && (
                <div className="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-700">
                    {status}
                </div>
            )}

            <form onSubmit={submit} className="space-y-4">
                <Field label={t('E-posta')} htmlFor="email" error={errors.email}>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value={data.email}
                        onChange={(event) => setData('email', event.target.value)}
                        className="w-full"
                        autoComplete="username"
                        autoFocus
                        required
                    />
                </Field>

                <Field label={t('Parola')} htmlFor="password" error={errors.password}>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        value={data.password}
                        onChange={(event) => setData('password', event.target.value)}
                        className="w-full"
                        autoComplete="current-password"
                        required
                    />
                </Field>

                <div className="flex items-center justify-between">
                    <label className="flex cursor-pointer items-center gap-2 text-sm text-slate-600">
                        <input
                            type="checkbox"
                            name="remember"
                            checked={data.remember}
                            onChange={(event) =>
                                setData('remember', event.target.checked)
                            }
                            className="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900/20"
                        />
                        {t('Beni hatırla')}
                    </label>

                    {canResetPassword && (
                        <Link
                            href={route('password.request')}
                            className="text-xs font-medium text-slate-500 underline-offset-2 hover:text-slate-900 hover:underline"
                        >
                            {t('Parolanı mı unuttun?')}
                        </Link>
                    )}
                </div>

                <Button type="submit" className="w-full" loading={processing}>
                    {t('Giriş yap')}
                </Button>
            </form>

            {oidcEnabled && (
                <div className="mt-5">
                    <div className="flex items-center gap-3">
                        <span className="h-px flex-1 bg-slate-200" />
                        <span className="text-[11px] font-medium tracking-wide text-slate-400 uppercase">
                            {t('veya')}
                        </span>
                        <span className="h-px flex-1 bg-slate-200" />
                    </div>
                    <a
                        href={route('oidc.redirect')}
                        className="mt-3 flex w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                    >
                        {t('OIDC ile giriş yap')}
                    </a>
                </div>
            )}

            <p className="mt-6 text-center text-xs leading-5 text-slate-400">
                {t(
                    'Hesabın yok mu? Kullanıcılar yönetici tarafından oluşturulur. Erişim için yöneticinden davet iste.',
                )}
            </p>
        </GuestLayout>
    );
}
