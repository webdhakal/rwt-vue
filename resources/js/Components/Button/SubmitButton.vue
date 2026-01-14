<script setup>
const props = defineProps(['name']);
</script>
<template>
    <button type="submit" class="btn primary-bg text-white">{{ props.name }}</button>
</template>
