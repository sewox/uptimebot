import { cn } from '@/lib/utils';
import { X } from 'lucide-react';
import type { ReactNode } from 'react';

interface ModalProps {
    show: boolean;
    onClose: () => void;
    title: string;
    description?: string;
    children: ReactNode;
    footer?: ReactNode;
    maxWidth?: 'sm' | 'md' | 'lg' | 'xl';
}

const widths = {
    sm: 'max-w-sm',
    md: 'max-w-lg',
    lg: 'max-w-2xl',
    xl: 'max-w-4xl',
};

export default function Modal({
    show,
    onClose,
    title,
    description,
    children,
    footer,
    maxWidth = 'md',
}: ModalProps) {
    if (!show) {
        return null;
    }

    return (
        <div className="fixed inset-0 z-50 overflow-y-auto">
            <div className="flex min-h-full items-center justify-center p-4">
                <button
                    type="button"
                    aria-label="Kapat"
                    onClick={onClose}
                    className="fixed inset-0 bg-slate-950/40 backdrop-blur-sm"
                />
                <div
                    className={cn(
                        'relative w-full rounded-2xl border border-slate-200 bg-white p-6 shadow-xl',
                        widths[maxWidth],
                    )}
                >
                    <div className="flex items-start justify-between gap-4">
                        <div>
                            <h2 className="text-lg font-semibold text-slate-900">
                                {title}
                            </h2>
                            {description && (
                                <p className="mt-1 text-sm text-slate-500">
                                    {description}
                                </p>
                            )}
                        </div>
                        <button
                            type="button"
                            onClick={onClose}
                            className="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                        >
                            <X className="h-4 w-4" />
                        </button>
                    </div>
                    <div className="mt-5">{children}</div>
                    {footer && <div className="mt-6 flex justify-end gap-2">{footer}</div>}
                </div>
            </div>
        </div>
    );
}
