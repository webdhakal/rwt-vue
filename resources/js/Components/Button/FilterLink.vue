<script setup>
import { router } from '@inertiajs/vue3'
import { computed } from 'vue'

const props = defineProps({
    routeName: { type: String, required: true },
    filters: { type: Array, default: () => [] },
    label: { type: String, required: true },
    active: { type: Boolean, default: false },
});

// Clean URL when filters exist
const hasFilters = computed(() => props.filters.length > 0);

const url = computed(() => {
    return hasFilters.value
        ? '#'                                      // hide params
        : route(props.routeName);                  // normal link
});

const handleClick = () => {
    if (!hasFilters.value) return;                 // normal link behavior

    router.visit(route(props.routeName), {
        method: 'get',
        data: { filters: props.filters },
        replace: true,                             // DO NOT show filters in URL
        preserveScroll: true,
        preserveState: true,
    });
};
</script>

<template>
    <a :href="url" @click.prevent="handleClick" class="block px-3 py-2 rounded-md cursor-pointer"
        :class="{ 'bg-neutral-800 text-white': active }">
        {{ label }}
    </a>
</template>
