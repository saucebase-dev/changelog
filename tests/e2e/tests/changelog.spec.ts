import { expect, test } from '@e2e/fixtures';

const ENTRY = 'Modules\\Changelog\\Models\\Entry';
const published = (attributes = {}) => ({
    status: 'published',
    published_at: new Date(Date.now() - 60_000).toISOString(),
    ...attributes,
});

test.describe('Changelog', () => {
    test.describe.configure({ mode: 'serial' });

    test('opens an entry from the list and returns', async ({
        page,
        laravel,
    }) => {
        const entry = await laravel.factory(
            ENTRY,
            published({ version: 'v9.1.0' }),
        );

        await page.goto('/changelog');
        const listed = page.getByTestId(`changelog-entry-${entry.id}`);
        await expect(listed.getByTestId('changelog-entry-version')).toHaveText(
            'v9.1.0',
        );

        await page.getByTestId(`changelog-link-${entry.id}`).click();
        await expect(page).toHaveURL(new RegExp(`/changelog/${entry.slug}$`));
        await expect(page.getByTestId('changelog-entry-title')).toHaveText(
            String(entry.title),
        );
        await expect(page.getByTestId('changelog-entry-content')).toBeVisible();
        await expect(page.locator('link[rel="canonical"]')).toHaveAttribute(
            'href',
            page.url(),
        );

        const types = (
            await page
                .locator('script[type="application/ld+json"]')
                .allTextContents()
        ).map((text) => JSON.parse(text)['@type']);
        expect(types).toEqual(
            expect.arrayContaining(['Article', 'BreadcrumbList']),
        );

        await page.getByTestId('back-to-changelog').click();
        await expect(page).toHaveURL(/\/changelog$/);
        await expect(listed).toBeVisible();
    });

    test('a draft is not listed', async ({ page, laravel }) => {
        const shown = await laravel.factory(ENTRY, published());
        const draft = await laravel.factory(ENTRY, { status: 'draft' });

        await page.goto('/changelog');
        await expect(
            page.getByTestId(`changelog-entry-${shown.id}`),
        ).toBeVisible();
        await expect(
            page.getByTestId(`changelog-entry-${draft.id}`),
        ).toHaveCount(0);
    });

    test('filters by the kind of change', async ({ page, laravel }) => {
        const feature = await laravel.factory(
            ENTRY,
            published({ type: 'new' }),
        );
        const fix = await laravel.factory(ENTRY, published({ type: 'fixed' }));
        const featureRow = page.getByTestId(`changelog-entry-${feature.id}`);
        const fixRow = page.getByTestId(`changelog-entry-${fix.id}`);

        await page.goto('/changelog');
        await expect(featureRow).toBeVisible();
        await expect(fixRow).toBeVisible();

        await page.getByTestId('type-nav-fixed').click();
        await expect(page).toHaveURL(/\/changelog\?type=fixed$/);
        await expect(page.getByTestId('type-nav-fixed')).toHaveAttribute(
            'aria-current',
            'page',
        );
        await expect(fixRow).toBeVisible();
        await expect(featureRow).toHaveCount(0);
        // The filtered list repeats the full one, so search engines are sent there.
        await expect(page.locator('link[rel="canonical"]')).toHaveAttribute(
            'href',
            /\/changelog$/,
        );

        await page.getByTestId('type-nav-all').click();
        await expect(page).toHaveURL(/\/changelog$/);
        await expect(featureRow).toBeVisible();
    });

    test('older entries are on the next page, and the filter stays', async ({
        page,
        laravel,
    }) => {
        await laravel.factory(ENTRY, published({ type: 'improved' }), 21);

        await page.goto('/changelog?type=improved');
        await page.getByTestId('pagination-next').click();
        await expect(page).toHaveURL(/type=improved/);
        await expect(page).toHaveURL(/page=2/);
        await expect(
            page.locator('article [data-type="improved"]').first(),
        ).toBeVisible();

        await page.getByTestId('pagination-previous').click();
        await expect(page.getByTestId('pagination-previous')).toHaveCount(0);
        await expect(page.getByTestId('pagination-next')).toBeVisible();
    });
});
