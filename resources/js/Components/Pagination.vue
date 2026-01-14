<script setup>
import {Link} from "@inertiajs/vue3";

const props = defineProps({
    meta: {
        type: Array,
        required: true,
    },
});
</script>

<template>
    <div v-if="meta.links.length > 3">
        <div class="flex mt-5 flex-wrap mb-1 justify-end">
            <template v-for="(link, p) in meta.links" :key="p">
                <div
                    v-if="link.url === null"
                    class="px-4 py-1.5 text-sm text-gray-400 border"
                    v-html="link.label"
                />
                <Link
                    v-else
                    class="px-4 py-1.5 text-sm border primary-bg-hover hover:text-white"
                    :class="{ 'primary-bg text-white': link.active }"
                    :href="link.url"
                    v-html="link.label"
                />
            </template>
        </div>
    </div>
</template>
