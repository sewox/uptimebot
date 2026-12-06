import { cn } from '@/lib/utils';

interface ToggleProps {
    checked: boolean;
    onChange: (checked: boolean) => void;
    label?: string;
    description?: string;
}

export default function Toggle({
    checked,
    onChange,
    label,
    description,
}: ToggleProps) {
    return (
        <label className="flex cursor-pointer items-start gap-3">
            <button
                type="button"
                role="switch"
                aria-checked={checked}
                onClick={() => onChange(!checked)}
                className={cn(
                    'relative mt-0.5 inline-flex h-5 w-9 shrink-0 items-center rounded-full transition',
                    checked ? 'bg-slate-900' : 'bg-slate-300',
                )}
            >
                <span
                    className={cn(
                        'inline-block h-4 w-4 rounded-full bg-white shadow-sm transition',
                        checked ? 'translate-x-[18px]' : 'translate-x-0.5',
                    )}
                />
            </button>
            {(label || description) && (
                <span>
                    {label && (
                        <span className="block text-sm font-medium text-slate-800">
                            {label}
                        </span>
                    )}
                    {description && (
                        <span className="mt-0.5 block text-xs text-slate-500">
                            {description}
                        </span>
                    )}
                </span>
            )}
        </label>
    );
}
