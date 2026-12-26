import preview from '@/.storybook/preview';
import { expect } from 'storybook/test';
import cover from '../../../assets/images/invite-your-team.jpg';
import { ChangelogEntry } from './ChangelogEntry';

/**
 * One thing that shipped: its date and version, what kind of change it is, and what it
 * means for the reader. The changelog's index lists them.
 */
const meta = preview.meta({
    title: 'Changelog/ChangelogEntry',
    component: ChangelogEntry,
    args: {
        entry: {
            id: 1,
            title: 'Dark mode, everywhere',
            url: '/changelog/dark-mode-everywhere',
            content:
                '<p>Every page now has a dark theme. It follows your system by default.</p><ul><li>Charts have their own dark colors</li><li>Your choice is kept on every device</li></ul>',
            excerpt: 'Every page now has a dark theme.',
            cover_url: null,
            card_url: null,
            type: 'new',
            type_label: 'New',
            version: 'v2.4.0',
            published_at: '2026-12-21',
        },
    },
});
export default meta;

/** The title links to the entry's own page. */
export const Default = meta.story({
    play: async ({ canvas }) => {
        await expect(
            canvas.getByRole('link', { name: 'Dark mode, everywhere' }),
        ).toHaveAttribute('href', '/changelog/dark-mode-everywhere');
    },
});

/** With a cover, between the title and the text. */
export const WithCover = meta.story({
    args: {
        entry: {
            id: 4,
            title: 'Invite your team',
            url: '/changelog/invite-your-team',
            content: '<p>Work on the same projects together.</p>',
            excerpt: 'Work on the same projects together.',
            cover_url: cover,
            card_url: cover,
            type: 'new',
            type_label: 'New',
            version: 'v2.3.0',
            published_at: '2026-11-20',
        },
    },
    play: async ({ canvas }) => {
        await expect(
            canvas.getByTestId('changelog-entry-cover'),
        ).toHaveAttribute('src', cover);
    },
});

/** At the top of the page: its cover is wanted at once, so it doesn't wait to be scrolled to. */
export const First = WithCover.extend({
    args: { first: true },
    play: async ({ canvas }) => {
        const image = canvas.getByTestId('changelog-entry-cover');
        await expect(image).not.toHaveAttribute('loading', 'lazy');
        await expect(image).toHaveAttribute('fetchpriority', 'high');
    },
});

/** A small fix: only a title, and no version. */
export const TitleOnly = meta.story({
    args: {
        entry: {
            id: 2,
            title: 'Exports no longer stop at 10,000 rows',
            url: '/changelog/exports',
            content: null,
            excerpt: null,
            cover_url: null,
            card_url: null,
            type: 'fixed',
            type_label: 'Fixed',
            version: null,
            published_at: '2026-12-08',
        },
    },
    play: async ({ canvas }) => {
        await expect(canvas.getByText('Fixed')).toBeVisible();
        await expect(
            canvas.queryByTestId('changelog-entry-version'),
        ).toBeNull();
    },
});

/** An improvement to something that was already there. */
export const Improved = meta.story({
    args: {
        entry: {
            id: 3,
            title: 'Search finds what you meant',
            url: '/changelog/search',
            content: '<p>Results now forgive typos.</p>',
            excerpt: 'Results now forgive typos.',
            cover_url: null,
            card_url: null,
            type: 'improved',
            type_label: 'Improved',
            version: 'v2.3.2',
            published_at: '2026-12-13',
        },
    },
    play: async ({ canvas }) => {
        await expect(canvas.getByText('Improved')).toBeVisible();
    },
});
