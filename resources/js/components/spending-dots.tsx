import type { KeyboardEvent, PointerEvent } from 'react';
import { useState } from 'react';
import { currentMonth } from '@/lib/dates';
import { intlLocale, t } from '@/lib/i18n';
import { formatMoney } from '@/lib/money';
import { cn } from '@/lib/utils';

/** Dots in the tallest column. */
const ROWS = 7;
/** From one dot to the next, in drawing units: the drawing takes the width it is given. */
const PITCH = 10;
const RADIUS = 3;
/** Added between two weeks. */
const WEEK_GAP = 8;

const dayFormat = new Intl.DateTimeFormat(intlLocale(), {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
});

const roundMoney = new Intl.NumberFormat(intlLocale(), {
    style: 'currency',
    currency: 'EUR',
    maximumFractionDigits: 0,
});

/** The smallest round amount (1, 2, 5, 10, 20, 50 €…) that brings `cents` within the rows. */
function dotValue(cents: number): number {
    for (let power = 100; ; power *= 10) {
        for (const factor of [1, 2, 5]) {
            if (cents <= power * factor * ROWS) {
                return power * factor;
            }
        }
    }
}

/**
 * What one dot is worth. One rent or one loan payment would flatten every
 * other day: the scale follows the usual days, and the few above it are cut.
 */
function scaleOf(days: number[]): number {
    const spent = days.filter((cents) => cents > 0).sort((a, b) => a - b);

    return dotValue(spent[Math.floor((spent.length - 1) * 0.85)] ?? 0);
}

/**
 * The spending of a month, one column of dots per day, one group per week.
 * The last seven days stand out; for another month, the week that cost the most.
 */
export function SpendingDots({
    month,
    days,
    className,
}: {
    month: string;
    /** Cents spent each day, the 1st first; negative when refunds win. */
    days: number[];
    className?: string;
}) {
    const [active, setActive] = useState<number>();
    const isCurrent = month === currentMonth();
    const today = isCurrent ? new Date().getDate() - 1 : days.length - 1;
    // A transaction can be dated ahead: its day can be read too.
    const last = days.reduce(
        (max, cents, day) => (cents ? Math.max(day, max) : max),
        today,
    );

    if (!days.some((cents) => cents > 0)) {
        return null;
    }

    const first = new Date(`${month}-01T12:00:00`);
    // Weeks start on Monday.
    const offset = (first.getDay() + 6) % 7;
    const weekOf = (day: number) => Math.floor((day + offset) / 7);
    const weeks = Array.from({ length: weekOf(days.length - 1) + 1 }, () => 0);
    days.forEach((cents, day) => (weeks[weekOf(day)] += cents));

    // Seven days rather than "this week": a week can start in the month before.
    const highest = weeks.indexOf(Math.max(...weeks));
    const isMarked = (day: number) =>
        isCurrent ? day > today - 7 && day <= today : weekOf(day) === highest;
    const marked = days.reduce(
        (sum, cents, day) => sum + (isMarked(day) ? cents : 0),
        0,
    );
    const step = scaleOf(days);
    const cut = days.some((cents) => Math.round(cents / step) > ROWS);

    const centerOf = (day: number) =>
        day * PITCH + weekOf(day) * WEEK_GAP + PITCH / 2;
    const width = centerOf(days.length - 1) + PITCH / 2;
    const height = ROWS * PITCH;
    const percent = (day: number) => (centerOf(day) / width) * 100;
    const dateOf = (day: number) =>
        dayFormat.format(
            new Date(`${month}-${String(day + 1).padStart(2, '0')}T12:00:00`),
        );
    const peak = days.indexOf(Math.max(...days));

    const onPointer = (event: PointerEvent<HTMLDivElement>) => {
        const box = event.currentTarget.getBoundingClientRect();
        const x = ((event.clientX - box.left) / box.width) * width;
        let nearest = 0;

        // The nearest column, so the whole height and the gaps are targets.
        for (let day = 1; day <= last; day++) {
            if (Math.abs(centerOf(day) - x) < Math.abs(centerOf(nearest) - x)) {
                nearest = day;
            }
        }

        setActive(nearest);
    };

    const onKey = (event: KeyboardEvent) => {
        const delta = { ArrowLeft: -1, ArrowRight: 1 }[event.key];

        if (delta) {
            event.preventDefault();
            setActive((day) =>
                Math.min(Math.max((day ?? today) + delta, 0), last),
            );
        }
    };

    return (
        <figure className={cn('space-y-2', className)}>
            <div
                role="img"
                tabIndex={0}
                aria-label={t(
                    'Spending per day. The highest: :amount, :date.',
                    { amount: formatMoney(days[peak]), date: dateOf(peak) },
                )}
                className="relative rounded-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/50"
                onPointerMove={onPointer}
                onPointerDown={onPointer}
                onPointerLeave={() => setActive(undefined)}
                onKeyDown={onKey}
                onFocus={(event) =>
                    event.currentTarget.matches(':focus-visible') &&
                    setActive(today)
                }
                onBlur={() => setActive(undefined)}
            >
                <svg
                    viewBox={`0 0 ${width} ${height}`}
                    className="block w-full"
                >
                    {active !== undefined && (
                        <rect
                            x={centerOf(active) - PITCH / 2}
                            width={PITCH}
                            height={height}
                            rx={3}
                            className="fill-muted"
                        />
                    )}
                    {days.map((cents, day) => {
                        const wanted = Math.round(cents / step);
                        // Any spending shows, however small.
                        const count =
                            cents > 0 ? Math.min(Math.max(wanted, 1), ROWS) : 0;
                        const color = isMarked(day)
                            ? 'var(--series-2)'
                            : 'var(--series-other)';

                        return (
                            <g key={day}>
                                {/* A day without spending keeps its place. */}
                                {count === 0 && (
                                    <circle
                                        cx={centerOf(day)}
                                        cy={height - PITCH / 2}
                                        r={RADIUS}
                                        className="fill-border"
                                        opacity={day > today ? 0.5 : 1}
                                    />
                                )}
                                {Array.from({ length: count }, (_, row) => {
                                    // Hollow: the day goes on above the scale.
                                    const more =
                                        wanted > ROWS && row === ROWS - 1;

                                    return (
                                        <circle
                                            key={row}
                                            cx={centerOf(day)}
                                            cy={
                                                height - PITCH / 2 - row * PITCH
                                            }
                                            r={more ? RADIUS - 0.6 : RADIUS}
                                            fill={more ? 'none' : color}
                                            stroke={more ? color : undefined}
                                            strokeWidth={more ? 1.2 : undefined}
                                        />
                                    );
                                })}
                            </g>
                        );
                    })}
                </svg>
                <div className="relative mt-1 h-4 text-[11px] leading-4 text-muted-foreground tabular-nums">
                    {days.map((_, day) =>
                        day === 0 || weekOf(day) !== weekOf(day - 1) ? (
                            <span
                                key={day}
                                className="absolute -translate-x-1/2"
                                style={{ left: `${percent(day)}%` }}
                            >
                                {day + 1}
                            </span>
                        ) : null,
                    )}
                </div>
                {active !== undefined && (
                    <div
                        // Slides from one end to the other with the day, so it never leaves the card.
                        style={{
                            left: `${percent(active)}%`,
                            transform: `translateX(-${percent(active)}%)`,
                        }}
                        className="pointer-events-none absolute bottom-full z-10 mb-1 rounded-md border bg-popover px-2.5 py-1.5 text-xs whitespace-nowrap text-popover-foreground shadow-md"
                    >
                        <span className="text-muted-foreground">
                            {dateOf(active)}
                        </span>{' '}
                        <span className="font-medium tabular-nums">
                            {formatMoney(days[active])}
                        </span>
                    </div>
                )}
            </div>
            <figcaption className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 text-xs text-muted-foreground">
                <span className="flex items-center gap-1.5">
                    <span
                        aria-hidden
                        className="size-2 rounded-full"
                        style={{ background: 'var(--series-2)' }}
                    />
                    {!isCurrent
                        ? t('Highest week')
                        : today >= 6
                          ? t('Last 7 days')
                          : t('Since the 1st')}
                    <span className="font-medium text-foreground tabular-nums">
                        {formatMoney(marked)}
                    </span>
                </span>
                <span className="flex items-center gap-3 tabular-nums">
                    <span>
                        {t('1 dot = :amount', {
                            amount: roundMoney.format(step / 100),
                        })}
                    </span>
                    {cut && (
                        <span className="flex items-center gap-1.5">
                            <span
                                aria-hidden
                                className="size-2 rounded-full border border-current"
                            />
                            {t('over :amount', {
                                amount: roundMoney.format((step * ROWS) / 100),
                            })}
                        </span>
                    )}
                </span>
            </figcaption>
        </figure>
    );
}
