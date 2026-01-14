<template>
    <div class="primary-bg-light rounded-2xl p-6">
        <div class="flex items-center gap-2 justify-between mb-1.5 text-black">
            <p class="text-sm font-semibold">{{ $props.title }}</p>
        </div>
        <div class="flex items-center justify-between">
            <h2 class="text-2xl leading-9 font-semibold text-black">{{  $props.value }}</h2>
        </div>
    </div>
</template>
<script setup>
defineProps({
    'title': String,
    'value': String
})
</script>
