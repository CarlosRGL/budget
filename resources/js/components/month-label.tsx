import { formatMonth } from '@/lib/dates';
import { cn } from '@/lib/utils';

/**
 * A month's name (`Octobre 2026`) as wide as the longest month of its year:
 * the "next" arrow after it stays under the pointer from one month to the next.
 */
export function MonthLabel({ month }: { month: string }) {
    const year = month.slice(0, 4);

    return (
        <span className="inline-grid justify-items-center tabular-nums">
            {Array.from({ length: 12 }, (_, index) => {
                const candidate = `${year}-${String(index + 1).padStart(2, '0')}`;

                return (
                    <span
                        key={candidate}
                        className={cn(
                            '[grid-area:1/1]',
                            candidate !== month && 'invisible',
                        )}
                    >
                        {formatMonth(candidate)}
                    </span>
                );
            })}
        </span>
    );
}
