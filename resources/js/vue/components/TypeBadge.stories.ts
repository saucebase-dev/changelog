import preview from '@/.storybook/preview';
import { expect } from 'storybook/test';
import TypeBadge from './TypeBadge.vue';

/** What kind of change a changelog entry is. New stands out; a fix is the quietest. */
const meta = preview.meta({
    title: 'Changelog/TypeBadge',
    component: TypeBadge,
    args: { type: 'new', label: 'New' },
});
export default meta;

/** Something users could not do before. */
export const Default = meta.story({
    play: async ({ canvas }) => {
        await expect(canvas.getByText('New')).toBeVisible();
    },
});

/** Something that was already there and got better. */
export const Improved = meta.story({
    args: { type: 'improved', label: 'Improved' },
});

/** Something that was broken. */
export const Fixed = meta.story({ args: { type: 'fixed', label: 'Fixed' } });
