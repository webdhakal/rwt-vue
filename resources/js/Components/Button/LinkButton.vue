<script setup>
import {Link} from '@inertiajs/vue3'
const props = defineProps(['href', 'name']);
</script>
<template>
    <Link :href="href" type="button" class="btn primary-bg text-white">{{ props.name }}</Link>
</template>
