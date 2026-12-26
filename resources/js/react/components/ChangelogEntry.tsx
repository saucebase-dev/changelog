import { Link } from '@inertiajs/react';
import { formatDate } from '@saucebase/core/lib/dates';
import { useLocalization } from '@saucebase/react/hooks/useLocalization';

import { TypeBadge } from './TypeBadge';

/**
 * One thing that shipped, on the timeline. From `md` up, its date stays in view beside it
 * for as long as the entry is on screen. No ancestor may set `overflow`, or it won't stick.
 */
export function ChangelogEntry({
    entry,
    first = false,
}: {
    entry: Modules.Changelog.Data.EntryData;
    /** At the top of the page: its cover loads at once. */
    first?: boolean;
}) {
    const { language } = useLocalization();

    return (
        <article
            data-testid={`changelog-entry-${entry.id}`}
            className="group/entry grid gap-x-8 md:grid-cols-[11rem_minmax(0,1fr)]"
        >
            <div className="relative mb-4 md:mb-0">
                <span
                    aria-hidden="true"
                    className="bg-border absolute inset-y-0 left-[5px] hidden w-px group-first/entry:top-3 md:block"
                />
                <div
                    data-testid="changelog-entry-date"
                    className="text-muted-foreground flex items-baseline gap-3 md:sticky md:top-24 md:in-[body:has([data-announcement-banner])]:top-40"
                >
                    <span
                        aria-hidden="true"
                        className="bg-primary ring-background hidden size-[11px] shrink-0 rounded-full ring-4 md:block"
                    />
                    <div className="flex items-baseline gap-3 md:flex-col md:gap-1">
                        <time
                            dateTime={entry.published_at}
                            className="text-foreground text-sm font-medium"
                        >
                            {formatDate(entry.published_at, language)}
                        </time>
                        {entry.version && (
                            <span
                                data-testid="changelog-entry-version"
                                className="text-xs"
                            >
                                {entry.version}
                            </span>
                        )}
                    </div>
                </div>
            </div>

            <div className="min-w-0 pb-16 group-last/entry:pb-0 md:pb-24">
                <TypeBadge type={entry.type} label={entry.type_label} />
                <h2 className="text-foreground mt-3 text-2xl leading-tight font-bold text-balance sm:text-3xl">
                    <Link
                        href={entry.url}
                        data-testid={`changelog-link-${entry.id}`}
                        className="hover:underline"
                    >
                        {entry.title}
                    </Link>
                </h2>
                {entry.card_url && (
                    <div className="bg-muted mt-6 aspect-video overflow-hidden rounded-2xl">
                        <img
                            src={entry.card_url}
                            alt=""
                            loading={first ? undefined : 'lazy'}
                            fetchPriority={first ? 'high' : undefined}
                            data-testid="changelog-entry-cover"
                            className="size-full object-cover"
                        />
                    </div>
                )}
                {entry.content && (
                    <div
                        data-testid="changelog-entry-content"
                        className="prose dark:prose-invert mt-6 max-w-none"
                        dangerouslySetInnerHTML={{ __html: entry.content }}
                    />
                )}
            </div>
        </article>
    );
}
