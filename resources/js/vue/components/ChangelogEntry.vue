<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { formatDate } from '@saucebase/core/lib/dates';
import { useLocalization } from '@saucebase/vue/composables/useLocalization';

import TypeBadge from './TypeBadge.vue';

/**
 * One thing that shipped, on the timeline. From `md` up, its date stays in view beside it
 * for as long as the entry is on screen. No ancestor may set `overflow`, or it won't stick.
 */
defineProps<{
    entry: Modules.Changelog.Data.EntryData;
    /** At the top of the page: its cover loads at once. */
    first?: boolean;
}>();

const { language } = useLocalization();
</script>

<template>
    <article
        :data-testid="`changelog-entry-${entry.id}`"
        class="group/entry grid gap-x-8 md:grid-cols-[11rem_minmax(0,1fr)]"
    >
        <div class="relative mb-4 md:mb-0">
            <span
                aria-hidden="true"
                class="bg-border absolute inset-y-0 left-[5px] hidden w-px group-first/entry:top-3 md:block"
            />
            <div
                data-testid="changelog-entry-date"
                class="text-muted-foreground flex items-baseline gap-3 md:sticky md:top-24 md:in-[body:has([data-announcement-banner])]:top-40"
            >
                <span
                    aria-hidden="true"
                    class="bg-primary ring-background hidden size-[11px] shrink-0 rounded-full ring-4 md:block"
                />
                <div class="flex items-baseline gap-3 md:flex-col md:gap-1">
                    <time
                        :datetime="entry.published_at"
                        class="text-foreground text-sm font-medium"
                        >{{ formatDate(entry.published_at, language) }}</time
                    >
                    <span
                        v-if="entry.version"
                        data-testid="changelog-entry-version"
                        class="text-xs"
                        >{{ entry.version }}</span
                    >
                </div>
            </div>
        </div>

        <div class="min-w-0 pb-16 group-last/entry:pb-0 md:pb-24">
            <TypeBadge :type="entry.type" :label="entry.type_label" />
            <h2
                class="text-foreground mt-3 text-2xl leading-tight font-bold text-balance sm:text-3xl"
            >
                <Link
                    :href="entry.url"
                    :data-testid="`changelog-link-${entry.id}`"
                    class="hover:underline"
                    >{{ entry.title }}</Link
                >
            </h2>
            <div
                v-if="entry.card_url"
                class="bg-muted mt-6 aspect-video overflow-hidden rounded-2xl"
            >
                <img
                    :src="entry.card_url"
                    alt=""
                    :loading="first ? undefined : 'lazy'"
                    :fetchpriority="first ? 'high' : undefined"
                    data-testid="changelog-entry-cover"
                    class="size-full object-cover"
                />
            </div>
            <div
                v-if="entry.content"
                data-testid="changelog-entry-content"
                class="prose dark:prose-invert mt-6 max-w-none"
                v-html="entry.content"
            />
        </div>
    </article>
</template>
