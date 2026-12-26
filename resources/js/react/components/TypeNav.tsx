import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { useT } from '@saucebase/react/i18n';

import type { TypeOption } from '../../types';

const base = 'rounded-full px-3 py-1.5 text-sm font-medium transition-colors';
const idle = 'bg-muted text-muted-foreground hover:text-foreground';
const current = 'bg-primary text-primary-foreground';

/** The kinds of change above the list, with "All" first. Hidden when there is nothing to choose. */
export function TypeNav({
    types,
    active,
}: {
    types: TypeOption[];
    /** The kind being listed; null when everything is. */
    active: Modules.Changelog.Enums.EntryType | null;
}) {
    const t = useT();

    if (types.length <= 1 && active === null) {
        return null;
    }

    return (
        <nav
            aria-label={t('Types of change')}
            data-testid="type-nav"
            className="mb-10 flex flex-wrap gap-2"
        >
            <Link
                href={route('changelog.index')}
                preserveScroll
                data-testid="type-nav-all"
                aria-current={active === null ? 'page' : undefined}
                className={cn(base, active === null ? current : idle)}
            >
                {t('All')}
            </Link>
            {types.map((type) => (
                <Link
                    key={type.value}
                    href={route('changelog.index', { type: type.value })}
                    preserveScroll
                    data-testid={`type-nav-${type.value}`}
                    aria-current={active === type.value ? 'page' : undefined}
                    className={cn(base, active === type.value ? current : idle)}
                >
                    {type.label}
                </Link>
            ))}
        </nav>
    );
}
