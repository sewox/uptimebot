import LanguageSwitcher from '@/Components/LanguageSwitcher';
import { t } from '@/lib/i18n';
import { Head, useForm } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import type { FormEventHandler } from 'react';

interface UnlockProps {
    statusPage: {
        name: string;
        slug: string;
        accent_color: string;
    };
}

export default function Unlock({ statusPage }: UnlockProps) {
    const { data, setData, post, processing, errors } = useForm({
        password: '',
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();
        post(route('status.unlock.store', statusPage.slug));
    };

    return (
        <div className="flex min-h-screen items-center justify-center bg-slate-50 px-4">
            <Head title={statusPage.name} />

            <div className="w-full max-w-sm">
                <div className="mb-4 flex h-1.5 w-full overflow-hidden rounded-full">
                    <span
                        className="h-full w-full"
                        style={{ backgroundColor: statusPage.accent_color }}
                    />
                </div>

                <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div className="flex items-center gap-3">
                        <span
                            className="flex h-10 w-10 items-center justify-center rounded-xl text-white"
                            style={{ backgroundColor: statusPage.accent_color }}
                        >
                            <Lock className="h-5 w-5" />
                        </span>
                        <div>
                            <h1 className="text-base font-semibold text-slate-900">
                                {statusPage.name}
                            </h1>
                            <p className="text-xs text-slate-500">
                                {t('Parola korumalı sayfa')}
                            </p>
                        </div>
                    </div>

                    <p className="mt-4 text-sm leading-6 text-slate-600">
                        {t('Bu sayfayı görüntülemek için parolayı gir.')}
                    </p>

                    <form onSubmit={submit} className="mt-4 space-y-3">
                        <input
                            type="password"
                            value={data.password}
                            onChange={(event) => setData('password', event.target.value)}
                            placeholder={t('Parola')}
                            className="w-full"
                            autoFocus
                            required
                        />
                        {errors.password && (
                            <p className="text-xs font-medium text-rose-600">
                                {errors.password}
                            </p>
                        )}
                        <button
                            type="submit"
                            disabled={processing}
                            className="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {processing ? t('Gönderiliyor') : t('Sayfayı aç')}
                        </button>
                    </form>
                </div>

                <div className="mt-4 flex justify-center">
                    <LanguageSwitcher />
                </div>
            </div>
        </div>
    );
}
