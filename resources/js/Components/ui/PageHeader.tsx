import { ArrowLeft } from 'lucide-react';
import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

interface PageHeaderProps {
    title: string;
    description?: string;
    actions?: ReactNode;
    backHref?: string;
    backLabel?: string;
}

export default function PageHeader({
    title,
    description,
    actions,
    backHref,
    backLabel = 'Geri',
}: PageHeaderProps) {
    return (
        <div className="mb-8">
            {backHref && (
                <Link
                    href={backHref}
                    className="mb-3 inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 transition hover:text-slate-900"
                >
                    <ArrowLeft className="h-3.5 w-3.5" />
                    {backLabel}
                </Link>
            )}
            <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight text-slate-900">
                        {title}
                    </h1>
                    {description && (
                        <p className="mt-1 max-w-2xl text-sm text-slate-500">
                            {description}
                        </p>
                    )}
                </div>
                {actions && (
                    <div className="flex flex-wrap items-center gap-2">{actions}</div>
                )}
            </div>
        </div>
    );
}
