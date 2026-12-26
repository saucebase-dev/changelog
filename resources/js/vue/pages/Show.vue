<script setup lang="ts">
import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { formatDate } from '@saucebase/core/lib/dates';
import { useLocalization } from '@saucebase/vue/composables/useLocalization';

import TypeBadge from '../components/TypeBadge.vue';

defineProps<{
    entry: Modules.Changelog.Data.EntryData;
    /** Article and BreadcrumbList, built and escaped on the server. */
    json_ld: string[];
}>();

const { language } = useLocalization();
</script>

<template>
    <SiteLayout
        :title="entry.title"
        :description="entry.excerpt ?? undefined"
        :image="entry.cover_url ?? undefined"
        :canonical="entry.url"
        type="article"
    >
        <Head>
            <meta
                property="article:published_time"
                :content="entry.published_at"
            />
            <!-- Head renders text children but drops v-html. -->
            <component
                :is="'script'"
                v-for="(block, index) in json_ld"
                :key="index"
                type="application/ld+json"
                >{{ block }}</component
            >
        </Head>
        <main class="mx-auto w-full max-w-3xl flex-1 px-6 py-28">
            <Breadcrumb class="mb-8">
                <BreadcrumbList>
                    <BreadcrumbItem>
                        <BreadcrumbLink as-child>
                            <Link
                                :href="route('changelog.index')"
                                data-testid="back-to-changelog"
                                >{{ $t('Changelog') }}</Link
                            >
                        </BreadcrumbLink>
                    </BreadcrumbItem>
                    <BreadcrumbSeparator />
                    <BreadcrumbItem class="min-w-0">
                        <BreadcrumbPage class="truncate">{{
                            entry.title
                        }}</BreadcrumbPage>
                    </BreadcrumbItem>
                </BreadcrumbList>
            </Breadcrumb>

            <h1
                data-testid="changelog-entry-title"
                class="text-foreground mb-4 text-4xl leading-tight font-bold sm:text-5xl"
            >
                {{ entry.title }}
            </h1>

            <div
                class="text-muted-foreground mb-10 flex flex-wrap items-center gap-3 text-sm"
            >
                <TypeBadge :type="entry.type" :label="entry.type_label" />
                <time :datetime="entry.published_at">{{
                    formatDate(entry.published_at, language)
                }}</time>
                <span
                    v-if="entry.version"
                    data-testid="changelog-entry-version"
                    >{{ entry.version }}</span
                >
            </div>

            <div
                v-if="entry.card_url"
                class="bg-muted mb-12 overflow-hidden rounded-2xl"
            >
                <img
                    :src="entry.card_url"
                    alt=""
                    fetchpriority="high"
                    data-testid="changelog-entry-cover"
                    class="h-full w-full object-cover"
                />
            </div>

            <div
                v-if="entry.content"
                data-testid="changelog-entry-content"
                class="prose dark:prose-invert max-w-none leading-loose"
                v-html="entry.content"
            />
        </main>
    </SiteLayout>
</template>
