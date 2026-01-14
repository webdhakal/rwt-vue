<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3'

const props = defineProps({
    href: {
        type: String,
        required: true
    },
    active: {
        type: Boolean,
        required: false,
        default: false
    },
    name: {
        type: String,
        required: true
    },
});

const classes = computed(() => ({
    'text-gray-600 hover:text-gray-900 hover:bg-gray-100': !props.active,
    'primary-text bg-gray-100': props.active
}));
</script>

<template>
    <li>
        <Link :href="href" :class="classes"
            class="select-none block w-full pl-12 pr-2 py-1 text-sm font-medium rounded-md transition-all duration-150 ease-in-out">
            {{ name }}
        </Link>
    </li>
</template>
