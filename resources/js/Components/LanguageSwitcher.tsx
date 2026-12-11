import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { PageProps } from '@/types';
import { router, usePage } from '@inertiajs/react';
import { Languages } from 'lucide-react';
import type { ChangeEvent } from 'react';

const languageLabels: Record<string, string> = {
    en: 'English',
    tr: 'Türkçe',
};

interface LanguageSwitcherProps {
    tone?: 'light' | 'dark';
    className?: string;
}

export default function LanguageSwitcher({
    tone = 'light',
    className,
}: LanguageSwitcherProps) {
    const { locale, availableLocales } = usePage<PageProps>().props;

    const changeLocale = (event: ChangeEvent<HTMLSelectElement>): void => {
        const nextLocale = event.target.value;

        if (nextLocale === locale) {
            return;
        }

        router.post(
            route('locale.update'),
            { locale: nextLocale },
            {
                preserveScroll: true,
                onFinish: () => window.location.reload(),
            },
        );
    };

    return (
        <label
            className={cn(
                'inline-flex items-center gap-2',
                tone === 'dark' ? 'text-slate-300' : 'text-slate-600',
                className,
            )}
        >
            <Languages className="h-4 w-4 shrink-0" aria-hidden />
            <span className="sr-only">{t('Dil')}</span>
            <select
                value={locale}
                onChange={changeLocale}
                aria-label={t('Dil')}
                className={cn(
                    'rounded-lg border px-2 py-1.5 text-xs font-medium transition focus:outline-none focus:ring-2 focus:ring-emerald-500/40',
                    tone === 'dark'
                        ? 'border-white/10 bg-white/5 text-slate-200 hover:bg-white/10'
                        : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300',
                )}
            >
                {availableLocales.map((code) => (
                    <option key={code} value={code}>
                        {languageLabels[code] ?? code.toUpperCase()}
                    </option>
                ))}
            </select>
        </label>
    );
}
