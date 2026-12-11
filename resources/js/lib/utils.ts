import { intlLocale, t } from '@/lib/i18n';
import type { MonitorStatus } from '@/types';

export function cn(
    ...classes: Array<string | false | null | undefined>
): string {
    return classes.filter(Boolean).join(' ');
}

const dateTimeFormatter = new Intl.DateTimeFormat(intlLocale, {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

const timeFormatter = new Intl.DateTimeFormat(intlLocale, {
    hour: '2-digit',
    minute: '2-digit',
});

const shortDateFormatter = new Intl.DateTimeFormat(intlLocale, {
    day: '2-digit',
    month: 'short',
});

export function formatDateTime(value?: string | null): string {
    if (!value) {
        return '—';
    }

    return dateTimeFormatter.format(new Date(value));
}

export function formatTime(value?: string | null): string {
    if (!value) {
        return '—';
    }

    return timeFormatter.format(new Date(value));
}

export function formatShortDate(value: string): string {
    return shortDateFormatter.format(new Date(`${value}T12:00:00`));
}

export function timeAgo(value?: string | null): string {
    if (!value) {
        return '—';
    }

    const seconds = Math.round((new Date(value).getTime() - Date.now()) / 1000);
    const formatter = new Intl.RelativeTimeFormat(intlLocale, {
        numeric: 'auto',
    });

    if (Math.abs(seconds) < 60) {
        return formatter.format(seconds, 'second');
    }

    const minutes = Math.round(seconds / 60);

    if (Math.abs(minutes) < 60) {
        return formatter.format(minutes, 'minute');
    }

    const hours = Math.round(minutes / 60);

    if (Math.abs(hours) < 24) {
        return formatter.format(hours, 'hour');
    }

    const days = Math.round(hours / 24);

    return formatter.format(days, 'day');
}

export function formatDuration(seconds?: number | null): string {
    if (seconds === null || seconds === undefined) {
        return '—';
    }

    if (seconds < 60) {
        return t(':value sn', { value: seconds });
    }

    const minutes = Math.floor(seconds / 60);

    if (minutes < 60) {
        return t(':value dk', { value: minutes });
    }

    const hours = Math.floor(minutes / 60);

    if (hours < 24) {
        return t(':hours sa :minutes dk', {
            hours,
            minutes: minutes % 60,
        });
    }

    return t(':days gün :hours sa', {
        days: Math.floor(hours / 24),
        hours: hours % 24,
    });
}

export function formatUptime(value?: number | null): string {
    if (value === null || value === undefined) {
        return '—';
    }

    return `${value.toFixed(2)}%`;
}

export function formatInterval(seconds: number): string {
    if (seconds < 60) {
        return t(':value sn', { value: seconds });
    }

    const minutes = Math.round(seconds / 60);

    return minutes < 60
        ? t(':value dk', { value: minutes })
        : t(':value sa', { value: Math.round(minutes / 60) });
}

export function statusMeta(status: MonitorStatus): {
    label: string;
    text: string;
    bg: string;
    dot: string;
    border: string;
} {
    switch (status) {
        case 'up':
            return {
                label: t('Çalışıyor'),
                text: 'text-emerald-700',
                bg: 'bg-emerald-50',
                dot: 'bg-emerald-500',
                border: 'border-emerald-200',
            };
        case 'down':
            return {
                label: t('Kesinti'),
                text: 'text-rose-700',
                bg: 'bg-rose-50',
                dot: 'bg-rose-500',
                border: 'border-rose-200',
            };
        default:
            return {
                label: t('Bekliyor'),
                text: 'text-amber-700',
                bg: 'bg-amber-50',
                dot: 'bg-amber-500',
                border: 'border-amber-200',
            };
    }
}

export function uptimeColor(value: number | null): string {
    if (value === null) {
        return 'bg-slate-200';
    }

    if (value >= 99.5) {
        return 'bg-emerald-500';
    }

    if (value >= 95) {
        return 'bg-amber-400';
    }

    return 'bg-rose-500';
}

export function intervalOptions(): Array<{ value: number; label: string }> {
    return [
        { value: 60, label: t('Her 1 dakika') },
        { value: 120, label: t('Her 2 dakika') },
        { value: 300, label: t('Her 5 dakika') },
        { value: 600, label: t('Her 10 dakika') },
        { value: 900, label: t('Her 15 dakika') },
        { value: 1800, label: t('Her 30 dakika') },
        { value: 3600, label: t('Her 1 saat') },
    ];
}
