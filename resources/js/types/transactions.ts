export type NamedRef = { id: number; name: string };

export type AccountRef = NamedRef & { onBudget: boolean };

export type RegisterSplit = {
    id: number;
    category: NamedRef | null;
    inflowToRta: boolean;
    memo: string | null;
    amount: number;
};

export type RegisterTransaction = {
    id: number;
    account: AccountRef;
    date: string;
    payee: NamedRef | null;
    transferAccount: AccountRef | null;
    category: NamedRef | null;
    inflowToRta: boolean;
    isStartingBalance: boolean;
    memo: string | null;
    amount: number;
    cleared: boolean;
    approved: boolean;
    approvedBy: string | null;
    needsCategory: boolean;
    /** Linked to the bank: imported, or typed then reconciled. */
    imported: boolean;
    bankPending: boolean;
    rawLabel: string | null;
    cardSuffix: string | null;
    reviewReason:
        | 'amount_changed'
        | 'removed_by_bank'
        | 'possible_duplicate'
        | null;
    splits: RegisterSplit[];
};

export type Register = {
    filter: 'inbox' | null;
    /** What was searched, empty when nothing was. */
    search: string;
    balances: { cleared: number; uncleared: number; working: number } | null;
    transactions: RegisterTransaction[];
    page: {
        current: number;
        last: number;
        from: number;
        to: number;
        total: number;
    };
};

export type PickerCategory = NamedRef & { hidden: boolean; available: number };

export type PickerCategoryGroup = NamedRef & {
    hidden: boolean;
    categories: PickerCategory[];
};

/** How a payee picks the category of its new transactions. */
export type CategoryMode = 'history' | 'fixed' | 'none';

export type TransactionPickers = {
    readyToAssign: number;
    payees: Array<
        NamedRef & {
            /** The category its new transactions get, if any. */
            lastCategoryId: number | null;
            /** The category stored on the payee, whatever its mode. */
            categoryId: number | null;
            categoryMode: CategoryMode;
            rules: string[];
        }
    >;
    categoryGroups: PickerCategoryGroup[];
    accounts: Array<AccountRef & { closed: boolean }>;
};
