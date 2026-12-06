import Button from '@/Components/ui/Button';
import Field from '@/Components/ui/Field';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, useForm } from '@inertiajs/react';
import type { FormEventHandler } from 'react';

export default function ResetPassword({
    token,
    email,
}: {
    token: string;
    email: string;
}) {
    const { data, setData, post, processing, errors, reset } = useForm({
        token,
        email,
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        post(route('password.store'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <GuestLayout>
            <Head title="Yeni parola" />

            <div className="mb-7">
                <h2 className="text-2xl font-semibold tracking-tight text-slate-900">
                    Yeni parola belirle
                </h2>
                <p className="mt-1 text-sm text-slate-500">
                    Hesabın için güçlü bir parola seç.
                </p>
            </div>

            <form onSubmit={submit} className="space-y-4">
                <Field label="E-posta" htmlFor="email" error={errors.email}>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value={data.email}
                        onChange={(event) => setData('email', event.target.value)}
                        className="w-full"
                        autoComplete="username"
                        required
                    />
                </Field>

                <Field label="Yeni parola" htmlFor="password" error={errors.password}>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        value={data.password}
                        onChange={(event) => setData('password', event.target.value)}
                        className="w-full"
                        autoComplete="new-password"
                        autoFocus
                        required
                    />
                </Field>

                <Field
                    label="Yeni parola (tekrar)"
                    htmlFor="password_confirmation"
                    error={errors.password_confirmation}
                >
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        value={data.password_confirmation}
                        onChange={(event) =>
                            setData('password_confirmation', event.target.value)
                        }
                        className="w-full"
                        autoComplete="new-password"
                        required
                    />
                </Field>

                <Button type="submit" className="w-full" loading={processing}>
                    Parolayı güncelle
                </Button>
            </form>
        </GuestLayout>
    );
}
