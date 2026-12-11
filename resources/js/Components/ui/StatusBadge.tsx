import { t } from '@/lib/i18n';
import { cn, statusMeta } from '@/lib/utils';
import type { MonitorStatus } from '@/types';

interface StatusBadgeProps {
    status: MonitorStatus;
    active?: boolean;
    maintenance?: boolean;
    className?: string;
    showDot?: boolean;
}

export default function StatusBadge({
    status,
    active = true,
    maintenance = false,
    className,
    showDot = true,
}: StatusBadgeProps) {
    if (!active) {
        return (
            <span
                className={cn(
                    'inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-500',
                    className,
                )}
            >
                {showDot && <span className="h-1.5 w-1.5 rounded-full bg-slate-400" />}
                {t('Duraklatıldı')}
            </span>
        );
    }

    if (maintenance) {
        return (
            <span
                className={cn(
                    'inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700',
                    className,
                )}
            >
                {showDot && <span className="h-1.5 w-1.5 rounded-full bg-amber-500" />}
                {t('Bakımda')}
            </span>
        );
    }

    const meta = statusMeta(status);

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium',
                meta.bg,
                meta.text,
                meta.border,
                className,
            )}
        >
            {showDot && (
                <span className={cn('h-1.5 w-1.5 rounded-full', meta.dot)} />
            )}
            {meta.label}
        </span>
    );
}
