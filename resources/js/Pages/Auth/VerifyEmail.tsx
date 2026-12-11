import Button from '@/Components/ui/Button';
import GuestLayout from '@/Layouts/GuestLayout';
import { t } from '@/lib/i18n';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEventHandler } from 'react';

export default function VerifyEmail({ status }: { status?: string }) {
    const { post, processing } = useForm({});

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        post(route('verification.send'));
    };

    return (
        <GuestLayout>
            <Head title={t('E-posta doğrulama')} />

            <div className="mb-7">
                <h2 className="text-2xl font-semibold tracking-tight text-slate-900">
                    {t('E-postanı doğrula')}
                </h2>
                <p className="mt-1 text-sm leading-6 text-slate-500">
                    {t(
                        'Sana gönderdiğimiz bağlantıya tıklayarak e-posta adresini doğrulayabilirsin. Bağlantı gelmediyse yeniden gönderebilirsin.',
                    )}
                </p>
            </div>

            {status === 'verification-link-sent' && (
                <div className="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-700">
                    {t('Yeni bir doğrulama bağlantısı gönderildi.')}
                </div>
            )}

            <form onSubmit={submit} className="space-y-4">
                <Button type="submit" className="w-full" loading={processing}>
                    {t('Doğrulama e-postasını yeniden gönder')}
                </Button>
            </form>

            <p className="mt-6 text-center text-xs text-slate-400">
                <Link
                    href={route('logout')}
                    method="post"
                    as="button"
                    className="font-medium text-slate-600 underline-offset-2 hover:text-slate-900 hover:underline"
                >
                    {t('Çıkış yap')}
                </Link>
            </p>
        </GuestLayout>
    );
}
