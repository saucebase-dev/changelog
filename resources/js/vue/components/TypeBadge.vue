<script setup lang="ts">
import { Badge, type BadgeVariants } from '@/components/ui/badge';

/** What kind of change an entry is, in the roadmap's label style. */
defineProps<{ type: Modules.Changelog.Enums.EntryType; label: string }>();

const VARIANTS: Record<
    Modules.Changelog.Enums.EntryType,
    NonNullable<BadgeVariants['variant']>
> = {
    new: 'default',
    improved: 'secondary',
    fixed: 'outline',
};
</script>

<template>
    <Badge :variant="VARIANTS[type]" :data-type="type" class="text-xs">{{
        label
    }}</Badge>
</template>
