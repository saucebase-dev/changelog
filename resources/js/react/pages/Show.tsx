import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import SiteLayout from '@/layouts/SiteLayout';
import { Head, Link } from '@inertiajs/react';
import { formatDate } from '@saucebase/core/lib/dates';
import { useLocalization } from '@saucebase/react/hooks/useLocalization';
import { useT } from '@saucebase/react/i18n';

import { TypeBadge } from '../components/TypeBadge';

export default function Show({
    entry,
    json_ld,
}: {
    entry: Modules.Changelog.Data.EntryData;
    /** Article and BreadcrumbList, built and escaped on the server. */
    json_ld: string[];
}) {
    const t = useT();
    const { language } = useLocalization();

    return (
        <SiteLayout
            title={entry.title}
            description={entry.excerpt ?? undefined}
            image={entry.cover_url ?? undefined}
            canonical={entry.url}
            type="article"
        >
            <Head>
                <meta
                    property="article:published_time"
                    content={entry.published_at}
                />
                {json_ld.map((block, index) => (
                    <script
                        key={index}
                        type="application/ld+json"
                        dangerouslySetInnerHTML={{ __html: block }}
                    />
                ))}
            </Head>
            <main className="mx-auto w-full max-w-3xl flex-1 px-6 py-28">
                <Breadcrumb className="mb-8">
                    <BreadcrumbList>
                        <BreadcrumbItem>
                            <BreadcrumbLink asChild>
                                <Link
                                    href={route('changelog.index')}
                                    data-testid="back-to-changelog"
                                >
                                    {t('Changelog')}
                                </Link>
                            </BreadcrumbLink>
                        </BreadcrumbItem>
                        <BreadcrumbSeparator />
                        <BreadcrumbItem className="min-w-0">
                            <BreadcrumbPage className="truncate">
                                {entry.title}
                            </BreadcrumbPage>
                        </BreadcrumbItem>
                    </BreadcrumbList>
                </Breadcrumb>

                <h1
                    data-testid="changelog-entry-title"
                    className="text-foreground mb-4 text-4xl leading-tight font-bold sm:text-5xl"
                >
                    {entry.title}
                </h1>

                <div className="text-muted-foreground mb-10 flex flex-wrap items-center gap-3 text-sm">
                    <TypeBadge type={entry.type} label={entry.type_label} />
                    <time dateTime={entry.published_at}>
                        {formatDate(entry.published_at, language)}
                    </time>
                    {entry.version && (
                        <span data-testid="changelog-entry-version">
                            {entry.version}
                        </span>
                    )}
                </div>

                {entry.card_url && (
                    <div className="bg-muted mb-12 overflow-hidden rounded-2xl">
                        <img
                            src={entry.card_url}
                            alt=""
                            fetchPriority="high"
                            data-testid="changelog-entry-cover"
                            className="h-full w-full object-cover"
                        />
                    </div>
                )}

                {entry.content && (
                    <div
                        data-testid="changelog-entry-content"
                        className="prose dark:prose-invert max-w-none leading-loose"
                        dangerouslySetInnerHTML={{ __html: entry.content }}
                    />
                )}
            </main>
        </SiteLayout>
    );
}
