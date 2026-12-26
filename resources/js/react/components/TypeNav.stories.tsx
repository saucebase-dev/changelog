import preview from '@/.storybook/preview';
import { expect } from 'storybook/test';
import { TypeNav } from './TypeNav';

/**
 * The kinds of change above the changelog, with "All" first. The current one is filled.
 * Renders nothing when there is only one kind, unless a kind is being listed.
 */
const meta = preview.meta({
    title: 'Changelog/TypeNav',
    component: TypeNav,
    args: {
        types: [
            { value: 'new', label: 'New' },
            { value: 'improved', label: 'Improved' },
            { value: 'fixed', label: 'Fixed' },
        ],
        active: null,
    },
});
export default meta;

/** Everything is listed: "All" is current. */
export const Default = meta.story({
    play: async ({ canvas }) => {
        await expect(canvas.getByRole('link', { name: 'All' })).toHaveAttribute(
            'aria-current',
            'page',
        );
    },
});

/** One kind is listed: that kind is current. */
export const TypeSelected = meta.story({
    args: { active: 'fixed' },
    play: async ({ canvas }) => {
        await expect(
            canvas.getByRole('link', { name: 'Fixed' }),
        ).toHaveAttribute('aria-current', 'page');
        await expect(
            canvas.getByRole('link', { name: 'All' }),
        ).not.toHaveAttribute('aria-current');
    },
});

/** Only one kind of change so far: nothing to choose, nothing renders. */
export const OneType = meta.story({
    args: { types: [{ value: 'new', label: 'New' }] },
    play: async ({ canvas }) => {
        await expect(canvas.queryByRole('navigation')).toBeNull();
    },
});

/** The list was reopened on a kind whose last entry is gone: "All" is still there to leave it. */
export const SelectedTypeGone = meta.story({
    args: { types: [{ value: 'new', label: 'New' }], active: 'fixed' },
    play: async ({ canvas }) => {
        await expect(canvas.getByTestId('type-nav-all')).toBeVisible();
    },
});
