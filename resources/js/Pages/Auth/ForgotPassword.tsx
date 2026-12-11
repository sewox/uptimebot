import Button from '@/Components/ui/Button';
import Field from '@/Components/ui/Field';
import GuestLayout from '@/Layouts/GuestLayout';
import { t } from '@/lib/i18n';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEventHandler } from 'react';

export default function ForgotPassword({ status }: { status?: string }) {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        post(route('password.email'));
    };

    return (
        <GuestLayout>
            <Head title={t('Parola sıfırlama')} />

            <div className="mb-7">
                <h2 className="text-2xl font-semibold tracking-tight text-slate-900">
                    {t('Parolanı sıfırla')}
                </h2>
                <p className="mt-1 text-sm text-slate-500">
                    {t('E-posta adresini gir, sana bir sıfırlama bağlantısı gönderelim.')}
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

                <Button type="submit" className="w-full" loading={processing}>
                    {t('Sıfırlama bağlantısı gönder')}
                </Button>
            </form>

            <p className="mt-6 text-center text-xs text-slate-400">
                <Link
                    href={route('login')}
                    className="font-medium text-slate-600 underline-offset-2 hover:text-slate-900 hover:underline"
                >
                    {t('Girişe dön')}
                </Link>
            </p>
        </GuestLayout>
    );
}
