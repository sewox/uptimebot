import { t } from '@/lib/i18n';
import { cn, formatDuration, formatShortDate, formatUptime, uptimeColor } from '@/lib/utils';
import type { DailyStat } from '@/types';

interface UptimeBarProps {
    days: DailyStat[];
    className?: string;
    barClassName?: string;
    muted?: boolean;
    showLabels?: boolean;
}

export default function UptimeBar({
    days,
    className,
    barClassName,
    muted = false,
    showLabels = false,
}: UptimeBarProps) {
    return (
        <div className={className}>
            <div className="flex h-8 w-full items-stretch gap-[2px]">
                {days.map((day) => {
                    const color = muted ? 'bg-slate-200' : uptimeColor(day.uptime);
                    const downtime = day.downtime_seconds ?? 0;

                    return (
                        <div
                            key={day.date}
                            tabIndex={0}
                            className="group/bar relative min-w-[2px] flex-1"
                        >
                            <div
                                className={cn(
                                    'h-full w-full rounded-[2px] transition group-hover/bar:opacity-80 group-focus-within/bar:opacity-80',
                                    color,
                                    barClassName,
                                )}
                            />
                            <span className="pointer-events-none absolute bottom-full left-1/2 z-20 mb-1.5 hidden -translate-x-1/2 rounded-md bg-slate-900 px-2 py-1 text-center text-[10px] leading-4 whitespace-nowrap text-white shadow-lg group-hover/bar:block group-focus-within/bar:block">
                                <span className="font-semibold">{formatShortDate(day.date)}</span>
                                {' · '}
                                {day.uptime === null ? t('Veri yok') : formatUptime(day.uptime)}
                                {' · '}
                                {downtime > 0
                                    ? t(':duration kesinti', { duration: formatDuration(downtime) })
                                    : t('Kesinti yok')}
                            </span>
                        </div>
                    );
                })}
            </div>
            {showLabels && days.length > 0 && (
                <div className="mt-1.5 flex justify-between text-[10px] text-slate-400">
                    <span>{formatShortDate(days[0].date)}</span>
                    <span>{formatShortDate(days[days.length - 1].date)}</span>
                </div>
            )}
        </div>
    );
}
