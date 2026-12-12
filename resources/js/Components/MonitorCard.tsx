import { t } from '@/lib/i18n';
import { cn, formatInterval, formatUptime, timeAgo } from '@/lib/utils';
import type { Monitor } from '@/types';
import { Link } from '@inertiajs/react';
import { Check, ChevronRight, Clock3, Gauge } from 'lucide-react';
import StatusBadge from './ui/StatusBadge';
import UptimeBar from './UptimeBar';

interface MonitorCardProps {
    monitor: Monitor;
    compact?: boolean;
    selectable?: boolean;
    selected?: boolean;
    onToggleSelect?: (id: number) => void;
}

export default function MonitorCard({
    monitor,
    compact = false,
    selectable = false,
    selected = false,
    onToggleSelect,
}: MonitorCardProps) {
    return (
        <Link
            href={route('monitors.show', monitor.id)}
            className={cn(
                'group block rounded-2xl border bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md',
                monitor.status === 'down' && monitor.is_active && !monitor.in_maintenance
                    ? 'border-rose-200'
                    : monitor.in_maintenance
                      ? 'border-amber-200'
                      : 'border-slate-200',
            )}
        >
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <div className="flex items-center gap-2">
                        <span
                            className={cn(
                                'h-2 w-2 shrink-0 rounded-full',
                                !monitor.is_active
                                    ? 'bg-slate-300'
                                    : monitor.in_maintenance
                                      ? 'bg-amber-500'
                                      : monitor.status === 'up'
                                        ? 'bg-emerald-500'
                                        : monitor.status === 'down'
                                          ? 'animate-pulse bg-rose-500'
                                          : 'bg-amber-400',
                            )}
                        />
                        <h3 className="truncate text-sm font-semibold text-slate-900">
                            {monitor.name}
                        </h3>
                    </div>
                    <p className="mt-1 truncate text-xs text-slate-500">
                        {monitor.display_target}
                    </p>
                </div>
                <span className="flex shrink-0 items-center gap-1.5">
                    {selectable && (
                        <span
                            role="checkbox"
                            aria-checked={selected}
                            aria-label={monitor.name}
                            tabIndex={0}
                            onClick={(event) => {
                                event.preventDefault();
                                event.stopPropagation();
                                onToggleSelect?.(monitor.id);
                            }}
                            onKeyDown={(event) => {
                                if (event.key === 'Enter' || event.key === ' ') {
                                    event.preventDefault();
                                    event.stopPropagation();
                                    onToggleSelect?.(monitor.id);
                                }
                            }}
                            className={cn(
                                'flex h-5 w-5 items-center justify-center rounded border transition',
                                selected
                                    ? 'border-slate-900 bg-slate-900 text-white'
                                    : 'border-slate-300 bg-white text-transparent hover:border-slate-400',
                            )}
                        >
                            <Check className="h-3.5 w-3.5" />
                        </span>
                    )}
                    <ChevronRight className="h-4 w-4 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-slate-500" />
                </span>
            </div>

            <div className="mt-3 flex flex-wrap items-center gap-2">
                <StatusBadge
                    status={monitor.status}
                    active={monitor.is_active}
                    maintenance={monitor.in_maintenance}
                />
                {monitor.project && (
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-slate-50 px-2 py-1 text-[11px] font-medium text-slate-600">
                        <span
                            className="h-1.5 w-1.5 rounded-full"
                            style={{ backgroundColor: monitor.project.color }}
                        />
                        {monitor.project.name}
                    </span>
                )}
                {monitor.tags?.slice(0, 3).map((tag) => (
                    <span
                        key={tag.id}
                        className="inline-flex items-center rounded-full bg-slate-100 px-2 py-1 text-[11px] font-medium text-slate-600"
                    >
                        #{tag.name}
                    </span>
                ))}
                {monitor.tags && monitor.tags.length > 3 && (
                    <span className="inline-flex items-center rounded-full bg-slate-100 px-2 py-1 text-[11px] font-medium text-slate-500">
                        +{monitor.tags.length - 3}
                    </span>
                )}
                {monitor.is_active && monitor.interval_seconds && (
                    <span className="inline-flex items-center gap-1 text-[11px] text-slate-400">
                        <Clock3 className="h-3 w-3" />
                        {formatInterval(monitor.interval_seconds)}
                    </span>
                )}
            </div>

            {!compact && (
                <div className="mt-4">
                    <UptimeBar days={monitor.daily} muted={!monitor.is_active} />
                </div>
            )}

            <div className="mt-3 flex items-end justify-between gap-3">
                <div>
                    <div className="text-[10px] uppercase tracking-wide text-slate-400">
                        {t('Bugün')}
                    </div>
                    <div
                        className={cn(
                            'mt-0.5 text-lg font-semibold tabular-nums',
                            monitor.uptime_today === null
                                ? 'text-slate-400'
                                : monitor.uptime_today >= 99.5
                                  ? 'text-emerald-600'
                                  : monitor.uptime_today >= 95
                                    ? 'text-amber-600'
                                    : 'text-rose-600',
                        )}
                    >
                        {formatUptime(monitor.uptime_today)}
                    </div>
                </div>

                <div className="flex items-center gap-4 text-right">
                    {monitor.last_response_time_ms !== null && (
                        <div>
                            <div className="flex items-center justify-end gap-1 text-[10px] uppercase tracking-wide text-slate-400">
                                <Gauge className="h-3 w-3" />
                                {t('Yanıt')}
                            </div>
                            <div className="mt-0.5 text-sm font-medium tabular-nums text-slate-700">
                                {monitor.last_response_time_ms} ms
                            </div>
                        </div>
                    )}
                    <div>
                        <div className="text-[10px] uppercase tracking-wide text-slate-400">
                            {t('Son kontrol')}
                        </div>
                        <div className="mt-0.5 text-xs text-slate-600">
                            {timeAgo(monitor.last_checked_at)}
                        </div>
                    </div>
                </div>
            </div>
        </Link>
    );
}
