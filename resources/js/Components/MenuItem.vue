<script setup>
import { computed } from "vue";
import { PhCaretRight } from "@phosphor-icons/vue";
import { Link } from "@inertiajs/vue3";

const props = defineProps({
    href: {
        type: String,
        required: true,
    },
    is_submenu: {
        type: Boolean,
        required: false,
        default: false
    },
    active: {
        type: Boolean,
        required: false,
        default: false
    },
    name: {
        type: String,
        required: true,
    },
    open: {
        type: Boolean,
        required: false,
        default: false
    }
});

const classes = computed(() => ({
    'flex items-center w-full px-8 py-2 text-sm font-medium rounded-md transition-colors duration-150 ease-in-out': true,
    'text-gray-600 hover:text-gray-900 hover:bg-gray-100': !props.active,
    'primary-bg-light primary-text': props.active
}));

const iconClasses = computed(() =>
    props.active ? 'primary-text' : 'text-gray-500 group-hover:text-gray-600'
);

</script>

<template>
    <li>
        <div v-show="is_submenu" :class="classes" class="cursor-pointer group font-semibold select-none"
            @click="$emit('toggle')">
            <slot></slot>
            <span class="ml-3 flex-1">{{ name }}</span>
            <PhCaretRight :class="[iconClasses, open ? 'transform rotate-90' : '']" :size="16" />
        </div>
        <Link v-show="!is_submenu" :href="href" :class="classes" class="font-semibold select-none">
        <slot></slot>
        <span class="ml-3">{{ name }}</span>
        </Link>
        <ul v-show="is_submenu && open" class="mt-1 space-y-1 ">
            <slot name="submenu"></slot>
        </ul>
    </li>
</template>
