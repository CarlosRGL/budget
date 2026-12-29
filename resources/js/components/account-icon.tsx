import type { LucideIcon } from 'lucide-react';
import {
    Banknote,
    CreditCard,
    Landmark,
    PiggyBank,
    TrendingUp,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import type { AccountTypeValue } from '@/types';

/** One color and one icon per kind of account, the same everywhere. */
const looks: Record<AccountTypeValue, { icon: LucideIcon; tone: string }> = {
    // Black in the light theme, a lighter gray on the dark sidebar, where black would vanish.
    checking: {
        icon: CreditCard,
        tone: 'bg-neutral-800 dark:bg-neutral-600',
    },
    savings: { icon: PiggyBank, tone: 'bg-[#1c5be2]' },
    cash: { icon: Banknote, tone: 'bg-[#16914a]' },
    investment: { icon: TrendingUp, tone: 'bg-[#f0600a]' },
    loan: { icon: Landmark, tone: 'bg-[#6250d6]' },
};

/** Says at a glance which kind of account a name is about. */
export function AccountIcon({
    type,
    className,
}: {
    type: AccountTypeValue;
    className?: string;
}) {
    const { icon: Icon, tone } = looks[type];

    return (
        <span
            aria-hidden
            className={cn(
                'flex size-5 shrink-0 items-center justify-center rounded-sm text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.2)]',
                tone,
                className,
            )}
        >
            <Icon className="size-3" strokeWidth={2.25} />
        </span>
    );
}
