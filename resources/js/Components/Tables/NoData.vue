<script setup>
const props = defineProps(['data', 'message']);
</script>

<template>
    <div class="text-center mt-4 text-gray-500" v-if="props.data && props.data.length == 0">
        {{ props.message ?? 'No records to show.' }}
    </div>
</template>
