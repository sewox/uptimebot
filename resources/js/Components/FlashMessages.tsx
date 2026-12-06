import { cn } from '@/lib/utils';
import type { PageProps } from '@/types';
import { usePage } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, X } from 'lucide-react';
import { useEffect, useState } from 'react';

export default function FlashMessages() {
    const { flash } = usePage<PageProps>().props;
    const [visible, setVisible] = useState(false);

    const message = flash?.error ?? flash?.success ?? null;
    const isError = Boolean(flash?.error);

    useEffect(() => {
        if (!message) {
            return;
        }

        setVisible(true);
        const timeout = window.setTimeout(() => setVisible(false), 6000);

        return () => window.clearTimeout(timeout);
    }, [message]);

    if (!visible || !message) {
        return null;
    }

    return (
        <div className="fixed bottom-5 right-5 z-[70] max-w-sm">
            <div
                className={cn(
                    'flex items-start gap-3 rounded-xl border px-4 py-3 shadow-lg',
                    isError
                        ? 'border-rose-200 bg-rose-50 text-rose-800'
                        : 'border-emerald-200 bg-emerald-50 text-emerald-800',
                )}
            >
                {isError ? (
                    <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" />
                ) : (
                    <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0" />
                )}
                <p className="text-sm font-medium leading-5">{message}</p>
                <button
                    type="button"
                    onClick={() => setVisible(false)}
                    className="ml-auto rounded p-0.5 opacity-60 transition hover:opacity-100"
                >
                    <X className="h-3.5 w-3.5" />
                </button>
            </div>
        </div>
    );
}
