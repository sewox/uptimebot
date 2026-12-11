import { t } from '@/lib/i18n';
import { formatTime } from '@/lib/utils';
import {
    Area,
    AreaChart,
    CartesianGrid,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

interface Point {
    t: string;
    ms: number | null;
    status: string;
}

interface ResponseChartProps {
    data: Point[];
}

export default function ResponseChart({ data }: ResponseChartProps) {
    if (data.length === 0) {
        return (
            <div className="flex h-56 items-center justify-center rounded-xl border border-dashed border-slate-200 text-sm text-slate-400">
                {t('Henüz yanıt süresi verisi yok.')}
            </div>
        );
    }

    return (
        <div className="h-56 w-full">
            <ResponsiveContainer width="100%" height="100%">
                <AreaChart data={data} margin={{ top: 8, right: 8, left: -12, bottom: 0 }}>
                    <defs>
                        <linearGradient id="responseGradient" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stopColor="#0f172a" stopOpacity={0.18} />
                            <stop offset="100%" stopColor="#0f172a" stopOpacity={0} />
                        </linearGradient>
                    </defs>
                    <CartesianGrid
                        strokeDasharray="3 3"
                        vertical={false}
                        stroke="#e2e8f0"
                    />
                    <XAxis
                        dataKey="t"
                        tickFormatter={(value: string) => formatTime(value)}
                        tick={{ fontSize: 10, fill: '#94a3b8' }}
                        axisLine={false}
                        tickLine={false}
                        minTickGap={48}
                    />
                    <YAxis
                        tick={{ fontSize: 10, fill: '#94a3b8' }}
                        axisLine={false}
                        tickLine={false}
                        width={48}
                        tickFormatter={(value: number) => `${value}`}
                    />
                    <Tooltip
                        contentStyle={{
                            borderRadius: 12,
                            border: '1px solid #e2e8f0',
                            fontSize: 12,
                            boxShadow: '0 8px 24px rgba(15,23,42,0.08)',
                        }}
                        labelFormatter={(value) => formatTime(String(value))}
                        formatter={(value) => [`${value} ms`, t('Yanıt süresi')]}
                    />
                    <Area
                        type="monotone"
                        dataKey="ms"
                        stroke="#0f172a"
                        strokeWidth={2}
                        fill="url(#responseGradient)"
                        connectNulls={false}
                        isAnimationActive={false}
                        dot={false}
                    />
                </AreaChart>
            </ResponsiveContainer>
        </div>
    );
}
