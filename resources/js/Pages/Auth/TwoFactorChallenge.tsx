import { t } from '@/lib/i18n';
import { Head, useForm } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import type { FormEventHandler } from 'react';

export default function TwoFactorChallenge() {
    const { data, setData, post, processing, errors } = useForm({
        code: '',
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();
        post(route('two-factor.verify'));
    };

    return (
        <div className="flex min-h-screen items-center justify-center bg-slate-50 px-4">
            <Head title={t('İki faktörlü doğrulama')} />

            <div className="w-full max-w-sm rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div className="flex items-center gap-3">
                    <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-900 text-white">
                        <ShieldCheck className="h-5 w-5" />
                    </span>
                    <div>
                        <h1 className="text-base font-semibold text-slate-900">
                            {t('İki faktörlü doğrulama')}
                        </h1>
                        <p className="text-xs text-slate-500">
                            {t('Doğrulayıcı uygulamandaki 6 haneli kodu gir.')}
                        </p>
                    </div>
                </div>

                <form onSubmit={submit} className="mt-5 space-y-3">
                    <input
                        type="text"
                        inputMode="numeric"
                        autoComplete="one-time-code"
                        value={data.code}
                        onChange={(event) => setData('code', event.target.value)}
                        placeholder="123456"
                        className="w-full text-center font-mono text-lg tracking-widest"
                        autoFocus
                        required
                    />
                    {errors.code && (
                        <p className="text-xs font-medium text-rose-600">{errors.code}</p>
                    )}
                    <button
                        type="submit"
                        disabled={processing}
                        className="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {processing ? t('Gönderiliyor') : t('Doğrula')}
                    </button>
                    <p className="text-center text-[11px] leading-5 text-slate-400">
                        {t('Kod yerine bir kurtarma kodu da kullanabilirsin.')}
                    </p>
                </form>
            </div>
        </div>
    );
}
