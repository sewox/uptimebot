import Button from '@/Components/ui/Button';
import Field from '@/Components/ui/Field';
import GuestLayout from '@/Layouts/GuestLayout';
import { t } from '@/lib/i18n';
import { Head, useForm } from '@inertiajs/react';
import type { FormEventHandler } from 'react';

export default function ConfirmPassword() {
    const { data, setData, post, processing, errors, reset } = useForm({
        password: '',
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        post(route('password.confirm'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <GuestLayout>
            <Head title={t('Parola doğrulama')} />

            <div className="mb-7">
                <h2 className="text-2xl font-semibold tracking-tight text-slate-900">
                    {t('Parolanı doğrula')}
                </h2>
                <p className="mt-1 text-sm leading-6 text-slate-500">
                    {t(
                        'Burası güvenli bir alan. Devam etmek için parolanı tekrar gir.',
                    )}
                </p>
            </div>

            <form onSubmit={submit} className="space-y-4">
                <Field label={t('Parola')} htmlFor="password" error={errors.password}>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        value={data.password}
                        onChange={(event) => setData('password', event.target.value)}
                        className="w-full"
                        autoComplete="current-password"
                        autoFocus
                        required
                    />
                </Field>

                <Button type="submit" className="w-full" loading={processing}>
                    {t('Doğrula')}
                </Button>
            </form>
        </GuestLayout>
    );
}
