import { cn } from '@/lib/utils';
import type { HTMLAttributes, ReactNode } from 'react';

interface CardProps extends HTMLAttributes<HTMLDivElement> {
    children: ReactNode;
    padded?: boolean;
}

export default function Card({
    children,
    className,
    padded = true,
    ...props
}: CardProps) {
    return (
        <div
            {...props}
            className={cn(
                'rounded-2xl border border-slate-200 bg-white shadow-sm',
                padded && 'p-5',
                className,
            )}
        >
            {children}
        </div>
    );
}
