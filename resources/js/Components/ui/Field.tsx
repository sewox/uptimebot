import { cn } from '@/lib/utils';
import type { ReactNode } from 'react';

interface FieldProps {
    label: string;
    htmlFor?: string;
    error?: string;
    hint?: string;
    children: ReactNode;
    className?: string;
}

export default function Field({
    label,
    htmlFor,
    error,
    hint,
    children,
    className,
}: FieldProps) {
    return (
        <div className={className}>
            <label
                htmlFor={htmlFor}
                className="block text-sm font-medium text-slate-700"
            >
                {label}
            </label>
            <div className="mt-1.5">{children}</div>
            {hint && !error && <p className="mt-1.5 text-xs text-slate-500">{hint}</p>}
            {error && (
                <p className={cn('mt-1.5 text-xs font-medium text-rose-600')}>
                    {error}
                </p>
            )}
        </div>
    );
}
