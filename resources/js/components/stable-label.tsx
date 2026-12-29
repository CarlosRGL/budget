import { cn } from '@/lib/utils';

/**
 * Shows `current` at the width of the widest of `labels`: a button whose label
 * changes (Copy, then Copied) keeps its size, so what sits next to it stays put.
 */
export function StableLabel({
    labels,
    current,
}: {
    labels: string[];
    current: string;
}) {
    return (
        <span className="inline-grid justify-items-center">
            {labels.map((label) => (
                <span
                    key={label}
                    className={cn(
                        '[grid-area:1/1]',
                        label !== current && 'invisible',
                    )}
                >
                    {label}
                </span>
            ))}
        </span>
    );
}
