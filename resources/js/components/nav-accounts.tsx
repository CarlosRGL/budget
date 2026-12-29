import { Link, usePage } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { AccountIcon } from '@/components/account-icon';
import { Money } from '@/components/money';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { t } from '@/lib/i18n';
import { show } from '@/routes/accounts';
import type { SidebarAccount, SidebarAccountSection } from '@/types';

export const sectionTitles: Record<SidebarAccountSection['key'], string> = {
    budget: t('Accounts'),
    loans: t('Loan accounts'),
    tracking: t('Tracking'),
};

function AccountItem({
    account,
    teamSlug,
    readOnly,
}: {
    account: SidebarAccount;
    teamSlug: string;
    readOnly: boolean;
}) {
    const { isCurrentUrl } = useCurrentUrl();
    const href = show({ current_team: teamSlug, account: account.id });

    if (readOnly) {
        return (
            <SidebarMenuItem>
                <div className="flex h-8 items-center gap-2 px-2 text-sm">
                    <AccountIcon type={account.type} className="-mx-0.5" />
                    <span className="truncate" title={account.name}>
                        {account.name}
                    </span>
                    <Money
                        cents={account.balance}
                        className="ml-auto shrink-0 text-xs text-sidebar-foreground/80"
                    />
                </div>
            </SidebarMenuItem>
        );
    }

    return (
        <SidebarMenuItem>
            <SidebarMenuButton asChild isActive={isCurrentUrl(href)}>
                <Link href={href} prefetch>
                    {/* 20px in the 16px column of the menu icons: the names line up with theirs. */}
                    <AccountIcon type={account.type} className="-mx-0.5" />
                    <span className="truncate" title={account.name}>
                        {account.name}
                    </span>
                    {/* The menu button truncates its last span: keep the balance whole, the name gives way. */}
                    <Money
                        cents={account.balance}
                        className="ml-auto shrink-0 text-xs text-sidebar-foreground/80"
                    />
                </Link>
            </SidebarMenuButton>
        </SidebarMenuItem>
    );
}

/**
 * The household's accounts and their balance. Read-only members see the
 * balances without links to the registers, and without the closed accounts.
 */
export function NavAccounts({ readOnly = false }: { readOnly?: boolean }) {
    const { currentTeam, sidebarAccounts } = usePage().props;

    if (!currentTeam || !sidebarAccounts) {
        return null;
    }

    const { sections, closed } = sidebarAccounts;

    return (
        <div className="flex flex-col gap-4 group-data-[collapsible=icon]:hidden">
            {sections.map((section) => (
                <SidebarGroup key={section.key} className="py-0">
                    <SidebarGroupLabel className="justify-between">
                        <span>{sectionTitles[section.key]}</span>
                        <Money cents={section.total} />
                    </SidebarGroupLabel>
                    <SidebarMenu>
                        {section.accounts.map((account) => (
                            <AccountItem
                                key={account.id}
                                account={account}
                                teamSlug={currentTeam.slug}
                                readOnly={readOnly}
                            />
                        ))}
                    </SidebarMenu>
                </SidebarGroup>
            ))}

            {sections.length === 0 && (
                <p className="px-4 text-sm text-muted-foreground">
                    {t('No accounts yet.')}
                </p>
            )}

            {closed.length > 0 && !readOnly && (
                <Collapsible asChild className="group/closed">
                    <SidebarGroup className="py-0">
                        <SidebarGroupLabel asChild>
                            <CollapsibleTrigger className="w-full gap-1">
                                {t('Closed (:count)', {
                                    count: closed.length,
                                })}
                                <ChevronRight className="transition-transform group-data-[state=open]/closed:rotate-90" />
                            </CollapsibleTrigger>
                        </SidebarGroupLabel>
                        <CollapsibleContent>
                            <SidebarMenu className="opacity-70">
                                {closed.map((account) => (
                                    <AccountItem
                                        key={account.id}
                                        account={account}
                                        teamSlug={currentTeam.slug}
                                        readOnly={false}
                                    />
                                ))}
                            </SidebarMenu>
                        </CollapsibleContent>
                    </SidebarGroup>
                </Collapsible>
            )}
        </div>
    );
}
