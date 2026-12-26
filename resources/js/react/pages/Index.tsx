import { EmptyState, PageHero } from '@/components/ui/saucebase';
import SiteLayout from '@/layouts/SiteLayout';
import { Link } from '@inertiajs/react';
import { useT } from '@saucebase/react/i18n';

import type { PaginatedEntries, TypeOption } from '../../types';
import { ChangelogEntry } from '../components/ChangelogEntry';
import { TypeNav } from '../components/TypeNav';

import IconSparkles from '~icons/heroicons/sparkles';

// The blog's pagination links.
const paginationClass =
    'bg-card text-card-foreground ring-border hover:bg-accent cursor-pointer rounded-xl px-4 py-3 font-semibold shadow-lg ring-1 transition-all duration-200 ring-inset focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2';

export default function Index({
    entries,
    types,
    activeType,
}: {
    entries: PaginatedEntries;
    /** The kinds of change that have a public entry. */
    types: TypeOption[];
    activeType: Modules.Changelog.Enums.EntryType | null;
}) {
    const t = useT();
    const description = t(
        'New features, improvements and fixes, as they ship.',
    );
    // A filtered list repeats the full one, so search engines are sent there.
    const canonical =
        activeType === null && entries.current_page > 1
            ? `${entries.path}?page=${entries.current_page}`
            : entries.path;

    return (
        <SiteLayout
            title={t('Changelog')}
            description={description}
            canonical={canonical}
        >
            <PageHero
                testId="changelog-hero"
                title={t('Changelog')}
                description={description}
                icon={IconSparkles}
                width="5xl"
            />

            <main className="mx-auto w-full max-w-5xl flex-1 px-6 py-16">
                <TypeNav types={types} active={activeType} />

                {entries.data.length === 0 ? (
                    <EmptyState
                        data-testid="changelog-empty"
                        title={t('Nothing here yet')}
                        description={t('Check back soon to see what we ship.')}
                        icon={<IconSparkles />}
                    />
                ) : (
                    <div>
                        {entries.data.map((entry, index) => (
                            <ChangelogEntry
                                key={entry.id}
                                entry={entry}
                                first={index === 0}
                            />
                        ))}
                    </div>
                )}

                {entries.last_page > 1 && (
                    <nav
                        aria-label={t('Changelog pages')}
                        className="mt-14 flex justify-center gap-2"
                    >
                        {entries.prev_page_url && (
                            <Link
                                data-testid="pagination-previous"
                                href={entries.prev_page_url}
                                className={paginationClass}
                            >
                                {t('← Newer changes')}
                            </Link>
                        )}
                        {entries.next_page_url && (
                            <Link
                                data-testid="pagination-next"
                                href={entries.next_page_url}
                                className={paginationClass}
                            >
                                {t('Older changes →')}
                            </Link>
                        )}
                    </nav>
                )}
            </main>
        </SiteLayout>
    );
}
