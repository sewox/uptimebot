import { cn, formatShortDate, formatUptime, uptimeColor } from '@/lib/utils';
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

                    return (
                        <div
                            key={day.date}
                            title={`${formatShortDate(day.date)} · ${
                                day.uptime === null
                                    ? 'veri yok'
                                    : formatUptime(day.uptime)
                            }`}
                            className={cn(
                                'min-w-[2px] flex-1 rounded-[2px] transition hover:opacity-80',
                                color,
                                barClassName,
                            )}
                        />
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
