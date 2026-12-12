import MonitorCard from '@/Components/MonitorCard';
import { t, intlLocale } from '@/lib/i18n';
import type { Monitor, PageProps } from '@/types';
import { router, usePage } from '@inertiajs/react';
import { ChevronDown, ChevronRight, FolderOpen } from 'lucide-react';
import { useMemo, useState } from 'react';

const GROUPED_KEY = 'uptimebot:monitors-grouped';
const COLLAPSED_KEY = 'uptimebot:monitors-collapsed';

function readStored<T>(key: string, fallback: T): T {
    try {
        const raw = window.localStorage.getItem(key);

        return raw === null ? fallback : (JSON.parse(raw) as T);
    } catch {
        return fallback;
    }
}

function storeValue(key: string, value: unknown): void {
    try {
        window.localStorage.setItem(key, JSON.stringify(value));
    } catch {
        // Tercih kaydedilemese de sayfa çalışmaya devam etsin.
    }
}

interface MonitorGroup {
    key: string;
    name: string;
    color: string | null;
    monitors: Monitor[];
    downCount: number;
}

interface MonitorGroupsProps {
    monitors: Monitor[];
    selectable?: boolean;
    selectedIds?: number[];
    onToggleSelect?: (id: number) => void;
}

export default function MonitorGroups({
    monitors,
    selectable = false,
    selectedIds = [],
    onToggleSelect,
}: MonitorGroupsProps) {
    const page = usePage<PageProps>();
    const serverGrouped = page.props.preferences?.monitors_grouped;
    const serverCollapsed = page.props.preferences?.monitors_collapsed;

    const [grouped, setGrouped] = useState<boolean>(() =>
        typeof serverGrouped === 'boolean'
            ? serverGrouped
            : readStored(GROUPED_KEY, true),
    );
    const [collapsed, setCollapsed] = useState<string[]>(() =>
        Array.isArray(serverCollapsed)
            ? (serverCollapsed as string[])
            : readStored<string[]>(COLLAPSED_KEY, []),
    );

    const savePreference = (key: string, value: boolean | string[]): void => {
        router.post(
            route('preferences.update'),
            { key, value },
            { preserveState: true, preserveScroll: true },
        );
    };

    const toggleGrouped = (): void => {
        setGrouped((previous) => {
            const next = !previous;
            storeValue(GROUPED_KEY, next);
            savePreference('monitors_grouped', next);

            return next;
        });
    };

    const toggleGroup = (key: string): void => {
        setCollapsed((previous) => {
            const next = previous.includes(key)
                ? previous.filter((item) => item !== key)
                : [...previous, key];

            storeValue(COLLAPSED_KEY, next);
            savePreference('monitors_collapsed', next);

            return next;
        });
    };

    const groups = useMemo<MonitorGroup[]>(() => {
        const byProject = new Map<string, MonitorGroup>();

        for (const monitor of monitors) {
            const key = monitor.project ? String(monitor.project.id) : 'none';
            const existing = byProject.get(key);

            if (existing) {
                existing.monitors.push(monitor);
            } else {
                byProject.set(key, {
                    key,
                    name: monitor.project?.name ?? t('Projeye bağlı olmayanlar'),
                    color: monitor.project?.color ?? null,
                    monitors: [monitor],
                    downCount: 0,
                });
            }
        }

        const result = [...byProject.values()].map((group) => ({
            ...group,
            downCount: group.monitors.filter(
                (monitor) => monitor.is_active && monitor.status === 'down',
            ).length,
        }));

        result.sort((a, b) => {
            if (a.key === 'none') {
                return 1;
            }

            if (b.key === 'none') {
                return -1;
            }

            return a.name.localeCompare(b.name, intlLocale);
        });

        return result;
    }, [monitors]);

    return (
        <>
            <div className="mb-3 flex justify-end">
                <button
                    type="button"
                    onClick={toggleGrouped}
                    aria-pressed={grouped}
                    className={`inline-flex shrink-0 items-center gap-1.5 rounded-lg px-2.5 py-2 text-xs font-medium transition ${
                        grouped
                            ? 'bg-slate-900 text-white hover:bg-slate-800'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-800'
                    }`}
                >
                    <FolderOpen className="h-3.5 w-3.5" />
                    {t('Projeye göre grupla')}
                </button>
            </div>

            {grouped ? (
                <div className="space-y-6">
                    {groups.map((group) => {
                        const isCollapsed = collapsed.includes(group.key);

                        return (
                            <section key={group.key}>
                                <button
                                    type="button"
                                    onClick={() => toggleGroup(group.key)}
                                    aria-expanded={!isCollapsed}
                                    className="mb-3 flex w-full items-center gap-2 text-left"
                                >
                                    {isCollapsed ? (
                                        <ChevronRight className="h-4 w-4 shrink-0 text-slate-400" />
                                    ) : (
                                        <ChevronDown className="h-4 w-4 shrink-0 text-slate-400" />
                                    )}
                                    {group.color && (
                                        <span
                                            className="h-2.5 w-2.5 shrink-0 rounded-full"
                                            style={{ backgroundColor: group.color }}
                                        />
                                    )}
                                    <span className="text-sm font-semibold text-slate-900">
                                        {group.name}
                                    </span>
                                    <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                        {t(':count monitör', {
                                            count: group.monitors.length,
                                        })}
                                    </span>
                                    {group.downCount > 0 && (
                                        <span className="inline-flex items-center gap-1 text-[11px] font-medium text-rose-600">
                                            <span className="h-1.5 w-1.5 rounded-full bg-rose-500" />
                                            {t(':count kesinti', {
                                                count: group.downCount,
                                            })}
                                        </span>
                                    )}
                                </button>

                                {!isCollapsed && (
                                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                                        {group.monitors.map((monitor) => (
                                            <MonitorCard
                                                key={monitor.id}
                                                monitor={monitor}
                                                selectable={selectable}
                                                selected={selectedIds.includes(monitor.id)}
                                                onToggleSelect={onToggleSelect}
                                            />
                                        ))}
                                    </div>
                                )}
                            </section>
                        );
                    })}
                </div>
            ) : (
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {monitors.map((monitor) => (
                        <MonitorCard
                            key={monitor.id}
                            monitor={monitor}
                            selectable={selectable}
                            selected={selectedIds.includes(monitor.id)}
                            onToggleSelect={onToggleSelect}
                        />
                    ))}
                </div>
            )}
        </>
    );
}
