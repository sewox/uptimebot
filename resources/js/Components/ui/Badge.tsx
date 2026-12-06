import { cn } from '@/lib/utils';
import type { ReactNode } from 'react';

interface BadgeProps {
    children: ReactNode;
    className?: string;
    dot?: string;
}

export default function Badge({ children, className, dot }: BadgeProps) {
    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium',
                'bg-slate-100 text-slate-700',
                className,
            )}
        >
            {dot && <span className={cn('h-1.5 w-1.5 rounded-full', dot)} />}
            {children}
        </span>
    );
}
