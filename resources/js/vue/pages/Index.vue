<script setup lang="ts">
import { EmptyState, PageHero } from '@/components/ui/saucebase';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

import type { PaginatedEntries, TypeOption } from '../../types';
import ChangelogEntry from '../components/ChangelogEntry.vue';
import TypeNav from '../components/TypeNav.vue';

import IconSparkles from '~icons/heroicons/sparkles';

const props = defineProps<{
    entries: PaginatedEntries;
    /** The kinds of change that have a public entry. */
    types: TypeOption[];
    activeType: Modules.Changelog.Enums.EntryType | null;
}>();

// The blog's pagination links.
const paginationClass =
    'bg-card text-card-foreground ring-border hover:bg-accent cursor-pointer rounded-xl px-4 py-3 font-semibold shadow-lg ring-1 transition-all duration-200 ring-inset focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2';

// A filtered list repeats the full one, so search engines are sent there.
const canonical = computed(() =>
    props.activeType === null && props.entries.current_page > 1
        ? `${props.entries.path}?page=${props.entries.current_page}`
        : props.entries.path,
);
</script>

<template>
    <SiteLayout
        :title="$t('Changelog')"
        :description="$t('New features, improvements and fixes, as they ship.')"
        :canonical="canonical"
    >
        <PageHero
            test-id="changelog-hero"
            :title="$t('Changelog')"
            :description="
                $t('New features, improvements and fixes, as they ship.')
            "
            :icon="IconSparkles"
            width="5xl"
        />

        <main class="mx-auto w-full max-w-5xl flex-1 px-6 py-16">
            <TypeNav :types="types" :active="activeType" />

            <EmptyState
                v-if="entries.data.length === 0"
                data-testid="changelog-empty"
                :title="$t('Nothing here yet')"
                :description="$t('Check back soon to see what we ship.')"
            >
                <template #icon><IconSparkles /></template>
            </EmptyState>

            <div v-else>
                <ChangelogEntry
                    v-for="(entry, index) in entries.data"
                    :key="entry.id"
                    :entry="entry"
                    :first="index === 0"
                />
            </div>

            <nav
                v-if="entries.last_page > 1"
                :aria-label="$t('Changelog pages')"
                class="mt-14 flex justify-center gap-2"
            >
                <Link
                    v-if="entries.prev_page_url"
                    data-testid="pagination-previous"
                    :href="entries.prev_page_url"
                    :class="paginationClass"
                    >{{ $t('← Newer changes') }}</Link
                >
                <Link
                    v-if="entries.next_page_url"
                    data-testid="pagination-next"
                    :href="entries.next_page_url"
                    :class="paginationClass"
                    >{{ $t('Older changes →') }}</Link
                >
            </nav>
        </main>
    </SiteLayout>
</template>
