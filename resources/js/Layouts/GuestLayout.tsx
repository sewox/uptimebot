import LanguageSwitcher from '@/Components/LanguageSwitcher';
import { t } from '@/lib/i18n';
import { Activity, BellRing, Globe2, ShieldCheck } from 'lucide-react';
import type { PropsWithChildren } from 'react';

const features = [
    {
        icon: Activity,
        title: t('HTTP, anahtar kelime ve port'),
        description: t(
            'Sitelerini, API’lerini ve TCP portlarını düzenli aralıklarla kontrol et.',
        ),
    },
    {
        icon: BellRing,
        title: t('Anında bildirim'),
        description: t(
            'Kesinti başladığında e-posta, Telegram veya webhook ile haberdar ol.',
        ),
    },
    {
        icon: Globe2,
        title: t('Markalı durum sayfaları'),
        description: t(
            'Müşterilerine herkese açık, kendi renginle bir durum sayfası sun.',
        ),
    },
];

export default function GuestLayout({ children }: PropsWithChildren) {
    return (
        <div className="grid min-h-screen lg:grid-cols-2">
            <div className="relative hidden flex-col justify-between overflow-hidden bg-slate-950 p-12 text-white lg:flex">
                <div
                    className="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-emerald-500/20 blur-3xl"
                    aria-hidden
                />
                <div
                    className="pointer-events-none absolute -bottom-32 -left-20 h-96 w-96 rounded-full bg-sky-500/10 blur-3xl"
                    aria-hidden
                />

                <div className="relative flex items-center gap-3">
                    <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-400 ring-1 ring-emerald-500/30">
                        <Activity className="h-5 w-5" />
                    </div>
                    <div>
                        <div className="text-base font-semibold tracking-tight">
                            UptimeBot
                        </div>
                        <div className="text-[10px] uppercase tracking-widest text-slate-500">
                            Self-hosted uptime monitoring
                        </div>
                    </div>
                </div>

                <div className="relative max-w-md">
                    <h1 className="text-3xl font-semibold leading-tight tracking-tight">
                        {t('Servisleriniz çevrimiçi mi?')}
                    </h1>
                    <p className="mt-3 text-sm leading-6 text-slate-400">
                        {t(
                            'UptimeBot; projelerini, monitörlerini ve kesinti geçmişini tek yerden yönetmen için tasarlandı. Kendi sunucunda çalışır, verilerin sende kalır.',
                        )}
                    </p>

                    <div className="mt-8 space-y-5">
                        {features.map((feature) => {
                            const Icon = feature.icon;

                            return (
                                <div key={feature.title} className="flex gap-3">
                                    <span className="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/5 text-emerald-400 ring-1 ring-white/10">
                                        <Icon className="h-4 w-4" />
                                    </span>
                                    <div>
                                        <div className="text-sm font-medium text-white">
                                            {feature.title}
                                        </div>
                                        <div className="mt-0.5 text-xs leading-5 text-slate-400">
                                            {feature.description}
                                        </div>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>

                <div className="relative flex items-center gap-2 text-[11px] text-slate-500">
                    <ShieldCheck className="h-3.5 w-3.5" />
                    {t('Self-hosted · Verileriniz sizde kalır')}
                </div>
            </div>

            <div className="flex items-center justify-center bg-slate-50 px-5 py-10 sm:px-8">
                <div className="w-full max-w-sm">
                    <div className="mb-6 flex justify-end">
                        <LanguageSwitcher />
                    </div>

                    <div className="mb-8 flex items-center gap-3 lg:hidden">
                        <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-900 text-emerald-400">
                            <Activity className="h-5 w-5" />
                        </div>
                        <div>
                            <div className="text-base font-semibold text-slate-900">
                                UptimeBot
                            </div>
                            <div className="text-[10px] uppercase tracking-widest text-slate-400">
                                Self-hosted
                            </div>
                        </div>
                    </div>

                    {children}
                </div>
            </div>
        </div>
    );
}
