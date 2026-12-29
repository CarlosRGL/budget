import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type Props = {
    icon?: LucideIcon;
    /** What is missing, in one sentence. */
    title: string;
    /** What will be shown here, or how to fill it. */
    description?: ReactNode;
    /** The button, when there is something to do. */
    action?: ReactNode;
    /** Inside a frame of its own already: a list, a table. */
    bare?: boolean;
    className?: string;
};

/** What a page or a list shows when it has nothing to show. */
export function EmptyState({
    icon: Icon,
    title,
    description,
    action,
    bare = false,
    className,
}: Props) {
    return (
        <div
            className={cn(
                'flex flex-col items-center px-6 py-10 text-center',
                !bare && 'rounded-xl border border-dashed',
                className,
            )}
        >
            {Icon && (
                <Icon
                    aria-hidden
                    className="mb-3 size-8 text-muted-foreground"
                    strokeWidth={1.5}
                />
            )}
            <p className="font-medium">{title}</p>
            {description && (
                <p className="mt-1 max-w-md text-sm text-balance text-muted-foreground">
                    {description}
                </p>
            )}
            {action && <div className="mt-4">{action}</div>}
        </div>
    );
}
