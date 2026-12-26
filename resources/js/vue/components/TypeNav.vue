<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

import type { TypeOption } from '../../types';

/** The kinds of change above the list, with "All" first. Hidden when there is nothing to choose. */
defineProps<{
    types: TypeOption[];
    /** The kind being listed; null when everything is. */
    active: Modules.Changelog.Enums.EntryType | null;
}>();

const base = 'rounded-full px-3 py-1.5 text-sm font-medium transition-colors';
const idle = 'bg-muted text-muted-foreground hover:text-foreground';
const current = 'bg-primary text-primary-foreground';
</script>

<template>
    <nav
        v-if="types.length > 1 || active !== null"
        :aria-label="$t('Types of change')"
        data-testid="type-nav"
        class="mb-10 flex flex-wrap gap-2"
    >
        <Link
            :href="route('changelog.index')"
            preserve-scroll
            data-testid="type-nav-all"
            :aria-current="active === null ? 'page' : undefined"
            :class="[base, active === null ? current : idle]"
        >
            {{ $t('All') }}
        </Link>
        <Link
            v-for="type in types"
            :key="type.value"
            :href="route('changelog.index', { type: type.value })"
            preserve-scroll
            :data-testid="`type-nav-${type.value}`"
            :aria-current="active === type.value ? 'page' : undefined"
            :class="[base, active === type.value ? current : idle]"
        >
            {{ type.label }}
        </Link>
    </nav>
</template>
